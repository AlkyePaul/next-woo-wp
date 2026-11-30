<?php
/**
 * WC_Email subclasses. Loaded from the woocommerce_email_classes filter, when
 * WC_Email is available.
 *
 * Subject, heading and main text come from Next_Tours_Email_Texts in the
 * order's language (customer e-mails) or the source language (shop e-mails);
 * the body lists the bookings with their details translated (Next i18n title,
 * Next Tours field translations). WooCommerce's own subject/heading fields are
 * hidden: only "enabled", the format and (shop e-mails) the recipients remain.
 */

if (!defined('ABSPATH')) {
    exit;
}

abstract class Next_Tours_Email extends WC_Email {
    /** Key in Next_Tours_Email_Texts::types(). */
    protected $type = '';
    protected $lang = 'it';
    /** Order line the e-mail is about (0 = whole order). */
    protected $item_id = 0;
    private $switched = false;

    public function __construct() {
        $this->template_html = 'emails/next-tours-booking.php';
        $this->template_plain = 'emails/plain/next-tours-booking.php';
        $this->template_base = NEXT_TOURS_DIR . 'templates/';
        $this->placeholders = array(
            '{order_date}'   => '',
            '{order_number}' => '',
            '{name}'         => '',
            '{hours}'        => '',
            '{tour}'         => '',
            '{date}'         => '',
        );
        parent::__construct();
    }

    public function init_form_fields() {
        parent::init_form_fields();
        unset($this->form_fields['subject'], $this->form_fields['heading'], $this->form_fields['additional_content']);
        $url = admin_url('admin.php?page=' . Next_Tours_Email_Texts::PAGE);
        $this->form_fields = array_merge(
            array(
                'next_tours_texts' => array(
                    'title'       => __('Testi', 'next-tours'),
                    'type'        => 'title',
                    'description' => sprintf(
                        /* translators: %s: link */
                        __('Oggetto, titolo e testo, in ogni lingua, si modificano in %s.', 'next-tours'),
                        '<a href="' . esc_url($url) . '">' . esc_html__('Testi email', 'next-tours') . '</a>'
                    ),
                ),
            ),
            $this->form_fields
        );
    }

    // -----------------------------------------------------------------------
    // Language
    // -----------------------------------------------------------------------

    public function setup_locale() {
        $locale = Next_Tours_Email_Texts::wp_locale($this->lang);
        $this->switched = $locale !== '' && switch_to_locale($locale);
    }

    public function restore_locale() {
        if ($this->switched) {
            restore_previous_locale();
            $this->switched = false;
        }
    }

    public function get_default_subject() {
        return Next_Tours_Email_Texts::default_text($this->type, 'subject', Next_Tours_Email_Texts::source());
    }

    public function get_default_heading() {
        return Next_Tours_Email_Texts::default_text($this->type, 'heading', Next_Tours_Email_Texts::source());
    }

    public function get_subject() {
        $text = $this->format_string(Next_Tours_Email_Texts::get($this->type, 'subject', $this->lang));
        return apply_filters('woocommerce_email_subject_' . $this->id, $text, $this->object, $this);
    }

    public function get_heading() {
        $text = $this->format_string(Next_Tours_Email_Texts::get($this->type, 'heading', $this->lang));
        return apply_filters('woocommerce_email_heading_' . $this->id, $text, $this->object, $this);
    }

    protected function intro() {
        return Next_Tours_Email_Texts::get($this->type, 'intro', $this->lang);
    }

    protected function label($key, array $vars = array()) {
        return Next_Tours_Email_Texts::label($key, $this->lang, $vars);
    }

    /** Personal message from the shop (admin), if any. */
    protected function message() {
        return '';
    }

    /** [url, label] for the call-to-action button, or null. */
    protected function button() {
        return null;
    }

    /** Access code block (access e-mail): [code, url, valid] or null. */
    protected function access() {
        return null;
    }

    // -----------------------------------------------------------------------
    // Sending
    // -----------------------------------------------------------------------

