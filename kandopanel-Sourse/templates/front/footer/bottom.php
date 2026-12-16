<?php
/**
 * Bottom bar: copyright, legal links and the back-to-top control.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_footer_legal = kando_footer_legal_menu();
?>
<div class="kando-footer-bottom">
    <div class="wrapper kando-footer-bottom-inner">
        <div class="kando-footer-copyright">
			<?php echo wp_kses_post( kando_footer_copyright_html() ); ?>
        </div>
		<?php if ( $kando_footer_legal ) : ?>
            <nav class="kando-footer-legal" aria-label="<?php echo esc_attr( __( 'Legal links', SAMYAR_TEXT_DOMAIN ) ); ?>">
				<?php kando_footer_print_menu( $kando_footer_legal ); ?>
            </nav>
		<?php endif; ?>
		<?php if ( kando_footer_show_totop() ) : ?>
            <button type="button" class="kando-footer-totop" aria-label="<?php echo esc_attr( __( 'Back to top', SAMYAR_TEXT_DOMAIN ) ); ?>">
                <i class="fal fa-angle-up" aria-hidden="true"></i>
            </button>
		<?php endif; ?>
    </div>
</div>
<?php if ( kando_footer_show_totop() ) : ?>
    <script>
        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('.kando-footer-totop');
            if (!trigger) {
                return;
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    </script>
<?php endif; ?>
