<?php
/**
 * KandoPanel - Webhook health page (admin)
 *
 * Menu: Kando Panel Settings > Webhook Health
 * Shows the state of every reseller webhook, the queue totals, and lets the admin
 * resend, disable/enable or clear a user's queue.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// تنظیمات این صفحه به فیلترهای سیستم وبهوک وصل می‌شوند
add_filter( 'kando_webhook_verify_money_statuses', function () {
	return (bool) get_option( 'kando_webhook_verify_money', 1 );
} );
add_filter( 'kando_webhook_send_legacy_token', function () {
	return (bool) get_option( 'kando_webhook_send_legacy_token', 1 );
} );

add_action( 'admin_post_kando_webhook_admin', 'kando_webhook_admin_handle' );

/**
 * برچسب و رنگ وضعیت وبهوک
 *
 * @return array [ label, color ]
 */
function kando_webhook_state_label( $state, $failing = false ) {
	if ( $failing && ( $state === '' || $state === 'active' ) ) {
		return [ __( 'Failing', SAMYAR_TEXT_DOMAIN ), '#d63638' ];
	}
	switch ( $state ) {
		case '':
		case 'active':
			return [ __( 'Active', SAMYAR_TEXT_DOMAIN ), '#1a7f37' ];
		case 'untested':
			return [ __( 'Not tested yet', SAMYAR_TEXT_DOMAIN ), '#dba617' ];
		case 'paused':
			return [ __( 'Paused', SAMYAR_TEXT_DOMAIN ), '#dba617' ];
		case 'auto_paused':
			return [ __( 'Paused automatically', SAMYAR_TEXT_DOMAIN ), '#d63638' ];
		case 'admin_disabled':
			return [ __( 'Disabled by admin', SAMYAR_TEXT_DOMAIN ), '#d63638' ];
	}
	return [ $state, '#646970' ];
}

/**
 * داده‌ی صفحه: کاربران دارای وبهوک + آمار صف هرکدام
 */
function kando_webhook_health_data( $search = '' ) {
	global $wpdb;
	$outbox = $wpdb->prefix . 'samyar_webhook_outbox';

	$totals = [ 'pending' => 0, 'sent' => 0, 'dead' => 0 ];
	foreach ( (array) $wpdb->get_results( "SELECT state, COUNT(*) AS c FROM {$outbox} GROUP BY state" ) as $r ) {
		$totals[ $r->state ] = (int) $r->c;
	}

	$like  = '%' . $wpdb->esc_like( $search ) . '%';
	$users = (array) $wpdb->get_results( $wpdb->prepare(
		"SELECT u.ID, u.user_login, mu.meta_value AS url, IFNULL(ms.meta_value, '') AS state
		 FROM {$wpdb->users} u
		 INNER JOIN {$wpdb->usermeta} mu ON mu.user_id = u.ID AND mu.meta_key = 'webhook_url' AND mu.meta_value <> ''
		 LEFT JOIN {$wpdb->usermeta} ms ON ms.user_id = u.ID AND ms.meta_key = 'webhook_state'
		 WHERE u.user_login LIKE %s
		 ORDER BY u.ID DESC
		 LIMIT 200",
		$like
	) );

	$rows = [];
	if ( $users ) {
		$ids = implode( ',', array_map( 'intval', wp_list_pluck( $users, 'ID' ) ) );

		$counts = [];
		foreach ( (array) $wpdb->get_results( "SELECT uid, state, COUNT(*) AS c FROM {$outbox} WHERE uid IN ($ids) GROUP BY uid, state" ) as $r ) {
			$counts[ (int) $r->uid ][ $r->state ] = (int) $r->c;
		}

		$errors = [];
		foreach ( (array) $wpdb->get_results(
			"SELECT uid, SUBSTRING_INDEX(GROUP_CONCAT(last_error ORDER BY updated_at DESC SEPARATOR '||'), '||', 1) AS err
			 FROM {$outbox} WHERE last_error IS NOT NULL AND last_error <> '' AND uid IN ($ids) GROUP BY uid"
		) as $r ) {
			$errors[ (int) $r->uid ] = (string) $r->err;
		}

		$meta = [];
		foreach ( (array) $wpdb->get_results(
			"SELECT user_id, meta_key, meta_value FROM {$wpdb->usermeta}
			 WHERE user_id IN ($ids) AND meta_key IN ('webhook_last_success', 'webhook_failing_since')"
		) as $r ) {
			$meta[ (int) $r->user_id ][ $r->meta_key ] = (int) $r->meta_value;
		}

		foreach ( $users as $u ) {
			$uid    = (int) $u->ID;
			$rows[] = [
				'id'            => $uid,
				'login'         => $u->user_login,
				'host'          => (string) wp_parse_url( $u->url, PHP_URL_HOST ),
				'state'         => (string) $u->state,
				'pending'       => $counts[ $uid ]['pending'] ?? 0,
				'dead'          => $counts[ $uid ]['dead'] ?? 0,
				'last_success'  => $meta[ $uid ]['webhook_last_success'] ?? 0,
				'failing_since' => $meta[ $uid ]['webhook_failing_since'] ?? 0,
				'error'         => $errors[ $uid ] ?? '',
			];
		}
	}

	return [ 'totals' => $totals, 'rows' => $rows ];
}

