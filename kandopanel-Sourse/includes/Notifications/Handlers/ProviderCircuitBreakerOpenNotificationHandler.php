<?php

namespace samyar\Notifications\Handlers;

use samyar\Notifications\NotificationHandlerInterface;
use emailController;
use samyar\smsController;

/**
 * Class ProviderCircuitBreakerOpenNotificationHandler
 *
 * وقتی یک provider به‌خاطر شکست‌های پیاپی موقتاً غیرفعال (circuit breaker باز) می‌شود،
 * به ادمین اطلاع می‌دهد (پیامک و/یا ایمیل) تا در صورت لزوم بررسی دستی انجام شود.
 *
 * Expected keys in $info:
 *   'provider_id'      (int)
 *   'provider_name'    (string)
 *   'failures'         (int)    تعداد شکست‌های پیاپی
 *   'cooldown_minutes' (int)    مدت (به دقیقه) که provider غیرفعال می‌ماند
 */
class ProviderCircuitBreakerOpenNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    public function handle(array $info): void
    {
        $this->sendSms($info);
        $this->sendEmail($info);
    }

    /**
     * ارسال پیامک به ادمین‌ها.
     */
    private function sendSms(array $info): void
    {
        if (kando_get_option('enable-sms-circuit-breaker-open', 0) != 1) {
            return;
        }

        $pattern_code = kando_get_option('sms-circuit-breaker-open-pattern');
        if (empty($pattern_code)) {
            return;
        }

        $input_data = [
            'provider-name'    => $info['provider_name'] ?? '',
            'provider-id'      => $info['provider_id'] ?? '',
            'failures'         => $info['failures'] ?? '',
            'cooldown-minutes' => $info['cooldown_minutes'] ?? '',
        ];

        $admin_mobiles = get_admins_mobile_number();
        if (is_array($admin_mobiles)) {
            foreach ($admin_mobiles as $number) {
                $this->smsController->addToQueue($number, $pattern_code, $input_data);
            }
        }
    }

    /**
     * ارسال ایمیل به ادمین‌ها.
     */
    private function sendEmail(array $info): void
    {
        // پیش‌فرض فعال است چون این یک نوتیف اپراسیونی مهم است (برخلاف add-credit که پیش‌فرض غیرفعال است)
        if (kando_get_option('enable-email-circuit-breaker-open', 1) != 1) {
            return;
        }

        $input_data = [
            'provider-name'    => $info['provider_name'] ?? '',
            'provider-id'      => $info['provider_id'] ?? '',
            'failures'         => $info['failures'] ?? '',
            'cooldown-minutes' => $info['cooldown_minutes'] ?? '',
        ];

        $admin_ids = kando_get_admins_ids();
        if (is_array($admin_ids)) {
            foreach ($admin_ids as $user_id) {
                $this->emailController->send_email('circuit-breaker-open', $user_id, $input_data);
            }
        }
    }
}
