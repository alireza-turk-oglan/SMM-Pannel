<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class EnableDisableServiceNotificationHandler
 *
 * Handles sending a notification to a Telegram channel when a service is enabled or disabled.
 */
class EnableDisableServiceNotificationHandler implements NotificationHandlerInterface
{
    /**
     * Constructor. The parameters are accepted for consistency with the factory but are not used.
     *
     * @param smsController $sms The SMS service instance (unused).
     * @param emailController $email The Email service instance (unused).
     */
    public function __construct(smsController $sms, emailController $email)
    {
        // Dependencies are not used in this specific handler.
    }

    /**
     * Processes the service status change notification.
     *
     * @param array $info Information about the service.
     * Expected keys: 'service-id', 'service-name', 'service-min', 'service-max',
     * 'service-price', 'category-name', 'status'.
     */
    public function handle(array $info): void
    {
        if (!class_exists('Telegram')) {
            return;
        }

        $token = kando_get_option('telegram-bot-token');
        $is_telegram_enabled = kando_get_option('telegram-notification-enable') == 1;
        $is_channel_enabled = kando_get_option('telegram-send-to-chanel-enable') == 1;
        $channel_id = kando_get_option('telegram-chanel-id');

        if (!$is_telegram_enabled || !$is_channel_enabled || empty($token) || empty($channel_id)) {
            return;
        }

        $company_name = kando_get_option('website-title', get_option('blogname'));
        $message_template = kando_robot_get_telegram_template('telegram-send-to-chanel-enable-service-template');

        $replacements = [
            '[service_id]' => $info['service-id'],
            '[service_name]' => $info['service-name'],
            '[site_title]' => $company_name,
            '[service_min]' => $info['service-min'],
            '[service_max]' => $info['service-max'],
            '[service_price]' => str_replace('&nbsp;', ' ', $info['service-price']),
            '[category_name]' => $info['category-name'],
            '[status]' => $info['status'], // e.g., "فعال" or "غیرفعال"
        ];

        $message = str_replace(array_keys($replacements), array_values($replacements), $message_template);

        notificationController::getInstance()->addToQueue($channel_id, $message);
    }
}
