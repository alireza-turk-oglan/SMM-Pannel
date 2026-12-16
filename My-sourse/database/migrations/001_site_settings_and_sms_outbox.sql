-- افزونه‌های تکمیلی پنل مستقل ترک سرویس
-- این فایل را یک‌بار پس از بکاپ دیتابیس فعلی اجرا کنید.
CREATE TABLE IF NOT EXISTS site_settings (
  setting_key varchar(100) NOT NULL,
  setting_value longtext NOT NULL,
  updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_outbox (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  phone varchar(32) NOT NULL,
  message text NOT NULL,
  event_key varchar(80) NOT NULL,
  status enum('queued','sent','failed') NOT NULL DEFAULT 'queued',
  provider_reference varchar(190) DEFAULT NULL,
  error_message text DEFAULT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  sent_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_sms_outbox_status_created (status, created_at),
  KEY idx_sms_outbox_event (event_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
