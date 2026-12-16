<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class ProviderCreditNotEnoughNotificationHandler
 *
 * Handles notifications sent to admins when a service provider's credit is low.
 */
class ProviderCreditNotEnoughNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * Processes the provider insufficient credit notification.
     *
     * @param array $info Information about the provider.
     * Expected keys: 'provider_id', 'provider_name', 'provider_link'.
     */
	public function handle(array $info): void
	{
		$transient_name = 'credit_flag_cooldown_' . $info['provider_id'];

		// اگر ترانزینت وجود دارد (یعنی در بازه زمانی تعیین شده هستیم)، کاری انجام نده
		if ( get_transient( $transient_name ) ) {
			return;
		}

		$this->sendSms($info);
		$this->sendEmail($info);
		$this->sendTelegram($info);

		// تنظیم ترانزینت برای جلوگیری از ارسال مجدد تا ۱۲ ساعت آینده
		// 12 * HOUR_IN_SECONDS = 43200 ثانیه
		set_transient( $transient_name, 1, 12 * HOUR_IN_SECONDS );
	}

    /**
     * Sends an SMS notification to admins.
     */
    private function sendSms(array $info): void
    {
        // if (!$this->smsController->is_enabled()) return;

        $pattern = kando_get_option('sms-provider-credit-not-enough-pattern');
        if (empty($pattern)) {
            return;
        }

        $input_data = [
            "provider-name" => $info['provider_name'],
            "provider-id" => $info['provider_id']
        ];

        $admin_mobiles = get_admins_mobile_number();
        if (is_array($admin_mobiles)) {
            foreach ($admin_mobiles as $number) {
                $this->smsController->addToQueue($number, $pattern, $input_data);
            }
        }
    }

    /**
     * Sends an Email notification to admins.
     */
    private function sendEmail(array $info): void
    {
        // if (!$this->emailController->is_enabled()) return;

        if (kando_get_option('enable-email-provider-credit-not-enough') != 1) {
            return;
        }

        $input_data = [
            "provider-name" => $info['provider_name'],
            "provider-id" => $info['provider_id'],
            "provider-link" => $info['provider_link']
        ];

        $admin_ids = kando_get_admins_ids();
        if (is_array($admin_ids)) {
            foreach ($admin_ids as $user_id) {
                $this->emailController->send_email('provider-credit-not-enough', $user_id, $input_data);
            }
        }
    }

    /**
     * Sends a Telegram notification to admins.
     */
    private function sendTelegram(array $info): void
    {
        if (!class_exists('Telegram')) {
            return;
        }

        $token = kando_get_option('telegram-bot-token');
        $is_telegram_enabled = kando_get_option('telegram-notification-enable') == 1;
        $is_provider_credit_enabled = kando_get_option('telegram-provider-credit-not-enough-enable') == 1;

        if (!$is_telegram_enabled || !$is_provider_credit_enabled || empty($token)) {
            return;
        }

        $company_name = kando_get_option('website-title', get_option('blogname'));
        $message_template = kando_robot_get_telegram_template('telegram-provider-credit-not-enough-template');
        $message = str_replace(
            ['[provider-name]', '[provider-id]', '[provider-link]', '[site_title]'],
            [$info['provider_name'], $info['provider_id'], $info['provider_link'], $company_name],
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
