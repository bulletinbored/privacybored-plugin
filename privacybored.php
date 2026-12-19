<?php
/**
 * Plugin Name: PrivacyBored
 * Version: 1.0.0
 * Author: mlzog
 * License: BSD Zero Clause License
 * Description: GDPR-oriented privacy and cookie section: controller/DPO details, consent-gated analytics and marketing tags, generated privacy and cookie pages, and a consent banner.
 */

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/pages.php';

function privacybored_init(): void
{
    $pm = privacybored_plugin_manager();
    if ($pm === null) {
        return;
    }
    $pm->addHook('before_render', 'privacybored_render_head', 5);
    $pm->addHook('footer_before_render', 'privacybored_render_footer', 5);
    $pm->addHook('admin_sidebar_items', 'privacybored_admin_sidebar_item', 5);

    $pm->registerRoute('GET', '/admin/privacybored', 'privacybored_handle_admin_get', ['admin']);
    $pm->registerRoute('POST', '/admin/privacybored', 'privacybored_handle_admin_post', ['admin']);

    foreach (['/privacy', '/privacy-policy', '/informativa-privacy'] as $path) {
        $pm->registerRoute('GET', $path, 'privacybored_handle_privacy_page');
    }
    foreach (['/cookies', '/cookie-policy', '/cookie'] as $path) {
        $pm->registerRoute('GET', $path, 'privacybored_handle_cookie_page');
    }
}

function privacybored_render_head(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $settings = privacybored_settings();

    $cssFile = __DIR__ . '/assets/privacybored.css';
    $cssUrl = base_url() . '/plugins/privacybored/assets/privacybored.css?v=' . (@filemtime($cssFile) ?: '1');
    echo '<link rel="stylesheet" href="' . privacybored_e($cssUrl) . '">' . "\n";

    $verification = privacybored_clean_text($settings['search_console_code'] ?? '', 200);
    if ($verification !== '') {
        echo '<meta name="google-site-verification" content="' . privacybored_e($verification) . '">' . "\n";
    }
}

function privacybored_render_footer(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $settings = privacybored_settings();
    $services = privacybored_services($settings);
    $needsScript = !empty($settings['enable_banner'])
        || !empty($settings['show_footer_links'])
        || $services !== [];
    if (!$needsScript) {
        return;
    }

    $frontendConfig = privacybored_frontend_config($settings);
    $consent = $frontendConfig['initialConsent'];

    ob_start();
    include __DIR__ . '/views/banner.php';
    echo ob_get_clean();

    $nonce = function_exists('csp_nonce') ? csp_nonce() : '';
    echo '<script type="application/json" id="privacybored-config" nonce="' . privacybored_e($nonce) . '">'
        . privacybored_json_for_script($frontendConfig)
        . '</script>' . "\n";

    $jsFile = __DIR__ . '/assets/privacybored.js';
    $jsUrl = base_url() . '/plugins/privacybored/assets/privacybored.js?v=' . (@filemtime($jsFile) ?: '1');
    echo '<script src="' . privacybored_e($jsUrl) . '" nonce="' . privacybored_e($nonce) . '" defer></script>' . "\n";
}

function privacybored_admin_sidebar_item(): void
{
    $path = ltrim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $base = trim((string)parse_url(base_url(), PHP_URL_PATH), '/');
    if ($base !== '') {
        if ($path === $base) {
            $path = '';
        } elseif (str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base) + 1);
        }
    }
    $active = $path === 'admin/privacybored';
    $href = function_exists('url') ? url('admin/privacybored') : '/admin/privacybored';
    ?>
    <li>
        <a href="<?= privacybored_e($href) ?>" class="<?= $active ? 'active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
            <i class="fas fa-shield-halved"></i>
            <span><?= privacybored_e(privacybored_t('admin_title')) ?></span>
        </a>
    </li>
    <?php
}

function privacybored_handle_admin_get(array $params = []): \Bulletin\Response
{
    bb_require_permission('settings.manage');

    $settings = privacybored_settings();
    $errors = [];
    $success = false;
    if (!empty($_SESSION['privacybored_saved'])) {
        $success = true;
        unset($_SESSION['privacybored_saved']);
    }
    if (!empty($_SESSION['privacybored_errors']) && is_array($_SESSION['privacybored_errors'])) {
        $errors = $_SESSION['privacybored_errors'];
        unset($_SESSION['privacybored_errors']);
    }

    ob_start();
    include __DIR__ . '/views/admin.php';
    return \Bulletin\Response::html((string)ob_get_clean());
}

function privacybored_handle_admin_post(array $params = []): \Bulletin\Response
{
    bb_require_permission('settings.manage');

    if (!csrf_validate_request()) {
        $_SESSION['privacybored_errors'] = [privacybored_t('error_csrf')];
        return redirect(url('admin/privacybored'));
    }
    if (!rate_limit('privacybored_save', 30, 3600, (string)($_SESSION['user_id'] ?? 0))) {
        $_SESSION['privacybored_errors'] = [privacybored_t('error_rate_limit')];
        return redirect(url('admin/privacybored'));
    }

    $input = [];
    foreach (array_keys(privacybored_default_settings()) as $key) {
        if (array_key_exists($key, $_POST)) {
            $input[$key] = $_POST[$key];
        }
    }
    $result = privacybored_validate_settings($input);

    if ($result['errors'] !== []) {
        $settings = $result['settings'];
        $errors = $result['errors'];
        $success = false;
        ob_start();
        include __DIR__ . '/views/admin.php';
        return \Bulletin\Response::html((string)ob_get_clean());
    }

    $clean = $result['settings'];
    $pm = privacybored_plugin_manager();
    if ($pm === null || !method_exists($pm, 'setSetting')) {
        $_SESSION['privacybored_errors'] = [privacybored_t('error_save')];
        return redirect(url('admin/privacybored'));
    }
    $pm->setSetting('privacybored', 'settings', $clean);

    if (!class_exists('ConfigManager')) {
        require_once __DIR__ . '/../../lib/ConfigManager.php';
    }
    $cspExtra = privacybored_build_csp_extra($clean);
    $configSaved = ConfigManager::update(static function (array $fresh) use ($cspExtra): array {
        if ($cspExtra === []) {
            unset($fresh['csp_extra']);
        } else {
            $fresh['csp_extra'] = $cspExtra;
        }
        return $fresh;
    });
    if (!$configSaved) {
        $_SESSION['privacybored_errors'] = [privacybored_t('error_csp_save')];
    } else {
        $_SESSION['privacybored_saved'] = true;
        if (function_exists('log_admin_action')) {
            log_admin_action('privacybored_settings_save', ['services' => array_keys(privacybored_services($clean))]);
        }
    }
    return redirect(url('admin/privacybored'));
}

function privacybored_handle_privacy_page(array $params = []): \Bulletin\Response
{
    $settings = privacybored_settings();
    ob_start();
    include __DIR__ . '/views/privacy.php';
    return \Bulletin\Response::html((string)ob_get_clean());
}

function privacybored_handle_cookie_page(array $params = []): \Bulletin\Response
{
    $settings = privacybored_settings();
    ob_start();
    include __DIR__ . '/views/cookies.php';
    return \Bulletin\Response::html((string)ob_get_clean());
}
