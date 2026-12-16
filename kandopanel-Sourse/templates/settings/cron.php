<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- مقدارهای فعلی ----------
$cronjob_key = get_option('cronjob_key');
$hidden      = !$cronjob_key;

$kp_parallel_status = '';
if (function_exists('samyar_supports_curl_multi')) {
    $kp_parallel_status = samyar_supports_curl_multi()
        ? '<span class="status-active" style="color:green;font-weight:bold;">' . __('Your host supports parallel sending.', 'samyar') . '</span>'
        : '<span class="status-inactive" style="color:red;font-weight:bold;">' . __('Your host does not support parallel sending; the sequential method will be used regardless of this setting.', 'samyar') . '</span>';
}
?>
<div class="samyar-settings-area samyar-settings-cron kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="future"></span></span>
        <strong><?php _e('cronjob', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('Cron links', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Order status', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Providers', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Cron links ===================== -->
        <li>
            <?php
            kp_card_open(__('Cron Job Links', 'samyar'),
                esc_html__('From this section, you can create your dedicated cron job link.', 'samyar')
                . '<br>' . esc_html__('To do this, simply click on "Generate New Cron Job Link" to create the links and display the cron job code.', 'samyar'));
            ?>
            <div class="kp-row kp-row--stack">
                <div class="kp-row-control">
                    <button class="uk-button uk-button-default" type="button" id="kando-genrate-cronjob-link"><?php _e('Generate New Cron Job Link', 'samyar'); ?></button>
                </div>
            </div>
            <?php
            // markup و idهای لینک‌ها برای admin-scripts.js (دکمه‌ی ساخت لینک و کپی) حفظ شده است
            foreach (kando_cron_types() as $type => $info) :
                $link = $cronjob_key ? kando_cron_command($type, $cronjob_key) : '';
                kp_row_open($info['settings_label'], '', [
                    'stack'  => true,
                    'class'  => 'cronjob-link',
                    'hidden' => $hidden,
                    'badge'  => !empty($info['new']) ? __('New', 'samyar') : '',
                ]);
                ?>
                <div class="samyar-upload-file-wrapper">
                    <input dir="ltr" type="text" class="uk-input" id="<?php echo esc_attr($info['input_id']); ?>" readonly value="<?php echo esc_attr($link); ?>">
                    <a href="<?php echo esc_attr($link); ?>" style="left: auto;right: 5px;" class="samyar-remove CopyToClipBoard" data-toggle="site-favicon" uk-tooltip="title: <?php echo esc_attr__('Copy', 'samyar'); ?>"><span uk-icon="copy"></span></a>
                </div>
                <?php
                kp_row_close();
            endforeach;
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) Order status ===================== -->
        <li>
            <?php
            kp_card_open(__('Single Order Status Check', 'samyar'),
                '<b>' . esc_html__('Note:', 'samyar') . '</b> ' . esc_html__('If bulk status retrieval is not enabled, set the number of orders to check (we recommend setting a maximum of 100 and setting the time interval between requests to 5 minutes).', 'samyar'));
            kp_number('cron-status-number', kando_get_option('cron-status-number', 15),
                __('How many orders should be checked per request?', 'samyar'), '', 'samyar-cron-status-number', ['min' => 15], ['unit' => __('orders', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Multi-Status (Bulk) Settings', 'samyar'),
                esc_html__('The bulk order status feature is a great way to reduce server load significantly. However, unfortunately, some providers do not support this feature. We recommend requesting these providers to add this feature so that both parties can benefit from it (you can find the commands for this feature in your API documentation under "Bulk Order Status").', 'samyar')
                . '<br>' . esc_html__('For this reason, we have left the choice of enabling this feature up to you. If you are sure that all the providers you use support this feature (you should check their documentation), simply check the "Enable Bulk Status Retrieval" option. Otherwise, uncheck it.', 'samyar'));
            kp_select('cron-multi-status-mode', [
                'round_robin' => __('Distribute across multiple runs (Default & Safe)', 'samyar'),
                'chunking'    => __('Process all in current run (Split into multiple requests)', 'samyar'),
            ], kando_get_option('cron-multi-status-mode', 'round_robin'), __('Multi-Status execution mode', 'samyar'),
                __('If distributed, it will check the oldest X orders in this run, and check the rest in the next cron runs. If processed all, it will loop and send multiple requests instantly (may cause timeout on large lists).', 'samyar'));
            kp_number('cron-multi-status-number', kando_get_option('cron-multi-status-number', 60),
                __('Number of orders per request for bulk status', 'samyar'), '', 'samyar-cron-multi-status-number', ['min' => 1, 'max' => 100], ['unit' => __('orders', 'samyar')]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Providers ===================== -->
        <li>
            <?php
            kp_card_open(__('Connection Timeout', 'samyar'));
            kp_number('connect-api-timeout', kando_get_option('connect-api-timeout', 45),
                __('Provider connection timeout (seconds)', 'samyar'),
                __('How long to wait for a response from a provider before giving up. If you repeatedly get timeout errors from a provider, increase this value.', 'samyar'),
                'samyar-connect-api-timeout', ['min' => 5, 'max' => 120], ['unit' => __('seconds', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Circuit Breaker (Failure Handling)', 'samyar'),
                '<b>' . esc_html__('Note:', 'samyar') . '</b> ' . esc_html__('If a provider fails to respond several times in a row, it will be temporarily skipped for a cooldown period so it does not slow down the rest of the cron job. After the cooldown, one test request is sent automatically; if it succeeds, the provider is enabled again right away.', 'samyar'));
            kp_switch('enable-circuit-breaker', 1, __('Temporarily skip providers that repeatedly fail to respond', 'samyar'));
            kp_number('circuit-breaker-failure-threshold', kando_get_option('circuit-breaker-failure-threshold', 3),
                __('Number of consecutive failures before skipping a provider', 'samyar'), '',
                'samyar-circuit-breaker-failure-threshold', ['min' => 1, 'max' => 20], ['depends' => 'enable-circuit-breaker:1', 'unit' => __('times', 'samyar')]);
            kp_number('circuit-breaker-cooldown-minutes', kando_get_option('circuit-breaker-cooldown-minutes', 5),
                __('How many minutes should a failing provider be skipped for?', 'samyar'), '',
                'samyar-circuit-breaker-cooldown-minutes', ['min' => 1, 'max' => 120], ['depends' => 'enable-circuit-breaker:1', 'unit' => __('minutes', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Parallel Sending', 'samyar'),
                '<b style="color:#d63638;">' . esc_html(kando_parallel_off_note()) . '</b><br>'
                . '<b>' . esc_html__('Note:', 'samyar') . '</b> ' . esc_html__('If your host supports it, orders can be sent to providers in parallel instead of one by one, which significantly speeds up the order cron job. If the host does not support it, the plugin automatically falls back to the previous sequential method — no functionality is lost.', 'samyar'));
            kp_select('order-sending-mode', [
                'auto'       => __('Automatic (use parallel sending if the host supports it)', 'samyar'),
                'sequential' => __('Always sequential (one request at a time)', 'samyar'),
            ], kando_get_option('order-sending-mode', 'auto'), __('Order sending mode', 'samyar'), $kp_parallel_status);
            kp_number('parallel-requests-limit', kando_get_option('parallel-requests-limit', 5),
                __('Maximum number of simultaneous requests', 'samyar'),
                __('Only applies when parallel sending is active. Keep this number moderate (3 to 10) to avoid overloading your host or triggering rate limits on provider APIs.', 'samyar'),
                'samyar-parallel-requests-limit', ['min' => 3, 'max' => 10], ['depends' => 'order-sending-mode:auto', 'unit' => __('requests', 'samyar')]);
            kp_card_close();
            ?>
        </li>

    </ul>
</div>