function kando_webhook_health_page_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', SAMYAR_TEXT_DOMAIN ) );
	}

	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$msg    = isset( $_GET['kwh_msg'] ) ? sanitize_key( wp_unslash( $_GET['kwh_msg'] ) ) : '';
	$data   = kando_webhook_health_data( $search );
	$nonce  = wp_create_nonce( 'kando_webhook_admin' );
	$post   = esc_url( admin_url( 'admin-post.php' ) );

	$messages = [
		'saved'     => __( 'Settings saved.', SAMYAR_TEXT_DOMAIN ),
		'resent'    => __( 'The queue of this user was put back in line and will be sent shortly.', SAMYAR_TEXT_DOMAIN ),
		'disabled'  => __( 'The webhook of this user was disabled.', SAMYAR_TEXT_DOMAIN ),
		'enabled'   => __( 'The webhook of this user was enabled.', SAMYAR_TEXT_DOMAIN ),
		'cleared'   => __( 'The queue of this user was cleared.', SAMYAR_TEXT_DOMAIN ),
		'triggered' => __( 'The sender was triggered. Refresh in a few seconds.', SAMYAR_TEXT_DOMAIN ),
		'error'     => __( 'The action could not be completed.', SAMYAR_TEXT_DOMAIN ),
	];

	$last_run  = (string) get_option( 'webhook_sender_cronjob_end_date', '' );
	$run_time  = get_option( 'webhook_sender_cronjob_run_time', '' );
	$sender_on = (bool) get_option( 'enable-cron-webhook_sender', 1 );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Webhook Health', SAMYAR_TEXT_DOMAIN ); ?></h1>

		<?php if ( isset( $messages[ $msg ] ) ) : ?>
			<div class="notice notice-<?php echo $msg === 'error' ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $messages[ $msg ] ); ?></p></div>
		<?php endif; ?>

		<div style="display:flex; gap:12px; flex-wrap:wrap; margin:15px 0;">
			<?php
			$cards = [
				[ __( 'Waiting to be sent', SAMYAR_TEXT_DOMAIN ), (int) $data['totals']['pending'], '#2271b1' ],
				[ __( 'Failed (dead)', SAMYAR_TEXT_DOMAIN ), (int) $data['totals']['dead'], '#d63638' ],
				[ __( 'Delivered (kept)', SAMYAR_TEXT_DOMAIN ), (int) $data['totals']['sent'], '#1a7f37' ],
				[ __( 'Webhooks configured', SAMYAR_TEXT_DOMAIN ), count( $data['rows'] ), '#646970' ],
			];
			foreach ( $cards as $c ) :
				?>
				<div style="background:#fff; border:1px solid #c3c4c7; border-top:3px solid <?php echo esc_attr( $c[2] ); ?>; padding:12px 18px; min-width:160px;">
					<div style="font-size:12px; color:#646970;"><?php echo esc_html( $c[0] ); ?></div>
					<div style="font-size:24px; font-weight:600;"><?php echo (int) $c[1]; ?></div>
				</div>
			<?php endforeach; ?>
			<div style="background:#fff; border:1px solid #c3c4c7; border-top:3px solid #646970; padding:12px 18px; min-width:220px;">
				<div style="font-size:12px; color:#646970;"><?php esc_html_e( 'Sender (cron)', SAMYAR_TEXT_DOMAIN ); ?></div>
				<div style="font-size:14px; font-weight:600;"><?php echo $sender_on ? esc_html__( 'Enabled', SAMYAR_TEXT_DOMAIN ) : esc_html__( 'Disabled', SAMYAR_TEXT_DOMAIN ); ?></div>
				<div style="font-size:12px;" dir="ltr">
					<?php echo $last_run !== '' ? esc_html( $last_run ) : '-'; ?>
					<?php if ( $run_time !== '' ) : ?>(<?php echo esc_html( number_format( (float) $run_time, 2 ) ); ?>s)<?php endif; ?>
				</div>
			</div>
		</div>

		<h2><?php esc_html_e( 'Settings', SAMYAR_TEXT_DOMAIN ); ?></h2>
		<form method="post" action="<?php echo $post; ?>" style="background:#fff; border:1px solid #c3c4c7; padding:12px 18px; max-width:760px;">
			<input type="hidden" name="action" value="kando_webhook_admin">
			<input type="hidden" name="do" value="save_settings">
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $nonce ); ?>">
			<p><label><input type="checkbox" name="enable_sender" value="1" <?php checked( $sender_on ); ?>>
					<?php esc_html_e( 'Send order status webhooks to resellers (turn off to stop all sending)', SAMYAR_TEXT_DOMAIN ); ?></label></p>
			<p><label><input type="checkbox" name="send_legacy_token" value="1" <?php checked( (bool) get_option( 'kando_webhook_send_legacy_token', 1 ) ); ?>>
					<?php esc_html_e( 'Also send the secret token in a header (needed by panels that do not verify signatures yet)', SAMYAR_TEXT_DOMAIN ); ?></label></p>
			<p><label><input type="checkbox" name="require_signature" value="1" <?php checked( (bool) get_option( 'kando_webhook_require_signature', 0 ) ); ?>>
					<?php esc_html_e( 'Require a valid signature on webhooks received from providers (turn on when all providers are updated)', SAMYAR_TEXT_DOMAIN ); ?></label></p>
			<p><label><input type="checkbox" name="verify_money" value="1" <?php checked( (bool) get_option( 'kando_webhook_verify_money', 1 ) ); ?>>
					<?php esc_html_e( 'Confirm cancel / partial / refund webhooks with the provider API before refunding (recommended)', SAMYAR_TEXT_DOMAIN ); ?></label></p>
			<p>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', SAMYAR_TEXT_DOMAIN ); ?></button>
			</p>
		</form>

		<div style="margin-top:15px;">
			<form method="post" action="<?php echo $post; ?>" style="display:inline;">
				<input type="hidden" name="action" value="kando_webhook_admin">
				<input type="hidden" name="do" value="run_now">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $nonce ); ?>">
				<button type="submit" class="button"><?php esc_html_e( 'Run the sender now', SAMYAR_TEXT_DOMAIN ); ?></button>
			</form>
		</div>

        <?php $report = get_option( 'kando_webhook_maintenance_report', [] ); ?>
        <?php if ( ! empty( $report['time'] ) ) : ?>
            <p class="description" style="margin-top:10px;">
                <?php
                printf(
                /* translators: 1: date, 2: re-queued orders, 3: removed rows, 4: removed logs */
                        esc_html__( 'Last daily maintenance: %1$s - orders re-queued: %2$d - old queue rows removed: %3$d - old logs removed: %4$d', SAMYAR_TEXT_DOMAIN ),
                        esc_html( wp_date( 'Y-m-d H:i', (int) $report['time'] ) ),
                        (int) $report['reconciled'],
                        (int) $report['purged_sent'] + (int) $report['purged_dead'],
                        (int) $report['purged_logs']
                );
                ?>
            </p>
        <?php endif; ?>
        <?php $docs_url = kando_webhook_docs_url(); ?>
        <p class="description" style="margin-top:10px;">
            <?php if ( $docs_url ) : ?>
                <?php esc_html_e( 'Public documentation page for resellers:', SAMYAR_TEXT_DOMAIN ); ?>
                <a href="<?php echo esc_url( $docs_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $docs_url ); ?></a>
            <?php else : ?>
                <?php esc_html_e( 'No documentation page found. Create a page containing the shortcode [webhook_documents] to publish the webhook documentation.', SAMYAR_TEXT_DOMAIN ); ?>
            <?php endif; ?>
        </p>
		<h2><?php esc_html_e( 'Resellers with a webhook', SAMYAR_TEXT_DOMAIN ); ?></h2>
		<form method="get" style="margin-bottom:10px;">
			<input type="hidden" name="page" value="kando-webhook-health">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Username', SAMYAR_TEXT_DOMAIN ); ?>">
			<button type="submit" class="button"><?php esc_html_e( 'Search', SAMYAR_TEXT_DOMAIN ); ?></button>
		</form>

		<table class="widefat striped" style="max-width:1200px;">
			<thead>
			<tr>
				<th><?php esc_html_e( 'User', SAMYAR_TEXT_DOMAIN ); ?></th>
				<th><?php esc_html_e( 'Host', SAMYAR_TEXT_DOMAIN ); ?></th>
				<th><?php esc_html_e( 'Status', SAMYAR_TEXT_DOMAIN ); ?></th>
				<th><?php esc_html_e( 'Last success', SAMYAR_TEXT_DOMAIN ); ?></th>
				<th><?php esc_html_e( 'Pending', SAMYAR_TEXT_DOMAIN ); ?></th>
				<th><?php esc_html_e( 'Failed', SAMYAR_TEXT_DOMAIN ); ?></th>
				<th><?php esc_html_e( 'Last error', SAMYAR_TEXT_DOMAIN ); ?></th>
				<th><?php esc_html_e( 'Actions', SAMYAR_TEXT_DOMAIN ); ?></th>
			</tr>
			</thead>
			<tbody>
			<?php if ( empty( $data['rows'] ) ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'No webhook found.', SAMYAR_TEXT_DOMAIN ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $data['rows'] as $row ) :
				$label    = kando_webhook_state_label( $row['state'], (bool) $row['failing_since'] );
				$is_dis   = ( $row['state'] === 'admin_disabled' );
				$is_active = ( $row['state'] === '' || $row['state'] === 'active' );
				?>
				<tr>
					<td><a href="<?php echo esc_url( get_edit_user_link( $row['id'] ) ); ?>"><?php echo esc_html( $row['login'] ); ?></a></td>
					<td dir="ltr"><?php echo esc_html( $row['host'] ); ?></td>
					<td>
						<span style="color:<?php echo esc_attr( $label[1] ); ?>; font-weight:600;"><?php echo esc_html( $label[0] ); ?></span>
						<?php if ( $row['failing_since'] ) : ?>
							<br><small dir="ltr"><?php echo esc_html( wp_date( 'Y-m-d H:i', $row['failing_since'] ) ); ?></small>
						<?php endif; ?>
					</td>
					<td dir="ltr"><?php echo $row['last_success'] ? esc_html( wp_date( 'Y-m-d H:i', $row['last_success'] ) ) : '-'; ?></td>
					<td><?php echo (int) $row['pending']; ?></td>
					<td><?php echo (int) $row['dead']; ?></td>
					<td style="max-width:260px; word-break:break-word;"><small><?php echo esc_html( $row['error'] ); ?></small></td>
					<td>
						<?php
						$btn = function ( $do, $text, $confirm = '' ) use ( $post, $nonce, $row ) {
							?>
							<form method="post" action="<?php echo $post; ?>" style="display:inline;"
							      <?php if ( $confirm !== '' ) : ?>onsubmit="return confirm('<?php echo esc_js( $confirm ); ?>');"<?php endif; ?>>
								<input type="hidden" name="action" value="kando_webhook_admin">
								<input type="hidden" name="do" value="<?php echo esc_attr( $do ); ?>">
								<input type="hidden" name="uid" value="<?php echo (int) $row['id']; ?>">
								<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $nonce ); ?>">
								<button type="submit" class="button button-small"><?php echo esc_html( $text ); ?></button>
							</form>
							<?php
						};
						if ( $is_active && ( $row['pending'] > 0 || $row['dead'] > 0 ) ) {
							$btn( 'resend', __( 'Resend', SAMYAR_TEXT_DOMAIN ) );
						}
						if ( $is_dis || ! $is_active ) {
							$btn( 'enable', __( 'Enable', SAMYAR_TEXT_DOMAIN ) );
						}
						if ( ! $is_dis ) {
							$btn( 'disable', __( 'Disable', SAMYAR_TEXT_DOMAIN ), __( 'Disable the webhook of this user? The user cannot enable it again.', SAMYAR_TEXT_DOMAIN ) );
						}
						if ( $row['pending'] > 0 || $row['dead'] > 0 ) {
							$btn( 'clear', __( 'Clear queue', SAMYAR_TEXT_DOMAIN ), __( 'Delete all queued webhooks of this user?', SAMYAR_TEXT_DOMAIN ) );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'The list shows up to 200 users. Delivery logs are available in the API & SMS & Gateway Logger (type: webhook_outbound).', SAMYAR_TEXT_DOMAIN ); ?></p>
	</div>
	<?php
}

