<?php


namespace samyar\Notifications\Handlers;

use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;

/**
 * Class KandoAuthSendToAdminPatternNotificationHandler
 *
 * Handles sending a notification to admins when a user submits documents for verification.
 */
class KandoAuthSendToAdminPatternNotificationHandler implements NotificationHandlerInterface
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
     * Processes the new identity verification submission notification for admins.
     *
     * @param array $info Information about the submission.
     * Expected keys: 'fullname', 'info-type'.
     */
    public function handle(array $info): void
    {
        // This handler only sends SMS to admins.
        // if (!$this->smsController->is_enabled()) return;

        $pattern = kando_get_option('kando-auth-send-to-admin-pattern');
        if (empty($pattern)) {
            return;
        }

        $input_data = [
            "fullname" => $info['fullname'],
            "info-type" => $info['info-type']
        ];

        $admin_mobiles = get_admins_mobile_number();
        if (is_array($admin_mobiles)) {
            foreach ($admin_mobiles as $number) {
                $this->smsController->addToQueue($number, $pattern, $input_data);
            }
        }
    }
}
