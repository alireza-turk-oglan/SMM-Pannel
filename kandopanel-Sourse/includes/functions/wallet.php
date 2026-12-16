<?php

use kandopanel\databaseManager;
use kandopanel\currencyController;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;
use samyar\apiLoggerController;
use samyar\Attach;
use samyar\Cancel;
use samyar\Category;
use samyar\Ifile;
use samyar\notificationController;
use samyar\Ometa;
use samyar\Order;
use samyar\orderController;
use samyar\Payment;
use samyar\priceController;
use samyar\Provider;
use samyar\cronController;
use samyar\Refill;
use samyar\Service;
use samyar\Smeta;
use samyar\Ticket;
use samyar\Umeta;
use samyar\walletController;

/**
 * Display user wallet details page
 */
function samyar_wallet_page() {
	$option = 'per_page';
	$args   = array(
		'label'   => 'Number of items per page:',
		'default' => 15,
		'option'  => 'users_per_page'
	);
	add_screen_option( $option, $args );
	include_once( SAMYAR_PATH . '/includes/admin/class-woo-wallet-balance-details.php' );
	$balance_details_table = new Samyar_Wallet_Balance_Details();
	?>
    <div class="wrap">
        <h2><?php _e( 'Users wallet details', SAMYAR_TEXT_DOMAIN ); ?></h2>
		<?php do_action( 'samyar_wallet_before_balance_details_table' ); ?>
		<?php $balance_details_table->views(); ?>
        <form id="posts-filter" method="post">
			<?php $balance_details_table->prepare_items(); ?>
			<?php $balance_details_table->search_box( __( 'Search Users', SAMYAR_TEXT_DOMAIN ), 'search_id' ); ?>
			<?php $balance_details_table->display(); ?>
        </form>
        <script type="text/javascript">
            jQuery(function ($) {
                $('#search-submit').on('click', function (event) {
                    event.preventDefault();
                    var search = $('#search_id-search-input').val();
                    var url = new URL(window.location.href);
                    url.searchParams.set('s', search);
                    window.location.href = url;
                });
            });
        </script>
        <div id="ajax-response"></div>
        <br class="clear"/>
    </div>
	<?php
}

/**
 * Admin add wallet balance form
 */
