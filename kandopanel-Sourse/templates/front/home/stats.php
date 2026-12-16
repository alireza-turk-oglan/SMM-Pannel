<?php
/**
 * Section: counters.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_stats = kando_home_stats();
if ( empty( $kando_stats ) ) {
	return;
}
?>
<section class="kando-home-section kando-home-stats">
    <div class="wrapper">
        <div class="kando-home-stats-grid">
			<?php foreach ( $kando_stats as $kando_stat ) : ?>
                <div class="kando-home-stat">
                    <span class="kando-home-stat-icon"><i class="<?php echo esc_attr( $kando_stat['icon'] ); ?>"></i></span>
                    <span class="kando-home-stat-value"><?php echo esc_html( number_format_i18n( $kando_stat['value'] ) ); ?></span>
                    <span class="kando-home-stat-label"><?php echo esc_html( $kando_stat['label'] ); ?></span>
                </div>
			<?php endforeach; ?>
        </div>
    </div>
</section>
