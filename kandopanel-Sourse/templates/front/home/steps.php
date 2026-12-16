<?php
/**
 * Section: how an order works.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_steps = kando_home_steps();
if ( empty( $kando_steps ) ) {
	return;
}
?>
<section class="kando-home-section kando-home-steps">
    <div class="wrapper">
		<?php kando_home_section_head( 'steps' ); ?>
        <div class="kando-home-grid kando-home-grid-3">
			<?php foreach ( $kando_steps as $kando_step_index => $kando_step ) : ?>
                <div class="kando-home-card kando-home-step">
                    <span class="kando-home-step-number"><?php echo esc_html( number_format_i18n( $kando_step_index + 1 ) ); ?></span>
                    <h3 class="kando-home-card-title"><?php echo esc_html( $kando_step['title'] ); ?></h3>
                    <p class="kando-home-card-text"><?php echo esc_html( $kando_step['text'] ); ?></p>
                </div>
			<?php endforeach; ?>
        </div>
    </div>
</section>
