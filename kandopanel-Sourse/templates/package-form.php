<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use kandoNumber\Number;
use kandonumber\numberLand;
use kandoNumber\numberService;
use kandopanel\currencyController;
use samyar\Number2Word;
use samyar\priceController;
use samyar\walletController;

// =========================================================================
// 1. RAM Caching, Security & Pre-fetching Layer
// =========================================================================
// جلوگیری از حمله XSS و تبدیل به عدد صحیح (absint)
$package_id = isset($_GET['package_id']) ? absint($_GET['package_id']) : 0;

$currency_ctrl = currencyController::getInstance();
$priceSettings = [
	'base_currency_data' => $currency_ctrl->getCurrencyByCode(get_option('site_currency', "IRT")),
	'user_currency_data' => $currency_ctrl->getCurrencyByCode($currency_ctrl->getUserCurrency()),
];

$options = settingsController::getInstance();
$representations_attr = kando_get_option('representations');
$representations_attr = is_array($representations_attr) ? $representations_attr : [];

$title = "";
$this_representation = [];
$total_package = 0;

if ($package_id > 0 && isset($representations_attr[$package_id])) {
	$this_representation = $representations_attr[$package_id];
	$total_package = isset($this_representation['amount']) ? (float)$this_representation['amount'] : 0;

	switch ($package_id) {
		case 1:
			$title = __("Gold Representation", SAMYAR_TEXT_DOMAIN);
			break;
		case 2:
			$title = __("Silver Representation", SAMYAR_TEXT_DOMAIN);
			break;
		case 3:
			$title = __("Bronze Representation", SAMYAR_TEXT_DOMAIN);
			break;
	}
}

// جلوگیری از درگیری دیتابیس برای کاربران لاگین نشده
$is_logged_in = is_user_logged_in();
$current_user_id = $is_logged_in ? get_current_user_id() : 0;
$user_credit = 0;

if ($is_logged_in) {
	$wallet = walletController::getInstance();
	$credit_data = $wallet->getUserCredit($current_user_id);
	$user_credit = isset($credit_data['price']) ? (float)$credit_data['price'] : 0;
}

// محاسبات کیف پول و پرداختی‌ها در لایه پردازش PHP
// فقط وقتی موجودی کل قیمت بسته را پوشش می‌دهد گزینهٔ کیف پول نمایش داده می‌شود
$can_pay_with_wallet = ($total_package > 0 && $user_credit >= $total_package);
$wallet_payment = $can_pay_with_wallet ? $total_package : 0;
$total_payment = $total_package;

// کش کردن قیمت‌های فرمت شده برای جلوگیری از فراخوانی مجدد کلاس در HTML
$formatted_package_price = priceController::kandoFormatPrice($total_package, false)['price_for_show_formatted'];
$formatted_wallet_payment = priceController::kandoFormatPrice($wallet_payment, false)['price_for_show_formatted'];
$formatted_total_payment = priceController::kandoFormatPrice((float)$total_payment, false)['price_for_show_formatted'];

$formatted_zero_payment = priceController::kandoFormatPrice(0)['price_for_show_formatted'];
$formatted_wallet_balance = priceController::kandoFormatPrice($user_credit, false)['price_for_show_formatted'];

$rounded_total_payment = round($total_payment);
$number2word = new Number2Word();
$total_payment_words = $rounded_total_payment > 0 ? $number2word->numberToWords($rounded_total_payment) : "";
$currency_base_text = kando_get_currency_base_text();

$gateway_context_action = 'get-package';
// =========================================================================
?>

