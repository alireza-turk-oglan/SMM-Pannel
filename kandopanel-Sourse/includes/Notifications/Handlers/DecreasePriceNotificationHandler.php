<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class DecreasePriceNotificationHandler
 *
 * Handles sending a notification to a Telegram channel when a service price decreases.
 */
class DecreasePriceNotificationHandler implements NotificationHandlerInterface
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
     * Processes the price decrease notification.
     *
     * @param array $info Information about the service and price change.
     * Expected keys: 'before-price', 'after-price', 'service-id', 'service-name',
     * 'service-min', 'service-max', 'category-name'.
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
        // The only difference from the previous handler is the template key.
        $message_template = kando_robot_get_telegram_template('telegram-send-to-chanel-decrease-price-template');

        $replacements = [
            '[before_price]' => str_replace('&nbsp;', ' ', $info['before-price']),
            '[after_price]' => str_replace('&nbsp;', ' ', $info['after-price']),
            '[service_id]' => $info['service-id'],
            '[service_name]' => $info['service-name'],
            '[service_min]' => $info['service-min'],
            '[service_max]' => $info['service-max'],
            '[category_name]' => $info['category-name'],
            '[site_title]' => $company_name,
        ];

        $message = str_replace(array_keys($replacements), array_values($replacements), $message_template);
        $message = str_replace('&nbsp;', '', $message); // Clean up non-breaking spaces

        notificationController::getInstance()->addToQueue($channel_id, $message);
    }
}
