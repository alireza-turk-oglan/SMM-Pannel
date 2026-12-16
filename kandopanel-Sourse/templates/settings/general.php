<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- current values (same defaults as before) ----------
$site_favicon = kando_get_option('site-favicon', SAMYAR_DIR_IMG . '/logo128.png');
if (isset($site_favicon) && !empty($site_favicon) && is_numeric($site_favicon)) {
    $site_favicon = kando_get_option('site-favicon');
    $site_favicon = wp_get_attachment_url($site_favicon);
}

$site_logo = kando_get_option('site-logo', SAMYAR_DIR_IMG . '/logo128.png');
if (isset($site_logo) && !empty($site_logo) && is_numeric($site_logo)) {
    $site_logo = kando_get_option('site-logo');
    $site_logo = wp_get_attachment_url($site_logo);
}

$site_mobile_logo = kando_get_option('site-mobile-logo', SAMYAR_DIR_IMG . '/logo128.png');
if (isset($site_mobile_logo) && !empty($site_mobile_logo) && is_numeric($site_mobile_logo)) {
    $site_mobile_logo = kando_get_option('site-mobile-logo');
    $site_mobile_logo = wp_get_attachment_url($site_mobile_logo);
}

$kando_font = strtolower((string) kando_get_option('font', 'iransans'));
$kando_font_heading = strtolower((string) kando_get_option('font-heading', 'iransans'));

$samyar_header = kando_get_option('samyar-header', 0);
$headers       = (array) kando_get_header_list();

$samyar_footer = kando_get_option('samyar-footer', 0);
$footers       = (array) kando_get_footer_list();

