<?php
/**
 * @var object $order
 * @var object|null $provider
 * @var array $stranslates
 * @var array $services_map
 * @var array $order_meta_map
 * @var array $users_map
 * @var string $cached_date_format
 * @var string $cached_time_format
 * @var int $cached_delay_time
 * @var bool $can_show_provider
 * @var bool $can_edit_order
 * @var bool $is_normal_cached
 */

use samyar\serviceController;

$options = settingsController::getInstance();
?>
<tr id="order-<?php echo esc_attr($order->id) ?>">

    <td data-title="<?php _e("ID", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo esc_attr($order->id) ?>
    </td>
    <td data-title="<?php _e("Details", SAMYAR_TEXT_DOMAIN); ?>">
		<?php
		// خواندن سرویس از رم (O(1))
		$service = $services_map[$order->service_id] ?? null;
		?>
        <ul class="order-details">
			<?php if ($service): ?>
                <li><?php _e("Service", SAMYAR_TEXT_DOMAIN); ?>: <?php echo esc_attr($service->id) ?> - <?php echo esc_attr(serviceController::getInstance()->get_title($stranslates, $service)) ?></li>
			<?php endif; ?>

			<?php if ($can_show_provider): ?>
				<?php if ($order->api_provider_id !== "0" && $provider): ?>
                    <li><?php _e("Provider", SAMYAR_TEXT_DOMAIN); ?>: <?php echo esc_attr($provider->name) ?> (<?= $provider->id ?>)</li>
				<?php else: ?>
                    <li><?php _e("Provider", SAMYAR_TEXT_DOMAIN); ?>: <?php _e("Manual", SAMYAR_TEXT_DOMAIN); ?></li>
				<?php endif; ?>

                <li>
					<?php _e("Order Registration Type", SAMYAR_TEXT_DOMAIN); ?>:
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

            <li><?php _e("Link", SAMYAR_TEXT_DOMAIN); ?>: <?php
				if (filter_var($order->link, FILTER_VALIDATE_URL)) {
					echo '<a class="CopyToClipBoard2" href="' . esc_attr($order->link) . '" target="_blank"><i class="fal fa-copy"></i> ' . samyar_truncate_string($order->link, 35) . '</a>';
				} else {
					echo samyar_truncate_string($order->link, 35);
				}

				// خواندن متاهای کاربردی از رم
				$followers = $order_meta_map[$order->id]['followers'] ?? '';
				$following = $order_meta_map[$order->id]['following'] ?? '';
				$likes     = $order_meta_map[$order->id]['like'] ?? '';
				$views     = $order_meta_map[$order->id]['views'] ?? '';
				$comments  = $order_meta_map[$order->id]['comments'] ?? '';

				if ($followers) echo '<br>' . __("Followers", SAMYAR_TEXT_DOMAIN) . ': ' . number_format($followers);
				if ($following) echo '<br>' . __("Following", SAMYAR_TEXT_DOMAIN) . ': ' . number_format($following);
				if ($likes) echo '<br>' . __("Likes", SAMYAR_TEXT_DOMAIN) . ': ' . number_format($likes);
				if ($views) echo '<br>' . __("Views", SAMYAR_TEXT_DOMAIN) . ': ' . number_format($views);
				if ($comments) echo '<br>' . __("Comments", SAMYAR_TEXT_DOMAIN) . ': ' . number_format($comments);
				?>
            </li>

			<?php
			$quantity_by_gift = $order_meta_map[$order->id]['quantity_by_gift'] ?? NULL;
			?>
            <li><?php _e("Quantity", SAMYAR_TEXT_DOMAIN); ?>: <?php echo esc_attr($order->dripfeed_quantity) ?></li>
            <li><?php _e("Amount", SAMYAR_TEXT_DOMAIN); ?>: <?php echo number_format_i18n(esc_attr((int)$order->charge)) ?> <?php kando_get_currency_base_text() ?></li>

			<?php if ($can_show_provider): ?>
                <li>(<span style="color:#f58"><?php _e("Cost", SAMYAR_TEXT_DOMAIN); ?></span>/<span style="color:#3ca235"><?php _e("Profit", SAMYAR_TEXT_DOMAIN); ?></span>): (<span
                            style="color:#3ca235"><?php echo number_format_i18n(esc_attr((int)$order->profit)) ?></span>/<span
                            style="color:#f58"><?php echo number_format_i18n(esc_attr((int)$order->formal_charge)) ?></span>) <?php kando_get_currency_base_text() ?>
                </li>
			<?php endif; ?>

			<?php
			$real_runs = !empty($order->sub_response_orders) ? kando_get_value($order->sub_response_orders, 'runs') : 0;
			?>
            <li><?php _e("Runs", SAMYAR_TEXT_DOMAIN); ?>:
                <strong>
                    <a href="<?= esc_attr(home_url('dashboard/?action=dripfeeds&section=drips&main-id=' . esc_attr($order->id))) ?>"><?=$real_runs?></a> / <?=$order->runs?>
                </strong>
            </li>
            <li><?php _e("Interval", SAMYAR_TEXT_DOMAIN); ?>: <strong><?=$order->dripfeed_interval?></strong></li>
            <li><?php _e("Total Quantity", SAMYAR_TEXT_DOMAIN); ?>: <strong><?=$order->runs * $order->dripfeed_quantity?></strong></li>

			<?php if ($order->user_note && $can_show_provider): ?>
                <li><?php _e("User Message", SAMYAR_TEXT_DOMAIN); ?>:
                    <button class="button kt-modal-button button-orange kando-show-info" data-modal="info" data-tooltip="<?php _e("Click to view user message", SAMYAR_TEXT_DOMAIN); ?>" data-type="order"
                            data-info="user-note" data-order="<?= $order->id ?>"><?php _e("Click", SAMYAR_TEXT_DOMAIN); ?>
                    </button>
                </li>
			<?php endif; ?>

			<?php
			switch ($order->service_type) {
				case 'custom_comments':
				case 'custom_comments_package':
					?>
                    <li><?php _e("Comments", SAMYAR_TEXT_DOMAIN); ?>:
                        <button class="button kt-modal-button button-blue kando-show-info" data-modal="info" data-tooltip="<?php _e("Click to view comments", SAMYAR_TEXT_DOMAIN); ?>" data-type="order"
                                data-info="comments" data-order="<?= $order->id ?>"><?php _e("Click", SAMYAR_TEXT_DOMAIN); ?>
                        </button>
                    </li>
					<?php break;
				case 'mentions_with_hashtags':
					?>
                    <li><?php _e("Usernames", SAMYAR_TEXT_DOMAIN); ?>:
                        <button class="button kt-modal-button button-blue kando-show-info" data-modal="info" data-tooltip="<?php _e("Click to view usernames", SAMYAR_TEXT_DOMAIN); ?>" data-type="order"
                                data-info="usernames" data-order="<?= $order->id ?>"><?php _e("Usernames", SAMYAR_TEXT_DOMAIN); ?>
                        </button>
                    </li>
                    <li><?php _e("Hashtags", SAMYAR_TEXT_DOMAIN); ?>:
                        <button class="button kt-modal-button button-blue kando-show-info" data-modal="info" data-tooltip="<?php _e("Click to view hashtags", SAMYAR_TEXT_DOMAIN); ?>" data-type="order"
                                data-info="hashtags" data-order="<?= $order->id ?>"><?php _e("Hashtags", SAMYAR_TEXT_DOMAIN); ?>
                        </button>
                    </li>
					<?php break;
				case 'mentions_custom_list':
				case 'mentions':
					?>
                    <li><?php _e("Usernames", SAMYAR_TEXT_DOMAIN); ?>:
                        <button class="button kt-modal-button button-blue kando-show-info" data-modal="info" data-tooltip="<?php _e("Click to view usernames", SAMYAR_TEXT_DOMAIN); ?>" data-type="order"
                                data-info="mentions_usernames" data-order="<?= $order->id ?>"><?php _e("Usernames", SAMYAR_TEXT_DOMAIN); ?>
                        </button>
                    </li>
					<?php break;
				case 'mentions_hashtag':
					?>
                    <li><?php _e("Hashtags", SAMYAR_TEXT_DOMAIN); ?>:
                        <button class="button kt-modal-button button-blue kando-show-info" data-modal="info" data-tooltip="<?php _e("Click to view hashtags", SAMYAR_TEXT_DOMAIN); ?>" data-type="order"
                                data-info="hashtag" data-order="<?= $order->id ?>"><?php _e("Hashtags", SAMYAR_TEXT_DOMAIN); ?>
                        </button>
                    </li>
					<?php break;
				case 'mentions_user_followers':
				case 'comment_likes':
					?>
                    <li><?php _e("Username", SAMYAR_TEXT_DOMAIN); ?>:
                        <button class="button kt-modal-button button-blue kando-show-info" data-modal="info" data-tooltip="<?php _e("Click to view username", SAMYAR_TEXT_DOMAIN); ?>" data-type="order"
                                data-info="username" data-order="<?= $order->id ?>"><?php _e("Username", SAMYAR_TEXT_DOMAIN); ?>
                        </button>
                    </li>
					<?php break;
				case 'mentions_media_likers':
					?>
                    <li><?php _e("Media Link", SAMYAR_TEXT_DOMAIN); ?>: <?php
						if (filter_var($order->media, FILTER_VALIDATE_URL)) {
							echo '<a href="' . esc_attr($order->media) . '" target="_blank">' . samyar_truncate_string($order->media, 35) . '</a>';
						} else {
							echo samyar_truncate_string($order->media, 35);
						}
						?></li>
					<?php break;
			}
			?>

			<?php if ($order->is_drip_feed || ($service && $service->type === "subscriptions")) { ?>
                <li>
					<?php
					if ($order->is_drip_feed) {
						echo '<a href="' . esc_attr(home_url('dashboard/?action=dripfeeds&section=drips&main-id=' . esc_attr($order->id))) . '" class="button button-blue badge-error-orders" data-tooltip="' . __("Click to view orders", SAMYAR_TEXT_DOMAIN) . '" data-type="order" data-info="comments" data-order="' . $order->id . '">' . __("View Parts", SAMYAR_TEXT_DOMAIN) . '</a>';
					} elseif ($service && $service->type === "subscriptions") {
						echo '<a href="' . esc_attr(home_url('dashboard/?action=subscriptions&section=subscription&main-id=' . esc_attr($order->id))) . '" class="button button-blue badge-error-orders" data-tooltip="' . __("Click to view orders", SAMYAR_TEXT_DOMAIN) . '" data-type="order" data-info="comments" data-order="' . $order->id . '">' . __("Click", SAMYAR_TEXT_DOMAIN) . '</a>';
					}
					?>
                </li>
			<?php } ?>
        </ul>
    </td>
    <td data-title="<?php _e("Creation Date", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo date_i18n($cached_date_format . ' ' . $cached_time_format, strtotime($order->created_at)) ?>
    </td>
    <td data-title="<?php _e("Update Date", SAMYAR_TEXT_DOMAIN); ?>">
		<?php echo date_i18n($cached_date_format . ' ' . $cached_time_format, strtotime($order->update_at)) ?>
    </td>
	<?php if (isset($can_show_user_info) && $can_show_user_info): ?>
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
        <td data-title="<?php _e("Order ID in API", SAMYAR_TEXT_DOMAIN); ?>">
			<?php echo ($order->api_order_id == 0 || $order->api_order_id == -1) ? "" : esc_html($order->api_order_id) ?>
        </td>
        <td class="order-api-response" data-title="<?php _e("API Response", SAMYAR_TEXT_DOMAIN); ?>">
			<?php echo kando_render_foldable_text(kando_order_visible_note($order), 120, 'order-api-response__text') ?>
        </td>
	<?php endif; ?>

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
            <span class="button button-red repayment-order kt-modal-button" data-modal="repayment" data-id="<?php echo esc_attr($order->id) ?>"><?php _e("Repay", SAMYAR_TEXT_DOMAIN); ?></span>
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
            <span class="button button-red btn-small cancel-order" data-id="<?php echo esc_attr($order->id) ?>" data-tooltip="<?php _e("Cancel", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-ban"></i></span>
            <span class="button button-aqua btn-small fast-send-order" data-id="<?php echo esc_attr($order->id) ?>" data-tooltip="<?php _e("Send Now", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-share-square"></i></span>
		<?php } ?>

		<?php if ($can_edit_order): ?>
            <a href="<?php echo esc_attr(home_url('dashboard/?action=orders&section=edit&id=' . esc_attr($order->id))) ?>">
                <span class="button button-default btn-small" data-tooltip="<?php _e("Edit", SAMYAR_TEXT_DOMAIN); ?>">
                    <i class="fal fa-edit"></i>
                </span>
            </a>
			<?php
			$status = ["pending", "error", "awaiting"];
			if (in_array($order->status, $status, true)) {
				?>
                <span class="button button-aqua btn-small delete-order" data-id="<?php echo esc_attr($order->id) ?>" data-tooltip="<?php _e("Delete", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-trash"></i></span>
			<?php } ?>
			<?php if ($order->status === "error"): ?>
                <span class="button button-red btn-small resend-order" data-id="<?php echo esc_attr($order->id) ?>" data-tooltip="<?php _e("Resend", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-redo"></i></span>
			<?php endif; ?>

			<?php if ((int)$order->api_order_id > 0 && (int)$order->api_provider_id > 0): ?>
                <span class="button button-blue btn-small kt-modal-button kando-show-info" data-modal="info" data-order="<?php echo esc_attr($order->id) ?>" data-type="status"
                      data-tooltip="<?php _e("Check order status with provider", SAMYAR_TEXT_DOMAIN); ?>"><i class="fas fa-info-circle"></i></span>
			<?php endif; ?>
		<?php endif; ?>

        <span class="button button-red btn-small kt-modal-button kando-show-info" data-modal="info" data-order="<?php echo esc_attr($order->id) ?>" data-type="payments"
              data-tooltip="<?php _e("Transaction History", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-envelope-open-dollar"></i></span>

        <a href="<?php echo esc_attr(home_url('dashboard/?action=tickets&section=new&order-id=' . esc_attr($order->id))) ?>"><span class="button button-violet btn-small"
                                                                                                                                   data-tooltip="<?php _e("Send ticket related to this order", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-ticket"></i></span></a>
    </td>
</tr>