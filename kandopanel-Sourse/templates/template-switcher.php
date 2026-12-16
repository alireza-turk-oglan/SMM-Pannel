<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// =========================================================================
// 1. Static Route Dictionary
// =========================================================================
$kando_panel_routes = kando_panel_routes();

// =========================================================================
// 2. Safe Routing Engine & Memory Management
// =========================================================================
if (!function_exists('handle_route')) {
	function handle_route($action, $section, $routes) {
		if (empty($action) || !isset($routes[$action])) {
			do_action('panel_page_list');
			return;
		}

		$route = $routes[$action];

		// Handle simple routes (no sections)
		if (is_string($route)) {
			if (file_exists($route)) {
				include_once($route);
			}
			return;
		}

		// Handle routes with sections (Fast O(1) Lookup)
		$section_key = (!empty($section) && isset($route[$section])) ? $section : 'default';

		if (!isset($route[$section_key])) {
			do_action('panel_page_list');
			return;
		}

		$target = $route[$section_key];

		// Check for capability requirements at root level
		if (isset($route['capability']) && !kando_user_can($route['capability'])) {
			return;
		}

		// Check for admin-only routes
		if (isset($target['admin_only']) && $target['admin_only'] && !samyar_is_admin()) {
			return;
		}

		// Check for capability in specific section
		if (is_array($target) && isset($target['capability']) && !kando_user_can($target['capability'])) {
			return;
		}

		$file = is_array($target) ? $target['file'] : $target;

		// Garbage Collection: انهدام متغیرهای حجیم پیش از بارگذاری لایه View
		unset($routes, $route, $target);

		if (file_exists($file)) {
			include_once($file);
		}
	}
}

// Execute the route handling safely
$safe_action  = isset($action) ? $action : '';
$safe_section = isset($section) ? $section : '';

handle_route($safe_action, $safe_section, $kando_panel_routes);