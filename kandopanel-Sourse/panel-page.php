<?php
/*
Template Name: Dashboard
*/
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

if (!is_user_logged_in()) {
	wp_redirect(site_url('/login/'));
	exit;
}

if (isset($_GET['kando_switch_panel'])) {
	kando_handle_panel_switch();
}
// =========================================================================
// 1. Pre-fetching & Logic Optimization
// =========================================================================
$current_user_id = get_current_user_id();
$action          = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : '';
$context         = kando_panel_current_context();
$is_dashboard    = is_page('dashboard');
$is_admin        = samyar_is_admin();

// فقط در صورتی که در داشبورد هستیم و اکشن‌های مجاز نیستند بررسی‌ها را انجام بده
if ($is_dashboard && $action !== "verify-mobile" && $action !== "edit-profile") {

	// کش کردن یکباره متاهای کاربر برای جلوگیری از کوئری‌های جداگانه
	$mobile_approved = (int) get_user_meta($current_user_id, 'mobile_approved', true);
	$tfa_enabled     = get_user_meta($current_user_id, '2fa_enabled', true);
	$tfa_verified    = get_user_meta($current_user_id, 'tfa_needs_verification', true);
	$is_sms_enabled  = settingsController::getInstance()->get_option('enable-sms', 0);

	// بررسی موبایل
	if (!$is_admin && $is_sms_enabled && $mobile_approved === 0) {
		wp_redirect(kando_panel_url('verify-mobile'));
		exit;
	}

	// بررسی ورود دو مرحله‌ای
	if ($tfa_enabled && $tfa_verified) {
		wp_redirect(kando_panel_url('verify-mobile', '', ['for' => '2fa']));
		exit;
	}
}
// =========================================================================

$options      = settingsController::getInstance();
$active_panel = kando_get_active_panel();

switch ($active_panel) {
	case 'panel1':
		include(SAMYAR_DIR_TEMPLATE . '/user-panels/panel1.php');
		break;
	case 'panel2':
		include(SAMYAR_DIR_TEMPLATE . '/user-panels/panel2.php');
		break;
	default:
		do_action('kando_select_userpanel', $active_panel);
		break;
}