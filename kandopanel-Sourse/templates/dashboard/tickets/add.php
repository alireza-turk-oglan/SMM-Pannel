<?php

use samyar\Order;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM ممنوعه
// ======================================================================

global $wpdb;

$order_id = isset($_GET['order-id']) ? (int)$_GET['order-id'] : 0;
// 1. جایگزینی Order::find_where با کوئری بومی
$orders_table = $wpdb->prefix . 'samyar_orders';
$selected_id = $wpdb->get_row(
	$wpdb->prepare(
		"SELECT id, link FROM {$orders_table} WHERE id = %d AND uid = %d",
		$order_id, get_current_user_id()
	)
);
?>

<style type="text/css">
    .select2-container { margin-top: 10px; width: 100% !important; }
    .select2-selection.select2-selection--single {
        height: 51px; background: #fff; border: 1px solid #ededed; border-radius: 3px;
        color: #7f8187; font-family: "IRANSans"; font-size: 13px; width: 100%;
        -webkit-transition: color .15s ease-in-out, background .15s ease-in-out, border .15s ease-in-out;
        transition: color .15s ease-in-out, background .15s ease-in-out, border .15s ease-in-out;
        -webkit-appearance: none; -moz-appearance: none; appearance: none; text-indent: .01px; text-overflow: "";
    }
    .select2-dropdown { background: #fff; border: 1px solid #ededed; }
    .select2-selection__rendered { padding: 0 15px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 46px; }
    .select2-container--default.select2-container--focus .select2-selection--multiple { border: 1px solid #ededed; }
    .select2-container--default .select2-selection--multiple { border: 1px solid #ededed; }
    .select2-container--default[dir="rtl"] .select2-selection--multiple .select2-selection__clear { color: #c2c2c2; }
    .select2-container--default .select2-search--inline .select2-search__field { font-family: inherit; margin-top: 10px; padding-right: 15px; }
</style>

<div class="kt-row">
    <div class="column kt-col-xs-12">
		<?php kando_show_alerts('ticket'); ?>
    </div>
</div>
<div class="woocommerce-MyAccount-content">
    <div class="woocommerce-notices-wrapper"></div>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-5 float-left">
            <div class="new-ticket-help">
                <img src="<?php echo SAMYAR_DIR_IMG ?>/new-ticket-help.webp"/>
                <ul>
					<?php if (kando_user_can('send_ticket_to_user')): ?>
                        <li><?php _e("To select a user, simply enter 3 characters from the phone number, name, or username and choose from the list of users that appear.", SAMYAR_TEXT_DOMAIN); ?></li>
					<?php else: ?>
						<?php
						$default_message = __(
							"Hello,\n\n" .
							"To ensure efficient and timely support, please follow these guidelines when submitting a ticket:\n" .
							"1. Provide Complete Information: Clearly describe your issue with detailed information, including error messages, system notifications, or any relevant details (e.g., error code, time of occurrence, or username).\n" .
							"2. Use Respectful Language: Avoid using offensive or inappropriate language. Tickets containing inappropriate content will not be processed.\n" .
							"3. One Ticket per Issue: Submit only one ticket per issue. Duplicate tickets may cause delays in response time.\n" .
							"4. Timely Responses: Please respond to our support team within 48 hours. If no response is received within 3 days, the ticket will be automatically closed.\n" .
							"5. Avoid Sharing Sensitive Information: Do not include sensitive information such as passwords or bank card details in tickets unless explicitly requested through a secure channel.\n" .
							"By following these guidelines, we can provide faster and more effective support. Thank you for your cooperation.",
							SAMYAR_TEXT_DOMAIN
						);
						$ticket_rules_and_regulations = wp_kses_post(kando_get_option('ticket_rules_and_regulations', $default_message));
						echo nl2br($ticket_rules_and_regulations);
						?>
					<?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="column kt-col-xs-12 kt-col-md-7 float-left">
            <div class="new-ticket-form-outer">
				<?php if (kando_user_can('send_ticket_to_user')): ?>
                    <h4 class="new-ticket-title"><?php _e("Send a ticket to the user", SAMYAR_TEXT_DOMAIN); ?></h4>
				<?php else: ?>
                    <h4 class="new-ticket-title"><?php _e("How can we help you?", SAMYAR_TEXT_DOMAIN); ?></h4>
                    <span class="new-ticket-text"><?php _e("Submit your request as a ticket so that our experts will respond to it as soon as possible.", SAMYAR_TEXT_DOMAIN); ?></span>
				<?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="new-ticket-form" data-user-id="<?php echo get_current_user_id() ?>">
                    <div class="new-ticket-form-errors"></div>
                    <div class="new-ticket-form-loading"></div>
                    <div class="clearfix">
                        <input type="text" class="new-ticket-form-title" placeholder="<?php _e("title", SAMYAR_TEXT_DOMAIN); ?>">
                        <select class="new-ticket-form-order-id" name="order[]" multiple="multiple">
                            <option value=""><?php _e("Please choose Order IDs", SAMYAR_TEXT_DOMAIN); ?></option>
							<?php if ($selected_id): ?>
                                <option value="<?php echo esc_attr($order_id); ?>" selected="selected">
									<?php echo __('Order ID:', SAMYAR_TEXT_DOMAIN) . ' ' . esc_html($selected_id->id) . ' - ' . __('Link:', SAMYAR_TEXT_DOMAIN) . ' ' . esc_html($selected_id->link); ?>
                                </option>
							<?php endif; ?>
                        </select>

						<?php if (kando_user_can('send_ticket_to_user')): ?>
                            <select class="new-ticket-form-user-id" name="username">
                                <option value=""><?php _e("Please choose a username", SAMYAR_TEXT_DOMAIN); ?></option>
                            </select>
						<?php endif; ?>
                        <textarea class="new-ticket-form-text" placeholder="<?php _e("Description", SAMYAR_TEXT_DOMAIN); ?>"></textarea>

						<?php if (kando_get_option('enable-ticket-attach', 1) == 1) { ?>
                            <input type="file" name="new-ticket-form-file" id="new-ticket-form-file" accept="image/gif, image/jpeg, image/png">
                            <div class="kp-dropzone" role="button" tabindex="0" data-error="<?php echo esc_attr__('Only GIF, JPEG and PNG images are allowed.', SAMYAR_TEXT_DOMAIN); ?>">
                                <div class="kp-dropzone-idle">
                                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0l-4 4m4-4l4 4"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                                    <span class="kp-dropzone-text"><?php _e('Drag and drop your file here, or click to choose', SAMYAR_TEXT_DOMAIN); ?></span>
                                </div>
                                <div class="kp-dropzone-file">
                                    <span class="kp-dropzone-thumb"></span>
                                    <span class="kp-dropzone-info"><span class="kp-dropzone-name"></span><span class="kp-dropzone-size"></span></span>
                                    <button type="button" class="kp-dropzone-remove" aria-label="<?php esc_attr_e('Remove file', SAMYAR_TEXT_DOMAIN); ?>">&times;</button>
                                </div>
                                <div class="kp-dropzone-error"></div>
                            </div>
						<?php } ?>
                        <button class="button button-green kt-ajax-button alt new-ticket-form-submit"><?php _e("Send ticket", SAMYAR_TEXT_DOMAIN); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php if (kando_user_can('send_ticket_to_user')): ?>
    <script>
        jQuery(document).ready(function ($) {
            $('.new-ticket-form-user-id').select2({
                ajax: {
                    url: kando_data.ajaxurl,
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return { q: params.term, action: 'kando_search_users' };
                    },
                    processResults: function (data) {
                        var options = [];
                        if (data) {
                            $.each(data, function (index, text) {
                                options.push({id: text[0], text: text[1]});
                            });
                        }
                        return { results: options };
                    },
                    cache: true
                },
                language: (String(kando_data.language).indexOf('fa') === 0 ? "fa" : "en"),
                minimumInputLength: 3
            });
        });
    </script>
<?php endif; ?>

<script>
    jQuery(document).ready(function ($) {
        var selectedOrderId = <?php echo $order_id; ?>;
        $('.new-ticket-form-order-id').select2({
            ajax: {
                url: kando_data.ajaxurl,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { action: 'kando_search_orders', q: params.term };
                },
                processResults: function (data) {
                    return { results: data };
                },
                cache: true
            },
            language: "fa",
            minimumInputLength: 1,
            placeholder: '<?php _e("enter order id", SAMYAR_TEXT_DOMAIN); ?>',
            allowClear: true,
        });

        if (selectedOrderId) {
            $('.new-ticket-form-order-id').val(selectedOrderId).trigger('change');
        }
    });
</script>