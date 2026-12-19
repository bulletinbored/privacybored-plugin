<?php

/**
 * privacybored — privacy policy and cookie policy generators.
 *
 * The generated texts are a solid GDPR-oriented baseline, not legal advice:
 * the administrator reviews and completes the fields in the admin section.
 */

require_once __DIR__ . '/helpers.php';

function privacybored_paragraphs(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    $parts = preg_split('/\R{2,}/', $text) ?: [$text];
    $html = '';
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        $html .= '<p>' . nl2br(privacybored_e($part)) . '</p>';
    }
    return $html;
}

function privacybored_detail_row(string $labelKey, string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    return '<div class="privacybored-detail"><dt>' . privacybored_e(privacybored_t($labelKey)) . '</dt><dd>'
        . nl2br(privacybored_e($value)) . '</dd></div>';
}

function privacybored_render_privacy_content(array $settings): string
{
    $services = privacybored_services($settings);
    $hasAnalytics = privacybored_has_category($settings, 'analytics');
    $hasMarketing = privacybored_has_category($settings, 'marketing');
    $hasThirdParties = $services !== [];
    $controllerName = (string)($settings['controller_name'] ?? '');
    $controllerEmail = (string)($settings['controller_email'] ?? '');
    $website = (string)($settings['controller_website'] ?? '');
    $authority = (string)($settings['supervisory_authority'] ?? '');
    $retention = trim((string)($settings['retention_text'] ?? ''));

    $controllerRows = privacybored_detail_row('label_controller_name', $controllerName)
        . privacybored_detail_row('label_controller_address', (string)($settings['controller_address'] ?? ''))
        . privacybored_detail_row('label_controller_email', $controllerEmail)
        . privacybored_detail_row('label_controller_pec', (string)($settings['controller_pec'] ?? ''))
        . privacybored_detail_row('label_controller_phone', (string)($settings['controller_phone'] ?? ''))
        . privacybored_detail_row('label_controller_vat', (string)($settings['controller_vat'] ?? ''))
        . privacybored_detail_row('label_controller_representative', (string)($settings['controller_representative'] ?? ''))
        . privacybored_detail_row('label_controller_website', $website);

    $dpoRows = privacybored_detail_row('label_dpo_name', (string)($settings['dpo_name'] ?? ''))
        . privacybored_detail_row('label_dpo_email', (string)($settings['dpo_email'] ?? ''))
        . privacybored_detail_row('label_dpo_phone', (string)($settings['dpo_phone'] ?? ''))
        . privacybored_detail_row('label_dpo_address', (string)($settings['dpo_address'] ?? ''));

    $dataItems = '<li>' . privacybored_e(privacybored_t('privacy_data_account')) . '</li>'
        . '<li>' . privacybored_e(privacybored_t('privacy_data_content')) . '</li>'
        . '<li>' . privacybored_e(privacybored_t('privacy_data_technical')) . '</li>';
    if ($hasAnalytics) {
        $dataItems .= '<li>' . privacybored_e(privacybored_t('privacy_data_analytics')) . '</li>';
    }
    if ($hasMarketing) {
        $dataItems .= '<li>' . privacybored_e(privacybored_t('privacy_data_marketing')) . '</li>';
    }

    $purposeItems = '<li>' . privacybored_e(privacybored_t('privacy_purpose_service')) . '</li>'
        . '<li>' . privacybored_e(privacybored_t('privacy_purpose_security')) . '</li>'
        . '<li>' . privacybored_e(privacybored_t('privacy_purpose_legal')) . '</li>';
    if ($hasAnalytics) {
        $purposeItems .= '<li>' . privacybored_e(privacybored_t('privacy_purpose_analytics')) . '</li>';
    }
    if ($hasMarketing) {
        $purposeItems .= '<li>' . privacybored_e(privacybored_t('privacy_purpose_marketing')) . '</li>';
    }

    $legalItems = '<li>' . privacybored_e(privacybored_t('privacy_legal_contract')) . '</li>'
        . '<li>' . privacybored_e(privacybored_t('privacy_legal_legitimate')) . '</li>'
        . '<li>' . privacybored_e(privacybored_t('privacy_legal_obligation')) . '</li>';
    if ($hasAnalytics || $hasMarketing) {
        $legalItems .= '<li>' . privacybored_e(privacybored_t('privacy_legal_consent')) . '</li>';
    }

    $recipients = '';
    if ((string)($settings['hosting_name'] ?? '') !== '' || (string)($settings['hosting_address'] ?? '') !== '') {
        $hosting = trim((string)($settings['hosting_name'] ?? ''));
        if ((string)($settings['hosting_address'] ?? '') !== '') {
            $hosting .= ($hosting !== '' ? ', ' : '') . (string)$settings['hosting_address'];
        }
        $recipients .= '<li>' . privacybored_e(privacybored_t('privacy_hosting')) . ' ' . nl2br(privacybored_e($hosting)) . '</li>';
    }
    if ($hasThirdParties) {
        $names = [];
        foreach ($services as $service) {
            $label = (string)($service['label'] ?? '');
            if ($label === '') {
                continue;
            }
            if (!empty($service['privacy_url']) && privacybored_is_valid_http_url((string)$service['privacy_url'])) {
                $names[] = '<a href="' . privacybored_e($service['privacy_url']) . '" target="_blank" rel="noopener noreferrer">' . privacybored_e($label) . '</a>';
            } else {
                $names[] = privacybored_e($label);
            }
        }
        if ($names !== []) {
            $recipients .= '<li>' . privacybored_e(privacybored_t('privacy_third_parties')) . ' ' . implode(', ', $names) . '</li>';
        }
    }
    if ($recipients === '') {
        $recipients = '<li>' . privacybored_e(privacybored_t('privacy_recipients_none')) . '</li>';
    }

    $retentionHtml = $retention !== ''
        ? privacybored_paragraphs($retention)
        : '<p>' . privacybored_e(privacybored_t('privacy_retention_default')) . '</p>';

    $privacyUrl = function_exists('url') ? url('privacy') : '/privacy';
    $cookiesUrl = function_exists('url') ? url('cookies') : '/cookies';

    ob_start();
    ?>
<article class="privacybored-page">
    <header class="privacybored-page-head">
        <h1><?= privacybored_e(privacybored_t('privacy_policy')) ?></h1>
        <p class="privacybored-updated"><?= privacybored_e(privacybored_t('last_updated')) ?>: <?= privacybored_e(privacybored_format_date((string)($settings['last_updated'] ?? ''))) ?></p>
        <p><?= privacybored_e(privacybored_t('privacy_intro')) ?></p>
    </header>

    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_controller_heading')) ?></h2>
        <dl class="privacybored-details"><?= $controllerRows ?></dl>
    </section>

    <?php if ($dpoRows !== ''): ?>
    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_dpo_heading')) ?></h2>
        <dl class="privacybored-details"><?= $dpoRows ?></dl>
    </section>
    <?php endif; ?>

    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_data_heading')) ?></h2>
        <ul><?= $dataItems ?></ul>
    </section>

    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_purposes_heading')) ?></h2>
        <ul><?= $purposeItems ?></ul>
    </section>

    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_legal_heading')) ?></h2>
        <ul><?= $legalItems ?></ul>
    </section>

    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_recipients_heading')) ?></h2>
        <p><?= privacybored_e(privacybored_t('privacy_recipients_intro')) ?></p>
        <ul><?= $recipients ?></ul>
    </section>

    <?php if ($hasThirdParties): ?>
    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_transfers_heading')) ?></h2>
        <p><?= privacybored_e(privacybored_t('privacy_transfers_text')) ?></p>
    </section>
    <?php endif; ?>

    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_retention_heading')) ?></h2>
        <?= $retentionHtml ?>
    </section>

    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_rights_heading')) ?></h2>
        <p><?= privacybored_e(privacybored_t('privacy_rights_intro')) ?></p>
        <ul>
            <li><?= privacybored_e(privacybored_t('privacy_right_access')) ?></li>
            <li><?= privacybored_e(privacybored_t('privacy_right_rectification')) ?></li>
            <li><?= privacybored_e(privacybored_t('privacy_right_erasure')) ?></li>
            <li><?= privacybored_e(privacybored_t('privacy_right_restriction')) ?></li>
            <li><?= privacybored_e(privacybored_t('privacy_right_portability')) ?></li>
            <li><?= privacybored_e(privacybored_t('privacy_right_objection')) ?></li>
            <li><?= privacybored_e(privacybored_t('privacy_right_withdraw')) ?></li>
            <li><?= privacybored_e(privacybored_t('privacy_right_complaint')) ?></li>
        </ul>
        <?php if ($controllerEmail !== ''): ?>
        <p><?= privacybored_e(privacybored_t('privacy_rights_contact')) ?> <a href="mailto:<?= privacybored_e($controllerEmail) ?>"><?= privacybored_e($controllerEmail) ?></a></p>
        <?php endif; ?>
        <?php if ($authority !== ''): ?>
        <p><?= privacybored_e(privacybored_t('privacy_authority_line')) ?> <?= privacybored_e($authority) ?></p>
        <?php endif; ?>
    </section>

    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_cookies_heading')) ?></h2>
        <p><?= privacybored_e(privacybored_t('privacy_cookies_text')) ?> <a href="<?= privacybored_e($cookiesUrl) ?>"><?= privacybored_e(privacybored_t('cookie_policy')) ?></a>.</p>
        <p><button type="button" class="btn btn-outline-primary btn-sm" data-privacybored-open-preferences><?= privacybored_e(privacybored_t('cookie_preferences')) ?></button></p>
    </section>

    <section>
        <h2><?= privacybored_e(privacybored_t('privacy_changes_heading')) ?></h2>
        <p><?= privacybored_e(privacybored_t('privacy_changes_text')) ?></p>
    </section>

    <?php if (trim((string)($settings['privacy_extra_html'] ?? '')) !== ''): ?>
    <section class="privacybored-extra">
        <?= (string)$settings['privacy_extra_html'] ?>
    </section>
    <?php endif; ?>

    <footer class="privacybored-page-foot">
        <a href="<?= privacybored_e($privacyUrl) ?>"><?= privacybored_e(privacybored_t('privacy_policy')) ?></a>
        <span aria-hidden="true">·</span>
        <a href="<?= privacybored_e($cookiesUrl) ?>"><?= privacybored_e(privacybored_t('cookie_policy')) ?></a>
    </footer>
</article>
    <?php
    return (string)ob_get_clean();
}

