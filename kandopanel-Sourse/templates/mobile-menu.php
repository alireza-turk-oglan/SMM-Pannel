<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

/**
 * منوی موبایل شناور
 *
 * - اگر تعداد آیتم‌ها ۵ یا کمتر باشد همه نمایش داده می‌شوند.
 * - اگر بیشتر از ۵ باشد، ۴ آیتم اول + دکمه «بیشتر» (سه‌نقطه) نمایش داده می‌شود
 *   و آیتم ۵ به بعد داخل پنل بازشوی بالای منو می‌روند.
 * - برای افزودن/حذف آیتم از فیلتر kando_mobile_menu_items استفاده کنید.
 */

// =========================================================================
// 1. آیتم‌ها
// =========================================================================
$kpm_items = array(
	array(
		'id'    => 'dashboard',
		'label' => __('Dashboard', SAMYAR_TEXT_DOMAIN),
		'icon'  => 'fal fa-home',
		'url'   => kando_panel_url('dashboard'),
	),
	array(
		'id'    => 'new-order',
		'label' => __('New order', SAMYAR_TEXT_DOMAIN),
		'icon'  => 'fal fa-shopping-cart',
		'url'   => kando_panel_url('orders', 'new'),
	),
	array(
		'id'    => 'orders',
		'label' => __('Orders', SAMYAR_TEXT_DOMAIN),
		'icon'  => 'fal fa-list-alt',
		'url'   => kando_panel_url('orders'),
	),
	array(
		'id'    => 'add-credit',
		'label' => __('Add credit', SAMYAR_TEXT_DOMAIN),
		'icon'  => 'fal fa-coin',
		'url'   => kando_panel_url('add-credit'),
	),
	array(
		'id'    => 'account',
		'label' => __('My account', SAMYAR_TEXT_DOMAIN),
		'icon'  => 'fal fa-user',
		'url'   => kando_panel_url('edit-profile'),
	),
);

// آیتم‌های وابسته به افزونه (مثل قبل)
if (class_exists('wpnController')) {
	$kpm_wpn_link = esc_url(kando_get_option('wpn-order-link-mobile', ''));
	if ($kpm_wpn_link !== '') {
		$kpm_items[] = array(
			'id'    => 'support-phone',
			'label' => __('Contact', SAMYAR_TEXT_DOMAIN),
			'icon'  => 'fal fa-phone-plus',
			'url'   => $kpm_wpn_link,
		);
	}
}
if (function_exists('kandopanelWheelController_init')) {
	$kpm_items[] = array(
		'id'    => 'lucky-wheel',
		'label' => __('Lucky wheel', SAMYAR_TEXT_DOMAIN),
		'icon'  => 'fal fa-gifts',
		'url'   => kando_panel_url('lucky-wheel'),
	);
}

// اگر مدیر در «تنظیمات > منوی موبایل» لیست ذخیره کرده باشد، همان جای لیست بالا می‌نشیند
$kpm_saved_items = kando_mobile_menu_frontend_items();
if ($kpm_saved_items !== null) {
	$kpm_items = $kpm_saved_items;
}

/**
 * هر آیتم: id, label, icon (کلاس Font Awesome), url و اختیاری badge (عدد/متن کوچک روی آیکن)
 */
$kpm_items = apply_filters('kando_mobile_menu_items', $kpm_items);
$kpm_items = array_values(array_filter((array) $kpm_items, static function ($item) {
	return is_array($item) && !empty($item['url']) && !empty($item['label']);
}));

if (empty($kpm_items)) {
	return;
}

// =========================================================================
// 2. تقسیم به «نوار اصلی» و «بیشتر»
// =========================================================================
$kpm_total = count($kpm_items);
$kpm_max   = max(3, min(5, (int) kando_get_option('mobile-menu-slots', 5)));
if ($kpm_total > $kpm_max) {
	$kpm_main = array_slice($kpm_items, 0, $kpm_max - 1);
	$kpm_more = array_slice($kpm_items, $kpm_max - 1);
} else {
	$kpm_main = $kpm_items;
	$kpm_more = array();
}
$kpm_slots = count($kpm_main) + (empty($kpm_more) ? 0 : 1);

// =========================================================================
// 3. تشخیص آیتم فعال (بر اساس آدرس فعلی؛ دقیق‌ترین تطابق برنده است)
// =========================================================================
$kpm_current = wp_parse_url(home_url(add_query_arg(array())));
$kpm_cur_path = untrailingslashit((string) ($kpm_current['path'] ?? ''));
$kpm_cur_args = array();
if (!empty($kpm_current['query'])) {
	parse_str($kpm_current['query'], $kpm_cur_args);
}

$kpm_active_id = '';
$kpm_best      = 0;
foreach ($kpm_items as $kpm_item) {
    if (!empty($kpm_item['external'])) {
        continue;
    }
	$p = wp_parse_url((string) $kpm_item['url']);
	if (!$p) {
		continue;
	}
	if (untrailingslashit((string) ($p['path'] ?? '')) !== $kpm_cur_path) {
		continue;
	}
	$args = array();
	if (!empty($p['query'])) {
		parse_str($p['query'], $args);
	}
	$score = 1;
	foreach ($args as $k => $v) {
		if (!isset($kpm_cur_args[$k]) || (string) $kpm_cur_args[$k] !== (string) $v) {
			$score = 0;
			break;
		}
		$score++;
	}
	if ($score > $kpm_best) {
		$kpm_best      = $score;
		$kpm_active_id = (string) ($kpm_item['id'] ?? '');
	}
}

