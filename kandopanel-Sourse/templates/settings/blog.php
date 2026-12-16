<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';
?>
<div class="samyar-settings-area samyar-settings-blog kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="file-text"></span></span>
        <strong><?php echo esc_html__('Blog Settings', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php
        kp_card_open(__('Single post', 'samyar'));
        kp_switch('enable-header-blog', 1, __('Enable Header blog in single page', 'samyar'));
        kp_switch('blog-mobile-share-bar', 0,
                __('Show share and like bar on mobile', 'samyar'),
                __('Shows the fixed bar at the bottom of single posts on mobile (like, comments and share buttons). Off by default.', 'samyar'));
        kp_switch('blog-desktop-share-bar', 1,
                __('Show share and like bar on desktop', 'samyar'),
                __('Shows the share, like and comment column beside the text of single posts on desktop. On by default.', 'samyar'));
        kp_card_close();
        ?>
    </div>

</div>
