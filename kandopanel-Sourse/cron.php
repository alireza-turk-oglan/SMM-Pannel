<?php
/*
Template Name: cron page
*/
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\cronController;

// =========================================================================
// 1. RAM Caching & Routing Optimization
// =========================================================================
$cronjob_key = get_option('cronjob_key');
$key         = isset($_GET['key']) ? sanitize_text_field($_GET['key']) : "";
$type        = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : "";

// بررسی امنیت کلید کرون پیش از درگیر کردن کنترلر
if (empty($cronjob_key) || ! hash_equals((string) $cronjob_key, $key)) {
	echo esc_html__('The cron job key is incorrect', SAMYAR_TEXT_DOMAIN);
	exit;
}

// لیست سفید کرون‌های مجاز (جایگزین ۱۰ شرط if متوالی)
$allowed_crons = [
	'order', 'status', 'multi_status', 'update', 'refill_order',
	'refill_status', 'dripfeed', 'subscriptions', 'cancel', 'webhook_sender'
];

if (in_array($type, $allowed_crons, true)) {
	$cron = cronController::getInstance();
	$cron->cron($type);
}