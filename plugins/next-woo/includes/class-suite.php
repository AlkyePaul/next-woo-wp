<?php
/**
 * The members of the suite. Every plugin and the theme share one version
 * number (the repo's VERSION file) and ship in the same GitHub Release, one
 * zip per folder: {slug}.zip.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Next_Woo_Suite {
    /** Plugin folder => main file. */
    const PLUGINS = array(
        'next-woo'            => 'next-woo/next-woo.php',
        'next-tours'          => 'next-tours/next-tours.php',
        'next-i18n'           => 'next-i18n/next-i18n.php',
        'next-faq'            => 'next-faq/next-faq.php',
        'next-revalidate'     => 'next-revalidate/next-revalidate.php',
        'next-headless-admin' => 'next-headless-admin/next-headless-admin.php',
    );

    const THEME = 'nextjs-headless';

    /** Installed suite plugins: slug => [file, version, active]. */
    public static function installed_plugins() {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $all = get_plugins();
        $found = array();
        foreach (self::PLUGINS as $slug => $file) {
            if (isset($all[$file])) {
                $found[$slug] = array(
                    'file'    => $file,
                    'version' => $all[$file]['Version'],
                    'active'  => is_plugin_active($file),
                );
            }
        }
        return $found;
    }

    /** Installed theme version, or null. */
    public static function theme_version() {
        $theme = wp_get_theme(self::THEME);
        return $theme->exists() ? $theme->get('Version') : null;
    }
}
