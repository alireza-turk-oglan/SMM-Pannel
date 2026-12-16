<?php
/**
 * Section: platforms (categories that currently have orderable services).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_categories = kando_home_categories( kando_get_option( 'home-platform-count', 8 ) );
if ( empty( $kando_categories ) ) {
	return;
}
?>
<section class="kando-home-section kando-home-platforms">
    <div class="wrapper">
		<?php kando_home_section_head( 'platforms' ); ?>
        <div class="kando-home-grid kando-home-grid-4">
			<?php foreach ( $kando_categories as $kando_category ) : ?>
                <a class="kando-home-tile" href="<?php echo esc_url( $kando_category['url'] ); ?>">
					<?php if ( '' !== $kando_category['icon'] ) : ?>
                        <span class="kando-home-tile-icon"><?php echo kando_render_icon( $kando_category['icon'], '1em' ); ?></span>
					<?php endif; ?>
                    <span class="kando-home-tile-name"><?php echo esc_html( $kando_category['name'] ); ?></span>
                    <span class="kando-home-tile-count"><i class="fas fa-list"></i> <?php echo esc_html( number_format_i18n( $kando_category['count'] ) ); ?></span>
                </a>
			<?php endforeach; ?>
        </div>
        <div class="kando-home-more">
            <a class="button button-light" href="<?php echo esc_url( kando_home_services_page_url() ); ?>"><?php _e( 'See the full catalogue', SAMYAR_TEXT_DOMAIN ); ?></a>
        </div>
    </div>
</section>
