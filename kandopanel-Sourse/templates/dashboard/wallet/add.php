<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\walletController;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// کش یکپارچه تنظیمات و جلوگیری از فراخوانی مجدد getUserCredit
// ======================================================================

$wallet = walletController::getInstance();
$current_user_id = get_current_user_id();

// 1. کش کردن خروجی getUserCredit برای جلوگیری از فراخوانی مجدد
$user_credit_data = $wallet->getUserCredit($current_user_id);
$user_credit = $user_credit_data['price'];
$user_credit_formatted = $user_credit_data['price_for_show_formatted'];

// 2. کش یکپارچه تنظیمات
$settings = [
	'min_charge'      => kando_get_option('min-charge-credit', 1000),
	'max_charge'      => kando_get_option('max-charge-credit', 1000000),
	'usd_min_charge'  => kando_get_option('usd-min-charge-credit', 1),
	'usd_max_charge'  => kando_get_option('usd-max-charge-credit', 1000),
	'enable_agree'    => kando_get_option('enable-agree-order', "1"),
	'agree_text'      => kando_get_option('samyar-agree-order-text', __("I have read and agree to [term].", SAMYAR_TEXT_DOMAIN)),
	'agree_link'      => kando_get_option('samyar-agree-order-link', ""),
	'enable_trans_list' => (bool) kando_get_option('enable-transaction-list', 1),
];

// پردازش متن توافق
$agree_url = empty($settings['agree_link'])
	? __("Rules and regulations", SAMYAR_TEXT_DOMAIN)
	: sprintf('<a class="terms-tag" href="%s" target="_blank">%s</a>', esc_url($settings['agree_link']), __("Rules and regulations", SAMYAR_TEXT_DOMAIN));
