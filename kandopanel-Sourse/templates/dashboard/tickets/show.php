<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Attach;
use samyar\Message;
use samyar\Order;
use samyar\Payment;
use samyar\Ticket;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM، رفع فاجعه N+1 در پیام‌ها و Pre-fetch سفارشات
// ======================================================================

global $wpdb;

$ticket_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$current_user_id = get_current_user_id();

// 1. جایگزینی Notification::find_where و ->update() با یک کوئری UPDATE مستقیم
if (isset($_GET['notification-id'])) {
	$notification_id = intval($_GET['notification-id']);
	$notifications_table = $wpdb->prefix . 'samyar_notifications';
	$wpdb->query($wpdb->prepare("UPDATE {$notifications_table} SET seen = 1 WHERE id = %d AND seen = 0", $notification_id));
}

// 2. جایگزینی Ticket::find با کوئری بومی
$tickets_table = $wpdb->prefix . 'samyar_tickets';
$ticket = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$tickets_table} WHERE id = %d", $ticket_id));

if (!$ticket) {
	echo '<div class="alert alert-danger">' . esc_html__('Ticket not found.', SAMYAR_TEXT_DOMAIN) . '</div>';
	return;
}

if ($ticket) {
	// 3. جایگزینی $ticket->update با $wpdb->update
	if ( kando_is_normal_user() && $ticket->uid == $current_user_id && $ticket->seen == '0' ) {
		$wpdb->update($tickets_table, ['seen' => 1], ['id' => $ticket_id]);
	}
}

// 4. جایگزینی Message::where با کوئری بومی
$messages_table = $wpdb->prefix . 'samyar_ticket_massages';
$messages = $wpdb->get_results(
	$wpdb->prepare("SELECT * FROM {$messages_table} WHERE ticket_id = %d ORDER BY id DESC", $ticket_id)
);

// 5. Pre-fetch سفارشات مرتبط با تیکت (جایگزینی N+1 در حلقه)
$orders_map = [];
if (!empty($ticket->order_id)) {
	$order_ids_arr = array_filter(explode(',', $ticket->order_id));
	$order_ids_arr = array_map('intval', $order_ids_arr);
	if (!empty($order_ids_arr)) {
		$ids_format = implode(',', array_fill(0, count($order_ids_arr), '%d'));
		$orders_data = $wpdb->get_results($wpdb->prepare("SELECT id, uid, link, quantity, charge, created_at, update_at, status, note FROM {$wpdb->prefix}samyar_orders WHERE id IN ($ids_format)", $order_ids_arr));
		foreach ($orders_data as $o) {
			$orders_map[$o->id] = $o;
		}
	}
}

// 6. Pre-fetch پیوست‌ها (Attachments) برای رفع N+1 در حلقه پیام‌ها
$attachments_map = [];
if (!empty($messages)) {
	$message_ids = array_map(function($m){ return $m->id; }, $messages);
	$ids_format = implode(',', array_fill(0, count($message_ids), '%d'));
	$attach_table = $wpdb->prefix . 'samyar_ticket_attach';
	$attachments_data = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$attach_table} WHERE message_id IN ($ids_format)", $message_ids));
	foreach ($attachments_data as $a) {
		$attachments_map[$a->message_id] = $a;
	}
}

// 7. Pre-fetch Payment اگر وجود داشت
$payment = null;
if (!empty($ticket->payment_id)) {
	$payments_table = $wpdb->prefix . 'samyar_payments';
	$payment = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$payments_table} WHERE id = %d", $ticket->payment_id));
}

// 8. کش توابع کاپبیلیتی و فرمت‌ها
$can_show_user_tickets = kando_user_can('show_user_tickets');
$can_show_user_info_ticket = kando_user_can('show_user_info_ticket');
$can_show_user_info_order = kando_user_can('show_order_user_info');
$can_delete_user_ticket = kando_user_can('delete_user_ticket');
$can_approve_cart_to_cart = kando_user_can('approve_cart_to_cart_ticket');
$can_delete_update_msg = kando_user_can('delete_update_ticket_message');
$date_format = get_option('date_format');
$time_format = get_option('time_format');
$is_normal_user = kando_is_normal_user();

