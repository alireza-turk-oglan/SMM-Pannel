<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف فاجعه N+1 در Pmeta و کاهش کوئری‌های شمارش به ۱ کوئری
// ======================================================================

global $wpdb;

use kandopanel\currencyController;
use samyar\Payment;
use samyar\Pmeta;
use samyar\priceController;

// 1. کش استاتیک توابع کاپبیلیتی و فرمت‌ها
static $can_edit_payment = null;
static $can_show_filter = null;
static $date_format = null;
static $time_format = null;

if ($date_format === null) {
	$can_edit_payment = kando_user_can('edit_payment');
	$can_show_filter = kando_user_can('show_payment_filter');
	$date_format = get_option('date_format');
	$time_format = get_option('time_format');
}

// 2. کوئری یکپارچه برای شمارش تمام گیتوی‌ها (کاهش ۱۲ کوئری به ۱ کوئری)
$is_normal_user = kando_is_normal_user();
$current_user_id = get_current_user_id();
$uid_condition = $is_normal_user ? $wpdb->prepare(" AND uid = %d", $current_user_id) : "";
$payment_type_condition = "payment_type IN ('add-credit','increase-credit','set-credit', 'deleted', 'bonus','coupon','referral_transfer')";

$gateway_counts = $wpdb->get_row("
    SELECT 
        SUM(CASE WHEN gateway = 'bitpay' THEN 1 ELSE 0 END) as bitpay,
        SUM(CASE WHEN gateway = 'zarinpal' THEN 1 ELSE 0 END) as zarinpal,
        SUM(CASE WHEN gateway = 'zibal' THEN 1 ELSE 0 END) as zibal,
        SUM(CASE WHEN gateway = 'wallet' THEN 1 ELSE 0 END) as wallet,
        SUM(CASE WHEN gateway = 'ariyaclub' THEN 1 ELSE 0 END) as ariyaclub,
        SUM(CASE WHEN gateway = 'card_to_card' THEN 1 ELSE 0 END) as card_to_card,
        COUNT(id) as all_statuses
    FROM {$wpdb->prefix}samyar_payments 
    WHERE {$payment_type_condition} {$uid_condition}
");
$counts_map = [
	'all'          => (int) ($gateway_counts->all_statuses ?? 0),
	'bitpay'       => (int) ($gateway_counts->bitpay ?? 0),
	'zarinpal'     => (int) ($gateway_counts->zarinpal ?? 0),
	'zibal'        => (int) ($gateway_counts->zibal ?? 0),
	'wallet'       => (int) ($gateway_counts->wallet ?? 0),
	'ariyaclub'    => (int) ($gateway_counts->ariyaclub ?? 0),
	'card_to_card' => (int) ($gateway_counts->card_to_card ?? 0),
];

$priceSettings = [
	'base_currency_data' => currencyController::getInstance()->getUserCurrency(get_option('site_currency', "IRT")),
	'user_currency_data' => currencyController::getInstance()->getUserCurrency(currencyController::getInstance()->getUserCurrency()),
];
?>
<?php if ($can_show_filter): ?>
    <div class="kt-row">
        <div class="kt-col-xs-12 kt-col-md-12 float-right" style="margin-top:5px;">
            <form method="POST" class="samyar-form filter-payments-form">
                <input type="hidden" name="action" value="samyar_filter_payments_form">
                <div class="new-api-provider-form-errors"></div>
                <div class="samyar-form-loading"></div>
                <div class="clearfix">
                    <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                        <input type="text" name="query" placeholder="<?php _e("Enter here", SAMYAR_TEXT_DOMAIN); ?>">
                    </div>
                    <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                        <select name="filter_type">
                            <option value="0"><?php _e("Select the filter type", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="transaction-id"><?php _e("Transaction id", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="order-id"><?php _e("Order ID", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="username"><?php _e("Username", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="email"><?php _e("User email", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="mobile"><?php _e("Mobile", SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                    </div>
                    <div class="column kt-col-xs-12 kt-col-md-2 float-right">
                        <input type="submit" class="button button-green sen" value="<?php _e("Search", SAMYAR_TEXT_DOMAIN); ?>">
                    </div>
                    <div class="column kt-col-xs-6 kt-col-md-3 float-right">
                        <input type="hidden" name="success-status" value="0">
                        <input type="checkbox" value="1" id="success-status" name="success-status">
                        <label style="margin: 20px 0;font-size: 15px;font-weight: bold;" class="publish-notification" for="success-status">فقط موفق ها</label>
                    </div>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

    <div class="page-options d-flex tabs-wrapper">
        <ul class="list-inline mb-0 order_btn_group nav">
            <li class="list-inline-item nav-select" style="margin-left: -5px;">
                <a class="nav-link <?php echo (!isset($_GET['section'])) ? 'active' : '' ?>" href="<?php echo esc_url(home_url('dashboard/?action=payments')) ?>">
					<?php _e('All', SAMYAR_TEXT_DOMAIN);
					echo '<span class="button button-light badge-error-orders">' . $counts_map['all'] . '</span>' ?>
                </a>
            </li>
			<?php
			$gateway_array = array('bitpay', 'zarinpal', 'ariyaclub', 'zibal', 'wallet', 'card_to_card');
			$gateway_array = apply_filters('kando_gateways_list', $gateway_array);

			if (!empty($gateway_array)) {
				foreach ($gateway_array as $row_gateway) {
					switch ($row_gateway) {
						case 'bitpay': $text = __("Bitpay", SAMYAR_TEXT_DOMAIN); $color = "button-red"; break;
						case 'zarinpal': $text = __("Zarinpal", SAMYAR_TEXT_DOMAIN); $color = "button-orange"; break;
						case 'zibal': $text = __("Zibal", SAMYAR_TEXT_DOMAIN); $color = "button-green"; break;
						case 'nextpay': $text = __("Nextpay", SAMYAR_TEXT_DOMAIN); $color = "button-blue"; break;
						case 'mrpardakht': $text = __("Mrpardakht", SAMYAR_TEXT_DOMAIN); $color = "button-blue"; break;
						case 'ariyaclub': $text = __("Ariya Club", SAMYAR_TEXT_DOMAIN); $color = "button-orange"; break;
						case 'wallet': $text = __("Wallet", SAMYAR_TEXT_DOMAIN); $color = "button-aqua"; break;
						case 'card_to_card': $text = __("Card to card", SAMYAR_TEXT_DOMAIN); $color = "button-blue"; break;
						default:
							$result = [];
							$result = apply_filters('kando_payment_list', $result, $row_gateway);
							$text = $result['text'] ?? '';
							$color = $result['color'] ?? 'button-default';
							break;
					}

					$gw_count = $counts_map[$row_gateway] ?? 0;
					if ($gw_count > 0): ?>
                        <li class="list-inline-item nav-select">
                            <a class="nav-link <?php echo (isset($_GET['gateway']) && $_GET['gateway'] === $row_gateway) ? 'active' : '' ?>" href="<?php echo esc_url(home_url('dashboard/?action=payments&gateway=' . $row_gateway)) ?>">
								<?php echo esc_html($text); ?>
								<?php echo '<span class="button ' . esc_attr($color) . ' badge-error-orders">' . $gw_count . '</span>'; ?>
                            </a>
                        </li>
					<?php endif; ?>
				<?php }
			} ?>
            <li class="list-inline-item nav-select">
                <a class="nav-link <?php echo (isset($_GET['status']) && $_GET['status'] == '2') ? 'active' : '' ?>" href="<?php echo esc_url(home_url('dashboard/?action=payments&status=2')) ?>">
					<?php _e("Awaiting confirmation", SAMYAR_TEXT_DOMAIN); ?>
                </a>
            </li>
        </ul>
    </div>

    <div class="dashboard-posts-box dashboard-tickets-box">
        <div class="dashboard-posts-title-holder">
            <i class="elegant-icon icon_creditcard"></i>
            <h5 class="dashboard-posts-title"><?php _e("Credit payments", SAMYAR_TEXT_DOMAIN); ?></h5>
        </div>
        <div class="dashboard-posts-list">
			<?php
			$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
			$user_id = get_current_user_id();
			$items_per_page = get_user_meta($user_id, 'items_per_page', true) ?: 30;
			$limit = (int) $items_per_page;
			$offset = ($limit * $paged) - $limit;

			// 3. جایگزینی Payment::where با کوئری بومی
			$payments_table = $wpdb->prefix . 'samyar_payments';
			$where = "payment_type IN ('add-credit','increase-credit','set-credit', 'deleted', 'bonus','coupon','referral_transfer')";
			$params = [];

			if ($is_normal_user) {
				$where .= " AND uid = %d";
				$params[] = $current_user_id;
			}
			if (isset($_GET['gateway']) && !empty($_GET['gateway'])) {
				$where .= " AND gateway = %s";
				$params[] = sanitize_text_field($_GET['gateway']);
			}
			if (isset($_GET['status']) && $_GET['status'] !== '') {
				$where .= " AND status = %d";
				$params[] = intval($_GET['status']);
			}

			$params[] = $limit;
			$params[] = $offset;

			$payments = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$payments_table} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d",
					$params
				)
			);

			if ($payments):
				?>

                <table class="shop_table shop_table_responsive">
                    <thead>
                    <tr>
                        <th><span class="nobr"><?php _e("Type", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Gateway", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Amount", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("User information", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Date", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Description", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php if ($can_edit_payment): ?>
                            <th><span class="nobr"><?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php endif; ?>
                    </tr>
                    </thead>

                    <tbody>
					<?php
					// Batch-load every payment's meta in a single query. The per-row lookup below
					// is memoised by payment_id, but every row has a distinct id, so without this
					// prefetch it still fires one SELECT per table row (N+1 - 25 queries on the
					// add-credit page). In-request only: nothing is persisted between requests.
					static $pmetas_map = [];
					if ( [] === $pmetas_map ) {
						$prefetch_ids = [];
						foreach ( (array) $payments as $pay_row ) {
							$prefetch_ids[ (int) $pay_row->id ] = (int) $pay_row->id;
						}
						if ( [] !== $prefetch_ids ) {
							$pmetas_table = $wpdb->prefix . 'samyar_paymentmeta';
							$prefetch_ph  = implode( ',', array_fill( 0, count( $prefetch_ids ), '%d' ) );
							$prefetch_ids = array_values( $prefetch_ids );
							foreach ( $wpdb->get_results(
								$wpdb->prepare(
									"SELECT payment_id, meta_key, meta_value FROM {$pmetas_table} WHERE payment_id IN ({$prefetch_ph})",
									$prefetch_ids
								)
							) as $pm ) {
								$pmetas_map[ (int) $pm->payment_id ][ $pm->meta_key ] = $pm->meta_value;
							}
							// Rows carrying no meta must still be marked as loaded, otherwise the
							// per-row fallback below fires one extra query for each of them.
							foreach ( $prefetch_ids as $_pmid ) {
								if ( ! isset( $pmetas_map[ $_pmid ] ) ) {
									$pmetas_map[ $_pmid ] = [];
								}
							}
						}
					}
					foreach ($payments as $payment) {
						// 4. کش استاتیک کاربران (جایگزینی get_user_by و get_user_meta)
						static $users_map = [];
						if (!isset($users_map[$payment->uid])) {
							$users_map[$payment->uid] = $wpdb->get_row(
								$wpdb->prepare(
									"SELECT u.display_name, m.meta_value as mobile 
                                 FROM {$wpdb->prefix}users u 
                                 LEFT JOIN {$wpdb->prefix}usermeta m ON u.ID = m.user_id AND m.meta_key = 'mobile' 
                                 WHERE u.ID = %d",
									$payment->uid
								)
							);
						}
						$user = $users_map[$payment->uid];

						// 5. کش استاتیک متاهای پرداخت (جایگزینی ۴ بار فراخوانی Pmeta::find_where)
						// $pmetas_map is declared and filled in a single batched query above.
						if (!isset($pmetas_map[$payment->id])) {
							$pmetas_table = $wpdb->prefix . 'samyar_paymentmeta';
							$metas = $wpdb->get_results(
								$wpdb->prepare("SELECT meta_key, meta_value FROM {$pmetas_table} WHERE payment_id = %d", $payment->id)
							);
							$mapped = [];
							foreach ($metas as $m) {
								$mapped[$m->meta_key] = $m->meta_value;
							}
							$pmetas_map[$payment->id] = $mapped;
						}
						$metas = $pmetas_map[$payment->id];

						$credit_before_charge = isset($metas['credit_before_charge']) ? (object)['meta_value' => $metas['credit_before_charge']] : null;
						$ref_id = isset($metas['ref_id']) ? (object)['meta_value' => $metas['ref_id']] : null;
						$receipt_url = $metas['balepay_receipt_url'] ?? '';

						// برای coupon_code که در کد قدکی با order_id واکشی می‌شد
						$coupon_code = null;
						if ($payment->payment_type == "coupon" && !empty($payment->order_id)) {
							if (!isset($pmetas_map[$payment->order_id])) {
								$pmetas_table = $wpdb->prefix . 'samyar_paymentmeta';
								$metas_ord = $wpdb->get_results(
									$wpdb->prepare("SELECT meta_key, meta_value FROM {$pmetas_table} WHERE payment_id = %d", $payment->order_id)
								);
								$mapped_ord = [];
								foreach ($metas_ord as $m) {
									$mapped_ord[$m->meta_key] = $m->meta_value;
								}
								$pmetas_map[$payment->order_id] = $mapped_ord;
							}
							if (isset($pmetas_map[$payment->order_id]['coupon_code'])) {
								$coupon_code = (object)['meta_value' => $pmetas_map[$payment->order_id]['coupon_code']];
							}
						}
						?>
                        <tr id="order-<?php echo esc_attr($payment->id) ?>">
                            <td data-title="<?php _e("Type", SAMYAR_TEXT_DOMAIN); ?>" class="<?php echo ($payment->status == 1) ? 'success-payment' : 'fail-payment'; ?>">
								<?php if ($payment->payment_type == "add-credit"): ?>
                                    <span style="color: #00a699;font-size: 20px;" data-tooltip="<?php _e("Add funds", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-plus"></i></span>
								<?php elseif ($payment->payment_type == "decrease-credit"): ?>
                                    <span style="color: #e60921;font-size: 20px;" data-tooltip="<?php _e("Decrease credit", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-minus"></i></span>
								<?php elseif ($payment->payment_type == "set-credit"): ?>
                                    <span style="color: #00a699;font-size: 20px;" data-tooltip="<?php _e("Set credit", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-credit-card"></i></span>
								<?php elseif ($payment->payment_type == "order"): ?>
                                    <span style="color: #e60921;font-size: 20px;"><i class="fal fa-minus" data-tooltip="<?php _e("Credit reduction for order", SAMYAR_TEXT_DOMAIN); ?>"></i></span>
								<?php elseif ($payment->payment_type == "refund"): ?>
                                    <span style="color: #00a699;font-size: 23px" data-tooltip="<?php _e("Refund", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-undo"></i></span>
								<?php elseif ($payment->payment_type == "bonus"): ?>
                                    <span style="color: #00a699;font-size: 23px" data-tooltip="<?php _e("Bonus", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-award"></i></span>
								<?php elseif ($payment->payment_type == "coupon"): ?>
                                    <span style="color: #00a699;font-size: 23px" data-tooltip="<?php _e("Coupon", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-gift"></i></span>
								<?php endif; ?>
                            </td>

                            <td data-title="<?php _e("ID", SAMYAR_TEXT_DOMAIN); ?>">
								<?php echo esc_attr($payment->id) ?>
                            </td>
                            <td data-title="<?php _e("Gateway", SAMYAR_TEXT_DOMAIN); ?>">
								<?php
								switch ($payment->gateway) {
									case 'bitpay': $text = __("Bitpay", SAMYAR_TEXT_DOMAIN); $color = "button-red"; break;
									case 'zarinpal': $text = __("Zarinpal", SAMYAR_TEXT_DOMAIN); $color = "button-orange"; break;
									case 'zibal': $text = __("Zibal", SAMYAR_TEXT_DOMAIN); $color = "button-green"; break;
									case 'nextpay': $text = __("Nextpay", SAMYAR_TEXT_DOMAIN); $color = "button-blue"; break;
									case 'mrpardakht': $text = __("Mrpardakht", SAMYAR_TEXT_DOMAIN); $color = "button-blue"; break;
									case 'ariyaclub': $text = __("Ariya Club", SAMYAR_TEXT_DOMAIN); $color = "button-orange"; break;
									case 'wallet': $text = __("Wallet", SAMYAR_TEXT_DOMAIN); $color = "button-aqua"; break;
									case 'card_to_card': $text = __("Card to card", SAMYAR_TEXT_DOMAIN); $color = "button-blue"; break;
									default:
										$result = [];
										$result = apply_filters('kando_payment_list', $result, $payment->gateway);
										$text = $result['text'] ?? '';
										$color = $result['color'] ?? 'button-default';
										break;
								}
								?>
								<?php echo '<span class="button ' . esc_attr($color) . ' badge-error-orders">' . esc_html($text) . '</span>'; ?>
                            </td>
                            <td data-title="<?php _e("Amount", SAMYAR_TEXT_DOMAIN); ?>">
								<?php echo priceController::kandoFormatPrice($payment->amount, false)['price_for_show_formatted'] ?>
                            </td>
                            <td data-title="<?php _e("User information", SAMYAR_TEXT_DOMAIN); ?>">
								<?php
								if ($user && ($is_normal_user || kando_user_can('show_order_user_info'))):
									echo esc_html($user->display_name);
									echo "<br>";
									echo esc_html($user->mobile ?: '');
								elseif ($user):
									echo esc_html('#' . $payment->uid);
								endif;
								?>
                            </td>
                            <td data-title="<?php _e("Date", SAMYAR_TEXT_DOMAIN); ?>">
								<?php echo date_i18n($date_format . ' ' . $time_format, strtotime($payment->created_at)); ?>
                            </td>
                            <td data-title="<?php _e("Description", SAMYAR_TEXT_DOMAIN); ?>">
								<?php echo esc_attr($payment->note); ?>
								<?php if ($payment->order_id && $payment->status === "1" && ($payment->payment_type === "decrease-credit" || $payment->payment_type === "refound") && $can_edit_payment): ?>
                                    (
                                    <a href="<?php echo esc_url(home_url('dashboard/?action=orders&section=edit&id=' . esc_attr($payment->order_id))) ?>"><?php _e("Order", SAMYAR_TEXT_DOMAIN); ?></a>)
								<?php endif ?>

								<?php
								if ($payment->payment_type == "coupon" && $coupon_code && $coupon_code->meta_value) {
									echo sprintf(__('Gift amount from coupon %s added to wallet.', SAMYAR_TEXT_DOMAIN), esc_html($coupon_code->meta_value));
									echo '<br>';
								}
								if ($payment->payment_type == "bonus") {
									echo sprintf(__('Bonus added for payment ID: %1$s <br>', SAMYAR_TEXT_DOMAIN), esc_html($payment->order_id));
								}
								?>
								<?php
								if ($credit_before_charge) {
									?>
									<?php _e("Credit before charging:", SAMYAR_TEXT_DOMAIN); ?> <?php echo priceController::kandoFormatPrice($credit_before_charge->meta_value, false)['price_for_show_formatted']; ?>
                                    <br>
								<?php }
								?>
								<?php
								if ($ref_id) {
									?>
									<?php _e("Tracking ID:", SAMYAR_TEXT_DOMAIN); ?>   <?php echo esc_html($ref_id->meta_value); ?><br>
								<?php }
								?>
                            </td>
                            <td data-title="<?php _e("Status", SAMYAR_TEXT_DOMAIN); ?>">
								<?php
								switch ($payment->status) {
									case 0: echo "<span style='color: #f58'>" . __("Unsuccessful", SAMYAR_TEXT_DOMAIN) . "</span>"; break;
									case 1: echo "<span style='color: #7ccc77'>" . __("Successful", SAMYAR_TEXT_DOMAIN) . "</span>"; break;
									case 2: echo "<span style='color: #7793cc'>" . __("Awaiting confirmation", SAMYAR_TEXT_DOMAIN) . "</span>"; break;
                                    case -1: echo "<span style='color: #999'>" . __("Cancelled", SAMYAR_TEXT_DOMAIN) . "</span>"; break;
								}
								?>
                            </td>
							<?php if ($can_edit_payment): ?>
                                <td data-title="<?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?>">
									<?php if($payment->gateway === "zarinpal"){ ?>
                                        <span class="button button-blue kt-modal-button kando-show-info" data-modal="info" data-order="<?php echo esc_attr($payment->id) ?>" data-type="inquiry" data-tooltip="<?php _e("Inquiry from zarinpal", SAMYAR_TEXT_DOMAIN); ?>"><?php _e("Inquiry", SAMYAR_TEXT_DOMAIN); ?></span>
									<?php } ?>

									<?php
									if ($payment->status == 2 && !empty($receipt_url)) {
										echo '<span class="button button-orange btn-view-receipt" style="margin-left:5px; cursor:pointer;" data-img="'.esc_url($receipt_url).'" data-id="'.esc_attr($payment->id).'"><i class="fal fa-image"></i> بررسی رسید</span>';
									}
									?>

                                    <a href="#" class="button button-green kando-change-payment-status" data-id="<?php echo esc_attr($payment->id) ?>" data-status="<?php echo esc_attr($payment->status) ?>"><?php _e("Edit", SAMYAR_TEXT_DOMAIN); ?></a>
                                </td>
							<?php endif; ?>
                        </tr>
					<?php } ?>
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
						$gateway_filter = isset($_GET['gateway']) ? sanitize_text_field($_GET['gateway']) : 'all';
						$total = $counts_map[$gateway_filter] ?? 0;
						if ($gateway_filter === 'all') {
							$total = $counts_map['all'];
						} elseif (!isset($counts_map[$gateway_filter])) {
							// اگر گیتوی دلخواه بود از تابع اصلی استفاده می‌کنیم
							$total = get_count_payments($gateway_filter);
						}
						samyar_pagination($total, $limit, $paged);
						?>
                    </div>
                </div>
			<?php
			else:
				?>
                <span class="payments-notfound"><?php _e("No transaction has been done yet.", SAMYAR_TEXT_DOMAIN); ?></span>
			<?php
			endif;
			?>
        </div>
    </div>

<?php
include(SAMYAR_PATH . '/templates/dashboard/payment/balepay-receipt-modal.php');