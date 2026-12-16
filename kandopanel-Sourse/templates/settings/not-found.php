<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- مقدارهای فعلی (همان پیش‌فرض‌های قبلی) ----------
$notfound_image = kando_get_option('notfound-image', '');
if (!empty($notfound_image) && is_numeric($notfound_image)) {
    $notfound_image = wp_get_attachment_url($notfound_image);
}
$notfound_links_mode = kando_get_option('notfound-links-mode', 'default');
?>
<div class="samyar-settings-area samyar-settings-not-found kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="warning"></span></span>
        <strong><?php _e('404 Page Settings', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('Page content', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Buttons', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Quick links', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Page content ===================== -->
        <li>
            <?php
            kp_card_open(__('Page content', 'samyar'));
            kp_text('notfound-title', kando_get_option('notfound-title', ''), __('Title', 'samyar'), '',
                'samyar-notfound-title', ['rtl' => true, 'placeholder' => __('Oops! Page not found', 'samyar')]);
            kp_textarea('notfound-desc', kando_get_option('notfound-desc', ''), __('Description', 'samyar'),
                __('If left empty, the default text is displayed.', 'samyar'), 'samyar-notfound-desc', 3, ['rtl' => true]);
            kp_row_open(__('Primary color', 'samyar'), '', ['for' => 'samyar-notfound-color']);
            ?>
            <input type="color" class="uk-input" style="width:80px;padding:3px" id="samyar-notfound-color" name="notfound-color"
                   value="<?php echo esc_attr(kando_get_option('notfound-color', '#8756ff')); ?>">
            <?php
            kp_row_close();
            kp_upload('notfound-image', $notfound_image, __('Custom image (instead of the 404 number)', 'samyar'), 'samyar-notfound-image');
            kp_switch('notfound-search', 1, __('Show search box', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) Buttons ===================== -->
        <li>
            <?php
            kp_card_open(__('Primary button', 'samyar'));
            kp_text('notfound-btn1-text', kando_get_option('notfound-btn1-text', ''), __('Primary button - text', 'samyar'), '',
                'samyar-notfound-btn1-text', ['rtl' => true, 'placeholder' => __('Back to home page', 'samyar')]);
            kp_text('notfound-btn1-url', kando_get_option('notfound-btn1-url', ''), __('Primary button - link', 'samyar'), '',
                'samyar-notfound-btn1-url', ['placeholder' => __('Empty = site home page', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Secondary button', 'samyar'),
                __('If the text or link of the secondary button is empty, it is not displayed.', 'samyar'));
            kp_text('notfound-btn2-text', kando_get_option('notfound-btn2-text', ''), __('Secondary button - text', 'samyar'), '',
                'samyar-notfound-btn2-text', ['rtl' => true]);
            kp_text('notfound-btn2-url', kando_get_option('notfound-btn2-url', ''), __('Secondary button - link', 'samyar'), '',
                'samyar-notfound-btn2-url');
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Quick links ===================== -->
        <li>
            <?php
            kp_card_open(__('Quick links', 'samyar'));
            kp_switch('notfound-links-show', 1, __('Show quick links', 'samyar'));
            kp_select('notfound-links-mode', [
                'default' => __('Default (Home, Dashboard, Blog)', 'samyar'),
                'custom'  => __('Custom (from the fields below)', 'samyar'),
            ], $notfound_links_mode, __('Links type', 'samyar'), '', ['depends' => 'notfound-links-show:1']);
            kp_card_close();

            kp_card_open(__('Custom links', 'samyar'),
                __('The fields below are used only when "Links type" is set to "Custom". Rows with an empty title or link are not displayed.', 'samyar'));
            for ($i = 1; $i <= 4; $i++) {
                /* translators: %d: custom link number. */
                kp_row_open(sprintf(__('Link %d', 'samyar'), $i), '', ['stack' => true, 'depends' => 'notfound-links-mode:custom']);
                ?>
                <div uk-grid class="uk-grid-small">
                    <div class="uk-width-1-3@s">
                        <input type="text" class="uk-input" name="notfound-link-<?php echo $i; ?>-title" placeholder="<?php echo esc_attr__('Title', 'samyar'); ?>"
                               value="<?php echo esc_attr(kando_get_option("notfound-link-{$i}-title", '')); ?>">
                    </div>
                    <div class="uk-width-2-3@s">
                        <input type="text" class="uk-input" dir="ltr" name="notfound-link-<?php echo $i; ?>-url" placeholder="https://"
                               value="<?php echo esc_attr(kando_get_option("notfound-link-{$i}-url", '')); ?>">
                    </div>
                </div>
                <?php
                kp_row_close();
            }
            kp_card_close();
            ?>
        </li>

    </ul>
</div>
