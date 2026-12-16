<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM، کاهش کوئری‌های شمارش به ۱ کوئری و کش توابع کاپبیلیتی
// ======================================================================

global $wpdb;

use samyar\Order;
use samyar\orderController;
use samyar\Provider;
use samyar\Refill;
use samyar\Service;

// 1. کش توابع کاپبیلیتی و کاربر
$is_normal_user = kando_is_normal_user();
$can_show_user_info = kando_user_can('show_order_user_info');
$can_show_provider_id = kando_user_can('show_order_provider_id');
$current_user_id = get_current_user_id();

$title = __('your Refill orders', SAMYAR_TEXT_DOMAIN);
$stranslates = \samyar\serviceController::getInstance()->get_translates();
?>
<div class="kt-row">
    <div class="column kt-col-xs-12">
		<?php kando_show_alerts('refill'); ?>
    </div>
</div>

<div class="tickets-navigation">
    <a href="#" class="button button-blue kando-show-refill-order-filter" data-wpel-link="internal"><?php _e("Filter", SAMYAR_TEXT_DOMAIN); ?></a>
</div>

<div class="kt-row">
    <div class="kt-col-xs-12 kt-col-md-12 float-right">
        <form method="POST" class="samyar-form filter-refill-orders-form" style="display: none">
            <input type="hidden" name="action" value="samyar_filter_refill_orders_form">
            <div class="new-api-provider-form-errors"></div>
            <div class="samyar-form-loading"></div>
            <div class="clearfix">
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <input type="text" name="query" placeholder="<?php _e("Enter here", SAMYAR_TEXT_DOMAIN); ?>">
                </div>
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <select name="filter_type">
                        <option value="0"><?php _e("Select the filter type", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="order-id"><?php _e("Order ID", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="api-order-id"><?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="link"><?php _e("Order link", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="service-id"><?php _e("Service ID", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php if ($can_show_user_info): ?>
                            <option value="username"><?php _e("Username", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="email"><?php _e("User email", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="mobile"><?php _e("Mobile", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php endif; ?>
                    </select>
                </div>
                <div class="column kt-col-xs-12 kt-col-md-2 float-right">
                    <input type="submit" class="button button-green sen" value="<?php _e("Search", SAMYAR_TEXT_DOMAIN); ?>">
                </div>
            </div>
        </form>
    </div>
</div>

<?php
// 2. کوئری یکپارچه برای شمارش تمام وضعیت‌های ریفیل (کاهش ۷ کوئری به ۱ کوئری)
$uid_condition = $is_normal_user ? $wpdb->prepare(" AND uid = %d", $current_user_id) : "";
$counts = $wpdb->get_row("
    SELECT 
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'inprogress' THEN 1 ELSE 0 END) as inprogress,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error,
        COUNT(id) as all_statuses
    FROM {$wpdb->prefix}samyar_refill 
    WHERE 1=1 {$uid_condition}
");
$counts_map = [
	'all'        => (int) ($counts->all_statuses ?? 0),
	'pending'    => (int) ($counts->pending ?? 0),
	'inprogress' => (int) ($counts->inprogress ?? 0),
	'completed'  => (int) ($counts->completed ?? 0),
	'rejected'   => (int) ($counts->rejected ?? 0),
	'error'      => (int) ($counts->error ?? 0),
];
?>

<div class="page-options d-flex tabs-wrapper">
    <ul class="list-inline mb-0 order_btn_group nav">
        <li class="list-inline-item nav-select" style="margin-left: -5px;">
            <a class="nav-link <?php echo (!isset($_GET['section'])) ? 'active' : '' ?>" href="<?php echo esc_url(home_url('dashboard/?action=refill')) ?>">
                <i class="far fa-list-ul" style="margin-right:5px;"></i><?php _e('All', SAMYAR_TEXT_DOMAIN);
				echo '<span class="button button-light badge-error-orders">' . $counts_map['all'] . '</span>' ?>
            </a>
        </li>
		<?php
		$status_array = refill_order_status_array();
		if (!empty($status_array)) {
			foreach ($status_array as $row_status) {
				if ($is_normal_user && ($row_status === 'error')) {
					continue;
				}
				switch ($row_status) {
					case 'pending': $icon = "far fa-clock"; $color = "button-blue"; break;
					case 'inprogress': $icon = "far fa-spinner"; $color = "button-default"; break;
					case 'completed': $icon = "far fa-check"; $color = "button-green"; break;
					case 'rejected': $icon = "far fa-times-circle"; $color = "button-aqua"; break;
					case 'error': $icon = "far fa-exclamation-triangle"; $color = "button-red"; break;
					default: $icon = ""; $color = "button-light"; break;
				}
				?>
                <li class="list-inline-item nav-select">
                    <a class="nav-link <?php echo (isset($_GET['status']) && $_GET['status'] === $row_status) ? 'active' : '' ?>" href="<?php echo esc_url(home_url('dashboard/?action=refill&status=' . $row_status)) ?>">
                        <i class="<?php echo esc_attr($icon) ?>" style="margin-right:5px;margin-top: 3px;"></i>
						<?php echo samyar_order_status_title($row_status) ?>
						<?php echo '<span class="button ' . esc_attr($color) . ' badge-error-orders">' . ($counts_map[$row_status] ?? 0) . '</span>'; ?>
                    </a>
                </li>
			<?php }
		} ?>
    </ul>
</div>

<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_bag"></i>
        <h5 class="dashboard-posts-title"><?php echo esc_html($title); ?></h5>
		<?php if (isset($_GET['status']) && ($_GET['status'] === "pending" || $_GET['status'] === "error")): ?>
            <div class="float-left kt-hidden-lg">
                <input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-0" name="cb-select-all-0">
                <label class="kando-cb-label" for="cb-select-all-0"></label>
            </div>
		<?php endif; ?>
		<?php if (isset($_GET['status']) && !empty($_GET['status']) && $_GET['status'] === "error"): ?>
            <a href="#" style="float: left;margin-right: 5px" class="button button-red kt-ajax-button samyar-resend-refill-orders" data-wpel-link="internal"><?php _e("Resend all errors", SAMYAR_TEXT_DOMAIN); ?></a>
		<?php endif; ?>
    </div>
    <div class="dashboard-posts-list" style="padding-top: 10px;">
		<?php
		$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
		$user_id = get_current_user_id();
		$items_per_page = get_user_meta($user_id, 'items_per_page', true) ?: 30;
		$limit = (int) $items_per_page;
		$offset = ($limit * $paged) - $limit;

		// 3. جایگزینی Refill::where با کوئری بومی
		$refill_table = $wpdb->prefix . 'samyar_refill';
		$where = "1=1";
		$params = [];

		if ($is_normal_user) {
			$where .= " AND uid = %d";
			$params[] = $current_user_id;
		}
		if (isset($_GET['status']) && !empty($_GET['status'])) {
			$where .= " AND status = %s";
			$params[] = sanitize_text_field($_GET['status']);
		}

		$params[] = $limit;
		$params[] = $offset;

		$refill_orders = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$refill_table} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d",
				$params
			)
		);

		if ($refill_orders):
			?>
            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Date", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Order ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Details", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php if ($can_show_user_info) { ?>
                        <th><span class="nobr"><?php _e("User information", SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php } ?>
					<?php if ($can_show_provider_id) { ?>
                        <th><span class="nobr"><?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("API response", SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php } ?>
                    <th><span class="nobr"><?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>
                <tbody>
				<?php
				foreach ($refill_orders as $refill_order):
					include(__DIR__ . '/order.php');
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
					$status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'all';
					$uid = isset($_GET['user']) ? sanitize_text_field($_GET['user']) : "";

					$total = $counts_map[$status] ?? 0;
					if ($status === 'all') {
						$total = $counts_map['all'];
					} elseif (!isset($counts_map[$status])) {
						$total = get_count_refill_orders($status, $uid);
					}

					samyar_pagination($total, $limit, $paged);
					?>
                </div>
            </div>
		<?php
		else:
			?>
            <span class="orders-notfound"><?php _e("No orders have been added yet.", SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
</div>