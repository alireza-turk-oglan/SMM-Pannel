<?php
// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// استفاده از متغیرهای کش شده (Hash Maps) و تکنیک Static Caching
// ======================================================================

// 1. کش استاتیک برای توابع سنگین و فرمت‌ها که در حلقه اجرا می‌شوند
static $date_format = null;
static $time_format = null;
static $can_show_user_info = null;
static $can_show_provider_id = null;
static $can_edit_order = null;
static $can_show_approve = null;
static $is_normal_user = null;

if ($date_format === null) {
	$date_format = get_option('date_format');
	$time_format = get_option('time_format');
	$can_show_user_info = kando_user_can('show_order_user_info');
	$can_show_provider_id = kando_user_can('show_order_provider_id');
	$can_edit_order = kando_user_can('edit_order');
	$can_show_approve = kando_user_can('show_order_approve');
	$is_normal_user = kando_is_normal_user();
}

// 2. استفاده از Hash Map واکشی شده به جای Model::find
$service = $services_map[$cancel_order->service_id] ?? null;
?>
<tr id="order-<?php echo esc_attr($cancel_order->id) ?>">
    <td data-title="<?php _e("ID", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo esc_attr($cancel_order->id) ?>
    </td>
    <td data-title="<?php _e("Date", SAMYAR_TEXT_DOMAIN); ?> ">
		<?php echo date_i18n($date_format . ' ' . $time_format, strtotime($cancel_order->created_at)) ?>
    </td>
    <td data-title="<?php _e("Order ID", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo esc_attr($cancel_order->order_id) ?>
    </td>
    <td data-title="<?php _e("Details", SAMYAR_TEXT_DOMAIN); ?>">
        <ul class="order-details">
			<?php if ($service): ?>
                <li><?php _e("Service:", SAMYAR_TEXT_DOMAIN); ?> <?php echo esc_attr($service->id) ?>
                    &nbsp;-&nbsp;<?php echo esc_attr(\samyar\serviceController::getInstance()->get_title($stranslates, $service)) ?></li>
			<?php endif; ?>

            <li><?php _e("Link:", SAMYAR_TEXT_DOMAIN); ?><?php
				if (filter_var($cancel_order->link, FILTER_VALIDATE_URL)) {
					echo '<a class="CopyToClipBoard2" href="' . esc_attr($cancel_order->link) . '" target="_blank"><i class="fal fa-copy"></i>&nbsp;' . samyar_truncate_string($cancel_order->link, 35) . '</a>';
				} else {
					echo samyar_truncate_string($cancel_order->link, 35);
				}
				?>
            </li>
        </ul>
    </td>
    <td data-title="<?php _e("Status", SAMYAR_TEXT_DOMAIN); ?>">
		<?php
		$current_status = $cancel_order->status;
		if ($is_normal_user && $current_status == 'error') {
			$current_status = 'pending';
		}
		?>
        <span style="display: inline-block;" class="button order-status <?= samyar_status_color($current_status) ?>">
            <?php echo samyar_order_status_title(esc_attr($current_status)); ?>
        </span>
    </td>
	<?php if ($can_show_user_info) { ?>
        <td data-title="<?php _e("User information", SAMYAR_TEXT_DOMAIN); ?>">
			<?php
			// 3. استفاده از Hash Map کاربران به جای get_user_by و get_user_meta
			$user_data = $users_map[$cancel_order->uid] ?? null;
			if ($user_data) {
				echo esc_html($user_data['display_name']);
				echo "<br>";
				echo esc_html($user_data['mobile']);
			} else {
				_e("does not exist", SAMYAR_TEXT_DOMAIN);
			}
			?>
        </td>
	<?php } ?>
	<?php if ($can_show_provider_id) { ?>
        <td data-title="<?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?>">
			<?php echo ($cancel_order->api_order_id == 0 || $cancel_order->api_order_id == -1) ? "" : esc_html($cancel_order->api_order_id) ?>
        </td>
        <td data-title="<?php _e("API response", SAMYAR_TEXT_DOMAIN); ?>">
			<?php echo esc_attr($cancel_order->note) ?>
        </td>
	<?php } ?>
    <td data-title="<?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?>">
		<?php if ($can_edit_order) { ?>
            <a href="<?php echo esc_attr(home_url('dashboard/?action=cancel&section=edit&id=' . esc_attr($cancel_order->id))) ?>">
                <span class="button button-default btn-small" data-tooltip="<?php _e("Edit", SAMYAR_TEXT_DOMAIN); ?>">
                    <i class="fal fa-edit"></i>
                </span>
            </a>
		<?php } ?>
		<?php if ($can_edit_order) { ?>
			<?php
			$status = ["pending", "error"];
			if (in_array($cancel_order->status, $status, true)) {
				?>
                <span class="button button-aqua btn-small delete-cancel-order"
                      data-id="<?php echo esc_attr($cancel_order->id) ?>"
                      data-tooltip="<?php _e("remove", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-trash"></i></span>
			<?php } ?>
		<?php } ?>
		<?php if ($can_show_approve) { ?>
			<?php if ($cancel_order->status === "error"): ?>
                <span class="button button-red btn-small resend-cancel-order"
                      data-id="<?php echo esc_attr($cancel_order->id) ?>"
                      data-tooltip="<?php _e("Resend", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-redo"></i></span>
			<?php endif; ?>
		<?php } ?>
    </td>
</tr>