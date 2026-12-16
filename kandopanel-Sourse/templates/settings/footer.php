<?php
/**
 * Footer settings section.
 *
 * Labels are English and pass through the translation domain; Persian is supplied by the fa_IR
 * catalogue. The section only drives the theme footer, so the "Select footer" dropdown in the
 * general settings always stays the master switch.
 */

defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- مقدارهای فعلی (همان پیش‌فرض‌های قبلی) ----------
$footer_mode    = kando_get_option('footer-mode', 'legacy');
$footer_theme   = kando_get_option('footer-theme', 'dark');
$footer_columns = (int) kando_get_option('footer-columns', 3);
$nav_menus      = wp_get_nav_menus();

// choices برای انتخاب منو: [شناسه => نام]
$kp_menu_choices = static function (string $none_label) use ($nav_menus) {
    $choices = [0 => $none_label];
    foreach ($nav_menus as $menu) {
        $choices[(int) $menu->term_id] = $menu->name;
    }
    return $choices;
};

/**
 * آپلودر شناسه‌ی پیوست را در input پنهان می‌نویسد، اما مقدار ذخیره‌شده می‌تواند URL هم باشد.
 * مقدار پنهان همان مقدار ذخیره‌شده می‌ماند (hidden_value) و فقط URL نمایش داده می‌شود.
 */
