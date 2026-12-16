<?php
/*
Template Name: page Login
*/
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

if (is_user_logged_in()) {
    wp_redirect(home_url('/dashboard'));
    exit;
}

// =========================================================================
// 1. Static Initialization & Security Layer
// =========================================================================
$home_url   = esc_url(home_url());
$blog_name  = esc_attr(get_bloginfo('name'));
$blog_desc  = esc_html(get_bloginfo('description'));

$settings_ctrl = settingsController::getInstance();

// کش کردن تنظیمات عمومی (بدون Double Query)
$site_logo_id = $settings_ctrl->get_option('site-logo', SAMYAR_DIR_IMG . '/logo128.png');
$site_logo    = is_numeric($site_logo_id) ? wp_get_attachment_url($site_logo_id) : $site_logo_id;

$google_captcha_enable = esc_attr(kando_get_option('google-captcha-enable', 0));
$siteKey               = esc_attr(kando_get_option('google-captcha-key', ""));
$secretKey             = esc_attr(kando_get_option('google-captcha-secret-key', ""));

$login_bg_id = kando_get_option('login-background', SAMYAR_DIR_IMG . '/auth/auth-bg.webp');
$login_bg    = is_numeric($login_bg_id) ? wp_get_attachment_url($login_bg_id) : kando_fix_theme_image($login_bg_id, SAMYAR_DIR_IMG . '/auth/auth-bg.webp');

$login_pic_id = kando_get_option('login-item-pic', SAMYAR_DIR_IMG . '/auth/auth-screens.webp');
$login_pic    = is_numeric($login_pic_id) ? wp_get_attachment_url($login_pic_id) : kando_fix_theme_image($login_pic_id, SAMYAR_DIR_IMG . '/auth/auth-screens.webp');

$enable_switch_language = (bool) kando_get_option('enable-switch-language', 0);

// XSS Protection & Routing Validation
$redirect = isset($_GET['redirect']) ? wp_validate_redirect(esc_url_raw(wp_unslash($_GET['redirect'])), '') : '';
$action   = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'login';
$step     = isset($_GET['step']) ? sanitize_text_field($_GET['step']) : '';
$is_sms_enabled = ($settings_ctrl->get_option('enable-sms', 0) == 1);
$unified_auth   = ((int) kando_get_option('unified-auth-enable', 0) === 1) && ((int) kando_get_option('enable-custom-username', 0) !== 1);
// =========================================================================
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> style="direction: <?php echo is_rtl() ? 'rtl' : 'ltr'; ?>" data-theme="dark">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body id="kt_body" <?php body_class(''); ?>>
<script>
    var defaultThemeMode = "light";
    var themeMode;
    if (document.documentElement) {
        if (document.documentElement.hasAttribute("data-theme-mode")) {
            themeMode = document.documentElement.getAttribute("data-theme-mode");
        } else {
            if (localStorage.getItem("data-theme") !== null) {
                themeMode = localStorage.getItem("data-theme");
            } else {
                themeMode = defaultThemeMode;
            }
        }
        if (themeMode === "system") {
            themeMode = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
        }
        document.documentElement.setAttribute("data-theme", themeMode);
    }
</script>

