<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- مقدارهای فعلی (همان پیش‌فرض‌های قبلی) ----------
$select_service_order = kando_get_option('select_service_order', 'price');
$service_style        = (int)kando_get_option('service-style', 1);
$service_load_mode    = kando_get_option('service-load-mode', 'ajax');
$service_default_image_raw = (string)kando_get_option('service-default-image', '');
$service_default_image_url = ctype_digit($service_default_image_raw) ? (string)wp_get_attachment_url((int)$service_default_image_raw) : $service_default_image_raw;
?>
<div class="samyar-settings-area samyar-settings-services kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="settings"></span></span>
        <strong><?php _e('Services', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('Display', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Loading', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Service pages', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Display ===================== -->
        <li>
            <?php
            kp_card_open(__('Sorting', 'samyar'));
            kp_select('select_service_order', [
                'price' => __('Price (Low to High)', 'samyar'),
                'order' => __('Manual Sorting (Available in Add/Edit each service)', 'samyar'),
            ], $select_service_order, __('Select service sorting method', 'samyar'));
            kp_card_close();

            kp_card_open(__('Display', 'samyar'));
            kp_select('service-style', [
                '1' => __('Style 1', 'samyar'),
                '2' => __('Style 2', 'samyar'),
            ], (string)$service_style, __('Service display template', 'samyar'), '', ['badge' => __('New', 'samyar')]);
            kp_switch('enable-average-time', 1, __('Enable display of estimated order completion time', 'samyar'));
            kp_switch('enable-new-tag-service', 1, __('Enable the new tag for new services (for 7 days)', 'samyar'));
            kp_switch('enable-order-btn-notloginuser', 1, __('Show order button for non-logged-in users', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) Loading ===================== -->
        <li>
            <?php
            kp_card_open(__('Loading', 'samyar'));
            kp_select('service-load-mode', [
                'ajax'   => __('Load gradually (AJAX)', 'samyar'),
                'single' => __('Load all at once', 'samyar'),
                'auto'   => __('Automatic (based on number of services)', 'samyar'),
            ], $service_load_mode, __('Services loading method', 'samyar'));
            kp_text('service-load-cat-number', kando_get_option('service-load-cat-number', 20),
                __('How many categories to load per request when loading services', 'samyar'), '', 'samyar-service-load-cat-number');
            kp_number('service-auto-threshold', kando_get_option('service-auto-threshold', 150),
                __('In automatic mode, load all at once if the number of services is not more than', 'samyar'), '',
                'samyar-service-auto-threshold', ['min' => 1], ['depends' => 'service-load-mode:auto', 'unit' => __('services', 'samyar')]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Service pages ===================== -->
        <li>
            <?php
            kp_card_open(__('Service pages', 'samyar'));
            kp_switch('enable-single-service-page', 1, __('Enable Single Service Landing Pages (SEO Friendly)', 'samyar'));
            kp_switch('show-single-service-btn', 1, __('Show "View" button in services list', 'samyar'), '',
                ['depends' => 'enable-single-service-page:1']);
            kp_text('service-page-slug', kando_get_option('service-page-slug', 'service'),
                __('Service Page Slug (e.g. service, product)', 'samyar'),
                esc_html__('After changing this, go to Settings -> Permalinks and save changes to apply.', 'samyar'),
                'samyar-service-page-slug', ['depends' => 'enable-single-service-page:1', 'prefix' => preg_replace('#^https?://#', '', home_url('/')), 'group_ltr' => true]);
            kp_upload('service-default-image', $service_default_image_url, __('Default service image', 'samyar'), 'samyar-service-default-image',
                    __('Used on service pages and sent to Torob for services that have no image of their own.', 'samyar'),
                    ['hidden_value' => $service_default_image_raw]);
            kp_card_close();

            // هوک برای تزریق تنظیمات اختصاصی افزونه‌های مرتبط با سرویس‌ها
            do_action('samyar_after_services_settings');
            ?>
        </li>

    </ul>
</div>
