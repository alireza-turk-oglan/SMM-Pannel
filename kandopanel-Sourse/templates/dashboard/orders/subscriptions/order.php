<?php
/**
 * @var object $order
 * @var array $stranslates
 * @var array $services_map
 * @var array $providers_map
 * @var array $order_meta_map
 * @var array $users_map
 * @var int $cached_gmt_offset
 * @var int $cached_delay_time
 * @var bool $can_show_provider
 * @var bool $can_show_user_info
 * @var bool $can_edit_order
 * @var bool $is_normal_cached
 */

use samyar\serviceController;

$options = settingsController::getInstance();
// خواندن از رم (O(1)) به جای دیتابیس
$service = $services_map[$order->service_id] ?? null;
$provider = ($order->api_provider_id !== "0") ? ($providers_map[$order->api_provider_id] ?? null) : null;
?>
<tr id="order-<?php echo esc_attr($order->id) ?>">

    <td data-title="<?php _e("ID", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo esc_attr($order->id) ?>
    </td>
    <td data-title="<?php _e("Details", SAMYAR_TEXT_DOMAIN); ?>">
        <ul class="order-details">
			<?php if ($service): ?>
                <li><?php _e("Service", SAMYAR_TEXT_DOMAIN); ?>: <?php echo esc_attr($service->id) ?>
                    - <?php echo esc_attr(serviceController::getInstance()->get_title($stranslates, $service)) ?></li>
			<?php endif; ?>

			<?php if ($can_show_provider): ?>
				<?php if ($order->api_provider_id !== "0" && $provider): ?>
                    <li><?php _e("Provider", SAMYAR_TEXT_DOMAIN); ?>: <?php echo esc_attr($provider->name) ?>
                        (<?= $provider->id ?>)
                    </li>
				<?php else: ?>
                    <li><?php _e("Provider", SAMYAR_TEXT_DOMAIN); ?>: <?php _e("Manual", SAMYAR_TEXT_DOMAIN); ?></li>
				<?php endif; ?>

                <li>
					<?php _e("Add Order Type", SAMYAR_TEXT_DOMAIN); ?>:
					<?php
					if ($order->type === 'api') {
						$site_url = $order_meta_map[$order->id]['site_url'] ?? '';
						$your_domain = $users_map[$order->uid]['your_domain'] ?? '';

						if (!empty($site_url)) {
							$site_url = '<span class="button button-green badge-error-orders">' . esc_html($site_url) . '</span>';
						} else if (!empty($your_domain)) {
							$site_url = '<span class="button button-green badge-error-orders">' . esc_html($your_domain) . '</span>';
						} else {
							$site_url = "";
						}
						echo ' <span class="button button-orange badge-error-orders">API</span>' . $site_url;
					} else {
						echo ' <span class="button button-blue badge-error-orders">' . __("Site", SAMYAR_TEXT_DOMAIN) . '</span>';
					}
					?>
                </li>
			<?php endif; ?>

            <li><?php _e("Username", SAMYAR_TEXT_DOMAIN); ?>: <?php echo esc_attr($order->username) ?>
            <li><?php _e("Quantity", SAMYAR_TEXT_DOMAIN); ?>: <?= $order->sub_min ?>/<?= $order->sub_max ?>
            <li><?php _e("Posts", SAMYAR_TEXT_DOMAIN); ?>:
                <strong>
					<?php $real_posts = ($order->sub_response_posts > 0) ? $order->sub_response_posts : 0; ?>
                    <a href="<?= esc_attr(home_url('dashboard/?action=subscriptions&section=childs&main-id=' . esc_attr($order->id))) ?>"><?= $real_posts ?></a>
                    / <?= ($order->sub_posts == -1) ? "∞" : $order->sub_posts ?>
                </strong>
            </li>
			<?php
			if (!empty($order->sub_expiry) && strtotime($order->sub_expiry) != "") {
				$target_timezone = 'Asia/Tehran';
				$expiry = date_i18n('Y-m-d H:i:s', strtotime($order->sub_expiry) + ($cached_gmt_offset * HOUR_IN_SECONDS), false, true, $target_timezone);
				$expiry = date("Y-m-d", strtotime($expiry));
			} else {
				$expiry = "";
			}
			?>
            <li><?php _e("Delay", SAMYAR_TEXT_DOMAIN); ?>:
                <strong><?= ($order->sub_delay == "" || $order->sub_delay == 0) ? __("No Delay", SAMYAR_TEXT_DOMAIN) : $order->sub_delay . " " . __("Minutes", SAMYAR_TEXT_DOMAIN) ?></strong>
            </li>
            <li><?php _e("Expiry", SAMYAR_TEXT_DOMAIN); ?>: <strong><?= $expiry ?></strong></li>

			<?php if ($order->user_note && $can_show_provider): ?>
                <li><?php _e("User Message", SAMYAR_TEXT_DOMAIN); ?>:
                    <button class="button kt-modal-button button-orange kando-show-info" data-modal="info"
                            data-tooltip="<?php _e("Click to view orders", SAMYAR_TEXT_DOMAIN); ?>" data-type="order"
                            data-info="user-note"
                            data-order="<?= $order->id ?>"><?php _e("View Orders", SAMYAR_TEXT_DOMAIN); ?>
                    </button>
                </li>
			<?php endif; ?>
        </ul>
    </td>

	<?php if ($can_show_user_info): ?>
        <td data-title="<?php _e("User Information", SAMYAR_TEXT_DOMAIN); ?>">
			<?php
			$user_info = $users_map[$order->uid] ?? null;
			if ($user_info) {
				echo esc_html($user_info['display_name']) . "<br>";
				echo esc_html($user_info['mobile']);
			} else {
				echo __("Not Available", SAMYAR_TEXT_DOMAIN);
			}
			?>
        </td>
        <td data-title="<?php _e("API Order ID", SAMYAR_TEXT_DOMAIN); ?>">
			<?php echo ($order->api_order_id == 0 || $order->api_order_id == -1) ? "" : esc_html($order->api_order_id) ?>
        </td>
        <td class="order-api-response" data-title="<?php _e("API Response", SAMYAR_TEXT_DOMAIN); ?>">
			<?php echo kando_render_foldable_text(kando_order_visible_note($order), 120, 'order-api-response__text') ?>
        </td>
	<?php endif; ?>

    <td data-title="<?php _e("Creation Date", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo date_i18n('d M Y, H:i', strtotime($order->created_at)) ?>
    </td>
    <td data-title="<?php _e("Update Date", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo date_i18n('d M Y, H:i', strtotime($order->update_at)) ?>
    </td>
    <td data-title="<?php _e("Status", SAMYAR_TEXT_DOMAIN); ?>">
		<?php
		if ($is_normal_cached && in_array($order->status, ['fail', 'error'])) {
			$order->status = 'processing';
		}
		?>
        <span style="display: inline-block;" class="button order-status <?= samyar_status_color($order->status) ?>">
            <?php echo samyar_order_status_title(esc_attr($order->status)); ?>
        </span>
		<?php if ($is_normal_cached && ($order->status === "awaiting")): ?>
            <span class="button button-red repayment-order kt-modal-button" data-modal="repayment"
                  data-id="<?php echo esc_attr($order->id) ?>"><?php _e("Repay", SAMYAR_TEXT_DOMAIN); ?></span>
		<?php endif; ?>
    </td>
    <td data-title="<?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?>">
		<?php if ($order->status === "awaiting_cancel") { ?>
			<?php
			$date2 = new DateTime(date("Y-m-d H:i:s", strtotime("+$cached_delay_time minute", strtotime($order->created_at))));
			?>
            <span class="wating-timer" id="wating-timer-<?= $order->id ?>"></span>
            <script type="text/javascript">
                kando_count_time("<?php echo $date2->format('Y m d H:i:s') ?>", "wating-timer-<?=$order->id?>", "<?php _e("Time remaining to cancel the order", SAMYAR_TEXT_DOMAIN); ?>",)
            </script>
            <span class="button button-red btn-small cancel-order" data-id="<?php echo esc_attr($order->id) ?>"
                  data-tooltip="<?php _e("Cancel", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-ban"></i></span>
            <span class="button button-aqua btn-small fast-send-order" data-id="<?php echo esc_attr($order->id) ?>"
                  data-tooltip="<?php _e("Send Now", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-share-square"></i></span>
		<?php } ?>

		<?php if ($can_edit_order): ?>
            <a href="<?php echo esc_attr(home_url('dashboard/?action=orders&section=edit&id=' . esc_attr($order->id))) ?>">
                <span class="button button-default btn-small" data-tooltip="<?php _e("Edit", SAMYAR_TEXT_DOMAIN); ?>">
                    <i class="fal fa-edit"></i>
                </span>
            </a>
			<?php
			if (in_array($order->status, ["pending", "error", "awaiting"], true)) {
				?>
                <span class="button button-aqua btn-small delete-order" data-id="<?php echo esc_attr($order->id) ?>"
                      data-tooltip="<?php _e("Delete", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-trash"></i></span>
			<?php } ?>
			<?php if ($order->status === "error"): ?>
                <span class="button button-red btn-small resend-order" data-id="<?php echo esc_attr($order->id) ?>"
                      data-tooltip="<?php _e("Resend", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-redo"></i></span>
			<?php endif; ?>

			<?php if ((int)$order->api_order_id > 0 && (int)$order->api_provider_id > 0): ?>
                <span class="button button-blue btn-small kt-modal-button kando-show-info" data-modal="info"
                      data-order="<?php echo esc_attr($order->id) ?>" data-type="status"
                      data-tooltip="<?php _e("Check order status with provider", SAMYAR_TEXT_DOMAIN); ?>"><i
                            class="fas fa-info-circle"></i></span>
			<?php endif; ?>
		<?php endif; ?>

        <span class="button button-red btn-small kt-modal-button kando-show-info" data-modal="info"
              data-order="<?php echo esc_attr($order->id) ?>" data-type="payments"
              data-tooltip="<?php _e("Transaction History", SAMYAR_TEXT_DOMAIN); ?>"><i
                    class="fal fa-envelope-open-dollar"></i></span>

        <a href="<?php echo esc_attr(home_url('dashboard/?action=tickets&section=new&order-id=' . esc_attr($order->id))) ?>"><span
                    class="button button-violet btn-small"
                    data-tooltip="<?php _e("Send a ticket related to this order", SAMYAR_TEXT_DOMAIN); ?>"><i
                        class="fal fa-ticket"></i></span></a>
    </td>
</tr>