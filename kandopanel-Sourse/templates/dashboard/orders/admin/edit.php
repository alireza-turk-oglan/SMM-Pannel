<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

global $wpdb;

// 1. کش کردن تابع کاپبیلیتی
if (kando_user_can('edit_order')) {

	// 2. امن‌سازی ورودی (جلوگیری از SQL Injection و Type Juggling)
	$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

	// 3. جایگزینی Order::find با کوئری مستقیم $wpdb
	$orders_table = $wpdb->prefix . 'samyar_orders';
	$order = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$orders_table} WHERE id = %d",
			$order_id
		)
	);

	if ($order) {
		include_once(__DIR__ . '/order-edit.php');
	}

}