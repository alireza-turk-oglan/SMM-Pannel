<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Order;
use samyar\Provider;
use samyar\Service;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM و انهدام N+1 در واکشی پروایدرها
// ======================================================================

global $wpdb;

// 1. کش کردن تابع ادمین
$is_admin = samyar_is_admin();
$title = __("Users' Orders", SAMYAR_TEXT_DOMAIN);
?>
<?php include_once(SAMYAR_DIR_TEMPLATE . '/dashboard/orders/buttons.php') ?>
<?php if ($is_admin): ?>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-12 float-right">
            <form method="POST" class="samyar-form filter-orders-form">
                <input type="hidden" name="action" value="samyar_filter_orders_form">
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
                            <option value="username"><?php _e("Username", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="email"><?php _e("User email", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="mobile"><?php _e("Mobile", SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                    </div>
                    <div class="column kt-col-xs-12 kt-col-md-2 float-right">
                        <input type="submit" class="button button-green sen" value="<?php _e("Search", SAMYAR_TEXT_DOMAIN); ?>">
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="dashboard-posts-box dashboard-tickets-box">
        <div class="dashboard-posts-title-holder">
            <i class="elegant-icon icon_lifesaver"></i>
            <h5 class="dashboard-posts-title"><?php _e("Users' Orders", SAMYAR_TEXT_DOMAIN); ?></h5>
        </div>
        <div class="dashboard-posts-list">
			<?php
			$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
			$limit = 30;
			$offset = ($limit * $paged) - $limit;

			// 2. جایگزینی ORM با کوئری بومی (به دلیل عدم دسترسی به فایل order.php، از SELECT * استفاده می‌شود)
			$orders_table = $wpdb->prefix . 'samyar_orders';
			$orders = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$orders_table} WHERE main_order_id IS NULL ORDER BY id DESC LIMIT %d OFFSET %d",
					$limit, $offset
				)
			);

			if ($orders):
				// 3. Pre-fetching و انهدام N+1 برای واکشی پروایدرها
				$provider_ids = [];
				foreach ($orders as $order) {
					if ($order->api_provider_id !== "0" && !empty($order->api_provider_id)) {
						$provider_ids[] = (int) $order->api_provider_id;
					}
				}

				$providers_map = [];
				if (!empty($provider_ids)) {
					$provider_ids = array_unique($provider_ids);
					$ids_format = implode(',', array_fill(0, count($provider_ids), '%d'));
					$providers_data = $wpdb->get_results(
						$wpdb->prepare("SELECT id, name FROM {$wpdb->prefix}samyar_api_provider WHERE id IN ($ids_format)", $provider_ids)
					);
					foreach ($providers_data as $p) {
						$providers_map[$p->id] = $p;
					}
				}
				?>

                <table class="shop_table shop_table_responsive">
                    <thead>
                    <tr>
                        <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Registration Date", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Details", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php if ($is_admin): ?>
                            <th><span class="nobr"><?php _e("User Information", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("API Order ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("API Response", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php endif; ?>
                        <th><span class="nobr"><?php _e("Actions", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    </tr>
                    </thead>

                    <tbody>
					<?php
					foreach ($orders as $order):
						// 4. استفاده از هش‌مپ کش شده به جای Provider::find
						if ($order->api_provider_id !== "0" && !empty($order->api_provider_id)) {
							$provider = $providers_map[$order->api_provider_id] ?? null;
						} else {
							$provider = null;
						}
						include(SAMYAR_DIR_TEMPLATE.'/dashboard/orders/order.php');
					endforeach; ?>
                    </tbody>
                </table>
				<?php
				$status = 'all';
				$total = get_count_orders($status);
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
        <a href="<?php echo esc_url(home_url('dashboard/?action=orders&section=new')) ?>" class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
    </div>
<?php endif; ?>