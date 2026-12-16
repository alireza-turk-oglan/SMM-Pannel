<?php


namespace samyar\Notifications\Handlers;

use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;

// Maintained for consistency with the Factory

/**
 * Class WelcomeNotificationHandler
 *
 * Handles sending a welcome SMS to a new user.
 */
class WelcomeNotificationHandler implements NotificationHandlerInterface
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
     * Processes the welcome notification.
     *
     * @param array $info Information for the notification.
     * Expected keys: 'fullname', 'mobile-number', 'user_id'.
     */
    public function handle(array $info): void
    {
        // if ($this->smsController->is_enabled()) { // A better check
        $pattern_code = kando_get_option('sms-welcome-pattern');
        if (!empty($pattern_code) && !empty($info['mobile-number'])) {
            $input_data = ['fullname' => $info['fullname']];
            $this->smsController->addToQueue($info['mobile-number'], $pattern_code, $input_data);
        }
        // }

        // Fire the WordPress hook
        do_action('kando_after_welcome', $info['user_id'], $info['fullname']);
    }
}
