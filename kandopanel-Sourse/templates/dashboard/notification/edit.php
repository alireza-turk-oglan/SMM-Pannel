<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM و رفع باگ‌های تایپی در فیلدهای Select
// ======================================================================

global $wpdb;

// 1. امن‌سازی ورودی و واکشی مستقیم با $wpdb (فقط فیلدهای ضروری)
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$notifications_table = $wpdb->prefix . 'samyar_notifications';
$notification = $wpdb->get_row(
	$wpdb->prepare(
		"SELECT type, user_type, title, location, background_color, content, status 
         FROM {$notifications_table} WHERE id = %d",
		$id
	)
);

if ($notification) {
	$publish = $notification->status == "publish" ? "checked" : "";
	?>
    <div class="woocommerce-MyAccount-content">
        <div class="woocommerce-notices-wrapper"></div>
        <div class="kt-row">
            <div class="column kt-col-xs-12 kt-col-md-5 float-left">
                <div class="new-ticket-help">
                    <img src="<?php echo SAMYAR_DIR_IMG ?>/new-ticket-help.webp"/>
                    <ul>
                        <li><b><?php _e('Notification Type:', SAMYAR_TEXT_DOMAIN); ?></b> <?php _e('This notification will be displayed in the notifications box on the dashboard.', SAMYAR_TEXT_DOMAIN); ?></li>
                        <li><b><?php _e('Alert Type:', SAMYAR_TEXT_DOMAIN); ?></b> <?php _e('An alert is a colored box with text that you can place in various locations on the site for users.', SAMYAR_TEXT_DOMAIN); ?></li>
                    </ul>
                </div>
            </div>
            <div class="column kt-col-xs-12 kt-col-md-7 float-left">
                <div class="new-ticket-form-outer">
                    <h4 class="new-ticket-title"><?php _e('Edit Notification and Alert', SAMYAR_TEXT_DOMAIN); ?></h4>
                    <span class="new-ticket-text"><?php _e('Write and publish the notification text.', SAMYAR_TEXT_DOMAIN); ?></span>
                    <form method="POST" enctype="multipart/form-data" class="new-notification-form">
                        <input type="hidden" name="action" value="samyar_notification_edit">
                        <input type="hidden" name="notification-id" value="<?= esc_attr($id) ?>">
                        <div class="samyar-form-loading"></div>
                        <div class="clearfix">
                            <select name="type" id="notification-type" style="margin-bottom: 15px">
                                <option value="notification" <?php selected($notification->type, "notification"); ?>><?php _e('Notification', SAMYAR_TEXT_DOMAIN); ?></option>
                                <option value="alert" <?php selected($notification->type, "alert"); ?>><?php _e('Alert', SAMYAR_TEXT_DOMAIN); ?></option>
                            </select>
                            <div class="kt-col-xs-12">
                                <input type="text" class="new-ticket-form-title" name="notification-title" value="<?= esc_attr($notification->title) ?>" placeholder="<?php _e('Title', SAMYAR_TEXT_DOMAIN); ?>" style="margin-bottom: 15px;">
                            </div>
                            <label><?php _e('Which type of users should see this?', SAMYAR_TEXT_DOMAIN); ?></label>
                            <select name="user-type" style="margin-bottom: 15px">
                                <!-- 2. رفع باگ تایپی: تغییر type به user_type -->
                                <option value="all" <?php selected($notification->user_type, "all"); ?>><?php _e('All Users', SAMYAR_TEXT_DOMAIN); ?></option>
                                <option value="agents" <?php selected($notification->user_type, "agents"); ?>><?php _e('Agents', SAMYAR_TEXT_DOMAIN); ?></option>
                            </select>
                            <div class="kt-col-xs-12" id="alert-section" style="display: <?php if($notification->type==="alert"): ?>block<?php else: ?>none<?php endif; ?>">
                                <label><?php _e('Where should it be displayed?', SAMYAR_TEXT_DOMAIN); ?></label>
                                <select name="location" style="margin-bottom: 15px">
                                    <!-- 3. رفع باگ تایپی در مقادیر location -->
                                    <option value="dashboard" <?php selected($notification->location, "dashboard"); ?>><?php _e('Dashboard', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="credit" <?php selected($notification->location, "credit"); ?>><?php _e('Credit Charge', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="order" <?php selected($notification->location, "order"); ?>><?php _e('Add Order', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="orders" <?php selected($notification->location, "orders"); ?>><?php _e('Orders', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="services" <?php selected($notification->location, "services"); ?>><?php _e('Services', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="ticket" <?php selected($notification->location, "ticket"); ?>><?php _e('Add Ticket', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="tickets" <?php selected($notification->location, "tickets"); ?>><?php _e('Tickets', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="profile" <?php selected($notification->location, "profile"); ?>><?php _e('Edit Profile', SAMYAR_TEXT_DOMAIN); ?></option>
                                </select>

                                <label><?php _e('Alert Background Color:', SAMYAR_TEXT_DOMAIN); ?></label>
                                <select name="background-color" style="margin-bottom: 15px">
                                    <option value="success" <?php selected($notification->background_color, "success"); ?>><?php _e('Green', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="info" <?php selected($notification->background_color, "info"); ?>><?php _e('Blue', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="warning" <?php selected($notification->background_color, "warning"); ?>><?php _e('Yellow', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="danger" <?php selected($notification->background_color, "danger"); ?>><?php _e('Red', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="primary" <?php selected($notification->background_color, "primary"); ?>><?php _e('Purple', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="secondary" <?php selected($notification->background_color, "secondary"); ?>><?php _e('Gray', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="dark" <?php selected($notification->background_color, "dark"); ?>><?php _e('Dark', SAMYAR_TEXT_DOMAIN); ?></option>
                                    <option value="light" <?php selected($notification->background_color, "light"); ?>><?php _e('Light', SAMYAR_TEXT_DOMAIN); ?></option>
                                </select>
                            </div>
                            <div class="kt-col-xs-12">
								<?php wp_editor($notification->content, 'notification-content'); ?>
                            </div>
                            <div class="kt-col-xs-12">
                                <input type="checkbox" value="1" id="publish-notification" name="publish-notification" <?= $publish ?>><label style="margin: 20px 0;" class="publish-notification"
                                                                                                                                              for="publish-notification"><?php _e('Publish', SAMYAR_TEXT_DOMAIN); ?></label>
                            </div>
                            <input type="submit" class="button button-green notification-form-submit" value="<?php _e('Edit Notification', SAMYAR_TEXT_DOMAIN); ?>">
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
	<?php
}