//اگر مدیر و ارسال کننده تیکت باشه تیکت رو بهش نشون بده
if ($can_show_user_tickets || $ticket->uid == $current_user_id || $ticket->send_to == $current_user_id):
	?>

    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-4">
            <div class="show-ticket-info">
                <form method="POST" class="samyar-form show-ticket-form">
                    <div class="samyar-form-loading"></div>
                    <div class="clearfix">
						<?php if ($can_show_user_info_ticket): ?>
							<?php $selected_value = $ticket->status; ?>
                            <label><?php _e("Change status:", SAMYAR_TEXT_DOMAIN); ?></label>
                            <select name="ticket-status">
                                <option value="waiting" <?php selected($selected_value, 'waiting'); ?>><?php _e("Awaiting reply", SAMYAR_TEXT_DOMAIN) ?></option>
                                <option value="answered" <?php selected($selected_value, 'answered'); ?>><?php _e("Answered", SAMYAR_TEXT_DOMAIN) ?></option>
                                <option value="in_progress" <?php selected($selected_value, 'in_progress'); ?>><?php _e("In progress", SAMYAR_TEXT_DOMAIN) ?></option>
                                <option value="closed" <?php selected($selected_value, 'closed'); ?>><?php _e("Closed", SAMYAR_TEXT_DOMAIN) ?></option>
                            </select>
						<?php endif; ?>
                    </div>
                </form>
                <ul>
                    <li class="kando-flex">
                        <span class="title"><i class="fas fa-ticket"></i><?php _e('Ticket id:', SAMYAR_TEXT_DOMAIN) ?></span>
                        <h5><?php echo esc_html($ticket->id) ?></h5>
                    </li>
					<?php if ($can_show_user_info_ticket): ?>
						<?php
						$target_uid = ($ticket->send_to) ? $ticket->send_to : $ticket->uid;
						// 9. جایگزینی get_user_by با کوئری مستقیم برای ایمیل
						$target_email = $wpdb->get_var($wpdb->prepare("SELECT user_email FROM {$wpdb->prefix}users WHERE ID = %d", $target_uid));
						$mobile = get_user_meta($target_uid, 'mobile', true);
						?>
                        <li class="kando-flex">
                            <span class="title"><i class="fas fa-mobile"></i><?php _e('Mobile:', SAMYAR_TEXT_DOMAIN) ?></span>
                            <h5><?php echo esc_html($mobile ?: '-'); ?></h5>
                        </li>
						<?php if (!empty($target_email)): ?>
                            <li class="kando-flex">
                                <span class="title"><i class="fas fa-envelope-open-text"></i><?php _e('Email:', SAMYAR_TEXT_DOMAIN) ?></span>
                                <h5><?php echo esc_html($target_email); ?></h5>
                            </li>
						<?php endif; ?>
                        <?php
                        $app_platform = get_user_meta($target_uid, 'kando_app_platform', true);
                        if ($app_platform) :
                            $platform_labels = ['myket' => 'مایکت', 'cafebazaar' => 'بازار', 'direct' => 'نسخه مستقیم'];
                            ?>
                            <li class="kando-flex">
                                <span class="title"><i class="fas fa-mobile-alt"></i>نسخه اپ:</span>
                                <h5><?php echo esc_html($platform_labels[$app_platform] ?? $app_platform); ?></h5>
                            </li>
                        <?php endif; ?>
					<?php endif; ?>
					<?php if ($ticket->order_id): ?>
                        <li class="kando-flex">
                            <span class="title"><i class="fas fa-shopping-basket"></i><?php _e('Order ID(s):', SAMYAR_TEXT_DOMAIN); ?></span>
                            <h5>
								<?php
								$order_ids = explode(',', $ticket->order_id);
								$order_links = array_map(function ($oid) {
									return '<a target="_blank" href="' . esc_url(home_url('dashboard/?action=orders&section=edit&id=' . esc_attr($oid))) . '">' . esc_html($oid) . '</a>';
								}, $order_ids);
								echo implode(', ', $order_links);
								?>
                            </h5>
                        </li>
					<?php endif; ?>

                    <li class="kando-flex">
                        <span class="title"><i class="fas fa-calendar-plus"></i><?php _e('Create Date:', SAMYAR_TEXT_DOMAIN) ?></span>
                        <h5><?php echo date_i18n($date_format . " " . $time_format, strtotime($ticket->created_at)); ?></h5>
                    </li>
                    <li class="kando-flex">
                        <span class="title"><i class="fas fa-calendar-edit"></i><?php _e('Update Date:', SAMYAR_TEXT_DOMAIN) ?></span>
                        <h5><?php echo date_i18n($date_format . " " . $time_format, strtotime($ticket->update_at)); ?></h5>
                    </li>
                    <li class="kando-flex">
                        <span class="title"><i class="fas fa-comments-alt"></i><?php _e('Cont message:', SAMYAR_TEXT_DOMAIN) ?></span>
                        <h5><?php echo count($messages); ?></h5>
                    </li>
                </ul>

				<?php if ($can_delete_user_ticket): ?>
                    <a href="#" class="button button-red ticket-delete-button"><?php _e("Delete ticket", SAMYAR_TEXT_DOMAIN); ?></a>
				<?php endif; ?>
				<?php if ($ticket->status !== "closed"): ?>
                    <a href="#" class="button button-blue ticket-close-button"><?php _e("Close the ticket", SAMYAR_TEXT_DOMAIN); ?></a>
				<?php endif; ?>
            </div>

			<?php if ($can_show_user_info_order): ?>
				<?php if ($ticket->order_id) {
					$order_ids = explode(',', $ticket->order_id);
					foreach ($order_ids as $oid) {
						$order = $orders_map[$oid] ?? null;
						if ($order) { ?>
                            <div class="show-ticket-info">
                                <ul>
                                    <li class="kando-flex"><span class="title"><i class="fas fa-shopping-basket"></i><?php _e('Order ID:', SAMYAR_TEXT_DOMAIN); ?></span><h5><a target="_blank" href="<?php echo esc_url(home_url('dashboard/?action=orders&section=edit&id=' . esc_attr($order->id))); ?>"><?php echo esc_html($order->id); ?></a></h5></li>
                                    <li class="kando-flex"><span class="title"><i class="fas fa-user"></i><?php _e('User ID:', SAMYAR_TEXT_DOMAIN); ?></span><h5><?php echo esc_html($order->uid); ?></h5></li>
                                    <li class="kando-flex"><span class="title"><i class="fas fa-link"></i><?php _e('Link:', SAMYAR_TEXT_DOMAIN); ?></span><h5><?php echo esc_attr($order->link); ?></h5></li>
                                    <li class="kando-flex"><span class="title"><i class="fas fa-hashtag"></i><?php _e('Quantity:', SAMYAR_TEXT_DOMAIN); ?></span><h5><?php echo esc_html($order->quantity); ?></h5></li>
                                    <li class="kando-flex"><span class="title"><i class="fas fa-money-bill-wave"></i><?php _e('Charge:', SAMYAR_TEXT_DOMAIN); ?></span><h5><?php echo esc_html($order->charge); ?></h5></li>
                                    <li class="kando-flex"><span class="title"><i class="fas fa-calendar-plus"></i><?php _e('Create Date:', SAMYAR_TEXT_DOMAIN); ?></span><h5><?php echo date_i18n($date_format . " " . $time_format, strtotime($order->created_at)); ?></h5></li>
                                    <li class="kando-flex"><span class="title"><i class="fas fa-calendar-edit"></i><?php _e('Update Date:', SAMYAR_TEXT_DOMAIN); ?></span><h5><?php echo date_i18n($date_format . " " . $time_format, strtotime($order->update_at)); ?></h5></li>
                                    <li class="kando-flex"><span class="title"><i class="fas fa-info-circle"></i><?php _e('Status:', SAMYAR_TEXT_DOMAIN); ?></span><h5><?php echo samyar_order_status_title($order->status); ?></h5></li>
                                    <li class="kando-flex"><span class="title"><i class="fas fa-sticky-note"></i><?php _e('Note:', SAMYAR_TEXT_DOMAIN); ?></span><h5><?php echo esc_html(kando_order_visible_note($order)); ?></h5></li>
                                </ul>
                            </div>
						<?php } else { ?>
                            <div class="show-ticket-info"><p><?php _e('Order not found.', SAMYAR_TEXT_DOMAIN); ?></p></div>
						<?php }
					}
				} ?>
			<?php endif; ?>
        </div>

        <div class="column kt-col-xs-12 kt-col-md-8">
            <h5 class="ticket-single-title"><span>#<?php echo esc_html($ticket->id) ?></span><?php echo esc_html($ticket->title) ?></h5>
        </div>

        <div class="column kt-col-xs-12 kt-col-md-8">
            <div class="ticket-single-form-holder">
				<?php if ($ticket->status !== "closed" || $can_show_user_info_ticket) { ?>
                    <form class="ticket-single-form" method="POST" enctype="multipart/form-data" data-ticket-id="<?php echo esc_attr($ticket->id); ?>">
                        <div class="ticket-single-form-errors"></div>
                        <div class="ticket-single-form-loading"></div>
                        <div class="clearfix">
                            <textarea id="new-ticket-reply-text" class="ticket-single-form-text" placeholder="<?php _e("your answer", SAMYAR_TEXT_DOMAIN); ?>"></textarea>
							<?php if (kando_get_option('enable-ticket-attach', 1) == 1) { ?>
                                <input type="file" name="ticket-single-form-file" id="ticket-single-form-file" accept="image/gif, image/jpeg, image/png">
                                <div class="kp-dropzone" role="button" tabindex="0" data-error="<?php echo esc_attr__('Only GIF, JPEG and PNG images are allowed.', SAMYAR_TEXT_DOMAIN); ?>">
                                    <div class="kp-dropzone-idle">
                                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0l-4 4m4-4l4 4"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                                        <span class="kp-dropzone-text"><?php _e('Drag and drop your file here, or click to choose', SAMYAR_TEXT_DOMAIN); ?></span>
                                    </div>
                                    <div class="kp-dropzone-file">
                                        <span class="kp-dropzone-thumb"></span>
                                        <span class="kp-dropzone-info"><span class="kp-dropzone-name"></span><span class="kp-dropzone-size"></span></span>
                                        <button type="button" class="kp-dropzone-remove" aria-label="<?php esc_attr_e('Remove file', SAMYAR_TEXT_DOMAIN); ?>">&times;</button>
                                    </div>
                                    <div class="kp-dropzone-error"></div>
                                </div>
							<?php } ?>
							<?php do_action('kando_before_ticket_reply_submit'); ?>
                            <input type="hidden" name="ticket_id" value="<?php echo esc_attr($ticket->id); ?>">
                            <input type="submit" class="button button-green ticket-single-form-submit" value="<?php _e("Post a reply", SAMYAR_TEXT_DOMAIN); ?>">
                        </div>
                    </form>
				<?php } else { ?>
                    <div class="kt-row">
                        <div class="column kt-col-xs-12">
                            <div class="alert alert-danger" role="alert"><?php _e('Ticket is closed', SAMYAR_TEXT_DOMAIN); ?></div>
                        </div>
                    </div>
				<?php } ?>
            </div>

            <div class="ticket-single-replies">
				<?php if ($messages): ?>
					<?php
					// 10. کش استاتیک کاربران و امضاها برای رفع N+1
					static $users_cache = [];
					static $signatures_cache = [];

					foreach ($messages as $message):
						if (!isset($users_cache[$message->uid])) {
							$users_cache[$message->uid] = get_user_by('id', $message->uid);
							$signatures_cache[$message->uid] = get_user_meta($message->uid, 'ticket_signature', true);
						}
						$user = $users_cache[$message->uid];
						$ticket_signature = $signatures_cache[$message->uid];

						// 11. استفاده از هش‌مپ پیوست‌ها به جای Attach::find_where
						$attach = $attachments_map[$message->id] ?? null;
						?>
						<?php $type = (samyar_user_is_admin($user->ID) || get_user_meta($user->ID, 'user_is_supporter', true)) ? 'ticket-single-reply-admin' : "ticket-single-reply-user"; ?>
                        <div class="ticket-single-reply <?php echo $type ?> message-<?php echo esc_attr($message->id) ?>">
                            <div class="ticket-single-image"><?php echo kando_get_user_avatar_display($user->ID, 64); ?></div>
                            <div class="ticket-single-desc-holder">
                                <div class="ticket-single-top-holder">
                                    <h4 class="ticket-single-author"><?php echo esc_html($user->display_name) ?></h4>
                                    <span class="ticket-single-date"><?php echo date_i18n($date_format . ' ' . $time_format, strtotime($message->created_at)); ?></span>
                                </div>
                                <div class="ticket-single-text-holder">
                                    <p><?php echo wp_kses_post($message->text); ?></p>

									<?php if ($can_approve_cart_to_cart):
										if ($payment && $payment->gateway === "card_to_card" && $payment->status === "2"):
											?>
                                            <br><?php _e("If it is approved, click on the button below and charge the user account:", SAMYAR_TEXT_DOMAIN); ?><br>
                                            <a href="#" class="button button-red kt-ajax-button approve-cart-to-cart" data-amount="<?php echo esc_attr($payment->amount) ?>" style="margin-right: 5px;margin-top: 10px" data-uid="<?php echo esc_attr($ticket->uid) ?>" data-payment="<?php echo esc_attr($payment->id) ?>" data-wpel-link="internal"><?php _e("Card to card verification", SAMYAR_TEXT_DOMAIN); ?></a>
										<?php endif; endif; ?>

                                    <textarea style="display: none"><?php echo strip_tags($message->text); ?></textarea>
									<?php if ($attach):
										$file_name = __( 'Attached file', SAMYAR_TEXT_DOMAIN );
										if ($attach->attach_id) {
											$attachment_url = wp_get_attachment_url($attach->attach_id);
											$file_path = get_post_meta($attach->attach_id, '_wp_attached_file', true);
											if (!empty($file_path)) { $file_name = basename($file_path); } elseif (!empty($attachment_url)) { $file_name = basename($attachment_url); }
										} else {
											$attachment_url = $attach->file_url;
											$file_name = $attach->file_name ? $attach->file_name : basename($attachment_url);
										}
										?>
                                        <a href="<?php echo esc_url($attachment_url) ?>" target="_blank" class="button button-blue ticket-single-attached-file" data-wpel-link="internal"><i class="elegant-icon icon_paperclip"></i><?php echo esc_html($file_name) ?></a>
									<?php endif; ?>

									<?php if ($can_delete_update_msg): ?>
                                        <a href="#" class="button button-violet float-left kt-ajax-button edit-message" style="margin-right: 5px;margin-top: 10px" data-id="<?php echo esc_attr($message->id) ?>" data-wpel-link="internal"><i class="fal fa-pencil-alt"></i></a>
                                        <a href="#" class="button button-red float-left kt-ajax-button delete-message" style="margin-right: 5px;margin-top: 10px" data-id="<?php echo esc_attr($message->id) ?>" data-wpel-link="internal"><i class="fal fa-trash-alt"></i></a>
                                        <a href="#" class="button button-orange float-left kt-ajax-button cancel-update" style="margin-top: 10px;display: none" data-id="<?php echo esc_attr($message->id) ?>" data-wpel-link="internal"><?php _e("Cancel", SAMYAR_TEXT_DOMAIN); ?></a>
                                        <a href="#" class="button button-green float-left kt-ajax-button update-message" style="margin-left: 5px;margin-top: 10px;display: none" data-id="<?php echo esc_attr($message->id) ?>" data-wpel-link="internal"><?php _e("Update", SAMYAR_TEXT_DOMAIN); ?></a>
									<?php endif; ?>
                                </div>
                            </div>
							<?php if ($ticket_signature): ?>
                                <div class="ticket-signature"><?php echo wpautop(wp_kses_post($ticket_signature)); ?></div>
							<?php endif; ?>
                        </div>
					<?php endforeach; ?>
				<?php endif; ?>
            </div>
        </div>
    </div>
<?php
endif;
?>
<script>
    jQuery(document).ready(function ($) {
        $('.assign-to').select2({ language: (String(kando_data.language).indexOf('fa') === 0 ? "fa" : "en"), placeholder: kando_data.langs.select_user, allowClear: true });
    });
</script>