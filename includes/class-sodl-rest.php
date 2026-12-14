<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SODL_Rest
{
    private SODL_Library_Store $libraries;
    private SODL_OneDrive $drive;

    public function __construct(SODL_Library_Store $libraries, SODL_OneDrive $drive)
    {
        $this->libraries = $libraries;
        $this->drive = $drive;
    }

    public function register_routes(): void
    {
        register_rest_route('sodl/v1', '/library/(?P<id>[a-f0-9\-]{36})/children', [
            'methods' => 'GET',
            'callback' => [$this, 'children'],
            'permission_callback' => [$this, 'permission'],
            'args' => [
                'ref' => [
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);

        register_rest_route('sodl/v1', '/library/(?P<id>[a-f0-9\-]{36})/search', [
            'methods' => 'GET',
            'callback' => [$this, 'search'],
            'permission_callback' => [$this, 'permission'],
            'args' => [
                'q' => [
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);

        register_rest_route('sodl/v1', '/library/(?P<id>[a-f0-9\-]{36})/open', [
            'methods' => 'GET',
            'callback' => [$this, 'open'],
            'permission_callback' => [$this, 'permission'],
            'args' => [
                'ref' => [
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);

        register_rest_route('sodl/v1', '/library/(?P<id>[a-f0-9\-]{36})/download', [
            'methods' => 'GET',
            'callback' => [$this, 'download'],
            'permission_callback' => [$this, 'permission'],
            'args' => [
                'ref' => [
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);
    }

    private function check_rate_limit()
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        if ($ip === '') {
            return true;
        }
        $key = 'sodl_rl_' . md5($ip);
        $now = time();

        // Fixed one-minute window: the expiry must not be extended on every request,
        // otherwise steady browsing would never reset the counter.
        $window = get_transient($key);
        if (!is_array($window) || !isset($window['start'], $window['count']) || (int)$window['start'] + MINUTE_IN_SECONDS <= $now) {
            $window = ['start' => $now, 'count' => 0];
        }

        if ((int)$window['count'] >= 60) {
            return new WP_Error(
                'rate_limit_exceeded',
                __('Too many requests. Please try again later.', 'seljedrive-document-library-for-onedrive'),
                ['status' => 429]
            );
        }

        $window['count'] = (int)$window['count'] + 1;
        set_transient($key, $window, max(1, (int)$window['start'] + MINUTE_IN_SECONDS - $now));
        return true;
    }

    public function permission(WP_REST_Request $request)
    {
        $rate = $this->check_rate_limit();
        if (is_wp_error($rate)) {
            return $rate;
        }

        $id = (string)$request['id'];

        $library = $this->libraries->get($id);
        if (!$library) {
            return false;
        }

        if (!self::current_user_can_access_library($library)) {
            return false;
        }

        $mode = (string)($library['access_mode'] ?? 'public');
        if ($mode === 'public') {
            return true;
        }

        $nonce = (string)$request->get_header('X-WP-Nonce');
        return $nonce !== '' && wp_verify_nonce($nonce, 'wp_rest');
    }

    public static function current_user_can_access_library(array $library): bool
    {
        $mode = (string)($library['access_mode'] ?? 'public');
        if ($mode === 'public') {
            return true;
        }

        if ($mode === 'logged_in') {
            return is_user_logged_in();
        }

        if ($mode === 'roles') {
            if (!is_user_logged_in()) {
                return false;
            }
            $allowed = $library['allowed_roles'] ?? [];
            if (!is_array($allowed) || empty($allowed)) {
                return false;
            }
            $user = wp_get_current_user();
            $roles = is_array($user->roles) ? $user->roles : [];
            return (bool)array_intersect($allowed, $roles);
        }

        return false;
    }

    private function sign_ref(string $library_id, array $payload): string
    {
        $payload['libraryId'] = $library_id;
        $json = wp_json_encode($payload);
        if (!is_string($json)) {
            return '';
        }
        $b64 = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $b64, wp_salt('auth'));
        return $b64 . '.' . $sig;
    }

    private function verify_ref(string $library_id, string $ref): ?array
    {
        $parts = explode('.', $ref);
        if (count($parts) !== 2) {
            return null;
        }
        [$b64, $sig] = $parts;
        $expected = hash_hmac('sha256', $b64, wp_salt('auth'));
        if (!hash_equals($expected, $sig)) {
            return null;
        }
        $json = base64_decode(strtr($b64, '-_', '+/'), true);
        if ($json === false) {
            return null;
        }
        $payload = json_decode($json, true);
        if (!is_array($payload)) {
            return null;
        }

        $ref_library_id = (string)($payload['libraryId'] ?? '');
        if ($ref_library_id === '' || !hash_equals($library_id, $ref_library_id)) {
            return null;
        }

        return $payload;
    }

    private function get_root_folder(array $library): array
    {
        $cache_key = 'sodl_root_' . md5($library['id'] . '|' . (string)($library['share_url'] ?? ''));
        $cached = (string)get_transient($cache_key);
        if ($cached !== '') {
            $data = json_decode($cached, true);
            if (is_array($data) && !empty($data['driveId']) && !empty($data['itemId'])) {
                return $data;
            }
        }

        $root = $this->drive->resolve_share((string)($library['share_url'] ?? ''));
        if (!empty($root['error'])) {
            return ['error' => (string)$root['error'], 'detail' => $root];
        }

        $drive_id = (string)($root['driveId'] ?? '');
        $item_id = (string)($root['itemId'] ?? '');
        if ($drive_id === '' || $item_id === '') {
            return ['error' => 'invalid_root'];
        }

        $mode = (string)($library['access_mode'] ?? 'public');
        if ($mode === 'public') {
            $status = $this->drive->public_item_status($drive_id, $item_id);
            if (!empty($status['error'])) {
                return ['error' => (string)$status['error'], 'detail' => $status['detail'] ?? null];
            }

            if (empty($status['isPublic'])) {
                return ['error' => 'folder_not_public'];
            }
        }

        if (empty($root['isFolder'])) {
            return ['error' => 'not_a_folder'];
        }

        $store = [
            'driveId' => $drive_id,
            'itemId' => $item_id,
        ];

        if ($store['driveId'] === '' || $store['itemId'] === '') {
            return ['error' => 'invalid_root'];
        }

        set_transient($cache_key, wp_json_encode($store), 5 * MINUTE_IN_SECONDS);
        return $store;
    }

    private function build_item(string $library_id, string $fallback_drive_id, array $item, array $data): array
    {
        $is_folder = !empty($item['folder']);
        $mime = (string)($item['file']['mimeType'] ?? '');

        $thumb = '';
        if (!empty($item['thumbnails']) && is_array($item['thumbnails'])) {
            $first = $item['thumbnails'][0] ?? null;
            if (is_array($first)) {
                $thumb = (string)($first['medium']['url'] ?? $first['small']['url'] ?? '');
            }
        }

        return [
            'name' => (string)($item['name'] ?? ''),
            'isFolder' => $is_folder,
            'size' => (int)($item['size'] ?? 0),
            'modified' => (string)($item['lastModifiedDateTime'] ?? ''),
            'webUrl' => (string)($item['webUrl'] ?? ''),
            'downloadUrl' => (string)($item['@microsoft.graph.downloadUrl'] ?? ''),
            'thumbnailUrl' => $thumb,
            'mimeType' => $mime,
            'ref' => $this->sign_ref($library_id, [
                'driveId' => (string)($data['driveId'] ?? $fallback_drive_id),
                'itemId' => (string)($item['id'] ?? ''),
                'isFolder' => $is_folder,
                'mimeType' => $mime,
            ]),
        ];
    }

    private function filter_by_ext(array $items, array $library): array
    {
        $allowed_exts = isset($library['allowed_exts']) && is_array($library['allowed_exts']) ? $library['allowed_exts'] : [];
        if (empty($allowed_exts)) {
            return $items;
        }
        $allowed_exts = array_map('strtolower', $allowed_exts);
        return array_values(array_filter($items, static function ($it) use ($allowed_exts) {
            if (!is_array($it) || !empty($it['isFolder'])) {
                return !empty($it['isFolder']);
            }
            $ext = strtolower((string)pathinfo((string)($it['name'] ?? ''), PATHINFO_EXTENSION));
            return $ext !== '' && in_array($ext, $allowed_exts, true);
        }));
    }

    private function rest_error(string $code, string $reason = '', $detail = null, int $status = 400): WP_REST_Response
    {
        $body = ['error' => $code];
        if ($reason !== '') {
            $body['reason'] = $reason;
        }
        if ($detail !== null) {
            $body['detail'] = $detail;
        }
        return new WP_REST_Response($body, $status);
    }

    public function children(WP_REST_Request $request)
    {
        $id = (string)$request['id'];
        $library = $this->libraries->get($id);
        if (!$library) {
            return $this->rest_error('library_not_found', '', null, 404);
        }
        $library['id'] = $id;

        $ref = (string)$request->get_param('ref');
        $drive_id = '';
        $item_id = '';

        if ($ref !== '') {
            $payload = $this->verify_ref($id, $ref);
            if ($payload && !empty($payload['driveId']) && !empty($payload['itemId'])) {
                $drive_id = (string)$payload['driveId'];
                $item_id = (string)$payload['itemId'];
            }
        } else {
            $root = $this->get_root_folder($library);
            $drive_id = (string)($root['driveId'] ?? '');
            $item_id = (string)($root['itemId'] ?? '');
        }

        if ($drive_id === '' || $item_id === '') {
            if (!isset($root)) {
                $root = $this->get_root_folder($library);
            }
            return $this->rest_error('invalid_root_folder', (string)($root['error'] ?? 'unknown'), $root['detail'] ?? null, 400);
        }

        $data = $this->drive->list_children($drive_id, $item_id);
        if (!empty($data['error'])) {
            return $this->rest_error((string)$data['error'], '', $data['detail'] ?? null, 500);
        }

        $items = [];
        foreach (($data['items'] ?? []) as $item) {
            if (is_array($item)) {
                $items[] = $this->build_item($id, $drive_id, $item, $data);
            }
        }

        $items = $this->filter_by_ext($items, $library);

        usort($items, static function ($a, $b) {
            if ($a['isFolder'] && !$b['isFolder']) {
                return -1;
            }
            if (!$a['isFolder'] && $b['isFolder']) {
                return 1;
            }
            return strcasecmp((string)$a['name'], (string)$b['name']);
        });

        return new WP_REST_Response(['items' => $items], 200);
    }

    public function search(WP_REST_Request $request)
    {
        $id = (string)$request['id'];
        $library = $this->libraries->get($id);
        if (!$library) {
            return $this->rest_error('library_not_found', '', null, 404);
        }
        $library['id'] = $id;

        $q = sanitize_text_field((string)$request->get_param('q'));
        $q = mb_substr($q, 0, 255);
        if ($q === '') {
            return new WP_REST_Response(['items' => []], 200);
        }

        $root = $this->get_root_folder($library);
        $drive_id = (string)($root['driveId'] ?? '');
        $item_id = (string)($root['itemId'] ?? '');
        if ($drive_id === '' || $item_id === '') {
            return $this->rest_error('invalid_root_folder', (string)($root['error'] ?? 'unknown'), $root['detail'] ?? null, 400);
        }

        $data = $this->drive->list_all_items($drive_id, $item_id);
        if (!empty($data['error'])) {
            return $this->rest_error((string)$data['error'], '', $data['detail'] ?? null, 500);
        }

        $q_lower = mb_strtolower($q);
        $items = [];
        foreach (($data['items'] ?? []) as $raw) {
            if (!is_array($raw) || !empty($raw['folder'])) {
                continue;
            }
            if (mb_strpos(mb_strtolower((string)($raw['name'] ?? '')), $q_lower) === false) {
                continue;
            }
            $items[] = $this->build_item($id, $drive_id, $raw, $data);
        }

        return new WP_REST_Response(['items' => $this->filter_by_ext($items, $library)], 200);
    }

    public function open(WP_REST_Request $request)
    {
        $id = (string)$request['id'];
        $library = $this->libraries->get($id);
        if (!$library) {
            return $this->rest_error('library_not_found', '', null, 404);
        }

        if (!empty($library['hide_open'])) {
            return $this->rest_error('open_disabled', '', null, 403);
        }

        $ref = (string)$request->get_param('ref');
        $payload = $this->verify_ref($id, $ref);
        if (!$payload || empty($payload['driveId']) || empty($payload['itemId'])) {
            return $this->rest_error('invalid_ref', '', null, 400);
        }

        $item = $this->drive->get_item((string)$payload['driveId'], (string)$payload['itemId']);
        if (!empty($item['error'])) {
            return $this->rest_error((string)$item['error'], '', $item['detail'] ?? null, 500);
        }

        $web = (string)($item['webUrl'] ?? '');
        if ($web === '') {
            return $this->rest_error('no_web_url', '', null, 400);
        }

        return new WP_REST_Response(['redirect' => $web], 200);
    }

    public function download(WP_REST_Request $request)
    {
        $id = (string)$request['id'];
        $library = $this->libraries->get($id);
        if (!$library) {
            return $this->rest_error('library_not_found', '', null, 404);
        }

        if (!empty($library['hide_download'])) {
            return $this->rest_error('download_disabled', '', null, 403);
        }

        $ref = (string)$request->get_param('ref');
        $payload = $this->verify_ref($id, $ref);
        if (!$payload || empty($payload['driveId']) || empty($payload['itemId'])) {
            return $this->rest_error('invalid_ref', '', null, 400);
        }

        $item = $this->drive->get_item((string)$payload['driveId'], (string)$payload['itemId']);
        if (!empty($item['error'])) {
            return $this->rest_error((string)$item['error'], '', $item['detail'] ?? null, 500);
        }

        $download = (string)($item['@microsoft.graph.downloadUrl'] ?? '');
        if ($download === '') {
            $download = (string)($item['webUrl'] ?? '');
        }

        if ($download === '') {
            return $this->rest_error('no_download_url', '', null, 400);
        }

        return new WP_REST_Response(['redirect' => $download], 200);
    }
}
