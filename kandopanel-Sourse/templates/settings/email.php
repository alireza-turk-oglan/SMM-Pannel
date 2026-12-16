<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

$emailController = emailController::getInstance();
?>
<div class="samyar-settings-area samyar-settings-email kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="email"></span></span>
        <strong><?php _e('EMAIL', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('Email Settings', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Orders', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Wallet & credit', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Tickets', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Accounts & system', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) Email Settings ===================== -->
        <li>
            <?php
            kp_card_open(__('Email service', 'samyar'));
            kp_switch('enable-email', 0, __('Enable Email Service', 'samyar'));
            kp_switch('enable_add_email_to_queue', 0, __('Enable Add To Queue', 'samyar'));
            kp_card_close();

            kp_card_open(__('Sender', 'samyar'));
            kp_text('website-title', kando_get_option('website-title', ""), __('Email Sender Title', 'samyar'), '', 'samyar-website-title', ['rtl' => true]);
            kp_text('support-email', kando_get_option('support-email', ""), __('Email Sender', 'samyar'), '', 'samyar-support-email');
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) Orders ===================== -->
        <li>
            <?php
            kp_card_open(__('Send Email to Admin After Order', 'samyar'));
            kp_switch('enable-email-send-order-to-admin', 0, __('Active', 'samyar'));
            kp_switch('email-send-order-to-admin-by-api-pattern', 0, __('Send Email to Admin Even if Order is Sent via API', 'samyar'), '',
                ['depends' => 'enable-email-send-order-to-admin:1']);
            kp_editor('email-send-order-to-admin-pattern', kando_get_option('email-send-order-to-admin-pattern', $emailController->get_email_template('email-send-order-to-admin-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-send-order-to-admin:1', 'preview' => $emailController->get_email_template('email-send-order-to-admin-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email to Admin When User Places a Manual Order', 'samyar'));
            kp_switch('enable-email-send-order-to-admin-for-custom', 0, __('Active', 'samyar'));
            kp_text('email-send-order-to-admin-for-custom-ids', kando_get_option('email-send-order-to-admin-for-custom-ids'), __('User IDs', 'samyar'),
                __('User IDs to receive emails for manual orders (comma-separated). Leave empty to send to admins.', 'samyar'), '',
                ['placeholder' => '2,14,35', 'depends' => 'enable-email-send-order-to-admin-for-custom:1']);
            kp_editor('email-send-order-to-admin-for-custom-pattern', kando_get_option('email-send-order-to-admin-for-custom-pattern', $emailController->get_email_template('email-send-order-to-admin-for-custom-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-send-order-to-admin-for-custom:1', 'preview' => $emailController->get_email_template('email-send-order-to-admin-for-custom-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email to User After Order', 'samyar'));
            kp_switch('enable-email-send-order-to-user', 0, __('Active', 'samyar'));
            kp_editor('email-send-order-to-user-pattern', kando_get_option('email-send-order-to-user-pattern', $emailController->get_email_template('email-send-order-to-user-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-send-order-to-user:1', 'preview' => $emailController->get_email_template('email-send-order-to-user-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email on Order Status Change', 'samyar'));
            kp_switch('enable-email-new-status', 0, __('Active', 'samyar'));
            kp_editor('email-new-status-pattern', kando_get_option('email-new-status-pattern', $emailController->get_email_template('email-new-status-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-new-status:1', 'preview' => $emailController->get_email_template('email-new-status-pattern')]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Wallet and credit ===================== -->
        <li>
            <?php
            kp_card_open(__('Send Email to Admin When User Recharges Wallet', 'samyar'));
            kp_switch('enable-email-add-credit', 0, __('Active', 'samyar'));
            kp_editor('email-add-credit-pattern', kando_get_option('email-add-credit-pattern', $emailController->get_email_template('email-add-credit-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-add-credit:1', 'preview' => $emailController->get_email_template('email-add-credit-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email to API User for Insufficient Balance', 'samyar'));
            kp_switch('enable-email-credit-not-enough', 0, __('Active', 'samyar'));
            kp_editor('email-credit-not-enough-pattern', kando_get_option('email-credit-not-enough-pattern', $emailController->get_email_template('email-credit-not-enough-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-credit-not-enough:1', 'preview' => $emailController->get_email_template('email-credit-not-enough-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email to User When Credit Reaches Threshold Set in Profile', 'samyar'));
            kp_switch('enable-email-credit-threshold', 0, __('Active', 'samyar'), '', ['badge' => __('New', 'samyar')]);
            kp_editor('email-send-credit-threshold-pattern', kando_get_option('email-send-credit-threshold-pattern', $emailController->get_email_template('email-send-credit-threshold-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-credit-threshold:1', 'preview' => $emailController->get_email_template('email-send-credit-threshold-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email to Admin for Insufficient Balance in provider', 'samyar'));
            kp_switch('enable-email-provider-credit-not-enough', 0, __('Active', 'samyar'));
            kp_editor('email-provider-credit-not-enough-pattern', kando_get_option('email-provider-credit-not-enough-pattern', $emailController->get_email_template('email-provider-credit-not-enough-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-provider-credit-not-enough:1', 'preview' => $emailController->get_email_template('email-provider-credit-not-enough-pattern')]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 4) Tickets ===================== -->
        <li>
            <?php
            kp_card_open(__('Send Email to Admin for New Ticket', 'samyar'));
            kp_switch('enable-email-new-ticket-to-admin', 0, __('Active', 'samyar'));
            kp_text('email-send-new-ticket-to-admin-ids', kando_get_option('email-send-new-ticket-to-admin-ids'), __('User IDs', 'samyar'),
                __('User IDs to receive emails for new tickets (comma-separated). Leave empty to send to admins.', 'samyar'), '',
                ['placeholder' => '2,14,35', 'depends' => 'enable-email-new-ticket-to-admin:1']);
            kp_editor('email-send-new-ticket-to-admin-pattern', kando_get_option('email-send-new-ticket-to-admin-pattern', $emailController->get_email_template('email-send-new-ticket-to-admin-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-new-ticket-to-admin:1', 'preview' => $emailController->get_email_template('email-send-new-ticket-to-admin-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email to User for New Ticket', 'samyar'));
            kp_switch('enable-email-new-ticket-to-user', 0, __('Active', 'samyar'));
            kp_editor('email-send-new-ticket-to-user-pattern', kando_get_option('email-send-new-ticket-to-user-pattern', $emailController->get_email_template('email-send-new-ticket-to-user-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-new-ticket-to-user:1', 'preview' => $emailController->get_email_template('email-send-new-ticket-to-user-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email to Admin for New Answer', 'samyar'));
            kp_switch('enable-email-new-answer-to-admin', 0, __('Active', 'samyar'));
            kp_text('email-send-new-answer-to-admin-ids', kando_get_option('email-send-new-answer-to-admin-ids'), __('User IDs', 'samyar'),
                __('User IDs to receive emails for new ticket answers (comma-separated). Leave empty to send to admins.', 'samyar'), '',
                ['placeholder' => '2,14,35', 'depends' => 'enable-email-new-answer-to-admin:1']);
            kp_editor('email-send-new-answer-to-admin-pattern', kando_get_option('email-send-new-answer-to-admin-pattern', $emailController->get_email_template('email-send-new-answer-to-admin-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-new-answer-to-admin:1', 'preview' => $emailController->get_email_template('email-send-new-answer-to-admin-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email to User for New Answer', 'samyar'));
            kp_switch('enable-email-new-answer-to-user', 0, __('Active', 'samyar'));
            kp_editor('email-send-new-answer-to-user-pattern', kando_get_option('email-send-new-answer-to-user-pattern', $emailController->get_email_template('email-send-new-answer-to-user-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-new-answer-to-user:1', 'preview' => $emailController->get_email_template('email-send-new-answer-to-user-pattern')]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 5) Accounts and system ===================== -->
        <li>
            <?php
            kp_card_open(__('Send Email to Admin After User Registration', 'samyar'));
            kp_switch('enable-email-new-registration', 0, __('Active', 'samyar'));
            kp_editor('email-new-registration-pattern', kando_get_option('email-new-registration-pattern', $emailController->get_email_template('email-new-registration-pattern')),
                __('Email template', 'samyar'), '',
                ['depends' => 'enable-email-new-registration:1', 'preview' => $emailController->get_email_template('email-new-registration-pattern')]);
            kp_card_close();

            kp_card_open(__('Send Email to Admin when a provider is temporarily disabled (Circuit Breaker)', 'samyar'));
            kp_switch('enable-email-circuit-breaker-open', 1, __('Active', 'samyar'), '', ['badge' => __('New', 'samyar')]);
            kp_editor('email-circuit-breaker-open-pattern', kando_get_option('email-circuit-breaker-open-pattern', $emailController->get_email_template('email-circuit-breaker-open-pattern')),
                __('Email template', 'samyar'), __('Available placeholders: [provider-name], [provider-id], [failures], [cooldown-minutes]', 'samyar'),
                ['depends' => 'enable-email-circuit-breaker-open:1', 'preview' => $emailController->get_email_template('email-circuit-breaker-open-pattern')]);
            kp_card_close();
            ?>
        </li>

    </ul>
</div>
