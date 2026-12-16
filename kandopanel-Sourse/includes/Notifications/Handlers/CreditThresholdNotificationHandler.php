<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class CreditThresholdNotificationHandler
 *
 * Handles notifications when a user's credit balance reaches a predefined threshold.
 */
class CreditThresholdNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * Processes the credit threshold notification.
     *
     * @param array $info Information about the user's credit.
     * Expected keys: 'credit_threshold_flag', 'user_id', 'credit_threshold', 'balance', 'credit_link', 'mobile'.
     */
    public function handle(array $info): void
    {
        // اگر فلگ مربوط به ارسال نوتیفیکیشن قبلا ثبت شده، هیچ کاری انجام نده
        if ($info['credit_threshold_flag']) {
            return;
        }

        $this->sendSms($info);
        $this->sendEmail($info);
        $this->sendTelegram($info);

        // پس از ارسال نوتیفیکیشن‌ها، فلگ را آپدیت کن تا دوباره ارسال نشود
        update_user_meta($info['user_id'], 'credit_threshold_flag', 1);

        // اجرای هوک وردپرس
        do_action('kando_credit_threshold_in_api', $info['user_id'], $info['credit_threshold'], $info['balance'], $info['credit_link']);
    }

    /**
     * Sends an SMS notification.
     */
    private function sendSms(array $info): void
    {
        // if (!$this->smsController->is_enabled()) return;

        $pattern = kando_get_option('sms-credit-threshold-pattern');
        if (empty($pattern) || empty($info['mobile'])) {
            return;
        }

        $input_data = [
            "credit_threshold" => str_replace('&nbsp;', ' ', $info['credit_threshold']),
            "balance" => str_replace('&nbsp;', ' ', $info['balance']),
            "credit_link" => $info['credit_link']
        ];
        $this->smsController->addToQueue($info['mobile'], $pattern, $input_data);
    }

    /**
     * Sends an Email notification.
     */
    private function sendEmail(array $info): void
    {
        // if (!$this->emailController->is_enabled()) return;

        if (kando_get_option('enable-email-credit-threshold') != 1) {
            return;
        }

        $user = get_user_by('ID', $info['user_id']);
        if (!$user || empty($user->user_email)) {
            return;
        }

        $input_data = [
            "credit_threshold" => str_replace('&nbsp;', ' ', $info['credit_threshold']),
            "balance" => str_replace('&nbsp;', ' ', $info['balance']),
            "credit_link" => $info['credit_link']
        ];
        $this->emailController->send_email('credit-threshold', $info['user_id'], $input_data);
    }

    /**
     * Sends a Telegram notification.
     */
    private function sendTelegram(array $info): void
    {
        if (!class_exists('Telegram')) {
            return;
        }

        $token = kando_get_option('telegram-bot-token');
        $is_telegram_enabled = kando_get_option('telegram-notification-enable') == 1;
        $is_threshold_enabled = kando_get_option('telegram-credit-threshold-enable') == 1;

        if (!$is_telegram_enabled || !$is_threshold_enabled || empty($token)) {
            return;
        }

        $telegram_id = get_user_meta($info['user_id'], 'telegram_id', true);
        if (empty($telegram_id)) {
            return;
        }

        $company_name = kando_get_option('website-title', get_option('blogname'));
        $message_template = kando_robot_get_telegram_template('telegram-credit-threshold-template');
        $message = str_replace(
            ['[credit_threshold]', '[balance]', '[credit_link]', '[site_title]'],
            [str_replace('&nbsp;', ' ', $info['credit_threshold']), str_replace('&nbsp;', ' ', $info['balance']), $info['credit_link'], $company_name],
            $message_template
        );
        notificationController::getInstance()->addToQueue($telegram_id, $message);
    }
}
