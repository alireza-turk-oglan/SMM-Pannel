<?php
/**
 * Modern footer wrapper.
 *
 * It replaces the classic widget footer only when the admin opts in, and it never renders while the
 * general settings point at a builder footer or at "Disabled".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_footer_style = kando_footer_style_vars();
?>
<footer class="kando-footer kando-footer-<?php echo esc_attr( kando_footer_theme() ); ?>"<?php echo '' === $kando_footer_style ? '' : ' style="' . esc_attr( $kando_footer_style ) . '"'; ?>>
	<?php
	include SAMYAR_PATH . '/templates/front/footer/topbar.php';
	include SAMYAR_PATH . '/templates/front/footer/columns.php';
	include SAMYAR_PATH . '/templates/front/footer/trust.php';
	include SAMYAR_PATH . '/templates/front/footer/bottom.php';
	?>
</footer>
