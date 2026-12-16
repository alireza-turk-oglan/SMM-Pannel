<!--start tickets-->
<div class="kt-row">

	<?php

	use samyar\Notification;

	// ======================================================================
	// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
	// حذف ORM، کش تابع کاپبیلیتی و Pre-fetch فیلتر سنگین the_content
	// ======================================================================

	global $wpdb;

	// 1. واکشی مستقیم اعلان‌ها با $wpdb (فقط فیلدهای ضروری)
	$table_name = $wpdb->prefix . 'samyar_notifications';
	$notifications = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, type, user_type, title, content FROM {$table_name} WHERE status = %s AND (type = '' OR type = 'notification') ORDER BY id DESC",
			'publish'
		)
	);

	// 2. کش کردن تابع کاپبیلیتی نماینده (خارج از حلقه)
	$is_representation = kando_user_is_representation();

	// 3. Pre-fetching و اجرای فیلتر سنگین the_content قبل از حلقه
	// فیلتر the_content پردازش‌های پارسر سنگین انجام می‌دهد و نباید در حلقه اجرا شود
	$parsed_contents = [];
	if ($notifications) {
		foreach ($notifications as $notif) {
			$parsed_contents[$notif->id] = wpautop(do_shortcode(wp_kses_post($notif->content)));
		}
	}
	?>

    <div class="column kt-col-xs-12 kt-col-md-12 dashboard-notifications">
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <i class="fas fa-bell"></i>
                <h5 class="dashboard-posts-title"><?php _e("Announcements and news", SAMYAR_TEXT_DOMAIN); ?></h5>
            </div>
            <div class="dashboard-posts-list dashboard-notifications-items">
				<?php if ($notifications) { ?>
					<?php foreach ($notifications as $notification) {


						if ($notification->type === "" || $notification->type === "notification") {
							if ($notification->user_type === "" || $notification->user_type === "all") {
								?>
                                <div class="alert alert-light" id="<?= esc_attr($notification->id) ?>">
                                    <span class="text-dark btn-toggler" data-id="alert_<?= esc_attr($notification->id) ?>"><i class="fas fa-bell"></i><?= esc_html($notification->title) ?></span>
                                    <div class="hide" id="alert_<?= esc_attr($notification->id) ?>">
                                        <hr>
										<?php echo $parsed_contents[$notification->id]; ?>
                                    </div>
                                </div>
								<?php
							} elseif ($notification->user_type === "agents" && $is_representation) {
								?>
                                <div class="alert alert-light" id="<?= esc_attr($notification->id) ?>">
                                    <span class="text-dark btn-toggler" data-id="alert_<?= esc_attr($notification->id) ?>"><i class="fas fa-bell"></i><?= esc_html($notification->title) ?></span>
                                    <div class="hide" id="alert_<?= esc_attr($notification->id) ?>">
                                        <hr>
										<?php echo $parsed_contents[$notification->id]; ?>
                                    </div>
                                </div>
								<?php
							}
						}
					} ?>
				<?php } else { ?>
                    <span class="news-notfound"><?php _e("No announcement has been published yet.", SAMYAR_TEXT_DOMAIN); ?></span>
				<?php } ?>

            </div>

        </div>
    </div>

</div>
<!--start tickets-->