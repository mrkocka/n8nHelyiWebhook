<?php
/**
 * Plugin Name: n8n helyi webhook
 * Description: Helyi webhook engedélyezése és Header Auth beállítása a WordPress kimenő HTTP-kéréseihez.
 * Version: 1.1.0
 * Requires at least: 5.9
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: n8n-helyi-webhook
 */

defined('ABSPATH') || exit;

final class N8n_Helyi_Webhook {
    private const OPTION = 'n8n_helyi_webhook';
    private const DEFAULT_URL = '';

    public static function init(): void {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_init', [self::class, 'register']);

        add_filter('http_request_args', [self::class, 'authenticate'], 10, 2);

        $settings = self::settings();
        $url = $settings['url'];
        if (!$settings['enabled'] || !self::valid_url($url)) {
            return;
        }

        $port = wp_parse_url($url, PHP_URL_PORT);
        add_filter('http_request_host_is_external', static function ($allowed, $host, $request_url) use ($url) {
            return $allowed || $request_url === $url;
        }, 10, 3);

        add_filter('http_allowed_safe_ports', static function ($ports, $host, $request_url) use ($url, $port) {
            if ($request_url === $url && $port !== null) {
                $ports[] = $port;
            }
            return $ports;
        }, 10, 3);
    }

    private static function settings(): array {
        return wp_parse_args(get_option(self::OPTION, []), [
            'enabled' => false,
            'url' => self::DEFAULT_URL,
            'auth_enabled' => false,
            'auth_url' => '',
            'auth_key' => '',
        ]);
    }

    private static function valid_url(string $url): bool {
        // Restrict exceptions to literal RFC 1918 IPv4 addresses and n8n webhook paths.
        if (!preg_match('~\Ahttps?://([0-9.]+)(?::([0-9]{1,5}))?/(?:webhook-test|webhook)/[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\z~', $url, $parts)) {
            return false;
        }

        $ip = $parts[1];
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        $port = isset($parts[2]) ? (int) $parts[2] : null;
        if ($port !== null && ($port < 1 || $port > 65535)) {
            return false;
        }

        return (bool) preg_match('/\A(?:10\.|192\.168\.|172\.(?:1[6-9]|2[0-9]|3[01])\.)/', $ip);
    }

    public static function register(): void {
        register_setting(self::OPTION, self::OPTION, [
            'type' => 'array',
            'sanitize_callback' => [self::class, 'sanitize'],
        ]);
    }

