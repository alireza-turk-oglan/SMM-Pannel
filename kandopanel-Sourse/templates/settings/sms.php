<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- current values (same defaults as before) ----------
$sms_provider    = kando_get_option('sms-provider');
$faraz_sms_error = get_option('faraz_sms_error');
?>
<div class="samyar-settings-area samyar-settings-sms kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="phone"></span></span>
        <strong><?php _e('SMS', 'samyar'); ?></strong>
    </h3>

    <div class="uk-margin">
        <div class="uk-alert-primary" uk-alert>
            <p>
                <b><?php _e('Watch the instructional video for Kandopanel SMS settings:', 'samyar'); ?></b><br><br>
                <a href="https://www.aparat.com/v/Rx4nF" target="_blank"><?php _e('Kandopanel SMS Settings Instructional Video', 'samyar'); ?></a>
            </p>
        </div>
    </div>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr(__('Search in these settings...', 'samyar')); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html(__('No setting found.', 'samyar')); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html(__('SMS Gateway Settings', 'samyar')); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Account & users', 'samyar')); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Orders', 'samyar')); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Wallet & provider', 'samyar')); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Tickets', 'samyar')); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Delivery options', 'samyar')); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Gateway ===================== -->
        <li>
            <?php
            kp_card_open(__('SMS service', 'samyar'));
            kp_switch('enable-sms', 1, __('Enable SMS Service', 'samyar'));
            // The select name must stay "sms-provider": admin-scripts.js toggles the blocks below by its value.
            kp_select('sms-provider', [
                ''            => __('Please select an item.', 'samyar'),
                'farazsms'    => __('IpPanel', 'samyar'),
                'melipayamak' => __('Melipayamak', 'samyar'),
                'sms.ir'      => __('SMS.ir', 'samyar'),
            ], $sms_provider, __('SMS Provider', 'samyar'));
            ?>
            <div class="kp-sms-links">
                <div class="samyar-description farazsms">
                    <span uk-icon="info"></span>
                    <a href="https://ippanel.com/login" target="_blank"><?php _e('You can register on IpPanel using this link.', 'samyar'); ?></a>
                </div>
                <div class="samyar-description melipayamak">
                    <span uk-icon="info"></span>
                    <a href="https://www.melipayamak.com/" target="_blank"><?php _e('You can register on Melipayamak using this link.', 'samyar'); ?></a>
                </div>
                <div class="samyar-description smsir">
                    <span uk-icon="info"></span>
                    <a href="https://app.sms.ir/auth/sign-up?ref=P0HAD" target="_blank"><?php _e('You can register on SMS.ir using this link.', 'samyar'); ?></a>
                </div>
            </div>
            <?php
            kp_card_close();

            kp_card_open(__('Provider account', 'samyar'));
            kp_text('sms-username', kando_get_option('sms-username'), __('SMS Username', 'samyar'), '', 'samyar-sms-username',
                ['depends' => 'sms-provider:farazsms,melipayamak']);
            kp_text('sms-password', kando_get_option('sms-password'), __('SMS Password', 'samyar'), '', 'samyar-sms-password',
                ['depends' => 'sms-provider:farazsms,melipayamak', 'type' => 'password']);
            kp_text('sms-apikey', kando_get_option('sms-apikey'), __('SMS API Key', 'samyar'), '', 'samyar-sms-apikey',
                ['depends' => 'sms-provider:sms.ir']);
            kp_text('sms-sender', kando_get_option('sms-sender'), __('SMS Sender', 'samyar'), '', 'samyar-sms-sender');
            kp_text('sms-phonebook-id', kando_get_option('sms-phonebook-id'), __('SMS Phonebook ID', 'samyar'), '', 'samyar-sms-phonebook-id');
            kp_card_close();

            kp_card_open(__('Last error received from the SMS panel:', 'samyar'));
            ?>
            <div class="uk-alert-danger" uk-alert>
                <p><?php echo $faraz_sms_error ? esc_html($faraz_sms_error) : esc_html__('No errors have occurred yet.', 'samyar'); ?></p>
            </div>
            <?php kp_card_close(); ?>
        </li>

        <!-- ===================== 2) Account & users ===================== -->
        <li>
            <?php
            kp_card_open(__('SMS Verification Pattern', 'samyar'));
            kp_sms_pattern('sms-verification-pattern', kando_get_option('sms-verification-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello', 'samyar'),
                    __('Your verification code: %verification-code%', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello', 'samyar'),
                    __('Your verification code: {0}', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello', 'samyar'),
                    __('Your verification code: #verification-code#', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-verification-pattern');
            kp_card_close();

            kp_card_open(__('SMS New Password Pattern', 'samyar'));
            kp_sms_pattern('sms-sendNewPass-pattern', kando_get_option('sms-sendNewPass-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello', 'samyar'),
                    __('Your new password: %new-password%', 'samyar'),
                    __('After logging in, you can change your password in the profile edit section.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello', 'samyar'),
                    __('Your new password: {0}', 'samyar'),
                    __('After logging in, you can change your password in the profile edit section.', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello', 'samyar'),
                    __('Your new password: #new-password#', 'samyar'),
                    __('After logging in, you can change your password in the profile edit section.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-sendNewPass-pattern');
            kp_card_close();

            kp_card_open(__('Send username and password to guest user', 'samyar'));
            kp_sms_pattern('sms-user-pass-pattern', kando_get_option('sms-user-pass-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Dear user, your login information for the site:', 'samyar'),
                    __('Username: %username%', 'samyar'),
                    __('Password: %password%', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Dear user, your login information for the site:', 'samyar'),
                    __('Username: {0}', 'samyar'),
                    __('Password: {1}', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Dear user, your login information for the site:', 'samyar'),
                    __('Username: #username#', 'samyar'),
                    __('Password: #password#', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-user-pass-pattern', ['badge' => __('New', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Send welcome SMS to user', 'samyar'));
            kp_sms_pattern('sms-welcome-pattern', kando_get_option('sms-welcome-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('%fullname% dear, welcome to our site', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('{0} dear, welcome to our site', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('#fullname# dear, welcome to our site', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-welcome-pattern', ['badge' => __('New', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Send SMS to admin after new user registration', 'samyar'));
            kp_sms_pattern('sms-new-registration-pattern', kando_get_option('sms-new-registration-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('A new user with the name %fullname% and phone number %mobile-number% has registered on your site.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('A new user with the name {0} and phone number {1} has registered on your site.', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('A new user with the name #fullname# and phone number #mobile-number# has registered on your site.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-new-registration-pattern');
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Orders ===================== -->
        <li>
            <?php
            kp_card_open(__('Send SMS to admin after order', 'samyar'));
            kp_sms_pattern('send-order-to-admin-pattern', kando_get_option('send-order-to-admin-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello admin', 'samyar'),
                    __('A new order has been placed:', 'samyar'),
                    __('Order ID: %order-id%', 'samyar'),
                    __('Service: %service-name%', 'samyar'),
                    __('Quantity: %quantity%', 'samyar'),
                    __('Amount: %amount%', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello admin', 'samyar'),
                    __('A new order has been placed:', 'samyar'),
                    __('Order ID: {0}', 'samyar'),
                    __('Service: {1}', 'samyar'),
                    __('Quantity: {2}', 'samyar'),
                    __('Amount: {3}', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello admin', 'samyar'),
                    __('A new order has been placed:', 'samyar'),
                    __('Order ID: #order-id#', 'samyar'),
                    __('Service: #service-name#', 'samyar'),
                    __('Quantity: #quantity#', 'samyar'),
                    __('Amount: #amount#', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-send-order-to-admin-pattern', ['placeholder' => __('Enter pattern code here', 'samyar')]);
            // Hidden "0" input added so unchecking is saved.
            kp_row_open(__('Send SMS to admin if order is sent via API', 'samyar'), '', ['for' => 'kp-sw-send-order-to-admin-by-api-pattern', 'badge' => __('New', 'samyar')]);
            echo '<input type="hidden" name="send-order-to-admin-by-api-pattern" value="0"><label class="kp-switch"><input class="uk-checkbox kp-switch-input" type="checkbox" id="kp-sw-send-order-to-admin-by-api-pattern" name="send-order-to-admin-by-api-pattern" value="1" ' . checked(kando_get_option('send-order-to-admin-by-api-pattern'), 1, false) . '><span class="kp-switch-ui"></span></label>';
            kp_row_close();
            kp_card_close();

            kp_card_open(__('Send SMS to admin when a user places a manual order', 'samyar'));
            kp_sms_pattern('send-order-to-admin-for-custom-pattern', kando_get_option('send-order-to-admin-for-custom-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello admin', 'samyar'),
                    __('A new manual order has been placed:', 'samyar'),
                    __('Order ID: %order-id%', 'samyar'),
                    __('Service: %service-name%', 'samyar'),
                    __('Quantity: %quantity%', 'samyar'),
                    __('Amount: %amount%', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello admin', 'samyar'),
                    __('A new manual order has been placed:', 'samyar'),
                    __('Order ID: {0}', 'samyar'),
                    __('Service: {1}', 'samyar'),
                    __('Quantity: {2}', 'samyar'),
                    __('Amount: {3}', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello admin', 'samyar'),
                    __('A new manual order has been placed:', 'samyar'),
                    __('Order ID: #order-id#', 'samyar'),
                    __('Service: #service-name#', 'samyar'),
                    __('Quantity: #quantity#', 'samyar'),
                    __('Amount: #amount#', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-send-order-to-admin-for-custom-pattern', ['placeholder' => __('Enter pattern code here', 'samyar'), 'badge' => __('New', 'samyar')]);
            kp_text('send-order-to-admin-for-custom-mobiles', kando_get_option('send-order-to-admin-for-custom-mobiles'), __('Receiver mobile numbers', 'samyar'), __('Custom receiver mobile numbers for manual orders (comma-separated). Leave empty to send to admins.', 'samyar'), '', ['placeholder' => '09121111111,09122222222']);
            kp_card_close();

            kp_card_open(__('Send SMS to user after order', 'samyar'));
            kp_sms_pattern('send-order-to-user-pattern', kando_get_option('send-order-to-user-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello dear user', 'samyar'),
                    __('Your order has been successfully placed:', 'samyar'),
                    __('Order ID: %order-id%', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello dear user', 'samyar'),
                    __('Your order has been successfully placed:', 'samyar'),
                    __('Order ID: {0}', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello dear user', 'samyar'),
                    __('Your order has been successfully placed:', 'samyar'),
                    __('Order ID: #order-id#', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-send-order-to-user-pattern', ['placeholder' => __('Enter pattern code here', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Send SMS for order status change', 'samyar'));
            kp_sms_pattern('sms-new-status-pattern', kando_get_option('sms-new-status-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello', 'samyar'),
                    __('The status of your order for the service %service-name% with the quantity %number% has changed to %newstatus%.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello', 'samyar'),
                    __('The status of your order for the service {0} with the quantity {1} has changed to {2}.', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello', 'samyar'),
                    __('The status of your order for the service #service-name# with the quantity #number# has changed to #newstatus#.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-new-status-pattern');
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 4) Wallet & provider ===================== -->
        <li>
            <?php
            kp_card_open(__('Send SMS to admin when a user recharges their wallet', 'samyar'));
            kp_sms_pattern('sms-add-credit-pattern', kando_get_option('sms-add-credit-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello admin', 'samyar'),
                    __('A user with the name %fullname% has recharged their wallet with %amount%', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello admin', 'samyar'),
                    __('A user with the name {0} has recharged their wallet with {1}', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello admin', 'samyar'),
                    __('A user with the name #fullname# has recharged their wallet with #amount#', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-add-credit-pattern');
            kp_card_close();

            kp_card_open(__('Send SMS for insufficient credit to API user', 'samyar'));
            kp_sms_pattern('sms-credit-not-enough-pattern', kando_get_option('sms-credit-not-enough-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello dear user', 'samyar'),
                    __('Insufficient credit to place an order for the amount %order-price%', 'samyar'),
                    __('Your current balance: %balance%', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello dear user', 'samyar'),
                    __('Insufficient credit to place an order for the amount {0}', 'samyar'),
                    __('Your current balance: {1}', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello dear user', 'samyar'),
                    __('Insufficient credit to place an order for the amount #order-price#', 'samyar'),
                    __('Your current balance: #balance#', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-credit-not-enough-pattern');
            kp_card_close();

            kp_card_open(__('Send SMS to user when credit reaches the threshold specified in their profile', 'samyar'));
            kp_sms_pattern('sms-credit-threshold-pattern', kando_get_option('sms-credit-threshold-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Dear user, your credit on the site has fallen below %credit_threshold%. To recharge your credit, please use the link below:', 'samyar'),
                    __('Current credit: %balance%', 'samyar'),
                    __('%credit_link%', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Dear user, your credit on the site has fallen below {0}. To recharge your credit, please use the link below:', 'samyar'),
                    __('Current credit: {1}', 'samyar'),
                    __('{2}', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'smsir' => [
                    __('Dear user, your credit on the site has fallen below #credit_threshold#. To recharge your credit, please use the link below:', 'samyar'),
                    __('Current credit: #balance#', 'samyar'),
                    __('#credit_link#', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-credit-threshold-pattern', ['badge' => __('New', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Send SMS to Admin for insufficient credit in provider', 'samyar'));
            kp_sms_pattern('sms-provider-credit-not-enough-pattern', kando_get_option('sms-provider-credit-not-enough-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello admin', 'samyar'),
                    __('Your credit with the provider named %provider-name%, ID %provider-id% is insufficient to place an order. Please increase this provider credit.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello admin', 'samyar'),
                    __('Your credit with the provider named {0}, ID {1} is insufficient to place an order. Please increase this provider credit.', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello admin', 'samyar'),
                    __('Your credit with the provider named #rovider-name#, ID #provider-id# is insufficient to place an order. Please increase this provider credit.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-provider-credit-not-enough-pattern');
            kp_card_close();

            kp_card_open(__('Send SMS to Admin when a provider is temporarily disabled (Circuit Breaker)', 'samyar'));
            kp_switch('enable-sms-circuit-breaker-open', 0, __('Active', 'samyar'));
            kp_sms_pattern('sms-circuit-breaker-open-pattern', kando_get_option('sms-circuit-breaker-open-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello admin', 'samyar'),
                    __('Provider %provider-name% has failed to respond %failures% times in a row and was temporarily disabled for %cooldown-minutes% minutes.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello admin', 'samyar'),
                    __('Provider {0} has failed to respond {1} times in a row and was temporarily disabled for {2} minutes.', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello admin', 'samyar'),
                    __('Provider #provider-name# has failed to respond #failures# times in a row and was temporarily disabled for #cooldown-minutes# minutes.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-sms-circuit-breaker-open-pattern', ['badge' => __('New', 'samyar'), 'depends' => 'enable-sms-circuit-breaker-open:1']);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 5) Tickets ===================== -->
        <li>
            <?php
            kp_card_open(__('Send SMS to admin for new ticket', 'samyar'));
            kp_sms_pattern('send-new-ticket-to-admin-pattern', kando_get_option('send-new-ticket-to-admin-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello admin', 'samyar'),
                    __('A new ticket with ID %ticket-id% has been created for you.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello admin', 'samyar'),
                    __('A new ticket with ID {0} has been created for you.', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello admin', 'samyar'),
                    __('A new ticket with ID #ticket-id# has been created for you.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-send-new-ticket-to-admin-pattern', ['placeholder' => __('Enter pattern code here', 'samyar')]);
            kp_text('send-new-ticket-to-admin-mobiles', kando_get_option('send-new-ticket-to-admin-mobiles'), __('Receiver mobile numbers', 'samyar'), __('Custom receiver mobile numbers for new tickets (comma-separated). Leave empty to send to admins.', 'samyar'), '', ['placeholder' => '09121111111,09122222222']);
            kp_card_close();

            kp_card_open(__('Send SMS to user for new ticket', 'samyar'));
            kp_sms_pattern('send-new-ticket-to-user-pattern', kando_get_option('send-new-ticket-to-user-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello dear user', 'samyar'),
                    __('A new ticket with ID %ticket-id% has been created for you by the admin.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello dear user', 'samyar'),
                    __('A new ticket with ID {0} has been created for you by the admin.', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello dear user', 'samyar'),
                    __('A new ticket with ID #ticket-id# has been created for you by the admin.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-send-new-ticket-to-user-pattern', ['placeholder' => __('Enter pattern code here', 'samyar')]);
            kp_card_close();

            kp_card_open(__('Send SMS to admin for new answer', 'samyar'));
            kp_sms_pattern('send-new-answer-to-admin-pattern', kando_get_option('send-new-answer-to-admin-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello admin', 'samyar'),
                    __('A new answer has been sent for the ticket with ID %ticket-id%.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello admin', 'samyar'),
                    __('A new answer has been sent for the ticket with ID {0}.', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello admin', 'samyar'),
                    __('A new answer has been sent for the ticket with ID #ticket-id#.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-send-new-answer-to-admin-pattern', ['placeholder' => __('Enter pattern code here', 'samyar')]);
            kp_text('send-new-answer-to-admin-mobiles', kando_get_option('send-new-answer-to-admin-mobiles'), __('Receiver mobile numbers', 'samyar'), __('Custom receiver mobile numbers for new ticket answers (comma-separated). Leave empty to send to admins.', 'samyar'), '', ['placeholder' => '09121111111,09122222222']);
            kp_card_close();

            kp_card_open(__('Send SMS to user for new answer', 'samyar'));
            kp_sms_pattern('send-new-answer-to-user-pattern', kando_get_option('send-new-answer-to-user-pattern'), __('Pattern code', 'samyar'), [
                'farazsms' => [
                    __('Hello dear user', 'samyar'),
                    __('A new answer has been sent for the ticket with ID %ticket-id%.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
                'melipayamak' => [
                    __('Hello dear user', 'samyar'),
                    __('A new answer has been sent for the ticket with ID {0}.', 'samyar'),
                    __('Your site URL', 'samyar')
                ],
                'smsir' => [
                    __('Hello dear user', 'samyar'),
                    __('A new answer has been sent for the ticket with ID #ticket-id#.', 'samyar'),
                    __('Your site name', 'samyar')
                ],
            ], 'samyar-send-new-answer-to-user-pattern', ['placeholder' => __('Enter pattern code here', 'samyar')]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 6) Delivery options ===================== -->
        <li>
            <?php
            kp_card_open(__('Afghanistan numbers', 'samyar'));
            kp_switch('check-afghanistan-mobile', 0,
                __('Enable checking Afghanistan phone numbers instead of Iran (only for Afghan users)', 'samyar'));
            kp_card_close();

            kp_card_open(__('International SMS (Twilio)', 'samyar'));
            kp_switch('twilio-enable', 0,
                __('Enable international SMS (Twilio) for non-local mobile numbers', 'samyar'),
                __('Only verification codes are sent to international numbers. Twilio does not deliver messages to Iran.', 'samyar'));
            kp_text('twilio-account-sid', kando_get_option('twilio-account-sid'), __('Twilio Account SID', 'samyar'), '', 'samyar-twilio-account-sid',
                ['depends' => 'twilio-enable:1']);
            kp_text('twilio-auth-token', kando_get_option('twilio-auth-token'), __('Twilio Auth Token', 'samyar'), '', 'samyar-twilio-auth-token',
                ['depends' => 'twilio-enable:1', 'type' => 'password', 'autocomplete' => 'new-password']);
            kp_text('twilio-from', kando_get_option('twilio-from'), __('Twilio sender number or Messaging Service SID', 'samyar'), '', 'samyar-twilio-from',
                ['depends' => 'twilio-enable:1']);
            kp_card_close();

            kp_card_open(__('SMS queue', 'samyar'));
            kp_switch('enable_add_sms_to_queue', 0, __('Enable Add To Queue', 'samyar'));
            kp_card_close();
            ?>
        </li>

    </ul>
</div>
