<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\Service;
use samyar\Order;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class SendOrderToAdminByApiNotificationHandler
 *
 * Handles sending new order notifications to admins, specifically for orders created via API.
 */
class SendOrderToAdminByApiNotificationHandler implements NotificationHandlerInterface
{
	private $smsController;
	private $emailController;

	/**
	 * Request-scoped memo of service / order rows.
	 *
	 * handle() fans out to sendSms()/sendEmail()/sendTelegram()/sendTelegramChannel(), and each
	 * of them used to run its own Service::find() and Order::find() for the very same ids — up
	 * to four identical service SELECTs and three identical order SELECTs for one order event.
	 * Nothing in this handler writes to those tables and no data_model_* filter is registered
	 * anywhere, so one read per id is equivalent to re-reading.
	 *
	 * @var array<string, object|null>
	 */
	private $service_rows = [];
	private $order_rows = [];

	/**
	 * was: Service::find($service_id) — only ->name is read by the callers.
	 *
	 * @param mixed $service_id
	 * @return object|null
	 */
	private function getServiceRow($service_id)
	{
		global $wpdb;
		$key = (int) $service_id;
		if (!array_key_exists($key, $this->service_rows)) {
			$this->service_rows[$key] = $wpdb->get_row($wpdb->prepare(
				"SELECT id, name FROM {$wpdb->prefix}samyar_services WHERE id = %d LIMIT 1",
				$key
			));
		}
		return $this->service_rows[$key];
	}

	/**
	 * was: Order::find($order_id) — only id / uid / link / charge are read by the callers.
	 *
	 * @param mixed $order_id
	 * @return object|null
	 */
	private function getOrderRow($order_id)
	{
		global $wpdb;
		$key = (int) $order_id;
		if (!array_key_exists($key, $this->order_rows)) {
			$this->order_rows[$key] = $wpdb->get_row($wpdb->prepare(
				"SELECT id, uid, link, charge FROM {$wpdb->prefix}samyar_orders WHERE id = %d LIMIT 1",
				$key
			));
		}
		return $this->order_rows[$key];
	}

	public function __construct(smsController $sms, emailController $email)
	{
		$this->smsController = $sms;
		$this->emailController = $email;
	}

	/**
	 * Processes the new API order notification for admins.
	 *
	 * @param array $info Information about the order.
	 * Expected keys: 'is_custom', 'order-id', 'service-id', 'quantity', 'amount'.
	 */
	public function handle(array $info): void
	{
		$this->sendSms($info);
		$this->sendEmail($info);
		$this->sendTelegram($info);
		$this->sendTelegramChannel($info);
	}

	/**
	 * Sends an SMS notification to admins.
	 */
	private function sendSms(array $info): void
	{
		// if (!$this->smsController->is_enabled()) return;

		$is_custom = $info['is_custom'] ?? false;
		$pattern_code = '';

		if ($is_custom) {
			// اگر سرویس دستی است
			$pattern_code = kando_get_option('send-order-to-admin-for-custom-pattern');
		} else {
			// اگر سرویس اتوماتیک است
			$send_sms_to_admin = kando_get_option('send-order-to-admin-by-api-pattern');
			if ($send_sms_to_admin) {
				$pattern_code = kando_get_option('send-order-to-admin-pattern');
			}
		}

		if (empty($pattern_code)) return;

		$service = $this->getServiceRow($info['service-id']);
		$input_data = [
			"order-id" => $info['order-id'],
			"service-name" => $service ? $service->name : '',
			"quantity" => $info['quantity'],
			"amount" => str_replace('&nbsp;', ' ', $info['amount'])
		];

		$admin_mobiles = get_admins_mobile_number();
		if (is_array($admin_mobiles)) {
			foreach ($admin_mobiles as $number) {
				$this->smsController->addToQueue($number, $pattern_code, $input_data);
			}
		}
	}

	/**
	 * Sends an Email notification to admins.
	 */
	private function sendEmail(array $info): void
	{
		// if (!$this->emailController->is_enabled()) return;

		$is_custom = $info['is_custom'] ?? false;
		$should_send = false;

		if ($is_custom) {
			// اگر سرویس دستی است
			$should_send = (kando_get_option('enable-email-send-order-to-admin-for-custom') == 1);
		} else {
			// اگر سرویس اتوماتیک است
			$is_enabled = (kando_get_option('enable-email-send-order-to-admin') == 1);
			$send_to_admin = (kando_get_option('email-send-order-to-admin-by-api-pattern') == 1);
			$should_send = $is_enabled && $send_to_admin;
		}

		if (!$should_send) return;

		$service = $this->getServiceRow($info['service-id']);
		$order = $this->getOrderRow($info['order-id']);
		$mobile = $order ? get_user_meta($order->uid, 'mobile', true) : '';

		$input_data = [
			"order-id" => $info['order-id'],
			"service-name" => $service ? $service->name : '',
			"link" => $order ? $order->link : '',
			"quantity" => $info['quantity'],
			"amount" => str_replace('&nbsp;', ' ', $info['amount']),
			"mobile-number" => $mobile
		];

		$admin_ids = kando_get_admins_ids();
		if (is_array($admin_ids)) {
			foreach ($admin_ids as $user_id) {
				$this->emailController->send_email('new-order-to-admin', $user_id, $input_data);
			}
		}
	}

