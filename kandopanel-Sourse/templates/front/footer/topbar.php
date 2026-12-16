<?php
/**
 * Support bar above the footer columns.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_footer_topbar = kando_footer_topbar();

if ( ! $kando_footer_topbar ) {
	return;
}

$kando_footer_tel = preg_replace( '/[^\d+]/', '', (string) $kando_footer_topbar['phone'] );
?>
<div class="kando-footer-topbar">
    <div class="wrapper kando-footer-topbar-inner">
        <p class="kando-footer-topbar-text"><?php echo esc_html( $kando_footer_topbar['text'] ); ?></p>
        <div class="kando-footer-topbar-actions">
			<?php if ( '' !== $kando_footer_topbar['phone'] ) : ?>
                <a class="kando-footer-topbar-item" href="<?php echo esc_url( 'tel:' . $kando_footer_tel ); ?>">
                    <i class="fal fa-phone-alt" aria-hidden="true"></i>
                    <span dir="ltr"><?php echo esc_html( $kando_footer_topbar['phone'] ); ?></span>
                </a>
			<?php endif; ?>
			<?php if ( '' !== $kando_footer_topbar['telegram'] ) : ?>
                <a class="kando-footer-topbar-item" href="<?php echo esc_url( $kando_footer_topbar['telegram'] ); ?>" target="_blank" rel="nofollow external noopener">
                    <i class="fab fa-telegram-plane" aria-hidden="true"></i>
					<?php _e( 'Chat on Telegram', SAMYAR_TEXT_DOMAIN ); ?>
                </a>
			<?php endif; ?>
        </div>
    </div>
</div>
