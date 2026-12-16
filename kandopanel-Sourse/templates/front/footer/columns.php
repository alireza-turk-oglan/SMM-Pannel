<?php
/**
 * Footer columns: brand, configured menus, popular services and the legacy widget areas.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_footer_columns    = kando_footer_columns_config();
$kando_footer_count      = max( 1, count( $kando_footer_columns ) );
$kando_footer_grid       = min( kando_footer_columns(), $kando_footer_count );
$kando_footer_topbar     = kando_footer_topbar();
$kando_footer_contacts   = kando_footer_contacts();
$kando_footer_brand      = kando_footer_brand();
$kando_footer_socials    = kando_footer_socials();
$kando_footer_services   = kando_footer_services();
$kando_footer_default    = kando_footer_default_links();
?>
<div class="kando-footer-main">
    <div class="wrapper">
        <div class="kando-footer-cols<?php echo 1 === $kando_footer_count ? ' is-single' : ''; ?>" style="--kando-footer-cols: <?php echo (int) $kando_footer_grid; ?>;">
			<?php
			foreach ( $kando_footer_columns as $kando_footer_column ) :
				$kando_footer_type = $kando_footer_column['type'];
				?>
				<?php if ( 'brand' === $kando_footer_type ) : ?>
                    <div class="kando-footer-col kando-footer-col-brand">
						<?php if ( '' !== $kando_footer_brand['logo'] ) : ?>
                            <img class="kando-footer-logo" src="<?php echo esc_url( $kando_footer_brand['logo'] ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
						<?php else : ?>
                            <span class="kando-footer-logo-text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
						<?php endif; ?>

                        <p class="kando-footer-about"><?php echo esc_html( $kando_footer_brand['text'] ); ?></p>

						<?php if ( $kando_footer_socials ) : ?>
                            <div class="kando-footer-socials">
								<?php foreach ( $kando_footer_socials as $kando_footer_social ) : ?>
                                    <a href="<?php echo esc_url( $kando_footer_social['url'] ); ?>" class="<?php echo esc_attr( $kando_footer_social['icon'] ); ?>"
                                       aria-label="<?php echo esc_attr( $kando_footer_social['label'] ); ?>" target="_blank" rel="nofollow external noopener"></a>
								<?php endforeach; ?>
                            </div>
						<?php endif; ?>

                        <ul class="kando-footer-contacts">
							<?php
							// تلفن وقتی نوار پشتیبانی نمایش داده می‌شود تکرار نشود.
							if ( ! $kando_footer_topbar && '' !== $kando_footer_contacts['phone'] ) :
								?>
                                <li>
                                    <i class="fal fa-phone-alt" aria-hidden="true"></i>
                                    <a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $kando_footer_contacts['phone'] ) ); ?>" dir="ltr"><?php echo esc_html( $kando_footer_contacts['phone'] ); ?></a>
                                </li>
							<?php endif; ?>
							<?php if ( '' !== $kando_footer_contacts['email'] ) : ?>
                                <li>
                                    <i class="fal fa-envelope" aria-hidden="true"></i>
                                    <a href="<?php echo esc_url( 'mailto:' . $kando_footer_contacts['email'] ); ?>" dir="ltr"><?php echo esc_html( $kando_footer_contacts['email'] ); ?></a>
                                </li>
							<?php endif; ?>
							<?php if ( '' !== $kando_footer_contacts['address'] ) : ?>
                                <li>
                                    <i class="fal fa-map-marker-alt" aria-hidden="true"></i>
                                    <span><?php echo esc_html( $kando_footer_contacts['address'] ); ?></span>
                                </li>
							<?php endif; ?>
                        </ul>
                    </div>
					<?php
					continue;
				endif;
				?>
				<?php if ( 'menu' === $kando_footer_type ) : ?>
                    <nav class="kando-footer-col kando-footer-col-menu" aria-label="<?php echo esc_attr( $kando_footer_column['data']['title'] ); ?>">
						<?php if ( '' !== $kando_footer_column['data']['title'] ) : ?>
                            <h3 class="kando-footer-title"><?php echo esc_html( $kando_footer_column['data']['title'] ); ?></h3>
						<?php endif; ?>
						<?php kando_footer_print_menu( $kando_footer_column['data'] ); ?>
                    </nav>
					<?php
					continue;
				endif;
				?>
				<?php if ( 'services' === $kando_footer_type ) : ?>
                    <nav class="kando-footer-col kando-footer-col-services" aria-label="<?php echo esc_attr( kando_footer_option( 'services-title', __( 'Popular services', SAMYAR_TEXT_DOMAIN ) ) ); ?>">
                        <h3 class="kando-footer-title"><?php echo esc_html( kando_footer_option( 'services-title', __( 'Popular services', SAMYAR_TEXT_DOMAIN ) ) ); ?></h3>
                        <ul class="kando-footer-list">
							<?php foreach ( $kando_footer_services as $kando_footer_service ) : ?>
                                <li><a href="<?php echo esc_url( $kando_footer_service['url'] ); ?>"><?php echo esc_html( $kando_footer_service['title'] ); ?></a></li>
							<?php endforeach; ?>
                        </ul>
                        <a class="kando-footer-more" href="<?php echo esc_url( kando_home_services_page_url() ); ?>"><?php _e( 'See all services', SAMYAR_TEXT_DOMAIN ); ?></a>
                    </nav>
					<?php
					continue;
				endif;
				?>
				<?php if ( 'widgets' === $kando_footer_type ) : ?>
                    <div class="kando-footer-col kando-footer-col-widgets">
						<?php
						if ( is_active_sidebar( 'footer_1' ) ) {
							dynamic_sidebar( 'footer_1' );
						}
						if ( is_active_sidebar( 'footer_2' ) ) {
							dynamic_sidebar( 'footer_2' );
						}
						?>
                    </div>
					<?php
					continue;
				endif;
				?>
				<?php if ( 'default' === $kando_footer_type ) : ?>
                    <nav class="kando-footer-col kando-footer-col-menu" aria-label="<?php echo esc_attr( __( 'Quick links', SAMYAR_TEXT_DOMAIN ) ); ?>">
                        <h3 class="kando-footer-title"><?php _e( 'Quick links', SAMYAR_TEXT_DOMAIN ); ?></h3>
                        <ul class="kando-footer-list">
							<?php foreach ( $kando_footer_default as $kando_footer_link ) : ?>
                                <li><a href="<?php echo esc_url( $kando_footer_link['url'] ); ?>"><?php echo esc_html( $kando_footer_link['title'] ); ?></a></li>
							<?php endforeach; ?>
                        </ul>
                    </nav>
				<?php endif; ?>
			<?php endforeach; ?>
        </div>
    </div>
</div>
