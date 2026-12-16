<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- current values (same defaults as before) ----------
$kando_float_buttons = kando_get_option('kando-float-buttons');
$kando_float_buttons = is_array($kando_float_buttons) ? $kando_float_buttons : [];


// ---------- appearance (new): defaults reproduce the current "list" look exactly ----------
$kando_fb_layout      = kando_get_option('kando-float-buttons-layout', 'list');
$kando_fb_icon_shape   = kando_get_option('kando-float-buttons-icon-shape', 'circle');
$kando_fb_icon_radius  = kando_get_option('kando-float-buttons-icon-radius', 20);
$kando_fb_position     = kando_get_option('kando-float-buttons-position', 'bottom-right');
$kando_fb_offset       = kando_get_option('kando-float-buttons-offset', 30);
$kando_fb_trigger      = kando_get_option('kando-float-buttons-trigger', 'click');
$kando_fb_main_color   = kando_get_option('kando-float-buttons-main-color', '#ffb700');
$kando_fb_main_size    = kando_get_option('kando-float-buttons-main-size', 60);
$kando_fb_sub_size     = kando_get_option('kando-float-buttons-sub-size', 48);
$kando_fb_label        = kando_get_option('kando-float-buttons-label-display', 'always');
$kando_fb_visibility   = kando_get_option('kando-float-buttons-visibility', 'all');
$kando_fb_offset_y     = kando_get_option('kando-float-buttons-offset-y', $kando_fb_offset);

$kp_fb_dist = [
        'right'  => __('Distance from right', 'samyar'),
        'left'   => __('Distance from left', 'samyar'),
        'top'    => __('Distance from top', 'samyar'),
        'bottom' => __('Distance from bottom', 'samyar'),
];
$kp_fb_side = (false !== strpos($kando_fb_position, 'left')) ? 'left' : 'right';
$kp_fb_vert = (false !== strpos($kando_fb_position, 'top')) ? 'top' : 'bottom';
/**
 * Renders one float button card. Used for saved buttons and for the template of new ones,
 * so both always have the same markup.
 * Note: the card keeps .samyar-item and the .samyar-actions .remove button, because admin-scripts.js
 * removes the item with $(this).parentsUntil('.samyar-itemm').remove().
 */