function samyar_add_balance_to_user_wallet() {
	$wallet   = walletController::getInstance();
	$user_id  = filter_input( INPUT_GET, 'user_id' );
	$currency = apply_filters( 'samyar_wallet_user_currency', '', $user_id );
	$user     = new WP_User( $user_id );
	?>
    <div class="wrap">
		<?php settings_errors(); ?>
        <h2><?php echo sprintf( __( 'Adjust Balance: %1$s (%2$s)', SAMYAR_TEXT_DOMAIN ), $user->display_name, $user->user_email ); ?>
            <a style="text-decoration: none;"
               href="<?php echo add_query_arg( array( 'page' => "samyar-wallet" ), admin_url( 'admin.php' ) ); ?>"><span
                        class="dashicons dashicons-editor-break" style="vertical-align: middle;"></span></a></h2>
        <p>
			<?php
			_e( 'Current wallet balance: ', SAMYAR_TEXT_DOMAIN );
			echo $wallet->getUserCredit( $user_id, true )['price_formatted'];
			$locked_formatted = $wallet->get_locked_credit_formatted( (int) $user_id );
			if ( $locked_formatted !== '' ) {
				echo ' ' . sprintf(
					/* translators: %s: amount locked for in-app (market) purchases */
					esc_html__( '(of which %s is locked for in-app purchases)', SAMYAR_TEXT_DOMAIN ),
					esc_html( $locked_formatted )
				);
			}
			?>
        </p>
        <form id="posts-filter" method="post">
            <table class="form-table">
                <tbody>
                <tr>
                    <th scope="row">
                        <label for="balance_amount">
							<?php echo __( 'Amount', SAMYAR_TEXT_DOMAIN ) . ' ( ' . get_option( 'site_currency', 'IRT' ) . ' )'; ?>
                        </label>
                    </th>
                    <td>
                        <input type="number" step="any" name="balance_amount" class="regular-text"/>
                        <p class="description"><?php _e( 'Enter Amount', SAMYAR_TEXT_DOMAIN ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="payment_type"><?php _e( 'Type', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
						<?php $payment_types = apply_filters( 'samyar_wallet_adjust_balance_payment_type', array(
							'increase-credit' => __( 'Credit', SAMYAR_TEXT_DOMAIN ),
							'decrease-credit' => __( 'Debit', SAMYAR_TEXT_DOMAIN ),
							'set-credit'      => __( 'set credit', SAMYAR_TEXT_DOMAIN )
						) ); ?>
                        <select class="regular-text" name="payment_type" id="payment_type">
							<?php foreach ( $payment_types as $key => $value ) : ?>
                                <option value="<?php echo $key ?>"><?php echo $value; ?></option>
							<?php endforeach; ?>
                        </select>
                        <p class="description"><?php _e( 'Select payment type', SAMYAR_TEXT_DOMAIN ); ?></p>
                    </td>
                </tr>
				<?php do_action( 'samyar_wallet_after_payment_type_field' ) ?>
                <tr>
                    <th scope="row"><label
                                for="payment_description"><?php _e( 'Description', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <textarea name="payment_description" class="regular-text"></textarea>
                        <p class="description"><?php _e( 'Enter Description', SAMYAR_TEXT_DOMAIN ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="admin_password"><?php _e( 'Password', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="password" name="admin_password" class="regular-text"/>
                        <p class="description"><?php _e( 'Please enter your password.', SAMYAR_TEXT_DOMAIN ); ?></p>
                    </td>
                </tr>
                </tbody>
            </table>
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>"/>
			<?php wp_nonce_field( 'samyarwallet-admin-adjust-balance', 'samyarwallet-admin-adjust-balance' ); ?>
			<?php submit_button(); ?>
        </form>
        <div id="ajax-response"></div>
        <br class="clear"/>
    </div>
	<?php

// این متد داخل بخش samyar_add_balance_to_user_wallet بهینه‌سازی شده است (بخش POST)
	if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['samyarwallet-admin-adjust-balance'] ) && wp_verify_nonce( $_POST['samyarwallet-admin-adjust-balance'], 'samyarwallet-admin-adjust-balance' ) ) {
		global $wpdb;
		$wallet         = walletController::getInstance();
		$message        = '';
        $user_id        = absint( $_POST['user_id'] ?? 0 );
        $amount         = $_POST['balance_amount'] ?? '';
        $payment_type   = sanitize_text_field( $_POST['payment_type'] ?? '' );
        $description    = sanitize_text_field( $_POST['payment_description'] ?? '' );
        $admin_password = sanitize_text_field( $_POST['admin_password'] ?? '' );

		$current_user = wp_get_current_user();
		if ( ! wp_check_password( $admin_password, $current_user->user_pass, $current_user->ID ) ) {
			?>
            <div class="error notice">
                <p><?php _e( 'The password is incorrect.', SAMYAR_TEXT_DOMAIN ); ?></p>
            </div>
			<?php
			exit();
		}

		if (
			$user_id &&
			(
				( $payment_type === 'set-credit' && ( $amount !== null && $amount !== '' && is_numeric( $amount ) ) ) ||
				( $payment_type !== 'set-credit' && ! empty( $amount ) && is_numeric( $amount ) && (float) $amount > 0 )
			)
		) {
			global $wpdb;

			$wpdb->query( 'START TRANSACTION' );

			try {
				$order_type_note  = '';
				$note_for_payment = $description;
				$numeric_amount = (float) $amount;

				$wallet->payment(
					$numeric_amount,
					(int) $user_id,
					$payment_type,
					$order_type_note,
					null,
					$note_for_payment
				);

				// ★ قوانین خط قرمز: COMMIT دیتابیس قبل از درخواست‌های شبکه (ارسال پیامک)
				// این کار از ایجاد Deadlock در دیتابیس در صورت کُندی API سامانه پیامکی جلوگیری می‌کند
				$wpdb->query( 'COMMIT' );

				try {
					$notification = notificationController::getInstance();
					$notification->set_send_by( [ 'email', 'sms' ] );
					$notification->set_info( [
						'admin_id'     => get_current_user_id(),
						'user_id'      => $user_id,
						'payment_type' => $payment_type,
						'amount'       => $numeric_amount
					] );
					$notification->set_type( 'change-credit-in-admin' );
					$notification->send();
				} catch ( Exception $e ) {
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( 'خطا در ارسال پیامک/ایمیل تغییر اعتبار در پیشخوان وردپرس: ' . $e->getMessage() );
					}
				}

				?>
                <div class="updated notice">
                    <p><?php _e( 'Operation completed successfully.', SAMYAR_TEXT_DOMAIN ); ?></p>
                </div>
				<?php

			} catch ( RuntimeException $e ) {
				$wpdb->query( 'ROLLBACK' );

				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'خطا در مدیریت اعتبار توسط ادمین: ' . $e->getMessage() );
				}

				?>
                <div class="error notice">
                    <p><?= esc_html__( 'Error: ', SAMYAR_TEXT_DOMAIN ) . esc_html( $e->getMessage() ) ?></p>
                </div>
				<?php

			} catch ( Exception $e ) {
				$wpdb->query( 'ROLLBACK' );
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'خطای غیرمنتظره در مدیریت اعتبار: ' . $e->getMessage() );
				}
				?>
                <div class="error notice">
                    <p><?= esc_html__( 'An unexpected error occurred: ', SAMYAR_TEXT_DOMAIN ) . esc_html( $e->getMessage() ) ?></p>
                </div>
				<?php
			}

		} else {
			?>
            <div class="error notice">
                <p><?= __( 'Please enter the user ID and amount correctly.', SAMYAR_TEXT_DOMAIN ) ?></p>
            </div>
			<?php
		}
	}

}

