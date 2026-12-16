<?php
defined('ABSPATH') || exit('No Access!');

// UI جدید تنظیمات (کارت‌ها، جستجو، نوار ذخیره)
wp_enqueue_script('kp-settings-ui', SAMYAR_DIR_JS . '/kp-settings-ui.js', ['jquery', 'samyar-admin-scripts-js'], SAMYAR_THEME_VER, true);
wp_localize_script('kp-settings-ui', 'kpSettingsUi', [
    'dirty' => __('You have unsaved changes', 'samyar'),
    'saved' => __('Saved', 'samyar'),
    'noResult' => __('No setting found.', 'samyar'),
    'saveError' => __('An error occurred while updating settings', 'samyar'),
]);
?>
<link rel="stylesheet" id="kp-settings-ui-css" href="<?php echo esc_url(SAMYAR_DIR_CSS . '/kp-settings-ui.css?ver=' . SAMYAR_THEME_VER); ?>">
<style id="kp-settings-vazir-font">
    @font-face {
        font-family: "KpVazir";
        font-style: normal;
        font-weight: 100 900;
        font-display: swap;
        src: url("<?php echo esc_url(SAMYAR_DIR_FONT . '/vazir/Vazir-Variable.woff2'); ?>") format("woff2"),
        url("<?php echo esc_url(SAMYAR_DIR_FONT . '/vazir/Vazir.woff2'); ?>") format("woff2"),
        url("<?php echo esc_url(SAMYAR_DIR_FONT . '/vazir/Vazir.woff'); ?>") format("woff");
    }
    .samyar-settings,
    .samyar-settings input,
    .samyar-settings select,
    .samyar-settings textarea,
    .samyar-settings button,
    .samyar-settings .button,
    .samyar-settings .uk-input,
    .samyar-settings .uk-select,
    .samyar-settings .uk-textarea,
    .samyar-settings .uk-button {
        font-family: "KpVazir", Tahoma, sans-serif !important;
    }
    .rtl .samyar-settings h1,
    .rtl .samyar-settings h2,
    .rtl .samyar-settings h3,
    .rtl .samyar-settings h4,
    .rtl .samyar-settings h5,
    .rtl .samyar-settings h6,
    .samyar-settings h1,
    .samyar-settings h2,
    .samyar-settings h3,
    .samyar-settings h4,
    .samyar-settings h5,
    .samyar-settings h6 {
        font-family: "KpVazir", Tahoma, sans-serif !important;
        font-weight: 600 !important;
    }
</style>
<div class="samyar-settings wrap">
    <div class="uk-margin">
        <div class="uk-alert-danger" uk-alert>
            <p style="margin-top: 0">
            <p class="samyar-menu-item"><b><?php _e("Note:", SAMYAR_TEXT_DOMAIN); ?></b> <?php _e("Please review the", SAMYAR_TEXT_DOMAIN); ?> <a data-toggle="help" href="<?= admin_url('admin.php?page=samyar-settings#help') ?>"><?php _e("Help Section", SAMYAR_TEXT_DOMAIN); ?></a> <?php _e("and check the FAQs before applying any settings.", SAMYAR_TEXT_DOMAIN); ?></p>
        </div>
    </div>
    <div class="uk-grid-match" uk-grid>
        <div class="samyar-side-menu uk-width-1-4@m">
            <div class="uk-card uk-card-default uk-card-body">
                <?php include( SAMYAR_DIR_TEMPLATE . '/settings/side-menu.php' ); ?>
            </div>
        </div>
        <div class="samyar-settings-content uk-width-3-4@m">
            <div class="uk-card uk-card-default uk-card-body">
                <form id="samyar-settings-form">
                    <?php
                    $options      = settingsController::getInstance();
                    include( SAMYAR_DIR_TEMPLATE . '/settings/general.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/auth.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/dashboard.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/services.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/order.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/header-notification.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/gateways.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/sms.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/email.php' );
                    //					include( SAMYAR_DIR_TEMPLATE . '/settings/styles.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/currency.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/packages.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/smartpanel-sync.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/sync.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/cron.php' );
//                    include( SAMYAR_DIR_TEMPLATE . '/settings/remove.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/remove-minor.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/info.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/help.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/backup.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/ticket.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/api.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/float-buttons.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/language.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/blog.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/footer.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/not-found.php' );
                    include( SAMYAR_DIR_TEMPLATE . '/settings/user.php' );
                    do_action('kando_add_settings_content') ?>

                    <div class="kp-savebar">
                        <span class="kp-savebar-status" data-kp-status></span>
                        <button type="submit" class="samyar-save uk-button uk-button-primary">
                            <?php _e('Save Changes', SAMYAR_TEXT_DOMAIN); ?>
                            <img class="loader" src="<?php echo SAMYAR_DIR_IMG; ?>/oval.svg" width="26" height="26" alt="loader">
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>