<?php
/**
 * Next Tours booking e-mail (HTML). One layout for every booking e-mail:
 * intro, optional message from the shop, access code, button, the bookings
 * (customer e-mails) or WooCommerce's order details (shop e-mails).
 *
 * Override in a theme: yourtheme/woocommerce/emails/next-tours-booking.php
 *
 * @var WC_Order    $order
 * @var string      $email_heading
 * @var string      $intro
 * @var string      $message
 * @var string      $message_label
 * @var string      $button_url
 * @var string      $button_label
 * @var array|null  $access   [code, url, valid]
 * @var array       $items    [{name, rows, lists, notes, total}]
 * @var array       $labels   [order, total, code]
 * @var bool        $show_total
 * @var bool        $sent_to_admin
 * @var bool        $plain_text
 * @var WC_Email    $email
 */

defined('ABSPATH') || exit;

$base_color = get_option('woocommerce_email_base_color', '#7f54b3');
$muted = 'color:#6b7280;';

do_action('woocommerce_email_header', $email_heading, $email);

echo wp_kses_post(wpautop(wptexturize($intro)));

if ($message !== '') {
    echo '<div style="margin:16px 0;padding:12px 16px;border-left:4px solid ' . esc_attr($base_color) . ';background:#f6f6f6;">'
        . '<p style="margin:0 0 4px;font-weight:bold;">' . esc_html($message_label) . '</p>'
        . wp_kses_post(wpautop(esc_html($message)))
        . '</div>';
}

if ($access) {
    echo '<div style="margin:24px 0;padding:20px;border:2px dashed ' . esc_attr($base_color) . ';border-radius:8px;text-align:center;">'
        . '<p style="margin:0;' . esc_attr($muted) . '">' . esc_html($labels['code']) . '</p>'
        . '<p style="margin:8px 0;font-size:32px;font-weight:bold;letter-spacing:6px;font-family:monospace;">' . esc_html($access['code']) . '</p>'
        . '<p style="margin:0;' . esc_attr($muted) . '">' . esc_html($access['valid']) . '</p>'
        . '</div>';
}

if ($button_url !== '') {
    echo '<p style="margin:24px 0;text-align:center;"><a href="' . esc_url($button_url) . '" style="display:inline-block;padding:14px 28px;background:' . esc_attr($base_color) . ';color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;font-size:16px;">'
        . esc_html($button_label)
        . '</a></p>';
}

if ($sent_to_admin) {
    do_action('woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email);
    do_action('woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email);
    do_action('woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email);
} else {
    foreach ($items as $entry) {
        echo '<div style="margin:24px 0;padding:16px;border:1px solid #e5e7eb;border-radius:8px;">';
        echo '<h3 style="margin:0 0 12px;">' . esc_html($entry['name']) . '</h3>';
        if ($entry['rows']) {
            echo '<table cellspacing="0" cellpadding="4" style="width:100%;border:0;">';
            foreach ($entry['rows'] as $label => $value) {
                echo '<tr><td style="width:35%;vertical-align:top;' . esc_attr($muted) . '">' . esc_html($label) . '</td><td style="vertical-align:top;">' . esc_html($value) . '</td></tr>';
            }
            echo '</table>';
        }
        foreach ($entry['lists'] as $title => $lines) {
            echo '<p style="margin:12px 0 4px;font-weight:bold;">' . esc_html($title) . '</p><ul style="margin:0;padding-left:20px;">';
            foreach ($lines as $line) {
                echo '<li>' . esc_html($line) . '</li>';
            }
            echo '</ul>';
        }
        foreach ($entry['notes'] as $note) {
            echo '<p style="margin:12px 0 0;padding:10px 12px;background:#f6f6f6;border-radius:6px;">' . wp_kses_post(nl2br(esc_html($note))) . '</p>';
        }
        if ($show_total && $entry['total'] !== '') {
            echo '<p style="margin:12px 0 0;text-align:right;">' . wp_kses_post($entry['total']) . '</p>';
        }
        echo '</div>';
    }
    if ($show_total) {
        echo '<p style="text-align:right;font-size:16px;"><strong>' . esc_html($labels['total']) . ': ' . wp_kses_post($order->get_formatted_order_total()) . '</strong><br />'
            . '<span style="' . esc_attr($muted) . '">' . esc_html($labels['order']) . ' #' . esc_html($order->get_order_number()) . '</span></p>';
    }
}

do_action('woocommerce_email_footer', $email);
