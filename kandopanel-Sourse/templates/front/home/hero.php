<?php
/**
 * Front page hero.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// مقدار خالی ذخیره‌شده هم به پیش‌فرض ترجمه‌شده برمی‌گردد؛ admin آن را «پاک‌شده» می‌گیرد نه «تنظیم‌شده».
$kando_hero_title   = trim( (string) kando_get_option( 'index-title', '' ) );
$kando_hero_content = trim( (string) kando_get_option( 'index-content', '' ) );
// برخلاف عنوان، تکست‌فلد خالی اینجا یعنی «نمایش نده».
$kando_hero_eyebrow = trim( (string) kando_get_option( 'home-hero-eyebrow', __( 'Social media services panel', SAMYAR_TEXT_DOMAIN ) ) );
$kando_hero_badge   = kando_get_option( 'home-enable-hero-badge', 1 );

if ( '' === $kando_hero_title ) {
	$kando_hero_title = __( 'Grow your social accounts, one order at a time', SAMYAR_TEXT_DOMAIN );
}

if ( '' === $kando_hero_content ) {
	$kando_hero_content = __( 'Instant delivery for likes, followers and views across every major network. Pay with your wallet balance, track every order in real time and get a refill whenever a delivery falls short.', SAMYAR_TEXT_DOMAIN );
}
// کلاس قدیمی `.hero` روی پس‌زمینه تصویرها و ارتفاع ثابت ۷۹۸px می‌آورد؛ هیرو جدید کلاس خودش را دارد.
?>
<header class="kando-home-hero">
    <div class="wrapper">
        <div class="kando-home-hero-row">
            <div class="kando-home-hero-inner">
				<?php if ( '' !== $kando_hero_eyebrow ) : ?>
                    <span class="kando-home-eyebrow"><?php echo esc_html( $kando_hero_eyebrow ); ?></span>
				<?php endif; ?>
                <h1 class="kando-home-hero-title">
					<?php echo esc_html( $kando_hero_title ); ?>
                </h1>
                <div class="kando-home-hero-text">
					<?php echo wp_kses_post( $kando_hero_content ); ?>
                </div>
				<?php get_template_part( 'templates/front/home/hero-buttons' ); ?>
            </div>
			<?php if ( $kando_hero_badge ) : ?>
                <div class="kando-home-hero-badge">
                    <h3 class="kando-home-badge-title"><?php _e( 'Why panels choose us', SAMYAR_TEXT_DOMAIN ); ?></h3>
                    <ul class="kando-home-badge-list">
                        <li><i class="fas fa-check"></i><span><?php _e( 'Orders start within minutes, 24 hours a day', SAMYAR_TEXT_DOMAIN ); ?></span></li>
                        <li><i class="fas fa-check"></i><span><?php _e( 'Refill and cancel badges shown before you order', SAMYAR_TEXT_DOMAIN ); ?></span></li>
                        <li><i class="fas fa-check"></i><span><?php _e( 'Prepaid wallet, no subscription and no hidden fee', SAMYAR_TEXT_DOMAIN ); ?></span></li>
                        <li><i class="fas fa-check"></i><span><?php _e( 'API access and a ticket desk staffed by our team', SAMYAR_TEXT_DOMAIN ); ?></span></li>
                    </ul>
                    <a class="kando-home-badge-link" href="<?php echo esc_url( kando_home_services_page_url() ); ?>"><?php _e( 'Browse all services', SAMYAR_TEXT_DOMAIN ); ?> <i class="fas fa-long-arrow-alt-right"></i></a>
                </div>
			<?php endif; ?>
        </div>
    </div>
</header>
