<?php
/**
 * Plugin Name: seljeDrive Document Library for OneDrive
 * Plugin URI: https://wordpress.org/plugins/seljedrive-document-library-for-onedrive/
 * Description: Displays a OneDrive Personal folder (shared link) as an explorer-style document library via shortcode.
 * Version: 1.0.2
 * Text Domain: seljedrive-document-library-for-onedrive
 * Domain Path: /languages
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Author: Tormod Seljenes
 * Author URI: https://seljenes.no
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SODL_PLUGIN_VERSION', '1.0.2');
define('SODL_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SODL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SODL_DONATION_URL', 'https://buymeacoffee.com/seljesoft');
define('SODL_OPTIONS_CLIENT_ID', 'sodl_client_id');
define('SODL_OPTIONS_CLIENT_SECRET', 'sodl_client_secret');
define('SODL_OPTIONS_TOKEN', 'sodl_token');
define('SODL_OPTIONS_LIBRARIES', 'sodl_libraries');
define('SODL_TEXT_DOMAIN', 'seljedrive-document-library-for-onedrive');

require_once SODL_PLUGIN_DIR . 'includes/class-sodl-plugin.php';
require_once SODL_PLUGIN_DIR . 'includes/class-sodl-admin.php';
require_once SODL_PLUGIN_DIR . 'includes/class-sodl-rest.php';
require_once SODL_PLUGIN_DIR . 'includes/class-sodl-onedrive.php';
require_once SODL_PLUGIN_DIR . 'includes/class-sodl-token-store.php';
require_once SODL_PLUGIN_DIR . 'includes/class-sodl-crypto.php';
require_once SODL_PLUGIN_DIR . 'includes/class-sodl-library-store.php';

if (!function_exists('sodl_plugin_action_links')) {
    function sodl_plugin_action_links($links): array
    {
        if (!current_user_can('manage_options')) {
            return is_array($links) ? $links : [];
        }

        $url = admin_url('options-general.php?page=' . SODL_Admin::ADMIN_PAGE_SLUG);
        $settings = '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'seljedrive-document-library-for-onedrive') . '</a>';

        $links = is_array($links) ? $links : [];
        array_unshift($links, $settings);
        return $links;
    }
}

add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'sodl_plugin_action_links');

add_action('plugins_loaded', static function () {
    $crypto = new SODL_Crypto();
    $token_store = new SODL_Token_Store($crypto);
    $libraries = new SODL_Library_Store();
    $drive = new SODL_OneDrive($token_store, $crypto);

    $plugin = new SODL_Plugin(
        new SODL_Admin($token_store, $libraries, $drive, $crypto),
        new SODL_Rest($libraries, $drive)
    );

    $plugin->init();
});