$agree_text_final = str_replace('[term]', $agree_url, $settings['agree_text']);
$charge_disabled = $wallet->is_charge_disabled();
?>

    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-12">
			<?php kando_show_alerts('credit'); ?>
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="fal fa-coin"></i>
                    <h5 class="dashboard-posts-title"><?php _e("Add balance", SAMYAR_TEXT_DOMAIN); ?></h5>
                </div>
                <div class="dashboard-posts-list">
                    <div class="kt-row">
                        <div class="column kt-col-xs-12 kt-col-md-3"></div>
                        <div class="column kt-col-xs-12 kt-col-md-6 woocommerce-MyAccount-account-funds">
                            <p>
								<?php printf(__('You already have <strong><span class="%s">%s</span></strong> in your account balance.', SAMYAR_TEXT_DOMAIN), 'woocommerce-Price-amount amount', $user_credit_formatted) ?>
                            </p>
							<?php $locked_note = $wallet->get_locked_balance_note($current_user_id); if ($locked_note !== '') : ?>
                            <p class="kando-wallet-locked-note"><?php echo esc_html($locked_note); ?></p>
							<?php endif; ?>
                            <?php if ($charge_disabled) : ?>
                                <div class="alert alert-warning" style="margin-top:15px;text-align:center">
                                    <p><?php echo nl2br(esc_html($wallet->get_charge_disabled_message())); ?></p>
                                    <a class="button button-green alt" href="<?php echo esc_url(kando_panel_url('orders', 'new')); ?>"><?php _e("New order", SAMYAR_TEXT_DOMAIN); ?></a>
                                </div>
                            <?php else : ?>
                            <div id="min-max-irt" style="display: none">
                                <span class="kando-min-payment"><?php _e("minimum payment:", SAMYAR_TEXT_DOMAIN) ?> <b><?php echo esc_html(number_format($settings['min_charge'])); ?></b> تومان</span><br>
                                <span class="kando-max-payment"><?php _e("maximum payment:", SAMYAR_TEXT_DOMAIN) ?> <b><?php echo esc_html(number_format($settings['max_charge'])); ?></b> تومان</span>
                            </div>

                            <div id="min-max-usd" style="display: none">
                                <span class="kando-min-payment"><?php _e("minimum payment:", SAMYAR_TEXT_DOMAIN) ?> <b><?php echo esc_html(number_format($settings['usd_min_charge'])); ?></b> USD</span><br>
                                <span class="kando-max-payment"><?php _e("maximum payment:", SAMYAR_TEXT_DOMAIN) ?> <b><?php echo esc_html(number_format($settings['usd_max_charge'])); ?></b> USD</span>
                            </div>

                            <span class="kando-rate-payment"></span>
                            <form method="post" class="clearfix samyar-add-credit">
								<?php wp_nonce_field('add_credit_nonce', 'add_credit_nonce_field'); ?>
                                <input type="hidden" name="action" value="samyar_add_credit">
                                <div class="samyar-form-loading"></div>

								<?php include (SAMYAR_DIR_TEMPLATE.'/gateways-list/gateways-list.php') ?>

                                <h4 class="mt-3"><label for="topup_amount"><?php _e( "Amount:", SAMYAR_TEXT_DOMAIN ) ?></label></h4>
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text currency">تومان</span>
                                    </div>
                                    <input type="number" class="form-control" dir="ltr" id="topup_amount" name="topup_amount">
                                </div>

                                <div class="kt-col-xs-12">
                                    <div class="kt-wc-coupon-box"><?php _e("Do you have a gift code?", SAMYAR_TEXT_DOMAIN) ?>
                                        <a href="#" class="showcoupon"><?php _e("for insert gift code click here", SAMYAR_TEXT_DOMAIN) ?></a>
                                    </div>
                                    <div class="checkout_coupon" style="display:none">
                                        <p class="form-row form-row-first">
                                            <input type="text" name="coupon_code" class="input-text" placeholder="<?php _e("Gift code", SAMYAR_TEXT_DOMAIN) ?>" id="coupon_code" value=""/>
                                        </p>
                                        <p class="form-row form-row-last">
                                            <button class="button button-red apply_coupon kt-ajax-button alt"><?php _e("Checking Gift code", SAMYAR_TEXT_DOMAIN) ?></button>
                                        </p>
                                        <div class="alert alert-success apply_coupon_result" style="display:none;margin-top:10px"></div>
                                        <div class="clear"></div>
                                    </div>

									<?php if ($settings['enable_agree'] === "1"): ?>
                                        <input type="hidden" name="agree" value="0">
                                        <input type="checkbox" value="1" id="agree-order" name="agree">
                                        <label style="margin: 20px 0;font-size: 15px;font-weight: bold;" class="publish-notification" for="agree-order"><?php echo $agree_text_final; ?></label>
									<?php endif; ?>
                                </div>

                                <div class="form-row place-order" style="clear: both;text-align: center;margin-top: 20px">
                                    <input type="submit" class="button button-green alt" style="float: inherit" id="place_order" value="<?php _e("Add balance", SAMYAR_TEXT_DOMAIN); ?>" data-value="<?php _e("Add balance", SAMYAR_TEXT_DOMAIN); ?>"/>
                                </div>
                            </form>
                            <?php endif; ?>
                        </div>
                        <div class="column kt-col-xs-12 kt-col-md-3"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        jQuery(function($) {
            var $form = $j('.samyar-add-credit');
            if (!$form.length) return;

            kandoSetDefaultGateway($form);
            kandoToggleCardSelect($form);
            $(document).on("change", '.samyar-add-credit #payment_method', function() { kandoToggleCardSelect($form); });
            $(document).on("change", '.samyar-add-credit input[name="payment_method"]', function() { kandoToggleCardSelect($form); });

            function updateCurrency() {
                var selectedCurrency;
                if ($('#payment_method').length > 0) {
                    var selectedOption = $('#payment_method option:selected');
                    if (!selectedOption.length || !selectedOption.data('currency')) {
                        $('#payment_method option:first').prop('selected', true);
                        selectedOption = $('#payment_method option:first');
                    }
                    selectedCurrency = selectedOption.data('currency');
                } else {
                    var selectedRadio = $('input[name="payment_method"]:checked');
                    if (!selectedRadio.length || !selectedRadio.data('currency')) {
                        $('input[name="payment_method"]').first().prop('checked', true);
                        selectedRadio = $('input[name="payment_method"]:checked');
                    }
                    selectedCurrency = selectedRadio.data('currency');
                }

                if (selectedCurrency === 'USD') {
                    $('#min-max-usd').show();
                    $('#min-max-irt').hide();
                    $('.input-group-text.currency').text('USD');
                } else if (selectedCurrency === 'AFN') {
                    $('#min-max-usd').hide();
                    $('#min-max-irt').hide();
                    $('.input-group-text.currency').text('افغانی');
                } else {
                    $('#min-max-irt').show();
                    $('#min-max-usd').hide();
                    $('.input-group-text.currency').text('تومان');
                }
            }

            updateCurrency();
            $('#payment_method').on('change', updateCurrency);
            $('input[name="payment_method"]').on('change', updateCurrency);
        });
    </script>

<?php
if ($settings['enable_trans_list']) {
	include(SAMYAR_DIR_TEMPLATE.'/dashboard/payment/payments.php');
}
?>