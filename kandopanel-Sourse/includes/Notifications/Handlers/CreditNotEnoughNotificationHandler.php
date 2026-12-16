<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class CreditNotEnoughNotificationHandler
 *
 * Handles notifications when a user's credit is insufficient for an order.
 */
class CreditNotEnoughNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * Processes the insufficient credit notification.
     *
     * @param array $info Information about the user and order.
     * Expected keys: 'credit_flag', 'user_id', 'order-price', 'balance', 'mobile'.
     */
    public function handle(array $info): void
    {
        // اگر فلگ مربوط به ارسال نوتیفیکیشن قبلا ثبت شده، هیچ کاری انجام نده
        if ($info['credit_flag']) {
            return;
        }

        $this->sendSms($info);
        $this->sendEmail($info);
        $this->sendTelegram($info);

        // پس از ارسال نوتیفیکیشن‌ها، فلگ را آپدیت کن تا دوباره ارسال نشود
        update_user_meta($info['user_id'], 'credit_flag', 1);

        // اجرای هوک وردپرس
        do_action('kando_not_credit_in_api', $info['user_id'], $info['order-price'], $info['balance']);
    }

    /**
     * Sends an SMS notification.
     */
    private function sendSms(array $info): void
    {
        // if (!$this->smsController->is_enabled()) return;

        $pattern = kando_get_option('sms-credit-not-enough-pattern');
        if (empty($pattern) || empty($info['mobile'])) {
            return;
        }

        $input_data = ["order-price" => str_replace('&nbsp;', ' ', $info['order-price']), "balance" => str_replace('&nbsp;', ' ', $info['balance'])];
        $this->smsController->addToQueue($info['mobile'], $pattern, $input_data);
    }

    /**
     * Sends an Email notification.
     */
    private function sendEmail(array $info): void
    {
        // if (!$this->emailController->is_enabled()) return;

        if (kando_get_option('enable-email-credit-not-enough') != 1) {
            return;
        }

        $user = get_user_by('ID', $info['user_id']);
        if (!$user || empty($user->user_email)) {
            return;
        }

        $input_data = ["order-price" => str_replace('&nbsp;', ' ', $info['order-price']), "balance" => str_replace('&nbsp;', ' ', $info['balance'])];
        $this->emailController->send_email('credit-not-enough', $info['user_id'], $input_data);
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
        $is_credit_not_enough_enabled = kando_get_option('telegram-credit-not-enough-enable') == 1;

        if (!$is_telegram_enabled || !$is_credit_not_enough_enabled || empty($token)) {
            return;
        }

        $telegram_id = get_user_meta($info['user_id'], 'telegram_id', true);
        if (empty($telegram_id)) {
            return;
        }

        $company_name = kando_get_option('website-title', get_option('blogname'));
        $message_template = kando_robot_get_telegram_template('telegram-credit-not-enough-template');
        $message = str_replace(
            ['[order-price]', '[balance]', '[site_title]'],
            [str_replace('&nbsp;', ' ', $info['order-price']), str_replace('&nbsp;', ' ', $info['balance']), $company_name],
            $message_template
        );
        notificationController::getInstance()->addToQueue($telegram_id, $message);
    }
}
