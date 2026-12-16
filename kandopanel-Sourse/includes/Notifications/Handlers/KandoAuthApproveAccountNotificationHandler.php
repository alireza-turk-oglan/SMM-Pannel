<?php


namespace samyar\Notifications\Handlers;

use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;

/**
 * Class KandoAuthApproveAccountNotificationHandler
 *
 * Handles sending a notification to a user about the status of their identity verification.
 */
class KandoAuthApproveAccountNotificationHandler implements NotificationHandlerInterface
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
     * Processes the identity verification result notification.
     *
     * @param array $info Information about the verification.
     * Expected keys: 'display_name', 'info-type', 'result', 'mobile'.
     */
    public function handle(array $info): void
    {
        // This handler only sends SMS.
        // if (!$this->smsController->is_enabled()) return;

        $pattern = kando_get_option('kando-auth-send-to-user-pattern');
        if (empty($pattern) || empty($info['mobile'])) {
            return;
        }

        $input_data = [
            "fullname" => $info['display_name'],
            "info-type" => $info['info-type'],
            "result" => $info['result']
        ];

        $this->smsController->addToQueue($info['mobile'], $pattern, $input_data);
    }
}
