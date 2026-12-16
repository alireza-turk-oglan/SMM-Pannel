<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Order;
use samyar\orderController;
use samyar\Provider;
use samyar\Service;

$title =  __("Subscriptions order", SAMYAR_TEXT_DOMAIN);
$stranslates = \samyar\serviceController::getInstance()->get_translates();
?>
<div class="kt-row">
    <div class="column kt-col-xs-12">
		<?php kando_show_alerts('subscriptions'); ?>
    </div>
</div>

<div class="tickets-navigation">
	<?php //echo $title ?><a href="<?php echo esc_attr( home_url( 'dashboard/?action=orders&section=new' ) ) ?>" class="button button-light" data-wpel-link="internal"><?php _e("Add order", SAMYAR_TEXT_DOMAIN); ?></a>
    <a href="#" class="button button-blue kando-show-order-filter" data-wpel-link="internal"><?php _e("Filter", SAMYAR_TEXT_DOMAIN); ?></a>

</div>

<div class="kt-row">
    <div class="kt-col-xs-12 kt-col-md-12 float-right">
        <form method="GET" class="samyar-form filter-orders-form" style="display: none">
            <input type="hidden" name="action" value="subscriptions">
            <div class="new-api-provider-form-errors"></div>
            <div class="samyar-form-loading"></div>
            <div class="clearfix">
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <input type="text" name="query" value="<?= isset($_GET['query']) ? esc_attr($_GET['query']) : '' ?>" placeholder="<?php _e("Enter here", SAMYAR_TEXT_DOMAIN); ?>">
                </div>
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <select name="filter_type">
                        <option value="0"><?php _e("Select the filter type", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="order-id" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'order-id'); ?>><?php _e("Order ID", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="api-order-id" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'api-order-id'); ?>><?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="link" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'link'); ?>><?php _e("Order link", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="service-id" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'service-id'); ?>><?php _e("Service ID", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php if (kando_user_can('show_order_user_info')): ?>
                            <option value="username" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'username'); ?>><?php _e("Username", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="email" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'email'); ?>><?php _e("User email", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="mobile" <?php selected(isset($_GET['filter_type']) ? $_GET['filter_type'] : '', 'mobile'); ?>><?php _e("Mobile", SAMYAR_TEXT_DOMAIN); ?></option>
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
// This template is include_once()'d from inside handle_route() (template-switcher.php:200), so its
// scope has no $wpdb until it is imported. The `global $wpdb;` further down (in the list block) ran
// too late and the page died with: Uncaught Error: Call to a member function get_row() on null.
global $wpdb;
// 1. کوئری یکپارچه برای شمارش تب‌ها (حذف ۸ کوئری N+1 تابع get_count_subscriptions_orders)
$uid_condition = kando_is_normal_user() ? $wpdb->prepare(" AND uid = %d", get_current_user_id()) : "";
$counts = $wpdb->get_row("
    SELECT 
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
        SUM(CASE WHEN status = 'paused' THEN 1 ELSE 0 END) as paused_count,
        SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
        SUM(CASE WHEN status = 'canceled' THEN 1 ELSE 0 END) as canceled_count,
        SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count,
        COUNT(id) as all_statuses
    FROM {$wpdb->prefix}samyar_orders 
    WHERE service_type = 'subscriptions' AND main_order_id IS NULL {$uid_condition}
");
$counts_map = [
	'all'       => (int) ($counts->all_statuses ?? 0),
	'pending'   => (int) ($counts->pending_count ?? 0),
	'active'    => (int) ($counts->active_count ?? 0),
	'paused'    => (int) ($counts->paused_count ?? 0),
	'expired'   => (int) ($counts->expired_count ?? 0),
	'completed' => (int) ($counts->completed_count ?? 0),
	'canceled'  => (int) ($counts->canceled_count ?? 0),
	'error'     => (int) ($counts->error_count ?? 0),
];
?>
<div class="page-options d-flex tabs-wrapper">
    <ul class="list-inline mb-0 order_btn_group nav">
        <li class="list-inline-item nav-select" style="margin-left: -5px;">
            <a class="nav-link <?= (!isset($_GET['section'])) ? 'active' : '' ?>" href="<?= esc_url(home_url('dashboard/?action=subscriptions')) ?>">
                <i class="far fa-list-ul" style="margin-right:5px;"></i><?php _e('All', SAMYAR_TEXT_DOMAIN);
				echo '<span class="button button-light badge-error-orders">' . $counts_map['all'] . '</span>' ?></a></li>
		<?php
		$status_array = ['pending', 'active', 'paused', 'expired', 'completed', 'canceled', 'error'];
		foreach ($status_array as $row_status) {
			switch ($row_status) {
				case 'pending': $icon = "far fa-chart-line"; $color = "button-blue"; break;
				case 'active':  $icon = "far fa-chart-line"; $color = "button-blue"; break;
				case 'paused':  $icon = "far fa-pause-circle"; $color = "button-orange"; break;
				case 'expired': $icon = "far fa-calendar-times"; $color = "button-default"; break;
				case 'completed': $icon = "far fa-check"; $color = "button-green"; break;
				case 'canceled': $icon = "far fa-calendar-times"; $color = "button-default"; break;
				case 'error':   $icon = "far fa-exclamation-triangle"; $color = "button-red"; break;
				default: $icon = ""; $color = "button-light"; break;
			}
			?>
            <li class="list-inline-item nav-select">
                <a class="nav-link <?= (isset($_GET['status']) && $_GET['status'] === $row_status) ? 'active' : '' ?>"
                   href="<?= esc_url(home_url('dashboard/?action=subscriptions&status=' . $row_status)) ?>"><i class="<?= $icon ?>"
                                                                                                               style="margin-right:5px;margin-top: 3px;"></i><?= samyar_order_status_title($row_status) ?>
					<?php echo '<span class="button ' . $color . ' badge-error-orders">' . $counts_map[$row_status] . '</span>'; ?>
                </a>
            </li>
		<?php } ?>
    </ul>
</div>

<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_bag"></i>
        <h5 class="dashboard-posts-title"><?php _e("Subscriptions order", SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list" style="padding-top: 10px;">
	    <?php
	    global $wpdb;

	    // * paginate
	    $paged = max(1, get_query_var('paged'));
	    $user_id = get_current_user_id();
	    $items_per_page = get_user_meta($user_id, 'items_per_page', true) ?: 30;

	    // Table names with WordPress prefix
	    $table_orders = $wpdb->prefix . 'samyar_orders';
	    $table_services = $wpdb->prefix . 'samyar_services';
	    $table_api_provider = $wpdb->prefix . 'samyar_api_provider';

	    // Conditions
	    $where_conditions = [];

	    // If normal user, show only their own orders
	    if (kando_is_normal_user()) {
		    $where_conditions[] = "o.uid = " . intval(get_current_user_id());
	    } elseif (isset($_GET['user']) && !empty($_GET['user'])) {
		    $where_conditions[] = "o.uid = " . intval($_GET['user']);
	    }

	    // Status filter
	    if (isset($_GET['status']) && !empty($_GET['status'])) {
		    $status = sanitize_text_field($_GET['status']);
		    $where_conditions[] = "o.status = '$status'";
	    }

	    // Search filter
	    if (isset($_GET['query']) && !empty($_GET['query']) && isset($_GET['filter_type']) && $_GET['filter_type'] !== '0') {
		    $search_query = sanitize_text_field(trim($_GET['query']));
		    $filter_type = sanitize_text_field($_GET['filter_type']);

		    switch ($filter_type) {
			    case 'order-id':
				    $where_conditions[] = "o.id = " . intval($search_query);
				    break;
			    case 'api-order-id':
				    $where_conditions[] = "o.api_order_id = '$search_query'";
				    break;
			    case 'link':
				    $where_conditions[] = "o.username LIKE '%" . $wpdb->esc_like($search_query) . "%'";
				    break;
			    case 'service-id':
				    $where_conditions[] = "o.service_id = " . intval($search_query);
				    break;
			    case 'username':
				    if (kando_user_can('show_order_user_info')) {
					    $user = get_user_by('login', $search_query);
					    $where_conditions[] = $user ? "o.uid = " . $user->ID : "1 = 0";
				    }
				    break;
			    case 'email':
				    if (kando_user_can('show_order_user_info')) {
					    $user = get_user_by('email', $search_query);
					    $where_conditions[] = $user ? "o.uid = " . $user->ID : "1 = 0";
				    }
				    break;
			    case 'mobile':
				    if (kando_user_can('show_order_user_info')) {
					    $user = kandoGetUserByMobile($search_query);
					    $where_conditions[] = $user ? "o.uid = " . $user->ID : "1 = 0";
				    }
				    break;
			    case 'provider':
				    if (kando_user_can('show_order_user_info')) {
					    $where_conditions[] = "o.api_provider_id = " . intval($search_query);
				    }
				    break;
		    }
	    }

	    // Specific conditions for subscription orders
	    $where_conditions[] = "o.main_order_id IS NULL";
	    $where_conditions[] = "o.service_type = 'subscriptions'";

	    // Build WHERE clause
	    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

	    // Main query
	    $sql = "SELECT 
			o.*, 
			s.name AS service_name, 
			s.type AS service_type, 
			p.name AS provider_name
		FROM $table_orders o
		LEFT JOIN $table_services s ON o.service_id = s.id
		LEFT JOIN $table_api_provider p ON o.api_provider_id = p.id
		$where_clause
		ORDER BY o.id DESC
		LIMIT $items_per_page OFFSET " . (($paged - 1) * $items_per_page);

	    $orders = $wpdb->get_results($sql);

	    if ($wpdb->last_error) {
		    error_log("Samyar Subscriptions Query Error: " . $wpdb->last_error);
		    $orders = [];
	    }

	    if ($orders):
		    // 2. Pre-fetching جامع و انهدام کامل N+1 برای فایل order.php نسخه اشتراک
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

		    $providers_map = [];
		    if (!empty($provider_ids)) {
			    $p_ids_format = implode(',', array_unique($provider_ids));
			    $providers_data = $wpdb->get_results("SELECT id, name FROM {$table_api_provider} WHERE id IN ($p_ids_format)");
			    foreach ($providers_data as $p) $providers_map[$p->id] = $p;
		    }

		    $services_map = [];
		    if (!empty($service_ids)) {
			    $s_ids_format = implode(',', array_unique($service_ids));
			    $services_data = $wpdb->get_results("SELECT * FROM {$table_services} WHERE id IN ($s_ids_format)");
			    foreach ($services_data as $s) $services_map[$s->id] = $s;
		    }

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

		    $order_meta_map = [];
		    if (!empty($order_ids)) {
			    $o_ids_format = implode(',', array_unique($order_ids));
			    $table_ordermeta = $wpdb->prefix . 'samyar_ordermeta';
			    $order_meta_data = $wpdb->get_results("SELECT order_id, meta_key, meta_value FROM {$table_ordermeta} WHERE order_id IN ($o_ids_format) AND meta_key IN ('site_url')");
			    foreach ($order_meta_data as $om) $order_meta_map[$om->order_id][$om->meta_key] = $om->meta_value;
		    }

		    // کش متدهای وردپرسی
		    $cached_gmt_offset  = get_option('gmt_offset');
		    $cached_delay_time  = (int)kando_get_option('delay-time-order', 10);
		    $can_show_provider  = kando_user_can('show_order_provider_info');
		    $can_show_user_info = kando_user_can('show_order_user_info');
		    $can_edit_order     = kando_user_can('edit_order');
		    $is_normal_cached   = kando_is_normal_user();
		    ?>
            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Details", SAMYAR_TEXT_DOMAIN); ?></span></th>
				    <?php if ($can_show_user_info) { ?>
                        <th><span class="nobr"><?php _e("User Information", SAMYAR_TEXT_DOMAIN); ?></span></th>
				    <?php } ?>
				    <?php if (kando_user_can('show_order_provider_id')) { ?>
                        <th><span class="nobr"><?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("API Response", SAMYAR_TEXT_DOMAIN); ?></span></th>
				    <?php } ?>
                    <th><span class="nobr"><?php _e("Creation date", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Update date", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>

                <tbody>
			    <?php
			    foreach ($orders as $order):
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
					// ****** START: CORRECTED PAGINATION LOGIC ******
					// Build the final WHERE clause for counting
					$where_clause_count = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

					// SQL query to count the results
					$sql_count = "SELECT COUNT(o.id) FROM $table_orders o $where_clause_count";

					// Execute the count query
					$total = (int) $wpdb->get_var($sql_count);

					if ($total > 0) {
						samyar_pagination($total, $items_per_page, $paged);
					}
					// ****** END: CORRECTED PAGINATION LOGIC ******
					?>
                </div>
            </div>
		<?php
		else:
			?>
            <span class="orders-notfound"><?php _e("No subscription order has been added yet.", SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
    <a href="<?php echo esc_attr(home_url('dashboard/?action=orders&section=new')) ?>" class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
</div>