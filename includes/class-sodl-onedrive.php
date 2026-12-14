<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SODL_OneDrive
{
    private const AUTHORIZE_URL = 'https://login.microsoftonline.com/consumers/oauth2/v2.0/authorize';
    private const TOKEN_URL = 'https://login.microsoftonline.com/consumers/oauth2/v2.0/token';
    private const GRAPH_BASE = 'https://graph.microsoft.com/v1.0';

    private SODL_Token_Store $token_store;
    private SODL_Crypto $crypto;

    public function __construct(SODL_Token_Store $token_store, SODL_Crypto $crypto)
    {
        $this->token_store = $token_store;
        $this->crypto = $crypto;
    }

    private function get_client_secret(): string
    {
        $raw = (string)get_option(SODL_OPTIONS_CLIENT_SECRET, '');
        if (strpos($raw, 'sodl_enc:') === 0) {
            return $this->crypto->decrypt(substr($raw, 9));
        }
        return $raw;
    }

    public function authorize_url(string $redirect_uri, string $state): string
    {
        $client_id = (string)get_option(SODL_OPTIONS_CLIENT_ID, '');

        $scope = implode(' ', [
            'offline_access',
            'Files.Read.All',
        ]);

        $params = [
            'client_id' => $client_id,
            'redirect_uri' => $redirect_uri,
            'response_type' => 'code',
            'response_mode' => 'query',
            'scope' => $scope,
            'state' => $state,
            'prompt' => 'select_account',
        ];

        return self::AUTHORIZE_URL . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange_code(string $code, string $redirect_uri): array
    {
        $client_id = (string)get_option(SODL_OPTIONS_CLIENT_ID, '');
        $client_secret = $this->get_client_secret();

        $scope = implode(' ', [
            'offline_access',
            'Files.Read.All',
        ]);

        $resp = wp_remote_post(self::TOKEN_URL, [
            'timeout' => 20,
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            'body' => [
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'code' => $code,
                'redirect_uri' => $redirect_uri,
                'grant_type' => 'authorization_code',
                'scope' => $scope,
            ],
        ]);

        return $this->parse_token_response($resp);
    }

    public function refresh(): ?array
    {
        $token = $this->token_store->get();
        if (!$token || empty($token['refresh_token'])) {
            return null;
        }

        $client_id = (string)get_option(SODL_OPTIONS_CLIENT_ID, '');
        $client_secret = $this->get_client_secret();

        $scope = implode(' ', [
            'offline_access',
            'Files.Read.All',
        ]);

        $resp = wp_remote_post(self::TOKEN_URL, [
            'timeout' => 20,
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            'body' => [
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => (string)$token['refresh_token'],
                'grant_type' => 'refresh_token',
                'scope' => $scope,
            ],
        ]);

        $new = $this->parse_token_response($resp);
        if (!empty($new['access_token'])) {
            if (empty($new['refresh_token'])) {
                $new['refresh_token'] = $token['refresh_token'];
            }
            $this->token_store->set($new);
            return $new;
        }

        return null;
    }

    public function is_token_valid(): bool
    {
        $token = $this->token_store->get();
        if (!$token || empty($token['access_token'])) {
            return false;
        }

        if (!empty($token['expires_at']) && ((int)$token['expires_at'] - 60) < time()) {
            return $this->refresh() !== null;
        }

        return true;
    }

    private function get_access_token(): ?string
    {
        $token = $this->token_store->get();
        if (!$token || empty($token['access_token'])) {
            return null;
        }

        if (!empty($token['expires_at']) && ((int)$token['expires_at'] - 60) < time()) {
            $refreshed = $this->refresh();
            if ($refreshed && !empty($refreshed['access_token'])) {
                return (string)$refreshed['access_token'];
            }
        }

        return (string)$token['access_token'];
    }

    private static function base64url_encode(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private function expand_short_share_url(string $url): string
    {
        $current = trim($url);
        if ($current === '') {
            return '';
        }

        $host = (string)wp_parse_url($current, PHP_URL_HOST);
        if (strcasecmp($host, '1drv.ms') !== 0) {
            return $current;
        }

        $last_1drv = $current;

        $max_hops = 5;
        for ($i = 0; $i < $max_hops; $i++) {
            $resp = wp_remote_head($current, [
                'timeout' => 15,
                'redirection' => 0,
            ]);

            if (is_wp_error($resp)) {
                break;
            }

            $code = (int)wp_remote_retrieve_response_code($resp);
            if ($code === 405) {
                $resp = wp_remote_get($current, [
                    'timeout' => 15,
                    'redirection' => 0,
                ]);
                if (is_wp_error($resp)) {
                    break;
                }
                $code = (int)wp_remote_retrieve_response_code($resp);
            }

            if (!in_array($code, [301, 302, 303, 307, 308], true)) {
                break;
            }

            $loc = wp_remote_retrieve_header($resp, 'location');
            if (is_array($loc)) {
                $first = reset($loc);
                $loc = is_string($first) ? $first : '';
            }
            $loc = (string)$loc;
            if ($loc === '') {
                break;
            }

            if (strpos($loc, 'http://') !== 0 && strpos($loc, 'https://') !== 0) {
                $scheme = (string)wp_parse_url($current, PHP_URL_SCHEME);
                $h = (string)wp_parse_url($current, PHP_URL_HOST);
                $port = wp_parse_url($current, PHP_URL_PORT);
                $base = $scheme . '://' . $h . ($port ? ':' . (int)$port : '');

                if (strpos($loc, '/') === 0) {
                    $loc = $base . $loc;
                } else {
                    $path = (string)wp_parse_url($current, PHP_URL_PATH);
                    $dir = $path !== '' ? rtrim(dirname($path), '/\\') : '';
                    $loc = $base . ($dir !== '' ? $dir . '/' : '/') . $loc;
                }
            }

            $next_host = (string)wp_parse_url($loc, PHP_URL_HOST);
            if (strcasecmp($next_host, '1drv.ms') === 0) {
                $last_1drv = $loc;
                $current = $loc;
                continue;
            }

            break;
        }

        return $last_1drv;
    }

    private function request_raw(string $method, string $url, array $headers = []): array
    {
        $access_token = $this->get_access_token();
        if (!$access_token) {
            return ['error' => 'not_connected'];
        }

        $resp = wp_remote_request($url, [
            'method' => $method,
            'timeout' => 20,
            'headers' => array_merge([
                'Authorization' => 'Bearer ' . $access_token,
                'Accept' => 'application/json',
            ], $headers),
        ]);

        if (is_wp_error($resp)) {
            return ['error' => 'http_error', 'message' => $resp->get_error_message()];
        }

        $code = (int)wp_remote_retrieve_response_code($resp);
        $body = (string)wp_remote_retrieve_body($resp);
        $data = json_decode($body, true);

        if ($code >= 400) {
            return ['error' => 'graph_error', 'status' => $code, 'body' => $data ?: $body];
        }

        return is_array($data) ? $data : [];
    }

    public function request(string $method, string $path, array $query = []): array
    {
        $url = strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0
            ? $path
            : self::GRAPH_BASE . $path;

        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return $this->request_raw($method, $url);
    }

    public function resolve_share(string $share_url): array
    {
        $original_url = $share_url;
        $url = $this->expand_short_share_url($share_url);
        if ($url === '') {
            return ['error' => 'invalid_share_url'];
        }

        $share_id = 'u!' . self::base64url_encode($url);
        $data = $this->request('GET', '/shares/' . rawurlencode($share_id) . '/driveItem');
        if (!empty($data['error'])) {
            return [
                'error' => 'resolve_failed',
                'detail' => [
                    'shareUrl' => $original_url,
                    'expandedUrl' => $url,
                    'shareId' => $share_id,
                    'graph' => $data,
                ],
            ];
        }

        $item = $data;
        if (isset($data['remoteItem']) && is_array($data['remoteItem'])) {
            $item = array_merge($data['remoteItem'], ['id' => (string)($data['id'] ?? '')]);
        }

        $drive_id = (string)($item['parentReference']['driveId'] ?? $data['parentReference']['driveId'] ?? '');
        $item_id = (string)($item['id'] ?? '');
        $is_folder = !empty($item['folder']) || !empty($data['folder']);

        if ($drive_id === '' || $item_id === '') {
            return ['error' => 'resolve_failed', 'detail' => $data];
        }

        return [
            'driveId' => $drive_id,
            'itemId' => $item_id,
            'isFolder' => $is_folder,
        ];
    }

    public function public_item_status(string $drive_id, string $item_id): array
    {
        $data = $this->request('GET', '/drives/' . rawurlencode($drive_id) . '/items/' . rawurlencode($item_id) . '/permissions');
        if (!empty($data['error'])) {
            return ['error' => 'permission_check_failed', 'detail' => $data];
        }

        foreach (($data['value'] ?? []) as $p) {
            if (!is_array($p)) {
                continue;
            }

            $scope = (string)($p['link']['scope'] ?? '');
            if ($scope === 'anonymous') {
                return ['isPublic' => true];
            }
        }

        return ['isPublic' => false];
    }

    private function collect_paged_items(string $first_path): array
    {
        $items = [];
        $next = $first_path;
        $page_limit = 10;

        while ($next !== '' && $page_limit > 0) {
            $data = $this->request('GET', $next);
            if (!empty($data['error'])) {
                return $data;
            }

            foreach (($data['value'] ?? []) as $v) {
                $items[] = $v;
            }

            $next = isset($data['@odata.nextLink']) ? (string)$data['@odata.nextLink'] : '';
            $page_limit--;
        }

        return ['items' => $items];
    }

    public function list_children(string $drive_id, string $item_id): array
    {
        $path = '/drives/' . rawurlencode($drive_id) . '/items/' . rawurlencode($item_id) . '/children';
        $path .= '?' . http_build_query([
            '$top' => 200,
            '$expand' => 'thumbnails',
        ], '', '&', PHP_QUERY_RFC3986);

        $data = $this->collect_paged_items($path);
        if (!empty($data['error'])) {
            return $data;
        }

        return [
            'driveId' => $drive_id,
            'items' => $data['items'] ?? [],
        ];
    }

    public function list_all_items(string $drive_id, string $item_id): array
    {
        $all_items = [];
        $folders = [$item_id];

        while (!empty($folders)) {
            $fid = array_shift($folders);
            $data = $this->list_children($drive_id, $fid);
            if (!empty($data['error'])) {
                return $data;
            }
            foreach ($data['items'] ?? [] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $all_items[] = $item;
                if (!empty($item['folder'])) {
                    $folders[] = (string)($item['id'] ?? '');
                }
            }
        }

        return ['driveId' => $drive_id, 'items' => $all_items];
    }

    public function get_item(string $drive_id, string $item_id): array
    {
        return $this->request('GET', '/drives/' . rawurlencode($drive_id) . '/items/' . rawurlencode($item_id) . '?$expand=thumbnails');
    }

    private function parse_token_response($resp): array
    {
        if (is_wp_error($resp)) {
            return ['error' => 'http_error', 'message' => $resp->get_error_message()];
        }

        $code = (int)wp_remote_retrieve_response_code($resp);
        $body = (string)wp_remote_retrieve_body($resp);
        $data = json_decode($body, true);

        if ($code >= 400 || !is_array($data)) {
            return ['error' => 'token_error', 'status' => $code, 'body' => $data ?: $body];
        }

        return [
            'access_token' => (string)($data['access_token'] ?? ''),
            'refresh_token' => (string)($data['refresh_token'] ?? ''),
            'expires_at' => time() + (int)($data['expires_in'] ?? 0),
            'scope' => (string)($data['scope'] ?? ''),
            'token_type' => (string)($data['token_type'] ?? ''),
        ];
    }
}
