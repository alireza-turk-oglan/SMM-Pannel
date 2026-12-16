<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';
?>
<div class="samyar-settings-area samyar-settings-user kp-searchable" id="user">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="user"></span></span>
        <strong><?php echo esc_html__('User Settings', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php
        kp_card_open(__('Avatar', 'samyar'));

        kp_switch('enable-avatar-upload', 1, __('Enable user avatar upload', 'samyar'),
            __('If disabled, the upload box will be hidden from the user panel, and previously uploaded avatars will no longer be displayed.', 'samyar'));

        kp_number('avatar-max-size', kando_get_option('avatar-max-size', 3), __('Maximum upload size (MB)', 'samyar'), '', '',
            ['min' => 1], ['depends' => 'enable-avatar-upload:1', 'unit' => 'MB']);

        kp_switch('enable-letter-avatar', 0, __('Use the first letter of the name as the default avatar', 'samyar'),
            __("If the user hasn't uploaded an avatar, or if the upload feature is disabled, the first letter of their name will be displayed instead of the default WordPress image.", 'samyar'));

        kp_card_close();
        ?>
    </div>

</div>