    public function trigger($order_id, $order = false, $item_id = 0) {
        if ($order_id && !($order instanceof WC_Order)) {
            $order = wc_get_order($order_id);
        }
        if (!($order instanceof WC_Order)) {
            return;
        }
        $this->object = $order;
        $this->item_id = (int) $item_id;
        $this->lang = $this->customer_email ? Next_Tours_Email_Texts::order_lang($order) : Next_Tours_Email_Texts::source();
        if ($this->customer_email) {
            $this->recipient = $order->get_billing_email();
        }

        $this->setup_locale();

        $bookings = Next_Tours_Orders::bookings_of($order);
        $first = $this->item_id && isset($bookings[$this->item_id]) ? $bookings[$this->item_id] : reset($bookings);
        $name = trim($order->get_billing_first_name());
        $this->placeholders['{order_date}'] = wc_format_datetime($order->get_date_created());
        $this->placeholders['{order_number}'] = $order->get_order_number();
        $this->placeholders['{name}'] = $this->customer_email
            ? $name
            : trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
        $this->placeholders['{hours}'] = (string) Next_Tours_Settings::confirmed_payment_hours();
        $this->placeholders['{date}'] = $first ? self::format_date($first['date']) : '';
        $this->placeholders['{tour}'] = $first ? self::product_name((int) $first['product_id'], $this->lang, '') : '';

        if ($this->is_enabled() && $this->get_recipient()) {
            $this->send($this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments());
        }

        $this->restore_locale();
    }

    // -----------------------------------------------------------------------
    // Body
    // -----------------------------------------------------------------------

