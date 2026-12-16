<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// =========================================================================
// 1. RAM Caching & Pre-fetching Layer
// =========================================================================
// کش کردن تنظیمات عمومی (با جلوگیری از دابل کوئریِ get_option)
$site_favicon_id = kando_get_option('site-favicon', SAMYAR_DIR_IMG . '/logo128.png');
$site_favicon    = is_numeric($site_favicon_id) ? wp_get_attachment_url($site_favicon_id) : $site_favicon_id;

$site_logo_id    = kando_get_option('site-logo', SAMYAR_DIR_IMG . '/logo128.png');
$site_logo       = is_numeric($site_logo_id) ? wp_get_attachment_url($site_logo_id) : $site_logo_id;

$site_mobile_logo_id = kando_get_option('site-mobile-logo', SAMYAR_DIR_IMG . '/logo128.png');
$site_mobile_logo    = is_numeric($site_mobile_logo_id) ? wp_get_attachment_url($site_mobile_logo_id) : $site_mobile_logo_id;

$header_notification_active    = kando_get_option('header-notification-active', 0);
$header_notification_id        = kando_get_option('header-notification-id', "");
$header_notification_title     = kando_get_option('header-notification-title', "");
$header_notification_btn_title = kando_get_option('notification-btn-title', "");
$header_notification_btn_url   = kando_get_option('notification-btn-url', "");

$site_header_notification_bg_id = kando_get_option('site-header-notification-bg', SAMYAR_DIR_IMG . '/social_media_banner.png');
$site_header_notification_bg    = is_numeric($site_header_notification_bg_id) ? wp_get_attachment_url($site_header_notification_bg_id) : $site_header_notification_bg_id;

$samyar_header     = kando_get_option('samyar-header', 0);
$enable_site_title = kando_get_option('enable-site-title', 1);

$home_url   = esc_url(home_url());
$blog_title = esc_attr(get_bloginfo('name'));
$is_logged  = is_user_logged_in();
// =========================================================================
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?= esc_url($site_favicon) ?>" sizes="32x32"/>
    <?php wp_head(); ?>

    <script type="text/javascript">
        Date.prototype.getUTCLocalDate = function () {
            var target = new Date(this.valueOf());
            var offset = target.getTimezoneOffset();
            var Y = target.getUTCFullYear();
            var M = target.getUTCMonth();
            var D = target.getUTCDate();
            var h = target.getUTCHours();
            var m = target.getUTCMinutes();
            var s = target.getUTCSeconds();
            return new Date(Date.UTC(Y, M, D, h, offset+m, s));
        };

        function kando_count_time($date,$id, $for) {
            var countDownDate = new Date($date).getTime();
            var x = setInterval(function () {
                let now = new Date();
                var distance = countDownDate - now;

                var days = Math.floor(distance / (1000 * 60 * 60 * 24));
                var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                if (days === 0 && hours === 0) {
                    document.getElementById($id).innerHTML = minutes + " <?php _e("minutes", SAMYAR_TEXT_DOMAIN); ?> " + seconds + " <?php _e("seconds", SAMYAR_TEXT_DOMAIN); ?> <br> " + $for + " ";
                } else if (days === 0) {
                    document.getElementById($id).innerHTML = hours + " <?php _e("hours", SAMYAR_TEXT_DOMAIN); ?> "
                        + minutes + " <?php _e("minutes", SAMYAR_TEXT_DOMAIN); ?> " + seconds + " <?php _e("seconds", SAMYAR_TEXT_DOMAIN); ?> <br> " + $for + " ";
                } else {
                    document.getElementById($id).innerHTML = days + " <?php _e("days", SAMYAR_TEXT_DOMAIN); ?> " + hours + " <?php _e("hours", SAMYAR_TEXT_DOMAIN); ?> "
                        + minutes + " <?php _e("minutes", SAMYAR_TEXT_DOMAIN); ?> " + seconds + " <?php _e("seconds", SAMYAR_TEXT_DOMAIN); ?> <br> " + $for + " ";
                }

                if (distance < 0) {
                    clearInterval(x);
                    document.getElementById($id).innerHTML = "";
                }
            }, 1000);
        }
    </script>