$kp_render_float_button = function ($key, $id, $title, $url, $icon, $hover_color) {
    if (!empty($icon) && is_numeric($icon)) {
        $icon = wp_get_attachment_url($icon);
    }

    kp_card_open($title !== '' ? $title : __('New button', 'samyar'), '', 'samyar-item kp-collapsible kp-collapsed', kp_collapse_header_extra());
    ?>
    <input type="hidden" name="kando-float-buttons[<?php echo esc_attr($key); ?>][id]"
           value="<?php echo esc_attr($id); ?>">
    <?php
    kp_text('kando-float-buttons[' . $key . '][title]', $title, __('Title', 'samyar'), '',
        'kp-fb-title-' . $key, ['rtl' => true, 'placeholder' => __('Button title', 'samyar')]);
    kp_text('kando-float-buttons[' . $key . '][url]', $url, __('URL', 'samyar'), '',
        'kp-fb-url-' . $key, ['placeholder' => __('Button URL', 'samyar')]);
    kp_upload('kando-float-buttons[' . $key . '][icon]', (string)$icon, __('Icon', 'samyar'), 'kp-fb-icon-' . $key);
    kp_select('kando-float-buttons[' . $key . '][hover_color]', [
        'green'  => __('Green', 'samyar'),
        'blue'   => __('Blue', 'samyar'),
        'violet' => __('Violet', 'samyar'),
        'orange' => __('Orange', 'samyar'),
        'red'    => __('Red', 'samyar'),
    ], (string)$hover_color, __('Hover Color', 'samyar'));
    kp_card_close();
};
?>
<div class="samyar-settings-area samyar-settings-float-buttons kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="refresh"></span></span>
        <strong><?php echo esc_html__('Float Buttons Settings', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <?php
    kp_card_open(__('Status', 'samyar'));
    kp_switch(
            'kando-float-buttons-enable',
            1,
            __('Enable float buttons', 'samyar'),
            __('Turn off to hide all float buttons on the site without deleting them.', 'samyar')
    );
    kp_card_close();
    ?>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('Buttons', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Appearance', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Buttons ===================== -->
        <li>
            <div class="samyar-itemm kp-repeater">
                <?php
                foreach ($kando_float_buttons as $key => $item) {
                    $kp_render_float_button(
                        $key,
                        $item['id'] ?? uniqid(),
                        $item['title'] ?? '',
                        $item['url'] ?? '',
                        $item['icon'] ?? '',
                        $item['hover_color'] ?? 'green'
                    );
                }
                ?>
                <p class="kp-repeater-empty"><?php echo esc_html__('No buttons yet. Use the New button below to add one.', 'samyar'); ?></p>
                <a href="#" class="samyar-new-float-button uk-button uk-button-default uk-button-small"><?php echo esc_html__('New button', 'samyar'); ?></a>
            </div>
        </li>

        <!-- ===================== 2) Appearance ===================== -->
        <li>
            <?php
            kp_card_open(__('Layout', 'samyar'), __('"Vertical list" keeps the exact current look; the other two use the options below.', 'samyar'));
            kp_select('kando-float-buttons-layout', [
                'list'       => __('Vertical list (current)', 'samyar'),
                'circular'   => __('Circular – single toggle button', 'samyar'),
                'fan'        => __('Fan – quarter circle', 'samyar'),
                'horizontal' => __('Horizontal row', 'samyar'),
            ], $kando_fb_layout, __('Layout', 'samyar'));
            kp_select('kando-float-buttons-position', [
                'bottom-right' => __('Bottom right', 'samyar'),
                'bottom-left'  => __('Bottom left', 'samyar'),
                'top-right'    => __('Top right', 'samyar'),
                'top-left'     => __('Top left', 'samyar'),
            ], $kando_fb_position, __('Position', 'samyar'), '', ['depends' => 'kando-float-buttons-layout:circular,horizontal,fan']);
            kp_number('kando-float-buttons-offset', $kando_fb_offset, $kp_fb_dist[$kp_fb_side], '', '',
                ['min' => 0, 'max' => 200, 'step' => 1], ['unit' => 'px', 'depends' => 'kando-float-buttons-layout:circular,horizontal,fan']);
            kp_number('kando-float-buttons-offset-y', $kando_fb_offset_y, $kp_fb_dist[$kp_fb_vert], '', '',
                ['min' => 0, 'max' => 200, 'step' => 1], ['unit' => 'px', 'depends' => 'kando-float-buttons-layout:circular,horizontal,fan']);
            kp_select('kando-float-buttons-trigger', [
                'click' => __('Click', 'samyar'),
                'hover' => __('Hover (desktop)', 'samyar'),
            ], $kando_fb_trigger, __('Opens with', 'samyar'), '', ['depends' => 'kando-float-buttons-layout:circular']);
            kp_card_close();

            kp_card_open(__('Icons', 'samyar'));
            kp_select('kando-float-buttons-icon-shape', [
                'circle' => __('Circle', 'samyar'),
                'square' => __('Square', 'samyar'),
            ], $kando_fb_icon_shape, __('Icon shape', 'samyar'), '', ['depends' => 'kando-float-buttons-layout:circular,horizontal,fan']);
            kp_number('kando-float-buttons-icon-radius', $kando_fb_icon_radius, __('Corner roundness', 'samyar'), '', '',
                ['min' => 0, 'max' => 50, 'step' => 1], ['unit' => '%', 'depends' => 'kando-float-buttons-icon-shape:square']);
            kp_number('kando-float-buttons-sub-size', $kando_fb_sub_size, __('Icon size', 'samyar'), '', '',
                ['min' => 30, 'max' => 90, 'step' => 1], ['unit' => 'px', 'depends' => 'kando-float-buttons-layout:circular,horizontal,fan']);
            kp_select('kando-float-buttons-label-display', [
                'always' => __('Always visible', 'samyar'),
                'hover'  => __('Only on hover', 'samyar'),
                'none'   => __('Hidden', 'samyar'),
            ], $kando_fb_label, __('Button labels', 'samyar'), '', ['depends' => 'kando-float-buttons-layout:circular,horizontal,fan']);
            kp_card_close();

            kp_card_open(__('Main button', 'samyar'), __('Only used for the circular and fan layouts.', 'samyar'));
            kp_row_open(__('Color', 'samyar'), '', ['for' => 'kando-float-buttons-main-color', 'depends' => 'kando-float-buttons-layout:circular,fan']);
            ?>
            <input type="text" class="uk-input kando-fb-color-picker" id="kando-float-buttons-main-color"
                   name="kando-float-buttons-main-color"
                   value="<?php echo esc_attr($kando_fb_main_color); ?>"
                   data-default-color="#ffb700">
            <?php
            kp_row_close();
            kp_number('kando-float-buttons-main-size', $kando_fb_main_size, __('Size', 'samyar'), '', '',
                ['min' => 40, 'max' => 90, 'step' => 1], ['unit' => 'px', 'depends' => 'kando-float-buttons-layout:circular,fan']);
            kp_card_close();

            kp_card_open(__('Visibility', 'samyar'));
            kp_select('kando-float-buttons-visibility', [
                'all'     => __('Everywhere', 'samyar'),
                'desktop' => __('Desktop only', 'samyar'),
                'mobile'  => __('Mobile only', 'samyar'),
            ], $kando_fb_visibility, __('Show on', 'samyar'));
            kp_card_close();
            ?>
            <script>
                jQuery(document).ready(function ($) {
                    $('.kando-fb-color-picker').wpColorPicker();
                });
            </script>
        </li>

    </ul>
</div>

<?php
// Template for new buttons (not part of the form until it is cloned by the script below)
ob_start();
$kp_render_float_button('__KEY__', '__ID__', '', '', '', 'green');
$kp_float_button_template = ob_get_clean();
?>
<template id="kp-float-button-template"><?php echo $kp_float_button_template; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped helpers ?></template>

<script>
    jQuery(document).ready(function ($) {
        // Add new float button (markup comes from the PHP template above)
        $(document).on('click', '.samyar-new-float-button', function (e) {
            e.preventDefault();
            var key = Math.floor(Math.random() * 1000000000);
            var id = 'float-btn-' + Math.floor(Math.random() * 1000000);
            var html = $('#kp-float-button-template').html().split('__KEY__').join(key).split('__ID__').join(id);

            $(this).before(html);
            $(this).prev().removeClass('kp-collapsed').find('input[name]').first().trigger('input');
        });

        // Distance labels follow the chosen position (right/left and top/bottom)
        var fbDist = <?php echo wp_json_encode($kp_fb_dist); ?>;
        $(document).on('change', '#kp-sel-kando-float-buttons-position', function () {
            var v = $(this).val() || '';
            $('label[for="kp-in-kando-float-buttons-offset"]').text(fbDist[v.indexOf('left') > -1 ? 'left' : 'right']);
            $('label[for="kp-in-kando-float-buttons-offset-y"]').text(fbDist[v.indexOf('top') > -1 ? 'top' : 'bottom']);
        });
    });
</script>
