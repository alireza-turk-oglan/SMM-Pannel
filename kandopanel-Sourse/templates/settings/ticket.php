<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- supporters list for the auto-close sender ----------
$supporters_list = [];
$admins = get_users(['role' => 'administrator', 'fields' => ['ID', 'display_name']]);
foreach ($admins as $admin) {
    $supporters_list[$admin->ID] = $admin->display_name;
}
$custom_supporters = get_users(['meta_key' => 'user_is_supporter', 'meta_value' => '1', 'fields' => ['ID', 'display_name']]);
foreach ($custom_supporters as $supporter) {
    $supporters_list[$supporter->ID] = $supporter->display_name;
}
$saved_user_id = kando_get_option('ticket_auto_close_user_id');

$supporter_choices = [];
if (!empty($supporters_list)) {
    foreach ($supporters_list as $id => $name) {
        $supporter_choices[$id] = $name . ' (ID: ' . $id . ')';
    }
} else {
    $supporter_choices[''] = __('No administrators or supporters found.', 'samyar');
}

// ---------- default texts (same msgids as before) ----------
// The default message is changed in the line below
$default_message = __(
    'Hello,\n\nSince we haven\'t received a response from you for 3 days, we are assuming your issue has been resolved. Therefore, we are closing this support ticket.\n\nIf you still need help or any further assistance, please open a new support ticket, and we will be happy to assist you.\n\nThank you.',
    'samyar'
);
$auto_close_content = wp_kses_post(kando_get_option('ticket_auto_close_message', $default_message));

// The default message is changed in the line below
$default_message = __(
    "Hello,\n\n" .
    "To ensure efficient and timely support, please follow these guidelines when submitting a ticket:\n" .
    "1. Provide Complete Information: Clearly describe your issue with detailed information, including error messages, system notifications, or any relevant details (e.g., error code, time of occurrence, or username).\n" .
    "2. Use Respectful Language: Avoid using offensive or inappropriate language. Tickets containing inappropriate content will not be processed.\n" .
    "3. One Ticket per Issue: Submit only one ticket per issue. Duplicate tickets may cause delays in response time.\n" .
    "4. Timely Responses: Please respond to our support team within 48 hours. If no response is received within 3 days, the ticket will be automatically closed.\n" .
    "5. Avoid Sharing Sensitive Information: Do not include sensitive information such as passwords or bank card details in tickets unless explicitly requested through a secure channel.\n" .
    "By following these guidelines, we can provide faster and more effective support. Thank you for your cooperation.",
    'samyar'
);
$rules_content = wp_kses_post(kando_get_option('ticket_rules_and_regulations', $default_message));

$default_ban_msg = __('Dear user, you are restricted from sending tickets due to a violation of our terms of service.', 'samyar');
?>
<div class="samyar-settings-area samyar-settings-ticket kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="lifesaver"></span></span>
        <strong><?php _e('Ticket Settings', 'samyar'); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr__('Search in these settings...', 'samyar'); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html__('No setting found.', 'samyar'); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html__('General', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Auto-close', 'samyar'); ?></a></li>
        <li><a href="#"><?php echo esc_html__('Rules & bans', 'samyar'); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== 1) General ===================== -->
        <li>
            <?php
            kp_card_open(__('Tickets', 'samyar'));
            kp_switch('enable-ticket-attach', 1, __('Enable attachment upload in tickets', 'samyar'));
            kp_switch('enable-ticket-statics', 1, __('Enable Ticket Statics in tickets page', 'samyar'));
            kp_text('max_open_tickets_per_user', kando_get_option('max_open_tickets_per_user', 3),
                __('max open tickets per user', 'samyar'), '', 'max_open_tickets_per_user', ['unit' => __('tickets', 'samyar')]);
            kp_number('samyar_min_time_between_replies', kando_get_option('samyar_min_time_between_replies', 30),
                __('Minimum time between replies (seconds)', 'samyar'),
                __('Enter 0 to disable this limit. Recommended: 15-60 seconds.', 'samyar'),
                'samyar_min_time_replies_input', ['min' => 0], ['unit' => __('seconds', 'samyar')]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 2) Auto-close ===================== -->
        <li>
            <?php
            kp_card_open(__('Auto-close Inactive Tickets', 'samyar'));
            kp_number('ticket_auto_close_hours', kando_get_option('ticket_auto_close_hours', 72),
                __('Auto-close tickets after (hours)', 'samyar'),
                __('Automatically close tickets if the user has not replied. Enter 0 to disable.', 'samyar'),
                'ticket_auto_close_hours', ['min' => 0], ['unit' => __('hours', 'samyar')]);
            kp_select('ticket_auto_close_user_id', $supporter_choices, (string) $saved_user_id,
                __('Auto-close Message Sender', 'samyar'),
                __('Select the user who will be shown as the sender of the automatic closing message.', 'samyar'));
            kp_editor('ticket_auto_close_message', $auto_close_content, __('Auto-close message', 'samyar'),
                __('This message will be sent as a reply when a ticket is auto-closed.', 'samyar'),
                ['editor' => ['textarea_name' => 'ticket_auto_close_message', 'textarea_rows' => 10, 'media_buttons' => false, 'tinymce' => true]]);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== 3) Rules & bans ===================== -->
        <li>
            <?php
            kp_card_open(__('Rules', 'samyar'));
            kp_editor('ticket_rules_and_regulations', $rules_content, __('Ticket rules and regulations', 'samyar'),
                __('This message will be displayed as the default ticket rules and regulations.', 'samyar'),
                ['editor' => ['textarea_name' => 'ticket_rules_and_regulations', 'textarea_rows' => 10, 'media_buttons' => false, 'tinymce' => true]]);
            kp_card_close();

            kp_card_open(__('Banned Users Settings', 'samyar'));
            kp_switch('samyar_enable_ban_check', 0, __('Prevent banned users from sending tickets', 'samyar'),
                __('If active, users banned cannot send or reply to tickets.', 'samyar'));
            kp_textarea('samyar_banned_user_message', kando_get_option('samyar_banned_user_message', $default_ban_msg),
                __('Message for banned users', 'samyar'), '', 'samyar_banned_user_message', 3,
                ['rtl' => true, 'depends' => 'samyar_enable_ban_check:1']);
            kp_card_close();
            ?>
        </li>

    </ul>
</div>
