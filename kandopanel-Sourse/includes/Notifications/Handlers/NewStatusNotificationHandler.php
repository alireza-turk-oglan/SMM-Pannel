<?php


namespace samyar\Notifications\Handlers;

use samyar\notificationController;
use samyar\Notifications\NotificationHandlerInterface;
use samyar\Service;
use samyar\Order;
use samyar\smsController;
use emailController;
use kandopanel\queueController;

/**
 * Class NewStatusNotificationHandler
 *
 * Handles sending notifications to a user when their order status changes.
 */
class NewStatusNotificationHandler implements NotificationHandlerInterface
{
    private $smsController;
    private $emailController;

    /**
     * Request-scoped memo of service rows.
     *
     * handle() fans out to sendSms()/sendEmail()/sendTelegram(), and each of them used to run
     * its own Service::find() for the very same service id — three identical SELECTs for one
     * status change. The rows are read-only here (no service is written during a notification
     * and no data_model_* filter is registered anywhere), so one read per id is equivalent.
     *
     * @var array<string, object|null>
     */
    private $service_rows = [];

    public function __construct(smsController $sms, emailController $email)
    {
        $this->smsController = $sms;
        $this->emailController = $email;
    }

    /**
     * was: Service::find($service_id) — returns the same object (only ->name is ever read)
     * but runs at most one SELECT per service id per request.
     *
     * @param mixed $service_id
     * @return object|null
     */
    private function getServiceRow($service_id)
    {
        global $wpdb;
        $key = (int) $service_id;
        if (!array_key_exists($key, $this->service_rows)) {
            $this->service_rows[$key] = $wpdb->get_row($wpdb->prepare(
                "SELECT id, name FROM {$wpdb->prefix}samyar_services WHERE id = %d LIMIT 1",
                $key
            ));
        }
        return $this->service_rows[$key];
    }

    /**
     * Processes the order status change notification.
     *
     * @param array $info Information about the order and its new status.
     * Expected keys: 'user_id', 'service-id', 'number', 'newstatus', 'old_status', 'order_id'.
     */
    public function handle(array $info): void
    {
        // اگر وضعیت قدیمی و جدید یکسان است، نیازی به ارسال نوتیفیکیشن نیست
        // (این شرط در بخش تلگرام کد اصلی وجود داشت و بهتر است در سطح بالاتر اعمال شود)
        if ($info['old_status'] === $info['newstatus']) {
            return;
        }

        $this->sendSms($info);
        $this->sendEmail($info);
        $this->sendTelegram($info);
    }

    /**
     * Sends an SMS notification to the user.
     */
    private function sendSms(array $info): void
    {
        // if (!$this->smsController->is_enabled()) return;

        $pattern = kando_get_option('sms-new-status-pattern');
        if (empty($pattern)) {
            return;
        }

        $mobile = get_user_meta($info['user_id'], 'mobile', true);
        if (empty($mobile)) {
            return;
        }

        $service = $this->getServiceRow($info['service-id']);
        $input_data = [
            "number" => $info['number'],
            'service-name' => $service ? $service->name : '',
            'newstatus' => $info['newstatus']
        ];

        $this->smsController->addToQueue($mobile, $pattern, $input_data);
    }

    /**
     * Sends an Email notification to the user.
     */
    private function sendEmail(array $info): void
    {
        // if (!$this->emailController->is_enabled()) return;

        if (kando_get_option('enable-email-new-status') != 1) {
            return;
        }

        $user = get_user_by('ID', $info['user_id']);
        if (!$user || empty($user->user_email)) {
            return;
        }

        $service = $this->getServiceRow($info['service-id']);
        $input_data = [
            "number" => $info['number'],
            'service-name' => $service ? $service->name : '',
            'newstatus' => $info['newstatus']
        ];

        $this->emailController->send_email('new-status', $info['user_id'], $input_data);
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
        $is_status_enabled = kando_get_option('telegram-new-status-enable') == 1;

        if (!$is_telegram_enabled || !$is_status_enabled || empty($token)) {
            return;
        }

        $telegram_id = get_user_meta($info['user_id'], 'telegram_id', true);
        if (empty($telegram_id)) {
            return;
        }

        $service = $this->getServiceRow($info['service-id']);
        // was: Order::find($info['order_id'])  — only ->link is read below.
        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT id, link FROM {$wpdb->prefix}samyar_orders WHERE id = %d LIMIT 1",
            $info['order_id']
        ));
        $company_name = kando_get_option('website-title', get_option('blogname'));

        $message_template = kando_robot_get_telegram_template('telegram-new-status-template');
        $message = str_replace(
            ['[service-name]', '[number]', '[newstatus]', '[site_title]', '[order_link]'],
            [
                $service ? $service->name : '',
                $info['number'],
                $info['newstatus'],
                $company_name,
                $order ? $order->link : ''
            ],
            $message_template
        );

        notificationController::getInstance()->addToQueue($telegram_id, $message);
    }
}
