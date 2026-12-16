<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\priceController;
global $wpdb;

// =========================================================================
// 1. Static Loop Caching (Micro-Optimization for Repeated Includes)
// =========================================================================
static $kando_row_cache = null;
if ($kando_row_cache === null) {
	$kando_row_cache = [
		'can_show_provider_info' => kando_user_can('show_order_provider_info'),
		'can_show_profit'        => kando_user_can('show_order_profit'),
		'can_edit_order'         => kando_user_can('edit_order'),
		'can_delete_order'       => kando_user_can('delete_order'),
		'can_show_user_info'     => kando_user_can('show_order_user_info'),
		'can_show_provider_id'   => kando_user_can('show_order_provider_id'),
		'can_show_approve'       => kando_user_can('show_order_approve'),
		'is_normal_user'         => kando_is_normal_user(),
		'is_admin'               => samyar_is_admin(),
		'is_supporter'           => kando_is_supporter(),
		'is_logged_in'           => is_user_logged_in(),
		'date_format'            => get_option('date_format'),
		'time_format'            => get_option('time_format'),
		'enable_cancel_order'    => kando_get_option('enable-cancel-order', 1),
		'delay_time_order'       => (int) kando_get_option('delay-time-order', 10),
		'hide_sub_orders'        => (bool) kando_get_option('kando_plus_hide_sub_orders_from_user', 0),
		'has_kcc_reasons'        => function_exists('kcc_reasons_admin_page'),
		'has_kcc_menu'           => function_exists('kcc_admin_menu'),
	];
}

