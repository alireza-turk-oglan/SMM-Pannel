<?php


namespace samyar\Notifications\Handlers;

use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;

/**
 * Class KandoAffiliateSendToAdminNotificationHandler
 *
 * Handles sending a notification to admins when a new user registers as an affiliate.
 */
class KandoAffiliateSendToAdminNotificationHandler implements NotificationHandlerInterface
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
     * Processes the new affiliate registration notification for admins.
     *
     * @param array $info Information about the new affiliate.
     * Expected keys: 'fullname', 'mobile'.
     */
    public function handle(array $info): void
    {
        // This handler only sends SMS to admins.
        // if (!$this->smsController->is_enabled()) return;

        $pattern = kando_get_option('kando-affiliate-send-to-admin-pattern');
        if (empty($pattern)) {
            return;
        }

        $input_data = [
            "fullname" => $info['fullname'],
            "mobile" => $info['mobile']
        ];

        $admin_mobiles = get_admins_mobile_number();
        if (is_array($admin_mobiles)) {
            foreach ($admin_mobiles as $number) {
                $this->smsController->addToQueue($number, $pattern, $input_data);
            }
        }
    }
}