    public static function format_date($date) {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $date, Next_Tours::timezone());
        return $day ? wp_date(get_option('date_format'), $day->getTimestamp(), Next_Tours::timezone()) : (string) $date;
    }

    /** Product name in a language (Next i18n translation of the title, if any). */
    public static function product_name($product_id, $lang, $fallback) {
        if (class_exists('Next_I18n') && $lang !== Next_Tours_Email_Texts::source()) {
            $translations = Next_I18n::get_translations($product_id);
            if (!empty($translations[$lang]['title'])) {
                return (string) $translations[$lang]['title'];
            }
        }
        $title = get_the_title($product_id);
        return $title !== '' ? $title : $fallback;
    }

    /**
     * Order lines for the customer: [{ name, rows: [label => value], lists: [title => [lines]], notes: [text], total }].
     * The access e-mail shows only its own line.
     */
    protected function items() {
        $order = $this->object;
        $lang = $this->lang;
        $out = array();
        foreach ($order->get_items('line_item') as $item_id => $item) {
            if ($this->item_id && (int) $item_id !== $this->item_id) {
                continue;
            }
            $product_id = (int) $item->get_product_id();
            $booking = $item->get_meta(Next_Tours_Bookings::ITEM_META, true);
            $entry = array(
                'name'  => self::product_name($product_id, $lang, $item->get_name()),
                'rows'  => array(),
                'lists' => array(),
                'notes' => array(),
                'total' => $order->get_formatted_line_subtotal($item),
            );

            if (is_array($booking) && !empty($booking['date'])) {
                $text = function ($key, $fallback) use ($product_id, $lang) {
                    return Next_Tours_Translations::text($product_id, $lang, $key, $fallback);
                };
                $info = Next_Tours::get_info($product_id);

                $when = self::format_date($booking['date']);
                if (!empty($booking['time'])) {
                    $when .= ', ' . $booking['time'];
                }
                if (!empty($booking['end_date']) && $booking['end_date'] !== $booking['date']) {
                    $when .= ' → ' . self::format_date($booking['end_date']);
                }
                $entry['rows'][$this->label('date')] = $when;

                $people = array();
                foreach ((array) $booking['participants'] as $p) {
                    if ((int) $p['count'] > 0) {
                        $label = $p['key'] === 'people' ? $this->label('participants') : $text('person_types.' . $p['key'], $p['label']);
                        $people[] = (int) $p['count'] . ' × ' . $label;
                    }
                }
                if ($people) {
                    $entry['rows'][$this->label('participants')] = implode(', ', $people);
                }
                if (!empty($booking['units'])) {
                    $pricing = Next_Tours::get_pricing($product_id);
                    $unit = $text('unit.label', $pricing['unit']['label']);
                    $entry['rows'][$this->label('units')] = (int) $booking['units'] . ($unit !== '' ? ' × ' . $unit : '');
                }
                $extras = array();
                foreach ((array) $booking['extras'] as $extra) {
                    if ((int) $extra['qty'] > 0) {
                        $extras[] = ((int) $extra['qty'] > 1 ? (int) $extra['qty'] . ' × ' : '') . $text('extras.' . $extra['key'], $extra['label']);
                    }
                }
                if ($extras) {
                    $entry['rows'][$this->label('extras')] = implode(', ', $extras);
                }

                if ($info['meeting_point']['address'] !== '') {
                    $notes = $text('meeting_point.notes', $info['meeting_point']['notes']);
                    $entry['rows'][$this->label('meeting_point')] = $info['meeting_point']['address'] . ($notes !== '' ? ' — ' . $notes : '');
                }
                if ($this->type !== 'access' && $info['what_to_bring']) {
                    $lines = array();
                    foreach ($info['what_to_bring'] as $i => $line) {
                        $lines[] = $text('what_to_bring.' . $i, $line);
                    }
                    $entry['lists'][$this->label('what_to_bring')] = $lines;
                }
                if ($info['email_note'] !== '') {
                    $entry['notes'][] = $text('email_note', $info['email_note']);
                }
                if ($info['kind'] === 'digital' && $this->type !== 'access') {
                    $access = Next_Tours::get_access($product_id);
                    $entry['notes'][] = $this->label('access_on', array(
                        'date' => self::format_date($booking['date']),
                        'time' => $access['send_time'],
                    ));
                }
            }
            $out[] = $entry;
        }
        return $out;
    }

    private function template_args($plain_text) {
        $button = $this->button();
        $customer = $this->customer_email;
        return array(
            'order'              => $this->object,
            'email_heading'      => $this->get_heading(),
            'intro'              => $this->format_string($this->intro()),
            'message'            => $this->message(),
            'message_label'      => $this->label('message'),
            'button_url'         => $button ? $button[0] : '',
            'button_label'       => $button ? $button[1] : '',
            'access'             => $this->access(),
            'items'              => $customer ? $this->items() : array(),
            'labels'             => array(
                'order' => $this->label('order'),
                'total' => $this->label('total'),
                'code'  => $this->label('code'),
            ),
            'show_total'         => $customer && $this->type !== 'access',
            'additional_content' => '',
            'sent_to_admin'      => !$customer,
            'plain_text'         => $plain_text,
            'email'              => $this,
        );
    }

    public function get_content_html() {
        return wc_get_template_html($this->template_html, $this->template_args(false), '', $this->template_base);
    }

    public function get_content_plain() {
        return wc_get_template_html($this->template_plain, $this->template_args(true), '', $this->template_base);
    }

    public function get_default_additional_content() {
        return '';
    }
}

class Next_Tours_Email_Request_Customer extends Next_Tours_Email {
    public function __construct() {
        $this->id = 'next_tours_request_customer';
        $this->type = 'request_customer';
        $this->customer_email = true;
        $this->title = __('Tour: richiesta ricevuta (cliente)', 'next-tours');
        $this->description = __('Inviata al cliente quando invia una richiesta di prenotazione da confermare.', 'next-tours');
        parent::__construct();
    }
}

