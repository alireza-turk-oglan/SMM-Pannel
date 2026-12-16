<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

$status_cron = kando_get_option('status-cron', 'mints1daily');

// Same three warning sentences as before, shown as the card description
$kp_clean_desc = esc_html__('This action helps optimize your database and speed up your site.', 'samyar')
    . '<br><strong>' . esc_html__('Warning: Deleted data cannot be recovered under any circumstances.', 'samyar') . '</strong>';
?>
<div class="samyar-settings-area samyar-settings-minor-cleaning kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="future"></span></span>
        <strong><?php echo esc_html__('Minor Cleaning', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php
        // The inputs keep their ids (#samyar-{type}-remains-day) and the buttons keep .kando-remove-minor-data[data-type]:
        // admin-scripts.js reads the number from the id that matches the button type.

        // ---------- Orders ----------
        kp_card_open(__('Delete Older Orders', 'samyar'),
            esc_html__('In this section, you can specify how many recent days of orders you want to keep. All older orders will be permanently deleted.', 'samyar') . '<br>' . $kp_clean_desc,
            'kp-card-danger');
        kp_number('samyar-order-remains-day', '', __('Number of recent days to retain (e.g., entering 60 will KEEP orders from the last 60 days and DELETE everything older than that):', 'samyar'),
            '', 'samyar-order-remains-day', ['min' => 1], ['unit' => __('days', 'samyar')]);
        ?>
        <div class="kp-actions">
            <button class="uk-button uk-button-danger kando-remove-minor-data" data-type="order" type="button"><?php echo esc_html__('Delete Older Orders', 'samyar'); ?></button>
        </div>
        <?php
        kp_card_close();

        // ---------- Transactions ----------
        kp_card_open(__('Delete Older Transactions', 'samyar'),
            esc_html__('In this section, you can specify how many recent days of transactions you want to keep. All older transactions will be permanently deleted.', 'samyar') . '<br>' . $kp_clean_desc,
            'kp-card-danger');
        kp_number('samyar-transaction-remains-day', '', __('Number of recent days to retain (e.g., entering 60 will KEEP transactions from the last 60 days and DELETE everything older than that):', 'samyar'),
            '', 'samyar-transaction-remains-day', ['min' => 1], ['unit' => __('days', 'samyar')]);
        ?>
        <div class="kp-actions">
            <button class="uk-button uk-button-danger kando-remove-minor-data" data-type="transaction" type="button"><?php echo esc_html__('Delete Older Transactions', 'samyar'); ?></button>
        </div>
        <?php
        kp_card_close();
        ?>
    </div>

</div>