function privacybored_render_cookie_content(array $settings): string
{
    $services = privacybored_services($settings);
    $days = (int)($settings['consent_duration_days'] ?? 180);
    $privacyUrl = function_exists('url') ? url('privacy') : '/privacy';
    $cookiesUrl = function_exists('url') ? url('cookies') : '/cookies';

    $rows = '';
    $rows .= '<tr>'
        . '<td>' . privacybored_e(privacybored_t('category_necessary')) . '</td>'
        . '<td><code>BBSESSID</code></td>'
        . '<td>' . privacybored_e(privacybored_t('cookie_bbsessid_purpose')) . '</td>'
        . '<td>' . privacybored_e(privacybored_t('cookie_duration_session')) . '</td>'
        . '</tr>';
    $rows .= '<tr>'
        . '<td>' . privacybored_e(privacybored_t('category_necessary')) . '</td>'
        . '<td><code>bb_privacy_consent</code></td>'
        . '<td>' . privacybored_e(privacybored_t('cookie_consent_purpose')) . '</td>'
        . '<td>' . privacybored_e(privacybored_t('cookie_duration_days', ['n' => $days])) . '</td>'
        . '</tr>';
    $rows .= '<tr>'
        . '<td>' . privacybored_e(privacybored_t('category_preferences')) . '</td>'
        . '<td><code>lang</code></td>'
        . '<td>' . privacybored_e(privacybored_t('cookie_lang_purpose')) . '</td>'
        . '<td>' . privacybored_e(privacybored_t('cookie_duration_1_year')) . '</td>'
        . '</tr>';

    $providerNames = [];
    foreach ($services as $service) {
        $category = (string)($service['category'] ?? 'analytics');
        $purpose = privacybored_t((string)($service['purpose_key'] ?? 'service_purpose_custom'));
        $label = (string)($service['label'] ?? '');
        if ($label !== '') {
            if (!empty($service['privacy_url']) && privacybored_is_valid_http_url((string)$service['privacy_url'])) {
                $providerNames[] = '<a href="' . privacybored_e($service['privacy_url']) . '" target="_blank" rel="noopener noreferrer">' . privacybored_e($label) . '</a>';
            } else {
                $providerNames[] = privacybored_e($label);
            }
        }
        $cookies = is_array($service['cookies'] ?? null) ? $service['cookies'] : [];
        if ($cookies === []) {
            $rows .= '<tr>'
                . '<td>' . privacybored_e(privacybored_t('category_' . $category)) . '</td>'
                . '<td><code>—</code></td>'
                . '<td>' . privacybored_e($purpose) . '</td>'
                . '<td>' . privacybored_e(privacybored_t('cookie_duration_depends')) . '</td>'
                . '</tr>';
            continue;
        }
        foreach ($cookies as $cookie) {
            $rows .= '<tr>'
                . '<td>' . privacybored_e(privacybored_t('category_' . $category)) . '</td>'
                . '<td><code>' . privacybored_e($cookie['name'] ?? '') . '</code></td>'
                . '<td>' . privacybored_e($purpose) . '</td>'
                . '<td>' . privacybored_e(privacybored_t((string)($cookie['duration_key'] ?? 'cookie_duration_depends'))) . '</td>'
                . '</tr>';
        }
    }

    $providersHtml = $providerNames === []
        ? '<p>' . privacybored_e(privacybored_t('privacy_recipients_none')) . '</p>'
        : '<p>' . privacybored_e(privacybored_t('cookie_third_parties_text')) . '</p><ul><li>' . implode('</li><li>', $providerNames) . '</li></ul>';

    ob_start();
    ?>
<article class="privacybored-page">
    <header class="privacybored-page-head">
        <h1><?= privacybored_e(privacybored_t('cookie_policy')) ?></h1>
        <p class="privacybored-updated"><?= privacybored_e(privacybored_t('last_updated')) ?>: <?= privacybored_e(privacybored_format_date((string)($settings['last_updated'] ?? ''))) ?></p>
        <p><?= privacybored_e(privacybored_t('cookie_intro')) ?></p>
        <p><?= privacybored_e(privacybored_t('cookie_legal_basis')) ?></p>
    </header>

    <section>
        <h2><?= privacybored_e(privacybored_t('cookie_table_heading')) ?></h2>
        <p><?= privacybored_e(privacybored_t('cookie_categories_text')) ?></p>
        <div class="privacybored-table-wrap">
            <table class="table table-striped align-middle privacybored-cookie-table">
                <thead>
                    <tr>
                        <th scope="col"><?= privacybored_e(privacybored_t('cookie_table_category')) ?></th>
                        <th scope="col"><?= privacybored_e(privacybored_t('cookie_table_name')) ?></th>
                        <th scope="col"><?= privacybored_e(privacybored_t('cookie_table_purpose')) ?></th>
                        <th scope="col"><?= privacybored_e(privacybored_t('cookie_table_duration')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?= $rows ?>
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2><?= privacybored_e(privacybored_t('cookie_third_parties_heading')) ?></h2>
        <?= $providersHtml ?>
    </section>

    <section>
        <h2><?= privacybored_e(privacybored_t('cookie_manage_heading')) ?></h2>
        <p><?= privacybored_e(privacybored_t('cookie_manage_text')) ?></p>
        <p><?= privacybored_e(privacybored_t('cookie_withdraw_text')) ?></p>
        <p>
            <button type="button" class="btn btn-outline-primary btn-sm" data-privacybored-open-preferences><?= privacybored_e(privacybored_t('cookie_preferences')) ?></button>
        </p>
    </section>

    <section>
        <p><?= privacybored_e(privacybored_t('cookie_privacy_link_intro')) ?> <a href="<?= privacybored_e($privacyUrl) ?>"><?= privacybored_e(privacybored_t('privacy_policy')) ?></a>.</p>
    </section>

    <?php if (trim((string)($settings['cookie_extra_html'] ?? '')) !== ''): ?>
    <section class="privacybored-extra">
        <?= (string)$settings['cookie_extra_html'] ?>
    </section>
    <?php endif; ?>

    <footer class="privacybored-page-foot">
        <a href="<?= privacybored_e($privacyUrl) ?>"><?= privacybored_e(privacybored_t('privacy_policy')) ?></a>
        <span aria-hidden="true">·</span>
        <a href="<?= privacybored_e($cookiesUrl) ?>"><?= privacybored_e(privacybored_t('cookie_policy')) ?></a>
    </footer>
</article>
    <?php
    return (string)ob_get_clean();
}
