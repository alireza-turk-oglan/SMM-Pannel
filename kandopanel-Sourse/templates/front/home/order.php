<?php
/**
 * Section: order form (quick form or 3-step wizard, chosen in Settings > General > Homepage).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_order_type      = kando_get_option( 'home-order-type', 'quick' );
$kando_order_shortcode = ( 'wizard' === $kando_order_type ) ? '[send_order_wizard]' : '[send_order_form]';
?>
<section class="kando-home-section kando-home-order">
	<div class="wrapper">
		<?php kando_home_section_head( 'order' ); ?>
		<div class="kando-home-order-box">
			<?php echo do_shortcode( $kando_order_shortcode ); // phpcs:ignore WordPress.Security.EscapeOutput -- shortcode output ?>
		</div>
	</div>
</section>