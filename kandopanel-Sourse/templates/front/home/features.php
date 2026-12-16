<?php
/**
 * Section: why this panel.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_features = kando_home_features();
if ( empty( $kando_features ) ) {
	return;
}
?>
<section class="kando-home-section kando-home-features">
    <div class="wrapper">
		<?php kando_home_section_head( 'features' ); ?>
        <div class="kando-home-grid kando-home-grid-4">
			<?php foreach ( $kando_features as $kando_feature ) : ?>
                <div class="kando-home-card kando-home-feature">
                    <span class="kando-home-feature-icon"><i class="<?php echo esc_attr( $kando_feature['icon'] ); ?>"></i></span>
                    <h3 class="kando-home-card-title"><?php echo esc_html( $kando_feature['title'] ); ?></h3>
                    <p class="kando-home-card-text"><?php echo esc_html( $kando_feature['text'] ); ?></p>
                </div>
			<?php endforeach; ?>
        </div>
    </div>
</section>
