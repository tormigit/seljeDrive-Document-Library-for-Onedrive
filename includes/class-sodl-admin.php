<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SODL_Admin
{
    public const ADMIN_PAGE_SLUG = 'seljedrive-document-library-for-onedrive';

    private const OAUTH_PENDING_TRANSIENT_PREFIX = 'sodl_oauth_pending_';
    private const OAUTH_LAST_ERROR_TRANSIENT_PREFIX = 'sodl_oauth_last_error_';

    private SODL_Token_Store $tokens;
    private SODL_Library_Store $libraries;
    private SODL_OneDrive $drive;
    private SODL_Crypto $crypto;

    public function __construct(SODL_Token_Store $tokens, SODL_Library_Store $libraries, SODL_OneDrive $drive, SODL_Crypto $crypto)
    {
        $this->tokens = $tokens;
        $this->libraries = $libraries;
        $this->drive = $drive;
        $this->crypto = $crypto;
    }

    private function available_locales(): array
    {
        $locales = ['en_US', (string)get_locale()];

        if (function_exists('get_available_languages')) {
            $locales = array_merge($locales, (array)get_available_languages());
        }

        $prefix = SODL_TEXT_DOMAIN . '-';
        $mo_files = glob(SODL_PLUGIN_DIR . 'languages/' . $prefix . '*.mo');
        if (is_array($mo_files)) {
            foreach ($mo_files as $mo) {
                $locale = substr(basename($mo, '.mo'), strlen($prefix));
                if ($locale !== '') {
                    $locales[] = $locale;
                }
            }
        }

        return array_values(array_unique(array_filter($locales)));
    }

    private function get_decrypted_secret(): string
    {
        $raw = (string)get_option(SODL_OPTIONS_CLIENT_SECRET, '');
        if (strpos($raw, 'sodl_enc:') === 0) {
            return $this->crypto->decrypt(substr($raw, 9));
        }
        return $raw;
    }

    private function is_guid(string $value): bool
    {
        return preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $value) === 1;
    }

    private function validate_credentials(string $client_id, string $client_secret): array
    {
        $errors = [];

        if ($client_id === '' || !$this->is_guid($client_id)) {
            $errors[] = 'client_id';
        }

        if ($client_secret === '') {
            $errors[] = 'client_secret_missing';
        } elseif ($this->is_guid($client_secret)) {
            $errors[] = 'client_secret_looks_like_id';
        }

        return $errors;
    }

    public function register_menu(): void
    {
        add_options_page(
            'seljeDrive Document Library for OneDrive',
            'seljeDrive Document Library for OneDrive',
            'manage_options',
            self::ADMIN_PAGE_SLUG,
            [$this, 'render_settings_page']
        );

        add_submenu_page(
            null,
            __('seljeDrive Documentation', 'seljedrive-document-library-for-onedrive'),
            __('seljeDrive Documentation', 'seljedrive-document-library-for-onedrive'),
            'manage_options',
            self::ADMIN_PAGE_SLUG . '-readme',
            [$this, 'render_readme_page']
        );
    }

    private function build_readme_html(): string
    {
        $path = SODL_PLUGIN_DIR . 'readme.txt';
        if (!is_readable($path)) {
            return '<p>' . esc_html__('Documentation file not found.', 'seljedrive-document-library-for-onedrive') . '</p>';
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        $raw = (string)file_get_contents($path);
        $lines = explode("\n", str_replace("\r\n", "\n", $raw));

        $html = '';
        $in_list = false;
        foreach ($lines as $line) {
            $line = rtrim($line);
            if (preg_match('/^== (.+?) ==$/', $line, $m)) {
                if ($in_list) { $html .= '</ul>'; $in_list = false; }
                $html .= '<h2 style="border-bottom:1px solid #dcdcde;padding-bottom:8px">' . esc_html($m[1]) . '</h2>';
            } elseif (preg_match('/^= (.+?) =$/', $line, $m)) {
                if ($in_list) { $html .= '</ul>'; $in_list = false; }
                $html .= '<h3>' . esc_html($m[1]) . '</h3>';
            } elseif (preg_match('/^\* (.+)$/', $line, $m)) {
                if (!$in_list) { $html .= '<ul style="list-style:disc;margin-left:20px">'; $in_list = true; }
                $html .= '<li>' . esc_html($m[1]) . '</li>';
            } elseif ($line === '') {
                if ($in_list) { $html .= '</ul>'; $in_list = false; }
                $html .= '<br>';
            } else {
                if ($in_list) { $html .= '</ul>'; $in_list = false; }
                $html .= '<p style="margin:0 0 4px">' . esc_html($line) . '</p>';
            }
        }
        if ($in_list) { $html .= '</ul>'; }
        return $html;
    }

    public function render_readme_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $allowed = [
            'h2' => ['style' => []], 'h3' => [], 'ul' => ['style' => []],
            'li' => [], 'br' => [], 'p' => ['style' => []],
        ];

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Documentation', 'seljedrive-document-library-for-onedrive') . '</h1>';
        echo '<div style="max-width:760px;background:#fff;padding:24px 28px;border:1px solid #dcdcde;border-radius:6px;margin-top:16px;font-size:14px;line-height:1.7">';
        echo wp_kses($this->build_readme_html(), $allowed);
        echo '</div></div>';
    }

    public function enqueue_assets(string $hook): void
    {
        if ($hook !== 'settings_page_' . self::ADMIN_PAGE_SLUG) {
            return;
        }
        wp_enqueue_style('sodl-admin', SODL_PLUGIN_URL . 'assets/admin.css', [], SODL_PLUGIN_VERSION);
        wp_enqueue_script('sodl-admin', SODL_PLUGIN_URL . 'assets/admin.js', [], SODL_PLUGIN_VERSION, true);
        wp_localize_script('sodl-admin', 'sodlAdmin', [
            'copy' => __('Copy', 'seljedrive-document-library-for-onedrive'),
            'copied' => __('Copied', 'seljedrive-document-library-for-onedrive'),
            'copy_shortcode' => __('Copy shortcode', 'seljedrive-document-library-for-onedrive'),
        ]);
    }

    private function redirect_uri(): string
    {
        return admin_url('options-general.php?page=' . self::ADMIN_PAGE_SLUG);
    }

    private function oauth_redirect_uri(): string
    {
        return admin_url('options-general.php');
    }

    private function oauth_pending_key(): string
    {
        return self::OAUTH_PENDING_TRANSIENT_PREFIX . get_current_user_id();
    }

    private function oauth_last_error_key(): string
    {
        return self::OAUTH_LAST_ERROR_TRANSIENT_PREFIX . get_current_user_id();
    }

    private function connect_url(): string
    {
        $state = wp_create_nonce('sodl_oauth_' . get_current_user_id());
        set_transient($this->oauth_pending_key(), 1, 10 * MINUTE_IN_SECONDS);
        return $this->drive->authorize_url($this->oauth_redirect_uri(), $state);
    }

    public function handle_postbacks(): void
    {
        if (!is_admin() || !current_user_can('manage_options')) {
            return;
        }

        if (!isset($_POST['sodl_action'])) {
            return;
        }

        check_admin_referer('sodl_settings');

        $post = wp_unslash($_POST);
        $action = sanitize_text_field((string)($post['sodl_action'] ?? ''));

        if ($action === 'save_app') {
            $client_id = sanitize_text_field((string)($post['client_id'] ?? ''));
            $new_secret = (string)($post['client_secret'] ?? '');
            $new_secret = trim($new_secret);

            $errors = $this->validate_credentials($client_id, $new_secret === '' ? $this->get_decrypted_secret() : $new_secret);
            if (!empty($errors)) {
                wp_safe_redirect($this->redirect_uri() . '&cred_error=' . rawurlencode(implode(',', $errors)));
                exit;
            }

            update_option(SODL_OPTIONS_CLIENT_ID, $client_id, false);
            if ($new_secret !== '') {
                update_option(SODL_OPTIONS_CLIENT_SECRET, 'sodl_enc:' . $this->crypto->encrypt($new_secret), false);
                update_option('sodl_salt_hash', hash('sha256', wp_salt('auth')), false);
            }
            wp_safe_redirect($this->redirect_uri() . '&updated=1');
            exit;
        }

        if ($action === 'disconnect') {
            $this->tokens->clear();
            delete_option('sodl_salt_hash');
            wp_safe_redirect($this->redirect_uri() . '&disconnected=1');
            exit;
        }

        if ($action === 'save_library') {
            $id = sanitize_text_field((string)($post['library_id'] ?? ''));
            if ($id === '') {
                $id = $this->libraries->new_id();
            }

            $name = sanitize_text_field((string)($post['library_name'] ?? ''));
            $share_url = esc_url_raw((string)($post['share_url'] ?? ''));
            $access_mode = sanitize_text_field((string)($post['access_mode'] ?? 'public'));

            if (!in_array($access_mode, ['public', 'logged_in', 'roles'], true)) {
                $access_mode = 'public';
            }

            $allowed_roles = [];
            if ($access_mode === 'roles' && isset($post['allowed_roles']) && is_array($post['allowed_roles'])) {
                foreach ($post['allowed_roles'] as $r) {
                    $allowed_roles[] = sanitize_text_field((string)$r);
                }
            }

            $hide_open = !empty($post['hide_open']);
            $hide_download = !empty($post['hide_download']);
            $remove_header = !empty($post['remove_header']);
            $use_thumbnails = !empty($post['use_thumbnails']);

            $frontend_locale = sanitize_text_field((string)($post['frontend_locale'] ?? ''));
            $allowed_locales = $this->available_locales();
            if ($frontend_locale !== '' && !in_array($frontend_locale, $allowed_locales, true)) {
                $frontend_locale = '';
            }

            $root_label = sanitize_text_field((string)($post['root_label'] ?? ''));

            $allowed_exts = [];
            $raw_exts = sanitize_text_field((string)($post['allowed_exts'] ?? ''));
            if ($raw_exts !== '') {
                foreach (explode(',', $raw_exts) as $ext) {
                    $ext = strtolower(trim((string)$ext));
                    $ext = preg_replace('/[^a-z0-9]/', '', $ext);
                    if ($ext !== '') {
                        $allowed_exts[] = $ext;
                    }
                }
                $allowed_exts = array_values(array_unique($allowed_exts));
            }

            $library = [
                'name' => $name,
                'share_url' => $share_url,
                'access_mode' => $access_mode,
                'allowed_roles' => $allowed_roles,
                'hide_open' => $hide_open,
                'hide_download' => $hide_download,
                'remove_header' => $remove_header,
                'use_thumbnails' => $use_thumbnails,
                'frontend_locale' => $frontend_locale,
                'root_label' => $root_label,
                'allowed_exts' => $allowed_exts,
            ];

            $this->libraries->upsert($id, $library);
            wp_safe_redirect($this->redirect_uri() . '&library_saved=1');
            exit;
        }

        if ($action === 'delete_library') {
            $id = sanitize_text_field((string)($post['library_id'] ?? ''));
            if ($id !== '') {
                $this->libraries->delete($id);
            }
            wp_safe_redirect($this->redirect_uri() . '&library_deleted=1');
            exit;
        }
    }

    public function handle_oauth_callback(): void
    {
        if (!is_admin() || !current_user_can('manage_options')) {
            return;
        }

        $get = wp_unslash($_GET);

        if (!isset($get['code'], $get['state'])) {
            return;
        }

        if (!get_transient($this->oauth_pending_key())) {
            return;
        }

        delete_transient($this->oauth_pending_key());

        $state = sanitize_text_field((string)($get['state'] ?? ''));
        if (!wp_verify_nonce($state, 'sodl_oauth_' . get_current_user_id())) {
            wp_safe_redirect($this->redirect_uri() . '&oauth_error=state');
            exit;
        }

        $code = sanitize_text_field((string)($get['code'] ?? ''));
        $token = $this->drive->exchange_code($code, $this->oauth_redirect_uri());

        if (!empty($token['access_token'])) {
            $this->tokens->set($token);
            wp_safe_redirect($this->redirect_uri() . '&connected=1');
            exit;
        }

        set_transient($this->oauth_last_error_key(), $token, 10 * MINUTE_IN_SECONDS);
        wp_safe_redirect($this->redirect_uri() . '&oauth_error=token');
        exit;
    }

    public function render_settings_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $client_id = (string)get_option(SODL_OPTIONS_CLIENT_ID, '');
        $client_secret = $this->get_decrypted_secret();
        $token = $this->tokens->get();
        $connected = is_array($token) && !empty($token['access_token']);

        $libraries_for_table = $this->libraries->all();
        $roles = wp_roles()->roles;
        $redirect_uri = $this->redirect_uri();
        $oauth_redirect_uri = $this->oauth_redirect_uri();

        $cred_errors = $this->validate_credentials($client_id, $client_secret);
        $can_connect = !$connected && empty($cred_errors);
        $connect_url = $can_connect ? $this->connect_url() : '';
        $donation_url = SODL_DONATION_URL;
        $plugin_version = SODL_PLUGIN_VERSION;
        $readme_url = admin_url('options-general.php?page=' . self::ADMIN_PAGE_SLUG . '-readme');
        $readme_html = $this->build_readme_html();

        $get = wp_unslash($_GET);
        $edit_id = isset($get['edit_library']) ? sanitize_text_field((string)$get['edit_library']) : '';
        $edit_lib = $edit_id ? $this->libraries->get($edit_id) : null;

        $lib_id = $edit_id ?: '';
        $lib_name = (string)($edit_lib['name'] ?? '');
        $lib_share = (string)($edit_lib['share_url'] ?? '');
        $lib_mode = (string)($edit_lib['access_mode'] ?? 'public');
        $lib_roles = $edit_lib && isset($edit_lib['allowed_roles']) && is_array($edit_lib['allowed_roles']) ? $edit_lib['allowed_roles'] : [];
        $lib_hide_open = !empty($edit_lib['hide_open']);
        $lib_hide_download = !empty($edit_lib['hide_download']);
        $lib_remove_header = !empty($edit_lib['remove_header']);
        $lib_use_thumbnails = !empty($edit_lib['use_thumbnails']);
        $lib_frontend_locale = (string)($edit_lib['frontend_locale'] ?? '');
        $lib_root_label = (string)($edit_lib['root_label'] ?? '');
        $lib_allowed_exts = $edit_lib && isset($edit_lib['allowed_exts']) && is_array($edit_lib['allowed_exts']) ? implode(',', $edit_lib['allowed_exts']) : '';

        $edit_nonce = isset($get['_wpnonce']) ? sanitize_text_field((string)$get['_wpnonce']) : '';
        if ($edit_id !== '' && !wp_verify_nonce($edit_nonce, 'sodl_edit_library')) {
            $edit_id = $lib_id = $lib_name = $lib_share = $lib_frontend_locale = $lib_root_label = $lib_allowed_exts = '';
            $edit_lib = null;
            $lib_mode = 'public';
            $lib_roles = [];
            $lib_hide_open = $lib_hide_download = $lib_remove_header = $lib_use_thumbnails = false;
        }

        $available_locales = $this->available_locales();

        $show_salt_warning = $connected && (string)get_option('sodl_salt_hash', '') !== hash('sha256', wp_salt('auth'));
        $show_token_error = $connected && !$show_salt_warning && !$this->drive->is_token_valid();

        $notice = '';
        $notice_type = 'success';
        if (isset($get['updated'])) {
            $notice = __('Settings saved.', 'seljedrive-document-library-for-onedrive');
        } elseif (isset($get['cred_error'])) {
            $cred_error = sanitize_text_field((string)($get['cred_error'] ?? ''));
            $notice_type = 'error';
            if (strpos($cred_error, 'client_id') !== false) {
                $notice = __('Client ID looks invalid. Use the Application (client) ID (a GUID), not the client secret value.', 'seljedrive-document-library-for-onedrive');
            } elseif (strpos($cred_error, 'client_secret_looks_like_id') !== false) {
                $notice = __('Client secret value looks invalid. Use the client secret VALUE, not the Secret ID.', 'seljedrive-document-library-for-onedrive');
            } else {
                $notice = __('Please enter a valid Client ID and client secret value, then click Save.', 'seljedrive-document-library-for-onedrive');
            }
        } elseif (isset($get['connected'])) {
            $notice = __('Connected successfully.', 'seljedrive-document-library-for-onedrive');
        } elseif (isset($get['disconnected'])) {
            $notice = __('Disconnected.', 'seljedrive-document-library-for-onedrive');
            $notice_type = 'warning';
        } elseif (isset($get['library_saved'])) {
            $notice = __('Library saved.', 'seljedrive-document-library-for-onedrive');
        } elseif (isset($get['library_deleted'])) {
            $notice = __('Library deleted.', 'seljedrive-document-library-for-onedrive');
        } elseif (isset($get['oauth_error'])) {
            $oauth_err = sanitize_text_field((string)($get['oauth_error'] ?? ''));
            if ($oauth_err === 'state') {
                $notice = __('OAuth error: invalid state. Please try connecting again.', 'seljedrive-document-library-for-onedrive');
            } else {
                $notice = __('OAuth error: failed to obtain token. Check your credentials and try again.', 'seljedrive-document-library-for-onedrive');

                $last_error = get_transient($this->oauth_last_error_key());
                if (is_array($last_error)) {
                    delete_transient($this->oauth_last_error_key());

                    $status = isset($last_error['status']) ? (string)$last_error['status'] : '';
                    $body = $last_error['body'] ?? null;

                    $err = '';
                    $desc = '';
                    if (is_array($body)) {
                        $err = (string)($body['error'] ?? '');
                        $desc = (string)($body['error_description'] ?? '');
                    } elseif (is_string($body)) {
                        $desc = $body;
                    }

                    $extra = trim(($err !== '' ? $err : '') . ($desc !== '' ? ': ' . $desc : ''));
                    if ($extra !== '' || $status !== '') {
                        $notice .= ' ' . trim('(' . ($status !== '' ? 'HTTP ' . $status . ($extra !== '' ? ' - ' : '') : '') . $extra . ')');
                    }
                }
            }
            $notice_type = 'error';
        }

        $confirm_delete = __('Delete this library?', 'seljedrive-document-library-for-onedrive');
        $copy_label = __('Copy', 'seljedrive-document-library-for-onedrive');
        $copy_shortcode_title = __('Copy shortcode', 'seljedrive-document-library-for-onedrive');

        include SODL_PLUGIN_DIR . 'templates/admin-page.php';
    }
}
