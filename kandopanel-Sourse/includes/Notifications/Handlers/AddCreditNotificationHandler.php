<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use emailController;
use kandopanel\queueController;
use samyar\smsController;

/**
 * Class AddCreditNotificationHandler
 *
 * Handles sending notifications to admins when a user adds credit to their account.
 */
class AddCreditNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * Processes the add credit notification for admins.
     *
     * @param array $info Information about the transaction.
     * Expected keys: 'user_id', 'amount'.
     */
    public function handle(array $info): void
    {
        $this->sendSms($info);
        $this->sendEmail($info);
        $this->sendTelegram($info);
    }

    /**
     * Sends an SMS notification to admins.
     */
    private function sendSms(array $info): void
    {
        // if (!$this->smsController->is_enabled()) return;

        $pattern_code = kando_get_option('sms-add-credit-pattern');
        if (empty($pattern_code)) {
            return;
        }

        $user = get_user_by('ID', $info['user_id']);
        if (!$user) return;

        $input_data = [
            'fullname' => $user->display_name,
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

        if (kando_get_option('enable-email-add-credit') != 1) {
            return;
        }

        $user = get_user_by('ID', $info['user_id']);
        if (!$user) return;

        $input_data = [
            'fullname' => $user->display_name,
            "amount" => str_replace('&nbsp;', ' ', $info['amount'])
        ];

        $admin_ids = kando_get_admins_ids();
        if (is_array($admin_ids)) {
            foreach ($admin_ids as $user_id) {
                $this->emailController->send_email('add-credit', $user_id, $input_data);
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
        $is_add_credit_enabled = kando_get_option('telegram-add-credit-enable') == 1;

        if (!$is_telegram_enabled || !$is_add_credit_enabled || empty($token)) {
            return;
        }

        $user = get_user_by('ID', $info['user_id']);
        if (!$user) return;

        $company_name = kando_get_option('website-title', get_option('blogname'));
        $message_template = kando_robot_get_telegram_template('telegram-add-credit-template');
        $message = str_replace(
            ['[fullname]', '[amount]', '[site_title]'],
            [$user->display_name, str_replace('&nbsp;', ' ', $info['amount']), $company_name],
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