$kp_footer_image = static function (string $name, string $label, array $opts = []) {
    $value = kando_get_option($name, '');
    $url   = kando_footer_image_url((string) $value);
    $opts['hidden_value'] = $value;
    kp_upload($name, $url, $label, 'samyar-' . $name, '', $opts);
};
?>
<div class="samyar-settings-area samyar-settings-footer kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="grid"></span></span>
        <strong><?php _e('Footer Settings', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('Layout', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Top bar & brand', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Links & services', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Trust & bottom bar', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Layout ===================== -->
        <li>
            <div class="uk-alert-primary" uk-alert>
                <p><?php _e('These fields only apply while "Select footer" in the general settings is set to "Theme Default". A footer built with the footer builder keeps its own layout.', 'samyar'); ?></p>
            </div>
            <?php
            kp_card_open(__('Footer layout', 'samyar'));
            kp_select('footer-mode', [
                'legacy' => __('Classic (widgets only, unchanged from previous versions)', 'samyar'),
                'modern' => __('Modern (the redesigned store footer below)', 'samyar'),
            ], $footer_mode, __('Footer layout', 'samyar'),
                __('Existing sites keep the classic footer after an update. Switch to modern when you are ready.', 'samyar'));
            kp_card_close();

            kp_card_open(__('Appearance', 'samyar'));
            kp_select('footer-theme', [
                'dark'  => __('Dark', 'samyar'),
                'light' => __('Light', 'samyar'),
            ], $footer_theme, __('Colour scheme', 'samyar'), '', ['depends' => 'footer-mode:modern']);

            kp_row_open(__('Accent colour', 'samyar'), __('Leave it untouched to follow the site primary colour.', 'samyar'),
                ['for' => 'samyar-footer-accent', 'depends' => 'footer-mode:modern']);
            ?>
            <input type="color" class="uk-input" style="width:80px;padding:3px" id="samyar-footer-accent" name="footer-accent"
                   value="<?php echo esc_attr(kando_get_option('footer-accent', '')); ?>">
            <?php
            kp_row_close();

            kp_select('footer-columns', [2 => '2', 3 => '3', 4 => '4'], (string) $footer_columns,
                __('Columns in the main band', 'samyar'), '', ['depends' => 'footer-mode:modern']);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) Top bar & brand ===================== -->
        <li>
            <?php
            kp_card_open(__('Top bar', 'samyar'));
            kp_switch('footer-topbar', 1, __('Show the support bar above the columns', 'samyar'));
            kp_text('footer-topbar-text', kando_get_option('footer-topbar-text', ''),
                __('Support message', 'samyar'), '', 'samyar-footer-topbar-text',
                ['rtl' => true, 'depends' => 'footer-topbar:1',
                 'placeholder' => __('Need help placing an order? Our support team answers around the clock.', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Brand column', 'samyar'));
            kp_switch('footer-brand', 1, __('Show the logo, description and contacts', 'samyar'));
            $kp_footer_image('footer-brand-logo', __('Footer logo (empty = site logo)', 'samyar'), ['depends' => 'footer-brand:1']);
            kp_textarea('footer-about', kando_get_option('footer-about', ''),
                __('About the store', 'samyar'), '', 'samyar-footer-about', 3,
                ['rtl' => true, 'depends' => 'footer-brand:1',
                 'placeholder' => __('Kandopanel is a social media services panel: order, track and refill your campaigns from one dashboard.', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Contacts', 'samyar'));
            kp_switch('footer-social', 1, __('Show social icons', 'samyar'),
                __('Icons use the social links from the general settings; a network with an empty link is not displayed.', 'samyar'));
            kp_text('footer-phone', kando_get_option('footer-phone', ''), __('Phone', 'samyar'),
                __('Empty = the support phone from the general settings.', 'samyar'), 'samyar-footer-phone');
            kp_text('footer-email', kando_get_option('footer-email', ''), __('Email', 'samyar'), '', 'samyar-footer-email');
            kp_textarea('footer-address', kando_get_option('footer-address', ''), __('Address', 'samyar'),
                __('If left empty, it is not displayed.', 'samyar'), 'samyar-footer-address', 2, ['rtl' => true]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Links & services ===================== -->
        <li>
            <?php
            kp_card_open(__('Link columns', 'samyar'),
                __('Pick a menu for each column, or leave it empty and assign a menu to the "Footer column" locations under Appearance → Menus.', 'samyar'));
            kp_card_close();

            for ($i = 1; $i <= 3; $i++) {
                $column_menu = (int) kando_get_option('footer-menu-' . $i, 0);
                /* translators: %d: footer link column number. */
                kp_card_open(sprintf(__('Column %d', 'samyar'), $i));
                kp_text('footer-menu-' . $i . '-title', kando_get_option('footer-menu-' . $i . '-title', ''),
                    __('Column title', 'samyar'), '', 'samyar-footer-menu-' . $i . '-title', ['rtl' => true]);
                kp_select('footer-menu-' . $i, $kp_menu_choices(__('No menu (use the theme location)', 'samyar')),
                    (string) $column_menu, __('Menu', 'samyar'));
                kp_card_close();
            }

            kp_card_open(__('Services', 'samyar'));
            kp_switch('footer-services', 1, __('Show popular services', 'samyar'));
            kp_number('footer-services-count', kando_get_option('footer-services-count', 6),
                __('Number of services', 'samyar'), '', 'samyar-footer-services-count',
                ['min' => 1, 'max' => 12], ['depends' => 'footer-services:1', 'unit' => __('items', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Widget column', 'samyar'));
            kp_switch('footer-widgets', 1, __('Show the widget column (Footer and Footer 2 side areas)', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 4) Trust & bottom bar ===================== -->
        <li>
            <?php
            kp_card_open(__('Trust badges', 'samyar'));
            kp_switch('footer-trust', 1, __('Show trust badges', 'samyar'),
                __('Rows without an image are not displayed.', 'samyar'));
            kp_card_close();

            for ($i = 1; $i <= 3; $i++) {
                echo '<div data-kp-depends="footer-trust:1">';
                /* translators: %d: trust badge number. */
                kp_card_open(sprintf(__('Badge %d', 'samyar'), $i));
                /* translators: %d: trust badge number. */
                $kp_footer_image('footer-trust-' . $i . '-image', sprintf(__('Badge %d image', 'samyar'), $i));
                kp_text('footer-trust-' . $i . '-title', kando_get_option('footer-trust-' . $i . '-title', ''),
                    __('Title', 'samyar'), '', 'samyar-footer-trust-' . $i . '-title', ['rtl' => true]);
                kp_text('footer-trust-' . $i . '-url', kando_get_option('footer-trust-' . $i . '-url', ''),
                    __('Verification link', 'samyar'), '', 'samyar-footer-trust-' . $i . '-url', ['placeholder' => 'https://']);
                kp_card_close();
                echo '</div>';
            }

            kp_card_open(__('Bottom bar', 'samyar'));
            kp_textarea('footer-copyright', kando_get_option('footer-copyright', ''), __('Copyright text', 'samyar'),
                __('If left empty, the copyright text from the general settings is used.', 'samyar'),
                'samyar-footer-copyright', 2, ['rtl' => true]);
            kp_select('footer-legal-menu', $kp_menu_choices(__('None', 'samyar')),
                (string) (int) kando_get_option('footer-legal-menu', 0), __('Legal links menu', 'samyar'));
            kp_switch('footer-totop', 1, __('Show the back to top button', 'samyar'));
            kp_card_close();
            ?>
        </li>

    </ul>
</div>
