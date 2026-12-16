<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- current values (same defaults as before) ----------
$show_price_representation_type = kando_get_option('show-price-representation-type', 1);
$price_convertor_url            = admin_url('admin.php?page=kandopanel-price-convertor');

$representations_attr = kando_get_option('representations');
$representations_attr = is_array($representations_attr) ? $representations_attr : [];

$rep_titles = [
    1 => __('Gold Representation', 'samyar'),
    2 => __('Silver Representation', 'samyar'),
    3 => __('Bronze Representation', 'samyar'),
];

$change_link = '<a target="_blank" rel="noopener" href="' . esc_url($price_convertor_url) . '">' . esc_html__('Click here to change', 'samyar') . '</a>';
?>
<div class="samyar-settings-area samyar-settings-packages kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="credit-card"></span></span>
        <strong><?php echo esc_html__('Packages and Profits', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('General', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Representation Settings', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Representation Packages', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) General ===================== -->
        <li>
            <?php
            kp_card_open(__('Regular users', 'samyar'));
            kp_row_open(__('Enter the profit percentage for regular users (numbers only)', 'samyar'));
            echo '<a class="uk-button uk-button-default" target="_blank" rel="noopener" href="' . esc_url($price_convertor_url) . '">'
                . esc_html__('Click here to change', 'samyar') . '</a>';
            kp_row_close();
            kp_card_close();
            // The old representation-level-0 input was already commented out and is still not rendered.
            ?>
        </li>

        <!-- ===================== 2) Representation settings ===================== -->
        <li>
            <?php
            kp_card_open(__('Representation Settings', 'samyar'));
            kp_switch(
                'representation-active',
                0,
                __('Enable Representation', 'samyar'),
                esc_html__('If not enabled, the regular user profit rate will be calculated for all users.', 'samyar')
            );
            ?>
            <div class="uk-alert-warning" uk-alert>
                <p>
                    <?php echo esc_html__('This section is active for users who are using Kandopanel version 28 or earlier (to prevent changes to old rates) and has no effect in version 29 and later.', 'samyar'); ?><br>
                    <?php
                    /* translators: %s: link to the price convertor page. */
                    echo wp_kses_post(sprintf(
                        __('For representative rate changes in version 29 and later, please refer to %s.', 'samyar'),
                        '<a href="' . esc_url($price_convertor_url) . '">' . esc_html__('this section', 'samyar') . '</a>'
                    ));
                    ?>
                </p>
            </div>
            <?php
            kp_card_close();

            kp_card_open(__('Profit percentages', 'samyar'), $change_link);
            kp_number('representation-level-1', kando_get_option('representation-level-1', 0), $rep_titles[1], '',
                'representation-level-1', [], ['unit' => '%', 'depends' => 'representation-active:1']);
            kp_number('representation-level-2', kando_get_option('representation-level-2', 0), $rep_titles[2], '',
                'representation-level-2', [], ['unit' => '%', 'depends' => 'representation-active:1']);
            kp_number('representation-level-3', kando_get_option('representation-level-3', 0), $rep_titles[3], '',
                'representation-level-3', [], ['unit' => '%', 'depends' => 'representation-active:1']);
            kp_card_close();

            kp_card_open(__('Services list', 'samyar'));
            kp_switch(
                'show-price-representation',
                null,
                __('Enable displaying representation prices in the services list', 'samyar'),
                ''
            );
            kp_select('show-price-representation-type', [
                '1' => __('Icon + Popup', 'samyar'),
                '2' => __('Table', 'samyar'),
            ], (string)$show_price_representation_type, __('Price display type', 'samyar'), '',
                ['depends' => 'show-price-representation:1']);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Representation packages ===================== -->
        <li>
            <?php
            foreach ($rep_titles as $key => $title) {
                $amount      = $representations_attr[$key]['amount'] ?? null;
                $description = $representations_attr[$key]['description'] ?? null;
                $period      = $representations_attr[$key]['period'] ?? null;
                $color       = $representations_attr[$key]['color'] ?? 'violet';

                kp_card_open($title);
                kp_text('representations[' . $key . '][amount]', (string)$amount, __('Price', 'samyar'), '',
                    'representation-amount-' . $key, ['placeholder' => __('Price', 'samyar'), 'unit' => kando_get_currency_base_text(false)]);
                kp_editor('description_' . $key, (string)$description, __('Description', 'samyar'), '', [
                    'editor' => ['textarea_name' => 'representations[' . $key . '][description]'],
                ]);
                kp_select('representations[' . $key . '][period]', [
                    '1'  => __('1 Month', 'samyar'),
                    '2'  => __('2 Months', 'samyar'),
                    '3'  => __('3 Months', 'samyar'),
                    '6'  => __('6 Months', 'samyar'),
                    '12' => __('12 Months', 'samyar'),
                ], (string)$period, __('Representation Period', 'samyar'));
                kp_select('representations[' . $key . '][color]', [
                    'violet'  => __('Purple', 'samyar'),
                    'green'   => __('Green', 'samyar'),
                    'blue'    => __('Blue', 'samyar'),
                    'red'     => __('Red', 'samyar'),
                    'orange'  => __('Orange', 'samyar'),
                    'gray'    => __('Gray', 'samyar'),
                    'default' => __('Pink', 'samyar'),
                ], (string)$color, __('Color', 'samyar'));
                kp_card_close();
            }
            ?>
        </li>

    </ul>
</div>
