<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Supdate;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM های where و count با کوئری‌های بومی
// ======================================================================

global $wpdb;

$is_admin = samyar_user_is_admin(get_current_user_id());
?>
<div class="page-options d-flex tabs-wrapper">
    <ul class="list-inline mb-0 order_btn_group nav">
        <li class="list-inline-item nav-select" style="margin-left: -5px;">
            <a class="nav-link <?php echo (!isset($_GET['section'])) ? 'active' : '' ?>" href="<?php echo esc_url(home_url('dashboard/?action=updates')); ?>">
                <span class="button button-light badge-error-orders"><?php _e('All', SAMYAR_TEXT_DOMAIN); ?></span>
            </a>
        </li>
		<?php
		$status_array = ['disable', 'enable', 'increase_amount', 'decrease_amount'];
		if (!empty($status_array)) {
			foreach ($status_array as $row_status) {
				switch ($row_status) {
					case 'disable': $color = "button-default"; $title = __("Disable", SAMYAR_TEXT_DOMAIN); break;
					case 'enable': $color = "button-green"; $title = __("Enable", SAMYAR_TEXT_DOMAIN); break;
					case 'increase_amount': $color = "button-blue"; $title = __("Increase amount", SAMYAR_TEXT_DOMAIN); break;
					case 'decrease_amount': $color = "button-orange"; $title = __("Decrease amount", SAMYAR_TEXT_DOMAIN); break;
					default: $color = "button-light"; $title = ""; break;
				}
				?>
                <li class="list-inline-item nav-select">
                    <a class="nav-link <?php echo (isset($_GET['status']) && $_GET['status'] === $row_status) ? 'active' : '' ?>" href="<?php echo esc_url(home_url('dashboard/?action=updates&status=' . $row_status)); ?>">
                        <span class="button <?php echo esc_attr($color); ?> badge-error-orders"><?php echo esc_html($title); ?></span>
                    </a>
                </li>
			<?php }
		} ?>
    </ul>
</div>

<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_pencil"></i>
        <h5 class="dashboard-posts-title"><?php _e('Updates', SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list">
		<?php
		$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
		$user_id = get_current_user_id();
		$items_per_page = get_user_meta($user_id, 'items_per_page', true) ?: 30;
		$limit = (int) $items_per_page;
		$offset = ($limit * $paged) - $limit;

		// 1. ساخت شروط و پارامترها برای کوئری بومی
		$where = "1=1";
		$params = [];
		if (isset($_GET['status']) && !empty($_GET['status'])) {
			$where .= " AND update_type = %s";
			$params[] = sanitize_text_field($_GET['status']);
		}

		$updates_table = $wpdb->prefix . 'samyar_updates_services';

		// 2. جایگزینی Supdate::where با کوئری بومی
		$query_params = array_merge($params, [$limit, $offset]);
		$updates = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$updates_table} WHERE {$where} ORDER BY date DESC LIMIT %d OFFSET %d",
				$query_params
			)
		);

		if ($updates):
			?>
            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e('ID', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Service', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Date', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Category', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Title', SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php if ($is_admin): ?>
                        <th><span class="nobr"><?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php endif; ?>
                </tr>
                </thead>

                <tbody>
				<?php
				foreach ($updates as $update):
					include(__DIR__ . '/update.php');
				endforeach; ?>
                </tbody>
            </table>
            <div class="table-footer-container">
                <div class="item-right">
                    <label>
                        <select name="kando_select_item_per_page">
                            <option value="10" <?php selected($items_per_page, 10); ?>>10</option>
                            <option value="25" <?php selected($items_per_page, 25); ?>>25</option>
                            <option value="50" <?php selected($items_per_page, 50); ?>>50</option>
                            <option value="100" <?php selected($items_per_page, 100); ?>>100</option>
                        </select>
                    </label>
                </div>
                <div class="item-center">
					<?php
					// 3. جایگزینی Supdate::count با کوئری بومی (بدون LIMIT)
					$total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$updates_table} WHERE {$where}", $params));
					samyar_pagination($total, $limit, $paged);
					?>
                </div>
            </div>
		<?php
		else:
			?>
            <span class="services-notfound"><?php _e('No updates have been added yet.', SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
</div>