<?php

/**
 * privacybored — shared settings, validation, service catalog and CSP helpers.
 */

if (!defined('PRIVACYBORED_VERSION')) {
    define('PRIVACYBORED_VERSION', '1.0.1');
}

function privacybored_plugin_manager(): ?object
{
    if (!empty($GLOBALS['pluginManager']) && is_object($GLOBALS['pluginManager'])) {
        return $GLOBALS['pluginManager'];
    }
    if (class_exists('App')) {
        $pm = App::getInstance()->pluginManager;
        if (is_object($pm)) {
            return $pm;
        }
    }
    return null;
}

function privacybored_config(): array
{
    if (class_exists('App')) {
        $config = App::getInstance()->config;
        if (is_array($config) && $config !== []) {
            return $config;
        }
    }
    return isset($GLOBALS['config']) && is_array($GLOBALS['config']) ? $GLOBALS['config'] : [];
}

function privacybored_t(string $key, array $params = []): string
{
    if (function_exists('pt')) {
        $text = pt('privacybored', $key, $params);
        if ($text !== $key) {
            return $text;
        }
    }
    static $fallback = null;
    if ($fallback === null) {
        $file = __DIR__ . '/../lang/en.json';
        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $fallback = is_array($decoded) ? $decoded : [];
    }
    $text = isset($fallback[$key]) && is_string($fallback[$key]) ? $fallback[$key] : $key;
    foreach ($params as $name => $value) {
        $text = str_replace('{' . $name . '}', (string)$value, $text);
    }
    return $text;
}

function privacybored_e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function privacybored_default_settings(): array
{
    return [
        'controller_name' => '',
        'controller_address' => '',
        'controller_email' => '',
        'controller_pec' => '',
        'controller_phone' => '',
        'controller_vat' => '',
        'controller_representative' => '',
        'controller_website' => '',
        'dpo_name' => '',
        'dpo_email' => '',
        'dpo_phone' => '',
        'dpo_address' => '',
        'hosting_name' => '',
        'hosting_address' => '',
        'supervisory_authority' => '',
        'retention_text' => '',
        'last_updated' => '',
        'privacy_extra_html' => '',
        'cookie_extra_html' => '',
        'consent_duration_days' => 180,
        'enable_banner' => 1,
        'show_footer_links' => 1,
        'ga4_id' => '',
        'gtm_id' => '',
        'google_ads_id' => '',
        'search_console_code' => '',
        'meta_pixel_id' => '',
        'clarity_id' => '',
        'hotjar_id' => '',
        'matomo_url' => '',
        'matomo_site_id' => '',
        'linkedin_partner_id' => '',
        'tiktok_pixel_id' => '',
        'pinterest_tag_id' => '',
        'custom_analytics_script' => '',
        'custom_marketing_script' => '',
    ];
}

/**
 * Effective settings: saved values merged over defaults, with sensible fallbacks
 * for the controller details so the generated pages are never blank.
 */
function privacybored_settings(): array
{
    $saved = [];
    $pm = privacybored_plugin_manager();
    if ($pm !== null && method_exists($pm, 'getSetting')) {
        $candidate = $pm->getSetting('privacybored', 'settings', []);
        if (is_array($candidate)) {
            $saved = $candidate;
        }
    }
    $settings = array_merge(privacybored_default_settings(), $saved);
    $config = privacybored_config();

    if (trim((string)$settings['controller_name']) === '') {
        $settings['controller_name'] = (string)($config['site_name'] ?? '');
    }
    if (trim((string)$settings['controller_email']) === '') {
        $settings['controller_email'] = (string)($config['notify_admin_email'] ?? ($config['mail_from'] ?? ''));
    }
    if (trim((string)$settings['controller_website']) === '') {
        $website = '';
        if (function_exists('bb_app_url')) {
            $website = (string)(bb_app_url() ?? '');
        }
        if ($website === '') {
            $website = (string)($config['app_url'] ?? ($config['base_url'] ?? ''));
        }
        $settings['controller_website'] = $website;
    }
    if (trim((string)$settings['last_updated']) === '') {
        $settings['last_updated'] = gmdate('Y-m-d');
    }
    $days = (int)($settings['consent_duration_days'] ?? 180);
    $settings['consent_duration_days'] = max(30, min(730, $days));
    $settings['enable_banner'] = !empty($settings['enable_banner']) ? 1 : 0;
    $settings['show_footer_links'] = !empty($settings['show_footer_links']) ? 1 : 0;

    return $settings;
}

