<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\Notification;
use samyar\Ticket;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class NewAnswerToAdminNotificationHandler
 *
 * Handles sending notifications to admins when a user replies to a ticket.
 */
class NewAnswerToAdminNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * Processes the new ticket reply notification for admins.
     *
     * @param array $info Information about the ticket reply. Expected key: 'ticket-id'.
     */
    public function handle(array $info): void
    {
        $this->sendSms($info);
        $this->sendEmail($info);
        $this->sendTelegram($info);
        $this->createSidebarNotification($info);
    }

	/**
	 * Sends an SMS notification to admins or custom recipients.
	 */
	private function sendSms(array $info): void
	{
		$pattern_code = kando_get_option('send-new-answer-to-admin-pattern');
		if (empty($pattern_code)) {
			return;
		}

		$input_data = ["ticket-id" => $info['ticket-id']];

		$custom_mobiles = kando_get_option('send-new-answer-to-admin-mobiles');
		if (!empty($custom_mobiles)) {
			$admin_mobiles = array_filter(array_map('trim', explode(',', $custom_mobiles)));
		} else {
			$admin_mobiles = get_admins_mobile_number();
		}

		if (is_array($admin_mobiles)) {
			foreach ($admin_mobiles as $number) {
				$this->smsController->addToQueue($number, $pattern_code, $input_data);
			}
		}
	}

	/**
	 * Sends an Email notification to admins or custom user IDs.
	 */
	private function sendEmail(array $info): void
	{
		if (kando_get_option('enable-email-new-answer-to-admin') != 1) {
			return;
		}

		$input_data_email = ["ticket-id" => $info['ticket-id']];

		$custom_ids = kando_get_option('email-send-new-answer-to-admin-ids');
		if (!empty($custom_ids)) {
			$admin_ids = array_filter(array_map('trim', explode(',', $custom_ids)));
		} else {
			$admin_ids = kando_get_admins_ids();
		}

		if (is_array($admin_ids)) {
			foreach ($admin_ids as $user_id) {
				$this->emailController->send_email('new-answer-to-admin', $user_id, $input_data_email);
			}
		}
	}

    /**
     * Sends a Telegram notification to admins.
     */
    private function sendTelegram(array $info): void
    {
        global $wpdb;
        if (!class_exists('Telegram')) return;

        $token = kando_get_option('telegram-bot-token');
        $is_telegram_enabled = kando_get_option('telegram-notification-enable') == 1;
        $is_answer_enabled = kando_get_option('telegram-send-new-answer-to-admin-enable') == 1;

        if (!$is_telegram_enabled || !$is_answer_enabled || empty($token)) {
            return;
        }

        // was: Ticket::find($info['ticket-id']) — only ->title is read below.
        $ticket = $wpdb->get_row($wpdb->prepare(
            "SELECT id, title FROM {$wpdb->prefix}samyar_tickets WHERE id = %d LIMIT 1",
            $info['ticket-id']
        ));
        if (!$ticket) return;

        $company_name = kando_get_option('website-title', get_option('blogname'));
        $message_template = kando_robot_get_telegram_template('telegram-send-new-answer-to-admin-template');
        $message = str_replace(
            ['[ticket-id]', '[ticket-title]', '[site_title]'],
            [$info['ticket-id'], $ticket->title, $company_name],
            $message_template
        );

        $admin_telegram_ids = kando_robot_admins_telegram_id();
        if (is_array($admin_telegram_ids)) {
            foreach ($admin_telegram_ids as $id) {
                notificationController::getInstance()->addToQueue($id, $message);
            }
        }
    }

    /**
     * Creates a notification record in the database for the admin sidebar.
     */
    private function createSidebarNotification(array $info): void
    {
        global $wpdb;
        $admin_ids = kando_get_admins_ids();
        if (!is_array($admin_ids)) return;

        $link = home_url("dashboard/?action=tickets&section=show&id=" . $info['ticket-id']);

        foreach ($admin_ids as $user_id) {
            // was: Notification::insert([...]) — the returned model is discarded, so only the
            // INSERT is issued (protected_properties() on Notification is [primary key]).
            $wpdb->insert(
                $wpdb->prefix . 'samyar_notifications',
                [
                    'type' => 'sidebar',
                    'background_color' => '',
                    'for_user' => $user_id,
                    'title' => __('Reply to the ticket', SAMYAR_TEXT_DOMAIN),
                    'content' => __('A new reply has been submitted for the ticket', SAMYAR_TEXT_DOMAIN),
                    'status' => 'publish',
                    'link' => $link,
                    'created_at' => current_time('mysql'),
                    'update_at' => current_time('mysql'),
                ]
            );
        }
    }
}
