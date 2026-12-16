<?php
/**
 * Section: closing call to action.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_cta_head = kando_home_default_headings()['cta'];
?>
<section class="kando-home-section kando-home-cta">
    <div class="wrapper">
        <div class="kando-home-cta-box">
            <div class="kando-home-cta-text">
                <h2 class="kando-home-title"><?php echo esc_html( kando_home_section_title( 'cta', $kando_cta_head['title'] ) ); ?></h2>
                <p class="kando-home-sub"><?php echo esc_html( kando_home_section_subtitle( 'cta', $kando_cta_head['sub'] ) ); ?></p>
            </div>
			<?php get_template_part( 'templates/front/home/hero-buttons' ); ?>
        </div>
    </div>
</section>
