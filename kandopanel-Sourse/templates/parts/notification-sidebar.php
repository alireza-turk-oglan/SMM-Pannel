<?php
defined('ABSPATH') || exit('No Access!');

global $wpdb;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM و کش استاتیک فرمت‌های تاریخ
// ======================================================================

// 1. جایگزینی Notification::where با کوئری بومی
$notifications_table = $wpdb->prefix . 'samyar_notifications';
$current_user_id = get_current_user_id();
$notifications = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT id, title, content, link, created_at FROM {$notifications_table} WHERE for_user = %d AND seen = 0 ORDER BY id DESC LIMIT 10",
		$current_user_id
	)
);
?>
<div class="notifications-sidebar">
    <div class="notifications-sidebar-wrapper">
        <div class="header">
            <div class="title">
				<?php _e("Announcements", SAMYAR_TEXT_DOMAIN); ?>
            </div>
            <a id="notifications-collapse" href="javascript:void(0);" class="back"><i class="fa fa-arrow-left"></i></a>
            <a id="notifications-read-all" href="javascript:void(0);" class="read-all"><i class="fa fa-check-circle"></i></a></div>
        <div class="content">
            <div class="items">
				<?php
				if ($notifications) {
					// 2. کش استاتیک فرمت‌های تاریخ
					static $date_format = null;
					static $time_format = null;
					if ($date_format === null) {
						$date_format = get_option('date_format');
						$time_format = get_option('time_format');
					}

					foreach ($notifications as $notification) {
						$link = "#";
						if($notification->link){
							$link = add_query_arg('notification-id', $notification->id, $notification->link);
						}
						?>
                        <a href="<?php echo esc_url($link); ?>" target="_blank" class="item notify-green">
                            <div class="header">
                                <span class="icon"><i class="fas fa-envelope"></i></span>
                                <span class="title"><?php echo esc_html($notification->title); ?></span>
                                <span content="<?php echo esc_attr(date_i18n($date_format.' '.$time_format, strtotime($notification->created_at))); ?>" class="time" tabindex="0"><?php kando_date_ago($notification->created_at); ?></span>
                            </div>
                            <span class="desc"><?php echo esc_html($notification->content); ?></span>
                        </a>
					<?php }
				} else {
					?>
                    <span class="message-notfound"><?php _e("No new notifications available", SAMYAR_TEXT_DOMAIN); ?></span>
					<?php
				}
				?>
            </div>
        </div>
        <!--
        <div class="notification-footer"><a href="#" class="notification-btn btn-gray notifications-all">
                مشاهده همه
            </a></div>
            -->
    </div>
</div>
<div class="rtl-dimmer"></div>