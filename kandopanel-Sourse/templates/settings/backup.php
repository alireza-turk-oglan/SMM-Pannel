<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

$kp_export_desc = esc_html__('In this section, you can back up your site settings and use them to transfer settings from your current site to a new site.', 'samyar')
    . ' ' . esc_html__('If your settings change, you can easily restore them.', 'samyar')
    . ' ' . esc_html__('Simply copy this data and save it in a text file, then store it in a safe place.', 'samyar');
?>
<div class="samyar-settings-area samyar-settings-backup kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="database"></span></span>
        <strong><?php echo esc_html__('Export and Import Settings', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php
        // The classes/ids below are used by admin-scripts.js and admin-styles.css:
        // .show-backup-textarea, .backup-textarea, #backup-data-text, .show-import-textarea, .import-textarea,
        // #import-data-text, #kando_import_btn, .import-file, #import-file, #kando_import_file_btn

        // ---------- Export ----------
        kp_card_open(__('Export Settings', 'samyar'), $kp_export_desc);
        ?>
        <div class="kp-actions">
            <button class="uk-button uk-button-default show-backup-textarea" data-type="all" type="button"><?php echo esc_html__('Copy Settings Data', 'samyar'); ?></button>
        </div>
        <?php
        $secret = md5(md5(AUTH_KEY . SECURE_AUTH_KEY) . '-samyar_options');
        $link = esc_url(admin_url('admin-ajax.php?action=kando_download_options-samyar_options' . '&secret=' . $secret));
        // Download button (disabled): <a class="uk-button uk-button-yellow" href="$link">Download Settings File</a>
        ?>
        <div class="uk-margin-small backup-textarea kp-block">
            <textarea class="uk-textarea" id="backup-data-text" dir="ltr" rows="6"></textarea>
        </div>
        <?php
        kp_card_close();

        // ---------- Import ----------
        kp_card_open(__('Import Settings', 'samyar'),
            '<strong>' . esc_html__('Warning: Please proceed with caution! Note that all current values will be replaced.', 'samyar') . '</strong>',
            'kp-card-danger');
        ?>
        <div class="kp-actions">
            <button class="uk-button uk-button-default show-import-textarea" data-type="all" type="button"><?php echo esc_html__('Import with Data', 'samyar'); ?></button>
            <?php // "Import with File" button (disabled): class show-import-file, data-type="all" ?>
        </div>

        <div class="uk-margin-small import-textarea kp-block">
            <textarea class="uk-textarea" id="import-data-text" dir="ltr" rows="6"></textarea>
            <div class="uk-margin-small">
                <button class="uk-button uk-button-yellow" id="kando_import_btn" type="button"><?php echo esc_html__('Import', 'samyar'); ?></button>
            </div>
        </div>

        <div class="uk-margin-small import-file kp-block">
            <input type="file" name="import-file" id="import-file">
            <div class="uk-margin-small">
                <button class="uk-button uk-button-yellow" id="kando_import_file_btn" type="button"><?php echo esc_html__('Import', 'samyar'); ?></button>
            </div>
        </div>
        <?php
        kp_card_close();
        ?>
    </div>

</div>
