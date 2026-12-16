<?php
/**
 * Section: representation plans, rendered by the existing packages shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! kando_home_has_packages() ) {
	return;
}
?>
<section class="kando-home-section kando-home-packages">
    <div class="wrapper">
		<?php kando_home_section_head( 'packages' ); ?>
		<?php echo do_shortcode( '[kando_package]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    </div>
</section>
