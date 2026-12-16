<?php


namespace samyar\Notifications\Handlers;

use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;

/**
 * Class ChangeCreditInAdminNotificationHandler
 *
 * Handles sending a notification to admins when another admin manually changes a user's credit.
 */
class ChangeCreditInAdminNotificationHandler implements NotificationHandlerInterface
{
    private $emailController;

    /**
     * Constructor.
     *
     * @param smsController $sms The SMS service instance (not used in this handler).
     * @param emailController $email The Email service instance.
     */
    public function __construct(smsController $sms, emailController $email)
    {
        $this->emailController = $email;
    }

    /**
     * Processes the manual credit change notification for admins.
     *
     * @param array $info Information about the credit change.
     * Expected keys: 'admin_id', 'user_id', 'payment_type'.
     */
    public function handle(array $info): void
    {
        // This handler only sends emails. The original Telegram part was commented out.
        $this->sendEmail($info);
    }

    /**
     * Sends an Email notification to admins.
     */
    private function sendEmail(array $info): void
    {
        // if (!$this->emailController->is_enabled()) return;

        $admin_user = get_user_by('id', $info['admin_id']);
        if (!$admin_user) return;

        $target_user_mobile = get_user_meta($info['user_id'], 'mobile', true);
        $message = '';
        $payment_type = $info['payment_type'] ?? '';

        switch ($payment_type) {
            case 'add-credit':
                $message = sprintf(
                    __('An admin named %s has increased the credit of user with mobile number %s.', SAMYAR_TEXT_DOMAIN),
                    $admin_user->display_name,
                    $target_user_mobile
                );
                break;
            case 'decrease-credit':
                $message = sprintf(
                    __('An admin named %s has decreased the credit of user with mobile number %s.', SAMYAR_TEXT_DOMAIN),
                    $admin_user->display_name,
                    $target_user_mobile
                );
                break;
            case 'set-credit':
                $message = sprintf(
                    __('An admin named %s has set the credit of user with mobile number %s.', SAMYAR_TEXT_DOMAIN),
                    $admin_user->display_name,
                    $target_user_mobile
                );
                break;
            default:
                // If payment type is unknown, do not send a notification.
                return;
        }

        $email_data = [
            'message' => $message,
            "admin-display-name" => $admin_user->display_name,
            "mobile" => $target_user_mobile
        ];

        $admin_ids = kando_get_admins_ids();
        if (is_array($admin_ids)) {
            foreach ($admin_ids as $user_id) {
                // To avoid sending the notification to the admin who made the change, you could add this check:
                // if ($user_id == $info['admin_id']) continue;
                $this->emailController->send_email('change-credit-to-admin', $user_id, $email_data);
            }
        }
    }
}
