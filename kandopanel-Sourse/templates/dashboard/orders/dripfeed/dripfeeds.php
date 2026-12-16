<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Order;
use samyar\orderController;
use samyar\Provider;
use samyar\Service;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// رفع SQL Injection، کاهش کوئری‌های شمارش، و انهدام N+1
// ======================================================================

global $wpdb;

// 1. کش کردن توابع کاپبیلیتی و کاربر
$is_normal_user = kando_is_normal_user();
$can_show_user_info = kando_user_can('show_order_user_info');
$can_show_provider_id = kando_user_can('show_order_provider_id');
$current_user_id = get_current_user_id();

$title = __("Your drip feeds orders", SAMYAR_TEXT_DOMAIN);
$stranslates = \samyar\serviceController::getInstance()->get_translates();
?>
<div class="kt-row">
    <div class="column kt-col-xs-12">
		<?php kando_show_alerts('dripfeed'); ?>
    </div>
</div>

<div class="tickets-navigation">
    <a href="<?php echo esc_url(home_url('dashboard/?action=orders&section=new')) ?>" class="button button-light" data-wpel-link="internal"><?php _e("Add order", SAMYAR_TEXT_DOMAIN); ?></a>
    <a href="#" class="button button-blue kando-show-order-filter" data-wpel-link="internal"><?php _e("Filter", SAMYAR_TEXT_DOMAIN); ?></a>
</div>

<div class="kt-row">
    <div class="kt-col-xs-12 kt-col-md-12 float-right">
        <form method="GET" class="samyar-form filter-orders-form" action="<?php echo esc_url(home_url("/dashboard")) ?>" style="display: none">
            <input type="hidden" name="action" value="dripfeeds">
            <div class="new-api-provider-form-errors"></div>
            <div class="samyar-form-loading"></div>
            <div class="clearfix">
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <input type="text" name="query" value="<?php echo isset($_GET['query']) ? esc_attr($_GET['query']) : '' ?>" placeholder="<?php _e("Enter here", SAMYAR_TEXT_DOMAIN); ?>">
                </div>
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <select name="filter_type">
                        <option value="0"><?php _e("Select the filter type", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="order-id" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'order-id'); ?>><?php _e("Order ID", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php if ($can_show_user_info): ?>
                            <option value="api-order-id" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'api-order-id'); ?>><?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php endif; ?>
                        <option value="link" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'link'); ?>><?php _e("order link", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="service-id" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'service-id'); ?>><?php _e("Service ID", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php if ($can_show_user_info): ?>
                            <option value="username" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'username'); ?>><?php _e("Username", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="email" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'email'); ?>><?php _e("User Email", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="mobile" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'mobile'); ?>><?php _e("Mobile Number", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="provider" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'provider'); ?>><?php _e("Provider", SAMYAR_TEXT_DOMAIN); ?></option>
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
// 2. کوئری یکپارچه برای شمارش تمام وضعیت‌های تب‌ها (کاهش ۵ کوئری به ۱ کوئری)
$uid_condition = $is_normal_user ? $wpdb->prepare(" AND uid = %d", $current_user_id) : "";
$counts = $wpdb->get_row("
    SELECT 
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'canceled' THEN 1 ELSE 0 END) as canceled,
        COUNT(id) as all_statuses
    FROM {$wpdb->prefix}samyar_orders 
    WHERE is_drip_feed = 1 {$uid_condition}
");
$counts_map = [
	'all'       => (int) ($counts->all_statuses ?? 0),
	'active'    => (int) ($counts->active ?? 0),
	'error'     => (int) ($counts->error ?? 0),
	'completed' => (int) ($counts->completed ?? 0),
	'canceled'  => (int) ($counts->canceled ?? 0),
];
?>

