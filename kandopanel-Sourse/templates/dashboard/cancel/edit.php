<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// نابودی ۵ کوئری ORM و get_user_by، جایگزینی با واکشی مستقیم $wpdb
// ======================================================================

global $wpdb;

// 1. امن‌سازی ورودی
$cancel_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 2. واکشی رکورد لغو سفارش با کوئری بومی
$cancel_table = $wpdb->prefix . 'samyar_order_cancel';
$order = $wpdb->get_row(
	$wpdb->prepare(
		"SELECT id, order_id, api_order_id, uid, service_id, api_provider_id, status FROM {$cancel_table} WHERE id = %d",
		$cancel_id
	)
);

if ( $order ):
	// 3. واکشی مستقیم مقادیر مورد نیاز (جایگزین ۴ متد find و get_user_by)
	// این کار از ساخت آبجکت‌های حجیم در RAM جلوگیری کرده و فقط رشته‌ها را برمی‌گرداند
	$user_email = $wpdb->get_var( $wpdb->prepare( "SELECT user_email FROM {$wpdb->prefix}users WHERE ID = %d", $order->uid ) );
	$service_name = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->prefix}samyar_services WHERE id = %d", $order->service_id ) );
	$provider_name = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->prefix}samyar_api_provider WHERE id = %d", $order->api_provider_id ) );
	$order_link = $wpdb->get_var( $wpdb->prepare( "SELECT link FROM {$wpdb->prefix}samyar_orders WHERE id = %d", $order->order_id ) );

	// 4. کش کردن آرایه وضعیت‌ها
	$order_status_array = cancel_order_status_array();
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-5 float-left">
            <div class="new-ticket-help">
                <img src="<?php echo SAMYAR_DIR_IMG ?>/new-ticket-help.webp"/>
                <ul>
                    <li><?php _e("You can read the tips related to this part here", SAMYAR_TEXT_DOMAIN); ?></li>

                </ul>
            </div>
        </div>
        <div class="column kt-col-xs-12 kt-col-md-7 float-left">
            <div class="new-api-form-outer">
                <h4 class="new-ticket-title"><?php _e('Edit Refill Order', SAMYAR_TEXT_DOMAIN) ?></h4>
                <span class="new-ticket-text"><?php _e('Enter the information and click on submit', SAMYAR_TEXT_DOMAIN); ?></span>
                <form method="POST" class="samyar-form update-order-cancel-form">
                    <input type="hidden" name="action" value="samyar_cancel_order_edit">
                    <input type="hidden" name="id" value="<?php echo esc_attr( $order->id ) ?>">
                    <div class="new-api-provider-form-errors"></div>
                    <div class="samyar-form-loading"></div>
                    <div class="clearfix">
                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-6">
                                <label><?php _e('Order ID', SAMYAR_TEXT_DOMAIN); ?></label>
                                <input type="text" disabled value="<?php echo esc_attr( $order->order_id ) ?>" placeholder="<?php _e('Order ID', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                            <div class="column kt-col-xs-12 kt-col-md-6">
                                <label><?php _e('API Order ID', SAMYAR_TEXT_DOMAIN); ?></label>
                                <input type="text" disabled value="<?php echo esc_attr( $order->api_order_id ) ?>" placeholder="<?php _e('API Order ID', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                        </div>
                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-12">
                                <label><?php _e('User', SAMYAR_TEXT_DOMAIN); ?></label>
                                <input type="text" disabled value="<?php echo esc_attr( $user_email ?: '' ); ?>" placeholder="<?php _e('Email', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                            <div class="column kt-col-xs-12 kt-col-md-12">
                                <label><?php _e('Service', SAMYAR_TEXT_DOMAIN); ?></label>
                                <input type="text" disabled value="<?php echo esc_attr( $service_name ?: '' ); ?>" placeholder="<?php _e('Service', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                            <div class="column kt-col-xs-12 kt-col-md-12">
                                <label><?php _e('Provider', SAMYAR_TEXT_DOMAIN); ?></label>
                                <input type="text" disabled value="<?php echo esc_attr( $provider_name ?: '' ); ?>" placeholder="<?php _e('Provider', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                        </div>

                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-4">
                                <label><?php _e('Status', SAMYAR_TEXT_DOMAIN); ?></label>
                                <select name="status" class="form-control square">
									<?php
									if ( ! empty( $order_status_array ) ) {
										foreach ( $order_status_array as $status ) {
											?>
                                            <option value="<?= $status ?>" <?= ( $order->status && $status === $order->status ) ? 'selected' : '' ?> ><?= samyar_order_status_title( $status ) ?></option>
										<?php }
									} ?>
                                </select>


                            </div>
                        </div>
                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-12">
                                <label><?php _e('Link', SAMYAR_TEXT_DOMAIN); ?></label>
                                <input type="text" dir="ltr" disabled name="link" value="<?php echo esc_attr( $order_link ?: '' ); ?>" placeholder="<?php _e('Link', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                        </div>
                        <input type="submit" class="button button-green new-ticket-form-submit" value="<?php _e('Update', SAMYAR_TEXT_DOMAIN); ?>"/>
                    </div>
                </form>
            </div>
        </div>

    </div>
<?php
endif;