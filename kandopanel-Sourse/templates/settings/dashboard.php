<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- مقدارهای فعلی (همان پیش‌فرض‌های قبلی) ----------
$dashboard_image = kando_fix_theme_image(kando_get_option('dashboard-image', SAMYAR_DIR_IMG . '/dashboard-welcome.webp'), SAMYAR_DIR_IMG . '/dashboard-welcome.webp');
if (isset($dashboard_image) && !empty($dashboard_image) && is_numeric($dashboard_image)) {
    $dashboard_image = wp_get_attachment_url($dashboard_image);
}
$select_user_panel  = kando_get_option('select_user_panel', 'panel2');
$select_admin_panel = kando_get_option('select_admin_panel', $select_user_panel);

$panel_choices = [
    'panel1' => __('User Panel 1 (Horizontal Menu)', 'samyar'),
    'panel2' => __('User Panel 2 (Vertical Menu)', 'samyar'),
];
?>
<div class="samyar-settings-area samyar-settings-dashboard kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="settings"></span></span>
        <strong><?php _e('Dashboard', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('Templates', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Welcome message', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Features', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Templates ===================== -->
        <li>
            <?php
            kp_card_open(__('Dashboard layout', 'samyar'));
            kp_select('select_user_panel', $panel_choices, $select_user_panel,
                __('Select Dashboard Template for Users', 'samyar'), '',
                ['after_options' => function () use ($select_user_panel) {
                    do_action('select_user_panel_option', $select_user_panel);
                }]);
            kp_select('select_admin_panel', $panel_choices, $select_admin_panel,
                __('Select Dashboard Template for Admin', 'samyar'), '',
                ['after_options' => function () use ($select_admin_panel) {
                    do_action('select_admin_panel_option', $select_admin_panel);
                }]);
            kp_card_close();

            // hook قدیمی (markup افزونه‌ها دست نخورده)


            kp_card_open(__('User panel choice', 'samyar'));
            kp_switch('enable-user-panel-choice', 0, __('Let users choose their own dashboard panel', 'samyar'),
                    __('Users can switch between the panels below from the panel header or their profile.', 'samyar'));

            $saved_panel_choices = kando_get_option('user-panel-choices', null);
            $choice_first        = true;
            foreach (kando_get_panel_choices() as $choice_slug => $choice_label) {
                $choice_checked = !is_array($saved_panel_choices) || in_array($choice_slug, $saved_panel_choices, true);
                $choice_id      = 'kp-sw-user-panel-choice-' . $choice_slug;
                kp_row_open($choice_label, '', ['for' => $choice_id, 'depends' => 'enable-user-panel-choice:1']);
                if ($choice_first) {
                    echo '<input type="hidden" name="user-panel-choices[]" value="">';
                    $choice_first = false;
                }
                echo '<label class="kp-switch"><input class="uk-checkbox kp-switch-input" type="checkbox" id="' . esc_attr($choice_id) . '" name="user-panel-choices[]" value="' . esc_attr($choice_slug) . '" ' . checked($choice_checked, true, false) . '><span class="kp-switch-ui"></span></label>';
                kp_row_close();
            }
            kp_card_close();

            do_action('kando_after_select_dashboard');
            ?>
        </li>

        <!-- ===================== 2) Welcome message ===================== -->
        <li>
            <?php
            kp_card_open(__('Welcome message', 'samyar'));
            kp_switch('enable-welcome', 1, __('Enable Welcome Message', 'samyar'));
            kp_card_close();

            kp_card_open(__('Welcome content', 'samyar'));
            kp_upload('dashboard-image', $dashboard_image, __('Welcome Image', 'samyar'), 'samyar-dashboard-image', '',
                ['depends' => 'enable-welcome:1']);
            kp_text('welcome-title',
                kando_get_option('welcome-title', __('Welcome to <span>Kando Panel</span> User Panel!', 'samyar')),
                __('Welcome Message Title', 'samyar'), '', 'samyar-welcome-title',
                ['rtl' => true, 'depends' => 'enable-welcome:1']);
            kp_editor('welcome-content',
                kando_get_option('welcome-content', __('You can place orders in this section and also submit your issues through tickets.', 'samyar')),
                __('Welcome Message Content', 'samyar'), '',
                ['editor' => ['media_buttons' => true], 'depends' => 'enable-welcome:1']);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Features ===================== -->
        <li>
            <?php
            kp_card_open(__('Dashboard features', 'samyar'));
            kp_switch('enable-show-cost-user', 1, __('Enable Display of User Costs in Dashboard', 'samyar'));
            kp_switch('enable-show-updates-menu', 1, __('Enable Saving Updates', 'samyar'));
            kp_switch('enable-favorite-service', 1, __('Enable Favorite Service', 'samyar'));
            kp_switch('enable-show-chart-user', 1, __('Enable Display Chart in Dashboard', 'samyar'));
            kp_card_close();
            ?>
        </li>

    </ul>
</div>