$get_status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
$cancel_statuses = ['processing', 'inprogress', 'pending', 'error', 'late_update_status', 'custom_order'];
// =========================================================================
?>
<tr class="style2 border-left" id="order-<?php echo esc_attr( $order->id ) ?>">
	<?php if ( in_array($get_status, $cancel_statuses, true) ): ?>
        <td rowspan="2" data-title="<?php _e( "select", SAMYAR_TEXT_DOMAIN ); ?>">
            <input type="checkbox" class="kando-cb-checkbox" value="1"
                   id="cb-select-<?php echo esc_attr( $order->id ) ?>"
                   name="cb-select-<?php echo esc_attr( $order->id ) ?>">
            <label class="kando-cb-label" for="cb-select-<?php echo esc_attr( $order->id ) ?>"></label>
        </td>
	<?php endif; ?>
    <td style="text-align: center;width:20px" rowspan="2" data-title="<?php _e( "ID", SAMYAR_TEXT_DOMAIN ); ?>">
		<?php echo esc_attr( $order->id ) ?>
    </td>
    <td class="border-left" data-title="<?php _e( "Details", SAMYAR_TEXT_DOMAIN ); ?>">

		<?php if ( $order->service_id && $order->service_name ) { ?>
            <h4 class="op-service-title">
                <a href="#"><span class="button button-violet mini-btn"><?php echo esc_attr( $order->service_id ) ?></span> <?php echo esc_attr( $order->service_name ) ?></a>
            </h4>
		<?php } ?>
		<?php if ( $kando_row_cache['can_show_provider_info'] ) { ?>
            <ul class="">
				<?php if ( $order->api_provider_id !== "0" ): ?>
                    <li class="mt-3"><span
                                class="button button-violet mini-btn"><?php _e( "Provider:", SAMYAR_TEXT_DOMAIN ); ?></span>
                        &nbsp;<?php echo esc_html( $order->provider_name ) ?>
                        (<?= esc_html($order->api_provider_id) ?>)
                    </li>
				<?php else: ?>
                    <li class="mt-2"><span
                                class="button button-violet mini-btn"><?php _e( "Provider:", SAMYAR_TEXT_DOMAIN ); ?></span>
                        &nbsp;<?php _e( "Manual", SAMYAR_TEXT_DOMAIN ); ?></li>
				<?php endif; ?>
                <li class="mt-2">
                    <span class="button button-violet mini-btn"><?php _e( "Order registration type:", SAMYAR_TEXT_DOMAIN ); ?></span>
					<?php
					if ( $order->type === 'api' ) {
						$site_url = $order->kando_meta_site_url;
						$your_domain = $order->kando_user_domain;

						$site_url_badge = "";
						if ( !empty( $site_url ) ) {
							$site_url_badge = '<span class="button button-green badge-error-orders">' . esc_html($site_url) . '</span>';
						} else if ( !empty( $your_domain ) ) {
							$site_url_badge = '<span class="button button-green badge-error-orders">' . esc_html($your_domain) . '</span>';
						}
						echo ' <span class="button button-orange badge-error-orders">API</span>' . $site_url_badge;
					} else {
						echo ' <span class="button button-blue badge-error-orders">' . __( "Site", SAMYAR_TEXT_DOMAIN ) . '</span>';
					}
					?>
                </li>
				<?php if ( $kando_row_cache['can_show_profit'] ) { ?>
                    <li class="mt-2"><span class="button button-violet mini-btn">(<span
                                    style=""><?php _e( "cost", SAMYAR_TEXT_DOMAIN ); ?></span>/<span
                                    style=""><?php _e( "Profit", SAMYAR_TEXT_DOMAIN ); ?></span>):</span> (<span
                                style="color:#f58"><?php echo priceController::kandoFormatPrice( $order->formal_charge, false )['price_for_show_formatted'] ?></span>/<span
                                style="color:#3ca235"><?php echo priceController::kandoFormatPrice( $order->profit, false )['price_for_show_formatted'] ?></span>)
                    </li>
				<?php } ?>
            </ul>
		<?php } ?>

    </td>
    <td data-title="<?php _e( "Creation date", SAMYAR_TEXT_DOMAIN ); ?>">
		<?php
		echo date_i18n( $kando_row_cache['date_format'] . ' ' . $kando_row_cache['time_format'], strtotime( $order->created_at ) )
		?>
    </td>
    <td data-title="<?php _e( "status", SAMYAR_TEXT_DOMAIN ); ?>">
		<?php
		if ( $kando_row_cache['is_normal_user'] && in_array( $order->status, [ 'fail', 'error' ] ) ) {
			$order->status = 'processing';
		}
		?>
        <span style="display: inline-block;" class="button order-status <?= esc_attr(samyar_status_color( $order->status )) ?>">
            <?php echo esc_html(samyar_order_status_title( esc_attr( $order->status ) )); ?>
        </span>
		<?php if ( $kando_row_cache['is_normal_user'] && ( $order->status === "awaiting" ) ): ?>
            <span class="button button-red repayment-order kt-modal-button" data-modal="repayment"
                  data-id="<?php echo esc_attr( $order->id ) ?>"><?php _e( "Repayment", SAMYAR_TEXT_DOMAIN ); ?></span>
		<?php endif; ?>
		<?php
		if ( $kando_row_cache['is_admin'] || $kando_row_cache['is_supporter'] ) {
			if ( $order->update_at ) {
				echo '<br><span class="order_status_data">' . sprintf( __( '%s It was checked', SAMYAR_TEXT_DOMAIN ), kando_date_ago( $order->update_at, false ) ) . '</span>';
			}
		}

		if ( $order->admin_note ) {
			echo '<br>' . kando_render_foldable_text( $order->admin_note, 90, 'order_status_data' );

			if ( $kando_row_cache['can_edit_order'] && $kando_row_cache['has_kcc_reasons'] ) {
				printf(
					'<button type="button" class="button button-default btn-small kcc-add-reason-button" data-reason-text="%s" title="%s"><i class="fal fa-clipboard-list-check"></i></button>',
					esc_attr( $order->admin_note ),
					__( 'Create a reason rule from this text', SAMYAR_TEXT_DOMAIN )
				);
			}
		}
		?>
    </td>
	<?php if ( $kando_row_cache['can_show_user_info'] ) { ?>
        <td data-title="<?php _e( "User information", SAMYAR_TEXT_DOMAIN ); ?>">
			<?php
			if ( !empty($order->kando_user_display_name) ) {
				echo esc_html($order->kando_user_display_name);
				echo "<br>";
				echo esc_html($order->kando_user_mobile);
			} else {
				_e( "does not exist", SAMYAR_TEXT_DOMAIN );
			}
			?>
        </td>
	<?php } ?>
	<?php if ( $kando_row_cache['can_show_provider_id'] ) { ?>
        <td data-title="<?php _e( "Order ID in API", SAMYAR_TEXT_DOMAIN ); ?>">
			<?php echo ( $order->api_order_id == "0" || $order->api_order_id == "-1" ) ? "" : esc_html($order->api_order_id) ?>
        </td>
        <td class="order-api-response" data-title="<?php _e( "API response", SAMYAR_TEXT_DOMAIN ); ?>">
			<?php
			$visible_note = kando_order_visible_note( $order );
			echo kando_render_foldable_text( $visible_note, 120, 'order-api-response__text' );
            echo kando_order_hold_hint( $order );
			if ( $kando_row_cache['has_kcc_menu'] && $visible_note ) {
				$provider_name_for_btn = !empty($order->provider_name) ? $order->provider_name : __( 'Unknown', SAMYAR_TEXT_DOMAIN );
				printf(
					'<button type="button" class="button button-default btn-small kcc-add-rule-button" data-error="%s" data-provider-id="%d" data-provider-name="%s" title="%s"><i class="fal fa-plus-circle"></i></button>',
					esc_attr( $visible_note ),
					esc_attr( $order->api_provider_id ),
					esc_attr( $provider_name_for_btn ),
					__( 'Create a rule from this error', SAMYAR_TEXT_DOMAIN )
				);
			}
			?>
        </td>
	<?php } ?>
    <td data-title="<?php _e( "Operations", SAMYAR_TEXT_DOMAIN ); ?>">

		<?php if ( $order->status === "awaiting_cancel" ) { ?>
			<?php
			$delay_time_order = $kando_row_cache['delay_time_order'];
			$date2            = new DateTime( date( "Y-m-d H:i:s", strtotime( "+$delay_time_order minute", strtotime( $order->created_at ) ) ) );
			?>
            <span class="wating-timer" id="wating-timer-<?= esc_attr($order->id) ?>"></span>
            <script type="text/javascript">
                kando_count_time("<?php echo $date2->format( 'Y m d H:i:s' ) ?>", "wating-timer-<?=$order->id?>", "<?php _e( "Opportunity to cancel the order", SAMYAR_TEXT_DOMAIN ); ?>")
            </script>
            <span class="button button-red btn-small cancel-order" data-id="<?php echo esc_attr( $order->id ) ?>"
                  data-tooltip="<?php _e( "cancel", SAMYAR_TEXT_DOMAIN ); ?>"><i class="fal fa-ban"></i></span>
            <span class="button button-aqua btn-small fast-send-order" data-id="<?php echo esc_attr( $order->id ) ?>"
                  data-tooltip="<?php _e( "send now", SAMYAR_TEXT_DOMAIN ); ?>"><i
                        class="fal fa-share-square"></i></span>
		<?php } ?>

		<?php if ( $kando_row_cache['can_edit_order'] ) { ?>
            <a href="<?php echo esc_url( home_url( 'dashboard/?action=orders&section=edit&id=' . esc_attr( $order->id ) ) ) ?>">
                                    <span class="button button-default btn-small"
                                          data-tooltip="<?php _e( "Edit", SAMYAR_TEXT_DOMAIN ); ?>">
                                        <i class="fal fa-edit"></i>
                                    </span>
            </a>
			<?php if ( $order->send_flag ) { ?>
                <span class="button button-orange btn-small unlock-order" data-id="<?php echo esc_attr( $order->id ) ?>"
                      data-tooltip="<?php _e( "Unlock", SAMYAR_TEXT_DOMAIN ); ?>"><i class="fal fa-unlock"></i></span>
			<?php } ?>
		<?php } ?>
		<?php if ( $kando_row_cache['can_delete_order'] ) { ?>
			<?php
			$delete_statuses = [ "pending", "error", "awaiting" ];
			if ( in_array( $order->status, $delete_statuses, true ) ) {
				?>
                <span class="button button-aqua btn-small delete-order" data-id="<?php echo esc_attr( $order->id ) ?>"
                      data-tooltip="<?php _e( "remove", SAMYAR_TEXT_DOMAIN ); ?>"><i class="fal fa-trash"></i></span>
			<?php } ?>
		<?php } ?>
		<?php if ( $kando_row_cache['can_show_approve'] ) { ?>
			<?php if ( $order->status === "error" ): ?>
                <span class="button button-red btn-small resend-order" data-id="<?php echo esc_attr( $order->id ) ?>"                       <?php if ( ! kando_note_allows_resend( $order->note ) ) { ?>data-hold-msg="<?php echo esc_attr__( 'This order may already have reached the provider. Did you check the provider panel? Resend only if it is not registered there.', SAMYAR_TEXT_DOMAIN ); ?>"<?php } ?>
                      data-tooltip="<?php _e( "Resend", SAMYAR_TEXT_DOMAIN ); ?>"><i class="fal fa-redo"></i></span>
				<?php if ( $order->error_to_pending == 0 ) { ?>
                    <span class="button button-red btn-small auto-to-pending"
                          data-id="<?php echo esc_attr( $order->id ) ?>"
                          data-tooltip="<?php _e( "Enable Automatic Resend (Every 5 Minutes)", SAMYAR_TEXT_DOMAIN ); ?>"><i
                                class="fal fa-sync"></i></span>
				<?php } ?>
			<?php endif; ?>

			<?php if ( (int) $order->api_order_id > 0 && (int) $order->api_provider_id > 0 ): ?>
                <span class="button button-blue btn-small kt-modal-button kando-show-info" data-modal="info"
                      data-order="<?php echo esc_attr( $order->id ) ?>" data-type="status"
                      data-tooltip="<?php _e( "Checking the status of the order in the provider", SAMYAR_TEXT_DOMAIN ); ?>"><i
                            class="fas fa-info-circle"></i></span>
			<?php endif; ?>

			<?php if ( $order->status == "awaiting_action" ) { ?>
                <a href="#"><span class="button button-blue btn-small kando-approve-awaiting-action"
                                  data-id="<?php echo esc_attr( $order->id ) ?>"
                                  data-tooltip="<?php _e( 'Approve', SAMYAR_TEXT_DOMAIN ) ?>"><i
                                class="far fa-check"></i></span></a>
			<?php } ?>
		<?php } ?>

        <span class="button button-red btn-small kt-modal-button kando-show-info" data-modal="info"
              data-order="<?php echo esc_attr( $order->id ) ?>" data-type="payments"
              data-tooltip="<?php _e( "Transaction history", SAMYAR_TEXT_DOMAIN ); ?>"><i
                    class="fal fa-envelope-open-dollar"></i></span>

        <?php if ( $kando_row_cache['can_show_provider_id'] ) { ?>
            <span class="button button-blue btn-small kt-modal-button kando-show-info" data-modal="info"
                  data-order="<?php echo esc_attr( $order->id ) ?>" data-type="order_events"
                  data-tooltip="<?php _e( "Order history", SAMYAR_TEXT_DOMAIN ); ?>"><i
                        class="fal fa-history"></i></span>
        <?php } ?>
        <a href="<?php echo esc_url( home_url( 'dashboard/?action=tickets&section=new&order-id=' . esc_attr( $order->id ) ) ) ?>"><span
                    class="button button-violet btn-small"
                    data-tooltip="<?php _e( "Send a ticket related to this order", SAMYAR_TEXT_DOMAIN ); ?>"><i
                        class="fal fa-ticket"></i></span></a>

		<?php
		$refil_enable = kando_refill_enable( $order->id );
		if ( $refil_enable ) {
			?>
            <a href="#"><span class="button button-blue btn-small kando-send-refill"
                              data-id="<?php echo esc_attr( $order->id ) ?>"
                              data-tooltip="<?php _e( 'Refill', SAMYAR_TEXT_DOMAIN ) ?>"><i
                            class="far fa-repeat-alt"></i></span></a>
		<?php } ?>
    </td>