<div class="kt-row">
    <form method="POST" class="samyar-form package-form-order">
        <input type="hidden" name="action" value="kando_package_order">
        <input type="hidden" name="package_id" value="<?= esc_attr($package_id) ?>">
        <div class="column kt-col-xs-12 kt-col-md-12 float-left">

            <div class="kt-row">
                <div class="samyar-form-loading"></div>
                <div id="order_review" class="column kt-col-xs-12 kt-col-md-12" style="margin-top: 40px;">
                    <table class="shop_table">
                        <thead>
                        <tr>
                            <th class="product-name"><?php _e('Product', SAMYAR_TEXT_DOMAIN); ?></th>
                            <th class="product-total"><?php _e('Price', SAMYAR_TEXT_DOMAIN); ?></th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr class="cart_item">
                            <td class="product-name">
                                <span class="product-title">
                                    <?php _e('Purchase', SAMYAR_TEXT_DOMAIN); ?> <?= esc_html($title) ?>&nbsp;
                                </span>
                            </td>
                            <td class="product-total">
								<?= esc_html($formatted_package_price) ?>
                            </td>
                        </tr>
                        </tbody>
                        <tfoot>

						<?php if ($wallet_payment > 0): ?>
                            <tr class="cart-discount" id="kp-wallet-row" style="display:none">
                                <th><?php _e('Deduct from Wallet', SAMYAR_TEXT_DOMAIN); ?></th>
                                <td class="align-left" data-title="<?php _e('Wallet Balance', SAMYAR_TEXT_DOMAIN); ?>"><?= esc_html($formatted_wallet_payment) ?></td>
                            </tr>
						<?php endif; ?>

                        <tr class="cart-subtotal" style="display: none">
                            <th><?php _e('Total Price', SAMYAR_TEXT_DOMAIN); ?></th>
                            <td><span class="amount"><?= esc_html($formatted_package_price) ?>&nbsp;</span></td>
                        </tr>

                        <tr class="order-total">
                            <th><?php _e('Amount Payable', SAMYAR_TEXT_DOMAIN); ?></th>
                            <td><strong><span class="amount" id="kp-payable" data-wallet="<?= esc_attr($formatted_zero_payment) ?>" data-gateway="<?= esc_attr($formatted_total_payment) ?>"><?= esc_html($formatted_total_payment) ?></span>&nbsp;</strong></td>
                        </tr>

						<?php if ($rounded_total_payment > 0): ?>
                            <tr id="kp-words-row">
                                <th colspan="2"><?php _e('In Words:', SAMYAR_TEXT_DOMAIN); ?>
                                    <strong>
                                        <span class="woocommerce-Price-amount amount">
                                            <?= esc_html($total_payment_words) ?>&nbsp;
                                            <span class="woocommerce-Price-currencySymbol"><?= esc_html($currency_base_text) ?></span>
                                        </span>
                                    </strong>
                                </th>
                            </tr>
						<?php endif; ?>

                        </tfoot>
                    </table>

                    <div>
                        <textarea style="height: 110px;margin-top: 20px;" name="user_note" class="input-text" id="user_note" placeholder="<?php _e('Your note for the admin (optional)', SAMYAR_TEXT_DOMAIN); ?>"></textarea>
                    </div>

                    <div id="payment" class="woocommerce-checkout-payment">
						<?php if ($can_pay_with_wallet): ?>
                            <style>
                                .kp-pay-source .form-check-input:checked { background-color: #7ccd7c; }
                                .kp-pay-source .style2:has(input:checked) { border-color: #7ccd7c; }
                                .kp-pay-source .style2 { padding: 8px 12px; }
                            </style>
                            <div class="kando-gateways-list kp-pay-source" style="margin-bottom:18px">
                                <label><?php _e('Payment Method', SAMYAR_TEXT_DOMAIN); ?></label>

                                <label class="d-flex flex-stack cursor-pointer style2">
                                    <span class="d-flex align-items-center">
                                        <span class="symbol">
                                            <span class="symbol-label bg-light-warning">
                                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#555" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h13v2"/><path d="M3 7v11a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1H3z"/><circle cx="16" cy="13.5" r="1"/></svg>
                                            </span>
                                        </span>
                                        <span class="d-flex" style="flex-direction:column">
                                            <span class="fw-bold fs-6"><?php _e('Wallet', SAMYAR_TEXT_DOMAIN); ?></span>
                                            <span style="font-size:12px;opacity:.7"><?php _e('Wallet Balance', SAMYAR_TEXT_DOMAIN); ?>: <?= esc_html($formatted_wallet_balance) ?></span>
                                        </span>
                                    </span>
                                    <span class="form-check form-check-custom form-check-solid">
                                        <input class="form-check-input" type="radio" name="use_wallet" value="1">
                                    </span>
                                </label>

                                <label class="d-flex flex-stack cursor-pointer style2">
                                    <span class="d-flex align-items-center">
                                        <span class="symbol">
                                            <span class="symbol-label bg-light-warning">
                                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#555" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                                            </span>
                                        </span>
                                        <span class="d-flex">
                                            <span class="fw-bold fs-6"><?php _e('Gateway', SAMYAR_TEXT_DOMAIN); ?></span>
                                        </span>
                                    </span>
                                    <span class="form-check form-check-custom form-check-solid">
                                        <input class="form-check-input" type="radio" name="use_wallet" value="0" checked>
                                    </span>
                                </label>
                            </div>
						<?php endif; ?>
                        <div id="kp-gateways-wrap">
							<?php include (SAMYAR_DIR_TEMPLATE.'/gateways-list/gateways-list.php') ?>
                        </div>
                        <div class="form-row place-order">
                            <button class="button button-green kt-ajax-button alt" id="place_order"><?php _e('Place Order', SAMYAR_TEXT_DOMAIN); ?></button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<script>
    jQuery(function($) {
        var $form = $j('.package-form-order');
        if (!$form.length) return;

        // kandoSetDefaultGateway($form);
        // kandoToggleCardSelect($form);
        // روش صحیح: تابع را مستقیماً پاس دهید، نه نتیجه آن را
        $(document).on("change", '.package-form-order #payment_method', function() {
            kandoToggleCardSelect($form);
        });

        $(document).on("change", '.package-form-order input[name="payment_method"]', function() {
            kandoToggleCardSelect($form);
        });


        // تغییر نمایش بر اساس انتخاب کیف پول / درگاه
        $(document).on('change', '.package-form-order input[name="use_wallet"]', function() {
            var useWallet = $form.find('input[name="use_wallet"]:checked').val() === '1';
            var $payable = $('#kp-payable');
            $('#kp-gateways-wrap').toggle(!useWallet);
            $('#kp-wallet-row').toggle(useWallet);
            $('#kp-words-row').toggle(!useWallet);
            $payable.text(useWallet ? $payable.data('wallet') : $payable.data('gateway'));
        });

    });
</script>