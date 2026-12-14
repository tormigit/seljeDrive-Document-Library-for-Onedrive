<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SODL_Plugin
{
    private SODL_Admin $admin;
    private SODL_Rest $rest;

    public function __construct(SODL_Admin $admin, SODL_Rest $rest)
    {
        $this->admin = $admin;
        $this->rest = $rest;
    }

    public function init(): void
    {
        add_action('admin_menu', [$this->admin, 'register_menu']);
        add_action('admin_init', [$this->admin, 'handle_postbacks']);
        add_action('admin_init', [$this->admin, 'handle_oauth_callback']);

        add_action('rest_api_init', [$this->rest, 'register_routes']);

        add_shortcode('so_doc_library', [$this, 'shortcode']);

        add_action('admin_enqueue_scripts', [$this->admin, 'enqueue_assets']);
    }

    public function shortcode($atts): string
    {
        $atts = shortcode_atts([
            'id' => '',
        ], (array)$atts);

        $library_id = sanitize_text_field((string)$atts['id']);
        if ($library_id === '') {
            return '';
        }

        $store = new SODL_Library_Store();

        $library = $store->get($library_id);
        if (!$library) {
            return '';
        }

        if (!SODL_Rest::current_user_can_access_library($library)) {
            return '';
        }

        wp_enqueue_style('sodl-frontend', SODL_PLUGIN_URL . 'assets/frontend.css', [], SODL_PLUGIN_VERSION);
        wp_enqueue_script('sodl-frontend', SODL_PLUGIN_URL . 'assets/frontend.js', [], SODL_PLUGIN_VERSION, true);

        static $did_localize = false;

        $nonce = '';
        if (is_user_logged_in()) {
            $nonce = wp_create_nonce('wp_rest');
        }

        if (!$did_localize) {
            wp_localize_script('sodl-frontend', 'SODL_DATA', [
                'restUrl' => esc_url_raw(rest_url('sodl/v1')),
                'nonce' => $nonce,
                'iconBaseUrl' => esc_url_raw(SODL_PLUGIN_URL . 'assets/icons/'),
                'strings' => [],
            ]);
            $did_localize = true;
        }

        $hide_open = !empty($library['hide_open']);
        $hide_download = !empty($library['hide_download']);
        $remove_header = !empty($library['remove_header']);
        $use_thumbnails = !empty($library['use_thumbnails']);
        $frontend_locale = (string)($library['frontend_locale'] ?? '');
        $root_label = (string)($library['root_label'] ?? '');

        $did_switch_locale = false;
        if ($frontend_locale !== '' && function_exists('switch_to_locale')) {
            $did_switch_locale = (bool)switch_to_locale($frontend_locale);
        }

        $strings = [
            'searchPlaceholder' => __('Search…', 'seljedrive-document-library-for-onedrive'),
            'search' => __('Search', 'seljedrive-document-library-for-onedrive'),
            'clear' => __('Clear', 'seljedrive-document-library-for-onedrive'),
            'root' => __('Root', 'seljedrive-document-library-for-onedrive'),
            'folder' => __('Folder', 'seljedrive-document-library-for-onedrive'),
            'name' => __('Name', 'seljedrive-document-library-for-onedrive'),
            'modified' => __('Modified', 'seljedrive-document-library-for-onedrive'),
            'size' => __('Size', 'seljedrive-document-library-for-onedrive'),
            'actions' => __('Actions', 'seljedrive-document-library-for-onedrive'),
            'noItemsFound' => __('No items found.', 'seljedrive-document-library-for-onedrive'),
            'open' => __('Open', 'seljedrive-document-library-for-onedrive'),
            'download' => __('Download', 'seljedrive-document-library-for-onedrive'),
            'loading' => __('Loading…', 'seljedrive-document-library-for-onedrive'),
            'searching' => __('Searching…', 'seljedrive-document-library-for-onedrive'),
            'failedToLoadItems' => __('Failed to load items.', 'seljedrive-document-library-for-onedrive'),
            'failedToLoadItemsHttp' => __('Failed to load items. HTTP {status}{detail}', 'seljedrive-document-library-for-onedrive'),
            'searchFailed' => __('Search failed.', 'seljedrive-document-library-for-onedrive'),
            'searchFailedHttp' => __('Search failed. HTTP {status}{detail}', 'seljedrive-document-library-for-onedrive'),
        ];

        if ($did_switch_locale && function_exists('restore_previous_locale')) {
            restore_previous_locale();
        }

        $strings_json = wp_json_encode($strings);

        $attrs = ' data-library-id="' . esc_attr($library_id) . '"';
        $attrs .= ' data-strings="' . esc_attr((string)$strings_json) . '"';
        if ($hide_open) {
            $attrs .= ' data-hide-open="1"';
        }
        if ($hide_download) {
            $attrs .= ' data-hide-download="1"';
        }
        if ($remove_header) {
            $attrs .= ' data-remove-header="1"';
        }
        if ($use_thumbnails) {
            $attrs .= ' data-use-thumbnails="1"';
        }
        if ($root_label !== '') {
            $attrs .= ' data-root-label="' . esc_attr($root_label) . '"';
        }

        return '<div class="sodl"' . $attrs . '></div>';
    }
}
