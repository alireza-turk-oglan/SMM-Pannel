<?php
/**
 * Hero call to action: wallet shortcuts for a signed-in visitor, account modal for a guest.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="kando-home-actions">
	<?php if ( is_user_logged_in() ) : ?>
        <a href="<?php echo esc_url( home_url( 'dashboard/?action=orders&section=new' ) ); ?>" class="button button-default" data-wpel-link="internal"><?php _e( 'Place an order', SAMYAR_TEXT_DOMAIN ); ?></a>
        <a href="<?php echo esc_url( home_url( 'dashboard/?action=add-credit' ) ); ?>" class="button button-gray" data-wpel-link="internal"><?php _e( 'Add funds', SAMYAR_TEXT_DOMAIN ); ?></a>
	<?php else : ?>
        <button type="button" class="button kt-modal-button button-default kt-register-button" data-modal="register"><?php _e( 'Create an account', SAMYAR_TEXT_DOMAIN ); ?></button>
        <button type="button" class="button kt-modal-button button-gray kt-login-button" data-modal="login"><?php _e( 'Login', SAMYAR_TEXT_DOMAIN ); ?></button>
	<?php endif; ?>
</div>
