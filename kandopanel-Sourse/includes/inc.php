<?php
/**
 * =================================================================
 * فراخوانی فایل‌های سیستم جدید نوتیفیکیشن (نسخه وردپرس)
 * =================================================================
 * این کد مسیرها را با استفاده از توابع استاندارد وردپرس پیدا می‌کند
 * تا با ساختار قالب شما ('kandopanel/includes/') سازگار باشد.
 */


// مسیر کامل پوشه Notifications
$notifications_dir = SAMYAR_PATH . '/includes/Notifications';

/**
 * مرحله ۱: فراخوانی اینترفیس و فکتوری اصلی
 * این دو فایل زیرساخت اصلی سیستم هستند.
 */
require_once $notifications_dir . '/NotificationHandlerInterface.php';
require_once $notifications_dir . '/NotificationHandlerFactory.php';

/**
 * مرحله ۲: فراخوانی تمام کلاس‌های Handler
 * این حلقه به صورت خودکار تمام فایل‌های php داخل پوشه Handlers را پیدا و فراخوانی می‌کند.
 */
foreach ( glob( $notifications_dir . '/Handlers/*.php' ) as $handler_file ) {
    require_once $handler_file;
}


include( __DIR__ . '/elementor/kando_elementor.php' );
include( __DIR__ . '/classes/smartPanelApi.php' );
include( __DIR__ . '/classes/Number2Word.php' );
include( __DIR__ . '/classes/recently-registered.php' );
include( __DIR__ . '/classes/email-prompt.php' );

include( __DIR__ . '/builder/footer.php' );
include( __DIR__ . '/builder/header.php' );
include( __DIR__ . '/system-checkup.php' );
include( __DIR__ . '/admin/notification-List-table.php' );
include( __DIR__ . '/admin/webhook-health.php' );
include( __DIR__ . '/logger.php' );
include( __DIR__ . '/kando-addons.php' );