    private static function valid_auth_url(string $url): bool {
        $parts = wp_parse_url($url);
        if (!$parts || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])) {
            return false;
        }
        if (!preg_match('~\A/(?:webhook-test|webhook)/[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\z~', $parts['path'] ?? '')) {
            return false;
        }
        if (self::valid_url($url)) {
            return true;
        }
        return ($parts['scheme'] ?? '') === 'https'
            && (bool) filter_var($url, FILTER_VALIDATE_URL);
    }

    public static function authenticate(array $args, string $url): array {
        $settings = self::settings();
        if (empty($settings['auth_enabled']) || $settings['auth_key'] === ''
            || $url !== $settings['auth_url'] || !self::valid_auth_url($url)) {
            return $args;
        }

        // Keep the secret on the configured endpoint, including when it redirects.
        $args['redirection'] = 0;
        $headers = $args['headers'] ?? [];
        if (is_string($headers)) {
            $headers = WP_Http::processHeaders($headers)['headers'];
        }
        if ($headers instanceof Traversable) {
            $headers = iterator_to_array($headers);
        }
        if (!is_array($headers)) {
            return $args;
        }
        foreach (array_keys($headers) as $name) {
            if (strcasecmp((string) $name, 'X-Webhook-Key') === 0) {
                unset($headers[$name]);
            }
        }
        $headers['X-Webhook-Key'] = $settings['auth_key'];
        $args['headers'] = $headers;
        return $args;
    }

    public static function sanitize($input): array {
        if (!is_array($input)) {
            return self::settings();
        }
        $old = self::settings();
        $url = is_string($input['url'] ?? null) ? trim($input['url']) : '';
        $auth_url = is_string($input['auth_url'] ?? null) ? trim($input['auth_url']) : '';
        $new_key = is_string($input['auth_key'] ?? null) ? $input['auth_key'] : '';
        $key = $new_key !== '' ? $new_key : $old['auth_key'];
        if (!empty($input['clear_key'])) {
            $key = '';
        }
        $enabled = !empty($input['enabled']);
        $auth_enabled = !empty($input['auth_enabled']);
        $valid = self::valid_url($url) || (!$enabled && $url === '');
        $valid = $valid && ($auth_url === '' || self::valid_auth_url($auth_url));
        $valid = $valid && ($key === '' || (bool) preg_match('/\A[!-~]{32,512}\z/', $key));
        $valid = $valid && (!$auth_enabled || ($auth_url !== '' && $key !== ''));
        if ($auth_url !== $old['auth_url'] && $old['auth_key'] !== '' && $new_key === '' && empty($input['clear_key'])) {
            $valid = false;
        }

        if (!$valid) {
            add_settings_error(self::OPTION, 'invalid_settings',
                'A mentés nem sikerült. Helyi engedélyhez belső IPv4-cím kell. Header Auth esetén teljes webhook URL és 32–512 karakteres, szóköz nélküli ASCII-kulcs szükséges. Célcímváltáskor add meg újra a kulcsot, vagy töröld azt.');
            return $old;
        }
        return [
            'enabled' => $enabled,
            'url' => $url,
            'auth_enabled' => $auth_enabled,
            'auth_url' => $auth_url,
            'auth_key' => $key,
        ];
    }

    public static function menu(): void {
        add_options_page('n8n helyi webhook', 'n8n helyi webhook', 'manage_options', self::OPTION, [self::class, 'page']);
    }

    public static function page(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        $settings = self::settings();
        ?>
        <div class="wrap">
            <h1>n8n helyi webhook</h1>
            <p>Állítsd be a helyi hozzáférést és a webhook hitelesítését. A két funkció külön kapcsolható.</p>
            <?php if (is_file(WPMU_PLUGIN_DIR . '/n8n-local-demo.php')) : ?>
                <div class="notice notice-warning inline">
                    <p>A korábbi <code>n8n-local-demo.php</code> fájl még jelen van. Helyezd át a <code>mu-plugins</code> mappán kívülre, hogy a kapcsoló vezérelje a kivételt.</p>
                </div>
            <?php endif; ?>
            <?php settings_errors(self::OPTION); ?>
            <form action="options.php" method="post">
                <?php settings_fields(self::OPTION); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Helyi tesztelés</th>
                        <td>
                            <label>
                                <input name="n8n_helyi_webhook[enabled]" type="checkbox" value="1" <?php checked(!empty($settings['enabled'])); ?>>
                                A megadott webhook engedélyezése
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="n8n-local-url">Webhook URL</label></th>
                        <td>
                            <input class="large-text code" id="n8n-local-url" name="n8n_helyi_webhook[url]" type="url" value="<?php echo esc_attr($settings['url']); ?>" aria-describedby="n8n-local-description">
                            <p class="description" id="n8n-local-description">Teszt URL esetén indítsd el az n8n-ben a Listen for test event figyelést minden próbabeküldés előtt.</p>
                        </td>
                    </tr>
                </table>
                <h2>Header Auth</h2>
                <p>Az alábbi pontos URL-re küldött WordPress HTTP API-kérések X-Webhook-Key fejlécet kapnak. Az Elementor ugyanide küldje az űrlapot.</p>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Hitelesítés</th>
                        <td><label>
                            <input name="n8n_helyi_webhook[auth_enabled]" type="checkbox" value="1" <?php checked(!empty($settings['auth_enabled'])); ?>>
                            Header Auth bekapcsolása
                        </label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="n8n-auth-url">Hitelesített webhook URL</label></th>
                        <td>
                            <input class="large-text code" id="n8n-auth-url" name="n8n_helyi_webhook[auth_url]" type="url" value="<?php echo esc_attr($settings['auth_url']); ?>">
                            <p class="description">Publikus célhoz HTTPS-t használj. Belső HTTP-címen a kulcs titkosítás nélkül halad a hálózaton. Test és Production módhoz a megfelelő teljes URL-t mentsd el.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="n8n-auth-key">Titkos kulcs</label></th>
                        <td>
                            <input class="regular-text" id="n8n-auth-key" name="n8n_helyi_webhook[auth_key]" type="password" value="" autocomplete="new-password" minlength="32" maxlength="512">
                            <p class="description"><?php echo $settings['auth_key'] !== '' ? 'Kulcs elmentve. Üresen hagyva megtartjuk. Célcímváltáskor add meg újra.' : 'Adj meg legalább 32 karaktert. Az n8n Header Auth Name mezője X-Webhook-Key, a Value ugyanaz a kulcs.'; ?></p>
                            <label><input name="n8n_helyi_webhook[clear_key]" type="checkbox" value="1"> Elmentett kulcs törlése (előbb kapcsold ki a hitelesítést)</label>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Mentés'); ?>
            </form>
        </div>
        <?php
    }
}

N8n_Helyi_Webhook::init();
