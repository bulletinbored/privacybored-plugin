<?php

/**
 * privacybored plugin tests — validation, CSP origins, generated pages,
 * consent cookie handling and banner/config output.
 */

require_once __DIR__ . '/../privacybored.php';
require_once __DIR__ . '/../../../lib/PluginManager.php';

function privacybored_test_valid_payload(): array
{
    return [
        'controller_name' => 'Acme Forum S.r.l.',
        'controller_address' => "Via Roma 1\n20100 Milano (MI)",
        'controller_email' => 'privacy@example.com',
        'controller_pec' => 'acme@pec.example.com',
        'controller_phone' => '+39 02 1234567',
        'controller_vat' => 'IT12345678901',
        'controller_representative' => 'Mario Rossi',
        'controller_website' => 'https://forum.example.com',
        'dpo_name' => 'Giulia Bianchi',
        'dpo_email' => 'dpo@example.com',
        'dpo_phone' => '+39 02 7654321',
        'dpo_address' => 'Via DPO 2, Milano',
        'hosting_name' => 'Example Hosting',
        'hosting_address' => 'Via Server 3, Frankfurt',
        'supervisory_authority' => 'Garante per la protezione dei dati personali',
        'retention_text' => "Account data: until deletion.\n\nLogs: 30 days.",
        'last_updated' => '2026-12-19',
        'privacy_extra_html' => '<p>Extra privacy</p>',
        'cookie_extra_html' => '<p>Extra cookie</p>',
        'consent_duration_days' => '180',
        'enable_banner' => '1',
        'show_footer_links' => '1',
        'ga4_id' => 'g-abc1234567',
        'gtm_id' => 'gtm-abc1234',
        'google_ads_id' => 'aw-123456789',
        'search_console_code' => 'abcDEF_123-456',
        'meta_pixel_id' => '123456789012345',
        'clarity_id' => 'abcdefghij',
        'hotjar_id' => '1234567',
        'matomo_url' => 'https://matomo.example.com/',
        'matomo_site_id' => '1',
        'linkedin_partner_id' => '1234567',
        'tiktok_pixel_id' => 'C4A1B2C3D4E5F6G7H8',
        'pinterest_tag_id' => '2612345678901',
        'custom_analytics_script' => '<script src="https://cdn.example.com/a.js"></script>',
        'custom_marketing_script' => '<script src="https://cdn.example.com/m.js"></script>',
    ];
}

function test_privacybored_manifest_is_valid(): Test
{
    $t = new Test('privacybored - manifest is valid');
    $manifest = json_decode((string)file_get_contents(__DIR__ . '/../manifest.json'), true);
    $t->assert('manifest parses', is_array($manifest));
    $pm = new PluginManager(sys_get_temp_dir() . '/bb_privacybored_empty_plugins', sys_get_temp_dir() . '/bb_privacybored_empty_manifest.json');
    $result = $pm->validateManifest((array)$manifest);
    $t->assert('manifest validation passes', !empty($result['valid']));
    if (empty($result['valid'])) {
        $t->assert('errors: ' . implode('; ', $result['errors']), false);
    }
    $t->assertEquals('bootstrap file declared', 'privacybored.php', $manifest['bootstrap'] ?? null);
    return $t;
}

function test_privacybored_validation(): Test
{
    $t = new Test('privacybored - settings validation');
    $valid = privacybored_validate_settings(privacybored_test_valid_payload());
    $t->assertCount('valid payload has no errors', 0, $valid['errors']);
    $t->assertEquals('GA4 ID normalized uppercase', 'G-ABC1234567', $valid['settings']['ga4_id']);
    $t->assertEquals('GTM ID normalized uppercase', 'GTM-ABC1234', $valid['settings']['gtm_id']);
    $t->assertEquals('Google Ads ID normalized uppercase', 'AW-123456789', $valid['settings']['google_ads_id']);
    $t->assertEquals('Matomo URL trailing slash trimmed', 'https://matomo.example.com', $valid['settings']['matomo_url']);
    $t->assertEquals('consent duration cast to int', 180, $valid['settings']['consent_duration_days']);

    $invalid = privacybored_test_valid_payload();
    $invalid['controller_email'] = 'not-an-email';
    $invalid['ga4_id'] = 'UA-1234';
    $invalid['matomo_url'] = 'http://matomo.example.com';
    $invalid['matomo_site_id'] = '';
    $invalid['last_updated'] = '2026-13-40';
    $invalid['consent_duration_days'] = '5';
    $result = privacybored_validate_settings($invalid);
    $t->assert('invalid payload reports errors', count($result['errors']) >= 6);
    $t->assert('bad email reported', count(array_filter($result['errors'], fn($e) => str_contains($e, 'email'))) === 1);
    $t->assert('bad GA reported', count(array_filter($result['errors'], fn($e) => str_contains($e, 'Google Analytics'))) === 1);
    $t->assert('HTTP Matomo rejected', count(array_filter($result['errors'], fn($e) => str_contains($e, 'HTTPS'))) === 1);
    $t->assertEquals('last_updated falls back to today', gmdate('Y-m-d'), $result['settings']['last_updated']);
    $t->assertEquals('invalid duration falls back to 180', 180, $result['settings']['consent_duration_days']);
    return $t;
}

