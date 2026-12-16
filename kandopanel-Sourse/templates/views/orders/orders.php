<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use kandopanel\currencyController;
use Morilog\Jalali\Jalalian;
use samyar\Order;
use samyar\orderController;
use samyar\Provider;
use samyar\Service;
use samyar\smsController;

$title = __("Your orders", SAMYAR_TEXT_DOMAIN);
?>
<div class="kt-row">
    <div class="column kt-col-xs-12">
		<?php kando_show_alerts('orders'); ?>
    </div>
</div>
<?php include_once(SAMYAR_DIR_TEMPLATE . '/dashboard/orders/buttons.php') ?>
<?php
// ==========================================================
// شمارندهٔ سفارش‌های گیرکردهٔ صفِ ارسال (فلگ ارسال روشن، اما شناسهٔ ارائه‌دهنده ثبت نشده).
// فقط برای کاربرانی که دسترسی ویرایش سفارش دارند؛ حداکثر ۲ کوئریِ ریز در هر بارگذاری
// و تنها زمانی که واقعاً سفارشِ گیرکرده‌ای وجود داشته باشد.
// ==========================================================
if ( function_exists( 'kando_user_can' ) && kando_user_can( 'edit_order' ) ) {
	global $wpdb;
	$stuck_table = $wpdb->prefix . 'samyar_orders';
	$stuck_cond  = "send_flag = 1 AND api_order_id IN ('0', '-1') AND status IN ('inprogress', 'pending', '')";

	$stuck_ids = $wpdb->get_col(
		"SELECT id FROM {$stuck_table} WHERE {$stuck_cond} ORDER BY id DESC LIMIT 20"
	);

	if ( ! empty( $stuck_ids ) ) {
		$stuck_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$stuck_table} WHERE {$stuck_cond}" );
		?>
        <div class="alert alert-danger" role="alert">
            <strong><?= esc_html( sprintf( __( '%d order(s) are stuck in the send queue', SAMYAR_TEXT_DOMAIN ), $stuck_count ) ) ?></strong>
			<?= esc_html__( '(send flag is on, but no provider order ID was recorded). Open the order and use Unlock to release it.', SAMYAR_TEXT_DOMAIN ) ?>
            <span dir="ltr">(<?= esc_html( implode( ', ', array_map( 'intval', $stuck_ids ) ) ) ?><?= $stuck_count > count( $stuck_ids ) ? ', …' : '' ?>)</span>
        </div>
		<?php
	}
}
?>

