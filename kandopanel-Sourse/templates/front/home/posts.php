<?php
/**
 * Section: latest blog posts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_posts = kando_home_latest_posts( kando_get_option( 'home-posts-count', 3 ) );
if ( empty( $kando_posts ) ) {
	return;
}

$kando_blog_url = get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
?>
<section class="kando-home-section kando-home-posts">
    <div class="wrapper">
		<?php kando_home_section_head( 'posts' ); ?>
        <div class="kando-home-grid kando-home-grid-3">
			<?php foreach ( $kando_posts as $kando_post ) : ?>
                <article class="kando-home-card kando-home-post">
					<?php if ( '' !== $kando_post['image'] ) : ?>
                        <a class="kando-home-post-image" href="<?php echo esc_url( $kando_post['url'] ); ?>"><?php echo $kando_post['image']; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php endif; ?>
                    <div class="kando-home-post-body">
                        <time class="kando-home-post-date"><?php echo esc_html( $kando_post['date'] ); ?></time>
                        <h3 class="kando-home-card-title"><a href="<?php echo esc_url( $kando_post['url'] ); ?>"><?php echo esc_html( $kando_post['title'] ); ?></a></h3>
                        <p class="kando-home-card-text"><?php echo esc_html( $kando_post['excerpt'] ); ?></p>
                        <a class="kando-home-post-link" href="<?php echo esc_url( $kando_post['url'] ); ?>"><?php _e( 'Read more', SAMYAR_TEXT_DOMAIN ); ?> <i class="fas fa-long-arrow-alt-right"></i></a>
                    </div>
                </article>
			<?php endforeach; ?>
        </div>
		<?php if ( $kando_blog_url ) : ?>
            <div class="kando-home-more">
                <a class="button button-light" href="<?php echo esc_url( $kando_blog_url ); ?>"><?php _e( 'All articles', SAMYAR_TEXT_DOMAIN ); ?></a>
            </div>
		<?php endif; ?>
    </div>
</section>
