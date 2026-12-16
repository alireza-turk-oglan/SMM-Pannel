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
 * Class NewTicketToUserNotificationHandler
 *
 * Handles sending notifications to a user when an admin creates a new ticket for them.
 */
class NewTicketToUserNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * Processes the new ticket notification for the user.
     *
     * @param array $info Information about the new ticket.
     * Expected keys: 'ticket-id', 'user-id'.
     */
    public function handle(array $info): void
    {
        $this->sendSms($info);
        $this->sendEmail($info);
        $this->sendTelegram($info);
        $this->createSidebarNotification($info);
    }

    /**
     * Sends an SMS notification to the user.
     */
    private function sendSms(array $info): void
    {
        // if (!$this->smsController->is_enabled()) return;

        $pattern_code = kando_get_option('send-new-ticket-to-user-pattern');
        if (empty($pattern_code)) {
            return;
        }

        $mobile = get_user_meta($info['user-id'], 'mobile', true);
        if (empty($mobile)) {
            return;
        }

        $input_data = ["ticket-id" => $info['ticket-id']];
        $this->smsController->addToQueue($mobile, $pattern_code, $input_data);
    }

    /**
     * Sends an Email notification to the user.
     */
    private function sendEmail(array $info): void
    {
        // if (!$this->emailController->is_enabled()) return;

        if (kando_get_option('enable-email-new-ticket-to-user') != 1) {
            return;
        }

        $user = get_user_by('ID', $info['user-id']);
        if (!$user || empty($user->user_email)) {
            return;
        }

        $input_data_email = ["ticket-id" => $info['ticket-id']];
        $this->emailController->send_email('new-ticket-to-user', $info['user-id'], $input_data_email);
    }

    /**
     * Sends a Telegram notification to the user.
     */
    private function sendTelegram(array $info): void
    {
        global $wpdb;
        if (!class_exists('Telegram')) return;

        $token = kando_get_option('telegram-bot-token');
        $is_telegram_enabled = kando_get_option('telegram-notification-enable') == 1;
        $is_ticket_enabled = kando_get_option('telegram-send-newticket-to-user-enable') == 1;

        if (!$is_telegram_enabled || !$is_ticket_enabled || empty($token)) {
            return;
        }

        $telegram_id = get_user_meta($info['user-id'], 'telegram_id', true);
        if (empty($telegram_id)) {
            return;
        }

        // was: Ticket::find($info['ticket-id']) — only ->title is read below.
        $ticket = $wpdb->get_row($wpdb->prepare(
            "SELECT id, title FROM {$wpdb->prefix}samyar_tickets WHERE id = %d LIMIT 1",
            $info['ticket-id']
        ));
        if (!$ticket) return;

        $company_name = kando_get_option('website-title', get_option('blogname'));
        $message_template = kando_robot_get_telegram_template('telegram-send-newticket-to-user-template');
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
    private function createSidebarNotification(array $info): void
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
                'for_user' => $info['user-id'],
                'title' => __('New ticket', SAMYAR_TEXT_DOMAIN),
                'content' => __('A new ticket from management has been sent to you', SAMYAR_TEXT_DOMAIN),
                'status' => 'publish',
                'link' => $link,
                'created_at' => current_time('mysql'),
                'update_at' => current_time('mysql'),
            ]
        );
    }
}
