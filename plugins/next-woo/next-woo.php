<?php
/**
 * Plugin Name: Next Woo
 * Description: Core of the Next Woo suite: updates the suite plugins and theme from GitHub Releases and reports the installed versions to the Next.js storefront.
 * Version: 2.2.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: AlkyePaul
 * License: MIT
 * Text Domain: next-woo
 */

if (!defined('ABSPATH')) {
    exit;
}

define('NEXT_WOO_VERSION', '2.2.0');
define('NEXT_WOO_FILE', __FILE__);

/*
 * Optional constants in wp-config.php:
 *   NEXT_WOO_UPDATE_REPO   "owner/repo" of the releases (default AlkyePaul/next-woo-wp)
 *   NEXT_WOO_GITHUB_TOKEN  token with read access, needed only if the repo is private
 */

require_once __DIR__ . '/includes/class-updater.php';
require_once __DIR__ . '/includes/class-info.php';

Next_Woo_Updater::init();
Next_Woo_Info::init();
