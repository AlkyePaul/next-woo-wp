<?php
/**
 * Updates from GitHub Releases.
 *
 * Reads the latest release of NEXT_WOO_UPDATE_REPO once every few hours and
 * offers its zips as regular WordPress updates (Dashboard → Updates, the
 * plugin list, auto-updates) for every suite plugin and the theme that is
 * installed and older than the release.
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-suite.php';

class Next_Woo_Updater {
    const CACHE = 'next_woo_latest_release';
    const TTL = 6 * HOUR_IN_SECONDS;

    public static function init() {
        add_filter('pre_set_site_transient_update_plugins', array(__CLASS__, 'plugins'));
        add_filter('pre_set_site_transient_update_themes', array(__CLASS__, 'themes'));
        add_filter('plugins_api', array(__CLASS__, 'plugin_info'), 10, 3);
        add_filter('http_request_args', array(__CLASS__, 'auth'), 10, 2);
        add_filter('upgrader_source_selection', array(__CLASS__, 'fix_folder'), 10, 4);
        // "Check again" on Dashboard → Updates also refreshes the release
        add_action('load-update-core.php', array(__CLASS__, 'maybe_flush'));
    }

    public static function repo() {
        return defined('NEXT_WOO_UPDATE_REPO') ? NEXT_WOO_UPDATE_REPO : 'AlkyePaul/next-woo-wp';
    }

    private static function token() {
        return defined('NEXT_WOO_GITHUB_TOKEN') ? NEXT_WOO_GITHUB_TOKEN : '';
    }

    /**
     * Latest release: [version, url, notes, published, assets: slug => download url],
     * or null when GitHub is unreachable (failures are cached briefly too).
     */
    public static function release() {
        $cached = get_site_transient(self::CACHE);
        if (is_array($cached)) {
            return $cached['version'] ? $cached : null;
        }

        $headers = array('Accept' => 'application/vnd.github+json');
        if (self::token()) {
            $headers['Authorization'] = 'Bearer ' . self::token();
        }
        $response = wp_remote_get('https://api.github.com/repos/' . self::repo() . '/releases/latest', array(
            'timeout' => 10,
            'headers' => $headers,
        ));
        $body = is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200
            ? null
            : json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($body) || empty($body['tag_name'])) {
            set_site_transient(self::CACHE, array('version' => ''), 30 * MINUTE_IN_SECONDS);
            return null;
        }

        $assets = array();
        foreach ((array) $body['assets'] as $asset) {
            if (preg_match('/^([a-z0-9-]+)\.zip$/', $asset['name'], $m)) {
                // Private repos need the API url (downloaded with the token, see auth())
                $assets[$m[1]] = self::token() ? $asset['url'] : $asset['browser_download_url'];
            }
        }

        $release = array(
            'version'   => ltrim($body['tag_name'], 'v'),
            'url'       => $body['html_url'],
            'notes'     => isset($body['body']) ? (string) $body['body'] : '',
            'published' => isset($body['published_at']) ? $body['published_at'] : '',
            'assets'    => $assets,
        );
        set_site_transient(self::CACHE, $release, self::TTL);
        return $release;
    }

    public static function plugins($transient) {
        if (!is_object($transient)) {
            return $transient;
        }
        $release = self::release();
        if (!$release) {
            return $transient;
        }
        foreach (Next_Woo_Suite::installed_plugins() as $slug => $plugin) {
            if (empty($release['assets'][$slug])) {
                continue;
            }
            $item = (object) array(
                'id'          => self::repo() . '/' . $slug,
                'slug'        => $slug,
                'plugin'      => $plugin['file'],
                'new_version' => $release['version'],
                'url'         => $release['url'],
                'package'     => $release['assets'][$slug],
            );
            if (version_compare($release['version'], $plugin['version'], '>')) {
                $transient->response[$plugin['file']] = $item;
            } else {
                $transient->no_update[$plugin['file']] = $item;
            }
        }
        return $transient;
    }

    public static function themes($transient) {
        if (!is_object($transient)) {
            return $transient;
        }
        $release = self::release();
        $installed = Next_Woo_Suite::theme_version();
        $slug = Next_Woo_Suite::THEME;
        if (!$release || !$installed || empty($release['assets'][$slug])) {
            return $transient;
        }
        if (version_compare($release['version'], $installed, '>')) {
            $transient->response[$slug] = array(
                'theme'       => $slug,
                'new_version' => $release['version'],
                'url'         => $release['url'],
                'package'     => $release['assets'][$slug],
            );
        }
        return $transient;
    }

    /** "View details" popup for suite plugins. */
    public static function plugin_info($result, $action, $args) {
        if ($action !== 'plugin_information' || empty($args->slug) || !isset(Next_Woo_Suite::PLUGINS[$args->slug])) {
            return $result;
        }
        $release = self::release();
        if (!$release) {
            return $result;
        }
        return (object) array(
            'name'          => $args->slug,
            'slug'          => $args->slug,
            'version'       => $release['version'],
            'homepage'      => $release['url'],
            'last_updated'  => $release['published'],
            'download_link' => isset($release['assets'][$args->slug]) ? $release['assets'][$args->slug] : '',
            'sections'      => array(
                'changelog' => '<pre>' . esc_html($release['notes']) . '</pre>',
            ),
        );
    }

    /** Adds the token to downloads from the private repo's API. */
    public static function auth($args, $url) {
        $token = self::token();
        if ($token && strpos($url, 'https://api.github.com/repos/' . self::repo() . '/releases/assets/') === 0) {
            $args['headers']['Authorization'] = 'Bearer ' . $token;
            $args['headers']['Accept'] = 'application/octet-stream';
        }
        return $args;
    }

    /**
     * The release zips already contain the right top folder ({slug}/); this
     * only guards against archives that unpack under another name.
     */
    public static function fix_folder($source, $remote_source, $upgrader, $extra = array()) {
        global $wp_filesystem;
        $slug = null;
        if (!empty($extra['plugin'])) {
            $folder = dirname($extra['plugin']);
            $slug = isset(Next_Woo_Suite::PLUGINS[$folder]) ? $folder : null;
        } elseif (!empty($extra['theme']) && $extra['theme'] === Next_Woo_Suite::THEME) {
            $slug = Next_Woo_Suite::THEME;
        }
        if (!$slug || basename(untrailingslashit($source)) === $slug || !$wp_filesystem) {
            return $source;
        }
        $target = trailingslashit($remote_source) . $slug . '/';
        return $wp_filesystem->move($source, $target, true) ? $target : $source;
    }

    public static function maybe_flush() {
        if (isset($_GET['force-check'])) {
            delete_site_transient(self::CACHE);
        }
    }
}