</head>

<body <?php body_class('perfect-body'); ?>>

<?php if ($header_notification_active): ?>
    <div class="kt-notice-outer" data-id="<?= esc_attr($header_notification_id) ?>">
        <div class="kt-notice-holder" style="background-image:url(<?= esc_url($site_header_notification_bg) ?>);background-position:center center;background-repeat:repeat">
            <div class="wrapper">
                <div class="kt-notice-inner clearfix">
                    <i class="kt-notice-close elegant-icon icon_close"></i>
                    <div class="kt-notice-text"><?= esc_html($header_notification_title) ?></div>
                    <?php if(!empty($header_notification_btn_title)): ?>
                    <a href="<?= esc_url($header_notification_btn_url) ?>" class="button button-violet" data-wpel-link="internal"><?= esc_html($header_notification_btn_title) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="page-holder">
    <?php if ($samyar_header !== "disable"): ?>
        <?php if (empty($samyar_header) || $samyar_header === "0"): ?>
            <header class="menu-holder">
                <div class="wrapper">
                    <div class="menu-inner">
                        <a class="logo-holder" href="<?= $home_url ?>" title="<?= $blog_title ?>" data-wpel-link="internal">
                            <?php if (!empty($site_logo)): ?>
                                <img class="logo" src="<?= esc_url($site_logo) ?>" alt="<?= $blog_title ?>"/>
                            <?php endif; ?>
                            <?php if ($enable_site_title == 1): ?>
                                <span class="title"><?= $blog_title ?></span>
                            <?php endif; ?>
                        </a>
                        <nav class="main-menu">
                            <?php wp_nav_menu(array(
                                'theme_location' => 'header-menu',
                                'container' => 'ul',
                                'container_id' => 'menu-main-menu',
                                'menu_class' => 'menu',
                                'before' => '<div class="menu-item-inner">',
                                'after' => '</div>',
                            )); ?>
                        </nav>

                        <?php
                        if ($is_logged):
                            include_once(SAMYAR_PATH . '/templates/header/loged-in.php');
                        else:
                            include_once(SAMYAR_PATH . '/templates/header/not-loged-in.php');
                        endif;
                        ?>

                        <div class="responsive-menu-button">
                            <i class="responsive-menu-button-inner"></i>
                        </div>
                    </div>
                </div>
            </header>

            <div class="responsive-menu-overlay"></div>
            <div class="responsive-menu-outer-holder">
                <a class="responsive-logo" href="<?= $home_url ?>" title="<?= $blog_title ?>" data-wpel-link="internal">
                    <?php if (!empty($site_mobile_logo)): ?>
                        <img src="<?= esc_url($site_mobile_logo) ?>" alt="<?= $blog_title ?>"/>
                    <?php endif; ?>
                </a>
                <div class="responsive-menu-outer">
                    <div class="responsive-menu-holder">
                        <nav class="responsive-menu clearfix">
                            <?php wp_nav_menu(array(
                                'theme_location' => 'header-menu',
                                'container' => 'ul',
                                'container_id' => 'menu-main-menu',
                                'menu_class' => 'responsive-menu-inner',
                                'before' => '<div class="menu-item-inner">',
                                'after' => '</div>',
                                'link_before' => '<span>',
                                'link_after' => '</span><i class="menu-item-toggle-icon"></i>',
                            )); ?>
                        </nav>
                    </div>
                </div>
            </div>
            <div class="menu-empty-space"></div>
        <?php else:
            if (class_exists('\Elementor\Plugin')) {
                echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($samyar_header);
            }
        endif; ?>
    <?php endif; ?>