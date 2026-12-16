<?php
/**
 * Front page sections. Every section decides for itself whether it has anything to show.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="kando-home">
	<?php foreach ( kando_home_sections() as $kando_home_section ) : ?>
		<?php get_template_part( 'templates/front/home/' . $kando_home_section ); ?>
	<?php endforeach; ?>
</div>
