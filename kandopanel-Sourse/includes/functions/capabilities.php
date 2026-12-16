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


function kando_is_normal_user() {
	return ! samyar_is_admin() && ! kando_is_supporter();
}

//فردی با این مجوزها می تونه به منوهای مدیریتی دسترسی داشته بشاه
// اگر مدیر کل بود
// توابع مدیریت دسترسی با کش استاتیک برای جلوگیری از فشار شدید به دیتابیس
function samyar_is_admin(): bool {
	static $is_admin = null;
	if ($is_admin !== null) return $is_admin;
	if ( ! is_user_logged_in() ) return $is_admin = false;
	return $is_admin = current_user_can( 'administrator' );
}


function kando_is_supporter(): bool {
	static $is_supporter = null;
	if ($is_supporter !== null) return $is_supporter;
	if ( ! is_user_logged_in() ) return $is_supporter = false;
	return $is_supporter = (bool) get_user_meta( get_current_user_id(), 'user_is_supporter', true );
}

function kando_user_can( $access_key ): bool {
	static $access_cache = [];
	if (isset($access_cache[$access_key])) return $access_cache[$access_key];

	if ( samyar_is_admin() ) {
		return $access_cache[$access_key] = true;
	}
	if ( kando_is_supporter() && current_user_can( $access_key ) ) {
		return $access_cache[$access_key] = true;
	}
	return $access_cache[$access_key] = false;
}