function privacybored_clean_text(mixed $value, int $maxLength = 0): string
{
    if (!is_string($value)) {
        return '';
    }
    $value = str_replace("\0", '', $value);
    $value = trim($value);
    if ($maxLength > 0 && strlen($value) > $maxLength) {
        $value = substr($value, 0, $maxLength);
    }
    return $value;
}

function privacybored_is_valid_http_url(string $url): bool
{
    if (function_exists('bb_is_valid_http_url')) {
        return bb_is_valid_http_url($url);
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

/**
 * Validate and normalize the admin form input.
 *
 * @return array{settings: array, errors: array<int,string>}
 */
function privacybored_validate_settings(array $input): array
{
    $out = privacybored_default_settings();
    $errors = [];

    $textFields = [
        'controller_name' => 200,
        'controller_address' => 500,
        'controller_email' => 254,
        'controller_pec' => 254,
        'controller_phone' => 60,
        'controller_vat' => 40,
        'controller_representative' => 200,
        'controller_website' => 500,
        'dpo_name' => 200,
        'dpo_email' => 254,
        'dpo_phone' => 60,
        'dpo_address' => 500,
        'hosting_name' => 200,
        'hosting_address' => 500,
        'supervisory_authority' => 300,
        'last_updated' => 10,
    ];
    foreach ($textFields as $field => $max) {
        $out[$field] = privacybored_clean_text($input[$field] ?? '', $max);
    }

    $textareas = [
        'retention_text' => 5000,
        'privacy_extra_html' => 100000,
        'cookie_extra_html' => 100000,
        'custom_analytics_script' => 100000,
        'custom_marketing_script' => 100000,
    ];
    foreach ($textareas as $field => $max) {
        $out[$field] = privacybored_clean_text($input[$field] ?? '', $max);
    }

    foreach (['controller_email', 'controller_pec', 'dpo_email'] as $emailField) {
        if ($out[$emailField] !== '' && filter_var($out[$emailField], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = privacybored_t('error_email', ['field' => privacybored_t('label_' . $emailField)]);
        }
    }

    if ($out['controller_website'] !== '' && !privacybored_is_valid_http_url($out['controller_website'])) {
        $errors[] = privacybored_t('error_website');
    }

    if ($out['last_updated'] === '') {
        $out['last_updated'] = gmdate('Y-m-d');
    } else {
        $date = DateTime::createFromFormat('!Y-m-d', $out['last_updated']);
        if (!$date || $date->format('Y-m-d') !== $out['last_updated']) {
            $errors[] = privacybored_t('error_last_updated');
            $out['last_updated'] = gmdate('Y-m-d');
        }
    }

    $durationRaw = $input['consent_duration_days'] ?? 180;
    $duration = is_numeric($durationRaw) ? (int)$durationRaw : 0;
    if ($duration < 30 || $duration > 730) {
        $errors[] = privacybored_t('error_consent_duration');
        $duration = 180;
    }
    $out['consent_duration_days'] = $duration;

    $out['enable_banner'] = !empty($input['enable_banner']) ? 1 : 0;
    $out['show_footer_links'] = !empty($input['show_footer_links']) ? 1 : 0;

    $idRules = [
        'ga4_id' => ['#^G-[A-Z0-9]{4,20}$#', 'error_ga4', true],
        'gtm_id' => ['#^GTM-[A-Z0-9]{3,20}$#', 'error_gtm', true],
        'google_ads_id' => ['#^AW-[0-9]{5,20}$#', 'error_google_ads', true],
        'search_console_code' => ['#^[A-Za-z0-9_-]{6,200}$#', 'error_search_console', false],
        'meta_pixel_id' => ['#^\d{5,25}$#', 'error_meta_pixel', false],
        'clarity_id' => ['#^[A-Za-z0-9]{5,40}$#', 'error_clarity', false],
        'hotjar_id' => ['#^\d{3,12}$#', 'error_hotjar', false],
        'matomo_site_id' => ['#^[A-Za-z0-9]{1,20}$#', 'error_matomo_site', false],
        'linkedin_partner_id' => ['#^\d{3,20}$#', 'error_linkedin', false],
        'tiktok_pixel_id' => ['#^[A-Za-z0-9_-]{8,40}$#', 'error_tiktok', false],
        'pinterest_tag_id' => ['#^\d{5,20}$#', 'error_pinterest', false],
    ];
    foreach ($idRules as $field => [$pattern, $errorKey, $uppercase]) {
        $value = privacybored_clean_text($input[$field] ?? '', 200);
        if ($uppercase) {
            $value = strtoupper($value);
        }
        if ($value !== '' && !preg_match($pattern, $value)) {
            $errors[] = privacybored_t($errorKey);
        }
        $out[$field] = $value;
    }

    $matomoUrl = privacybored_clean_text($input['matomo_url'] ?? '', 500);
    if ($matomoUrl !== '') {
        if (!privacybored_is_valid_http_url($matomoUrl)) {
            $errors[] = privacybored_t('error_matomo_url');
        } elseif (strtolower((string)parse_url($matomoUrl, PHP_URL_SCHEME)) !== 'https') {
            $errors[] = privacybored_t('error_matomo_https');
        } else {
            $matomoUrl = rtrim($matomoUrl, '/');
        }
    }
    $out['matomo_url'] = $matomoUrl;

    if ($out['matomo_url'] !== '' && $out['matomo_site_id'] === '') {
        $errors[] = privacybored_t('error_matomo_pair');
    }
    if ($out['matomo_url'] === '' && $out['matomo_site_id'] !== '') {
        $errors[] = privacybored_t('error_matomo_pair');
    }

    return ['settings' => $out, 'errors' => $errors];
}

/**
 * Service catalog. Only services whose required settings are present are returned.
 */
function privacybored_services(array $settings): array
{
    $defs = [
        'ga4' => [
            'setting' => 'ga4_id',
            'category' => 'analytics',
            'label' => 'Google Analytics 4',
            'purpose_key' => 'service_purpose_ga4',
            'privacy_url' => 'https://policies.google.com/privacy',
            'cookies' => [
                ['name' => '_ga', 'duration_key' => 'cookie_duration_2_years'],
                ['name' => '_ga_*', 'duration_key' => 'cookie_duration_2_years'],
                ['name' => '_gid', 'duration_key' => 'cookie_duration_24_hours'],
            ],
        ],
        'gtm' => [
            'setting' => 'gtm_id',
            'category' => 'analytics',
            'label' => 'Google Tag Manager',
            'purpose_key' => 'service_purpose_gtm',
            'privacy_url' => 'https://policies.google.com/privacy',
            'cookies' => [],
        ],
        'google_ads' => [
            'setting' => 'google_ads_id',
            'category' => 'marketing',
            'label' => 'Google Ads',
            'purpose_key' => 'service_purpose_google_ads',
            'privacy_url' => 'https://policies.google.com/privacy',
            'cookies' => [
                ['name' => '_gcl_au', 'duration_key' => 'cookie_duration_90_days'],
                ['name' => '_gcl_aw', 'duration_key' => 'cookie_duration_90_days'],
            ],
        ],
        'meta_pixel' => [
            'setting' => 'meta_pixel_id',
            'category' => 'marketing',
            'label' => 'Meta Pixel',
            'purpose_key' => 'service_purpose_meta',
            'privacy_url' => 'https://www.facebook.com/privacy/policy/',
            'cookies' => [
                ['name' => '_fbp', 'duration_key' => 'cookie_duration_90_days'],
                ['name' => '_fbc', 'duration_key' => 'cookie_duration_90_days'],
            ],
        ],
        'clarity' => [
            'setting' => 'clarity_id',
            'category' => 'analytics',
            'label' => 'Microsoft Clarity',
            'purpose_key' => 'service_purpose_clarity',
            'privacy_url' => 'https://privacy.microsoft.com/privacystatement',
            'cookies' => [
                ['name' => '_clck', 'duration_key' => 'cookie_duration_1_year'],
                ['name' => '_clsk', 'duration_key' => 'cookie_duration_24_hours'],
            ],
        ],
        'hotjar' => [
            'setting' => 'hotjar_id',
            'category' => 'analytics',
            'label' => 'Hotjar',
            'purpose_key' => 'service_purpose_hotjar',
            'privacy_url' => 'https://www.hotjar.com/legal/policies/privacy/',
            'cookies' => [
                ['name' => '_hjSessionUser_*', 'duration_key' => 'cookie_duration_1_year'],
                ['name' => '_hjSession_*', 'duration_key' => 'cookie_duration_30_minutes'],
            ],
        ],
        'matomo' => [
            'setting' => ['matomo_url', 'matomo_site_id'],
            'category' => 'analytics',
            'label' => 'Matomo',
            'purpose_key' => 'service_purpose_matomo',
            'privacy_url' => '',
            'cookies' => [
                ['name' => '_pk_id.*', 'duration_key' => 'cookie_duration_13_months'],
                ['name' => '_pk_ses.*', 'duration_key' => 'cookie_duration_30_minutes'],
                ['name' => '_pk_ref.*', 'duration_key' => 'cookie_duration_6_months'],
            ],
        ],
        'linkedin' => [
            'setting' => 'linkedin_partner_id',
            'category' => 'marketing',
            'label' => 'LinkedIn Insight Tag',
            'purpose_key' => 'service_purpose_linkedin',
            'privacy_url' => 'https://www.linkedin.com/legal/privacy-policy',
            'cookies' => [
                ['name' => 'li_fat_id', 'duration_key' => 'cookie_duration_30_days'],
            ],
        ],
        'tiktok' => [
            'setting' => 'tiktok_pixel_id',
            'category' => 'marketing',
            'label' => 'TikTok Pixel',
            'purpose_key' => 'service_purpose_tiktok',
            'privacy_url' => 'https://www.tiktok.com/legal/privacy-policy',
            'cookies' => [
                ['name' => '_ttp', 'duration_key' => 'cookie_duration_13_months'],
                ['name' => 'ttclid', 'duration_key' => 'cookie_duration_1_year'],
            ],
        ],
        'pinterest' => [
            'setting' => 'pinterest_tag_id',
            'category' => 'marketing',
            'label' => 'Pinterest Tag',
            'purpose_key' => 'service_purpose_pinterest',
            'privacy_url' => 'https://policy.pinterest.com/privacy-policy',
            'cookies' => [
                ['name' => '_pin_unauth', 'duration_key' => 'cookie_duration_1_year'],
                ['name' => '_pinterest_ct_ua', 'duration_key' => 'cookie_duration_session'],
            ],
        ],
    ];

    $active = [];
    foreach ($defs as $key => $def) {
        $setting = $def['setting'];
        if (is_array($setting)) {
            $ok = true;
            $value = [];
            foreach ($setting as $s) {
                $v = privacybored_clean_text($settings[$s] ?? '', 500);
                if ($v === '') {
                    $ok = false;
                    break;
                }
                $value[$s] = $v;
            }
            if (!$ok) {
                continue;
            }
            $def['url'] = $value['matomo_url'] ?? '';
            $def['id'] = $value['matomo_site_id'] ?? '';
        } else {
            $value = privacybored_clean_text($settings[$setting] ?? '', 500);
            if ($value === '') {
                continue;
            }
            $def['id'] = $value;
        }
        $active[$key] = $def;
    }

    if (privacybored_clean_text($settings['custom_analytics_script'] ?? '', 100000) !== '') {
        $active['custom_analytics'] = [
            'category' => 'analytics',
            'label' => privacybored_t('service_custom_analytics'),
            'purpose_key' => 'service_purpose_custom',
            'privacy_url' => '',
            'cookies' => [],
            'id' => '',
        ];
    }
    if (privacybored_clean_text($settings['custom_marketing_script'] ?? '', 100000) !== '') {
        $active['custom_marketing'] = [
            'category' => 'marketing',
            'label' => privacybored_t('service_custom_marketing'),
            'purpose_key' => 'service_purpose_custom',
            'privacy_url' => '',
            'cookies' => [],
            'id' => '',
        ];
    }

    return $active;
}

function privacybored_has_category(array $settings, string $category): bool
{
    foreach (privacybored_services($settings) as $service) {
        if (($service['category'] ?? '') === $category) {
            return true;
        }
    }
    return false;
}

/**
 * Fingerprint of the services covered by consent. Changing configured services
 * (or plugin version) invalidates stored consent and shows the banner again.
 */
function privacybored_consent_fingerprint(array $settings): string
{
    $relevant = [
        'v' => PRIVACYBORED_VERSION,
        'ga4_id' => (string)($settings['ga4_id'] ?? ''),
        'gtm_id' => (string)($settings['gtm_id'] ?? ''),
        'google_ads_id' => (string)($settings['google_ads_id'] ?? ''),
        'meta_pixel_id' => (string)($settings['meta_pixel_id'] ?? ''),
        'clarity_id' => (string)($settings['clarity_id'] ?? ''),
        'hotjar_id' => (string)($settings['hotjar_id'] ?? ''),
        'matomo_url' => (string)($settings['matomo_url'] ?? ''),
        'matomo_site_id' => (string)($settings['matomo_site_id'] ?? ''),
        'linkedin_partner_id' => (string)($settings['linkedin_partner_id'] ?? ''),
        'tiktok_pixel_id' => (string)($settings['tiktok_pixel_id'] ?? ''),
        'pinterest_tag_id' => (string)($settings['pinterest_tag_id'] ?? ''),
        'custom_analytics' => hash('sha256', (string)($settings['custom_analytics_script'] ?? '')),
        'custom_marketing' => hash('sha256', (string)($settings['custom_marketing_script'] ?? '')),
    ];
    return substr(hash('sha256', (string)json_encode($relevant)), 0, 16);
}

function privacybored_build_csp_extra(array $settings): array
{
    $extra = [];
    $add = static function (string $directive, string $origin) use (&$extra): void {
        $origin = trim($origin);
        if ($origin === '') {
            return;
        }
        if (!isset($extra[$directive])) {
            $extra[$directive] = [];
        }
        if (!in_array($origin, $extra[$directive], true)) {
            $extra[$directive][] = $origin;
        }
    };

    $hasGoogle = privacybored_clean_text($settings['ga4_id'] ?? '') !== ''
        || privacybored_clean_text($settings['gtm_id'] ?? '') !== ''
        || privacybored_clean_text($settings['google_ads_id'] ?? '') !== '';
    if ($hasGoogle) {
        foreach (['https://www.googletagmanager.com', 'https://*.googletagmanager.com'] as $origin) {
            $add('script-src', $origin);
            $add('frame-src', $origin);
        }
        foreach ([
            'https://www.googletagmanager.com',
            'https://*.googletagmanager.com',
            'https://www.google-analytics.com',
            'https://*.google-analytics.com',
            'https://*.analytics.google.com',
            'https://stats.g.doubleclick.net',
            'https://*.g.doubleclick.net',
        ] as $origin) {
            $add('connect-src', $origin);
        }
        foreach ([
            'https://www.google-analytics.com',
            'https://*.google-analytics.com',
            'https://googleads.g.doubleclick.net',
        ] as $origin) {
            $add('img-src', $origin);
        }
    }

    if (privacybored_clean_text($settings['meta_pixel_id'] ?? '') !== '') {
        $add('script-src', 'https://connect.facebook.net');
        foreach (['https://connect.facebook.net', 'https://www.facebook.com'] as $origin) {
            $add('connect-src', $origin);
        }
        $add('img-src', 'https://www.facebook.com');
    }

    if (privacybored_clean_text($settings['clarity_id'] ?? '') !== '') {
        foreach (['https://www.clarity.ms', 'https://*.clarity.ms'] as $origin) {
            $add('script-src', $origin);
            $add('connect-src', $origin);
            $add('img-src', $origin);
        }
    }

    if (privacybored_clean_text($settings['hotjar_id'] ?? '') !== '') {
        foreach (['https://static.hotjar.com', 'https://script.hotjar.com'] as $origin) {
            $add('script-src', $origin);
            $add('style-src', $origin);
        }
        foreach (['https://*.hotjar.com', 'https://*.hotjar.io', 'wss://*.hotjar.com'] as $origin) {
            $add('connect-src', $origin);
        }
        foreach (['https://*.hotjar.com', 'https://static.hotjar.com'] as $origin) {
            $add('img-src', $origin);
        }
    }

    $matomoUrl = privacybored_clean_text($settings['matomo_url'] ?? '');
    $matomoSite = privacybored_clean_text($settings['matomo_site_id'] ?? '');
    if ($matomoUrl !== '' && $matomoSite !== '') {
        $parts = parse_url($matomoUrl);
        if (is_array($parts) && !empty($parts['host']) && strtolower((string)($parts['scheme'] ?? '')) === 'https') {
            $origin = 'https://' . strtolower((string)$parts['host']) . (!empty($parts['port']) ? ':' . (int)$parts['port'] : '');
            $add('script-src', $origin);
            $add('connect-src', $origin);
            $add('img-src', $origin);
        }
    }

    if (privacybored_clean_text($settings['linkedin_partner_id'] ?? '') !== '') {
        $add('script-src', 'https://snap.licdn.com');
        foreach (['https://px.ads.linkedin.com', 'https://www.linkedin.com'] as $origin) {
            $add('connect-src', $origin);
        }
        $add('img-src', 'https://px.ads.linkedin.com');
    }

    if (privacybored_clean_text($settings['tiktok_pixel_id'] ?? '') !== '') {
        foreach (['https://analytics.tiktok.com', 'https://*.tiktok.com'] as $origin) {
            $add('script-src', $origin);
            $add('connect-src', $origin);
            $add('img-src', $origin);
        }
    }

    if (privacybored_clean_text($settings['pinterest_tag_id'] ?? '') !== '') {
        $add('script-src', 'https://s.pinimg.com');
        foreach (['https://ct.pinterest.com', 'https://s.pinimg.com'] as $origin) {
            $add('connect-src', $origin);
        }
        $add('img-src', 'https://ct.pinterest.com');
    }

    $customScripts = [
        (string)($settings['custom_analytics_script'] ?? ''),
        (string)($settings['custom_marketing_script'] ?? ''),
    ];
    foreach ($customScripts as $script) {
        if (trim($script) === '') {
            continue;
        }
        if (preg_match_all('#(https|wss)://([a-z0-9.-]+)(?::(\d+))?#i', $script, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $scheme = strtolower($match[1]);
                $origin = $scheme . '://' . strtolower($match[2]) . (!empty($match[3]) ? ':' . (int)$match[3] : '');
                $add('script-src', $origin);
                $add('connect-src', $origin);
                $add('frame-src', $origin);
            }
        }
    }

    foreach ($extra as $directive => $origins) {
        $clean = [];
        foreach ($origins as $origin) {
            if (preg_match('#^(https|wss)://[a-z0-9*.-]+(?::\d+)?$#i', $origin)) {
                $clean[] = strtolower($origin);
            }
        }
        $extra[$directive] = array_values(array_unique($clean));
        if ($extra[$directive] === []) {
            unset($extra[$directive]);
        }
    }

    return $extra;
}

/**
 * Decode the consent cookie written by the banner.
 *
 * @return array{necessary:bool,preferences:bool,analytics:bool,marketing:bool}|null
 */
function privacybored_current_consent(array $settings): ?array
{
    $raw = $_COOKIE['bb_privacy_consent'] ?? '';
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $b64 = strtr($raw, '-_', '+/');
    $pad = strlen($b64) % 4;
    if ($pad > 0) {
        $b64 .= str_repeat('=', 4 - $pad);
    }
    $json = base64_decode($b64, true);
    if ($json === false) {
        return null;
    }
    $data = json_decode($json, true);
    if (!is_array($data)) {
        return null;
    }
    if (($data['v'] ?? '') !== privacybored_consent_fingerprint($settings)) {
        return null;
    }
    $ts = (int)($data['ts'] ?? 0);
    $nowMs = (int)floor(microtime(true) * 1000);
    $maxAgeMs = (int)($settings['consent_duration_days'] ?? 180) * 86400000;
    if ($ts <= 0 || $ts > $nowMs + 300000 || ($nowMs - $ts) > $maxAgeMs) {
        return null;
    }
    return [
        'necessary' => true,
        'preferences' => !empty($data['preferences']),
        'analytics' => !empty($data['analytics']),
        'marketing' => !empty($data['marketing']),
    ];
}

function privacybored_json_for_script(mixed $data): string
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return $json === false ? '{}' : $json;
}

/**
 * Config passed to assets/privacybored.js. No tracking script is ever emitted
 * server-side: the client only loads them after a valid consent choice.
 */
function privacybored_frontend_config(array $settings): array
{
    $base = function_exists('base_url') ? base_url() : '';
    $cookiePath = ($base === '' || $base === '/') ? '/' : rtrim($base, '/') . '/';
    $consent = privacybored_current_consent($settings);
    $services = [
        'ga4' => privacybored_clean_text($settings['ga4_id'] ?? ''),
        'gtm' => privacybored_clean_text($settings['gtm_id'] ?? ''),
        'googleAds' => privacybored_clean_text($settings['google_ads_id'] ?? ''),
        'metaPixel' => privacybored_clean_text($settings['meta_pixel_id'] ?? ''),
        'clarity' => privacybored_clean_text($settings['clarity_id'] ?? ''),
        'hotjar' => privacybored_clean_text($settings['hotjar_id'] ?? ''),
        'matomoUrl' => privacybored_clean_text($settings['matomo_url'] ?? ''),
        'matomoSiteId' => privacybored_clean_text($settings['matomo_site_id'] ?? ''),
        'linkedin' => privacybored_clean_text($settings['linkedin_partner_id'] ?? ''),
        'tiktok' => privacybored_clean_text($settings['tiktok_pixel_id'] ?? ''),
        'pinterest' => privacybored_clean_text($settings['pinterest_tag_id'] ?? ''),
    ];
    return [
        'cookieName' => 'bb_privacy_consent',
        'cookiePath' => $cookiePath,
        'consentDurationDays' => (int)($settings['consent_duration_days'] ?? 180),
        'fingerprint' => privacybored_consent_fingerprint($settings),
        'nonce' => function_exists('csp_nonce') ? csp_nonce() : '',
        'enableBanner' => !empty($settings['enable_banner']),
        'showFooterLinks' => !empty($settings['show_footer_links']),
        'privacyUrl' => function_exists('url') ? url('privacy') : '/privacy',
        'cookiesUrl' => function_exists('url') ? url('cookies') : '/cookies',
        'services' => $services,
        'customAnalytics' => (string)($settings['custom_analytics_script'] ?? ''),
        'customMarketing' => (string)($settings['custom_marketing_script'] ?? ''),
        'initialConsent' => $consent,
        'labels' => [
            'acceptAll' => privacybored_t('banner_accept_all'),
            'rejectAll' => privacybored_t('banner_reject_all'),
            'customize' => privacybored_t('banner_customize'),
            'savePreferences' => privacybored_t('banner_save_preferences'),
            'back' => privacybored_t('banner_back'),
            'necessary' => privacybored_t('category_necessary'),
            'preferences' => privacybored_t('category_preferences'),
            'analytics' => privacybored_t('category_analytics'),
            'marketing' => privacybored_t('category_marketing'),
            'privacyLink' => privacybored_t('privacy_policy'),
            'cookiesLink' => privacybored_t('cookie_policy'),
            'cookiePreferences' => privacybored_t('cookie_preferences'),
        ],
    ];
}

function privacybored_format_date(string $date): string
{
    $dt = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$dt) {
        return $date;
    }
    $config = privacybored_config();
    $format = (string)($config['date_format'] ?? 'Y-m-d');
    if ($format === '' || !in_array($format, ['Y-m-d', 'd/m/Y', 'm/d/Y', 'd.m.Y'], true)) {
        $format = 'Y-m-d';
    }
    return $dt->format($format);
}
