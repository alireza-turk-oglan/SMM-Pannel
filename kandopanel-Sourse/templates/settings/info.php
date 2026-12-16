<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';
?>
<div class="samyar-settings-area samyar-settings-info kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="info"></span></span>
        <strong><?php echo esc_html__('Information and plugins', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php kp_card_open(__('About', 'samyar')); ?>
        <div class="samyar-theme-info uk-text-center kp-block">
            <img class="samyar-logo" src="<?php echo esc_url(SAMYAR_DIR_IMG . '/icon/cando.webp'); ?>" alt="logo" width="80" height="80">
            <h3 class="samyar-theme-name">
                <a href="<?php echo esc_url(SAMYAR_THEME_URI); ?>" target="_blank" rel="noopener noreferrer"><?php echo __( SAMYAR_THEME_NAME , SAMYAR_TEXT_DOMAIN ); ?></a>
            </h3>
            <div class="samyar-version"><?php echo esc_html__('Version: ', 'samyar') . esc_html(SAMYAR_THEME_VER); ?></div>
            <div class="samyar-developer">
                <?php echo esc_html__('By:', 'samyar'); ?>
                <a href="<?php echo esc_url(SAMYAR_THEME_AUTHOR_URI); ?>" target="_blank" rel="noopener noreferrer"><?php echo __( SAMYAR_THEME_AUTHOR, SAMYAR_TEXT_DOMAIN ); ?></a>
            </div>
        </div>
        <?php
        kp_card_close();

        // "Visit our other products" is not shown: its content is disabled (the controller call below is commented out).
        // echo ( new productsController( SAMYAR_TEXT_DOMAIN ) )->render_html();
        ?>
    </div>

</div>
