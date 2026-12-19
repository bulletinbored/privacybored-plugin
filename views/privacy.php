<?php
require_once __DIR__ . '/../../../views/header.php';
render_header(privacybored_t('privacy_policy'));
?>
<div class="privacybored-page-wrap">
    <?= privacybored_render_privacy_content($settings) ?>
</div>
<?php render_footer(); ?>
