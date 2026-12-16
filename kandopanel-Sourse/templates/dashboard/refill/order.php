<?php

use samyar\Service;
use samyar\serviceController;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// رفع فاجعه N+1 با تکنیک Static Caching در فایل پارشیال
// ======================================================================

global $wpdb;

// 1. کش استاتیک توابع سنگین و تنظیمات
static $can_show_user_info = null;
static $can_show_provider_id = null;
static $can_edit_order = null;
static $can_show_approve = null;
static $is_normal_user = null;
static $date_format = null;
static $time_format = null;

if ($date_format === null) {
	$can_show_user_info = kando_user_can('show_order_user_info');
	$can_show_provider_id = kando_user_can('show_order_provider_id');
	$can_edit_order = kando_user_can('edit_order');
	$can_show_approve = kando_user_can('show_order_approve');
	$is_normal_user = kando_is_normal_user();
	$date_format = get_option('date_format');
	$time_format = get_option('time_format');
}

// 2. کش استاتیک سرویس‌ها (جایگزینی Service::find)
static $services_map = [];
if (!isset($services_map[$refill_order->service_id])) {
	$services_map[$refill_order->service_id] = $wpdb->get_row(
		$wpdb->prepare("SELECT id, name FROM {$wpdb->prefix}samyar_services WHERE id = %d", $refill_order->service_id)
	);
}
$service = $services_map[$refill_order->service_id];

// 3. کش استاتیک کاربران (جایگزینی get_user_by و get_user_meta)
static $users_map = [];
if (!isset($users_map[$refill_order->uid])) {
	$users_map[$refill_order->uid] = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT u.display_name, m.meta_value as mobile 
             FROM {$wpdb->prefix}users u 
             LEFT JOIN {$wpdb->prefix}usermeta m ON u.ID = m.user_id AND m.meta_key = 'mobile' 
             WHERE u.ID = %d",
			$refill_order->uid
		)
	);
}
$user = $users_map[$refill_order->uid];

$options = settingsController::getInstance();
?>
<tr id="order-<?php echo esc_attr($refill_order->id) ?>">
    <td data-title="<?php _e("ID", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo esc_attr($refill_order->id) ?>
    </td>
    <td data-title="<?php _e("Date", SAMYAR_TEXT_DOMAIN); ?> ">
		<?php echo date_i18n($date_format . ' ' . $time_format, strtotime($refill_order->created_at)) ?>
    </td>
    <td data-title="<?php _e("Order ID", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo esc_attr($refill_order->order_id) ?>
    </td>
    <td data-title="<?php _e("Details", SAMYAR_TEXT_DOMAIN); ?>">
        <ul class="order-details">
			<?php if ($service): ?>
                <li><?php _e("Service:", SAMYAR_TEXT_DOMAIN); ?> <?php echo esc_attr($service->id) ?>
                    &nbsp;-&nbsp;<?php echo esc_attr(serviceController::getInstance()->get_title($stranslates, $service)) ?></li>
			<?php endif; ?>

            <li><?php _e("Link:", SAMYAR_TEXT_DOMAIN); ?><?php
				if (filter_var($refill_order->link, FILTER_VALIDATE_URL)) {
					echo '<a class="CopyToClipBoard2" href="' . esc_url($refill_order->link) . '" target="_blank"><i class="fal fa-copy"></i>&nbsp;' . samyar_truncate_string($refill_order->link, 35) . '</a>';
				} else {
					echo samyar_truncate_string($refill_order->link, 35);
				}
				?>
            </li>
        </ul>
    </td>
    <td data-title="<?php _e("Status", SAMYAR_TEXT_DOMAIN); ?>">
		<?php
		$current_status = $refill_order->status;
		if ($is_normal_user && in_array($current_status, ['fail', 'error'])) {
			$current_status = 'pending';
		}
		?>
        <span style="display: inline-block;" class="button order-status <?php echo esc_attr(samyar_status_color($current_status)) ?>">
            <?php echo samyar_order_status_title(esc_attr($current_status)); ?>
        </span>
    </td>
	<?php if ($can_show_user_info) { ?>
        <td data-title="<?php _e("User information", SAMYAR_TEXT_DOMAIN); ?>">
			<?php
			if ($user) {
				echo esc_html($user->display_name);
				echo "<br>";
				echo esc_html($user->mobile ?: '');
			} else {
				_e("does not exist", SAMYAR_TEXT_DOMAIN);
			}
			?>
        </td>
	<?php } ?>
	<?php if ($can_show_provider_id) { ?>
        <td data-title="<?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?>">
			<?php echo ($refill_order->api_refill_id == 0 || $refill_order->api_refill_id == -1) ? "" : esc_html($refill_order->api_refill_id) ?>
        </td>
        <td data-title="<?php _e("API response", SAMYAR_TEXT_DOMAIN); ?>">
			<?php echo esc_attr($refill_order->note) ?>
        </td>
	<?php } ?>
    <td data-title="<?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?>">
		<?php if ($can_edit_order) { ?>
            <a href="<?php echo esc_attr(home_url('dashboard/?action=refill&section=edit&id=' . esc_attr($refill_order->id))) ?>">
                <span class="button button-default btn-small" data-tooltip="<?php _e("Edit", SAMYAR_TEXT_DOMAIN); ?>">
                    <i class="fal fa-edit"></i>
                </span>
            </a>
		<?php } ?>
		<?php if ($can_edit_order) { ?>
			<?php
			$status = ["pending", "error"];
			if (in_array($current_status, $status, true)) {
				?>
                <span class="button button-aqua btn-small delete-refill-order" data-id="<?php echo esc_attr($refill_order->id) ?>" data-tooltip="<?php _e("remove", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-trash"></i></span>
			<?php } ?>
		<?php } ?>
		<?php if ($can_show_approve) { ?>
			<?php if ($current_status === "error"): ?>
                <span class="button button-red btn-small resend-refill-order" data-id="<?php echo esc_attr($refill_order->id) ?>" data-tooltip="<?php _e("Resend", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-redo"></i></span>
			<?php endif; ?>
		<?php } ?>
    </td>
</tr>