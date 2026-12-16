<?php

use samyar\walletController;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// کش توابع تکراری و کش استاتیک کاپبیلیتی در حلله منوها
// ======================================================================

$options = settingsController::getInstance();
$redirect_logout = kando_get_option('redirect-logout', home_url('login'));

// 1. کش کردن شمارش اعلان‌ها (جلوگیری از فراخوانی مجدد در خط چاپ)
$notif_count = kando_count_notification();

// 2. کش کردن کاربر فعلی (جلوگیری از ۲ بار فراخوانی get_user_by)
$current_user_id = get_current_user_id();
$user = get_user_by('ID', $current_user_id);

// 3. کش کردن موجودی کیف پول
$wallet_credit = walletController::getInstance()->getUserCredit($current_user_id)['price_for_show_formatted'];
?>
<div class="header-user-area-btns">

	<?php if ($notif_count > 0) { ?>
        <a href="#" style="" class="button button-green up_top_notify float-right"><?php echo kando_lucide_svg('bell', 18); ?><span class="badge"><?php echo esc_html($notif_count); ?></span></a>
	<?php } ?>
    <a href="<?php echo esc_url(home_url('dashboard/?action=orders&section=new')) ?>"
       class="button button-default float-right new-order-btn"
       data-modal="login"><?php _e("Add order", SAMYAR_TEXT_DOMAIN); ?></a>
</div>
<div class="header-user-area">
    <a href="<?php echo esc_url(home_url('dashboard')) ?>" class="header-user-area-inner" data-wpel-link="internal">
		<?php
		echo kando_get_user_avatar_display($current_user_id, 46);
		?>
        <span><?php echo esc_html($user->display_name); ?> <?php _e("Welcome!", SAMYAR_TEXT_DOMAIN); ?></span>
    </a>

    <div class="header-user-area-list">
        <div class="user-status">

            <!-- User Name / Avatar -->
            <div class="user-details">
                <div class="user-avatar status-online"><?php echo kando_get_user_avatar_display($current_user_id, 46); ?></div>
                <div class="user-name">
					<?php echo esc_html($user->display_name); ?>
                    <br>
                    <a href="<?php echo esc_url(home_url('dashboard/?action=add-credit')) ?>"
                       class="panel-header-wallet" data-wpel-link="internal">
                        <?php echo kando_lucide_svg('wallet', 20); ?>
                        <span><?php echo esc_html($wallet_credit); ?></span>
                    </a>
                </div>
            </div>

        </div>
		<?php
		echo '<div class="header-user-area-items">';
		$menus = kandopanel_menu_list();

		// 4. کش استاتیک نتایج kando_user_can برای جلوگیری از فراخوانی مکرر در حلقه
		static $access_cache = [];

		foreach ($menus as $menu) {
			$action = isset($action) && !empty($action) ? $action : "dashboard";//اگر هیچ اکشنی نبود داشبرد هست
			$section = isset($section) && !empty($section) ? $section : "";//اگر هیچ سکشنی نبود خالی بزار
			if ($menu['enable']) {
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

                    <a href="<?php echo esc_url($menu['link']); ?>" data-wpel-link="internal"><?php $kando_svg = kando_menu_svg_icon($menu); echo $kando_svg !== '' ? $kando_svg : '<i class="' . esc_attr($menu['icon']) . '"></i>'; ?><?php echo esc_html($menu['name']); ?><?php if (isset($menu['numbers']) && $menu['numbers'] > 0 ): ?>
                            <span class="button button-default badge-error-orders"><?php echo esc_html($menu['numbers']); ?></span><?php endif; ?>
                    </a>

				<?php }
			}
		}
		echo '</div>'; ?>
    </div>
</div>