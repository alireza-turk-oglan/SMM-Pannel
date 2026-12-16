<?php
use samyar\priceController;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// رفع فاجعه N+1 در Category::find و کش توابع
// ======================================================================

global $wpdb;

// 1. کش استاتیک توابع و تنظیمات
static $is_admin = null;
static $date_format = null;
static $time_format = null;
static $categories_map = [];

if ($date_format === null) {
	$is_admin = samyar_user_is_admin(get_current_user_id());
	$date_format = get_option('date_format');
	$time_format = get_option('time_format');
}

// 2. کش استاتیک دسته‌بندی‌ها (جایگزینی Category::find)
if (!empty($update->cate_id) && !isset($categories_map[$update->cate_id])) {
	$categories_table = $wpdb->prefix . 'samyar_categories';
	$categories_map[$update->cate_id] = $wpdb->get_row(
		$wpdb->prepare("SELECT id, name FROM {$categories_table} WHERE id = %d", $update->cate_id)
	);
}
$cate_info = $categories_map[$update->cate_id] ?? null;

?>
<tr id="category-<?php echo esc_attr($update->id) ?>">
    <td data-title="<?php _e('ID', SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo esc_attr($update->service_id) ?>
    </td>
    <td data-title="<?php _e('Service', SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo esc_html($update->service_name) ?>
    </td>
    <td data-title="<?php _e('Date', SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo date_i18n($date_format . ' ' . $time_format, strtotime($update->date)) ?>
    </td>
    <td data-title="<?php _e('Category', SAMYAR_TEXT_DOMAIN); ?>">
		<?php
		if ($cate_info) {
			echo esc_html($cate_info->name);
		} else {
			echo '-';
		}
		?>
    </td>
    <td data-title="<?php _e('Title', SAMYAR_TEXT_DOMAIN); ?>">
		<?php
		switch ($update->update_type) {
			case 'disable':
				$update_title = __('Service disabled', SAMYAR_TEXT_DOMAIN);
				echo '<span class="button button-default badge-error-orders">' . esc_html($update_title) . '</span>';
				break;
			case 'enable':
				$update_title = __('Service enabled', SAMYAR_TEXT_DOMAIN);
				echo '<span class="button button-green badge-error-orders">' . esc_html($update_title) . '</span>';
				break;
			case 'increase_amount':
				if ($update->info) {
					$info = json_decode($update->info, true);
					$update_title = sprintf(
						__("Rate increased from %s to %s", SAMYAR_TEXT_DOMAIN),
						priceController::kandoFormatPrice((float)$info['price_before'])['price_formatted'],
						priceController::kandoFormatPrice((float)$info['price_after'])['price_formatted']
					);
					echo '<span class="button button-blue badge-error-orders">' . esc_html($update_title) . '</span>';
				}
				break;
			case 'decrease_amount':
				if ($update->info) {
					$info = json_decode($update->info, true);
					$update_title = sprintf(
						__("Rate decreased from %s to %s", SAMYAR_TEXT_DOMAIN),
						priceController::kandoFormatPrice((float)$info['price_before'])['price_formatted'],
						priceController::kandoFormatPrice((float)$info['price_after'])['price_formatted']
					);
					echo '<span class="button button-orange badge-error-orders">' . esc_html($update_title) . '</span>';
				}
				break;
		}
		?>
    </td>
	<?php if ($is_admin): ?>
        <td data-title="<?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?>">
            <span class="button button-aqua btn-small delete-update" data-id="<?php echo esc_attr($update->id) ?>" data-tooltip="<?php _e('Delete', SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-trash"></i></span>
        </td>
	<?php endif; ?>
</tr>