/**
 * عملیات ادمین (admin-post)
 */
function kando_webhook_admin_handle() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', SAMYAR_TEXT_DOMAIN ) );
	}
	check_admin_referer( 'kando_webhook_admin' );

	global $wpdb;
	$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$uid  = isset( $_POST['uid'] ) ? (int) $_POST['uid'] : 0;
	$code = 'error';

	switch ( $do ) {
		case 'save_settings':
			update_option( 'enable-cron-webhook_sender', empty( $_POST['enable_sender'] ) ? 0 : 1 );
			update_option( 'kando_webhook_send_legacy_token', empty( $_POST['send_legacy_token'] ) ? 0 : 1 );
			update_option( 'kando_webhook_require_signature', empty( $_POST['require_signature'] ) ? 0 : 1 );
			update_option( 'kando_webhook_verify_money', empty( $_POST['verify_money'] ) ? 0 : 1 );
			$code = 'saved';
			break;

		case 'run_now':
			if ( function_exists( 'kando_cron_url' ) && get_option( 'cronjob_key' ) ) {
				wp_remote_get( kando_cron_url( 'webhook_sender', get_option( 'cronjob_key' ) ), [
					'timeout'   => 0.01,
					'blocking'  => false,
					'sslverify' => apply_filters( 'https_local_ssl_verify', false ),
				] );
				$code = 'triggered';
			}
			break;

		case 'resend':
			if ( $uid > 0 ) {
				kando_webhook_rearm( $uid );
				$code = 'resent';
			}
			break;

		case 'disable':
			if ( $uid > 0 ) {
				update_user_meta( $uid, 'webhook_state', 'admin_disabled' );
				$code = 'disabled';
			}
			break;

		case 'enable':
			if ( $uid > 0 ) {
				update_user_meta( $uid, 'webhook_state', get_user_meta( $uid, 'webhook_last_success', true ) ? 'active' : 'untested' );
				delete_user_meta( $uid, 'webhook_failing_since' );
				delete_user_meta( $uid, 'webhook_pause_reason' );
				kando_webhook_rearm( $uid );
				$code = 'enabled';
			}
			break;

		case 'clear':
			if ( $uid > 0 ) {
				$wpdb->delete( $wpdb->prefix . 'samyar_webhook_outbox', [ 'uid' => $uid ], [ '%d' ] );
				$code = 'cleared';
			}
			break;
	}

	wp_safe_redirect( add_query_arg( 'kwh_msg', $code, admin_url( 'admin.php?page=kando-webhook-health' ) ) );
	exit;
}