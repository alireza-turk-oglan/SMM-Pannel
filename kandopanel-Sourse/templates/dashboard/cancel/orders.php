<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// نابودی ۵ کوئری شمارش با یک کوئری واحد (Compensating Count Query)
// نابودی ORM و Pre-fetching داده‌های سرویس و کاربر
// ======================================================================

global $wpdb;

// 1. کش کردن توابع سنگین کاپبیلیتی و کاربر
$is_normal_user = kando_is_normal_user();
$can_show_user_info = kando_user_can('show_order_user_info');
$can_show_provider_id = kando_user_can('show_order_provider_id');
$current_user_id = get_current_user_id();

// 2. واکشی پیش‌فرض ترجمه‌ها (خارج از حلقه)
$stranslates = \samyar\serviceController::getInstance()->get_translates();
$options = settingsController::getInstance();

$title =  __('your cancel orders', SAMYAR_TEXT_DOMAIN);
?>
<div class="kt-row">
    <div class="column kt-col-xs-12">
		<?php kando_show_alerts('cancel '); ?>
    </div>
</div>

<div class="tickets-navigation">
    <a href="#" class="button button-blue kando-show-cancel-order-filter" data-wpel-link="internal"><?php _e("Filter", SAMYAR_TEXT_DOMAIN); ?></a>
</div>

