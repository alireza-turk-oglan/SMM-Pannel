<?php
/**
 * Section: bestselling services with the price the visitor would actually pay.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_services = kando_home_popular_services( kando_get_option( 'home-popular-count', 6 ) );
if ( empty( $kando_services ) ) {
	return;
}

$kando_is_rtl          = is_rtl();
$kando_logged_in       = is_user_logged_in();
$kando_guest_can_order = $kando_logged_in || kando_home_order_allowed_for_guest();
$kando_view            = (int) kando_get_option( 'home-popular-layout', 0 );
?>
<section class="kando-home-section kando-home-popular<?php echo 1 === $kando_view ? ' kando-home-popular-table' : ''; ?>">
    <div class="wrapper">
		<?php kando_home_section_head( 'popular' ); ?>

		<?php if ( 1 === $kando_view ) : ?>
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-list">
                    <table class="shop_table shop_table_responsive">
                        <thead>
                        <tr>
                            <th><span class="nobr">#</span></th>
                            <th><span class="nobr"><?php _e( 'Service', SAMYAR_TEXT_DOMAIN ); ?></span></th>
                            <th><span class="nobr"><?php _e( 'Price per 1000', SAMYAR_TEXT_DOMAIN ); ?></span></th>
                            <th><span class="nobr"><?php _e( 'Min/Max', SAMYAR_TEXT_DOMAIN ); ?></span></th>
                            <th><span class="nobr"><?php _e( 'Operations', SAMYAR_TEXT_DOMAIN ); ?></span></th>
                        </tr>
                        </thead>
                        <tbody>
						<?php
						$kando_rank = 1;
						foreach ( $kando_services as $kando_service ) :
							?>
                            <tr id="home-service-<?php echo esc_attr( $kando_service['id'] ); ?>">
                                <td data-title="#"><?php echo esc_html( number_format_i18n( $kando_rank ++ ) ); ?></td>
                                <td data-title="<?php _e( 'Service', SAMYAR_TEXT_DOMAIN ); ?>">
									<?php if ( '' !== $kando_service['url'] ) : ?>
                                        <a href="<?php echo esc_url( $kando_service['url'] ); ?>"><?php echo esc_html( $kando_service['name'] ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $kando_service['name'] ); ?>
									<?php endif; ?>
									<?php echo kando_home_service_badges( $kando_service ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                                </td>
                                <td data-title="<?php _e( 'Price per 1000', SAMYAR_TEXT_DOMAIN ); ?>"><?php echo esc_html( $kando_service['price'] ); ?></td>
                                <td data-title="<?php _e( 'Min/Max', SAMYAR_TEXT_DOMAIN ); ?>">
									<?php echo esc_html( kando_home_min_max( $kando_service, $kando_is_rtl ) ); ?>
                                </td>
                                <td data-title="<?php _e( 'Operations', SAMYAR_TEXT_DOMAIN ); ?>">
									<?php echo kando_home_service_actions( $kando_service, $kando_guest_can_order ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                                </td>
                            </tr>
						<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
		<?php else : ?>
            <div class="kando-home-grid kando-home-grid-3">
				<?php foreach ( $kando_services as $kando_service ) : ?>
                    <div class="kando-home-card">
                        <div class="kando-home-card-top">
							<?php echo kando_home_service_badges( $kando_service ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                        </div>
                        <h3 class="kando-home-card-title">
							<?php if ( '' !== $kando_service['url'] ) : ?>
                                <a href="<?php echo esc_url( $kando_service['url'] ); ?>"><?php echo esc_html( $kando_service['name'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $kando_service['name'] ); ?>
							<?php endif; ?>
                        </h3>
                        <div class="kando-home-card-price">
							<?php echo esc_html( $kando_service['price'] ); ?>
                            <span><?php echo $kando_service['is_package'] ? esc_html__( 'per package', SAMYAR_TEXT_DOMAIN ) : esc_html__( 'per 1000', SAMYAR_TEXT_DOMAIN ); ?></span>
                        </div>
                        <div class="kando-home-card-meta"><?php echo esc_html( kando_home_min_max( $kando_service, $kando_is_rtl ) ); ?></div>
                        <div class="kando-home-card-actions">
							<?php echo kando_home_service_actions( $kando_service, $kando_guest_can_order ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                        </div>
                    </div>
				<?php endforeach; ?>
            </div>
		<?php endif; ?>

        <div class="kando-home-more">
            <a class="button button-light" href="<?php echo esc_url( kando_home_services_page_url() ); ?>"><?php _e( 'Browse all services', SAMYAR_TEXT_DOMAIN ); ?></a>
        </div>
    </div>
</section>
