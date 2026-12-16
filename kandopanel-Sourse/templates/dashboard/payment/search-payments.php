<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// رفع فاجعه N+1 در Pmeta و get_user_by با Static Caching
// ======================================================================

global $wpdb;

use kandopanel\currencyController;
use samyar\Pmeta;
use samyar\priceController;

// 1. کش استاتیک توابع کاپبیلیتی و فرمت‌ها
static $can_edit_payment = null;
static $date_format = null;
static $time_format = null;

if ($date_format === null) {
	$can_edit_payment = kando_user_can('edit_payment');
	$date_format = get_option('date_format');
	$time_format = get_option('time_format');
}

$priceSettings = [
	'base_currency_data' => currencyController::getInstance()->getUserCurrency(get_option('site_currency', "IRT")),
	'user_currency_data' => currencyController::getInstance()->getUserCurrency(currencyController::getInstance()->getUserCurrency()),
];
?>
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_creditcard"></i>
        <h5 class="dashboard-posts-title">پرداخت ها</h5>
    </div>
    <div class="dashboard-posts-list">
		<?php

		if ( $payments ):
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
				// prefetch it still fires one SELECT per table row (N+1). In-request only.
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
				foreach ( $payments as $payment ):
					// 2. کش استاتیک کاربران (جایگزینی get_user_by و get_user_meta)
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

					// 3. کش استاتیک متاهای پرداخت (جایگزینی ۴ بار فراخوانی Pmeta::find_where)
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
                    <tr id="order-<?php echo esc_attr( $payment->id ) ?>">
                        <td data-title="<?php _e("Type", SAMYAR_TEXT_DOMAIN); ?>" class="<?php echo ( $payment->status == 1 ) ? 'success-payment' : 'fail-payment'; ?>">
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
							<?php echo esc_attr( $payment->id ) ?>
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
							if ( $user ):
								echo esc_html($user->display_name);
								echo "<br>";
								echo esc_html($user->mobile ?: '');
							endif;
							?>
                        </td>
                        <td data-title="<?php _e("Date", SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo date_i18n( $date_format . ' ' . $time_format, strtotime( $payment->created_at ) ); ?>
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
							if ($ref_id) {
								?>
								<?php _e("Tracking ID:", SAMYAR_TEXT_DOMAIN); ?> <?php echo esc_html($ref_id->meta_value); ?><br>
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
						<?php if ( $can_edit_payment ): ?>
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
				<?php endforeach; ?>
                </tbody>
            </table>
		<?php
		else:
			?>
            <span class="payments-notfound"><?php _e("No transaction has been done yet.", SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
<?php
include(SAMYAR_PATH . '/templates/dashboard/payment/balepay-receipt-modal.php');