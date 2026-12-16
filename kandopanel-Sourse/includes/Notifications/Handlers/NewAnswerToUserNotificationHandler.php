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
 * Class NewAnswerToUserNotificationHandler
 *
 * Handles sending notifications to a user when an admin replies to their ticket.
 */
class NewAnswerToUserNotificationHandler implements NotificationHandlerInterface
{
	// When a ticket has a `send_to` user (a ticket an admin opened for a customer) the answer
	// notification goes to that user, as tickets/show.php already does; otherwise to the owner.
	// Set to false to always notify the ticket owner (the old behaviour).
	private const USE_TICKET_SEND_TO = true;

	private function recipientUid(object $ticket): int
	{
		if (self::USE_TICKET_SEND_TO && !empty($ticket->send_to)) {
			return (int) $ticket->send_to;
		}
		return (int) $ticket->uid;
	}

    private $smsController;
    private $emailController;

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * Processes the new ticket reply notification for the user.
     *
     * @param array $info Information about the ticket reply. Expected key: 'ticket-id'.
     */
    public function handle(array $info): void
    {
        global $wpdb;
        $ticket_row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}samyar_tickets WHERE id = %d LIMIT 1",
            $info['ticket-id']
        ));
        $ticket = $ticket_row ?: null;
        if (!$ticket) {
            // If the ticket doesn't exist, stop execution.
            return;
        }

        $this->sendSms($info, $ticket);
        $this->sendEmail($info, $ticket);
        $this->sendTelegram($info, $ticket);
        $this->createSidebarNotification($info, $ticket);
    }

    /**
     * Sends an SMS notification to the user.
     */
    private function sendSms(array $info, object $ticket): void
    {
        // if (!$this->smsController->is_enabled()) return;

        $pattern_code = kando_get_option('send-new-answer-to-user-pattern');
        if (empty($pattern_code)) {
            return;
        }

        $mobile = get_user_meta($this->recipientUid($ticket), 'mobile', true);

        if (empty($mobile)) {
            return;
        }

        $input_data = ["ticket-id" => $info['ticket-id']];
        $this->smsController->addToQueue($mobile, $pattern_code, $input_data);
    }

    /**
     * Sends an Email notification to the user.
     */
    private function sendEmail(array $info, object $ticket): void
    {
        // if (!$this->emailController->is_enabled()) return;

        if (kando_get_option('enable-email-new-answer-to-user') != 1) {
            return;
        }

        $recipient_uid = $this->recipientUid($ticket);
        $user = get_user_by('ID', $recipient_uid);
        if (!$user || empty($user->user_email)) {
            return;
        }

        $input_data_email = ["ticket-id" => $info['ticket-id']];
        $this->emailController->send_email('new-answer-to-user', $recipient_uid, $input_data_email);
    }

    /**
     * Sends a Telegram notification to the user.
     */
    private function sendTelegram(array $info, object $ticket): void
    {
        if (!class_exists('Telegram')) return;

        $token = kando_get_option('telegram-bot-token');
        $is_telegram_enabled = kando_get_option('telegram-notification-enable') == 1;
        $is_answer_enabled = kando_get_option('telegram-send-new-answer-to-user-enable') == 1;

        if (!$is_telegram_enabled || !$is_answer_enabled || empty($token)) {
            return;
        }

        $telegram_id = get_user_meta($this->recipientUid($ticket), 'telegram_id', true);
        if (empty($telegram_id)) {
            return;
        }

        $company_name = kando_get_option('website-title', get_option('blogname'));
        $message_template = kando_robot_get_telegram_template('telegram-send-new-answer-to-user-template');
        $message = str_replace(
            ['[ticket-id]', '[ticket-title]', '[site_title]'],
            [$info['ticket-id'], $ticket->title, $company_name],
            $message_template
        );

        notificationController::getInstance()->addToQueue($telegram_id, $message);
    }

    /**
     * Creates a notification record in the database for the user's sidebar.
     */
    private function createSidebarNotification(array $info, object $ticket): void
    {
        global $wpdb;
        $link = home_url("dashboard/?action=tickets&section=show&id=" . $info['ticket-id']);

        // was: Notification::insert([...]) — the returned model is discarded, so only the
        // INSERT is issued (protected_properties() on Notification is [primary key]).
        $wpdb->insert(
            $wpdb->prefix . 'samyar_notifications',
            [
                'type' => 'sidebar',
                'background_color' => '',
                'for_user' => $ticket->uid,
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
