<?php
/*
Template Name: process payment page
*/

use samyar\logController;
use samyar\paymentController;
use samyar\priceController;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// 1. Security check and sanitization
$request_payment_id = isset($_REQUEST['payment_id']) ? sanitize_text_field($_REQUEST['payment_id']) : '';

if (empty($request_payment_id)) {
    wp_safe_redirect(home_url());
    exit;
}

$options = settingsController::getInstance();
$payment = false;
$result  = [
        'success' => false,
        'data'    => __("There is no active gateway", SAMYAR_TEXT_DOMAIN)
];

$Payment = paymentController::getInstance();
$result  = $Payment->verifyPay($_REQUEST);

// ★ بازگشت خودکار به اپلیکیشن
// فقط وقتی افزونه اپلیکیشن فعال باشد و این پرداخت از داخل اپ شروع شده باشد مقدار می‌گیرد؛ در غیر این صورت null است
$app_return = function_exists('kando_app_payment_return_data')
        ? kando_app_payment_return_data($request_payment_id, $result)
        : null;

// ★ بازگشت به ربات تلگرام (فقط برای پرداخت‌هایی که از ربات شروع شده‌اند)
$bot_return_url = '';
if (function_exists('kando_telebot_get_option')) {
    global $wpdb;
    $payment_note = $wpdb->get_var($wpdb->prepare(
            "SELECT note FROM {$wpdb->prefix}samyar_payments WHERE id = %d",
            absint($request_payment_id)
    ));
    $bot_username = ltrim(trim((string) kando_telebot_get_option('bot_username', '')), '@');
    if ($payment_note === 'telegram_charge' && $bot_username !== '') {
        $bot_return_url = 'https://t.me/' . rawurlencode($bot_username);
    }
}


// ★ بازگشت به ربات بله (فقط برای پرداخت‌هایی که از ربات بله شروع شده‌اند)
if (empty($bot_return_url) && function_exists('kando_balebot_get_option')) {
    global $wpdb;
    $bale_note = $wpdb->get_var($wpdb->prepare(
            "SELECT note FROM {$wpdb->prefix}samyar_payments WHERE id = %d",
            absint($request_payment_id)
    ));
    $bale_username = ltrim(trim((string) kando_balebot_get_option('bot_username', '')), '@');
    if ($bale_note === 'bale_charge' && $bale_username !== '') {
        $bot_return_url = 'https://ble.ir/' . rawurlencode($bale_username);
    }
}

// 2. Pre-fetching logic
$site_favicon_id = kando_get_option('site-favicon', SAMYAR_DIR_IMG . '/logo128.png');
$site_favicon    = is_numeric($site_favicon_id) ? wp_get_attachment_url($site_favicon_id) : $site_favicon_id;


$site_logo_id = kando_get_option('site-logo', SAMYAR_DIR_IMG . '/logo128.png');
$site_logo    = is_numeric($site_logo_id) ? wp_get_attachment_url($site_logo_id) : $site_logo_id;
if (empty($site_logo)) {
    $site_logo = !empty($site_favicon) ? $site_favicon : SAMYAR_DIR_IMG . '/logo128.png';
}

if (is_user_logged_in() && $result['success'] && $result['order_type'] === "order") {
    wp_safe_redirect(kando_panel_url('orders', 'new', ['order_id' => $result['order_id']]));
    exit;
}

$page_title   = get_the_title();
$site_name    = get_bloginfo('name');
$page_url     = get_permalink();
$custom_title = $page_title . ' - ' . $site_name;