$kpm_more_active = false;
foreach ($kpm_more as $kpm_item) {
	if ((string) ($kpm_item['id'] ?? '') === $kpm_active_id && $kpm_active_id !== '') {
		$kpm_more_active = true;
	}
}
$kpm_more_badge = false;
foreach ($kpm_more as $kpm_item) {
    if (isset($kpm_item['badge']) && $kpm_item['badge'] !== '' && $kpm_item['badge'] !== 0) {
        $kpm_more_badge = true;
        break;
    }
}
// =========================================================================
// 4. تنظیمات ظاهری (از تنظیمات قالب > عمومی > منوی موبایل)
// =========================================================================
$kpm_accent = sanitize_hex_color((string) kando_get_option('mobile-menu-accent', '#1e2f9d')) ?: '#1e2f9d';
$kpm_bg     = sanitize_hex_color((string) kando_get_option('mobile-menu-bg', '#ffffff')) ?: '#ffffff';
$kpm_text   = sanitize_hex_color((string) kando_get_option('mobile-menu-text', '#8a8fa3')) ?: '#8a8fa3';
$kpm_radius = max(8, min(34, (int) kando_get_option('mobile-menu-radius', 22)));
$kpm_gap    = max(6, min(24, (int) kando_get_option('mobile-menu-gap', 14)));
$kpm_labels = (int) kando_get_option('mobile-menu-labels', 1) === 1;

$kpm_render_item = static function ($item, $active_id) {
	$id     = (string) ($item['id'] ?? '');
	$active = ($id !== '' && $id === $active_id);
	?>
	<a class="kpm-item<?= $active ? ' is-active' : '' ?>" href="<?= esc_url($item['url']) ?>"
	   data-id="<?= esc_attr($id) ?>"<?= $active ? ' aria-current="page"' : '' ?><?= !empty($item['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
		<?php if (!empty($item['svg'])): echo $item['svg']; else: ?>
			<i class="<?= esc_attr($item['icon'] ?? 'fal fa-circle') ?>" aria-hidden="true"></i>
		<?php endif; ?>
		<span class="kpm-label"><?= esc_html($item['label']) ?></span>
		<?php if (isset($item['badge']) && $item['badge'] !== '' && $item['badge'] !== 0): ?>
			<b class="kpm-badge"><?= esc_html($item['badge']) ?></b>
		<?php endif; ?>
	</a>
	<?php
};
?>
<link rel="stylesheet" id="kando-mobile-menu-css"
      href="<?= esc_url(SAMYAR_DIR_CSS . '/kando-mobile-menu.css?ver=' . SAMYAR_THEME_VER) ?>">
<div class="kpm-scrim" id="kpm-scrim"></div>
<nav class="kpm-nav<?= $kpm_labels ? '' : ' kpm-nolabels' ?>" id="kpm-nav"
     aria-label="<?= esc_attr__('Mobile menu', SAMYAR_TEXT_DOMAIN) ?>"
     style="--kpm-accent:<?= esc_attr($kpm_accent) ?>;--kpm-bg:<?= esc_attr($kpm_bg) ?>;--kpm-text:<?= esc_attr($kpm_text) ?>;--kpm-radius:<?= (int) $kpm_radius ?>px;--kpm-gap:<?= (int) $kpm_gap ?>px;--kpm-n:<?= (int) $kpm_slots ?>">

	<?php if (!empty($kpm_more)): ?>
		<div class="kpm-sheet" id="kpm-sheet" role="menu">
			<?php foreach ($kpm_more as $kpm_item) {
				$kpm_render_item($kpm_item, $kpm_active_id);
			} ?>
		</div>
	<?php endif; ?>

	<div class="kpm-bar" id="kpm-bar">
		<span class="kpm-ind" id="kpm-ind" aria-hidden="true"></span>
		<?php foreach ($kpm_main as $kpm_item) {
			$kpm_render_item($kpm_item, $kpm_active_id);
		} ?>
		<?php if (!empty($kpm_more)): ?>
			<button type="button" class="kpm-item kpm-more<?= $kpm_more_active ? ' is-active' : '' ?><?= $kpm_more_badge ? ' has-badge' : '' ?>" id="kpm-more"
			        aria-expanded="false" aria-controls="kpm-sheet">
				<i class="fal fa-ellipsis-h" aria-hidden="true"></i>
				<span class="kpm-label"><?= esc_html__('More', SAMYAR_TEXT_DOMAIN) ?></span>
			</button>
		<?php endif; ?>
	</div>
</nav>
<script src="<?= esc_url(SAMYAR_DIR_JS . '/kando-mobile-menu.js?ver=' . SAMYAR_THEME_VER) ?>" defer></script>
