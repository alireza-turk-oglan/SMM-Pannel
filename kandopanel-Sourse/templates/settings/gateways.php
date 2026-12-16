<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- Current values (same defaults as before) ----------
$custom_gateway  = kando_get_option('zaringate-gateways', "RND");
$default_gateway = kando_get_option('default-gateway', "zarinpal");
$gateway_style   = kando_get_option('gateway-style', "2");

// Gateways list (extensions can add slugs via this filter)
$gateway_array = array('zarinpal', 'zibal', 'bitpay', 'nextpay', 'mrpardakht', 'vandar', 'mellat');
$gateway_array = apply_filters('kando_gateways_list', $gateway_array);

// Known slugs get a literal (translatable) label; unknown slugs from extensions use the generic pattern.
$kp_gateway_labels = [
    'zarinpal'   => __('Zarinpal Gateway', 'samyar'),
    'zibal'      => __('Zibal Gateway', 'samyar'),
    'bitpay'     => __('Bitpay Gateway', 'samyar'),
    'nextpay'    => __('Nextpay Gateway', 'samyar'),
    'mrpardakht' => __('Mrpardakht Gateway', 'samyar'),
    'vandar'     => __('Vandar Gateway', 'samyar'),
    'mellat'     => __('Mellat Gateway', 'samyar'),
    'ariyaclub'  => __('Ariya Club Gateway', 'samyar'),
    'novinpal'   => __('Novinpal Gateway', 'samyar'),
    'payping'    => __('Payping Gateway', 'samyar'),
    'paystar'    => __('Paystar Gateway', 'samyar'),
];
$kp_gateway_choices = ['' => __('Please select default gateway.', 'samyar')];
foreach ($gateway_array as $gateway) {
    if (isset($kp_gateway_labels[$gateway])) {
        $kp_gateway_choices[$gateway] = $kp_gateway_labels[$gateway];
    } else {
        // translators: %s: gateway slug
        $kp_gateway_choices[$gateway] = sprintf(__('%s Gateway', 'samyar'), $gateway);
    }
}

$kp_base_unit = kando_get_currency_base_text(false);

