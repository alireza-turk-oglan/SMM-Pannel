<?php
use samyar\priceController;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// کش استاتیک فرمت‌های تاریخ و بهبود امنیت (XSS)
// ======================================================================

// 1. کش کردن فرمت‌های تاریخ برای جلوگیری از فراخوانی مکرر اگر فایل چندبار لود شود
static $date_format = null;
static $time_format = null;
if ($date_format === null) {
	$date_format = get_option('date_format');
	$time_format = get_option('time_format');
}
?>
<?php
static $kando_pay_css_done = false;
if (!$kando_pay_css_done) {
	$kando_pay_css_done = true;
	?>
	<style>
		.payment-history-modal.payment-failed { border: 1px solid #f58; }
		.payment-history-modal.payment-failed .unsuccessful::before { content: "\2715\00a0"; font-weight: 700; }
		.payment-history-modal.payment-cancelled { border: 1px solid #bbb; opacity: .85; }
		.payment-history-modal .cancelled { color: #888; background: #f5f5f5; padding: 2px 16px; border-radius: 5px; border: 1px solid #bbb; }
	</style>
	<?php
}
$kando_pay_card_class = '';
if ((int)$payment->status === 0) {
	$kando_pay_card_class = ' payment-failed';
} elseif ((int)$payment->status === -1) {
	$kando_pay_card_class = ' payment-cancelled';
}
?>
<div class="dashboard-posts-box dashboard-tickets-box payment-history-modal<?php echo esc_attr($kando_pay_card_class); ?>">
    <div class="dashboard-posts-list" style="padding:25px">
        <div style="clear:both;">
            <span class="price"><?php echo priceController::kandoFormatPrice($payment->amount, false)['price_for_show_formatted'] ?></span>
            <span class="status">
                <?php
                switch ($payment->status) {
	                case 0:
		                echo "<span class='unsuccessful'>".__("Unsuccessful", SAMYAR_TEXT_DOMAIN)."</span>";
		                break;
	                case 1:
		                echo "<span class='successful'>".__("Successful", SAMYAR_TEXT_DOMAIN)."</span>";
		                break;
	                case 2:
		                echo "<span class='awaiting'>".__("Awaiting confirmation", SAMYAR_TEXT_DOMAIN)."</span>";
		                break;
                    case -1:
                        echo "<span class='cancelled'>".__("Cancelled", SAMYAR_TEXT_DOMAIN)."</span>";
                        break;
                }
                ?>
            </span>
        </div>
        <hr class="break">
        <div class="row1">
            <span class="title"><?php _e("Title", SAMYAR_TEXT_DOMAIN); ?></span>
            <span class="content">
                <?php if ($payment->gateway === "wallet") { ?>
	                <?php if ($payment->payment_type === "refund"): ?>
		                <?php _e("Refund", SAMYAR_TEXT_DOMAIN); ?>
	                <?php elseif ($payment->payment_type === "decrease-credit"): ?>
		                <?php _e("Deduct from wallet", SAMYAR_TEXT_DOMAIN); ?>
	                <?php endif; ?>
                <?php } else { ?>
	                <?php _e("Payment through the bank portal", SAMYAR_TEXT_DOMAIN); ?>
                <?php } ?>
            </span>
        </div>
		<?php if ($payment->gateway) { ?>
            <div class="row2" >
                <span class="title"><?php _e("Gateway title", SAMYAR_TEXT_DOMAIN); ?></span>
                <span class="content">
                    <?php
                    switch ($payment->gateway) {
	                    case 'bitpay':
		                    $text = __("Bitpay", SAMYAR_TEXT_DOMAIN);
		                    $color = "button-red";
		                    break;
	                    case 'zarinpal':
		                    $text = __("Zarinpal", SAMYAR_TEXT_DOMAIN);
		                    $color = "button-orange";
		                    break;
	                    case 'zibal':
		                    $text = __("Zibal", SAMYAR_TEXT_DOMAIN);
		                    $color = "button-green";
		                    break;
	                    case 'nextpay':
		                    $text = __("Nextpay", SAMYAR_TEXT_DOMAIN);
		                    $color = "button-blue";
		                    break;
	                    case 'mrpardakht':
		                    $text = __("Mrpardakht", SAMYAR_TEXT_DOMAIN);
		                    $color = "button-blue";
		                    break;
	                    case 'ariyaclub':
		                    $text = __("Ariya Club", SAMYAR_TEXT_DOMAIN);
		                    $color = "button-orange";
		                    break;
	                    case 'wallet':
		                    $text = __("Wallet", SAMYAR_TEXT_DOMAIN);
		                    $color = "button-aqua";
		                    break;
	                    case 'card_to_card':
		                    $text = __("Card to card", SAMYAR_TEXT_DOMAIN);
		                    $color = "button-blue";
		                    break;
	                    default:
		                    $result = [];
		                    $result = apply_filters('kando_payment_list', $result, $payment->gateway);
		                    $text = $result['text'] ?? '';
		                    $color = $result['color'] ?? 'button-default';
		                    break;
                    }
                    ?>
                    <?php echo '<span class="button ' . esc_attr($color) . ' badge-error-orders">' . esc_html($text) . '</span>'; ?>
                </span>
            </div>
		<?php } ?>
        <div class="row3">
            <span class="title"><?php _e("Date and time", SAMYAR_TEXT_DOMAIN); ?></span>
            <span class="content">
                <?php echo date_i18n($date_format . ' ' . $time_format, strtotime($payment->created_at)); ?>
            </span>
        </div>
		<?php if ($payment->transaction_id) { ?>
            <div class="row4">
                <span class="title"><?php _e("Bank tracking code", SAMYAR_TEXT_DOMAIN); ?></span>
                <span class="content"><?php echo esc_html($payment->transaction_id); ?></span>
            </div>
		<?php } ?>
		<?php if ($payment->note) { ?>
            <div class="row4">
                <span class="title"><?php _e("Description", SAMYAR_TEXT_DOMAIN); ?></span>
                <span class="content"><?php echo esc_html($payment->note); ?></span>
            </div>
		<?php } ?>
    </div>
</div>