class Next_Tours_Email_Request_Admin extends Next_Tours_Email {
    public function __construct() {
        $this->id = 'next_tours_request_admin';
        $this->type = 'request_admin';
        $this->customer_email = false;
        $this->title = __('Tour: nuova richiesta (negozio)', 'next-tours');
        $this->description = __('Inviata al negozio quando arriva una richiesta di prenotazione da confermare.', 'next-tours');
        parent::__construct();
        $this->recipient = $this->get_option('recipient', Next_Tours_Settings::admin_email());
    }

    public function init_form_fields() {
        parent::init_form_fields();
        $this->form_fields = array_merge(
            array(
                'recipient' => array(
                    'title'       => __('Destinatari', 'next-tours'),
                    'type'        => 'text',
                    'description' => __('Separati da virgola.', 'next-tours'),
                    'placeholder' => Next_Tours_Settings::admin_email(),
                    'default'     => '',
                    'desc_tip'    => true,
                ),
            ),
            $this->form_fields
        );
    }

    public function get_recipient() {
        $recipient = parent::get_recipient();
        return $recipient !== '' ? $recipient : Next_Tours_Settings::admin_email();
    }

    protected function button() {
        return $this->object ? array($this->object->get_edit_order_url(), $this->label('open_order')) : null;
    }
}

class Next_Tours_Email_Confirmed extends Next_Tours_Email {
    public function __construct() {
        $this->id = 'next_tours_confirmed';
        $this->type = 'confirmed';
        $this->customer_email = true;
        $this->title = __('Tour: richiesta confermata (cliente)', 'next-tours');
        $this->description = __('Inviata al cliente quando confermi una richiesta: contiene il link per pagare.', 'next-tours');
        parent::__construct();
    }

    protected function message() {
        return $this->object ? (string) $this->object->get_meta(Next_Tours_Admin_Orders::MESSAGE_META) : '';
    }

    protected function button() {
        return $this->object ? array($this->object->get_checkout_payment_url(), $this->label('pay')) : null;
    }
}

class Next_Tours_Email_Declined extends Next_Tours_Email {
    public function __construct() {
        $this->id = 'next_tours_declined';
        $this->type = 'declined';
        $this->customer_email = true;
        $this->title = __('Tour: richiesta rifiutata (cliente)', 'next-tours');
        $this->description = __('Inviata al cliente quando rifiuti una richiesta di prenotazione.', 'next-tours');
        parent::__construct();
    }

    protected function message() {
        return $this->object ? (string) $this->object->get_meta(Next_Tours_Admin_Orders::DECLINE_META) : '';
    }
}

class Next_Tours_Email_Booked extends Next_Tours_Email {
    public function __construct() {
        $this->id = 'next_tours_booked';
        $this->type = 'booked';
        $this->customer_email = true;
        $this->title = __('Tour: prenotazione confermata (cliente)', 'next-tours');
        $this->description = __('Inviata al cliente quando il pagamento è ricevuto. Per gli ordini con tour sostituisce le email "Ordine in elaborazione" e "Ordine completato" di WooCommerce.', 'next-tours');
        parent::__construct();
    }
}

class Next_Tours_Email_Access extends Next_Tours_Email {
    public function __construct() {
        $this->id = 'next_tours_access';
        $this->type = 'access';
        $this->customer_email = true;
        $this->title = __('Tour digitale: codice di accesso (cliente)', 'next-tours');
        $this->description = __('Inviata il giorno prenotato, all’ora impostata nel prodotto: contiene il codice valido solo quel giorno e il link per giocare.', 'next-tours');
        parent::__construct();
    }

    protected function access() {
        $row = $this->item_id ? Next_Tours_Access::for_item($this->item_id) : null;
        if (!$row) {
            return null;
        }
        return array(
            'code'  => $row['code'],
            'url'   => Next_Tours_Access::play_url((int) $row['product_id'], $row['code'], $this->lang),
            'valid' => $this->label('valid_on', array('date' => self::format_date($row['valid_on']))),
        );
    }

    protected function button() {
        $access = $this->access();
        return $access && $access['url'] !== '' ? array($access['url'], $this->label('play')) : null;
    }
}
