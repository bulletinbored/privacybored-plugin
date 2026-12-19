<?php
if (empty($settings['enable_banner'])) {
    return;
}
$consentPrefs = !empty($consent['preferences']);
$consentAnalytics = !empty($consent['analytics']);
$consentMarketing = !empty($consent['marketing']);
$privacyUrl = function_exists('url') ? url('privacy') : '/privacy';
$cookiesUrl = function_exists('url') ? url('cookies') : '/cookies';
?>
<div id="privacybored-banner" class="privacybored-banner" role="dialog" aria-modal="false" aria-labelledby="privacybored-banner-title" aria-describedby="privacybored-banner-desc"<?= $consent !== null ? ' hidden' : '' ?>>
    <div class="privacybored-banner-inner">
        <div class="privacybored-view" data-privacybored-view="main">
            <h2 id="privacybored-banner-title" class="privacybored-title"><?= privacybored_e(privacybored_t('banner_title')) ?></h2>
            <p id="privacybored-banner-desc" class="privacybored-text"><?= privacybored_e(privacybored_t('banner_description', ['days' => (int)($settings['consent_duration_days'] ?? 180)])) ?></p>
            <p class="privacybored-links">
                <a href="<?= privacybored_e($privacyUrl) ?>"><?= privacybored_e(privacybored_t('privacy_policy')) ?></a>
                <span aria-hidden="true">·</span>
                <a href="<?= privacybored_e($cookiesUrl) ?>"><?= privacybored_e(privacybored_t('cookie_policy')) ?></a>
            </p>
            <div class="privacybored-actions">
                <button type="button" class="privacybored-btn privacybored-btn-primary" data-privacybored-action="reject-all">
                    <?= privacybored_e(privacybored_t('banner_reject_all')) ?>
                </button>
                <button type="button" class="privacybored-btn privacybored-btn-secondary" data-privacybored-action="customize" aria-expanded="false">
                    <?= privacybored_e(privacybored_t('banner_customize')) ?>
                </button>
                <button type="button" class="privacybored-btn privacybored-btn-primary" data-privacybored-action="accept-all">
                    <?= privacybored_e(privacybored_t('banner_accept_all')) ?>
                </button>
            </div>
        </div>

        <form class="privacybored-view privacybored-prefs" data-privacybored-view="preferences" hidden>
            <h2 class="privacybored-title"><?= privacybored_e(privacybored_t('banner_preferences_title')) ?></h2>
            <p class="privacybored-text"><?= privacybored_e(privacybored_t('banner_preferences_description')) ?></p>
            <fieldset class="privacybored-fieldset">
                <legend class="visually-hidden"><?= privacybored_e(privacybored_t('banner_preferences_title')) ?></legend>
                <label class="privacybored-pref">
                    <input type="checkbox" checked disabled>
                    <span>
                        <strong><?= privacybored_e(privacybored_t('category_necessary')) ?></strong>
                        <small><?= privacybored_e(privacybored_t('category_necessary_desc')) ?></small>
                    </span>
                </label>
                <label class="privacybored-pref">
                    <input type="checkbox" name="preferences" value="1" data-privacybored-category="preferences" <?= $consentPrefs ? 'checked' : '' ?>>
                    <span>
                        <strong><?= privacybored_e(privacybored_t('category_preferences')) ?></strong>
                        <small><?= privacybored_e(privacybored_t('category_preferences_desc')) ?></small>
                    </span>
                </label>
                <label class="privacybored-pref">
                    <input type="checkbox" name="analytics" value="1" data-privacybored-category="analytics" <?= $consentAnalytics ? 'checked' : '' ?>>
                    <span>
                        <strong><?= privacybored_e(privacybored_t('category_analytics')) ?></strong>
                        <small><?= privacybored_e(privacybored_t('category_analytics_desc')) ?></small>
                    </span>
                </label>
                <label class="privacybored-pref">
                    <input type="checkbox" name="marketing" value="1" data-privacybored-category="marketing" <?= $consentMarketing ? 'checked' : '' ?>>
                    <span>
                        <strong><?= privacybored_e(privacybored_t('category_marketing')) ?></strong>
                        <small><?= privacybored_e(privacybored_t('category_marketing_desc')) ?></small>
                    </span>
                </label>
            </fieldset>
            <div class="privacybored-actions">
                <button type="button" class="privacybored-btn privacybored-btn-secondary" data-privacybored-action="back">
                    <?= privacybored_e(privacybored_t('banner_back')) ?>
                </button>
                <button type="submit" class="privacybored-btn privacybored-btn-primary" data-privacybored-action="save-preferences">
                    <?= privacybored_e(privacybored_t('banner_save_preferences')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
