<!--start tickets-->
<div class="kt-row">

	<?php

	use samyar\Ticket;

	// ======================================================================
	// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
	// حذف ORM و رفع باگ منطقی در پردازش تاریخ (strtotime)
	// ======================================================================

	global $wpdb;

	// 1. کش کردن توابع پرتکرار
	$is_admin = samyar_is_admin();
	$current_user_id = get_current_user_id();
	$tickets_table = $wpdb->prefix . 'samyar_tickets';

	// 2. واکشی مستقیم تیکت‌ها با $wpdb (فقط فیلدهای ضروری)
	if ($is_admin) {
		$tickets = $wpdb->get_results(
			"SELECT id, title, status, created_at FROM {$tickets_table} WHERE status = 'waiting' ORDER BY id DESC LIMIT 5"
		);
	} else {
		$tickets = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, title, status, created_at FROM {$tickets_table} WHERE uid = %d ORDER BY id DESC LIMIT 5",
				$current_user_id
			)
		);
	}
	?>

    <div class="column kt-col-xs-12 kt-col-md-12">
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <i class="elegant-icon icon_lifesaver"></i>
                <h5 class="dashboard-posts-title"><?php _e("Tickets (last 5 tickets)", SAMYAR_TEXT_DOMAIN); ?></h5>
            </div>
            <div class="dashboard-posts-list">
				<?php if ($tickets): ?>
					<?php foreach ($tickets as $ticket):
						// 3. تبدیل رشته تاریخ دیتابیس به Timestamp یک‌بار برای جلوگیری از پردازش مکرر
						$timestamp = strtotime($ticket->created_at);
						?>
                        <a href="<?php echo esc_url(home_url('dashboard/?action=tickets&section=show&id=' . $ticket->id)) ?>" class="dashboard-post" data-wpel-link="internal">
                            <div class="dashboard-post-date">
                                <span class="dashboard-post-date-day"><?php echo date_i18n('d', $timestamp) ?></span>
                                <span class="dashboard-post-date-month"><?php echo date_i18n('M Y', $timestamp) ?></span>
                            </div>
                            <div class="dashboard-post-inner">
                                <div class="dashboard-post-title"><?php echo esc_html($ticket->title) ?></div>
								<?php
								switch ($ticket->status) {
									case 'waiting':
										echo '<span class="dashboard-post-status dashboard-post-status-not-replied">'.__("Awaiting reply", SAMYAR_TEXT_DOMAIN).'</span>';
										break;
									case 'answered':
										echo '<span class="dashboard-post-status dashboard-post-status-replied">'.__("Answered", SAMYAR_TEXT_DOMAIN).'</span>';
										break;
								}
								?>
                            </div>
                        </a>
					<?php endforeach; ?>
				<?php else: ?>
                    <span class="services-notfound"><?php _e("No support requests have been submitted yet", SAMYAR_TEXT_DOMAIN); ?>.</span>
				<?php endif; ?>


            </div>

            <a href="<?php echo esc_url(home_url('dashboard/?action=tickets&section=new')) ?>" class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
        </div>
    </div>

</div>
<!--start tickets-->