function add_supporter_user_capabilities_field( $user ) {

	if ( ! current_user_can( 'edit_user', $user->ID ) ) {
		return false;
	}
	if ( samyar_is_admin() ) {
		?>
        <table class="form-table">
            <tr>
                <script type="text/javascript">
                    jQuery(document).ready(function () {
                        jQuery(document).on("change", "#user_is_supporter", function () {
                            if (jQuery(this).is(':checked')) {
                                jQuery('.supporter-capabilities-box').show();
                            } else {
                                jQuery('.supporter-capabilities-box').hide();
                            }
                        });
                    });
                </script>
                <th><label for="user_is_supporter"><?php _e( 'Grant Support Access', SAMYAR_TEXT_DOMAIN ); ?></label>
                </th>
                <td>
					<?php $user_is_supporter = get_the_author_meta( 'user_is_supporter', $user->ID ); ?>
                    <label for="user_is_supporter">
                        <input name="user_is_supporter" type="hidden" value="0">
                        <input name="user_is_supporter" type="checkbox" id="user_is_supporter"
                               value="1" <?php if ( $user_is_supporter === "1" ): ?> checked="checked" <?php endif; ?>>
						<?php _e( 'Enable Support Access', SAMYAR_TEXT_DOMAIN ); ?>
                    </label>
                    <br>
                </td>
            </tr>
        </table>
        <div class="supporter-capabilities-box"
		     <?php if ( empty( $user_is_supporter ) ): ?>style="display: none"<?php endif; ?>>

            <h4><?php _e( 'Ticket Section Permissions', SAMYAR_TEXT_DOMAIN ); ?></h4>
            <table class="form-table">
                <tr>
                    <th>
                        <label for="send_ticket_to_user"><?php _e( 'Send Ticket to User', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="send_ticket_to_user" id="send_ticket_to_user"
                               value="1" <?php checked( 1, user_can( $user->ID, 'send_ticket_to_user' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to send tickets to customers', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="show_user_tickets"><?php _e( 'View User Tickets', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_user_tickets" id="show_user_tickets"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_user_tickets' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view customer tickets', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="answer_tickets"><?php _e( 'answer User Tickets', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="answer_tickets" id="answer_tickets"
                               value="1" <?php checked( 1, user_can( $user->ID, 'answer_tickets' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to answer customer tickets', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="delete_user_ticket"><?php _e( 'Delete User Tickets', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="delete_user_ticket" id="delete_user_ticket"
                               value="1" <?php checked( 1, user_can( $user->ID, 'delete_user_ticket' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to delete customer tickets', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="show_user_info_ticket"><?php _e( 'View User Info', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_user_info_ticket" id="show_user_info_ticket"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_user_info_ticket' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view user information (email and phone number)', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="delete_update_ticket_message"><?php _e( 'Delete/Edit Ticket Messages', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="delete_update_ticket_message" id="delete_update_ticket_message"
                               value="1" <?php checked( 1, user_can( $user->ID, 'delete_update_ticket_message' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to delete or edit user messages in tickets', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="approve_cart_to_cart_ticket"><?php _e( 'Approve Card-to-Card Payment', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="approve_cart_to_cart_ticket" id="approve_cart_to_cart_ticket"
                               value="1" <?php checked( 1, user_can( $user->ID, 'approve_cart_to_cart_ticket' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to approve card-to-card payments (Note: Approving card-to-card details will charge the user\'s account with the specified amount)', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
            </table>

            <h4><?php _e( 'Provider Section Permissions', SAMYAR_TEXT_DOMAIN ); ?></h4>
            <table class="form-table">
                <tr>
                    <th><label for="show_providers"><?php _e( 'View Providers', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="show_providers" id="show_providers"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_providers' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view the list of providers', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="add_provider"><?php _e( 'Add Provider', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="add_provider" id="add_provider"
                               value="1" <?php checked( 1, user_can( $user->ID, 'add_provider' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to add a new provider', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="edit_provider"><?php _e( 'Edit Provider', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="edit_provider" id="edit_provider"
                               value="1" <?php checked( 1, user_can( $user->ID, 'edit_provider' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to edit a provider', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="update_provider_balance"><?php _e( 'Update Provider Balance', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="update_provider_balance" id="update_provider_balance"
                               value="1" <?php checked( 1, user_can( $user->ID, 'update_provider_balance' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to update the provider balance', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="update_provider_sync"><?php _e( 'Sync Provider Services', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="update_provider_sync" id="update_provider_sync"
                               value="1" <?php checked( 1, user_can( $user->ID, 'update_provider_sync' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to synchronize provider services', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="update_provider_services"><?php _e( 'View Provider Services List', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="update_provider_services" id="update_provider_services"
                               value="1" <?php checked( 1, user_can( $user->ID, 'update_provider_services' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view the list of provider services', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="delete_provider"><?php _e( 'Delete Provider', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="delete_provider" id="delete_provider"
                               value="1" <?php checked( 1, user_can( $user->ID, 'delete_provider' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to delete a provider', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="update_provider_status"><?php _e( 'Change Provider Status', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="update_provider_status" id="update_provider_status"
                               value="1" <?php checked( 1, user_can( $user->ID, 'update_provider_status' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to activate/deactivate and change the automatic synchronization status of the provider', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
            </table>

            <h4><?php _e( 'Services Section Permissions', SAMYAR_TEXT_DOMAIN ); ?></h4>
            <table class="form-table">
                <tr>
                    <th><label for="add_service"><?php _e( 'Add Service', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="add_service" id="add_service"
                               value="1" <?php checked( 1, user_can( $user->ID, 'add_service' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to add a new service', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="edit_service"><?php _e( 'Edit Service', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="edit_service" id="edit_service"
                               value="1" <?php checked( 1, user_can( $user->ID, 'edit_service' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to edit a service', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="delete_service"><?php _e( 'Delete Service', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="delete_service" id="delete_service"
                               value="1" <?php checked( 1, user_can( $user->ID, 'delete_service' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to delete a service', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="show_service_log"><?php _e( 'View Service Logs', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_service_log" id="show_service_log"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_service_log' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view service logs', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="show_original_price"><?php _e( 'View Original Price', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_original_price" id="show_original_price"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_original_price' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view the original price of services', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="show_service_type"><?php _e( 'View Service Type', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_service_type" id="show_service_type"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_service_type' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view the service type (API or website link)', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
            </table>

            <h4><?php _e( 'Orders Section Permissions', SAMYAR_TEXT_DOMAIN ); ?></h4>
            <table class="form-table">
                <tr>
                    <th>
                        <label for="show_order_provider_info"><?php _e( 'View Provider and Sender Info', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_order_provider_info" id="show_order_provider_info"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_order_provider_info' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view provider name, sender site URL, gift amount, and user message', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="show_order_profit"><?php _e( 'View Profit and Cost', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_order_profit" id="show_order_profit"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_order_profit' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view cost and profit of orders', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="show_order_user_info"><?php _e( 'View User Info in Orders', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_order_user_info" id="show_order_user_info"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_order_user_info' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view order submitter user information', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="show_order_provider_id"><?php _e( 'View Provider ID and Response', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_order_provider_id" id="show_order_provider_id"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_order_provider_id' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view provider ID and response', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="edit_order"><?php _e( 'Edit Order', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="edit_order" id="edit_order"
                               value="1" <?php checked( 1, user_can( $user->ID, 'edit_order' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to edit orders', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="delete_order"><?php _e( 'Delete Order', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="delete_order" id="delete_order"
                               value="1" <?php checked( 1, user_can( $user->ID, 'delete_order' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to delete orders', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="show_order_approve"><?php _e( 'Approve Pending Orders, Resend, Review', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_order_approve" id="show_order_approve"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_order_approve' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to approve pending orders, review orders from providers, and resend them', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
            </table>

            <h4><?php _e( 'Payments Section Permissions', SAMYAR_TEXT_DOMAIN ); ?></h4>
            <table class="form-table">
                <tr>
                    <th>
                        <label for="show_payment_filter"><?php _e( 'View Payment Filters', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_payment_filter" id="show_payment_filter"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_payment_filter' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to filter payments', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="edit_payment"><?php _e( 'Edit Transactions', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="edit_payment" id="edit_payment"
                               value="1" <?php checked( 1, user_can( $user->ID, 'edit_payment' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to edit transactions', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="show_package_payments"><?php _e( 'View Package Payments', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="show_package_payments" id="show_package_payments"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_package_payments' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view the payments of all package orders', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
            </table>

            <h4><?php _e( 'Other Permissions', SAMYAR_TEXT_DOMAIN ); ?></h4>
            <table class="form-table">
                <tr>
                    <th><label for="show_brands"><?php _e( 'Manage Brands', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="show_brands" id="show_brands"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_brands' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view, delete, and add brands', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="show_categories"><?php _e( 'View Categories', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="show_categories" id="show_categories"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_categories' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view, delete, and add categories', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="show_notifications"><?php _e( 'Notifications', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <input type="checkbox" name="show_notifications" id="show_notifications"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_notifications' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to view, delete, and add notifications', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="show_bulk_update_price"><?php _e( 'Bulk Price Update', SAMYAR_TEXT_DOMAIN ); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="show_bulk_update_price" id="show_bulk_update_price"
                               value="1" <?php checked( 1, user_can( $user->ID, 'show_bulk_update_price' ) ); ?> />
                        <span class="description"><?php _e( 'Ability to update prices in bulk', SAMYAR_TEXT_DOMAIN ); ?></span>
                    </td>
                </tr>
            </table>
        </div>
		<?php
	}
}

function save_supporter_user_capabilities_field( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return false;
	}
	if ( samyar_is_admin() ) {

		if ( isset( $_POST['user_is_supporter'] ) ) {
			update_user_meta( $user_id, 'user_is_supporter', '1' === sanitize_text_field( wp_unslash( $_POST['user_is_supporter'] ) ) ? '1' : '0' );
		}


		// ارسال تیکت به کاربر
		$send_ticket_to_user = isset( $_POST['send_ticket_to_user'] ) ? 1 : 0;

		$user = new WP_User( $user_id );

		if ( $send_ticket_to_user ) {
			$user->add_cap( 'send_ticket_to_user' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'send_ticket_to_user' ); // حذف قابلیت
		}


		// مشاهده تیکت های کاربر
		$show_user_tickets = isset( $_POST['show_user_tickets'] ) ? 1 : 0;

		if ( $show_user_tickets ) {
			$user->add_cap( 'show_user_tickets' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_user_tickets' ); // حذف قابلیت
		}

        // مشاهده تیکت های کاربر
        $answer_tickets = isset( $_POST['answer_tickets'] ) ? 1 : 0;

        if ( $answer_tickets ) {
            $user->add_cap( 'answer_tickets' ); // افزودن قابلیت
        } else {
            $user->remove_cap( 'answer_tickets' ); // حذف قابلیت
        }


		// امکان حذف تیکت
		$delete_user_ticket = isset( $_POST['delete_user_ticket'] ) ? 1 : 0;

		if ( $delete_user_ticket ) {
			$user->add_cap( 'delete_user_ticket' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'delete_user_ticket' ); // حذف قابلیت
		}


		// امکان مشاهده اطلاعات کاربر
		$show_user_info_ticket = isset( $_POST['show_user_info_ticket'] ) ? 1 : 0;

		if ( $show_user_info_ticket ) {
			$user->add_cap( 'show_user_info_ticket' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_user_info_ticket' ); // حذف قابلیت
		}

		// حذف و ویرایش پیام
		$delete_update_ticket_message = isset( $_POST['delete_update_ticket_message'] ) ? 1 : 0;

		if ( $delete_update_ticket_message ) {
			$user->add_cap( 'delete_update_ticket_message' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'delete_update_ticket_message' ); // حذف قابلیت
		}

		// حذف و ویرایش پیام
		$approve_cart_to_cart_ticket = isset( $_POST['approve_cart_to_cart_ticket'] ) ? 1 : 0;

		if ( $approve_cart_to_cart_ticket ) {
			$user->add_cap( 'approve_cart_to_cart_ticket' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'approve_cart_to_cart_ticket' ); // حذف قابلیت
		}


		// مشاهده برندها
		$show_brands = isset( $_POST['show_brands'] ) ? 1 : 0;

		if ( $show_brands ) {
			$user->add_cap( 'show_brands' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_brands' ); // حذف قابلیت
		}


		// مشاهده دسته ها
		$show_categories = isset( $_POST['show_categories'] ) ? 1 : 0;

		if ( $show_categories ) {
			$user->add_cap( 'show_categories' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_categories' ); // حذف قابلیت
		}


		// مدیریت اطلاعیه ها
		$show_notifications = isset( $_POST['show_notifications'] ) ? 1 : 0;

		if ( $show_notifications ) {
			$user->add_cap( 'show_notifications' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_notifications' ); // حذف قابلیت
		}


		// بروزرسانی قیمت ها به صورت همگانی
		$show_bulk_update_price = isset( $_POST['show_bulk_update_price'] ) ? 1 : 0;

		if ( $show_bulk_update_price ) {
			$user->add_cap( 'show_bulk_update_price' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_bulk_update_price' ); // حذف قابلیت
		}


		//providers
		$show_providers = isset( $_POST['show_providers'] ) ? 1 : 0;

		if ( $show_providers ) {
			$user->add_cap( 'show_providers' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_providers' ); // حذف قابلیت
		}


		$add_provider = isset( $_POST['add_provider'] ) ? 1 : 0;

		if ( $add_provider ) {
			$user->add_cap( 'add_provider' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'add_provider' ); // حذف قابلیت
		}


		$edit_provider = isset( $_POST['edit_provider'] ) ? 1 : 0;

		if ( $edit_provider ) {
			$user->add_cap( 'edit_provider' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'edit_provider' ); // حذف قابلیت
		}

		$update_provider_balance = isset( $_POST['update_provider_balance'] ) ? 1 : 0;

		if ( $update_provider_balance ) {
			$user->add_cap( 'update_provider_balance' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'update_provider_balance' ); // حذف قابلیت
		}


		$update_provider_sync = isset( $_POST['update_provider_sync'] ) ? 1 : 0;

		if ( $update_provider_sync ) {
			$user->add_cap( 'update_provider_sync' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'update_provider_sync' ); // حذف قابلیت
		}


		$update_provider_services = isset( $_POST['update_provider_services'] ) ? 1 : 0;

		if ( $update_provider_services ) {
			$user->add_cap( 'update_provider_services' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'update_provider_services' ); // حذف قابلیت
		}


		$delete_provider = isset( $_POST['delete_provider'] ) ? 1 : 0;

		if ( $delete_provider ) {
			$user->add_cap( 'delete_provider' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'delete_provider' ); // حذف قابلیت
		}


		$update_provider_status = isset( $_POST['update_provider_status'] ) ? 1 : 0;

		if ( $update_provider_status ) {
			$user->add_cap( 'update_provider_status' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'update_provider_status' ); // حذف قابلیت
		}


		//services
		$add_service = isset( $_POST['add_service'] ) ? 1 : 0;

		if ( $add_service ) {
			$user->add_cap( 'add_service' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'add_service' ); // حذف قابلیت
		}


		$edit_service = isset( $_POST['edit_service'] ) ? 1 : 0;

		if ( $edit_service ) {
			$user->add_cap( 'edit_service' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'edit_service' ); // حذف قابلیت
		}

		$delete_service = isset( $_POST['delete_service'] ) ? 1 : 0;

		if ( $delete_service ) {
			$user->add_cap( 'delete_service' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'delete_service' ); // حذف قابلیت
		}

		$show_service_log = isset( $_POST['show_service_log'] ) ? 1 : 0;

		if ( $show_service_log ) {
			$user->add_cap( 'show_service_log' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_service_log' ); // حذف قابلیت
		}


		$show_original_price = isset( $_POST['show_original_price'] ) ? 1 : 0;

		if ( $show_original_price ) {
			$user->add_cap( 'show_original_price' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_original_price' ); // حذف قابلیت
		}

		$show_service_type = isset( $_POST['show_service_type'] ) ? 1 : 0;

		if ( $show_service_type ) {
			$user->add_cap( 'show_service_type' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_service_type' ); // حذف قابلیت
		}


		//orders
		$show_order_provider_info = isset( $_POST['show_order_provider_info'] ) ? 1 : 0;

		if ( $show_order_provider_info ) {
			$user->add_cap( 'show_order_provider_info' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_order_provider_info' ); // حذف قابلیت
		}

		// مشاهده سود و هزینه
		$show_order_profit = isset( $_POST['show_order_profit'] ) ? 1 : 0;
		if ( $show_order_profit ) {
			$user->add_cap( 'show_order_profit' );
		} else {
			$user->remove_cap( 'show_order_profit' );
		}

		$show_order_user_info = isset( $_POST['show_order_user_info'] ) ? 1 : 0;

		if ( $show_order_user_info ) {
			$user->add_cap( 'show_order_user_info' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_order_user_info' ); // حذف قابلیت
		}


		$show_order_provider_id = isset( $_POST['show_order_provider_id'] ) ? 1 : 0;

		if ( $show_order_provider_id ) {
			$user->add_cap( 'show_order_provider_id' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_order_provider_id' ); // حذف قابلیت
		}

		//edit_order
		$edit_order = isset( $_POST['edit_order'] ) ? 1 : 0;

		if ( $edit_order ) {
			$user->add_cap( 'edit_order' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'edit_order' ); // حذف قابلیت
		}


		//delete_order
		$delete_order = isset( $_POST['delete_order'] ) ? 1 : 0;

		if ( $delete_order ) {
			$user->add_cap( 'delete_order' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'delete_order' ); // حذف قابلیت
		}


		//show_order_approve
		$show_order_approve = isset( $_POST['show_order_approve'] ) ? 1 : 0;

		if ( $show_order_approve ) {
			$user->add_cap( 'show_order_approve' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_order_approve' ); // حذف قابلیت
		}


		//show_payment_filter
		$show_payment_filter = isset( $_POST['show_payment_filter'] ) ? 1 : 0;

		if ( $show_payment_filter ) {
			$user->add_cap( 'show_payment_filter' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'show_payment_filter' ); // حذف قابلیت
		}

		//edit_payment
		$edit_payment = isset( $_POST['edit_payment'] ) ? 1 : 0;

		if ( $edit_payment ) {
			$user->add_cap( 'edit_payment' ); // افزودن قابلیت
		} else {
			$user->remove_cap( 'edit_payment' ); // حذف قابلیت
		}

        //show_package_payments
        $show_package_payments = isset( $_POST['show_package_payments'] ) ? 1 : 0;

        if ( $show_package_payments ) {
            $user->add_cap( 'show_package_payments' ); // افزودن قابلیت
        } else {
            $user->remove_cap( 'show_package_payments' ); // حذف قابلیت
        }
	}
}


/*
 * آیا این کاربر نماینده هست یا نه
 */
function kando_user_is_representation() {
	if ( ! is_user_logged_in() ) {//اگر کاربر وارد نشده بود
		return false;
	}

	$giving_representation = get_the_author_meta( 'giving_representation', get_current_user_id() );//آیا اصلا نمایندگی بهش داده شده
	if ( $giving_representation === "1" ) {
		return true;
	}
}


//واس اینکه تو تیکت نشون بده این کاربر مدیر هست یا نه
function samyar_user_is_admin( $user_id ) {
	if ( user_can( $user_id, 'manage_options' ) ) {
		return true;
	} else {
		return false;
	}
}


/**
 * Register our sidebars and widgetized areas.
 *
 */
function samyar_widgets_init() {
	register_sidebar( array(
		'name'          => __( 'Footer', SAMYAR_TEXT_DOMAIN ),
		'id'            => 'footer_1',
		'before_widget' => '<div>',
		'after_widget'  => '</div>',
		'before_title'  => '<h2 class="footer-title">',
		'after_title'   => '</h2>',
	) );

	register_sidebar( array(
		'name'          => __( 'Footer 2', SAMYAR_TEXT_DOMAIN ),
		'id'            => 'footer_2',
		'before_widget' => '<div>',
		'after_widget'  => '</div>',
		'before_title'  => '<h3 class="footer-title">',
		'after_title'   => '</h3>',
	) );
}
function admin_bar_menu() {

	if ( class_exists( '\kandopanel\Dezhban_SDK' ) && \kandopanel\Dezhban_SDK::is_active() ) {
			global $wp_admin_bar;
			$pages = [
				[
					'slug'       => 'samyar-settings',
					'page_title' => __( 'settings', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'page'
				],
				[
					'slug'       => 'samyar-wallet',
					'page_title' => __( 'wallet', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'page'
				],
				[
					'slug'       => 'kando_coupon',
					'page_title' => __( 'coupons', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'post-type'
				],
				[
					'slug'       => 'kando_currency',
					'page_title' => __( 'Currencies', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'post-type'
				],
				[
					'slug'       => 'kando-reports',
					'page_title' => __( 'report', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'page'
				],
				[
					'slug'       => 'kando-cron-reports',
					'page_title' => __( 'cron reports', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'page'
				],
				[
					'slug'       => 'kando-menu-settings',
					'page_title' => __( 'Menu Settings', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'page'
				],
				[
					'slug'       => 'kandopanel-price-convertor',
					'page_title' => __( 'Price Settings', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'page'
				],
				[
					'slug'       => 'kando-notification-queue',
					'page_title' => __( 'Notification queue', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'page'
				],
				[
					'slug'       => 'kando-db-manager',
					'page_title' => __( 'Database Manager', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'page'
				],
				[
					'slug'       => 'samyar-settings#info',
					'page_title' => __( 'Kandopanel Plugins', SAMYAR_TEXT_DOMAIN ),
					'type'       => 'page'
				]

			];//لینک منوهایی که میشه بزاریم برای منوی تنظیمات کندو پنل در ادمین بار
			//
			//if ( !method_exists($et_admin_page, 'get_menu_items') ) return false;
			if ( ! current_user_can( 'manage_options' ) || ! apply_filters( 'samyar_admin_bar_menu', true ) ) {
				return false;
			}

			$parent = 'ae_menu';

			$wp_admin_bar->add_menu( array(
				'id'    => $parent,
				'title' => __( 'Kando Panel Settings', SAMYAR_TEXT_DOMAIN ),
				'href'  => admin_url( 'admin.php?page=samyar-settings' )
			) );

			foreach ( $pages as $key => $item ) {
				if ( $item['type'] === "post-type" ) {
					$page = array(
						'parent' => $parent,
						'id'     => $item['slug'],
						'title'  => $item['page_title'],
						'href'   => admin_url( '/edit.php?post_type=' . $item['slug'] )
					);
				} elseif ( $item['type'] === "page" ) {
					$page = array(
						'parent' => $parent,
						'id'     => $item['slug'],
						'title'  => $item['page_title'],
						'href'   => admin_url( '/admin.php?page=' . $item['slug'] )
					);
				}

				$wp_admin_bar->add_menu( $page );
			}
		}

}

/*
 * paginate
 * limit = 10;
    offset = (limit * pageNumber) - limit;
 */
/**
 * @param $total
 * @param $limit
 * @param $current
 */
function samyar_pagination( $total, $limit, $current ) {

	$pages = ceil( $total / $limit );//(تعداد در هر صفحه / تعداد کل)

	if ( $pages <= 1 ) {
		return;
	}

	$current     = max( 1, (int) ( $current ? $current : get_query_var( 'paged' ) ) );
	$pretty_base = '';

	if ( function_exists( 'kando_panel_pretty_urls_available' ) && kando_panel_pretty_urls_available() ) {
		$action = get_query_var( 'kando_action' );
		if ( '' === $action && isset( $_GET['action'] ) && is_string( $_GET['action'] ) ) {
			$action = sanitize_key( wp_unslash( $_GET['action'] ) );
		}

		$section = get_query_var( 'kando_section' );
		if ( '' === $section && isset( $_GET['section'] ) && is_string( $_GET['section'] ) ) {
			$section = sanitize_key( wp_unslash( $_GET['section'] ) );
		}

		$paths = kando_panel_route_paths();

		if ( is_string( $action ) && '' !== $action && 'dashboard' !== $action && isset( $paths[ $action ] ) ) {
			$extra = wp_unslash( $_GET );

			foreach ( [ 'action', 'section', 'id', 'paged', 'page_id', 'kando_action', 'kando_section', 'kando_id' ] as $key ) {
				unset( $extra[ $key ] );
			}

			$extra['paged'] = 999999999;
			$pretty_base    = str_replace( '999999999', '%#%', kando_panel_url( $action, $section, $extra ) );
		}
	}

	echo '<div class="pagination-holder blog-pagination">';

	if ( '' !== $pretty_base ) {
		// paginate_links() merges the current URL query into every link; keep the
		// filtered args already embedded in $pretty_base instead.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
		$stripped    = '' !== $request_uri && false !== strpos( $request_uri, '?' );

		if ( $stripped ) {
			$_SERVER['REQUEST_URI'] = explode( '?', $request_uri, 2 )[0];
		}

		echo paginate_links( array(
			'base'      => $pretty_base,
			'format'    => '',
			'current'   => $current,
			'total'     => $pages,
			'prev_text' => '<i class="far fa-angle-right"></i>',
			'next_text' => '<i class="far fa-angle-left"></i>',
		) );

		if ( $stripped ) {
			$_SERVER['REQUEST_URI'] = $request_uri;
		}
	} else {
		$big = 999999999; // need an unlikely integer
		echo paginate_links( array(
			'base'      => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
			'format'    => '?paged=%#%',
			'current'   => max( 1, ( $current ) ? $current : get_query_var( 'paged' ) ),
			'total'     => $pages,
			'prev_text' => '<i class="far fa-angle-right"></i>',
			'next_text' => '<i class="far fa-angle-left"></i>',
		) );
	}

	echo '</div>';
}


if ( ! function_exists( "samyar_order_status_title" ) ) {
	function samyar_order_status_title( $key ) {
		switch ( $key ) {
			case 'completed':
				return __( "Completed", SAMYAR_TEXT_DOMAIN );
				break;
			case 'processing':
				return __( "Processing", SAMYAR_TEXT_DOMAIN );
				break;
			case 'inprogress':
				return __( "In_progress", SAMYAR_TEXT_DOMAIN );
				break;
			case 'pending':
				return __( 'Pending', SAMYAR_TEXT_DOMAIN );
				break;
			case 'partial':
				return __( "Partial", SAMYAR_TEXT_DOMAIN );
				break;
			case 'canceled':
				return __( "Canceled", SAMYAR_TEXT_DOMAIN );
				break;

			case 'refunded':
				return __( "Refunded", SAMYAR_TEXT_DOMAIN );
				break;

			case 'active':
				return __( "Active", SAMYAR_TEXT_DOMAIN );
				break;

			case 'awaiting':
				return __( "Awaiting", SAMYAR_TEXT_DOMAIN );
				break;

			/*----------  subscriptions  ----------*/

			case 'Active':
				return __( "Active", SAMYAR_TEXT_DOMAIN );
				break;

			case 'Completed':
				return __( "Completed", SAMYAR_TEXT_DOMAIN );
				break;

			case 'Paused':
				return __( "Paused", SAMYAR_TEXT_DOMAIN );
				break;

			case 'Expired':
				return __( "Expired", SAMYAR_TEXT_DOMAIN );
				break;

			case 'Canceled':
				return __( "Canceled", SAMYAR_TEXT_DOMAIN );
				break;

			case 'fail':
				return __( "Fail", SAMYAR_TEXT_DOMAIN );
				break;

			case 'error':
				return __( "Error", SAMYAR_TEXT_DOMAIN );
				break;
			case 'awaiting_cancel':
				return __( "awaiting Cancel", SAMYAR_TEXT_DOMAIN );
				break;
			case 'awaiting_action':
				return __( "awaiting Action", SAMYAR_TEXT_DOMAIN );
				break;
			case 'rejected':
				return __( "Rejected", SAMYAR_TEXT_DOMAIN );
				break;
			case 'late_update_status':
				return __( "late update status", SAMYAR_TEXT_DOMAIN );
				break;
			case 'custom_order':
				return __( "custom order", SAMYAR_TEXT_DOMAIN );
				break;
			case 'paused':
				return __( "Paused", SAMYAR_TEXT_DOMAIN );
				break;
			case 'expired':
				return __( "Expired", SAMYAR_TEXT_DOMAIN );
				break;
			case 'success':
				return __( "Success", SAMYAR_TEXT_DOMAIN );
				break;
		}
	}
}