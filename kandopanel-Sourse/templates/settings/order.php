<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- مقدارهای فعلی (همان پیش‌فرض‌های قبلی) ----------
$delay_time_order  = (int)kando_get_option('delay-time-order', 10);
$order_style       = (int)kando_get_option('order-style', 2);
$repetition_type   = kando_get_option('repetition-type', 'link_and_quantity');
$refill_period     = (int)kando_get_option('refill-period', 30);
$checked_for_days  = (int)kando_get_option('checked-for-days', 30);

// آیتم‌هایی که کاربر می‌تواند در فرم سفارش نمایش دهد/مخفی کند
$services = array(
    array('label' => __('Min', SAMYAR_TEXT_DOMAIN), 'option_name' => 'enable-service-min'),
    array('label' => __('Max', SAMYAR_TEXT_DOMAIN), 'option_name' => 'enable-service-max'),
    array('label' => __('Quality', SAMYAR_TEXT_DOMAIN), 'option_name' => 'enable-service-quality'),
    array('label' => __('Speed', SAMYAR_TEXT_DOMAIN), 'option_name' => 'enable-service-speed'),
    array('label' => __('Refill', SAMYAR_TEXT_DOMAIN), 'option_name' => 'enable-service-refill'),
    array('label' => __('Link', SAMYAR_TEXT_DOMAIN), 'option_name' => 'enable-service-link'),
    array('label' => __('Cancel Button', SAMYAR_TEXT_DOMAIN), 'option_name' => 'enable-service-cancel-button'),
    array('label' => __('Refill Button', SAMYAR_TEXT_DOMAIN), 'option_name' => 'enable-service-refill-button'),
    array('label' => __('Search service', SAMYAR_TEXT_DOMAIN), 'option_name' => 'enable-search-service'),
);
?>
<div class="samyar-settings-area samyar-settings-order kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="settings"></span></span>
        <strong><?php _e("Order", SAMYAR_TEXT_DOMAIN); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr(__('Search in these settings...', SAMYAR_TEXT_DOMAIN)); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html(__('No setting found.', SAMYAR_TEXT_DOMAIN)); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html(__('Payment', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Order form', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Sending to provider', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Limits', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Refill & cancel', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Service info in form', SAMYAR_TEXT_DOMAIN)); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== ۱) پرداخت ===================== -->
        <li>
            <?php
            kp_card_open(__('Wallet charge', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-wallet-charge', 0,
                __('Charge wallet before submitting an order', SAMYAR_TEXT_DOMAIN),
                esc_html__("If you enable this option, users must first charge their wallet before submitting an order.", SAMYAR_TEXT_DOMAIN)
                . '<br><b>' . esc_html__("Note: This only applies to logged-in users.", SAMYAR_TEXT_DOMAIN) . '</b>');
            kp_switch('charge-before-free-order', 0,
                __('Charge before a free order', SAMYAR_TEXT_DOMAIN),
                esc_html__("In this section, you can enable that users must charge their account to a certain amount before submitting a free order.", SAMYAR_TEXT_DOMAIN));
            kp_number('charge-before-free-order-price', kando_get_option('charge-before-free-order-price', ""),
                __('Required amount', SAMYAR_TEXT_DOMAIN),
                __("Enter the amount in this section", SAMYAR_TEXT_DOMAIN),
                'charge-before-free-order-price',
                ['step' => 100],
                ['depends' => 'charge-before-free-order:1', 'unit' => kando_get_currency_base_text(false)]);
            kp_card_close();

            kp_card_open(__('Micro orders', SAMYAR_TEXT_DOMAIN));
            kp_switch('force-wallet-for-micro-orders', 0,
                __('Force wallet payment for micro orders', SAMYAR_TEXT_DOMAIN),
                esc_html__("If the order amount is less than the specified value, the user is required to register/login and can only pay for the order using their wallet balance.", SAMYAR_TEXT_DOMAIN));
            kp_number('micro-order-min-amount', kando_get_option('micro-order-min-amount', "50000"),
                __('Minimum amount for bank gateways', SAMYAR_TEXT_DOMAIN),
                __("Minimum amount to allow bank gateways", SAMYAR_TEXT_DOMAIN),
                'micro-order-min-amount',
                ['step' => 1000, 'placeholder' => '50000'],
                ['depends' => 'force-wallet-for-micro-orders:1', 'unit' => kando_get_currency_base_text(false)]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== ۲) فرم سفارش ===================== -->
        <li>
            <?php
            kp_card_open(__('Form display', SAMYAR_TEXT_DOMAIN));
            kp_select('order-style', [
                1 => __("Style 1", SAMYAR_TEXT_DOMAIN),
                2 => __("Style 2", SAMYAR_TEXT_DOMAIN),
            ], $order_style, __("Order display template", SAMYAR_TEXT_DOMAIN), '',
                ['badge' => __("New", SAMYAR_TEXT_DOMAIN)]);
            kp_switch('enable-send-order-mass', 1,
                __('Bulk order submission', SAMYAR_TEXT_DOMAIN),
                __("Enable bulk order submission", SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-note-for-admin', 1,
                __('Admin notes field', SAMYAR_TEXT_DOMAIN),
                __("Enable admin notes in order submission form", SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-show-brands', 1,
                __('Show brands', SAMYAR_TEXT_DOMAIN),
                __("Enable brand display in order submission form", SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-only-logo-brand', 0,
                __('Brand logos only', SAMYAR_TEXT_DOMAIN),
                __("Only display logos in the brand list (hide titles)", SAMYAR_TEXT_DOMAIN),
                ['depends' => 'enable-show-brands:1']);
            kp_card_close();

            kp_card_open(__('Terms confirmation', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-agree-order', 1,
                __('Order confirmation checkbox', SAMYAR_TEXT_DOMAIN),
                __("Enable order confirmation", SAMYAR_TEXT_DOMAIN));
            kp_text('samyar-agree-order-text',
                kando_get_option('samyar-agree-order-text', __("I have read and agree to the [term].", SAMYAR_TEXT_DOMAIN)),
                __('Confirmation text', SAMYAR_TEXT_DOMAIN),
                __("Order confirmation text", SAMYAR_TEXT_DOMAIN),
                'samyar-agree-order-text',
                ['rtl' => true, 'depends' => 'enable-agree-order:1']);
            kp_text('samyar-agree-order-link', kando_get_option('samyar-agree-order-link', ""),
                __('Terms page link', SAMYAR_TEXT_DOMAIN),
                __("Link to terms and conditions for order confirmation", SAMYAR_TEXT_DOMAIN),
                'samyar-agree-order-link',
                ['depends' => 'enable-agree-order:1']);
            kp_card_close();

            kp_card_open(__('Order numbering', SAMYAR_TEXT_DOMAIN),
                esc_html__("From this section, you can set the starting order ID.", SAMYAR_TEXT_DOMAIN)
                . '<br>' . esc_html__("For example, you might want your order IDs to start from 10000. You can set it here.", SAMYAR_TEXT_DOMAIN)
                . '<br>' . esc_html__("Just enter the starting number and click Apply.", SAMYAR_TEXT_DOMAIN));
            // این ورودی عمداً name ندارد؛ با کلیک روی دکمه از طریق AJAX جدا ارسال می‌شود (admin-scripts.js)
            kp_row_open(__('Starting order ID', SAMYAR_TEXT_DOMAIN), '', ['stack' => true, 'for' => 'samyar-start-order-id']);
            ?>
            <div class="kp-inline">
                <input type="text" dir="ltr" class="uk-input ltr" id="samyar-start-order-id"
                       placeholder="<?php echo esc_attr__("Enter the starting number", SAMYAR_TEXT_DOMAIN); ?>" value="">
                <button class="uk-button uk-button-default" type="button"
                        id="kando-set-start-order-id"><?php _e("Apply", SAMYAR_TEXT_DOMAIN); ?></button>
            </div>
            <?php
            kp_row_close();
            kp_card_close();
            ?>
        </li>

        <!-- ===================== ۳) ارسال به پروایدر ===================== -->
        <li>
            <?php
            kp_card_open(__('Delay before sending', SAMYAR_TEXT_DOMAIN));
            kp_switch('delay-sending-order', 0,
                __('Delay sending orders to providers', SAMYAR_TEXT_DOMAIN),
                esc_html__("If you select 10 minutes in the settings, the user will have 10 minutes to cancel their order, otherwise it will be sent to the provider.", SAMYAR_TEXT_DOMAIN));
            kp_select('delay-time-order', [
                5  => __("5 minutes", SAMYAR_TEXT_DOMAIN),
                10 => __("10 minutes", SAMYAR_TEXT_DOMAIN),
                15 => __("15 minutes", SAMYAR_TEXT_DOMAIN),
                20 => __("20 minutes", SAMYAR_TEXT_DOMAIN),
                30 => __("30 minutes", SAMYAR_TEXT_DOMAIN),
            ], $delay_time_order, __("Select delay time", SAMYAR_TEXT_DOMAIN), '',
                ['depends' => 'delay-sending-order:1']);
            kp_card_close();

            kp_card_open(__('Hold for admin review', SAMYAR_TEXT_DOMAIN),
                esc_html__("In this section, you can specify that if the quantity or amount of the order exceeds a certain value, it will not be sent to the API and will wait for your action.", SAMYAR_TEXT_DOMAIN)
                . '<br>' . esc_html__("To disable, leave it blank and save.", SAMYAR_TEXT_DOMAIN));
            kp_number('numbers-awaiting-action', kando_get_option('numbers-awaiting-action', ""),
                _x('Maximum quantity', 'settings page', SAMYAR_TEXT_DOMAIN),
                __("Maximum order quantity for sending to API (leave blank to disable)", SAMYAR_TEXT_DOMAIN),
                'numbers-awaiting-action', ['step' => 10]);
            kp_number('price-awaiting-action', kando_get_option('price-awaiting-action', ""),
                __('Maximum amount', SAMYAR_TEXT_DOMAIN),
                __("Maximum order amount for sending to API (leave blank to disable)", SAMYAR_TEXT_DOMAIN),
                'price-awaiting-action', ['step' => 100], ['unit' => kando_get_currency_base_text(false)]);
            kp_card_close();

            kp_card_open(__('Checks and error handling', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-loss-prevention-check', 0,
                __('Loss prevention check', SAMYAR_TEXT_DOMAIN),
                esc_html__("When this option is enabled, the system will check before sending an order to the provider. If the selling price is less than the provider's cost, the order will be marked as an error to prevent financial loss.", SAMYAR_TEXT_DOMAIN));
            kp_switch('enable_auto_error_to_pending', 0,
                __('Auto-retry errors (error to pending)', SAMYAR_TEXT_DOMAIN),
                esc_html__("Note that some errors require review by the administrator to be resolved and resubmitted.", SAMYAR_TEXT_DOMAIN));
            kp_select('error_unknown_outcome_policy', [
                    'hold' => __('Hold for manual review (recommended)', SAMYAR_TEXT_DOMAIN),
                    'auto' => __('Resend automatically too', SAMYAR_TEXT_DOMAIN),
            ], kando_get_option('error_unknown_outcome_policy', 'hold'),
                    __('Orders with an unknown outcome', SAMYAR_TEXT_DOMAIN),
                    esc_html__("When the provider times out or returns an invalid reply, the order may already be registered there. In hold mode these orders are excluded from automatic and bulk resend. In automatic mode they are resent too, which may create duplicate orders at the provider and cause financial loss.", SAMYAR_TEXT_DOMAIN));
            kp_card_close();
            kp_card_open(__('Order history', SAMYAR_TEXT_DOMAIN),
                    esc_html__("Error and status-change events of each order are stored so that support can see why an order got stuck. Older events are deleted automatically every day.", SAMYAR_TEXT_DOMAIN));
            kp_number('order_events_retention_days', kando_get_option('order_events_retention_days', 14),
                    __('History retention period', SAMYAR_TEXT_DOMAIN),
                    __('Number of days to keep each order\'s history (1 to 365). The default is 14 days.', SAMYAR_TEXT_DOMAIN),
                    'order_events_retention_days',
                    ['min' => 1, 'max' => 365], ['unit' => __('days', SAMYAR_TEXT_DOMAIN)]);
            kp_card_close();
            kp_card_open(__('Gift quantity', SAMYAR_TEXT_DOMAIN),
                esc_html__("In this section, you can specify a gift amount for users.", SAMYAR_TEXT_DOMAIN)
                . '<br>' . esc_html__("Example: If a user requests 1000 followers and you specify 20% here, 1200 followers will be sent to the API.", SAMYAR_TEXT_DOMAIN)
                . '<br><b>' . esc_html__("Note: This does not apply to certain service types (custom_comments, mentions_custom_list, mentions, package) because it may cause issues.", SAMYAR_TEXT_DOMAIN) . '</b>');
            kp_number('gift-percent-quantity', kando_get_option('gift-percent-quantity', ""),
                __('Gift percentage', SAMYAR_TEXT_DOMAIN),
                __("Enter the desired gift percentage (numbers only)", SAMYAR_TEXT_DOMAIN),
                'gift-percent-quantity',
                ['min' => 0, 'max' => 100], ['unit' => '%']);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== ۴) محدودیت‌ها ===================== -->
        <li>
            <?php
            kp_card_open(__('Duplicate orders', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-sending-duplicate-order', 0,
                __('Prevent duplicate orders for the same link', SAMYAR_TEXT_DOMAIN),
                esc_html__("If this option is enabled, if a user orders a service like likes for their profile link, they cannot use the same service for the same profile link again until the order is completed.", SAMYAR_TEXT_DOMAIN));
            kp_select('repetition-type', [
                'link_and_quantity' => __("Link and Quantity", SAMYAR_TEXT_DOMAIN),
                'link'              => __("Only Link", SAMYAR_TEXT_DOMAIN),
            ], $repetition_type, __("Check for duplicates based on", SAMYAR_TEXT_DOMAIN), '',
                ['depends' => 'enable-sending-duplicate-order:1']);
            kp_card_close();

            kp_card_open(__('Order frequency', SAMYAR_TEXT_DOMAIN));
            kp_number('inter-order-time-limit', kando_get_option('inter-order-time-limit', 15),
                __('Minimum gap between two orders', SAMYAR_TEXT_DOMAIN),
                esc_html__("When this option is set, the system will enforce a delay between consecutive orders to prevent rapid successive submissions. The default delay is 15 seconds.", SAMYAR_TEXT_DOMAIN)
                . '<br>' . esc_html__("Minimum delay is 3 seconds.", SAMYAR_TEXT_DOMAIN),
                '', ['min' => 3, 'step' => 1, 'placeholder' => '15'],
                ['unit' => __("seconds", SAMYAR_TEXT_DOMAIN)]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== ۵) ریفیل و لغو ===================== -->
        <li>
            <?php
            kp_card_open(_x('Refill', 'settings page', SAMYAR_TEXT_DOMAIN));
            kp_select('refill-period', [
                30  => __("1 month", SAMYAR_TEXT_DOMAIN),
                60  => __("2 months", SAMYAR_TEXT_DOMAIN),
                90  => __("3 months", SAMYAR_TEXT_DOMAIN),
                180 => __("6 months", SAMYAR_TEXT_DOMAIN),
                360 => __("12 months", SAMYAR_TEXT_DOMAIN),
            ], $refill_period, __("Refill time limit", SAMYAR_TEXT_DOMAIN),
                esc_html__("This time is for limiting refill submissions.", SAMYAR_TEXT_DOMAIN)
                . '<br>' . esc_html__("If you set it to 1 month, the user will be able to refill within 30 days after submitting the order.", SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-auto-send-refill', 0,
                __('Auto-send refill', SAMYAR_TEXT_DOMAIN),
                esc_html__("In this section, you can activate the automatic resend order refill.If enabled, based on the number of days you select below, the system will check the orders and automatically resend any order that is eligible for a refill.", SAMYAR_TEXT_DOMAIN));
            kp_select('checked-for-days', [
                30 => __("30 days", SAMYAR_TEXT_DOMAIN),
                60 => __("60 days", SAMYAR_TEXT_DOMAIN),
                90 => __("90 days", SAMYAR_TEXT_DOMAIN),
            ], $checked_for_days, __("How many days back should the orders be checked?", SAMYAR_TEXT_DOMAIN), '',
                ['depends' => 'enable-auto-send-refill:1']);
            kp_card_close();

            kp_card_open(_x('Cancellation', 'settings page', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-cancel-order', 1,
                __('Allow users to cancel orders', SAMYAR_TEXT_DOMAIN),
                __('Enabling order cancellation for the user', SAMYAR_TEXT_DOMAIN));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== ۶) اطلاعات خدمت در فرم ===================== -->
        <li>
            <?php
            kp_card_open(__('Service ID badge', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-id-name-order', 0,
                __('Show service ID next to the name', SAMYAR_TEXT_DOMAIN),
                __('Show service name by id', SAMYAR_TEXT_DOMAIN));
            kp_row_open(__('Badge background color', SAMYAR_TEXT_DOMAIN), '', ['for' => 'kando-service-id-color', 'depends' => 'enable-id-name-order:1']);
            ?>
            <input type="text" class="uk-input kando-color-picker" id="kando-service-id-color"
                   name="kando-service-id-color"
                   value="<?php echo esc_attr(kando_get_option('kando-service-id-color', '#aa56ff')); ?>"
                   data-default-color="#aa56ff">
            <?php
            kp_row_close();
            kp_card_close();

            kp_card_open(__('Fields shown under the service', SAMYAR_TEXT_DOMAIN));
            foreach ($services as $service) {
                kp_switch($service['option_name'], 1, sprintf(__('Show %s', SAMYAR_TEXT_DOMAIN), $service['label']));
            }
            kp_card_close();
            ?>
            <script>
                jQuery(document).ready(function ($) {
                    // فعال‌سازی Color Picker
                    $('.kando-color-picker').wpColorPicker();
                });
            </script>
        </li>

    </ul>
</div>
