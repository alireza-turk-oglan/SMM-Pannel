<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// Description of the auto-reactivate switch (same two texts as before, shown as one note)
$kp_reactivate_desc = esc_html__('If enabled, services that were automatically disabled by the cron job (because they were removed from the provider) will be automatically re-enabled when they become available again in the API.', 'samyar')
    . '<br><strong>' . esc_html__('Important Note:', 'samyar') . '</strong> '
    . esc_html__('Services that you have manually disabled from the admin panel will NOT be affected by this setting and will permanently remain disabled unless you activate them yourself. Your manual choices are always respected.', 'samyar');
?>
<div class="samyar-settings-area samyar-settings-sync kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="sync"></span></span>
        <strong><?php echo esc_html__('Automatic Synchronization', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php
        kp_card_open(__('Order limits', 'samyar'));
        kp_switch('enable-sync-minmax', 1, __('Should minimum, maximum, and drip-feed orders be updated during automatic synchronization?', 'samyar'));
        kp_card_close();

        kp_card_open(__('Service availability', 'samyar'));
        kp_switch('enable-auto-reactivate-services', 0, __('Automatically Reactivate Services?', 'samyar'), $kp_reactivate_desc);
        kp_card_close();
        ?>
    </div>

</div>
