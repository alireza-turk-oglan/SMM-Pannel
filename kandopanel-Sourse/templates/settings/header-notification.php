<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- current values (same defaults as before) ----------
$site_header_notification_bg = kando_get_option('site-header-notification-bg', SAMYAR_DIR_IMG . '/social_media_banner.png');
if (isset($site_header_notification_bg) && !empty($site_header_notification_bg) && is_numeric($site_header_notification_bg)) {
    $site_header_notification_bg = kando_get_option('site-header-notification-bg');
    $site_header_notification_bg = wp_get_attachment_url($site_header_notification_bg);
}

$dep = ['depends' => 'header-notification-active:1'];
?>
<div class="samyar-settings-area samyar-settings-header-notification kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="bell"></span></span>
        <strong><?php echo esc_html__('Header Notification', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('Content', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Button & background', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Content ===================== -->
        <li>
            <?php
            kp_card_open(__('Status', 'samyar'));
            kp_switch('header-notification-active', null, __('Active', 'samyar'), '');
            kp_card_close();

            kp_card_open(__('Message', 'samyar'));
            kp_text('header-notification-id', kando_get_option('header-notification-id', ''),
                __('Notification ID', 'samyar'), '', 'samyar-header-notification-id', $dep + ['rtl' => true]);
            kp_text('header-notification-title', kando_get_option('header-notification-title', ''),
                __('Notification Title', 'samyar'), '', 'samyar-header-notification-title', $dep + ['rtl' => true]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) Button & background ===================== -->
        <li>
            <?php
            kp_card_open(__('Button', 'samyar'));
            kp_text('notification-btn-title', kando_get_option('notification-btn-title', ''),
                __('Notification Button Text', 'samyar'), '', 'samyar-notification-btn-title', $dep + ['rtl' => true]);
            kp_text('notification-btn-url', kando_get_option('notification-btn-url', ''),
                __('Notification Button URL', 'samyar'), '', 'samyar-notification-btn-url', $dep);
            kp_card_close();

            kp_card_open(__('Background', 'samyar'));
            kp_upload('site-header-notification-bg', $site_header_notification_bg,
                __('Notification Background', 'samyar'), 'samyar-site-header-notification-bg', '', $dep);
            kp_card_close();
            ?>
        </li>

    </ul>
</div>
