<?php
/**
 * Trust badge strip — the slot the classic footer left permanently empty.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_footer_badges = kando_footer_trust_badges();

if ( ! $kando_footer_badges ) {
	return;
}
?>
<div class="kando-footer-trust">
    <div class="wrapper kando-footer-trust-inner">
		<?php foreach ( $kando_footer_badges as $kando_footer_badge ) : ?>
            <figure class="kando-footer-badge">
				<?php
				$kando_footer_alt = '' !== $kando_footer_badge['title'] ? $kando_footer_badge['title'] : get_bloginfo( 'name' );

				if ( '' !== $kando_footer_badge['url'] ) {
					echo '<a href="' . esc_url( $kando_footer_badge['url'] ) . '" target="_blank" rel="nofollow external noopener">';
				}
				?>
                <img src="<?php echo esc_url( $kando_footer_badge['image'] ); ?>" alt="<?php echo esc_attr( $kando_footer_alt ); ?>" loading="lazy">
				<?php
				if ( '' !== $kando_footer_badge['url'] ) {
					echo '</a>';
				}
				?>
				<?php if ( '' !== $kando_footer_badge['title'] ) : ?>
                    <figcaption><?php echo esc_html( $kando_footer_badge['title'] ); ?></figcaption>
				<?php endif; ?>
            </figure>
		<?php endforeach; ?>
    </div>
</div>
