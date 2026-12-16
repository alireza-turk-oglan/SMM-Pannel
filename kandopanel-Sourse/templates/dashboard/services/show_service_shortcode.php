<?php
if (!defined('ABSPATH')) {
	exit;
}

use samyar\categoryController;
use samyar\priceController;
use samyar\serviceController;

global $wpdb;

$atts = shortcode_atts(['id' => 0], $atts, 'kando_service');
$service_id = (int) $atts['id'];
if ($service_id <= 0) { return '<p>' . __('Invalid service ID', SAMYAR_TEXT_DOMAIN) . '</p>'; }

$user_id  = (int) get_current_user_id();
$is_admin = current_user_can('administrator');
$is_user_logged_in = $user_id > 0;

// سرویس + ارائه‌دهنده + دسته‌بندی در یک کوئری
$service_sql = "
    SELECT s.*,
           p.name AS provider_name,
           p.status AS provider_status,
           p.base_currency AS provider_currency,
           p.custom_rate AS provider_custom_rate,
           c.id AS c_id,
           c.name AS c_name,
           c.description AS c_description,
           c.icon AS c_icon,
           c.image AS c_image,
           c.status AS c_status,
           c.social_id AS c_social_id
    FROM {$wpdb->prefix}samyar_services s
    LEFT JOIN {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
    LEFT JOIN {$wpdb->prefix}samyar_categories c ON s.cate_id = c.id
    WHERE s.id = %d";
$query_args = [$service_id];

// کاربران عادی فقط همان چیزی را می‌بینند که در لیست اصلی می‌بینند
if (!$is_admin) {
	$service_sql .= " AND c.status = 1 AND s.status = 1 AND (s.api_provider_id = 0 OR p.status = 1)";
	if ($user_id) {
		$service_sql .= " AND NOT EXISTS (SELECT 1 FROM {$wpdb->prefix}samyar_user_disable_service uds WHERE uds.service_id = s.id AND uds.uid = %d)";
		$query_args[] = $user_id;
	}
}
$service_sql .= " LIMIT 1";

$service = $wpdb->get_row($wpdb->prepare($service_sql, $query_args));

if (!$service) { return '<p>' . __('Service not found', SAMYAR_TEXT_DOMAIN) . '</p>'; }
if (!$service->c_id) { return '<p>' . __('Category not found for this service', SAMYAR_TEXT_DOMAIN) . '</p>'; }

$category = (object) [
	'id'          => $service->c_id,
	'name'        => $service->c_name,
	'description' => $service->c_description,
	'icon'        => $service->c_icon,
	'image'       => $service->c_image,
	'status'      => $service->c_status,
	'social_id'   => $service->c_social_id,
];

$ctranslates = categoryController::getInstance()->get_translates();
$stranslates = serviceController::getInstance()->get_translates();

$is_favorite = false;
if ($is_user_logged_in) {
	$is_favorite = (bool) $wpdb->get_var($wpdb->prepare(
		"SELECT 1 FROM {$wpdb->prefix}samyar_service_favorites WHERE user_id = %d AND service_id = %d LIMIT 1",
		$user_id,
		$service_id
	));
}

$formatted_category = [
	'category_id'          => $category->id,
	'category_name'        => categoryController::getInstance()->get_title($ctranslates, $category),
	'category_description' => categoryController::getInstance()->get_description($ctranslates, $category),
	'category_icon'        => $category->icon,
	'category_image'       => $category->image,
	'category_status'      => (bool) $category->status,
	'category_platform'    => $category->social_id,
];

$formatted_service = clone $service; // Clone stdClass for formatting
$formatted_service->name = serviceController::getInstance()->get_title($stranslates, $service);
$formatted_service->description = serviceController::getInstance()->get_description($stranslates, $service);
$formatted_service->is_favorite = $is_favorite;

$settings = [
	'enable_average_time'            => (int) kando_get_option('enable-average-time', 1),
	'sort_by'                        => kando_get_option('select_service_order', 'price'),
	'enable_order_btn_notloginuser'  => (int) kando_get_option('enable-order-btn-notloginuser', 1),
	'representation_active'          => (int) kando_get_option('representation-active', 0),
	'show_price_representation'      => (int) kando_get_option('show-price-representation', 0),
	'show_price_representation_type' => (int) kando_get_option('show-price-representation-type', 1),
];

// حل مشکل N+1 کوئری در Shortcode تکی
$prefetched_ave_times = [];
if ($settings['enable_average_time'] == 1) {
	$times = $wpdb->get_results($wpdb->prepare("
        SELECT meta_key, meta_value FROM {$wpdb->prefix}samyar_servicemeta 
        WHERE service_id = %d AND meta_key IN ('ave_time', 'average_time') ORDER BY smeta_id ASC
    ", $service_id));
	$temp_times = [];
	foreach ($times as $t) { $temp_times[$t->meta_key] = $t->meta_value; }

	if (isset($temp_times['ave_time'])) {
		$real_seconds = ((float) $temp_times['ave_time'] / 1000) * 1000;
		$prefetched_ave_times[$service_id] = format_interval((int) round($real_seconds));
	} elseif (isset($temp_times['average_time'])) {
		$prefetched_ave_times[$service_id] = $temp_times['average_time'];
	} else {
		$prefetched_ave_times[$service_id] = false;
	}
}

// کش دسترسی‌ها
$can_edit_service           = kando_user_can('edit_service');
$can_show_service_type      = kando_user_can('show_service_type');
$can_show_original_price    = kando_user_can('show_original_price');
$can_show_service_log       = kando_user_can('show_service_log');
$can_delete_service         = kando_user_can('delete_service');
$seven_days_ago             = time() - (7 * 86400);
$enable_new_tag_service     = (bool) kando_get_option('enable-new-tag-service', 1);
$enable_single_service_page = (bool) kando_get_option('enable-single-service-page', 1);
$show_single_service_btn    = (bool) kando_get_option('show-single-service-btn', 1);

// ساخت آرایه مصنوعی شبیه به style
$categories = [ $formatted_category['category_id'] => array_merge($formatted_category, ['services' => [$formatted_service]]) ];

$hide_category_title = true;

$style = (int) kando_get_option('service-style', 1);
if ($style == 1) {
	include(SAMYAR_DIR_VIEW . '/services/service/style1.php');
} else {
	include(SAMYAR_DIR_VIEW . '/services/service/style2.php');
}