function test_privacybored_csp_extra(): Test
{
    $t = new Test('privacybored - CSP extra origins');
    $t->assertEquals('no services produces no extra CSP', [], privacybored_build_csp_extra(privacybored_default_settings()));

    $settings = privacybored_default_settings();
    $settings['ga4_id'] = 'G-ABC1234567';
    $settings['meta_pixel_id'] = '123456789012345';
    $settings['clarity_id'] = 'abcdefghij';
    $settings['matomo_url'] = 'https://matomo.example.com';
    $settings['matomo_site_id'] = '1';
    $settings['custom_analytics_script'] = '<script src="https://cdn.example.com/track.js"></script>';
    $extra = privacybored_build_csp_extra($settings);

    $t->assertContains('Google Tag Manager script allowed', 'https://www.googletagmanager.com', $extra['script-src'] ?? []);
    $t->assertContains('Meta Pixel script allowed', 'https://connect.facebook.net', $extra['script-src'] ?? []);
    $t->assertContains('Matomo origin allowed', 'https://matomo.example.com', $extra['script-src'] ?? []);
    $t->assertContains('Clarity origin allowed', 'https://www.clarity.ms', $extra['connect-src'] ?? []);
    $t->assertContains('Custom script origin allowed', 'https://cdn.example.com', $extra['script-src'] ?? []);
    $t->assertContains('Custom script origin allowed for connections', 'https://cdn.example.com', $extra['connect-src'] ?? []);

    $clean = bb_csp_clean_origins(["https://ok.example.com", "https://ok.example.com/path", "https://evil.com; script-src *", "wss://ws.example.com", "http://plain.example.com"]);
    $t->assertEquals('CSP origin sanitizer keeps only valid https/wss origins', ['https://ok.example.com', 'wss://ws.example.com'], $clean);
    return $t;
}

