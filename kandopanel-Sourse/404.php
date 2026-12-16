<?php
defined('ABSPATH') || exit(__('No Access!', SAMYAR_TEXT_DOMAIN));

// ---------------------------------------------------------------------
// 404 page settings (theme settings panel - "404 Page" tab)
// ---------------------------------------------------------------------
$kp_title = kando_get_option('notfound-title', '') ?: __('Oops! Page not found', SAMYAR_TEXT_DOMAIN);
$kp_desc  = kando_get_option('notfound-desc', '') ?: __('The address may be mistyped, or the page may have been removed or moved. Try searching or use the links below.', SAMYAR_TEXT_DOMAIN);
$kp_color = sanitize_hex_color(kando_get_option('notfound-color', '#8756ff')) ?: '#8756ff';

$kp_show_search = (int) kando_get_option('notfound-search', 1);
$kp_show_links  = (int) kando_get_option('notfound-links-show', 1);
$kp_links_mode  = kando_get_option('notfound-links-mode', 'default');

$kp_btn1_text = kando_get_option('notfound-btn1-text', '') ?: __('Back to home page', SAMYAR_TEXT_DOMAIN);
$kp_btn1_url  = kando_get_option('notfound-btn1-url', '') ?: home_url('/');
$kp_btn2_text = kando_get_option('notfound-btn2-text', '');
$kp_btn2_url  = kando_get_option('notfound-btn2-url', '');

$kp_image = kando_get_option('notfound-image', '');
if (!empty($kp_image) && is_numeric($kp_image)) {
    $kp_image = wp_get_attachment_url($kp_image);
}

// Quick links
$kp_links = [];
if ($kp_show_links) {
    if ($kp_links_mode === 'custom') {
        for ($i = 1; $i <= 4; $i++) {
            $t = kando_get_option("notfound-link-{$i}-title", '');
            $u = kando_get_option("notfound-link-{$i}-url", '');
            if ($t !== '' && $u !== '') {
                $kp_links[] = ['title' => $t, 'url' => $u];
            }
        }
    } else {
        $kp_links[] = ['title' => __('Home', SAMYAR_TEXT_DOMAIN), 'url' => home_url('/')];

        $kp_dash = get_page_by_path('dashboard');
        if ($kp_dash) {
            $kp_links[] = ['title' => __('Dashboard', SAMYAR_TEXT_DOMAIN), 'url' => get_permalink($kp_dash)];
        }

        $kp_blog_id = (int) get_option('page_for_posts');
        if ($kp_blog_id) {
            $kp_links[] = ['title' => __('Blog', SAMYAR_TEXT_DOMAIN), 'url' => get_permalink($kp_blog_id)];
        }
    }
}

get_header();
?>

    <div class="kp-404" style="--kp-404-primary: <?php echo esc_attr($kp_color); ?>;">
        <div class="kp-404__card">

            <div class="kp-404__visual">
                <?php if (!empty($kp_image)) : ?>
                    <img class="kp-404__img" src="<?php echo esc_url($kp_image); ?>" alt="404">
                <?php else : ?>
                    <div class="kp-404__code" aria-hidden="true">
                        <span>4</span><span class="kp-404__zero">0</span><span>4</span>
                    </div>
                <?php endif; ?>
            </div>

            <h1 class="kp-404__title"><?php echo esc_html($kp_title); ?></h1>
            <p class="kp-404__desc"><?php echo esc_html($kp_desc); ?></p>

            <?php if ($kp_show_search) : ?>
                <form class="kp-404__search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                    <input type="search" name="s" placeholder="<?php echo esc_attr__('What are you looking for?', SAMYAR_TEXT_DOMAIN); ?>" aria-label="<?php echo esc_attr__('Search', SAMYAR_TEXT_DOMAIN); ?>">
                    <button type="submit"><?php _e('Search', SAMYAR_TEXT_DOMAIN); ?></button>
                </form>
            <?php endif; ?>

            <div class="kp-404__actions">
                <a class="kp-404__btn kp-404__btn--primary" href="<?php echo esc_url($kp_btn1_url); ?>"><?php echo esc_html($kp_btn1_text); ?></a>
                <?php if ($kp_btn2_text !== '' && $kp_btn2_url !== '') : ?>
                    <a class="kp-404__btn kp-404__btn--ghost" href="<?php echo esc_url($kp_btn2_url); ?>"><?php echo esc_html($kp_btn2_text); ?></a>
                <?php endif; ?>
            </div>

            <?php if (!empty($kp_links)) : ?>
                <div class="kp-404__links">
                    <span class="kp-404__links-label"><?php _e('Quick links:', SAMYAR_TEXT_DOMAIN); ?></span>
                    <?php foreach ($kp_links as $kp_link) : ?>
                        <a href="<?php echo esc_url($kp_link['url']); ?>"><?php echo esc_html($kp_link['title']); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>

<?php
get_footer();