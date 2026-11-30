<?php
/**
 * Next Tours booking e-mail (plain text). Same content as the HTML template.
 *
 * Override in a theme: yourtheme/woocommerce/emails/plain/next-tours-booking.php
 */

defined('ABSPATH') || exit;

echo "=================================================\n";
echo esc_html(wp_strip_all_tags($email_heading));
echo "\n=================================================\n\n";

echo esc_html(wp_strip_all_tags(wptexturize($intro))) . "\n\n";

if ($message !== '') {
    echo esc_html($message_label) . ":\n" . esc_html($message) . "\n\n";
}

if ($access) {
    echo esc_html($labels['code']) . ': ' . esc_html($access['code']) . "\n" . esc_html($access['valid']) . "\n\n";
}

if ($button_url !== '') {
    echo esc_html($button_label) . ': ' . esc_url_raw($button_url) . "\n\n";
}

echo "----------------------------------------\n\n";

if ($sent_to_admin) {
    do_action('woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email);
    echo "\n----------------------------------------\n\n";
    do_action('woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email);
    do_action('woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email);
} else {
    foreach ($items as $entry) {
        echo esc_html(strtoupper($entry['name'])) . "\n";
        foreach ($entry['rows'] as $label => $value) {
            echo esc_html($label) . ': ' . esc_html($value) . "\n";
        }
        foreach ($entry['lists'] as $title => $lines) {
            echo esc_html($title) . ":\n";
            foreach ($lines as $line) {
                echo '- ' . esc_html($line) . "\n";
            }
        }
        foreach ($entry['notes'] as $note) {
            echo "\n" . esc_html($note) . "\n";
        }
        if ($show_total && $entry['total'] !== '') {
            echo esc_html(wp_strip_all_tags($entry['total'])) . "\n";
        }
        echo "\n";
    }
    if ($show_total) {
        echo esc_html($labels['total']) . ': ' . esc_html(wp_strip_all_tags($order->get_formatted_order_total())) . "\n";
        echo esc_html($labels['order']) . ' #' . esc_html($order->get_order_number()) . "\n\n";
    }
}

echo wp_kses_post(apply_filters('woocommerce_email_footer_text', get_option('woocommerce_email_footer_text')));
