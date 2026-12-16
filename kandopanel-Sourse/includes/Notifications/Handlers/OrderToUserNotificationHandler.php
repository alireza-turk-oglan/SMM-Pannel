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
 * Class OrderToUserNotificationHandler
 *
 * Handles sending a new order confirmation to the user who placed it.
 */
class OrderToUserNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * Processes the new order confirmation for the user.
     *
     * @param array $info Information about the order and user.
     * Expected keys: 'order-id', 'user-id', 'amount', 'balance'.
     */
    public function handle(array $info): void
    {
        $this->sendSms($info);
        $this->sendEmail($info);
        $this->sendTelegram($info);
    }

    /**
     * Sends an SMS notification to the user.
     */
    private function sendSms(array $info): void
    {
        // if (!$this->smsController->is_enabled()) return;

        $pattern_code = kando_get_option('send-order-to-user-pattern');
        if (empty($pattern_code)) {
            return;
        }

        $mobile = get_user_meta($info['user-id'], 'mobile', true);
        if (empty($mobile)) {
            return;
        }

        $input_data = ["order-id" => $info['order-id']];
        $this->smsController->addToQueue($mobile, $pattern_code, $input_data);
    }

    /**
     * Sends an Email notification to the user.
     */
    private function sendEmail(array $info): void
    {
        // if (!$this->emailController->is_enabled()) return;

        if (kando_get_option('enable-email-send-order-to-user') != 1) {
            return;
        }

        $user = get_user_by('ID', $info['user-id']);
        if (!$user || empty($user->user_email)) {
            return;
        }

        $input_data = [
            "order-id" => $info['order-id'],
            "amount" => $info['amount'],
            "balance" => $info['balance']
        ];

        $this->emailController->send_email('order-to-user', $info['user-id'], $input_data);
    }

    /**
     * Sends a Telegram notification to the user.
     */
    private function sendTelegram(array $info): void
    {
        global $wpdb;
        if (!class_exists('Telegram')) return;

        $token = kando_get_option('telegram-bot-token');
        $is_telegram_enabled = kando_get_option('telegram-notification-enable') == 1;
        $is_order_to_user_enabled = kando_get_option('telegram-send-order-to-user-enable') == 1;

        if (!$is_telegram_enabled || !$is_order_to_user_enabled || empty($token)) {
            return;
        }

        $telegram_id = get_user_meta($info['user-id'], 'telegram_id', true);
        if (empty($telegram_id)) {
            return;
        }

        // was: Order::find($info['order-id']) — only id / service_id / link / quantity are read.
        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT id, service_id, link, quantity FROM {$wpdb->prefix}samyar_orders WHERE id = %d LIMIT 1",
            $info['order-id']
        ));
        if (!$order) return;

        // was: Service::find($order->service_id) — only ->name is read below.
        $service = $wpdb->get_row($wpdb->prepare(
            "SELECT id, name FROM {$wpdb->prefix}samyar_services WHERE id = %d LIMIT 1",
            $order->service_id
        ));
        $company_name = kando_get_option('website-title', get_option('blogname'));

        $message_template = kando_robot_get_telegram_template('telegram-send-order-to-user-template');
        $message = str_replace(
            ['[order-id]', '[site_title]', '[order_link]', '[quantity]', '[service-name]'],
            [
                $info['order-id'],
                $company_name,
                $order->link,
                $order->quantity,
                $service ? $service->name : ''
            ],
            $message_template
        );

        notificationController::getInstance()->addToQueue($telegram_id, $message);
    }
}
