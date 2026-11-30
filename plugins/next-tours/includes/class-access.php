<?php
/**
 * Access codes of digital tours (kind "digital").
 *
 * When an order with a digital tour is paid (processing/completed), each such
 * line gets one code, valid only for that product and only on the booked day,
 * with no limit on devices. The code is e-mailed to the customer on that day at
 * the product's send time (immediately if that time has already passed), in the
 * customer's language. Cancelled, refunded or failed orders revoke their codes.
 *
 * The game app checks a code server-to-server:
 *   POST /wp-json/next-tours/v1/access/verify   header X-Next-Access-Key: <key>
 *   { "code": "K7M2Q9PX", "game": "bologna" }
 *   → { valid: true, game, product: {id, name}, date, lang }
 *   → { valid: false, reason: not_found | revoked | wrong_game | not_today }
 * The key is shown in WooCommerce → Settings → Products → Tour.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Next_Tours_Access {
    const DB_VERSION = '1';
    const DB_OPTION = 'next_tours_access_db_version';
    const SEND_HOOK = 'next_tours_send_access';
    const KEY_OPTION = 'next_tours_access_key';
    const NONCE = 'next_tours_access_action';
    /** Unambiguous characters (no 0/O, 1/I/L). */
    const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'next_tours_access';
    }

    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table();
        $charset_collate = $wpdb->get_charset_collate();

        dbDelta("CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  code varchar(16) NOT NULL,
  product_id bigint(20) unsigned NOT NULL,
  order_id bigint(20) unsigned NOT NULL DEFAULT 0,
  order_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
  valid_on date NOT NULL,
  lang varchar(8) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'active',
  send_at datetime NULL,
  sent_at datetime NULL,
  first_used_at datetime NULL,
  uses int(11) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY code (code),
  KEY order_item_id (order_item_id),
  KEY order_id (order_id),
  KEY product_date (product_id,valid_on)
) {$charset_collate};");

        update_option(self::DB_OPTION, self::DB_VERSION);
    }

    public static function maybe_upgrade() {
        if (get_option(self::DB_OPTION) !== self::DB_VERSION) {
            self::install();
        }
    }

    public static function init() {
        add_action('woocommerce_order_status_processing', array(__CLASS__, 'on_paid'), 20, 2);
        add_action('woocommerce_order_status_completed', array(__CLASS__, 'on_paid'), 20, 2);
        foreach (array('cancelled', 'refunded', 'failed') as $status) {
            add_action('woocommerce_order_status_' . $status, array(__CLASS__, 'on_void'), 20, 2);
        }
        add_action(self::SEND_HOOK, array(__CLASS__, 'send'), 10, 1);
        add_action('rest_api_init', array(__CLASS__, 'routes'));
        add_action('admin_post_next_tours_access', array(__CLASS__, 'handle_admin_action'));
    }

    // -----------------------------------------------------------------------
    // Key shared with the game app
    // -----------------------------------------------------------------------

    public static function api_key() {
        $key = (string) get_option(self::KEY_OPTION, '');
        if ($key === '') {
            $key = wp_generate_password(40, false, false);
            update_option(self::KEY_OPTION, $key, false);
        }
        return $key;
    }

    // -----------------------------------------------------------------------
    // Codes
    // -----------------------------------------------------------------------

    private static function new_code() {
        global $wpdb;
        $alphabet = self::ALPHABET;
        $max = strlen($alphabet) - 1;
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, $max)];
            }
            $exists = $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . self::table() . ' WHERE code = %s', $code)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        } while ($exists);
        return $code;
    }

    /** Code row of an order line, or null. */
    public static function for_item($item_id) {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE order_item_id = %d', $item_id), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return $row ? $row : null;
    }

    public static function for_order($order_id) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE order_id = %d ORDER BY id', $order_id), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    /** Moment the code e-mail goes out: booked day at the product's send time (site timezone). */
    public static function send_timestamp($product_id, $date) {
        $access = Next_Tours::get_access($product_id);
        $moment = DateTimeImmutable::createFromFormat('Y-m-d H:i', $date . ' ' . $access['send_time'], Next_Tours::timezone());
        return $moment ? $moment->getTimestamp() : time();
    }

    /** Paid order: one code per digital tour line (idempotent), e-mail scheduled. */
    public static function on_paid($order_id, $order = null) {
        $order = $order instanceof WC_Order ? $order : wc_get_order($order_id);
        if (!$order) {
            return;
        }
        $lang = Next_Tours_Email_Texts::order_lang($order);
        foreach (Next_Tours_Orders::bookings_of($order) as $item_id => $booking) {
            $product_id = (int) $booking['product_id'];
            if (!Next_Tours::is_digital($product_id)) {
                continue;
            }
            $row = self::for_item($item_id);
            if ($row) {
                if ($row['status'] === 'revoked') {
                    self::set_status((int) $row['id'], 'active'); // order paid again after a cancellation
                }
                if (!$row['sent_at']) {
                    self::schedule((int) $item_id, (int) self::send_timestamp($product_id, $row['valid_on']));
                }
                continue;
            }
            self::create($product_id, $booking['date'], $lang, $order->get_id(), (int) $item_id);
        }
    }

    /** New code; with an order line, its e-mail is scheduled for the booked day. */
    public static function create($product_id, $date, $lang, $order_id = 0, $item_id = 0) {
        global $wpdb;
        $code = self::new_code();
        $send_ts = $item_id ? self::send_timestamp($product_id, $date) : 0;
        $wpdb->insert(self::table(), array(
            'code'          => $code,
            'product_id'    => (int) $product_id,
            'order_id'      => (int) $order_id,
            'order_item_id' => (int) $item_id,
            'valid_on'      => $date,
            'lang'          => $lang,
            'status'        => 'active',
            'send_at'       => $send_ts ? gmdate('Y-m-d H:i:s', $send_ts) : null,
            'created_at'    => current_time('mysql', true),
        ));
        if ($item_id) {
            self::schedule((int) $item_id, $send_ts);
        }
        return $code;
    }

    private static function schedule($item_id, $timestamp) {
        $args = array($item_id);
        if (function_exists('as_unschedule_all_actions')) {
            as_unschedule_all_actions(self::SEND_HOOK, $args, 'next-tours');
        }
        wp_clear_scheduled_hook(self::SEND_HOOK, $args);

        $timestamp = max(time(), (int) $timestamp);
        if (function_exists('as_schedule_single_action')) {
            as_schedule_single_action($timestamp, self::SEND_HOOK, $args, 'next-tours');
        } else {
            wp_schedule_single_event($timestamp, self::SEND_HOOK, $args);
        }
    }

    public static function on_void($order_id, $order = null) {
        foreach (self::for_order((int) $order_id) as $row) {
            if ($row['status'] === 'active') {
                self::set_status((int) $row['id'], 'revoked');
            }
        }
    }

    private static function set_status($id, $status) {
        global $wpdb;
        $wpdb->update(self::table(), array('status' => $status), array('id' => (int) $id));
    }

    /** Scheduled (or manual) sending of a line's code. $force re-sends an already sent code. */
    public static function send($item_id, $force = false) {
        global $wpdb;
        $row = self::for_item((int) $item_id);
        if (!$row || $row['status'] !== 'active' || ($row['sent_at'] && !$force)) {
            return false;
        }
        $order = wc_get_order((int) $row['order_id']);
        if (!$order || !$order->has_status(array('processing', 'completed'))) {
            return false;
        }
        Next_Tours_Emails::send('access', $order, (int) $item_id);
        $wpdb->update(self::table(), array('sent_at' => current_time('mysql', true)), array('id' => (int) $row['id']));
        $order->add_order_note(sprintf(
            /* translators: 1: code, 2: product name */
            __('Codice di accesso %1$s inviato al cliente (%2$s).', 'next-tours'),
            $row['code'],
            get_the_title((int) $row['product_id'])
        ));
        return true;
    }

    /** Link to the game with the code, in the customer's language. */
    public static function play_url($product_id, $code, $lang) {
        $access = Next_Tours::get_access($product_id);
        if ($access['play_url'] === '') {
            return '';
        }
        return strtr($access['play_url'], array('{lang}' => rawurlencode($lang), '{code}' => rawurlencode($code)));
    }

    // -----------------------------------------------------------------------
    // REST: code check for the game app
    // -----------------------------------------------------------------------

    public static function routes() {
        register_rest_route(Next_Tours_Rest::NS, '/access/verify', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'verify'),
            'permission_callback' => array(__CLASS__, 'can_verify'),
            'args'                => array(
                'code' => array('required' => true, 'type' => 'string'),
                'game' => array('required' => false, 'type' => 'string'),
            ),
        ));
    }

    public static function can_verify(WP_REST_Request $request) {
        $sent = (string) $request->get_header('x-next-access-key');
        if ($sent === '' || !hash_equals(self::api_key(), $sent)) {
            return new WP_Error('next_tours_access_forbidden', __('Chiave di accesso non valida.', 'next-tours'), array('status' => 401));
        }
        return true;
    }

    public static function verify(WP_REST_Request $request) {
        global $wpdb;
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request['code']));
        $game = sanitize_key((string) $request['game']);
        $row = $code !== ''
            ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE code = %s', $code), ARRAY_A) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            : null;

        if (!$row) {
            return rest_ensure_response(array('valid' => false, 'reason' => 'not_found'));
        }
        $product_id = (int) $row['product_id'];
        $access = Next_Tours::get_access($product_id);
        $base = array(
            'game'    => $access['game'],
            'date'    => $row['valid_on'],
            'lang'    => $row['lang'],
            'product' => array('id' => $product_id, 'name' => get_the_title($product_id)),
        );

        if ($row['status'] !== 'active') {
            return rest_ensure_response(array('valid' => false, 'reason' => 'revoked') + $base);
        }
        if ($game !== '' && $access['game'] !== '' && $game !== $access['game']) {
            return rest_ensure_response(array('valid' => false, 'reason' => 'wrong_game') + $base);
        }
        if ($row['valid_on'] !== Next_Tours::today()) {
            return rest_ensure_response(array('valid' => false, 'reason' => 'not_today') + $base);
        }

        $wpdb->query($wpdb->prepare(
            'UPDATE ' . self::table() . ' SET uses = uses + 1, first_used_at = COALESCE(first_used_at, %s) WHERE id = %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            current_time('mysql', true),
            (int) $row['id']
        ));
        return rest_ensure_response(array('valid' => true) + $base);
    }

    // -----------------------------------------------------------------------
    // Admin (order box)
    // -----------------------------------------------------------------------

    /** Codes of an order, for the "Prenotazione tour" box. */
    public static function render_order_codes($order) {
        $rows = self::for_order($order->get_id());
        if (!$rows) {
            return;
        }
        $format = get_option('date_format') . ' ' . get_option('time_format');
        echo '<hr /><p><strong>' . esc_html__('Codici di accesso', 'next-tours') . '</strong></p>';
        foreach ($rows as $row) {
            echo '<p><code style="font-size:14px">' . esc_html($row['code']) . '</code> ';
            echo esc_html(sprintf(
                /* translators: %s: date */
                __('valido il %s', 'next-tours'),
                wp_date(get_option('date_format'), strtotime($row['valid_on'] . ' 12:00'))
            ));
            if ($row['status'] !== 'active') {
                echo ' — <strong>' . esc_html__('revocato', 'next-tours') . '</strong>';
            }
            echo '<br /><span class="description">';
            if ($row['sent_at']) {
                echo esc_html(sprintf(__('Inviato il %s', 'next-tours'), wp_date($format, strtotime($row['sent_at'] . ' UTC'))));
            } elseif ($row['send_at']) {
                echo esc_html(sprintf(__('Invio previsto il %s', 'next-tours'), wp_date($format, strtotime($row['send_at'] . ' UTC'))));
            }
            if ((int) $row['uses'] > 0) {
                echo ' · ' . esc_html(sprintf(_n('%d accesso', '%d accessi', (int) $row['uses'], 'next-tours'), (int) $row['uses']));
            }
            echo '</span><br />';
            $base = admin_url('admin-post.php?action=next_tours_access&id=' . (int) $row['id'] . '&order_id=' . $order->get_id());
            if ($row['status'] === 'active') {
                echo '<a class="button button-small" href="' . esc_url(wp_nonce_url($base . '&do=send', self::NONCE)) . '">' . esc_html($row['sent_at'] ? __('Invia di nuovo', 'next-tours') : __('Invia ora', 'next-tours')) . '</a> ';
                echo '<a class="button button-small" href="' . esc_url(wp_nonce_url($base . '&do=revoke', self::NONCE)) . '">' . esc_html__('Revoca', 'next-tours') . '</a>';
            } else {
                echo '<a class="button button-small" href="' . esc_url(wp_nonce_url($base . '&do=restore', self::NONCE)) . '">' . esc_html__('Riattiva', 'next-tours') . '</a>';
            }
            echo '</p>';
        }
    }

    public static function handle_admin_action() {
        global $wpdb;
        if (!current_user_can('edit_shop_orders')) {
            wp_die(esc_html__('Permesso negato.', 'next-tours'));
        }
        check_admin_referer(self::NONCE);
        $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
        $do = isset($_GET['do']) ? sanitize_key(wp_unslash($_GET['do'])) : '';
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE id = %d', $id), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $order = $row ? wc_get_order((int) $row['order_id']) : null;
        if (!$row || !$order) {
            wp_die(esc_html__('Codice non trovato.', 'next-tours'));
        }
        $notice = '';
        if ($do === 'send') {
            $notice = self::send((int) $row['order_item_id'], true) ? 'access_sent' : 'access_not_sent';
        } elseif ($do === 'revoke') {
            self::set_status($id, 'revoked');
            $order->add_order_note(sprintf(__('Codice di accesso %s revocato.', 'next-tours'), $row['code']));
            $notice = 'access_revoked';
        } elseif ($do === 'restore') {
            self::set_status($id, 'active');
            $notice = 'access_restored';
        }
        wp_safe_redirect(add_query_arg('next_tours_notice', $notice, $order->get_edit_order_url()));
        exit;
    }
}