<div class="d-flex flex-column flex-root">
    <div class="d-flex flex-column flex-lg-row flex-column-fluid">
        <div class="d-flex flex-column flex-center flex-lg-row-fluid w-lg-50 order-2 order-lg-1">
            <div class="d-flex flex-column flex-lg-row-fluid">
                <div class="w-lg-500px w-xs-300px p-10">
                    <div class="back-btn">
                        <a href="<?= $home_url ?>" class="button gray ripple-effect"><?php _e('Return to home', SAMYAR_TEXT_DOMAIN)?> <i class="fa fas fa-chevron-left"></i></a>
                    </div>
                    <?php
                    if ($enable_switch_language) {
                        $current_language = kando_get_user_language() ?: 'fa_IR';
                        [$current_lang_code, $current_country] = explode('_', $current_language);
                        $languages = kando_get_available_languages();
                        ?>
                        <div class="up_top_setting navbar ms-auto">
                            <div class="nav-item currencyItem toggle-item">
                                <a href="#" class=" toggle-head nav-link" title="<?php esc_attr_e("Language", SAMYAR_TEXT_DOMAIN); ?>">
                                    <i class="fi flag-icon-squared fi-<?php echo esc_attr(strtolower($current_country)); ?> fis"></i>
                                </a>
                                <div class="toggle-body">
                                    <div class="top d-flex align-items-center justify-content-between mb-3">
                                        <div class="toggle-title ms-3"><?php _e("Language", SAMYAR_TEXT_DOMAIN); ?></div>
                                    </div>
                                    <div class="currencyList" id="currencies-list">
                                        <?php foreach ($languages as $lang_code => $lang_name) {
                                            [$language, $country] = explode('_', $lang_code);
                                            $country_lowercase = strtolower($country);
                                            ?>
                                            <a class="item d-flex align-items-center justify-content-start p-2 position-relative" data-language-code="<?php echo esc_attr($lang_code); ?>" href="#">
                                                <div class="content">
                                                    <div class="item-title mb-1 d-flex align-items-center justify-content-between">
                                                        <div class="name">
                                                            <i class="fi flag-icon-squared fi-<?php echo esc_attr($country_lowercase); ?> fis"></i>
                                                            <span class="cText"><?php echo esc_html($lang_name); ?></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </a>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php } ?>

                    <div class="d-flex flex-column flex-center py-7 py-lg-15 px-5 w-100">
                        <a href="<?= $home_url ?>" class="mb-0 mb-lg-12">
                            <?php if (!empty($site_logo)): ?>
                                <img class="h-60px h-lg-75px" src="<?= esc_url($site_logo) ?>" alt="<?= $blog_name ?>"/>
                            <?php endif; ?>
                        </a>

                        <?php
                        switch ($action) {
                            case 'login':
                                require_once get_parent_theme_file_path($unified_auth ? 'templates/auth/unified-form.php' : 'templates/auth/login-form.php');
                                break;
                            case 'register':
                                require_once get_parent_theme_file_path($unified_auth ? 'templates/auth/unified-form.php' : 'templates/auth/register-form.php');
                                break;
                            case 'forget-password-mobile':
                                if ($is_sms_enabled) {
                                    if (!$step) {
                                        require_once get_parent_theme_file_path('templates/auth/forget-mobile/forget-password-mobile-form-step1.php');
                                    } else {
                                        require_once get_parent_theme_file_path('templates/auth/forget-mobile/forget-password-mobile-form-step2.php');
                                    }
                                }
                                break;
                            case 'forget-password-email':
                                if (!$step) {
                                    require_once get_parent_theme_file_path('templates/auth/forget-email/forget-password-email-form-step1.php');
                                } else {
                                    require_once get_parent_theme_file_path('templates/auth/forget-email/forget-password-email-form-step2.php');
                                }
                                break;
                            case 'login-by-otp':
                                if ($is_sms_enabled) {
                                    require_once get_parent_theme_file_path('templates/auth/login-by-otp.php');
                                }
                                break;
                        }
                        ?>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-center flex-wrap px-5">
                <div class="d-flex fw-semibold text-primary fs-base"></div>
            </div>
        </div>

        <div class="d-flex flex-lg-row-fluid w-lg-50 bgi-size-cover bgi-position-center order-1 order-lg-2"
             style="background-image: url(<?= esc_url($login_bg) ?>)">
            <div class="d-flex flex-column flex-center py-7 py-lg-15 px-5 px-md-15 w-100">
                <?php if (!empty($login_pic)): ?>
                    <img class="d-none d-lg-block mx-auto w-275px w-md-50 w-xl-500px mb-10 mb-lg-20" src="<?= esc_url($login_pic) ?>" alt=""/>
                <?php endif; ?>
                <h1 class="d-none d-lg-block text-white fs-2qx fw-bolder text-center mb-7">
                    <?= $blog_name ?>
                </h1>
                <div class="d-none d-lg-block text-white fs-base text-center">
                    <?= $blog_desc ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php wp_footer(); ?>
</body>
</html>