<div class="kt-row">
    <div class="kt-col-xs-12 kt-col-md-12 float-right">
        <form method="GET" class="samyar-form filter-orders-form" action="<?= home_url("/dashboard") ?>"
              style="display: none">
            <input type="hidden" name="action" value="orders">
            <div class="new-api-provider-form-errors"></div>
            <div class="samyar-form-loading"></div>
            <div class="clearfix">
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <input type="text" name="query" id="query-input"
                           placeholder="<?php _e("Enter here", SAMYAR_TEXT_DOMAIN); ?>">
                    <input type="text" id="query-input-date" style="display: none"
                           placeholder="<?php _e("Enter here", SAMYAR_TEXT_DOMAIN); ?>">
                    <input type="hidden" id="date-query-db" name="date-query" />
					<?php
					$current_language = kando_get_user_language();
					?>
					<?php if($current_language === 'fa_IR'){ ?>
                        <style>
                            /* استایل به آیدی اختصاصی خود تقویم متصل شد */
                            #my-samyar-picker {
                                --dp-font-family: "IRANSans", sans-serif;
                            }
                        </style>
					<?php } ?>
                    <samyar-datepicker
                            id="my-samyar-picker"
                            target="#query-input-date"
						<?php if($current_language !== 'fa_IR'){ ?>
                            calendar="miladi"
						<?php } ?>
                            hidden-target="#date-query-db"
                            format="YYYY/MM/DD"
                            hide-sub-dates>
                    </samyar-datepicker>

                </div>
                <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                    <select name="filter_type" id="filter-type">
                        <option value="0"><?php _e("Select the filter type", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="order-id"><?php _e("Order ID", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="link"><?php _e("order link", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="service-id"><?php _e("Service ID", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="order-date"><?php _e("Creation date", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php if (kando_user_can('show_order_user_info')): ?>
                            <option value="api-order-id"><?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="username"><?php _e("Username", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="email"><?php _e("User email", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="mobile"><?php _e("Mobile number", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="provider"><?php _e("Provider", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php endif; ?>
                    </select>
                </div>
                <div class="column kt-col-xs-12 kt-col-md-2 float-right">
                    <input type="submit" class="button button-green sen "
                           value="<?php _e("Search", SAMYAR_TEXT_DOMAIN); ?>">
                </div>
            </div>
        </form>
    </div>
</div>

<div class="page-options d-flex tabs-wrapper">
    <ul class="list-inline mb-0 order_btn_group nav">
        <li class="list-inline-item nav-select" style="margin-left: -5px;">
            <a class="nav-link <?= (!isset($_GET['section'])) ? 'active' : '' ?>"
               href="<?= home_url('dashboard/?action=orders') ?>">
                <i class="far fa-list-ul" style="margin-right:5px;"></i><?php _e('All', SAMYAR_TEXT_DOMAIN);
				echo '<span class="button button-light badge-error-orders">' . get_count_orders('all') . '</span>' ?>
            </a></li>
		<?php
		$color = "button-default";
		$status_array = order_status_array();
		if (!empty($status_array)) {
			$orders_counts = get_user_order_counts();
			foreach ($status_array as $row_status) {
				if (kando_is_normal_user() && ($row_status === 'error' || $row_status === 'late_update_status' || $row_status === 'custom_order')) {
					continue;
				}

				switch ($row_status) {
					case 'all': $icon = "far fa-list-ul"; $color = "button-light"; break;
					case 'processing': $icon = "far fa-chart-line"; $color = "button-light"; break;
					case 'awaiting':
					case 'pending': $icon = "far fa-clock"; $color = "button-blue"; break;
					case 'inprogress': $icon = "far fa-spinner"; $color = "button-default"; break;
					case 'completed': $icon = "far fa-check"; $color = "button-green"; break;
					case 'partial': $icon = "far fa-hourglass-half"; $color = "button-orange"; break;
					case 'canceled': $icon = "far fa-times-circle"; $color = "button-aqua"; break;
					case 'refunded': $icon = "far fa-undo-alt"; $color = "button-red"; break;
					case 'error': $icon = "far fa-exclamation-triangle"; $color = "button-red"; break;
					case 'late_update_status': $icon = "far fa-exclamation-triangle"; $color = "button-red"; break;
					case 'custom_order': $icon = "far fa-hand-point-up"; $color = "button-red"; break;
					default: $icon = ""; break;
				}
				?>
                <li class="list-inline-item nav-select">
                    <a class="nav-link <?= (isset($_GET['status']) && $_GET['status'] === $row_status) ? 'active' : '' ?>"
                       href="<?= home_url('dashboard/?action=orders&status=' . $row_status) ?>"><i class="<?= $icon ?>"
                                                                                                   style="margin-right:5px;margin-top: 3px;"></i><?= samyar_order_status_title($row_status) ?>
						<?php echo '<span class="button ' . $color . ' badge-error-orders">' . $orders_counts[$row_status] . '</span>'; ?>
                    </a>
                </li>
			<?php }
		} ?>
    </ul>
</div>
<?php
$order_class = new orderController();
$count = $order_class->get_orders_late_update_status(true);
?>
<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_bag"></i>
        <h5 class="dashboard-posts-title"><?php _e("Orders", SAMYAR_TEXT_DOMAIN); ?></h5>
		<?php if (isset($_GET['status']) && ($_GET['status'] === "pending" || $_GET['status'] === "inprogress" || $_GET['status'] === "processing" || $_GET['status'] === "error" || $_GET['status'] === "late_update_status" || $_GET['status'] === 'custom_order')): ?>
            <div class="float-left kt-hidden-lg">
                <input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-0" name="cb-select-all-0">
                <label class="kando-cb-label" for="cb-select-all-0"></label>
            </div>
		<?php endif; ?>
		<?php if (isset($_GET['status']) && !empty($_GET['status']) && $_GET['status'] === "error" && kando_user_can('edit_order')): ?>
            <a href="#" style="float: left;margin-right: 5px"
               class="button button-red kt-ajax-button samyar-resend-orders"
               data-wpel-link="internal"><?php _e("Resend all errors", SAMYAR_TEXT_DOMAIN); ?></a>
            <a href="#" style="float: left;margin-right: 5px"
               class="button button-orange kt-ajax-button samyar-resend-held-orders"
               data-confirm="<?php echo esc_attr__( 'These orders may already be registered at the provider. Resending them may create duplicate orders and financial loss. Have you checked the provider panel?', SAMYAR_TEXT_DOMAIN ); ?>"
               data-wpel-link="internal"><?php _e("Force resend held orders", SAMYAR_TEXT_DOMAIN); ?></a>
            <?php $held_count = kando_count_held_error_orders(); ?>
            <?php if ($held_count > 0): ?>
                <span style="float: left;margin-right: 5px;line-height: 34px;font-size: 12px;color: #b45309;">
                    <?php printf(esc_html__('%s order(s) held for manual review', SAMYAR_TEXT_DOMAIN), esc_html(number_format_i18n($held_count))); ?>
                </span>
            <?php endif; ?>
		<?php endif; ?>
		<?php if (isset($_GET['status']) && !empty($_GET['status']) && $_GET['status'] === "pending" && kando_user_can('edit_order')): ?>
            <a href="#" style="float: left;margin-right: 5px"
               class="button button-red kt-ajax-button samyar-unlock-orders"
               data-wpel-link="internal"><?php _e("Unlock all unshipped orders", SAMYAR_TEXT_DOMAIN); ?></a>
		<?php endif; ?>
    </div>
    <div class="dashboard-posts-list" style="padding-top: 10px;">
		<?php
		global $wpdb;

		$paged = max(1, get_query_var('paged'));
		$user_id = get_current_user_id();
		$items_per_page = get_user_meta($user_id, 'items_per_page', true) ?: 30;

		$table_orders = $wpdb->prefix . 'samyar_orders';
		$table_services = $wpdb->prefix . 'samyar_services';
		$table_api_provider = $wpdb->prefix . 'samyar_api_provider';

		$where_conditions = [];

		if (kando_is_normal_user()) {
			$where_conditions[] = "o.uid = " . intval(get_current_user_id());
		}elseif(isset($_GET['user'])){
			$where_conditions[] = "o.uid = " . intval($_GET['user']);
		}

		if (isset($_GET['status']) && !empty($_GET['status'])) {
			$status = sanitize_text_field($_GET['status']);
			$where_conditions[] = $status === "custom_order"
				? "o.api_provider_id = 0 AND o.status ='pending'"
				: "o.status = '$status'";
		}

		if (isset($_GET['query']) && !empty($_GET['query'])) {
			$search_query = sanitize_text_field($_GET['query']);
			$search_query = smsController::getInstance()->EnglishNumberMobile($search_query);
			$filter_type = sanitize_text_field($_GET['filter_type'] ?? '');

			switch ($filter_type) {
				case 'order-id':
					$order_ids = array_map('intval', array_filter(explode(',', $search_query)));
					if (!empty($order_ids)) {
						$order_ids_string = implode(',', $order_ids);
						$where_conditions[] = "o.id IN ($order_ids_string)";
					} else {
						$where_conditions[] = "1 = 0";
					}
					break;
				case 'api-order-id':
				case 'link':
					$where_conditions[] = $filter_type === 'api-order-id'
						? "o.api_order_id = '$search_query'"
						: "o.link LIKE '%" . $wpdb->esc_like($search_query) . "%'";
					break;
				case 'service-id':
					$where_conditions[] = "o.service_id = " . (int)$search_query;
					break;
				case 'username':
				case 'email':
					if (kando_user_can('show_order_user_info')) {
						$user = $filter_type === 'username' ? get_user_by('login', $search_query) : get_user_by('email', $search_query);
						if ($user) {
							$where_conditions[] = "o.uid = " . $user->ID;
						} else {
							$where_conditions[] = "1 = 0";
						}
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
						$where_conditions[] = "o.api_provider_id = " . (int)$search_query;
					}
					break;
			}
		}

		if (!empty($_GET['date-query'] ?? null) && ($_GET['filter_type'] ?? null) === 'order-date') {
			$date = sanitize_text_field($_GET['date-query']);
			if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
				$where_conditions[] = "DATE(o.created_at) = '{$date}'";
			}
		}

		$main_order_id = isset($_GET['main-id']) ? intval($_GET['main-id']) : 0;
		if ($main_order_id > 0) {
			$where_conditions[] = "o.main_order_id = $main_order_id";
			$where_conditions[] = "o.is_package_item = 1";
		} else {
			$where_conditions[] = "o.main_order_id IS NULL";
		}

		$where_conditions[] = "o.is_drip_feed = 0";
		$where_conditions[] = "(o.service_type IS NULL OR o.service_type != 'subscriptions')";

		$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

		$sql = "SELECT 
    o.*, 
    o.service_type AS order_service_type, 
    s.name AS service_name, 
    s.type AS service_type, 
    s.cancel AS service_cancel,
    p.name AS provider_name,
    p.url AS provider_url,
    p.api_key AS provider_api_key
FROM $table_orders o
LEFT JOIN $table_services s ON o.service_id = s.id
LEFT JOIN $table_api_provider p ON o.api_provider_id = p.id AND COALESCE(o.api_provider_id, 0) > 0
$where_clause
ORDER BY o.id DESC
LIMIT $items_per_page OFFSET " . (($paged - 1) * $items_per_page);

		$orders = $wpdb->get_results($sql);

		if ($wpdb->last_error) {
			error_log($wpdb->last_error);
			$orders = [];
		}

		if ($orders):

			// =========================================================================
			// 1. RAM Caching & PRE-FETCHING (N+1 Query Killer)
			// =========================================================================
			$order_ids = [];
			$user_ids = [];
			foreach ($orders as $o) {
				$order_ids[] = (int)$o->id;
				$user_ids[] = (int)$o->uid;
			}

			$order_ids_str = implode(',', array_unique($order_ids));
			$user_ids_str = implode(',', array_unique(array_filter($user_ids)));

			$meta_map = [];
			$user_map = [];
			$sub_count_map = [];

			// واکشی دسته‌جمعی متاباکس‌های سفارش
			if (!empty($order_ids_str)) {
				$order_metas = $wpdb->get_results("SELECT order_id, meta_key, meta_value FROM {$wpdb->prefix}samyar_ordermeta WHERE order_id IN ($order_ids_str) AND meta_key IN ('quantity_gift', 'site_url')");
				foreach ($order_metas as $m) {
					$meta_map[$m->order_id][$m->meta_key] = $m->meta_value;
				}

				// واکشی دسته‌جمعی تعداد زیرسفارش‌ها
				$sub_counts = $wpdb->get_results("SELECT main_order_id, COUNT(id) as cnt FROM {$table_orders} WHERE main_order_id IN ($order_ids_str) AND is_package_item = 1 GROUP BY main_order_id");
				foreach ($sub_counts as $sc) {
					$sub_count_map[$sc->main_order_id] = $sc->cnt;
				}
			}

			// واکشی دسته‌جمعی اطلاعات و متای کاربران
			if (!empty($user_ids_str)) {
				$users_data = $wpdb->get_results("
                    SELECT u.ID, u.display_name, u.user_email,
                           MAX(CASE WHEN um.meta_key = 'mobile' THEN um.meta_value END) as mobile,
                           MAX(CASE WHEN um.meta_key = 'your_domain' THEN um.meta_value END) as your_domain
                    FROM {$wpdb->users} u
                    LEFT JOIN {$wpdb->usermeta} um ON u.ID = um.user_id AND um.meta_key IN ('mobile', 'your_domain')
                    WHERE u.ID IN ($user_ids_str)
                    GROUP BY u.ID
                ");
				foreach ($users_data as $u) {
					$user_map[$u->ID] = $u;
				}
			}

			// تزریق دیتا به داخل آبجکت سفارش برای استفاده در استایل‌های فرزند
			foreach ($orders as $o) {
				$o->kando_meta_quantity_gift = $meta_map[$o->id]['quantity_gift'] ?? null;
				$o->kando_meta_site_url      = $meta_map[$o->id]['site_url'] ?? null;

				$u_info = $user_map[$o->uid] ?? null;
				$o->kando_user_display_name  = $u_info ? $u_info->display_name : '';
				$o->kando_user_mobile        = $u_info ? $u_info->mobile : '';
				$o->kando_user_domain        = $u_info ? $u_info->your_domain : '';

				$o->kando_sub_count          = $sub_count_map[$o->id] ?? 0;
			}
			// =========================================================================

			?>
			<?php if (isset($_GET['status']) && ($_GET['status'] === "pending" || $_GET['status'] === "inprogress" || $_GET['status'] === "processing" || $_GET['status'] === "error" || $_GET['status'] === "late_update_status" || $_GET['status'] === 'custom_order') && kando_user_can('edit_order')): ?>
            <div class="kt-row" style="margin-bottom: 10px">
                <div class="column kt-col-xs-6 kt-col-md-3 float-right">
                    <select name="change_selected" class="kando_change_selected" style="padding: 7px 15px;">
                        <option value="change-status"><?php _e("Change of status", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="enable-automatic-resend"><?php _e("Enable Automatic Resend", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="delete"><?php _e("remove", SAMYAR_TEXT_DOMAIN); ?></option>
                    </select>
                </div>
                <div class="column kt-col-xs-6 kt-col-md-3 float-right">
                    <a href="#" style="margin-right: 5px"
                       class="button button-red kando-change-status"><?php _e("apply", SAMYAR_TEXT_DOMAIN); ?></a>
                </div>
            </div>

		<?php endif; ?>

            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
					<?php
					$cb_status = ['pending', 'inprogress', 'processing', 'error', 'late_update_status', 'custom_order'];
					if (isset($_GET['status']) && in_array($_GET['status'], $cb_status)): ?>
                        <th id="cb">
                            <input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-1"
                                   name="cb-select-all-1">
                            <label class="kando-cb-label" for="cb-select-all-1"></label>
                        </th>
					<?php endif; ?>
                    <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Details", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Creation date", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("status", SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php if (kando_user_can('show_order_user_info')) { ?>
                        <th><span class="nobr"><?php _e("User information", SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php } ?>
					<?php if (kando_user_can('show_order_provider_id')) { ?>
                        <th><span class="nobr"><?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("API response", SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php } ?>
                    <th><span class="nobr"><?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>

                <tbody>
				<?php
				$style = (int)kando_get_option('order-style', 2);
				foreach ($orders as $order):
					if ($style === 1) {
						include(SAMYAR_DIR_VIEW . '/orders/order/style1.php');
					} else {
						include(SAMYAR_DIR_VIEW . '/orders/order/style2.php');
					}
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
					$where_clause_count = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
					$sql_count = "SELECT COUNT(o.id) AS total FROM $table_orders o LEFT JOIN $table_services s ON o.service_id = s.id $where_clause_count";
					$total_result = $wpdb->get_var($sql_count);

					if ($wpdb->last_error) {
						error_log($wpdb->last_error);
						$total_result = 0;
					}

					$total = (int)$total_result;
					if ($total > 0) {
						samyar_pagination($total, $items_per_page, $paged);
					}
					?>
                </div>
            </div>

		<?php
		else:
			?>
            <span class="orders-notfound"><?php _e("Order not found", SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
    <a href="<?php echo esc_attr(home_url('dashboard/?action=orders&section=new')) ?>"
       class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
</div>

<script>
    jQuery(document).ready(function ($) {
        $(document).on("change", "#filter-type", function () {
            var selectedValue = $(this).val();
            var inputElement = $('#query-input');
            var inputDateElement = $('#query-input-date');

            inputDateElement.hide();
            if (selectedValue === 'order-date') {
                inputDateElement.show();
                inputElement.hide();
            }else{
                inputElement.show();
                inputDateElement.hide();
            }
        });
    });
</script>