</tr>

<tr class="style2 order-<?php echo esc_attr( $order->id ) ?>">
    <td colspan="8" class="border-left">
        <div class="kt-row" style="margin: 0">
            <div class="kt-col-md-3 kt-col-sm-12 kt-col-xs-12 mb-3 mb-lg-0">
                <div class="op-item">
                    <div class="text">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <button class="btn button-default CopyToClipBoard2"
                                        href="<?= esc_attr($order->link) ?>"
                                        type="button"><i class="fal fa-copy"></i></button>
                            </div>
                            <input type="text" class="form-control" dir="ltr"
                                   style="padding: 0 0 0 5px;height: 28px;border-radius: 0 5px 5px 0;" disabled
                                   value="<?= esc_attr($order->link) ?>">
                        </div>
                    </div>
                </div>
            </div>
            <div class="kt-col-md-2 kt-col-sm-6 kt-col-xs-6 mb-3 mb-lg-0">
                <div class="op-item">
                    <div class="title"><?php _e( "Quantity:", SAMYAR_TEXT_DOMAIN ); ?></div>
                    <div class="text">
						<?php echo number_format_i18n( esc_attr( $order->quantity ) ) ?>
						<?php
						$quantity_gift = $order->kando_meta_quantity_gift;
						if ( $quantity_gift !== null ) { ?>
                            <span style="color:#f58">(<?php _e( "Quantity gift", SAMYAR_TEXT_DOMAIN ); ?>: <?php echo number_format_i18n( $quantity_gift ) ?>)</span>
						<?php } ?>
                    </div>
                </div>
            </div>
            <div class="kt-col-md-2 kt-col-sm-6 kt-col-xs-6 mb-3 mb-lg-0">
                <div class="op-item">
                    <div class="title"><?php _e( "Charge:", SAMYAR_TEXT_DOMAIN ); ?></div>
                    <div class="text"><?php echo priceController::kandoFormatPrice( $order->charge, false )['price_for_show_formatted'] ?></div>
                </div>
            </div>
            <div class="kt-col-md-2 kt-col-sm-6 kt-col-xs-6 mb-3 mb-lg-0">
                <div class="op-item">
                    <div class="title"><?php _e( "Start count:", SAMYAR_TEXT_DOMAIN ); ?></div>
                    <div class="text"><?php echo esc_attr( $order->start_counter ) ?></div>
                </div>
            </div>
            <div class="kt-col-md-2 kt-col-sm-6 kt-col-xs-6 mb-3 mb-lg-0">
                <div class="op-item">
                    <div class="title"><?php _e( "Remains:", SAMYAR_TEXT_DOMAIN ); ?></div>
                    <div class="text">
						<?php
						if ( is_numeric($order->remains) && (int)$order->remains < 0 ) {
							$gift_amount = abs( (int)$order->remains );
							echo '<span style="color: #10b981; direction: ltr; display: inline-block; font-weight: bold;">+' . $gift_amount . '</span>';
						} else {
							echo esc_attr( $order->remains );
						}
						?>
                    </div>
                </div>
            </div>
        </div>
        <div class="kt-row" style="margin: 0">
            <div class="kt-col-md-2 kt-col-sm-12 kt-col-xs-12">
                <div class="op-item">
                    <div class="title">
						<?php
						$cancel_status_check = [ "processing", "inprogress", "pending" ];
						if ( in_array( $order->status, $cancel_status_check, true ) && $order->service_cancel && $kando_row_cache['enable_cancel_order'] == 1 ):
							?>
                            <span class="button button-red cancel-in-order"
                                  data-id="<?php echo esc_attr( $order->id ) ?>"
                                  data-tooltip="<?php _e( "Cancel Request", SAMYAR_TEXT_DOMAIN ); ?>"><?php _e( "Cancel Request", SAMYAR_TEXT_DOMAIN ); ?></span>
						<?php endif; ?>

						<?php if ( $order->user_note && $kando_row_cache['can_show_provider_info'] ): ?>
                            <button class="button kt-modal-button button-orange kando-show-info" data-modal="info"
                                    data-tooltip="<?php _e( 'Click to view the user\'s message', SAMYAR_TEXT_DOMAIN ); ?>"
                                    data-type="order" data-info="user-note" data-order="<?= esc_attr($order->id) ?>">
								<?php _e( 'User message', SAMYAR_TEXT_DOMAIN ); ?>
                            </button>
						<?php endif; ?>



						<?php
						switch ( $order->service_type ) {
							case 'poll':
								if ( $order->answer_number ) {
									?>
                                    <button class="button button-blue"><?php _e( "Answer number", SAMYAR_TEXT_DOMAIN ); ?>: <?= esc_attr($order->answer_number) ?>
                                    </button>
									<?php
								}
								break;
							case 'custom_comments':
							case 'custom_comments_package':
								?>
                                <button class="button kt-modal-button button-blue kando-show-info" data-modal="info"
                                        data-tooltip="<?php _e( 'Click to view comments', SAMYAR_TEXT_DOMAIN ); ?>"
                                        data-type="order" data-info="comments" data-order="<?= esc_attr($order->id) ?>">
									<?php _e( "Comments", SAMYAR_TEXT_DOMAIN ); ?>
                                </button>
								<?php
								break;
							case 'mentions_with_hashtags':
								?>
                                <button class="button kt-modal-button button-blue kando-show-info" data-modal="info"
                                        data-tooltip="<?php _e( 'Click to view usernames', SAMYAR_TEXT_DOMAIN ); ?>"
                                        data-type="order" data-info="usernames" data-order="<?= esc_attr($order->id) ?>">
									<?php _e( "Usernames", SAMYAR_TEXT_DOMAIN ); ?>
                                </button>
                                <button class="button kt-modal-button button-blue kando-show-info" data-modal="info"
                                        data-tooltip="<?php _e( 'Click to view hashtags', SAMYAR_TEXT_DOMAIN ); ?>"
                                        data-type="order" data-info="hashtags" data-order="<?= esc_attr($order->id) ?>">
									<?php _e( "Hashtags", SAMYAR_TEXT_DOMAIN ); ?>
                                </button>
								<?php
								break;
							case 'mentions_custom_list':
							case 'mentions':
								?>
                                <button class="button kt-modal-button button-blue kando-show-info" data-modal="info"
                                        data-tooltip="<?php _e( 'Click to view usernames', SAMYAR_TEXT_DOMAIN ); ?>"
                                        data-type="order" data-info="mentions_usernames" data-order="<?= esc_attr($order->id) ?>">
									<?php _e( "Usernames", SAMYAR_TEXT_DOMAIN ); ?>
                                </button>
								<?php
								break;
							case 'mentions_hashtag':
								?>
                                <button class="button kt-modal-button button-blue kando-show-info" data-modal="info"
                                        data-tooltip="<?php _e( 'Click to view hashtags', SAMYAR_TEXT_DOMAIN ); ?>"
                                        data-type="order" data-info="hashtag" data-order="<?= esc_attr($order->id) ?>">
									<?php _e( "Hashtags", SAMYAR_TEXT_DOMAIN ); ?>
                                </button>
								<?php
								break;
							case 'mentions_user_followers':
							case 'comment_likes':
								?>
                                <button class="button kt-modal-button button-blue kando-show-info" data-modal="info"
                                        data-tooltip="<?php _e( 'Click to view username', SAMYAR_TEXT_DOMAIN ); ?>"
                                        data-type="order" data-info="username" data-order="<?= esc_attr($order->id) ?>">
									<?php _e( "Username", SAMYAR_TEXT_DOMAIN ); ?>
                                </button>
								<?php
								break;
							case 'mentions_media_likers':
								?>
								<?php _e( "Media link:", SAMYAR_TEXT_DOMAIN ); ?><?php
								if ( filter_var( $order->media, FILTER_VALIDATE_URL ) ) {
									echo '<a href="' . esc_url($order->media) . '" target="_blank">' . esc_html(samyar_truncate_string( $order->media, 35 )) . '</a>';
								} else {
									echo esc_html(samyar_truncate_string( $order->media, 35 ));
								}
								?>
								<?php
								break;
							case 'comment_replies':
								?>
                                <button class="button kt-modal-button button-blue kando-show-info" data-modal="info"
                                        data-tooltip="<?php _e( 'Click to view username', SAMYAR_TEXT_DOMAIN ); ?>"
                                        data-type="order" data-info="username" data-order="<?= esc_attr($order->id) ?>">
									<?php _e( "Username/Comment ID", SAMYAR_TEXT_DOMAIN ); ?>
                                </button>
                                <button class="button kt-modal-button button-blue kando-show-info" data-modal="info"
                                        data-tooltip="<?php _e( 'Click to view comments', SAMYAR_TEXT_DOMAIN ); ?>"
                                        data-type="order" data-info="comments" data-order="<?= esc_attr($order->id) ?>">
									<?php _e( "Comments", SAMYAR_TEXT_DOMAIN ); ?>
                                </button>
								<?php
								break;
						}
						?>

						<?php if ( isset( $order ) && ! empty( $order->service_name ) && ( $order->is_drip_feed || $order->service_type === "subscriptions" ) ) {
							if ( $order->is_drip_feed ) {
								echo '<a href="' . esc_url( home_url( 'dashboard/?action=orders&section=dripfeed&main-id=' . esc_attr( $order->id ) ) ) . '" class="button button-blue badge-error-orders" data-tooltip="' . __( "Click to view orders", SAMYAR_TEXT_DOMAIN ) . '" data-type="order" data-info="comments" data-order="' . esc_attr($order->id) . '">' . __( "Drip feed", SAMYAR_TEXT_DOMAIN ) . '</a>';
							} elseif ( $order->service_type === "subscriptions" ) {
								echo '<span class="button button-blue badge-error-orders">' . __( "Subscription", SAMYAR_TEXT_DOMAIN ) . '</span>';
							}
						} ?>

						<?php
						if ( $order->service_type === 'package' ) {
							if ( ! ( $kando_row_cache['is_normal_user'] && $kando_row_cache['hide_sub_orders'] ) ) {
								$sub_count = $order->kando_sub_count;
								if ( $sub_count > 0 ) {
									echo '<a href="' . esc_url( home_url( 'dashboard/?action=orders&main-id=' . esc_attr( $order->id ) ) ) . '" class="button button-blue badge-error-orders" data-tooltip="' . __( "Click to view package sub orders", SAMYAR_TEXT_DOMAIN ) . '" data-type="order" data-info="comments" data-order="' . esc_attr($order->id) . '">' . sprintf( __( 'View %d Sub Orders', SAMYAR_TEXT_DOMAIN ), $sub_count ) . '</a>';
								}
							}
						}
						?>
                    </div>
                </div>
            </div>
        </div>
    </td>
</tr>