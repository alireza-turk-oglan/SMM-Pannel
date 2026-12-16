<?php

use samyar\Number2Word;
use samyar\Order;
use samyar\Service;
use samyar\walletController;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM های ممنوعه و کش تنظیمات
// ======================================================================

global $wpdb;

if (isset($_POST['order_id']) && !empty($_POST['order_id'])) {
	$order_id = absint($_POST['order_id']);
	$current_user_id = get_current_user_id();

	// 1. جایگزینی Order::find_where با کوئری بومی (فقط فیلدهای ضروری)
	$orders_table = $wpdb->prefix . 'samyar_orders';
	$order = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, service_id, quantity, charge 
             FROM {$orders_table} 
             WHERE id = %d AND uid = %d",
			$order_id, $current_user_id
		)
	);

	if(!$order){
		echo __( 'Order does not exist', SAMYAR_TEXT_DOMAIN );
		wp_die();
	}else{
		// 2. جایگزینی Service::find با کوئری بومی (فقط id و name)
		$services_table = $wpdb->prefix . 'samyar_services';
		$service = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, name FROM {$services_table} WHERE id = %d",
				$order->service_id
			)
		);
		$quantity = $order->quantity;
	}

}else{
	echo __( 'Order ID does not exist', SAMYAR_TEXT_DOMAIN );
	wp_die();
}

// 3. کش کردن تنظیمات پیش‌فرض گیتوی (خارج از لایه HTML)
$default_gateway = kando_get_option('default-gateway', "zarinpal");

?>
<div class="kt-row">
    <div class="column kt-col-xs-12 kt-col-md-12">
        <form method="POST" class="samyar-form repayment-form">
            <input type="hidden" name="action" value="samyar_repayment">
            <input type="hidden" name="order-id" value="<?php echo esc_attr($order->id) ?>"/>
            <input type="hidden" name="service" value="<?php echo esc_attr($service->id) ?>"/>

            <div id="order_review" style="margin-top: 40px;">
                <table class="shop_table">
					<?php
					$basket_html = "";

					// خواندن مبلغ دقیق و نهایی سفارش از دیتابیس به جای محاسبه مجدد
					$total_service = $order->charge;

					//گرفتن اعتبار کیف پول
					$wallet =  walletController::getInstance();
					$data = $wallet->calculate_wallet_payment($total_service);

					$number = new Number2Word();
					$basket_html .= '<thead>
        <tr>
            <th class="product-name">محصول</th>
            <th class="product-total">قیمت</th>
        </tr>
        </thead>
        <tbody>
        <tr class="cart_item">
            <td class="product-name">
                            <span class="product-title">' . esc_attr($service->name) . '&nbsp;<strong class="product-quantity"> &times; ' . esc_html($quantity) . '</strong>							                                </span>
            </td>
            <td class="product-total">
                ' . number_format_i18n((int)$total_service) . ' '.kando_get_currency_base_text(false).'
            </td>
        </tr>
        </tbody>
        <tfoot>

        <tr class="cart-subtotal" style="display: none">
            <th> قیمت کل</th>
            <td><span class="woocommerce-Price-amount amount">' . number_format_i18n((int)$total_service) . '&nbsp;<span class="woocommerce-Price-currencySymbol">'.kando_get_currency_base_text(false).'</span></span></td>
        </tr>';
					if ($data['wallet_payment'] > 0):
						$basket_html .= '<tr class="cart-discount">
            <th>کسر از کیف پول</th>
            <td class="align-left" data-title="اعتبار کیف پول">' . number_format_i18n((int)$data['wallet_payment']) . ' '.kando_get_currency_base_text(false).'</td>
        </tr>';

					endif;
					$basket_html .= '<tr class="cart-discount" style="display: none">
            <th>تخفیف سبد خرید</th>
            <td class="align-left" data-title="تخفیف سبد خرید">0 '.kando_get_currency_base_text(false).'</td>
        </tr>
        <tr class="order-total">
            <th>مبلغ قابل پرداخت</th>
            <td><strong><span class="woocommerce-Price-amount amount">' . number_format_i18n((int)$data['total_payment']) . '&nbsp;<span class="woocommerce-Price-currencySymbol">'.kando_get_currency_base_text(false).'</span></span></strong></td>
        </tr>';
					if (round($data['total_payment']) > 0) {
						$basket_html .= '<tr><th colspan="2">به حروف: <strong><span class="woocommerce-Price-amount amount">' . $number->numberToWords(round($data['total_payment'])) . '&nbsp;<span class="woocommerce-Price-currencySymbol">'.kando_get_currency_base_text(false).'</span></span></strong></th></tr>';
					}
					$basket_html .= '</tfoot>';
					echo $basket_html;

					?>
                </table>

				<?php if ($data['total_payment'] > 0): ?>
					<?php
					$gateway_context_action = 'repayment';
					include(SAMYAR_DIR_TEMPLATE . '/gateways-list/gateways-list.php');
					?>
                    <script>
                        jQuery(document).ready(function ($) {
                            if ($('input:radio[name="payment_method"]').length > 0) {
                                // اضافه کردن کوتیشن دابل اطراف متغیر PHP ضروری است
                                if ($('input:radio[value="<?php echo esc_js($default_gateway); ?>"]').length > 0) {
                                    $('input:radio[value="<?php echo esc_js($default_gateway); ?>"]').attr('checked', true);
                                } else {
                                    $('input:radio[name="payment_method"]:first').attr('checked', true);
                                }
                            }
                        });
                    </script>
				<?php endif; ?>
                <div class="form-row place-order">
                    <button class="button button-green kt-ajax-button alt" id="btn_repayment" >پرداخت</button>
                </div>

            </div>
        </form>
    </div>
</div>