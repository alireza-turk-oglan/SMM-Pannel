<?php

use kandopanel\currencyController;

defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- current values (same defaults as before) ----------
$base_rate        = kando_get_option('base_rate', 'IRT');
$currency_decimal = kando_get_option('currency_decimal', 2); // kept for the disabled currency_decimal field (see note at the end of this file)

$currencies   = currencyController::getInstance()->get_all_currencies();
$base_choices = ['' => __('Please select item.', 'samyar')];
foreach ($currencies as $currency_code => $currency_info) {
    $base_choices[$currency_code] = $currency_code . ' (' . (isset($currency_info['symbol']) ? $currency_info['symbol'] : '') . ')';
}

// Last update time
$never       = __('Never', 'samyar');
$last_update = get_option('last_usd_update_time', $never);
if ($last_update !== $never) {
    $last_update = date_i18n('Y-m-d H:i:s', strtotime($last_update));
}

// Last synced rate
$irt_info  = currencyController::getInstance()->getCurrencyByCode('IRT');
$last_rate = get_option('last_synced_usd_rate_irt', __('N/A', 'samyar'));
if (is_array($irt_info) && isset($irt_info['value_currency']) && is_numeric($irt_info['value_currency'])) {
    $last_rate = number_format((float)$irt_info['value_currency'], 0) . ' ' . __('Toman', 'samyar');
}

// Texts and nonce for the "Update Now" button (script below)
wp_localize_script('kp-settings-ui', 'kpCurrencyUi', [
    'nonce'         => wp_create_nonce('kando_usd_update_nonce'),
    'toman'         => __('Toman', 'samyar'),
    'updating'      => __('Updating...', 'samyar'),
    'unknown_error' => __('An unknown error occurred.', 'samyar'),
]);
?>
<div class="samyar-settings-area samyar-settings-currency kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="credit-card"></span></span>
        <strong><?php echo esc_html__('Currency', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('Base currency', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('USD rate', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Base currency ===================== -->
        <li>
            <?php
            kp_card_open(__('Base currency', 'samyar'));
            kp_select('base_rate', $base_choices, $base_rate, __('Please select Base Rate currency.', 'samyar'));
            kp_row_open(
                __('Enter the USD rate in Tomans here (numbers only) (Hint: 1 USD equals how many Tomans?)', 'samyar'),
                '',
                ['class' => 'irt-rate']
            );
            echo '<a class="uk-button uk-button-default" target="_blank" rel="noopener" href="' . esc_url(admin_url('admin.php?page=kandopanel-price-convertor')) . '">'
                . esc_html__('Click to change the USD rate', 'samyar') . '</a>';
            kp_row_close();
            kp_card_close();

            kp_card_open(__('Currency switching', 'samyar'));
            kp_switch(
                'enable-switch-currency',
                0,
                __('Enable currency switching by users (if enabled, users can change the rate and view service prices in their desired currency)', 'samyar')
            );
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) USD rate ===================== -->
        <li>
            <?php
            kp_card_open(__('Automatic update', 'samyar'));
            kp_switch('enable-update-from-nobitex', 1, __('Enable automatic dollar update from the Nobitex website', 'samyar'));
            kp_card_close();

            kp_card_open(__('Manual update', 'samyar'));
            ?>
            <div class="kp-row kp-row--stack">
                <div class="kp-row-control">
                    <div class="kp-inline">
                        <button type="button" class="uk-button uk-button-primary" id="kando-manual-usd-update-btn">
                            <span uk-icon="icon: refresh"></span>
                            <?php echo esc_html__('Update Now & Test Connection', 'samyar'); ?>
                        </button>
                        <span id="kando-update-status" class="kp-status-text"></span>
                    </div>
                </div>
            </div>
            <div class="kp-row kp-row--stack">
                <div class="kp-row-info">
                    <p class="kp-row-desc">
                        <?php
                        /* translators: %s: date and time of the last successful USD rate update. */
                        $last_update_text = sprintf(__('Last successful update: %s', 'samyar'), '<strong id="kando-last-update-time">' . esc_html($last_update) . '</strong>');
                        echo wp_kses($last_update_text, ['strong' => ['id' => true]]);
                        ?>
                    </p>
                    <p class="kp-row-desc">
                        <?php
                        /* translators: %s: the last synced USD rate in Tomans. */
                        $last_rate_text = sprintf(__('Last synced rate: %s', 'samyar'), '<strong id="kando-last-synced-rate">' . esc_html($last_rate) . '</strong>');
                        echo wp_kses($last_rate_text, ['strong' => ['id' => true]]);
                        ?>
                    </p>
                </div>
            </div>
            <?php
            kp_card_close();
            ?>
        </li>

    </ul>

    <?php
    /*
     * Disabled fields (they were already commented out in the old markup and still are not rendered):
     * currency_decimal (select 0-4, default 2), usd-afn-currecry-rate (default 1), afn-irt-currecry-rate (default 1).
     */
    ?>
</div>

<script>
    jQuery(document).ready(function ($) {

        $('#kando-manual-usd-update-btn').on('click', function (e) {
            e.preventDefault();

            var $button = $(this);
            var $status = $('#kando-update-status');
            var originalHtml = $button.html();

            // Show loading state
            $button.prop('disabled', true).html('<span uk-spinner></span> ' + kpCurrencyUi.updating);
            $status.text('').removeClass('uk-text-success uk-text-danger');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'manual_usd_update',
                    security: kpCurrencyUi.nonce
                },
                success: function (response) {
                    if (response.success) {
                        $status.text(response.data.message).addClass('uk-text-success');
                        $('#kando-last-update-time').text(response.data.last_update);
                        $('#kando-last-synced-rate').text(response.data.last_rate + ' ' + kpCurrencyUi.toman);
                    } else {
                        $status.text(response.data.message).addClass('uk-text-danger');
                    }
                },
                error: function () {
                    $status.text(kpCurrencyUi.unknown_error).addClass('uk-text-danger');
                },
                complete: function () {
                    // Restore button state
                    $button.prop('disabled', false).html(originalHtml);
                }
            });
        });
    });
</script>