	/**
	 * Sends a Telegram notification to admins.
	 */
	private function sendTelegram(array $info): void
	{
		if (!class_exists('Telegram')) return;

		$token = kando_get_option('telegram-bot-token');
		$is_telegram_enabled = kando_get_option('telegram-notification-enable') == 1;
		if (empty($token) || !$is_telegram_enabled) return;

		$is_custom = $info['is_custom'] ?? false;
		$message_template_key = '';
		$recipient_id = null;

		if ($is_custom) {
			// سرویس دستی
			if (kando_get_option('telegram-send-order-to-admin-for-custom-enable') == 1) {
				$message_template_key = 'telegram-send-order-to-admin-for-custom-template';
				$recipient_id = kando_get_option('telegram-chanel-id-for-custom');
			}
		} else {
			// سرویس اتوماتیک
			$is_general_enabled = kando_get_option('telegram-send-order-to-admin-enable') == 1;
			$is_api_enabled = kando_get_option('telegram-send-order-to-admin-by-api') == 1;
			if ($is_general_enabled && $is_api_enabled) {
				$message_template_key = 'telegram-send-order-to-admin-template';
				$recipient_id = kando_robot_admins_telegram_id(); // Can be an array
			}
		}

		if (empty($message_template_key) || empty($recipient_id)) return;

		$service = $this->getServiceRow($info['service-id']);
		$order = $this->getOrderRow($info['order-id']);
		$user = $order ? get_user_by('ID', $order->uid) : null;
		$company_name = kando_get_option('website-title', get_option('blogname'));

		$message_template = kando_robot_get_telegram_template($message_template_key);
		$message = str_replace(
			['[order-id]', '[service-name]', '[quantity]', '[amount]', '[site_title]', '[order_link]', '[user_fullname]'],
			[
				$info['order-id'],
				$service ? $service->name : '',
				$info['quantity'],
				str_replace('&nbsp;', ' ', $info['amount']),
				$company_name,
				$order ? $order->link : '',
				$user ? $user->display_name : ''
			],
			$message_template
		);

		// Handle single or multiple recipients
		if (is_array($recipient_id)) {
			foreach ($recipient_id as $id) {
				notificationController::getInstance()->addToQueue($id, $message);
			}
		} else {
			notificationController::getInstance()->addToQueue($recipient_id, $message);
		}
	}

	/**
	 * Sends a notification about the new order to the public Telegram channel.
	 * No order link, order id, or customer name/id is included.
	 * Works for API orders, controlled by its own setting (shared with manual orders).
	 */
	private function sendTelegramChannel(array $info): void
	{
		if (!class_exists('Telegram')) return;

		$token = kando_get_option('telegram-bot-token');
		$is_telegram_enabled = kando_get_option('telegram-notification-enable') == 1;
		$is_channel_enabled = kando_get_option('telegram-send-order-to-chanel-enable') == 1;
		$channel_id = kando_get_option('telegram-order-chanel-id');

		if (!$is_telegram_enabled || !$is_channel_enabled || empty($token) || empty($channel_id)) {
			return;
		}

		$service = $this->getServiceRow($info['service-id']);
		$company_name = kando_get_option('website-title', get_option('blogname'));

		// دریافت اطلاعات سفارش برای استخراج مبلغ پایه (دلار)
		$order = $this->getOrderRow($info['order-id']);
		$display_amount = str_replace('&nbsp;', ' ', $info['amount']); // مقدار پیش‌فرض ارسالی (دلار)

		if ($order) {
			// تبدیل قیمت پایه (دلار) به ارز نمایشی سایت (افغانی) با استفاده از کنترلر قیمت
			$formatted_price = \samyar\priceController::kandoFormatPrice((float)$order->charge, false);
			$display_amount = str_replace('&nbsp;', ' ', $formatted_price['price_for_show_formatted']);
		}

		$message_template = kando_robot_get_telegram_template('telegram-send-to-chanel-order-template');
		$message = str_replace(
			['[service-name]', '[quantity]', '[amount]', '[site_title]'],
			[
				$service ? $service->name : '',
				$info['quantity'],
				$display_amount,
				$company_name
			],
			$message_template
		);

		notificationController::getInstance()->addToQueue($channel_id, $message);
	}
}