<div class="kt-row">
    <div class="kt-col-xs-12 kt-col-md-12 float-right">
        <form method="POST" class="samyar-form filter-cancel-orders-form" style="display: none">
            <input type="hidden" name="action" value="samyar_filter_cancel_orders_form">
            <div class="new-api-provider-form-errors"></div>
            <div class="samyar-form-loading"></div>
            <div class="clearfix">
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <input type="text" name="query" placeholder="<?php _e("Enter here", SAMYAR_TEXT_DOMAIN); ?>">
                </div>
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <select name="filter_type">
                        <option value="0"><?php _e("Select the filter type", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="id"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php if ($can_show_user_info): ?>
                            <option value="api-order-id"><?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="api-provider-id"><?php _e("Provider id", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="service-id"><?php _e("Service id", SAMYAR_TEXT_DOMAIN); ?></option>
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

<div class="page-options d-flex tabs-wrapper">
    <ul class="list-inline mb-0 order_btn_group nav">
        <li class="list-inline-item nav-select" style="margin-left: -5px;">
            <a class="nav-link <?= (!isset($_GET['section'])) ? 'active' : '' ?>" href="<?= home_url('dashboard/?action=cancel') ?>">
                <i class="far fa-list-ul" style="margin-right:5px;"></i><?php _e('All', SAMYAR_TEXT_DOMAIN);
				echo '<span class="button button-light badge-error-orders">' . ($counts->all_statuses ?? 0) . '</span>' ?></a></li>
		<?php
		$status_array = cancel_order_status_array();

		// 3. کوئری یکپارچه برای شمارش تمام وضعیت‌ها (جایگزین فراخوانی حلقه‌ای تابع get_count_cancel_orders)
		$uid_condition = $is_normal_user ? $wpdb->prepare(" AND uid = %d", $current_user_id) : "";
		$count_query = "SELECT 
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success,
            SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error,
            COUNT(id) as all_statuses
            FROM {$wpdb->prefix}samyar_order_cancel WHERE 1=1 {$uid_condition}";
		$counts = $wpdb->get_row($count_query);

		if (!empty($status_array)) {
			foreach ($status_array as $row_status) {
				if ($is_normal_user && ($row_status === 'error')) {
					continue;
				}

				switch ($row_status) {
					case 'all':
						$icon = "far fa-list-ul";
						$color = "button-light";
						break;
					case 'pending':
						$icon = "far fa-clock";
						$color = "button-blue";
						break;
					case 'success':
						$icon = "far fa-check";
						$color = "button-green";
						break;
					case 'error':
						$icon = "far fa-exclamation-triangle";
						$color = "button-red";
						break;
					default:
						$icon = "";
						break;
				}
				?>
                <li class="list-inline-item nav-select">
                    <a class="nav-link <?= (isset($_GET['status']) && $_GET['status'] === $row_status) ? 'active' : '' ?>" href="<?= home_url('dashboard/?action=cancel&status=' . $row_status) ?>">
                        <i class="<?= $icon ?>" style="margin-right:5px;margin-top: 3px;"></i>
						<?= samyar_order_status_title($row_status) ?>
						<?php
						// استفاده از داده واکشی شده به جای کوئری مجزا
						$count_val = ($row_status === 'pending') ? $counts->pending : (($row_status === 'success') ? $counts->success : (($row_status === 'error') ? $counts->error : 0));
						echo '<span class="button ' . $color . ' badge-error-orders">' . $count_val . '</span>';
						?>
                    </a>
                </li>
			<?php }
		} ?>
    </ul>
</div>

<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_bag"></i>
        <h5 class="dashboard-posts-title"><?=$title?></h5>
		<?php if (isset($_GET['status']) && ($_GET['status'] === "pending" || $_GET['status'] === "error")): ?>
            <div class="float-left kt-hidden-lg">
                <input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-0" name="cb-select-all-0">
                <label class="kando-cb-label" for="cb-select-all-0"></label>
            </div>
		<?php endif; ?>
		<?php if (isset($_GET['status']) && !empty($_GET['status']) && $_GET['status'] === "error"): ?>
            <a href="#" style="float: left;margin-right: 5px" class="button button-red kt-ajax-button samyar-resend-cancel-orders" data-wpel-link="internal"><?php _e("Resend all errors", SAMYAR_TEXT_DOMAIN); ?></a>
		<?php endif; ?>
    </div>
    <div class="dashboard-posts-list" style="padding-top: 10px;">
		<?php
		// * paginate
		$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
		$limit = 30;
		$offset = ($limit * $paged) - $limit;

		// 4. واکشی مستقیم با $wpdb به جای ORM
		$cancel_table = $wpdb->prefix . 'samyar_order_cancel';
		$where = " WHERE 1=1";
		$params = [];

		if ($is_normal_user) {
			$where .= " AND uid = %d";
			$params[] = $current_user_id;
		}
		$status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
		if (!empty($status_filter)) {
			$where .= " AND status = %s";
			$params[] = $status_filter;
		}

		$query = "SELECT * FROM {$cancel_table} {$where} ORDER BY id DESC LIMIT %d OFFSET %d";
		$params[] = $limit;
		$params[] = $offset;

		$prepared_query = !empty($params) ? $wpdb->prepare($query, $params) : $query;
		$cancel_orders = $wpdb->get_results($prepared_query);

		if ($cancel_orders):
			// 5. Pre-fetching و انهدام N+1 برای سرویس‌ها و کاربران
			$service_ids = [];
			$user_ids = [];
			foreach ($cancel_orders as $co) {
				if (!empty($co->service_id)) $service_ids[] = (int)$co->service_id;
				if (!empty($co->uid)) $user_ids[] = (int)$co->uid;
			}

			$services_map = [];
			if (!empty($service_ids)) {
				$service_ids = array_unique($service_ids);
				$ids_format = implode(',', array_fill(0, count($service_ids), '%d'));
				$services_data = $wpdb->get_results($wpdb->prepare("SELECT id, name FROM {$wpdb->prefix}samyar_services WHERE id IN ($ids_format)", $service_ids));
				foreach ($services_data as $s) {
					$services_map[$s->id] = $s;
				}
			}

			$users_map = [];
			if (!empty($user_ids)) {
				$user_ids = array_unique($user_ids);
				$ids_format = implode(',', array_fill(0, count($user_ids), '%d'));

				$users_data = $wpdb->get_results($wpdb->prepare("SELECT ID, display_name, user_email FROM {$wpdb->prefix}users WHERE ID IN ($ids_format)", $user_ids));
				$mobiles_data = $wpdb->get_results($wpdb->prepare("SELECT user_id, meta_value FROM {$wpdb->prefix}usermeta WHERE meta_key = 'mobile' AND user_id IN ($ids_format)", $user_ids));

				$mobiles_map = [];
				foreach ($mobiles_data as $m) {
					$mobiles_map[$m->user_id] = $m->meta_value;
				}
				foreach ($users_data as $u) {
					$users_map[$u->ID] = [
						'display_name' => $u->display_name,
						'user_email' => $u->user_email,
						'mobile' => $mobiles_map[$u->ID] ?? ''
					];
				}
			}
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
				foreach ($cancel_orders as $cancel_order):
					include(__DIR__ . '/order.php');
				endforeach; ?>
                </tbody>
            </table>
			<?php
			if (!empty($status_filter)) {
				$status = $status_filter;
			} else {
				$status = 'all';
			}

			$uid = isset($_GET['user']) ? sanitize_text_field($_GET['user']) : "";
			$total = get_count_cancel_orders($status, $uid);
			samyar_pagination($total, $limit, $paged)
			?>
		<?php
		else:
			?>
            <span class="orders-notfound"><?php _e("No orders have been added yet.", SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
</div>