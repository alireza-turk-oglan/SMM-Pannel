<tr id="order-<?php use kandopanel\packageController;

echo esc_attr($package->id) ?>">

    <td data-title="<?php _e('ID', SAMYAR_TEXT_DOMAIN) ?>">
        <?php echo esc_attr($package->id) ?>
    </td>
    <td data-title="<?php _e('Package', SAMYAR_TEXT_DOMAIN) ?>">
        <?php
        $title = __('Unknown', SAMYAR_TEXT_DOMAIN);
        switch ($package->package_id) {
            case 1:
                $title = __("Golden Representative", SAMYAR_TEXT_DOMAIN);
                break;
            case 2:
                $title = __("Silver Representative", SAMYAR_TEXT_DOMAIN);
                break;
            case 3:
                $title = __("Bronze Representative", SAMYAR_TEXT_DOMAIN);
                break;
        }
        ?>

        <?php echo $title; ?>
    </td>
    <td data-title="<?php _e('Amount', SAMYAR_TEXT_DOMAIN) ?>">
        <?php
        $formatted_price_data = \samyar\priceController::kandoFormatPrice((float)$package->amount, false); // رند کردن غیرفعال است تا مبلغ دقیق نمایش داده شود
        echo $formatted_price_data['price_formatted'];
        ?>
    </td>
    <td data-title="<?php _e('User Information', SAMYAR_TEXT_DOMAIN) ?>">
        <?php
        $user = get_user_by('id', $package->uid);
        if ($user) {
            echo $user->display_name;
            echo "<br>";
            echo get_user_meta($user->ID, 'mobile', true);
        } else {
            echo '—';
        }
        ?>
    </td>
    <td data-title="<?php _e('Start Date', SAMYAR_TEXT_DOMAIN) ?>">
        <?php
        $date_format = get_option('date_format');
        $time_format = get_option('time_format');

        if (!is_null($package->start_date) && !empty(trim($package->start_date))) {
            echo date_i18n($date_format . ' ' . $time_format, strtotime($package->start_date));
        } else {
            // مقدار پیشفرض یا پیام مناسب در صورت نبود تاریخ
            echo esc_html__('Start date not specified.', SAMYAR_TEXT_DOMAIN);
        }
        ?>
    </td>
    <td data-title="<?php _e('End Date', SAMYAR_TEXT_DOMAIN) ?>">
        <?php

        if (!is_null($package->end_date) && !empty(trim($package->end_date))) {
            echo date_i18n($date_format . ' ' . $time_format, strtotime($package->end_date));
        } else {
            // مقدار پیشفرض یا پیام مناسب در صورت نبود تاریخ
            echo esc_html__('End date not specified.', SAMYAR_TEXT_DOMAIN);
        }
        ?>

    </td>

    <td data-title="<?php _e('Status', SAMYAR_TEXT_DOMAIN) ?>">
	    <?php echo packageController::getInstance()->kando_get_package_display_status($package); ?>

    </td>
    <td data-title="<?php _e('Actions', SAMYAR_TEXT_DOMAIN) ?>">
        <span class="button button-red btn-small kt-modal-button kando-show-info" data-modal="info" data-order="<?php echo esc_attr($package->id) ?>" data-type="package_payments"
              data-tooltip="<?php _e('Transaction History', SAMYAR_TEXT_DOMAIN) ?>"><i class="fal fa-envelope-open-dollar"></i></span>
    </td>
</tr>