<div class="page-options d-flex tabs-wrapper">
    <ul class="list-inline mb-0 order_btn_group nav">
        <li class="list-inline-item nav-select" style="margin-left: -5px;">
            <a class="nav-link <?php echo (!isset($_GET['section'])) ? 'active' : '' ?>" href="<?php echo esc_url(home_url('dashboard/?action=dripfeeds')) ?>">
                <i class="far fa-list-ul" style="margin-right:5px;"></i><?php _e('All', SAMYAR_TEXT_DOMAIN);
				echo '<span class="button button-light badge-error-orders">' . $counts_map['all'] . '</span>' ?>
            </a></li>
		<?php
		$status_array = array('active', 'error', 'completed', 'canceled');
		if (!empty($status_array)) {
			foreach ($status_array as $row_status) {
				switch ($row_status) {
					case 'active': $icon = "far fa-chart-line"; $color = "button-light"; break;
					case 'completed': $icon = "far fa-check"; $color = "button-green"; break;
					case 'canceled': $icon = "far fa-times-circle"; $color = "button-aqua"; break;
					case 'error': $icon = "far fa-exclamation-triangle"; $color = "button-red"; break;
					default: $icon = ""; $color = "button-light"; break;
				}
				?>
                <li class="list-inline-item nav-select">
                    <a class="nav-link <?php echo (isset($_GET['status']) && $_GET['status'] === $row_status) ? 'active' : '' ?>" href="<?php echo esc_url(home_url('dashboard/?action=dripfeeds&status=' . $row_status)) ?>">
                        <i class="<?php echo esc_attr($icon) ?>" style="margin-right:5px;margin-top: 3px;"></i><?php echo samyar_order_status_title($row_status) ?>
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
        <h5 class="dashboard-posts-title"><?php _e("Drip feeds Orders", SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list" style="padding-top: 10px;">
		<?php
		// * paginate
		$paged = max(1, get_query_var('paged'));
		$user_id = get_current_user_id();
		$items_per_page = get_user_meta($user_id, 'items_per_page', true) ?: 30;

		$table_orders = $wpdb->prefix . 'samyar_orders';
		$table_services = $wpdb->prefix . 'samyar_services';
		$table_api_provider = $wpdb->prefix . 'samyar_api_provider';

		$where_conditions = ["o.main_order_id IS NULL", "o.is_drip_feed = 1"];

		// 3. رفع باگ SQL Injection با استفاده از $wpdb->prepare
		if ($is_normal_user) {
			$where_conditions[] = $wpdb->prepare("o.uid = %d", $current_user_id);
		} elseif (isset($_GET['user']) && !empty($_GET['user'])) {
			$where_conditions[] = $wpdb->prepare("o.uid = %d", intval($_GET['user']));
		}

		if (isset($_GET['status']) && !empty($_GET['status'])) {
			$where_conditions[] = $wpdb->prepare("o.status = %s", sanitize_text_field($_GET['status']));
		}

		if (isset($_GET['query']) && !empty($_GET['query']) && isset($_GET['filter_type']) && $_GET['filter_type'] !== '0') {
			$search_query = sanitize_text_field($_GET['query']);
			$filter_type = sanitize_text_field($_GET['filter_type']);

			switch ($filter_type) {
				case 'order-id':
					$order_ids = array_map('intval', array_filter(explode(',', $search_query)));
					if (!empty($order_ids)) {
						$where_conditions[] = "o.id IN (" . implode(',', $order_ids) . ")";
					} else {
						$where_conditions[] = "1 = 0";
					}
					break;
				case 'api-order-id':
					$where_conditions[] = $wpdb->prepare("o.api_order_id = %s", $search_query);
					break;
				case 'link':
					$where_conditions[] = $wpdb->prepare("o.link LIKE %s", '%' . $wpdb->esc_like($search_query) . '%');
					break;
				case 'service-id':
					$where_conditions[] = $wpdb->prepare("o.service_id = %d", $search_query);
					break;
				case 'username':
				case 'email':
					if ($can_show_user_info) {
						$user = ($filter_type === 'username') ? get_user_by('login', $search_query) : get_user_by('email', $search_query);
						$where_conditions[] = $user ? $wpdb->prepare("o.uid = %d", $user->ID) : "1 = 0";
					}
					break;
				case 'mobile':
					if ($can_show_user_info) {
						$user = kandoGetUserByMobile($search_query);
						$where_conditions[] = $user ? $wpdb->prepare("o.uid = %d", $user->ID) : "1 = 0";
					}
					break;
				case 'provider':
					if ($can_show_user_info) {
						$where_conditions[] = $wpdb->prepare("o.api_provider_id = %d", $search_query);
					}
					break;
			}
		}

		$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
		$limit = (int) $items_per_page;
		$offset = ($paged - 1) * $limit;

		// کوئری اصلی
		$sql = $wpdb->prepare(
			"SELECT o.*, s.name AS service_name, s.type AS service_type, p.name AS provider_name
            FROM $table_orders o
            LEFT JOIN $table_services s ON o.service_id = s.id
            LEFT JOIN $table_api_provider p ON o.api_provider_id = p.id
            $where_clause
            ORDER BY o.id DESC
            LIMIT %d OFFSET %d",
			$limit, $offset
		);

		$orders = $wpdb->get_results($sql);

		if ($wpdb->last_error) {
			error_log("Samyar Dripfeed Query Error: " . $wpdb->last_error);
			$orders = [];
		}

		if ($orders):
			// 4. Pre-fetching جامع و انهدام کامل N+1 برای فایل order.php
			$provider_ids = [];
			$service_ids  = [];
			$user_ids     = [];
			$order_ids    = [];

			foreach ($orders as $order) {
				if ($order->api_provider_id !== "0" && !empty($order->api_provider_id)) $provider_ids[] = (int) $order->api_provider_id;
				if (!empty($order->service_id)) $service_ids[] = (int) $order->service_id;
				if (!empty($order->uid)) $user_ids[] = (int) $order->uid;
				$order_ids[] = (int) $order->id;
			}

			// کش Providers
			$providers_map = [];
			if (!empty($provider_ids)) {
				$p_ids_format = implode(',', array_unique($provider_ids));
				$providers_data = $wpdb->get_results("SELECT id, name FROM {$table_api_provider} WHERE id IN ($p_ids_format)");
				foreach ($providers_data as $p) $providers_map[$p->id] = $p;
			}

			// کش Services (جلوگیری از Service::find در حلقه)
			$services_map = [];
			if (!empty($service_ids)) {
				$s_ids_format = implode(',', array_unique($service_ids));
				$services_data = $wpdb->get_results("SELECT * FROM {$table_services} WHERE id IN ($s_ids_format)");
				foreach ($services_data as $s) $services_map[$s->id] = $s;
			}

			// کش Users و User Meta
			$users_map = [];
			if (!empty($user_ids)) {
				$u_ids_format = implode(',', array_unique($user_ids));
				$users_data = $wpdb->get_results("SELECT ID, display_name FROM {$wpdb->prefix}users WHERE ID IN ($u_ids_format)");
				$user_meta_data = $wpdb->get_results("SELECT user_id, meta_key, meta_value FROM {$wpdb->prefix}usermeta WHERE user_id IN ($u_ids_format) AND meta_key IN ('mobile', 'your_domain')");

				foreach ($users_data as $u) $users_map[$u->ID] = ['display_name' => $u->display_name, 'mobile' => '', 'your_domain' => ''];
				foreach ($user_meta_data as $um) {
					if (isset($users_map[$um->user_id])) $users_map[$um->user_id][$um->meta_key] = $um->meta_value;
				}
			}

			// کش Order Metas
			$order_meta_map = [];
			if (!empty($order_ids)) {
				$o_ids_format = implode(',', array_unique($order_ids));
				$table_ordermeta = $wpdb->prefix . 'samyar_ordermeta';
				$order_meta_data = $wpdb->get_results("SELECT order_id, meta_key, meta_value FROM {$table_ordermeta} WHERE order_id IN ($o_ids_format) AND meta_key IN ('site_url', 'followers', 'following', 'like', 'views', 'comments', 'quantity_by_gift')");
				foreach ($order_meta_data as $om) $order_meta_map[$om->order_id][$om->meta_key] = $om->meta_value;
			}

			// کش Options و Capabilities وردپرس برای خارج کردن از حلقه
			$cached_date_format = get_option('date_format');
			$cached_time_format = get_option('time_format');
			$cached_delay_time  = (int)kando_get_option('delay-time-order', 10);
			$can_show_provider  = kando_user_can('show_order_provider_info');
			$can_edit_order     = kando_user_can('edit_order');
			$is_normal_cached   = kando_is_normal_user();
			?>
            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Details", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Creation date", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Update date", SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php if ($can_show_user_info) { ?>
                        <th><span class="nobr"><?php _e("User Information", SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php } ?>
					<?php if ($can_show_provider_id) { ?>
                        <th><span class="nobr"><?php _e("API Order ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("API Response", SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php } ?>
                    <th><span class="nobr"><?php _e("status", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>
                <tbody>
				<?php
				foreach ($orders as $order):
					// استفاده از هش‌مپ کش شده به جای Provider::find
					if ($order->api_provider_id !== "0" && !empty($order->api_provider_id)) {
						$provider = $providers_map[$order->api_provider_id] ?? null;
					} else {
						$provider = null;
					}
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
					// کوئری شمارش کل برای صفحه‌بندی (با پارامترهای امن)
					$sql_count = "SELECT COUNT(o.id) FROM $table_orders o $where_clause";
					$total = (int) $wpdb->get_var($sql_count);

					if ($total > 0) {
						samyar_pagination($total, $items_per_page, $paged);
					}
					?>
                </div>
            </div>
		<?php
		else:
			?>
            <span class="orders-notfound"><?php _e("No drop feed order has been added yet", SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
    <a href="<?php echo esc_url(home_url('dashboard/?action=orders&section=new')) ?>" class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
</div>