/**
 * Display transaction details page
 */
function samyar_transaction_details_page() {
	$wallet = walletController::getInstance();
	$option = 'per_page';
	$args   = array(
		'label'   => 'Number of items per page:',
		'default' => 10,
		'option'  => 'transactions_per_page'
	);
	add_screen_option( $option, $args );
	include_once( SAMYAR_PATH . '/includes/admin/class-woo-wallet-transaction-details.php' );
	$transaction_details_table = new Samyar_Wallet_Transaction_Details();
	$user_id                   = filter_input( INPUT_GET, 'user_id' );
	?>
    <div class="wrap">
        <h2><?php _e( 'Transaction details', SAMYAR_TEXT_DOMAIN ); ?> <a style="text-decoration: none;"
                                                                         href="<?php echo add_query_arg( array( 'page' => SAMYAR_TEXT_DOMAIN ), admin_url( 'admin.php' ) ); ?>"><span
                        class="dashicons dashicons-editor-break" style="vertical-align: middle;"></span></a></h2>
        <p><?php _e( 'Current wallet balance: ', SAMYAR_TEXT_DOMAIN );
			echo $wallet->getUserCredit( $user_id, true )['price_formatted'];
			$locked_formatted = $wallet->get_locked_credit_formatted( (int) $user_id );
			if ( $locked_formatted !== '' ) {
				echo ' ' . sprintf(
					/* translators: %s: amount locked for in-app (market) purchases */
					esc_html__( '(of which %s is locked for in-app purchases)', SAMYAR_TEXT_DOMAIN ),
					esc_html( $locked_formatted )
				);
			} ?></p>
		<?php do_action( 'before_samyar_wallet_transaction_details_page', $user_id ); ?>
        <form id="posts-filter" method="get">
			<?php
			$transaction_details_table->prepare_items();
			$transaction_details_table->display();
			?>
        </form>
        <div id="ajax-response"></div>
        <br class="clear"/>
    </div>
	<?php
}