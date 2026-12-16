<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

use samyar\smartPanelApi;

$lists = array();
$api = new smartPanelApi();
$connected = false;

$balance = $api->balance();

if (is_null($balance) || isset($balance->error)) {
    $connected = false;
} else {
    $connected = true;
}

// Tutorial link text (shown in the description of the connection card)
$kp_tutorial_desc = esc_html__('Watch the tutorial video for synchronizing Smart Panel data with Kando Panel from the link below:', 'samyar')
    . ' <a href="https://www.aparat.com/v/zyDnx?playlist=36127006" target="_blank" rel="noopener noreferrer">'
    . esc_html__('Tutorial Video for Synchronizing Smart Panel and Kando Panel', 'samyar') . '</a>';

$kp_attention_desc = '<strong>' . esc_html__('Attention:', 'samyar') . '</strong> '
    . esc_html__('Due to encryption differences between the two systems, user passwords are not transferred. Transferred users must reset their passwords and set a new one.', 'samyar');
?>
<div class="samyar-settings-area samyar-settings-spsync kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="refresh"></span></span>
        <strong><?php echo esc_html__('Smart Panel Sync', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php
        // ---------- Connection ----------
        kp_card_open(__('Connection', 'samyar'), $kp_tutorial_desc);

        kp_row_open(__('Status:', 'samyar'));
        if ($connected) {
            echo '<span class="kp-status kp-status--ok">' . esc_html__('CONNECTED', 'samyar') . '</span>';
        } else {
            echo '<span class="kp-status kp-status--off">' . esc_html__('NOT CONNECTED', 'samyar') . '</span>';
            if (!empty($message)) {
                echo '<div class="uk-alert-danger" uk-alert><a class="uk-alert-close" uk-close></a><p>' . wp_kses_post($message) . '</p></div>';
            }
        }
        kp_row_close();

        if ($connected) {
            kp_row_open(__('Credit:', 'samyar'));
            echo '<span class="kp-status-text">' . esc_html($balance->balance) . '</span>';
            kp_row_close();
        }

        kp_text('api-url', kando_get_option('api-url'), __('API URL', 'samyar'), '', '', ['placeholder' => __('API URL', 'samyar')]);
        kp_text('api-key', kando_get_option('api-key'), __('API Key', 'samyar'),
            __('Note: After adding the API Key, refresh the page to check the connection status.', 'samyar'),
            '', ['placeholder' => __('API Key', 'samyar')]);

        kp_card_close();

        // ---------- Data transfer ----------
        // The buttons keep their ids, .samyar-save and the .loader image: admin-scripts.js (smartpanel-sync-users / -services)
        // and admin-styles.css (.samyar-save .loader) depend on them. #user_sync_stat and #user_sync_errors are filled by the script.
        kp_card_open(__('Data transfer', 'samyar'), $kp_attention_desc);
        ?>
        <?php if ($connected) { ?>
            <div class="kp-actions">
                <a class="samyar-save uk-button uk-button-danger kp-sync-btn" id="smartpanel-sync-users">
                    <span uk-icon="users"></span>
                    <?php echo esc_html__('Start User Sync', 'samyar'); ?>
                    <img class="loader" src="<?php echo esc_url(SAMYAR_DIR_IMG . '/oval.svg'); ?>" width="26" height="26" alt="loader">
                </a>
                <a class="samyar-save uk-button uk-button-danger kp-sync-btn" id="smartpanel-sync-services">
                    <span uk-icon="list"></span>
                    <?php echo esc_html__('Start Service Sync', 'samyar'); ?>
                    <img class="loader" src="<?php echo esc_url(SAMYAR_DIR_IMG . '/oval.svg'); ?>" width="26" height="26" alt="loader">
                </a>
            </div>
        <?php } ?>
        <div class="uk-margin-small" id="user_sync_stat" style="display: none"></div>
        <div class="uk-alert-danger" id="user_sync_errors" style="display: none" uk-alert></div>
        <?php
        kp_card_close();
        ?>
    </div>

</div>
