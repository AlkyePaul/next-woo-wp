<?php
/**
 * Booking e-mails.
 *
 * Orders with tour bookings get every customer e-mail from Next Tours, in the
 * customer's language (see Next_Tours_Email_Texts), with one layout:
 *   request_customer / request_admin  on-request booking received
 *   confirmed                         request confirmed, payment link
 *   declined                          request declined
 *   booked                            payment received (replaces WooCommerce's
 *                                     "processing" / "completed" e-mails for these orders)
 *   access                            digital tours: the access code, on the booked day
 * The e-mails are switched on/off (and the shop recipients set) in
 * WooCommerce → Settings → Emails; texts are edited on the "Testi email" screen.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Next_Tours_Emails {
    const SENT_META = '_next_tours_request_emailed';
    const BOOKED_META = '_next_tours_booked_emailed';

    private static $classes = array(
        'request_customer' => 'Next_Tours_Email_Request_Customer',
        'request_admin'    => 'Next_Tours_Email_Request_Admin',
        'confirmed'        => 'Next_Tours_Email_Confirmed',
        'declined'         => 'Next_Tours_Email_Declined',
        'booked'           => 'Next_Tours_Email_Booked',
        'access'           => 'Next_Tours_Email_Access',
    );

    /** WooCommerce customer e-mails replaced by "booked" for orders with bookings. */
    private static $replaced = array('customer_processing_order', 'customer_completed_order', 'customer_on_hold_order');

    public static function init() {
        add_filter('woocommerce_email_classes', array(__CLASS__, 'register'));
        // Orders moved to "Richiesta di prenotazione" by hand also notify (once).
        add_action('woocommerce_order_status_' . Next_Tours_Orders::STATUS, array(__CLASS__, 'on_request_status'), 10, 2);
        // Paid: "booked" e-mail (after the access codes are created, priority 20).
        add_action('woocommerce_order_status_processing', array(__CLASS__, 'on_paid'), 30, 2);
        add_action('woocommerce_order_status_completed', array(__CLASS__, 'on_paid'), 30, 2);
        foreach (self::$replaced as $id) {
            add_filter('woocommerce_email_enabled_' . $id, array(__CLASS__, 'disable_for_bookings'), 10, 2);
        }
    }

    public static function register($emails) {
        require_once NEXT_TOURS_DIR . 'includes/class-email-classes.php';
        foreach (self::$classes as $class) {
            $emails[$class] = new $class();
        }
        return $emails;
    }

    public static function has_booking($order) {
        return $order instanceof WC_Order && $order->get_meta(Next_Tours_Orders::HAS_BOOKING_META) === 'yes';
    }

    public static function disable_for_bookings($enabled, $order) {
        return self::has_booking($order) ? false : $enabled;
    }

    public static function on_request_status($order_id, $order = null) {
        $order = $order instanceof WC_Order ? $order : wc_get_order($order_id);
        if ($order) {
            self::send_request_emails($order);
        }
    }

    public static function send_request_emails($order) {
        if ($order->get_meta(self::SENT_META) === 'yes') {
            return;
        }
        $order->update_meta_data(self::SENT_META, 'yes');
        $order->save_meta_data();
        self::send('request_customer', $order);
        self::send('request_admin', $order);
    }

    /** Payment received: one "booked" e-mail per order. */
    public static function on_paid($order_id, $order = null) {
        $order = $order instanceof WC_Order ? $order : wc_get_order($order_id);
        if (!self::has_booking($order) || $order->get_meta(self::BOOKED_META) === 'yes') {
            return;
        }
        $order->update_meta_data(self::BOOKED_META, 'yes');
        $order->save_meta_data();
        self::send('booked', $order);
    }

    /** $item_id: order line the e-mail is about (access e-mail). */
    public static function send($type, $order, $item_id = 0) {
        if (!isset(self::$classes[$type]) || !function_exists('WC')) {
            return;
        }
        $emails = WC()->mailer()->get_emails();
        $class = self::$classes[$type];
        if (isset($emails[$class])) {
            $emails[$class]->trigger($order->get_id(), $order, $item_id);
        }
    }
}
