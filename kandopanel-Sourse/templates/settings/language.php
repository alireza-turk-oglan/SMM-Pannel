<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- current values (same defaults as before) ----------
$languages     = kando_get_available_languages();
$base_language = kando_get_option('base-language', 'fa_IR');

$language_choices = ['' => __('Please select an item.', 'samyar')];
foreach ($languages as $lang_code => $lang_name) {
    $language_choices[$lang_code] = $lang_name;
}
?>
<div class="samyar-settings-area samyar-settings-language kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="world"></span></span>
        <strong><?php echo esc_html__('Language Settings', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php
        kp_card_open(__('Base language', 'samyar'));
        kp_select('base-language', $language_choices, $base_language, __('Please select base language.', 'samyar'));
        kp_card_close();

        kp_card_open(__('Language switching', 'samyar'));
        kp_switch('enable-switch-language', 0, __('Enable', 'samyar'),
            __('Enable language switching by users (if enabled, users can change the language and view the user panel in their preferred language)', 'samyar'));
        kp_card_close();
        ?>
    </div>

</div>
