<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

$action = "";
$section = "";
if ( isset( $_GET['action'] ) ) {
	$action = $_GET['action'];
} else {
	$action = "dashboard";
}

if ( isset( $_GET['section'] ) ) {
	$section = $_GET['section'];
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// کش استاتیک توابع کاپبیلیتی در حلقه منوها
// ======================================================================

$menus = kandopanel_menu_list();

// 1. کش استاتیک نتایج kando_user_can برای جلوگیری از فراخوانی مکرر در حلقه
static $access_cache = [];

foreach ($menus as $menu) {
	$action = isset($action) && !empty($action) ? $action : "dashboard";
	$section = isset($section) && !empty($section) ? $section : "";

	if ($menu['enable']) {
		// بررسی دسترسی با استفاده از کش استاتیک
		$has_access = true;
		if ($menu['for_admin'] == 1) {
			$access_key = $menu['access_key'] ?? '';
			if (!empty($access_key)) {
				if (!isset($access_cache[$access_key])) {
					$access_cache[$access_key] = kando_user_can($access_key);
				}
				$has_access = $access_cache[$access_key];
			} else {
				$has_access = false;
			}
		}

		if ($has_access) {
			?>
            <li <?php if (($action === $menu['action']) && ($section === $menu['section'])) : echo 'class="is-active"'; endif ?>>
                <a href="<?php echo esc_url($menu['link']); ?>" data-wpel-link="internal"><?php echo esc_html($menu['name']); ?><?php if(isset($menu['numbers']) && $menu['numbers']>0):?><span class="button button-default badge-error-orders"><?php echo esc_html($menu['numbers']); ?></span><?php endif; ?></a>
            </li>
		<?php }
    }
}

kando_render_panel_switcher_menu_items();
?>