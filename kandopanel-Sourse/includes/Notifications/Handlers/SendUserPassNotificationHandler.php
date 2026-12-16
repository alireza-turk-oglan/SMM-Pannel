<?php


namespace samyar\Notifications\Handlers;

use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;

// Even if not used, we keep it for consistency with the Factory

/**
 * Class SendUserPassNotificationHandler
 *
 * Handles sending username and password to a user via SMS.
 */
class SendUserPassNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;

    /**
     * Constructor.
     *
     * @param smsController $sms The SMS service instance.
     * @param emailController $email The Email service instance (not used in this handler).
     */
    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
    }

    /**
     * Processes the send user/pass notification.
     *
     * @param array $info Information for the notification.
     * Expected keys: 'mobile-number', 'password', 'user_id', 'fullname'.
     */
    public function handle(array $info): void
    {
        // ارسال پیامک
        // if ($this->smsController->is_enabled()) { // A better check
        $pattern_code = kando_get_option('sms-user-pass-pattern');
        if (!empty($pattern_code) && !empty($info['mobile-number'])) {
            $input_data = [
                'username' => $info['mobile-number'],
                'password' => $info['password']
            ];
            $this->smsController->addToQueue($info['mobile-number'], $pattern_code, $input_data);
        }
        // }

        // اجرای هوک وردپرس
        do_action('kando_after_welcome', $info['user_id'], $info['fullname']);
    }
}
