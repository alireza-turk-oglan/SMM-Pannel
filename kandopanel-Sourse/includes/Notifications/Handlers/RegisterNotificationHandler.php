<?php

namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class RegisterNotificationHandler
 *
 * Handles sending notifications to admins when a new user registers.
 */
class RegisterNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    /**
     * Constructor.
     *
     * @param smsController   $sms   The SMS service instance.
     * @param emailController $email The Email service instance.
     */
    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * Processes the new user registration notification.
     *
     * @param array $info Information about the newly registered user.
     * Expected keys: 'fullname', 'mobile-number', 'user_id'.
     */
    public function handle(array $info): void
    {
        // ارسال نوتیفیکیشن از طریق کانال‌های مختلف
        $this->sendSms($info);
        $this->sendEmail($info);
        $this->sendTelegram($info);

        // اجرای هوک وردپرس پس از اتمام کار
        do_action('kando_after_success_user_registration', $info['user_id']);
    }

    /**
     * Sends SMS notification to admins.
     */
    private function sendSms(array $info): void
    {
        // در کنترلرهای جدید، بهتر است متدی مانند is_enabled() برای بررسی فعال بودن سرویس وجود داشته باشد
        // if (!$this->smsController->is_enabled()) return; // An example of a better check

        $patternCode = kando_get_option('sms-new-registration-pattern');
        if (empty($patternCode)) {
            return;
        }

        $inputData = ['fullname' => $info['fullname'], "mobile-number" => $info['mobile-number']];
        $adminMobiles = get_admins_mobile_number();

        if (is_array($adminMobiles)) {
            foreach ($adminMobiles as $number) {
                $this->smsController->addToQueue($number, $patternCode, $inputData);
            }
        }
    }

    /**
     * Sends Email notification to admins.
     */
    private function sendEmail(array $info): void
    {
        // if (!$this->emailController->is_enabled()) return; // An example of a better check

        if (kando_get_option('enable-email-new-registration') != 1) {
            return;
        }

        $inputData = ['fullname' => $info['fullname'], "mobile-number" => $info['mobile-number']];
        $adminIds = kando_get_admins_ids();

        if (is_array($adminIds)) {
            foreach ($adminIds as $userId) {
                $this->emailController->send_email('new-register', $userId, $inputData);
            }
        }
    }

    /**
     * Sends Telegram notification to admins.
     */
    private function sendTelegram(array $info): void
    {
        if (!class_exists('Telegram')) {
            return;
        }

        $token = kando_get_option('telegram-bot-token');
        $isTelegramEnabled = kando_get_option('telegram-notification-enable') == 1;
        $isRegistrationEnabled = kando_get_option('telegram-new-registration-enable') == 1;

        if (!$isTelegramEnabled || !$isRegistrationEnabled || empty($token)) {
            return;
        }

        $user = get_user_by('ID', $info['user_id']);
        $mobile = get_user_meta($info['user_id'], 'mobile', true);
        $siteTitle = kando_get_option('website-title', get_option('blogname'));

        $messageTemplate = kando_robot_get_telegram_template('telegram-new-registration-template');
        $message = str_replace(
            ['[fullname]', '[mobile-number]', '[site_title]'],
            [$user->display_name, $mobile, $siteTitle],
            $messageTemplate
        );

        $adminTelegramIds = kando_robot_admins_telegram_id();
        if (is_array($adminTelegramIds)) {
            foreach ($adminTelegramIds as $chatId) {
                // Call the queue controller directly
                notificationController::getInstance()->addToQueue($chatId, $message);
            }
        }
    }
}
