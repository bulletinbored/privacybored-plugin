<?php
$privacyPreviewUrl = url('privacy');
$cookiesPreviewUrl = url('cookies');
$missingFields = [];
if (trim((string)($settings['controller_name'] ?? '')) === '') {
    $missingFields[] = privacybored_t('label_controller_name');
}
if (trim((string)($settings['controller_email'] ?? '')) === '') {
    $missingFields[] = privacybored_t('label_controller_email');
}
$activeServices = privacybored_services($settings);
?>
<?php include __DIR__ . '/../../../views/admin_header.php'; render_admin_header(privacybored_t('admin_title')); ?>
<div class="container-fluid">
    <div class="page-head">
        <div>
            <h1 class="page-title"><?= privacybored_e(privacybored_t('admin_title')) ?></h1>
            <p class="page-subtitle"><?= privacybored_e(privacybored_t('admin_subtitle')) ?></p>
        </div>
        <div class="page-actions d-flex gap-2 flex-wrap">
            <a href="<?= privacybored_e($privacyPreviewUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="fas fa-file-shield"></i> <?= privacybored_e(privacybored_t('admin_preview_privacy')) ?>
            </a>
            <a href="<?= privacybored_e($cookiesPreviewUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="fas fa-cookie-bite"></i> <?= privacybored_e(privacybored_t('admin_preview_cookies')) ?>
            </a>
            <button type="submit" form="privacyboredForm" name="save_privacybored" value="1" class="btn btn-primary">
                <i class="fas fa-save"></i> <?= privacybored_e(privacybored_t('admin_save')) ?>
            </button>
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i> <?= privacybored_e(privacybored_t('admin_saved')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1"><i class="fas fa-exclamation-triangle me-1"></i><?= privacybored_e(privacybored_t('admin_errors_title')) ?></div>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?>
                    <li><?= privacybored_e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($missingFields !== []): ?>
        <div class="alert alert-warning" role="alert">
            <i class="fas fa-circle-info me-1"></i>
            <?= privacybored_e(privacybored_t('admin_warning_controller')) ?> <?= privacybored_e(implode(', ', $missingFields)) ?>
        </div>
    <?php endif; ?>

    <div class="alert alert-info">
        <i class="fas fa-shield-halved me-1"></i>
        <?= privacybored_e(privacybored_t('admin_consent_note')) ?>
    </div>

    <form method="POST" action="<?= privacybored_e(url('admin/privacybored')) ?>" id="privacyboredForm">
        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-building-shield me-2"></i><?= privacybored_e(privacybored_t('admin_section_controller')) ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="pb_controller_name"><?= privacybored_e(privacybored_t('label_controller_name')) ?></label>
                                <input type="text" class="form-control" id="pb_controller_name" name="controller_name" maxlength="200" value="<?= privacybored_e($settings['controller_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="pb_controller_vat"><?= privacybored_e(privacybored_t('label_controller_vat')) ?></label>
                                <input type="text" class="form-control" id="pb_controller_vat" name="controller_vat" maxlength="40" value="<?= privacybored_e($settings['controller_vat'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="pb_controller_address"><?= privacybored_e(privacybored_t('label_controller_address')) ?></label>
                                <textarea class="form-control" id="pb_controller_address" name="controller_address" rows="2" maxlength="500"><?= privacybored_e($settings['controller_address'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="pb_controller_email"><?= privacybored_e(privacybored_t('label_controller_email')) ?></label>
                                <input type="email" class="form-control" id="pb_controller_email" name="controller_email" maxlength="254" value="<?= privacybored_e($settings['controller_email'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="pb_controller_pec"><?= privacybored_e(privacybored_t('label_controller_pec')) ?></label>
                                <input type="email" class="form-control" id="pb_controller_pec" name="controller_pec" maxlength="254" value="<?= privacybored_e($settings['controller_pec'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="pb_controller_phone"><?= privacybored_e(privacybored_t('label_controller_phone')) ?></label>
                                <input type="text" class="form-control" id="pb_controller_phone" name="controller_phone" maxlength="60" value="<?= privacybored_e($settings['controller_phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="pb_controller_representative"><?= privacybored_e(privacybored_t('label_controller_representative')) ?></label>
                                <input type="text" class="form-control" id="pb_controller_representative" name="controller_representative" maxlength="200" value="<?= privacybored_e($settings['controller_representative'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="pb_controller_website"><?= privacybored_e(privacybored_t('label_controller_website')) ?></label>
                                <input type="url" class="form-control" id="pb_controller_website" name="controller_website" maxlength="500" placeholder="https://forum.example.com" value="<?= privacybored_e($settings['controller_website'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-user-shield me-2"></i><?= privacybored_e(privacybored_t('privacy_dpo_heading')) ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="pb_dpo_name"><?= privacybored_e(privacybored_t('label_dpo_name')) ?></label>
                                <input type="text" class="form-control" id="pb_dpo_name" name="dpo_name" maxlength="200" value="<?= privacybored_e($settings['dpo_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="pb_dpo_email"><?= privacybored_e(privacybored_t('label_dpo_email')) ?></label>
                                <input type="email" class="form-control" id="pb_dpo_email" name="dpo_email" maxlength="254" value="<?= privacybored_e($settings['dpo_email'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="pb_dpo_phone"><?= privacybored_e(privacybored_t('label_dpo_phone')) ?></label>
                                <input type="text" class="form-control" id="pb_dpo_phone" name="dpo_phone" maxlength="60" value="<?= privacybored_e($settings['dpo_phone'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="pb_dpo_address"><?= privacybored_e(privacybored_t('label_dpo_address')) ?></label>
                                <textarea class="form-control" id="pb_dpo_address" name="dpo_address" rows="2" maxlength="500"><?= privacybored_e($settings['dpo_address'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="pb_hosting_name"><?= privacybored_e(privacybored_t('label_hosting_name')) ?></label>
                                <input type="text" class="form-control" id="pb_hosting_name" name="hosting_name" maxlength="200" value="<?= privacybored_e($settings['hosting_name'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="pb_hosting_address"><?= privacybored_e(privacybored_t('label_hosting_address')) ?></label>
                                <textarea class="form-control" id="pb_hosting_address" name="hosting_address" rows="2" maxlength="500"><?= privacybored_e($settings['hosting_address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-scale-balanced me-2"></i><?= privacybored_e(privacybored_t('admin_section_legal')) ?></h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="pb_last_updated"><?= privacybored_e(privacybored_t('label_last_updated')) ?></label>
                        <input type="date" class="form-control" id="pb_last_updated" name="last_updated" value="<?= privacybored_e($settings['last_updated'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="pb_consent_duration_days"><?= privacybored_e(privacybored_t('label_consent_duration')) ?></label>
                        <input type="number" class="form-control" id="pb_consent_duration_days" name="consent_duration_days" min="30" max="730" value="<?= (int)($settings['consent_duration_days'] ?? 180) ?>">
                        <div class="form-text"><?= privacybored_e(privacybored_t('hint_consent_duration')) ?></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="pb_supervisory_authority"><?= privacybored_e(privacybored_t('label_supervisory_authority')) ?></label>
                        <input type="text" class="form-control" id="pb_supervisory_authority" name="supervisory_authority" maxlength="300" value="<?= privacybored_e($settings['supervisory_authority'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="pb_retention_text"><?= privacybored_e(privacybored_t('label_retention_text')) ?></label>
                        <textarea class="form-control" id="pb_retention_text" name="retention_text" rows="4" maxlength="5000" placeholder="<?= privacybored_e(privacybored_t('placeholder_retention_text')) ?>"><?= privacybored_e($settings['retention_text'] ?? '') ?></textarea>
                        <div class="form-text"><?= privacybored_e(privacybored_t('hint_retention_text')) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-2">
                            <input type="hidden" name="enable_banner" value="0">
                            <input class="form-check-input" type="checkbox" name="enable_banner" value="1" id="pb_enable_banner" <?= !empty($settings['enable_banner']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="pb_enable_banner"><?= privacybored_e(privacybored_t('label_enable_banner')) ?></label>
                        </div>
                        <div class="form-text"><?= privacybored_e(privacybored_t('hint_enable_banner')) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-2">
                            <input type="hidden" name="show_footer_links" value="0">
                            <input class="form-check-input" type="checkbox" name="show_footer_links" value="1" id="pb_show_footer_links" <?= !empty($settings['show_footer_links']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="pb_show_footer_links"><?= privacybored_e(privacybored_t('label_show_footer_links')) ?></label>
                        </div>
                        <div class="form-text"><?= privacybored_e(privacybored_t('hint_show_footer_links')) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="pb_privacy_extra_html"><?= privacybored_e(privacybored_t('label_privacy_extra_html')) ?></label>
                        <textarea class="form-control font-monospace" id="pb_privacy_extra_html" name="privacy_extra_html" rows="4" placeholder="&lt;h2&gt;...&lt;/h2&gt;"><?= privacybored_e($settings['privacy_extra_html'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="pb_cookie_extra_html"><?= privacybored_e(privacybored_t('label_cookie_extra_html')) ?></label>
                        <textarea class="form-control font-monospace" id="pb_cookie_extra_html" name="cookie_extra_html" rows="4" placeholder="&lt;h2&gt;...&lt;/h2&gt;"><?= privacybored_e($settings['cookie_extra_html'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title mb-0"><i class="fas fa-chart-line me-2"></i><?= privacybored_e(privacybored_t('admin_section_services')) ?></h5>
                <span class="badge bg-secondary"><?= privacybored_e(privacybored_t('admin_active_services', ['n' => count($activeServices)])) ?></span>
            </div>
            <div class="card-body">
                <p class="text-muted small"><?= privacybored_e(privacybored_t('admin_services_hint')) ?></p>
                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="border rounded p-3 h-100">
                            <h6 class="fw-semibold mb-3"><i class="fas fa-chart-simple me-1"></i><?= privacybored_e(privacybored_t('category_analytics')) ?></h6>
                            <div class="mb-3">
                                <label class="form-label" for="pb_ga4_id"><?= privacybored_e(privacybored_t('label_ga4_id')) ?></label>
                                <input type="text" class="form-control" id="pb_ga4_id" name="ga4_id" maxlength="20" placeholder="G-XXXXXXXXXX" value="<?= privacybored_e($settings['ga4_id'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="pb_gtm_id"><?= privacybored_e(privacybored_t('label_gtm_id')) ?></label>
                                <input type="text" class="form-control" id="pb_gtm_id" name="gtm_id" maxlength="20" placeholder="GTM-XXXXXXX" value="<?= privacybored_e($settings['gtm_id'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="pb_clarity_id"><?= privacybored_e(privacybored_t('label_clarity_id')) ?></label>
                                <input type="text" class="form-control" id="pb_clarity_id" name="clarity_id" maxlength="40" placeholder="abcdefghij" value="<?= privacybored_e($settings['clarity_id'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="pb_hotjar_id"><?= privacybored_e(privacybored_t('label_hotjar_id')) ?></label>
                                <input type="text" class="form-control" id="pb_hotjar_id" name="hotjar_id" maxlength="12" placeholder="1234567" value="<?= privacybored_e($settings['hotjar_id'] ?? '') ?>">
                            </div>
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label class="form-label" for="pb_matomo_url"><?= privacybored_e(privacybored_t('label_matomo_url')) ?></label>
                                    <input type="url" class="form-control" id="pb_matomo_url" name="matomo_url" maxlength="500" placeholder="https://matomo.example.com" value="<?= privacybored_e($settings['matomo_url'] ?? '') ?>">
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label" for="pb_matomo_site_id"><?= privacybored_e(privacybored_t('label_matomo_site_id')) ?></label>
                                    <input type="text" class="form-control" id="pb_matomo_site_id" name="matomo_site_id" maxlength="20" placeholder="1" value="<?= privacybored_e($settings['matomo_site_id'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="form-text mt-2"><?= privacybored_e(privacybored_t('hint_matomo')) ?></div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="border rounded p-3 h-100">
                            <h6 class="fw-semibold mb-3"><i class="fas fa-bullseye me-1"></i><?= privacybored_e(privacybored_t('category_marketing')) ?></h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="pb_meta_pixel_id"><?= privacybored_e(privacybored_t('label_meta_pixel_id')) ?></label>
                                    <input type="text" class="form-control" id="pb_meta_pixel_id" name="meta_pixel_id" maxlength="25" placeholder="1234567890" value="<?= privacybored_e($settings['meta_pixel_id'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="pb_google_ads_id"><?= privacybored_e(privacybored_t('label_google_ads_id')) ?></label>
                                    <input type="text" class="form-control" id="pb_google_ads_id" name="google_ads_id" maxlength="20" placeholder="AW-123456789" value="<?= privacybored_e($settings['google_ads_id'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="pb_linkedin_partner_id"><?= privacybored_e(privacybored_t('label_linkedin_partner_id')) ?></label>
                                    <input type="text" class="form-control" id="pb_linkedin_partner_id" name="linkedin_partner_id" maxlength="20" placeholder="1234567" value="<?= privacybored_e($settings['linkedin_partner_id'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="pb_tiktok_pixel_id"><?= privacybored_e(privacybored_t('label_tiktok_pixel_id')) ?></label>
                                    <input type="text" class="form-control" id="pb_tiktok_pixel_id" name="tiktok_pixel_id" maxlength="40" placeholder="C4A..." value="<?= privacybored_e($settings['tiktok_pixel_id'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="pb_pinterest_tag_id"><?= privacybored_e(privacybored_t('label_pinterest_tag_id')) ?></label>
                                    <input type="text" class="form-control" id="pb_pinterest_tag_id" name="pinterest_tag_id" maxlength="20" placeholder="2612345678901" value="<?= privacybored_e($settings['pinterest_tag_id'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="pb_search_console_code"><?= privacybored_e(privacybored_t('label_search_console_code')) ?></label>
                                    <input type="text" class="form-control" id="pb_search_console_code" name="search_console_code" maxlength="200" placeholder="verification-token" value="<?= privacybored_e($settings['search_console_code'] ?? '') ?>">
                                    <div class="form-text"><?= privacybored_e(privacybored_t('hint_search_console')) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-code me-2"></i><?= privacybored_e(privacybored_t('admin_section_custom')) ?></h5>
            </div>
            <div class="card-body">
                <div class="alert alert-warning small mb-3">
                    <i class="fas fa-triangle-exclamation me-1"></i>
                    <?= privacybored_e(privacybored_t('admin_custom_scripts_hint')) ?>
                </div>
                <div class="row g-3">
                    <div class="col-lg-6">
                        <label class="form-label" for="pb_custom_analytics_script"><?= privacybored_e(privacybored_t('label_custom_analytics_script')) ?></label>
                        <textarea class="form-control font-monospace" id="pb_custom_analytics_script" name="custom_analytics_script" rows="5" placeholder="&lt;script src=&quot;https://...&quot;&gt;&lt;/script&gt;"><?= privacybored_e($settings['custom_analytics_script'] ?? '') ?></textarea>
                        <div class="form-text"><?= privacybored_e(privacybored_t('hint_custom_script')) ?></div>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="pb_custom_marketing_script"><?= privacybored_e(privacybored_t('label_custom_marketing_script')) ?></label>
                        <textarea class="form-control font-monospace" id="pb_custom_marketing_script" name="custom_marketing_script" rows="5" placeholder="&lt;script src=&quot;https://...&quot;&gt;&lt;/script&gt;"><?= privacybored_e($settings['custom_marketing_script'] ?? '') ?></textarea>
                        <div class="form-text"><?= privacybored_e(privacybored_t('hint_custom_script')) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="<?= privacybored_e($privacyPreviewUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="fas fa-file-shield"></i> <?= privacybored_e(privacybored_t('admin_preview_privacy')) ?>
            </a>
            <a href="<?= privacybored_e($cookiesPreviewUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="fas fa-cookie-bite"></i> <?= privacybored_e(privacybored_t('admin_preview_cookies')) ?>
            </a>
            <button type="submit" name="save_privacybored" value="1" class="btn btn-primary">
                <i class="fas fa-save"></i> <?= privacybored_e(privacybored_t('admin_save')) ?>
            </button>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../../../views/admin_footer.php'; ?>
