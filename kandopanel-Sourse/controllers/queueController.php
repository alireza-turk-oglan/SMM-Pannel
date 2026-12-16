<?php

namespace kandopanel;

use emailController;
use Exception;
use samyar\smsController;
use Telegram;

class queueController
{
    private string $table_name;
    private static $instance = null;

    public static function get_instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        // ثبت کرون جاب هنگام فعال‌سازی قالب
        add_action('after_setup_theme', array($this, 'activate_cron'));
        // حذف کرون جاب هنگام تغییر قالب
        add_action('switch_theme', array($this, 'deactivate_cron'));

        global $wpdb;
        $this->table_name = $wpdb->prefix . 'samyar_notification_queue';


        // اضافه کردن هوک برای اجرای تابع process_queue
        add_action('process_email_sms_queue_hook', array($this, 'process_queue'));
    }

    public function activate_cron()
    {
        if (!wp_next_scheduled('process_email_sms_queue_hook')) {
            $scheduled = wp_schedule_event(time(), 'mints5daily', 'process_email_sms_queue_hook');
            if ($scheduled === false) {
                error_log('Failed to schedule process_email_sms_queue_hook');
            }
        }
    }

    public function deactivate_cron()
    {
        $timestamp = wp_next_scheduled('process_email_sms_queue_hook');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'process_email_sms_queue_hook');
        }
    }

    // Step 2: Add items to the queue
    public function add_to_queue($type, $recipient, $message, $subject = null, $pattern_code = null, $input_data = null)
    {

        global $wpdb;

        $wpdb->insert($this->table_name, [
            'type' => $type,
            'recipient' => $recipient,
            'subject' => $subject,
            'message' => $message,
            'pattern_code' => $pattern_code,
            'input_data' => serialize($input_data),
            'status' => 'pending',
        ]);
    }

    public function process_queue()
    {
        global $wpdb;

        // تعداد ایمیلی که در هر بار اجرا پردازش می‌شود را مشخص کنید
        $batch_size = 15; // ★★★ این عدد را بر اساس محدودیت هاست خود تنظیم کنید


        // 1. ابتدا تعداد محدودی از آیتم‌های 'pending' را به 'processing' تغییر وضعیت می‌دهیم
        $wpdb->query($wpdb->prepare(
            "UPDATE {$this->table_name} SET status = %s WHERE status = %s LIMIT %d",
            'processing',
            'pending',
            $batch_size
        ));

        // 2. حالا فقط آیتم‌هایی که وضعیتشان 'processing' است را برای پردازش انتخاب می‌کنیم
        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE status = %s",
            'processing'
        ));

        // اگر آیتمی برای پردازش وجود نداشت، خارج شو
        if (empty($items)) {
            return;
        }

        $sms = smsController::getInstance();
        $email = emailController::getInstance();

        foreach ($items as $item) {
            $sent = false;
            $error_message = '';

            try {
                if ($item->type === 'email') {
                    add_filter('wp_mail_content_type', function () {
                        return 'text/html';
                    });
                    $headers = array('Content-Type: text/html; charset=UTF-8');
                    $sent_email = wp_mail(
                        $item->recipient,
                        $item->subject,
                        $email->ticketa_email_header() . $item->message . $email->ticketa_email_footer(),
                        $headers
                    );
                    remove_filter('wp_mail_content_type', 'wp_mail_content_type_text_html'); // Safer way to remove

                    if ($sent_email) {
                        $sent = ['success' => true];
                    } else {
                        global $phpmailer;
                        $error_message = $phpmailer->ErrorInfo;
                        $sent = ['success' => false];
                    }
//                    sleep(3); // تأخیر ۳ ثانیه

                } elseif ($item->type === 'sms') {
                    $sent = $sms->sendSms($item->recipient, $item->pattern_code, unserialize($item->input_data));

                } elseif ($item->type === 'telegram') {
                    if (class_exists('Telegram')) {
                        $telegram = new Telegram(kando_get_option('telegram-bot-token', ''));
                        $content = ['chat_id' => $item->recipient, 'text' => $item->message];
                        $sent_telegram = $telegram->sendMessage($content);

                        if ($sent_telegram['ok']) {
                            $sent = ['success' => true];
                        } else {
                            $sent = ['success' => false, 'error_message' => $sent_telegram['description']];
                        }
                    }
                }

                if (!empty($sent) && $sent['success']) {
                    // اگر ارسال موفق بود، رکورد را حذف کن
                    $wpdb->delete($this->table_name, ['id' => $item->id]);
                } else {
                    // در صورت بروز خطا، آن را در پیام خطا ذخیره کن
                    $final_error_message = $error_message ?: (isset($sent['error_message']) ? $sent['error_message'] : 'Unknown error');
                    throw new \RuntimeException($final_error_message);
                }

            } catch (Exception $e) {
                error_log("Failed to send {$item->type} to {$item->recipient}: " . $e->getMessage());

                //اینجا گذاشتم در هر صورت حذف کنه چون برخی اوقات گیر میکنه و رگباری ارسال میشه
                $wpdb->delete($this->table_name, ['id' => $item->id]);
                /*
                // به‌روزرسانی وضعیت به 'failed' و ثبت پیام خطا
                $wpdb->update(
                    $this->table_name,
                    [
                        'status' => 'failed',
                        'error_message' => $e->getMessage()
                    ],
                    ['id' => $item->id]
                );
                */
            }
        }
    }
}


// دریافت نمونه singleton از کلاس queueController
$queueController = queueController::get_instance();