// مقصد دکمه‌ها بر اساس نوع پرداخت (مهمان فقط «بازگشت به صفحه اصلی» می‌بیند)
$pay_type    = isset($result['order_type']) ? $result['order_type'] : '';
$already_done = empty($result['success']) && !empty($result['already_processed']);
$pay_buttons = [];
$retry_url   = home_url();
if (is_user_logged_in()) {
    switch ($pay_type) {
        case 'package':
            $retry_url   = kando_panel_url('get-package');
            $pay_buttons = [
                    [__('Representation Packages', SAMYAR_TEXT_DOMAIN), kando_panel_url('get-package')],
                    [__('Payments', SAMYAR_TEXT_DOMAIN), kando_panel_url('payments')],
            ];
            break;
        case 'wallet':
            $retry_url   = kando_panel_url('add-credit');
            $pay_buttons = [
                    [__('Add new order', SAMYAR_TEXT_DOMAIN), kando_panel_url('orders', 'new')],
                    [__('Go to order list', SAMYAR_TEXT_DOMAIN), kando_panel_url('orders')],
            ];
            break;
        default:
            $retry_url   = kando_panel_url('orders', 'new');
            $pay_buttons = [
                    [__('Go to order list', SAMYAR_TEXT_DOMAIN), kando_panel_url('orders')],
                    [__('Add new order', SAMYAR_TEXT_DOMAIN), kando_panel_url('orders', 'new')],
            ];
    }
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?= esc_url($site_favicon) ?>" sizes="32x32"/>

    <title><?= esc_html($custom_title) ?></title>
    <meta name="title" content="<?= esc_attr($custom_title) ?>">
    <meta property="og:title" content="<?= esc_attr($custom_title) ?>">
    <meta property="og:url" content="<?= esc_url($page_url) ?>">

    <meta name="robots" content="noindex, nofollow">
    <meta name="googlebot" content="noindex, nofollow">
    <meta name="bingbot" content="noindex, nofollow">

    <link rel='stylesheet' id='samyar-styles-css' href='<?= esc_url(SAMYAR_DIR_CSS . '/style.css?ver=' . SAMYAR_THEME_VER) ?>' media='all'/>
    <link rel='stylesheet' id='samyar-styles-rtl-css' href='<?= esc_url(SAMYAR_DIR_CSS . '/style-rtl.css?ver=' . SAMYAR_THEME_VER) ?>' media='all'/>
    <script>
        (function () {
            var mode = 'light';
            <?php if (function_exists('iran_panel_get_settings')) { $kmp = iran_panel_get_settings(); ?>
            mode = <?= wp_json_encode($kmp['theme']) ?>;
            try {
                var s = localStorage.getItem('iran-panel-theme');
                if (<?= !empty($kmp['force_dark']) ? 'true' : 'false' ?>) { mode = 'dark'; }
                else if (s === 'dark' || s === 'light') { mode = s; }
            } catch (e) {}
            <?php } else { ?>
            try { mode = localStorage.getItem('data-theme') || 'light'; } catch (e) {}
            <?php } ?>
            if (mode === 'system') {
                mode = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', mode === 'dark' ? 'dark' : 'light');
        })();
    </script>
    <style>
        body { margin: 0; background: #f4f5f7; color: #2b2f3a; }
        .kp-pay-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box; }
        .kp-pay-wrap { width: 100%; max-width: 520px; }
        .kp-pay-card { background: #fff; border: 1px solid #e3e6ec; border-radius: 20px; padding: 28px 24px; box-sizing: border-box; text-align: center; }
        .kp-pay-logo { display: block; margin: 0 auto 10px; max-width: 160px; max-height: 48px; width: auto; height: auto; }
        .kp-pay-card .kando-checkout-alert__title { text-align: center; }
        .kp-pay-fail-title { color: #e0475b; font-weight: 700; margin: 0 0 6px; }
        .kp-pay-error { background: rgba(224,71,91,.08); border: 1px solid rgba(224,71,91,.3); border-radius: 10px; padding: 10px 12px; margin-top: 10px; font-size: 13px; }
        .kp-pay-actions { display: flex; flex-direction: column; gap: 10px; margin: 18px 0 6px; }
        .kp-pay-actions .button { display: block; width: 100%; box-sizing: border-box; text-align: center; margin: 0; }
        .kp-pay-actions .kp-secondary { opacity: .85; font-size: 13px; }
        .kp-pay-details { margin-top: 18px; text-align: start; }
        .kp-pay-details table, .kp-pay-details tbody, .kp-pay-details tr, .kp-pay-details td { background: transparent !important; border: 0 !important; }
        .kp-pay-details table { width: 100%; border-collapse: collapse; }
        .kp-pay-details td { padding: 10px 4px; border-bottom: 1px solid #eef0f4 !important; font-size: 14px; color: inherit !important; }
        .kp-pay-details tr:last-child td { border-bottom: 0 !important; }
        .kp-pay-details td:first-child { opacity: .65; white-space: nowrap; }
        .kp-pay-details td:last-child { font-weight: 700; text-align: end; word-break: break-all; user-select: all; }
        .kp-pay-card .kando-checkout-alert__icon i { display: none; }
        .kp-pay-card .kando-checkout-alert__icon::before { display: block; width: 64px; height: 64px; line-height: 64px; margin: 6px auto 10px; border-radius: 50%; font-size: 34px; font-weight: 700; }
        .kp-pay-card .kando-checkout-alert__icon.success::before { content: "\2713"; color: #3fae5a; background: rgba(63,174,90,.14); }
        .kp-pay-card .kando-checkout-alert__icon.failed::before { content: "\2715"; color: #e0475b; background: rgba(224,71,91,.14); }
        .kp-pay-card .kando-checkout-alert__title h4 { color: inherit !important; line-height: 2; font-size: 16px; }
        .kp-pay-card .kando-checkout-alert__title h4.kp-pay-fail-title { color: #e0475b !important; }
        .kp-pay-card .kando-checkout-alert__title h4 span { background: rgba(20,184,166,.15) !important; color: #14b8a6 !important; border-radius: 8px; padding: 0 8px; }
        html[data-theme="dark"] body { background: #1c1c21; color: #e6e7ee; }
        html[data-theme="dark"] .kp-pay-card { background: #2a2a33; border-color: #3a3a46; }
        html[data-theme="dark"] .kp-pay-details td { border-bottom-color: #3a3a46 !important; }
    </style>
    <?php if (!empty($app_return)) { $json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT; ?>
        <script>
            (function () {
                var deepLink = <?= wp_json_encode($app_return['deep_link'], $json_flags) ?>;
                var intentLink = <?= wp_json_encode($app_return['intent_link'], $json_flags) ?>;
                // کروم اندروید لینک intent را بهتر و بدون کلیک کاربر باز می‌کند؛ بقیه مرورگرها با scheme عادی
                var target = /Chrome\//.test(navigator.userAgent) ? intentLink : deepLink;
                window.kandoReturnToApp = function () { window.location.href = target; };
                setTimeout(window.kandoReturnToApp, 800);
            })();
        </script>
    <?php } ?>
</head>
<body <?php body_class(); ?>>
<div class="kp-pay-page">
    <div class="kp-pay-wrap">
        <div class="kp-pay-card">
            <!--
            <img class="kp-pay-logo" src="<?= esc_url($site_logo) ?>" alt="" onerror="this.style.display='none'">
            -->
            <div class="dashboard-posts-list">
                <div class="kt-row" style="margin-top: 10px;">
                    <?php if ($result['success']) {
                        // لاگ «شارژ حساب» فقط برای شارژ کیف پول ثبت می‌شود
                        if ($pay_type === 'wallet') {
                            $formatted_price = priceController::kandoFormatPrice($result['price'], false)['price_for_show_formatted'];
                            $log = logController::getInstance();
                            $log->add(get_current_user_id(), sprintf(__('user charged his account with the amount %s', SAMYAR_TEXT_DOMAIN), $formatted_price), 'charge');
                        }
                        ?>
                        <div class="kt-col-xs-12 kt-col-sm-12">
                            <div class="kando-checkout-alert__icon success" style="text-align: center">
                                <i class="fal fa-check-circle"></i>
                            </div>
                            <div class="kando-checkout-alert__title">
                                <?php echo isset($result['success_text']) ? wp_kses_post($result['success_text']) : ''; ?>
                                <div class="kp-pay-actions">
                                    <?php foreach ($pay_buttons as $i => $btn) { ?>
                                        <a href="<?= esc_url($btn[1]) ?>" class="button <?= $i === 0 ? 'button-green' : 'button-blue kp-secondary' ?>" data-wpel-link="internal"><?= esc_html($btn[0]) ?></a>
                                    <?php } ?>
                                    <?php if (empty($pay_buttons)) { ?>
                                        <a href="<?= esc_url(home_url()) ?>" class="button button-blue" data-wpel-link="internal"><?php _e("Return to home", SAMYAR_TEXT_DOMAIN) ?></a>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    <?php } elseif ($already_done) { ?>
                        <div class="kt-col-xs-12 kt-col-sm-12">
                            <div class="kando-checkout-alert__icon success" style="text-align: center">
                                <i class="fal fa-check-circle"></i>
                            </div>
                            <div class="kando-checkout-alert__title">
                                <h4><?php _e("This payment has already been registered successfully.", SAMYAR_TEXT_DOMAIN); ?></h4>
                                <div class="kp-pay-actions">
                                    <?php foreach ($pay_buttons as $i => $btn) { ?>
                                        <a href="<?= esc_url($btn[1]) ?>" class="button <?= $i === 0 ? 'button-green' : 'button-blue kp-secondary' ?>" data-wpel-link="internal"><?= esc_html($btn[0]) ?></a>
                                    <?php } ?>
                                    <?php if (empty($pay_buttons)) { ?>
                                        <a href="<?= esc_url(home_url()) ?>" class="button button-blue" data-wpel-link="internal"><?php _e("Return to home", SAMYAR_TEXT_DOMAIN) ?></a>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    <?php } else { ?>
                        <div class="kt-col-xs-12 kt-col-sm-12">
                            <div class="kando-checkout-alert__icon failed" style="text-align: center">
                                <i class="fal fa-window-close"></i>
                            </div>
                            <div class="kando-checkout-alert__title">
                                <h4 class="kp-pay-fail-title"><?php _e("Payment failed", SAMYAR_TEXT_DOMAIN) ?></h4>
                                <div class="kp-pay-error"><?= esc_html($result['error_text'] ?? '') ?></div>
                            </div>
                            <div class="kp-pay-actions">
                                <?php if (is_user_logged_in()) { ?>
                                    <a href="<?= esc_url($retry_url) ?>" class="button button-green" data-wpel-link="internal"><?php _e("Retry", SAMYAR_TEXT_DOMAIN) ?></a>
                                <?php } ?>
                                <a href="<?= esc_url(home_url()) ?>" class="button button-blue kp-secondary" data-wpel-link="internal"><?php _e("Return to home", SAMYAR_TEXT_DOMAIN) ?></a>
                            </div>
                        </div>
                    <?php } ?>

                    <?php if (!empty($app_return)) { ?>
                        <div class="kt-col-xs-12 kt-col-sm-12" style="text-align: center; margin: 0 0 5px;">
                            <div class="kp-pay-actions">
                                <a href="<?= esc_attr($app_return['deep_link']) ?>" class="button button-green" onclick="window.kandoReturnToApp(); return false;"><?php _e("Return to the app", SAMYAR_TEXT_DOMAIN); ?></a>
                            </div>
                            <p style="font-size: 12px; opacity: .7; margin: 4px 0 0;"><?php _e("If you were not redirected to the app automatically, press the button above.", SAMYAR_TEXT_DOMAIN); ?></p>
                        </div>
                    <?php } ?>
                    <?php if (!empty($bot_return_url)) { ?>
                        <div class="kt-col-xs-12 kt-col-sm-12" style="text-align: center; margin: 0 0 5px;">
                            <div class="kp-pay-actions">
                                <a href="<?= esc_url($bot_return_url) ?>" class="button button-green" rel="noopener">🤖 <?php _e("Return to the bot", SAMYAR_TEXT_DOMAIN); ?></a>
                            </div>
                        </div>
                    <?php } ?>
                    <div class="kt-col-xs-12 kt-col-sm-12 kp-pay-details" style="margin: auto;">
                        <table>
                            <tbody>
                            <?php if (!empty($result['order_id'])) { ?>
                                <tr>
                                    <td><?php _e("Order ID:", SAMYAR_TEXT_DOMAIN) ?></td>
                                    <td><?php echo esc_html($result['order_id']) ?></td>
                                </tr>
                            <?php } ?>

                            <?php if (!empty($request_payment_id) && empty($result['order_id'])) { ?>
                                <tr>
                                    <td><?php _e("Factor Number:", SAMYAR_TEXT_DOMAIN) ?></td>
                                    <td><?php echo esc_html($request_payment_id) ?></td>
                                </tr>
                            <?php } ?>

                            <?php if (!empty($result['gateway'])) { ?>
                                <tr>
                                    <td><?php _e("Gateway:", SAMYAR_TEXT_DOMAIN) ?></td>
                                    <td><?php echo esc_html($result['gateway'] === 'wallet' ? __('Wallet', SAMYAR_TEXT_DOMAIN) : $result['gateway']) ?></td>
                                </tr>
                            <?php } ?>

                            <?php if (!empty($result['price'])) { ?>
                                <tr>
                                    <td><?php _e("Amount (without tax):", SAMYAR_TEXT_DOMAIN) ?></td>
                                    <td>
                                        <?php
                                        $formatted_price_final = priceController::kandoFormatPrice($result['price'], false);
                                        echo esc_html($formatted_price_final['price_for_show_formatted']);
                                        ?>
                                    </td>
                                </tr>
                            <?php } ?>

                            <?php if (!empty($result['RefID'])) { ?>
                                <tr>
                                    <td><?php _e("Receipt Number:", SAMYAR_TEXT_DOMAIN) ?></td>
                                    <td><?php echo esc_html($result['RefID']) ?></td>
                                </tr>
                            <?php } ?>

                            <?php if (!empty($result['msg'])) { ?>
                                <tr>
                                    <td><?php echo ($result['success'] || $already_done) ? esc_html__('Description', SAMYAR_TEXT_DOMAIN) . ':' : esc_html__('Error Description:', SAMYAR_TEXT_DOMAIN); ?></td>
                                    <td><?php echo esc_html($result['msg']) ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>