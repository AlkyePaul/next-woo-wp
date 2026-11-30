<?php
/**
 * GET /wp-json/next-woo/v1/info
 *
 * Public, cache-friendly summary of the installed suite, so a storefront can
 * check at build/run time that the backend is recent enough:
 *
 *   { suite: "2.0.0", plugins: { "next-tours": { version, active }, … },
 *     theme: "2.0.0", woocommerce: "9.x" }
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-suite.php';

class Next_Woo_Info {
    public static function init() {
        add_action('rest_api_init', array(__CLASS__, 'routes'));
    }

    public static function routes() {
        register_rest_route('next-woo/v1', '/info', array(
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'callback'            => array(__CLASS__, 'info'),
        ));
    }

    public static function info() {
        $plugins = array();
        foreach (Next_Woo_Suite::installed_plugins() as $slug => $plugin) {
            $plugins[$slug] = array(
                'version' => $plugin['version'],
                'active'  => $plugin['active'],
            );
        }
        return rest_ensure_response(array(
            'suite'       => NEXT_WOO_VERSION,
            'plugins'     => $plugins,
            'theme'       => Next_Woo_Suite::theme_version(),
            'woocommerce' => defined('WC_VERSION') ? WC_VERSION : null,
        ));
    }
}