function test_privacybored_privacy_page(): Test
{
    $t = new Test('privacybored - generated privacy policy');
    $settings = privacybored_validate_settings(privacybored_test_valid_payload())['settings'];
    $settings['controller_name'] = '<script>alert(1)</script> Acme';
    $html = privacybored_render_privacy_content($settings);

    $t->assert('controller name is escaped', str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt; Acme'));
    $t->assert('raw script is not injected', !str_contains($html, '<script>alert(1)</script>'));
    $t->assert('address is rendered', str_contains($html, 'Via Roma 1'));
    $t->assert('DPO section is rendered', str_contains($html, 'Giulia Bianchi'));
    $t->assert('rights section is rendered', str_contains($html, 'data-privacybored-open-preferences'));
    $t->assert('active analytics provider listed', str_contains($html, 'Google Analytics 4'));
    $t->assert('active marketing provider listed', str_contains($html, 'Meta Pixel'));
    $t->assert('custom retention text used', str_contains($html, 'Logs: 30 days.'));
    $t->assert('extra HTML appended', str_contains($html, '<p>Extra privacy</p>'));
    $t->assert('cookie policy linked', str_contains($html, '/cookies') || str_contains($html, 'cookies'));

    $minimal = privacybored_render_privacy_content(privacybored_default_settings());
    $t->assert('minimal policy still renders', str_contains($minimal, 'Data controller'));
    $t->assert('empty DPO section omitted', !str_contains($minimal, 'Data protection officer (DPO)'));
    $t->assert('no third parties note when none configured', str_contains($minimal, 'No external service is currently configured'));
    return $t;
}

function test_privacybored_cookie_page(): Test
{
    $t = new Test('privacybored - generated cookie policy');
    $settings = privacybored_validate_settings(privacybored_test_valid_payload())['settings'];
    $html = privacybored_render_cookie_content($settings);
    $t->assert('session cookie listed', str_contains($html, 'BBSESSID'));
    $t->assert('consent cookie listed', str_contains($html, 'bb_privacy_consent'));
    $t->assert('language cookie listed', str_contains($html, '<code>lang</code>'));
    $t->assert('GA cookies listed', str_contains($html, '_ga'));
    $t->assert('Meta cookies listed', str_contains($html, '_fbp'));
    $t->assert('Matomo cookies listed', str_contains($html, '_pk_id.*'));
    $t->assert('consent duration rendered', str_contains($html, '180'));
    $t->assert('preferences button rendered', str_contains($html, 'data-privacybored-open-preferences'));
    $t->assert('third-party provider listed', str_contains($html, 'Hotjar'));

    $minimal = privacybored_render_cookie_content(privacybored_default_settings());
    $t->assert('minimal cookie page still lists core cookies', str_contains($minimal, 'BBSESSID') && str_contains($minimal, 'bb_privacy_consent'));
    return $t;
}

function test_privacybored_consent_cookie(): Test
{
    $t = new Test('privacybored - consent cookie parsing');
    $settings = privacybored_validate_settings(privacybored_test_valid_payload())['settings'];
    $payload = [
        'v' => privacybored_consent_fingerprint($settings),
        'ts' => (int)floor(microtime(true) * 1000),
        'preferences' => true,
        'analytics' => true,
        'marketing' => false,
    ];
    $encoded = rtrim(strtr(base64_encode((string)json_encode($payload)), '+/', '-_'), '=');
    $oldCookie = $_COOKIE['bb_privacy_consent'] ?? null;
    $_COOKIE['bb_privacy_consent'] = $encoded;

    $consent = privacybored_current_consent($settings);
    $t->assert('valid cookie is parsed', is_array($consent));
    $t->assertEquals('necessary always granted', true, $consent['necessary'] ?? null);
    $t->assertEquals('preferences preserved', true, $consent['preferences'] ?? null);
    $t->assertEquals('analytics preserved', true, $consent['analytics'] ?? null);
    $t->assertEquals('marketing preserved', false, $consent['marketing'] ?? null);

    $other = $settings;
    $other['ga4_id'] = 'G-OTHER12345';
    $t->assertNull('fingerprint change invalidates consent', privacybored_current_consent($other));

    $payload['ts'] = (int)floor(microtime(true) * 1000) - (181 * 86400 * 1000);
    $_COOKIE['bb_privacy_consent'] = rtrim(strtr(base64_encode((string)json_encode($payload)), '+/', '-_'), '=');
    $t->assertNull('expired consent is rejected', privacybored_current_consent($settings));

    if ($oldCookie === null) {
        unset($_COOKIE['bb_privacy_consent']);
    } else {
        $_COOKIE['bb_privacy_consent'] = $oldCookie;
    }
    return $t;
}

function test_privacybored_banner_output(): Test
{
    $t = new Test('privacybored - banner and frontend config');
    $settings = privacybored_validate_settings(privacybored_test_valid_payload())['settings'];
    $settings['custom_analytics_script'] = '<script>window.x = "</script>";</script>';
    $config = privacybored_frontend_config($settings);
    $t->assert('fingerprint present', strlen((string)$config['fingerprint']) === 16);
    $t->assert('services passed to JS', $config['services']['ga4'] === 'G-ABC1234567');
    $t->assert('meta pixel passed to JS', $config['services']['metaPixel'] === '123456789012345');
    $json = privacybored_json_for_script($config);
    $t->assert('JSON is safe inside script tag', !str_contains($json, '</script>'));
    $t->assert('initial consent absent without cookie', $config['initialConsent'] === null);

    $consent = null;
    ob_start();
    include __DIR__ . '/../views/banner.php';
    $html = (string)ob_get_clean();
    $t->assert('banner is not hidden without consent', !str_contains($html, 'id="privacybored-banner" class="privacybored-banner" role="dialog" aria-modal="false" aria-labelledby="privacybored-banner-title" aria-describedby="privacybored-banner-desc" hidden'));
    $t->assert('accept all button present', str_contains($html, 'data-privacybored-action="accept-all"'));
    $t->assert('reject all button present', str_contains($html, 'data-privacybored-action="reject-all"'));
    $t->assert('customize button present', str_contains($html, 'data-privacybored-action="customize"'));
    $t->assert('granular checkboxes present', str_contains($html, 'data-privacybored-category="analytics"') && str_contains($html, 'data-privacybored-category="marketing"'));
    $t->assert('necessary checkbox is disabled', str_contains($html, '<input type="checkbox" checked disabled>'));
    $t->assert('banner has accessible label', str_contains($html, 'aria-labelledby="privacybored-banner-title"'));

    $consent = ['necessary' => true, 'preferences' => false, 'analytics' => false, 'marketing' => false];
    ob_start();
    include __DIR__ . '/../views/banner.php';
    $hiddenHtml = (string)ob_get_clean();
    $t->assert('banner is hidden when consent exists', str_contains($hiddenHtml, 'aria-describedby="privacybored-banner-desc" hidden>'));

    $disabled = privacybored_default_settings();
    $disabled['enable_banner'] = 0;
    $settings = $disabled;
    $consent = null;
    ob_start();
    include __DIR__ . '/../views/banner.php';
    $noBanner = (string)ob_get_clean();
    $t->assertEquals('banner markup omitted when disabled', '', $noBanner);
    return $t;
}

register_tests(
    'test_privacybored_manifest_is_valid',
    'test_privacybored_validation',
    'test_privacybored_csp_extra',
    'test_privacybored_privacy_page',
    'test_privacybored_cookie_page',
    'test_privacybored_consent_cookie',
    'test_privacybored_banner_output'
);
