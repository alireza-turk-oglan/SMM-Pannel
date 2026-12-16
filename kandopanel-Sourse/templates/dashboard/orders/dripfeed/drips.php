<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Order;
use samyar\priceController;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM ها (find و where) و کش تابع کاپبیلیتی
// ======================================================================

global $wpdb;

$title = __("Drip Feeds Orders Details", SAMYAR_TEXT_DOMAIN);

// 1. کش کردن تابع کاپبیلیتی قبل از حلقه
$can_show_user_info = kando_user_can('show_order_user_info');
?>

<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_lifesaver"></i>
        <h5 class="dashboard-posts-title"><?php printf(__("Details for Drip Feed Order #%s", SAMYAR_TEXT_DOMAIN), isset($_GET['main-id']) ? absint($_GET['main-id']) : 0); ?></h5>
    </div>
    <div class="dashboard-posts-list">
		<?php
		$main_id = isset($_GET['main-id']) ? (int)$_GET['main-id'] : 0;
		if ($main_id > 0) {
			$orders_table = $wpdb->prefix . 'samyar_orders';

			// 2. جایگزینی Order::find با کوئری مستقیم (فقط فیلدهای ضروری)
			$main_order = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT sub_response_orders, charge FROM {$orders_table} WHERE id = %d",
					$main_id
				)
			);

			$runs_data = [];
			$total_runs = 0;
			$data_source_is_db = false;

			if ($main_order && $main_order->sub_response_orders) {
				$decoded_json = json_decode($main_order->sub_response_orders, true);

				if (!is_array($decoded_json)) {
					$decoded_json = [];
				}

				if (isset($decoded_json['orders']) && is_array($decoded_json['orders']) && !empty($decoded_json['orders'])) {
					$data_source_is_db = true;
					$order_ids = $decoded_json['orders'];

					// 3. جایگزینی Order::where با کوئری بومی و امن WHERE IN
					// استفاده از %s چون api_order_id ممکن است رشته باشد
					$ids_format = implode(',', array_fill(0, count($order_ids), '%s'));
					$runs_data = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT id, api_order_id, status, charge, start_counter, remains 
                             FROM {$orders_table} 
                             WHERE api_order_id IN ($ids_format) 
                             ORDER BY id ASC",
							$order_ids
						)
					);
				} elseif (!empty($decoded_json)) {
					$data_source_is_db = false;
					if (!is_array(current($decoded_json))) {
						$runs_data = [$decoded_json];
					} else {
						$runs_data = $decoded_json;
					}
				}
			}

			$total_runs = is_array($runs_data) ? count($runs_data) : 0;

			if ($total_runs > 0) {
				$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
				$user_id = get_current_user_id();
				$items_per_page = get_user_meta($user_id, 'items_per_page', true) ?: 30;
				$limit = $items_per_page;
				$offset = ($limit * $paged) - $limit;

				$paginated_runs = array_slice($runs_data, $offset, $limit);
				?>
                <table class="shop_table shop_table_responsive">
                    <thead>
                    <tr>
                        <th><span class="nobr"><?php _e("Run #", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php if ($data_source_is_db): ?>
                            <th><span class="nobr"><?php _e("Sub Order ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php endif; ?>
						<?php if ($can_show_user_info): ?>
                            <th><span class="nobr"><?php _e("API Order ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php endif; ?>
                        <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Charge", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Start Counter", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Remains", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    </tr>
                    </thead>
                    <tbody>
					<?php
					$run_counter = 0;
					foreach ($paginated_runs as $run):
						// Based on the format, access data as an object (->) or an array ([])
						$sub_order_id = $data_source_is_db ? $run->id : ($run['id'] ?? 'N/A');
						$api_order_id = $data_source_is_db ? $run->api_order_id : ($run['order'] ?? ($run['api_order_id'] ?? 'N/A'));
						$status = $data_source_is_db ? $run->status : ($run['status'] ?? 'N/A');
						$charge = $data_source_is_db ? $run->charge : ($main_order->charge ?? 0);
						$start_counter = $data_source_is_db ? $run->start_counter : ($run['start_count'] ?? 'N/A');
						$remains = $data_source_is_db ? $run->remains : ($run['remains'] ?? 'N/A');
						?>
                        <tr>
                            <td data-title="<?php _e("Run #", SAMYAR_TEXT_DOMAIN); ?>">
								<?php echo esc_html($offset + $run_counter + 1); ?>
                            </td>
							<?php if ($data_source_is_db): ?>
                                <td data-title="<?php _e("Sub Order ID", SAMYAR_TEXT_DOMAIN); ?>">
									<?php echo esc_html($sub_order_id); ?>
                                </td>
							<?php endif; ?>
							<?php if ($can_show_user_info): ?>
                                <td data-title="<?php _e("API Order ID", SAMYAR_TEXT_DOMAIN); ?>">
									<?php echo esc_html($api_order_id); ?>
                                </td>
							<?php endif; ?>
                            <td data-title="<?php _e("Status", SAMYAR_TEXT_DOMAIN); ?>">
                                <span style="display: inline-block;" class="button order-status <?php echo esc_attr(samyar_status_color(strtolower($status))); ?>">
                                    <?php echo esc_html(samyar_order_status_title(strtolower($status))); ?>
                                </span>
                            </td>
                            <td data-title="<?php _e("Charge", SAMYAR_TEXT_DOMAIN); ?>">
								<?php echo priceController::kandoFormatPrice($charge, false)['price_for_show_formatted'] ?>
                            </td>
                            <td data-title="<?php _e("Start Counter", SAMYAR_TEXT_DOMAIN); ?>">
								<?php echo esc_html($start_counter); ?>
                            </td>
                            <td data-title="<?php _e("Remains", SAMYAR_TEXT_DOMAIN); ?>">
								<?php echo esc_html($remains); ?>
                            </td>
                        </tr>
						<?php
						$run_counter++;
					endforeach;
					?>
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
						<?php samyar_pagination($total_runs, $limit, $paged); ?>
                    </div>
                </div>

				<?php
			} else {
				?>
                <span class="orders-notfound"><?php _e("No drip feed run data found for this order.", SAMYAR_TEXT_DOMAIN); ?></span>
				<?php
			}
		} else {
			?>
            <span class="orders-notfound"><?php _e("Invalid Order ID.", SAMYAR_TEXT_DOMAIN); ?></span>
			<?php
		}
		?>
    </div>
</div>