// Built-in homepage sections. None of these keys are registered in sanitize_rules, because
// that function drops empty values, which stopped a switched-off toggle or a cleared text
// from being saved.
$kando_home_labels   = kando_home_section_labels();
$kando_home_headings = kando_home_default_headings();
?>
<div class="samyar-settings-area samyar-settings-general kp-searchable samyar-active">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="settings"></span></span>
        <strong><?php _e("General", 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr(__('Search in these settings...', 'samyar')); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html(__('No setting found.', 'samyar')); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html(__('Site identity', 'samyar')); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Header & footer', 'samyar')); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Homepage', 'samyar')); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('System behavior', 'samyar')); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Site identity ===================== -->
        <li>
            <?php
            kp_card_open(__('Logos & font', 'samyar'));
            kp_switch('enable-site-title', 1,
                __("Enable site title in header (next to logo)", 'samyar'));
            kp_upload('site-favicon', $site_favicon, __("Favicon", 'samyar'), 'samyar-site-favicon');
            kp_upload('site-logo', $site_logo, __("Site logo", 'samyar'), 'samyar-site-logo');
            kp_upload('site-mobile-logo', $site_mobile_logo, __("Mobile logo", 'samyar'), 'samyar-site-mobile-logo');
            $kando_font_labels = wp_list_pluck(kando_font_registry(), 'label');
            kp_select('font', $kando_font_labels, $kando_font, __('Body font', 'samyar'));
            kp_select('font-heading', $kando_font_labels, $kando_font_heading, __('Heading font', 'samyar'));
            kp_card_close();

            $kp_render_custom_font = function ($key, $name, $type, $regular, $bold, $digits) {
                $url_r = (is_numeric($regular) && $regular) ? (string) wp_get_attachment_url((int) $regular) : '';
                $url_b = (is_numeric($bold) && $bold) ? (string) wp_get_attachment_url((int) $bold) : '';
                $p     = 'kando-custom-fonts[' . $key . ']';

                kp_card_open($name !== '' ? $name : kp_t('New font', 'فونت جدید'), '', 'samyar-item kp-collapsible kp-collapsed', kp_collapse_header_extra());
                kp_text($p . '[name]', $name, kp_t('Font name', 'نام فونت'), '', 'kp-cf-name-' . $key, ['rtl' => true]);
                kp_select($p . '[type]', [
                        'variable' => kp_t('Variable font (one file, all weights)', 'فونت variable (یک فایل، همهٔ وزن‌ها)'),
                        'static'   => kp_t('Static font (Regular + optional Bold)', 'فونت معمولی (Regular و در صورت نیاز Bold)'),
                ], (string) $type, kp_t('Font type', 'نوع فونت'));
                kp_upload($p . '[regular]', $url_r, kp_t('Font file (woff2 recommended)', 'فایل فونت (woff2 پیشنهاد می‌شود)'), 'kp-cf-r-' . $key, '', ['hidden_value' => $regular]);
                kp_upload($p . '[bold]', $url_b, kp_t('Bold file (static fonts only, optional)', 'فایل Bold (فقط فونت معمولی، اختیاری)'), 'kp-cf-b-' . $key, '', ['hidden_value' => $bold]);
                kp_select($p . '[digits]', [
                        'none'   => kp_t('No, digits stay Latin', 'خیر، اعداد لاتین می‌مانند'),
                        'ss02'   => kp_t('Yes, with the ss02 feature (like IRANSansX)', 'بله، با ویژگی ss02 (مثل ایران‌سنس X)'),
                        'native' => kp_t('Yes, the font itself draws Latin digits as Persian (FaNum)', 'بله، خود فونت اعداد را فارسی می‌کشد (FaNum)'),
                ], (string) $digits, kp_t('Persian digits support', 'پشتیبانی از اعداد فارسی'));
                kp_card_close();
            };

            kp_card_open(
                    kp_t('Custom fonts', 'فونت‌های دلخواه'),
                    kp_t('Add your own font. After saving and refreshing this page, it appears in the font lists above.', 'فونت دلخواهت را اضافه کن. بعد از ذخیره و رفرش این صفحه، در لیست‌های فونت بالا نمایش داده می‌شود.')
            );
            ?>
            <div class="samyar-itemm kp-repeater">
                <input type="hidden" name="kando-custom-fonts[_keep]" value="1">
                <?php
                $kando_custom_fonts = kando_get_option('kando-custom-fonts', []);
                foreach ((array) $kando_custom_fonts as $key => $font) {
                    if (!is_array($font)) {
                        continue;
                    }
                    $kp_render_custom_font(
                            $key,
                            $font['name'] ?? '',
                            $font['type'] ?? 'variable',
                            $font['regular'] ?? '',
                            $font['bold'] ?? '',
                            $font['digits'] ?? 'none'
                    );
                }
                ?>
                <p class="kp-repeater-empty"><?php echo esc_html(kp_t('No custom fonts yet. Use the New font button below.', 'هنوز فونت دلخواهی اضافه نشده. با دکمهٔ «فونت جدید» پایین اضافه کن.')); ?></p>
                <a href="#" class="samyar-new-custom-font uk-button uk-button-default uk-button-small"><?php echo esc_html(kp_t('New font', 'فونت جدید')); ?></a>
            </div>
            <?php
            kp_card_close();

            ob_start();
            $kp_render_custom_font('__KEY__', '', 'variable', '', '', 'none');
            $kp_custom_font_template = ob_get_clean();
            ?>
            <template id="kp-custom-font-template"><?php echo $kp_custom_font_template; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped helpers ?></template>
            <script>
                jQuery(document).ready(function ($) {
                    $(document).on('click', '.samyar-new-custom-font', function (e) {
                        e.preventDefault();
                        var key = Math.floor(Math.random() * 1000000000);
                        var html = $('#kp-custom-font-template').html().split('__KEY__').join(key);
                        $(this).before(html);
                        $(this).prev().removeClass('kp-collapsed').find('input[name]').first().trigger('input');
                    });
                });
            </script>
            <?php

            kp_card_open(__("Site social networks", 'samyar'));
            kp_text('instagram-url', kando_get_option('instagram-url', ""), __("Instagram", 'samyar'), '', 'samyar-instagram-url');
            kp_text('telegram-url', kando_get_option('telegram-url', ""), __("Telegram", 'samyar'), '', 'samyar-telegram-url');
            kp_text('twitter-url', kando_get_option('twitter-url', ""), __("Twitter", 'samyar'), '', 'samyar-twitter-url');
            kp_text('linkedin-url', kando_get_option('linkedin-url', ""), __("LinkedIn", 'samyar'), '', 'samyar-linkedin-url');
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) Header & footer ===================== -->
        <li>
            <?php
            kp_card_open(__('Header & footer templates', 'samyar'));
            kp_select('samyar-header', $headers, $samyar_header,
                __("Select header (headers created with header builder)", 'samyar'));
            kp_select('samyar-footer', $footers, $samyar_footer,
                __("Select footer (footers created with footer builder)", 'samyar'));
            kp_text('copyright', kando_get_option('copyright', "تمامی حقوق مادی و معنوی این وبسایت متعلق به <a href=\"http://127.0.0.1/kandopanel\" data-wpel-link=\"internal\">کندو پنل</a> می باشد و هر گونه کپی برداری پیگرد قانونی دارد."),
                __("Copyright text", 'samyar'), '', 'samyar-copyright', ['rtl' => true]);
            kp_card_close();

            kp_card_open(__('Mobile menu', 'samyar'));
            kp_switch('enable-mobile-menu', 1,
                __("Enable mobile-specific user menu", 'samyar'));

            $kpm_colors = [
                'mobile-menu-accent' => ['#1e2f9d', __('Active / hover color', 'samyar')],
                'mobile-menu-bg'     => ['#ffffff', __('Menu background color', 'samyar')],
                'mobile-menu-text'   => ['#8a8fa3', __('Inactive icon color', 'samyar')],
            ];
            foreach ($kpm_colors as $kpm_name => $kpm_def) {
                $kpm_val = sanitize_hex_color((string) kando_get_option($kpm_name, $kpm_def[0])) ?: $kpm_def[0];
                kp_row_open($kpm_def[1], '', ['for' => 'kp-in-' . $kpm_name]);
                echo '<input type="color" id="kp-in-' . esc_attr($kpm_name) . '" name="' . esc_attr($kpm_name) . '" value="' . esc_attr($kpm_val) . '">';
                kp_row_close();
            }

            kp_number('mobile-menu-radius', kando_get_option('mobile-menu-radius', 22),
                __('Corner roundness', 'samyar'), '', '', ['min' => 8, 'max' => 34], ['unit' => 'px']);
            kp_number('mobile-menu-gap', kando_get_option('mobile-menu-gap', 14),
                __('Distance from screen edges', 'samyar'), '', '', ['min' => 6, 'max' => 24], ['unit' => 'px']);
            kp_number('mobile-menu-slots', kando_get_option('mobile-menu-slots', 5),
                    __('Max items in the bar (the rest go to "More")', 'samyar'), '', '', ['min' => 3, 'max' => 5]);
            kp_switch('mobile-menu-labels', 1,
                __('Show title under icons', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Homepage ===================== -->
        <li>
            <?php
            kp_card_open(__('Default homepage text', 'samyar'));
            kp_text('index-title', kando_get_option('index-title', ''),
                __("Title on the default template homepage", 'samyar'), '', 'samyar-index-title',
                ['rtl' => true, 'placeholder' => __('Grow your social accounts, one order at a time', 'samyar')]);
            kp_text('index-content', kando_get_option('index-content', ''),
                __("Description on the default template homepage", 'samyar'),
                __("If left empty, the translated default text is displayed.", 'samyar'), 'samyar-index-content',
                ['rtl' => true, 'placeholder' => __('Instant delivery for likes, followers and views across every major network. Pay with your wallet balance, track every order in real time and get a refill whenever a delivery falls short.', 'samyar')]);
            kp_card_close();

            kp_card_open(__("Homepage sections", 'samyar'));
            kp_switch('home-enable-all', 1,
                __("Show the built-in homepage sections", 'samyar'),
                __("They only replace a front page that has no content of its own and is not built with Elementor.", 'samyar'));
            foreach ($kando_home_labels as $kando_home_key => $kando_home_label) {
                kp_switch('home-enable-' . $kando_home_key, ('order' === $kando_home_key ? 0 : 1), $kando_home_label, '',
                    ['depends' => 'home-enable-all:1']);
            }
            kp_select('home-popular-layout', [
                '0' => __("Cards", 'samyar'),
                '1' => __("Table", 'samyar'),
            ], (int) kando_get_option('home-popular-layout', 0),
                __("Popular services layout", 'samyar'), '',
                ['depends' => 'home-enable-popular:1']);
            kp_select('home-order-type', [
                'quick'  => __('Quick order form', 'samyar'),
                'wizard' => __('3-step order form', 'samyar'),
            ], kando_get_option('home-order-type', 'quick'),
                __('Order form type', 'samyar'),
                __('Shortcode used in the order form section: [send_order_form] or [send_order_wizard].', 'samyar'),
                ['depends' => 'home-enable-order:1']);
            kp_card_close();

            kp_card_open(__('Hero section', 'samyar'));

            kp_text('home-hero-eyebrow', kando_get_option('home-hero-eyebrow', __('Social media services panel', 'samyar')),
                __("Small line above the homepage title", 'samyar'), '', 'samyar-home-hero-eyebrow',
                ['rtl' => true]);
            kp_switch('home-enable-hero-badge', 1,
                __("Show the highlights card in the hero", 'samyar'));
            kp_card_close();

            kp_card_open(__("Number of items", 'samyar'));
            kp_number('home-popular-count', kando_get_option('home-popular-count', ''),
                __("Popular services", 'samyar'), '', '',
                ['min' => 0, 'max' => 30, 'placeholder' => '6'],
                ['depends' => 'home-enable-popular:1', 'unit' => __('items', 'samyar')]);
            kp_number('home-platform-count', kando_get_option('home-platform-count', ''),
                __("Platforms", 'samyar'), '', '',
                ['min' => 0, 'max' => 30, 'placeholder' => '8'],
                ['depends' => 'home-enable-platforms:1', 'unit' => __('items', 'samyar')]);
            kp_number('home-posts-count', kando_get_option('home-posts-count', ''),
                __("Latest articles", 'samyar'), '', '',
                ['min' => 0, 'max' => 30, 'placeholder' => '3'],
                ['depends' => 'home-enable-posts:1', 'unit' => __('items', 'samyar')]);
            kp_card_close();

            kp_card_open(__('FAQ section', 'samyar'));
            kp_textarea('home-faq', kando_get_option('home-faq', ''),
                __("Questions and answers", 'samyar'),
                __("One question per line, written as: question :: answer. Leave empty to hide the section.", 'samyar'),
                'samyar-home-faq', 6,
                ['rtl' => true, 'depends' => 'home-enable-faq:1',
                 'placeholder' => __('How long does an order take? :: Most orders start within a few minutes.', 'samyar')]);
            kp_card_close();
            ?>

            <details class="kp-advanced">
                <summary><?php echo esc_html(__('Advanced: section headings', 'samyar')); ?></summary>
                <p class="uk-text-meta"><?php echo esc_html(__("If left empty, the translated default text is displayed.", 'samyar')); ?></p>
                <?php
                foreach ($kando_home_labels as $kando_home_key => $kando_home_label) {
                    if (!isset($kando_home_headings[$kando_home_key])) {
                        continue;
                    }
                    $kando_home_head = $kando_home_headings[$kando_home_key];
                    kp_card_open($kando_home_label);
                    kp_text('home-title-' . $kando_home_key, kando_get_option('home-title-' . $kando_home_key, ''),
                        __('Title', 'samyar'), '', '',
                        ['rtl' => true, 'placeholder' => $kando_home_head['title']]);
                    kp_text('home-sub-' . $kando_home_key, kando_get_option('home-sub-' . $kando_home_key, ''),
                        __('Subtitle', 'samyar'), '', '',
                        ['rtl' => true, 'placeholder' => $kando_home_head['sub']]);
                    kp_card_close();
                }
                ?>
            </details>
        </li>

        <!-- ===================== 4) System behavior ===================== -->
        <li>
            <?php
            kp_card_open(__('Dates & uploads', 'samyar'));
            kp_switch('enable-jalali-date', 1,
                __("Enable Jalali date converter (convert all dates to Jalali)", 'samyar'));
            kp_switch('enable-upload-wp-media', 0,
                __("Enable uploading attachments to WordPress media", 'samyar'),
                __("By default, media files (images and ticket attachments) are uploaded to a specific folder designated for the theme. However, by enabling this option, you can have them added to the WordPress media library for easier management. If you are unsure about this, leave it disabled.", 'samyar'));
            kp_card_close();

            kp_card_open(__('Add funds page', 'samyar'));
            kp_switch('enable-transaction-list', 1,
                __('Show transaction history under add funds', 'samyar'),
                __("Enable display of transaction history below the add funds box (if enabled, users can view their recent add funds transactions directly below the add funds section)", 'samyar'));
            kp_card_close();
            ?>

            <?php
            kp_card_open(__('API link', 'samyar'));
            kp_text('url-api-slug', kando_get_option('url-api-slug', "kando"),
                __("Prefix in your site's API link", 'samyar'),
                __("This term will be included in your API link, for example: yoursite.ir/<b>kando</b>/api/v1", 'samyar'),
                'samyar-url-api-slug', ['prefix' => preg_replace('#^https?://#', '', home_url('/')), 'unit' => '/api/v1', 'group_ltr' => true]);
            ?>
            <div class="uk-alert-danger" uk-alert>
                <p><b><?php _e("Note", 'samyar'); ?></b>: <?php echo wp_kses_post(__("After changing this term, go to the WordPress dashboard and navigate to <b>Settings->Permalinks</b>. Without making any changes, click the save button to regenerate the new link. (If you don't do this, the Elementor page builder will encounter issues.)", 'samyar')); ?></p>
            </div>
            <?php kp_card_close(); ?>
        </li>

    </ul>
</div>
