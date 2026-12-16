<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Order;
use samyar\priceController;
use samyar\Provider;
use samyar\Service;
use samyar\serviceController;

$title = __("Subscription orders", SAMYAR_TEXT_DOMAIN);
$stranslates = \samyar\serviceController::getInstance()->get_translates();
?>


<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_lifesaver"></i>
        <h5 class="dashboard-posts-title"><?php _e("Subscription orders", SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list">
		<?php
		$main_id = isset($_GET['main-id']) ? (int)$_GET['main-id'] : 0;
		// * paginate
		$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;//شماره صفحه فعلی
		$limit = 30; //تعداد قابل نمایش
		$offset = ($limit * $paged) - $limit;

		global $wpdb;
		$table_orders = $wpdb->prefix . 'samyar_orders';

		// 1. نابودی ORM برای واکشی زیرسفارش‌ها
		$orders = $wpdb->get_results($wpdb->prepare("
			SELECT * FROM {$table_orders} 
			WHERE main_order_id = %d 
			ORDER BY id DESC 
			LIMIT %d OFFSET %d
		", $main_id, $limit, $offset));

		if ($orders):
			// 2. Pre-fetching و کش دیتای سرویس‌ها و پروایدرها
			$provider_ids = [];
			$service_ids  = [];
			foreach ($orders as $order) {
				if ($order->api_provider_id !== "0") $provider_ids[] = (int) $order->api_provider_id;
				if (!empty($order->service_id)) $service_ids[] = (int) $order->service_id;
			}

			$providers_map = [];
			if (!empty($provider_ids)) {
				$p_ids_format = implode(',', array_unique($provider_ids));
				$providers_data = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}samyar_api_provider WHERE id IN ($p_ids_format)");
				foreach ($providers_data as $p) $providers_map[$p->id] = $p;
			}

			$services_map = [];
			if (!empty($service_ids)) {
				$s_ids_format = implode(',', array_unique($service_ids));
				$services_data = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}samyar_services WHERE id IN ($s_ids_format)");
				foreach ($services_data as $s) $services_map[$s->id] = $s;
			}

			// کش تاریخ سیستم
			$cached_date_format = get_option('date_format');
			$cached_time_format = get_option('time_format');
			?>

            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Details", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("amount", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Creation date", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Update date", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>

                <tbody>
				<?php
				foreach ($orders as $order):
					// خواندن از کش محلی O(1)
					$provider = ($order->api_provider_id !== "0") ? ($providers_map[$order->api_provider_id] ?? null) : null;
					$service  = $services_map[$order->service_id] ?? null;
					?>
                    <tr id="order-<?php echo esc_attr($order->id) ?>">
                        <td data-title="<?php _e("ID", SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_attr($order->id) ?>
                        </td>
                        <td data-title="<?php _e("Details", SAMYAR_TEXT_DOMAIN); ?>">
                            <ul class="order-details">
								<?php if ($service): ?>
                                    <li><?php _e("Service:", SAMYAR_TEXT_DOMAIN); ?> <?php echo esc_attr($service->id) ?>&nbsp;-&nbsp;<?php echo esc_attr(serviceController::getInstance()->get_title($stranslates, $service)) ?></li>
								<?php endif; ?>

                                <li><?php _e("Link:", SAMYAR_TEXT_DOMAIN); ?> <?php echo esc_attr( $order->link ) ?></li>
                                <li><?php _e("Quantity:", SAMYAR_TEXT_DOMAIN); ?> <?= $order->quantity ?></li>
                            </ul>

                        </td>
                        <td data-title="<?php _e("amount:", SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo priceController::kandoFormatPrice((float)$order->charge, false)['price_for_show_formatted'] ?>
                        </td>
                        <td data-title="<?php _e("Creation date", SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo date_i18n($cached_date_format.' '.$cached_time_format, strtotime($order->created_at)) ?>
                        </td>
                        <td data-title="<?php _e("Update date", SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo date_i18n($cached_date_format.' '.$cached_time_format, strtotime($order->update_at)) ?>
                        </td>

                        <td data-title="<?php _e("Status", SAMYAR_TEXT_DOMAIN); ?>">
                            <span style="display: inline-block;" class="button order-status <?= samyar_status_color($order->status) ?>">
                                <?php echo samyar_order_status_title(esc_attr($order->status)); ?>
                            </span>
                        </td>
                    </tr>
				<?php endforeach; ?>
                </tbody>
            </table>
			<?php
			// 3. نابودی Order::count و جایگزینی با متد بهینه COUNT
			$total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$table_orders} WHERE main_order_id = %d", $main_id));
			samyar_pagination($total, $limit, $paged);
			?>
		<?php
		else:
			?>
            <span class="orders-notfound"><?php _e("No part has been added yet.", SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>

</div>
