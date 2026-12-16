<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class ErrorInSmsNotificationHandler
 *
 * Handles sending a notification to admins when an error occurs in the SMS service.
 */
class ErrorInSmsNotificationHandler implements NotificationHandlerInterface
{
    private $emailController;

    /**
     * Constructor.
     *
     * @param smsController $sms The SMS service instance (not used in this handler).
     * @param emailController $email The Email service instance.
     */
    public function __construct(smsController $sms, emailController $email)
    {
        $this->emailController = $email;
    }

    /**
     * Processes the SMS error notification for admins.
     *
     * @param array $info Information about the error. Expected key: 'error'.
     */
    public function handle(array $info): void
    {
        $this->sendEmail($info);
        $this->sendTelegram($info);
    }

    /**
     * Sends an Email notification to admins.
     */
    private function sendEmail(array $info): void
    {
        // if (!$this->emailController->is_enabled()) return;

        $email_data = ["error" => $info['error']];
        $admin_ids = kando_get_admins_ids();

        if (is_array($admin_ids)) {
            foreach ($admin_ids as $user_id) {
                $this->emailController->send_email('error-in-sms-to-admin', $user_id, $email_data);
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

        if (!$is_telegram_enabled || empty($token)) {
            return;
        }

        $company_name = kando_get_option('website-title', get_option('blogname'));
        $message_template = kando_robot_get_telegram_template('telegram-error-in-sms-template');
        $message = str_replace(
            ['[error]', '[site_title]'],
            [$info['error'], $company_name],
            $message_template
        );

        $admin_telegram_ids = kando_robot_admins_telegram_id();
        if (is_array($admin_telegram_ids)) {
            foreach ($admin_telegram_ids as $id) {
                notificationController::getInstance()->addToQueue($id, $message);
            }
        }
    }
}