if (!function_exists('kp_gateway_link')) {
    // "Get from this link" anchor used as card description
    function kp_gateway_link($url, $text)
    {
        return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener">' . esc_html($text) . '</a>';
    }
}
?>
<div class="samyar-settings-area samyar-settings-gateways kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="credit-card"></span></span>
        <strong><?php _e('GATEWAYS', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('General Settings', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Cart-to-Cart', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Zarinpal', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Zibal', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Bitpay', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Nextpay', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Mrpardakht', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Vandar', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Mellat', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Ariya Club', 'samyar'); ?></a></li>
        <?php do_action('kando_settings_gateway_title'); ?>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) General ===================== -->
        <li>
            <?php
            kp_card_open(__('Gateway list', 'samyar'));
            kp_select('gateway-style', [
                ''  => __('Please select Gateway list Style.', 'samyar'),
                '1' => __('Style 1', 'samyar'),
                '2' => __('Style 2', 'samyar'),
            ], $gateway_style,
                __('Gateway list Style', 'samyar'), '',
                ['badge' => __('New', 'samyar')]);
            kp_select('default-gateway', $kp_gateway_choices, $default_gateway,
                __('Default Gateway', 'samyar'));
            kp_card_close();

            kp_card_open(__('Charge limits', 'samyar'));
            kp_number('min-charge-credit', kando_get_option('min-charge-credit', 1000),
                __('Minimum charge amount', 'samyar'), '', '', ['min' => 0], ['unit' => $kp_base_unit]);
            kp_number('max-charge-credit', kando_get_option('max-charge-credit', 1000000),
                __('Maximum charge amount', 'samyar'), '', '', [], ['unit' => $kp_base_unit]);
            kp_card_close();

            kp_card_open(__('Charge limits in USD', 'samyar'));
            kp_number('usd-min-charge-credit', kando_get_option('usd-min-charge-credit', 1),
                __('Minimum Charge Amount (USD)', 'samyar'), '', '', ['min' => 0], ['unit' => 'USD']);
            kp_number('usd-max-charge-credit', kando_get_option('usd-max-charge-credit', 1000),
                __('Maximum Charge Amount (USD)', 'samyar'), '', '', ['min' => 0], ['unit' => 'USD']);
            kp_card_close();

            kp_card_open(__('Wallet charge restriction', 'samyar'),
                    __('When enabled, users cannot top up their wallet. Paying orders directly through the gateways still works, and the existing balance can still be spent. Admins and supporters are not affected.', 'samyar'));
            kp_switch('wallet-charge-disabled', '0',
                    __('Disable wallet top-up for users', 'samyar'));
            kp_textarea('wallet-charge-disabled-text', \samyar\walletController::getInstance()->get_charge_disabled_message(),
                    __('Message shown to users', 'samyar'),
                    __('This text is shown on the Add credit page instead of the form. If you clear it, the default text is used.', 'samyar'),
                    '', 3, ['rtl' => true]);
            kp_card_close();

            kp_card_open(__('Tax', 'samyar'),
                __('In this section, you can specify the tax percentage. This percentage will be added to the amounts and then sent to the gateway.', 'samyar'));
            kp_number('tax-percent', kando_get_option('tax-percent', 0),
                __('Tax Percentage', 'samyar'), '', '', ['min' => 0, 'max' => 100], ['unit' => '%']);
            kp_card_close();

            kp_card_open(__('Market wallet separation', 'samyar'),
                __('When enabled, wallet charges made through Myket or Cafe Bazaar in-app purchases are marked as app-locked and can only be spent inside the market app. Website and direct app charges are unaffected. Only charges made after enabling this option are locked; existing balances stay as they are.', 'samyar'));
            kp_switch('wallet-split-enabled', '0',
                __('Enable market wallet separation', 'samyar'),
                __('Keep it off until you have tested it with pilot users.', 'samyar'));
            kp_text('wallet-split-pilot-users', kando_get_option('wallet-split-pilot-users', ''),
                __('Pilot user IDs', 'samyar'),
                __('Comma-separated user IDs (e.g. 1,25,308). Separation applies to these users even while the main switch is off. Leave empty to disable.', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) Cart-to-Cart ===================== -->
        <li>
            <?php
            kp_card_open(__('Cart-to-Cart', 'samyar'));
            kp_switch('cart-to-cart-active', null, __('Active', 'samyar'), '');
            kp_text('cart-to-cart-custom-name', kando_get_option('cart-to-cart-custom-name'),
                __('Custom gateway name', 'samyar'), __('If empty, the default name is shown.', 'samyar'), '', ['rtl' => true]);
            kp_card_close();

            kp_card_open(__('Deposit proof', 'samyar'),
                    __('Choose what the user must provide after the transfer. If both the receipt and the tracking code are on, the user can send either one or both. If both are off, the receipt is required.', 'samyar'));
            kp_select('cart-to-cart-form-mode', [
                    'simple'  => __('Simple (receipt / tracking code)', 'samyar'),
                    'classic' => __('Classic (all fields)', 'samyar'),
            ], kando_get_option('cart-to-cart-form-mode', 'simple'),
                    __('Form type', 'samyar'),
                    __('Classic keeps the old long form (method, source account, amount, date, ...).', 'samyar'));
            kp_switch('cart-to-cart-receipt-enabled', '1',
                    __('Receipt upload', 'samyar'),
                    __('The user uploads a screenshot or photo of the receipt (JPG, PNG or GIF).', 'samyar'),
                    ['depends' => 'cart-to-cart-form-mode:simple']);
            kp_number('cart-to-cart-receipt-max-mb', kando_get_option('cart-to-cart-receipt-max-mb', 3),
                    __('Maximum receipt size', 'samyar'), '', '', ['min' => 1, 'max' => 10, 'step' => 1],
                    ['unit' => 'MB', 'depends' => 'cart-to-cart-form-mode:simple']);
            kp_switch('cart-to-cart-tracking-enabled', '1',
                    __('Tracking code', 'samyar'),
                    __('The user enters the tracking code of the transfer.', 'samyar'),
                    ['depends' => 'cart-to-cart-form-mode:simple']);
            kp_card_close();

            kp_card_open(__('Bank account details', 'samyar'));
            kp_text('card-bank', kando_get_option('card-bank', ''), __('Bank Name', 'samyar'), '', '', ['rtl' => true]);
            kp_text('card-name', kando_get_option('card-name', ''), __('Card Owner Name', 'samyar'), '', '', ['rtl' => true]);
            kp_text('card-number', kando_get_option('card-number', ''), __('Card Number', 'samyar'));
            kp_text('card-account-number', kando_get_option('card-account-number', ''), __('Account Number', 'samyar'));
            kp_text('card-shaba-number', kando_get_option('card-shaba-number', ''), __('Shaba Number', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== Zarinpal Gateway ===================== -->
        <li>
            <?php
            kp_card_open(__('Zarinpal Gateway', 'samyar'));
            kp_switch('zarinpal-active', null, __('Active', 'samyar'), '');
            kp_switch('zarinpal-sandbox', null, __('Sandbox mode', 'samyar'), __('Use the test environment of the gateway.', 'samyar'));
            kp_text('zarinpal-custom-name', kando_get_option('zarinpal-custom-name'),
                __('Custom gateway name', 'samyar'), __('If empty, the default name is shown.', 'samyar'), '', ['rtl' => true]);
            kp_text('zarinpal-order', kando_get_option('zarinpal-order'), __('Ordering', 'samyar'));
            kp_card_close();

            kp_card_open(__('Connection details', 'samyar'),
                kp_gateway_link('https://www.zarinpal.com', __('Get from this link.', 'samyar')));
            kp_text('zarinpal-merchant', kando_get_option('zarinpal-merchant'), __('Merchant Key', 'samyar'));
            kp_card_close();

            kp_card_open(__('Zaringate', 'samyar'));
            kp_switch('use-zaringate',kando_get_option('use-zaringate'), __('Use Zaringate', 'samyar'), '');
            kp_select('zaringate-gateways', [
                ''    => __('Please select custom gateway.', 'samyar'),
                'RND' => __('Random', 'samyar'),
                'ASAN' => __('Persian Switch', 'samyar'),
                'SEP' => __('Saman', 'samyar'),
                'SAD' => __('Sadad', 'samyar'),
                'PEC' => __('Parsian', 'samyar'),
                'FAN' => __('Fanavard Card', 'samyar'),
            ], $custom_gateway,
                __('Select Custom Gateway (if use Zaringate)', 'samyar'), '',
                ['depends' => 'use-zaringate:1']);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== Zibal Gateway ===================== -->
        <li>
            <?php
            kp_card_open(__('Zibal Gateway', 'samyar'));
            kp_switch('zibal-active', null, __('Active', 'samyar'), '');
            kp_switch('zibal-sandbox', null, __('Sandbox mode', 'samyar'), __('Use the test environment of the gateway.', 'samyar'));
            kp_text('zibal-custom-name', kando_get_option('zibal-custom-name'),
                __('Custom gateway name', 'samyar'), __('If empty, the default name is shown.', 'samyar'), '', ['rtl' => true]);
            kp_text('zibal-order', kando_get_option('zibal-order'), __('Ordering', 'samyar'));
            kp_card_close();

            kp_card_open(__('Connection details', 'samyar'),
                kp_gateway_link('https://zibal.ir', __('Get from this link.', 'samyar')));
            kp_text('zibal-merchant', kando_get_option('zibal-merchant'), __('Merchant Key', 'samyar'));
            kp_select('zibal-gateway-host', array('gateway.zibal.ir' => 'gateway.zibal.ir(iran)', 'gateway.zibal.io' => 'gateway.zibal.io'), kando_get_option('zibal-gateway-host', 'gateway.zibal.ir'), __('Gateway domain', 'samyar'), __('Use the outside-Iran domain when the Iran domain is unreachable for your customers.', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== Bitpay Gateway ===================== -->
        <li>
            <?php
            kp_card_open(__('Bitpay Gateway', 'samyar'));
            kp_switch('bitpay-active', null, __('Active', 'samyar'), '');
            kp_switch('bitpay-sandbox', null, __('Sandbox mode', 'samyar'), __('Use the test environment of the gateway.', 'samyar'));
            kp_text('bitpay-custom-name', kando_get_option('bitpay-custom-name'),
                __('Custom gateway name', 'samyar'), __('If empty, the default name is shown.', 'samyar'), '', ['rtl' => true]);
            kp_text('bitpay-order', kando_get_option('bitpay-order'), __('Ordering', 'samyar'));
            kp_card_close();

            kp_card_open(__('Connection details', 'samyar'),
                kp_gateway_link('https://bitpay.ir', __('Get from this link.', 'samyar')));
            kp_text('bitpay-merchant', kando_get_option('bitpay-merchant'), __('Merchant Key', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== Nextpay Gateway ===================== -->
        <li>
            <?php
            kp_card_open(__('Nextpay Gateway', 'samyar'));
            kp_switch('nextpay-active', null, __('Active', 'samyar'), '');
            kp_text('nextpay-custom-name', kando_get_option('nextpay-custom-name'),
                __('Custom gateway name', 'samyar'), __('If empty, the default name is shown.', 'samyar'), '', ['rtl' => true]);
            kp_text('nextpay-order', kando_get_option('nextpay-order'), __('Ordering', 'samyar'));
            kp_card_close();

            kp_card_open(__('Connection details', 'samyar'),
                kp_gateway_link('https://nextpay.org', __('Get from this link.', 'samyar')));
            kp_text('nextpay-api-key', kando_get_option('nextpay-api-key'), __('API Key', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== Mrpardakht Gateway ===================== -->
        <li>
            <?php
            kp_card_open(__('Mrpardakht Gateway', 'samyar'));
            kp_switch('mrpardakht-active', null, __('Active', 'samyar'), '');
            kp_switch('mrpardakht-sandbox', null, __('Sandbox mode', 'samyar'), __('Use the test environment of the gateway.', 'samyar'));
            kp_text('mrpardakht-custom-name', kando_get_option('mrpardakht-custom-name'),
                __('Custom gateway name', 'samyar'), __('If empty, the default name is shown.', 'samyar'), '', ['rtl' => true]);
            kp_text('mrpardakht-order', kando_get_option('mrpardakht-order'), __('Ordering', 'samyar'));
            kp_card_close();

            kp_card_open(__('Connection details', 'samyar'),
                kp_gateway_link('https://aqayepardakht.ir', __('Get from this link.', 'samyar')));
            kp_text('mrpardakht-api-key', kando_get_option('mrpardakht-api-key'), __('Mrpardakht Pin', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== Vandar Gateway ===================== -->
        <li>
            <?php
            kp_card_open(__('Vandar Gateway', 'samyar'));
            kp_switch('vandar-active', null, __('Active', 'samyar'), '');
            kp_switch('vandar-sandbox', null, __('Sandbox mode', 'samyar'), __('Use the test environment of the gateway.', 'samyar'));
            kp_text('vandar-custom-name', kando_get_option('vandar-custom-name'),
                __('Custom gateway name', 'samyar'), __('If empty, the default name is shown.', 'samyar'), '', ['rtl' => true]);
            kp_text('vandar-order', kando_get_option('vandar-order'), __('Ordering', 'samyar'));
            kp_card_close();

            kp_card_open(__('Connection details', 'samyar'),
                kp_gateway_link('https://vandar.io', __('Get from this link.', 'samyar')));
            kp_text('vandar-api', kando_get_option('vandar-api'), __('API Key', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== Mellat Gateway ===================== -->
        <li>
            <?php
            kp_card_open(__('Mellat Gateway', 'samyar'));
            kp_switch('mellat-active', null, __('Active', 'samyar'), '');
            kp_text('mellat-custom-name', kando_get_option('mellat-custom-name'),
                __('Custom gateway name', 'samyar'), __('If empty, the default name is shown.', 'samyar'), '', ['rtl' => true]);
            kp_text('mellat-order', kando_get_option('mellat-order'), __('Ordering', 'samyar'));
            kp_card_close();

            kp_card_open(__('Connection details', 'samyar'),
                kp_gateway_link('http://www.behpardakht.com/', __('Get from this link.', 'samyar')));
            kp_text('mellat-terminal-id', kando_get_option('mellat-terminal-id'), __('Terminal ID', 'samyar'));
            kp_text('mellat-username', kando_get_option('mellat-username'), __('Username', 'samyar'));
            kp_text('mellat-password', kando_get_option('mellat-password'), __('Password', 'samyar'), '', '', ['type' => 'password', 'autocomplete' => 'new-password']);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== Ariya Club Gateway ===================== -->
        <li>
            <?php
            kp_card_open(__('Ariya Club Gateway', 'samyar'));
            kp_switch('ariyaclub-active', null, __('Active', 'samyar'), '');
            kp_text('ariyaclub-custom-name', kando_get_option('ariyaclub-custom-name'),
                __('Custom gateway name', 'samyar'), __('If empty, the default name is shown.', 'samyar'), '', ['rtl' => true]);
            kp_text('ariyaclub-order', kando_get_option('ariyaclub-order'), __('Ordering', 'samyar'));
            kp_card_close();

            kp_card_open(__('Connection details', 'samyar'),
                kp_gateway_link('https://ayria.club', __('Get from Ayria Club website.', 'samyar')));
            kp_text('ariyaclub-apikey', kando_get_option('ariyaclub-apikey'), __('API Key (Merchant Code)', 'samyar'));
            kp_text('ariyaclub-walletid', kando_get_option('ariyaclub-walletid'), __('Wallet ID', 'samyar'));
            kp_text('ariyaclub-referral', kando_get_option('ariyaclub-referral'), __('Referral Code (Center ID)', 'samyar'));
            kp_card_close();
            ?>
        </li>

        <?php do_action('kando_settings_gateway_content'); ?>
    </ul>
</div>
