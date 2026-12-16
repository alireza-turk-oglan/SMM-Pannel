<?php
use samyar\priceController;

// =================================================================
// ★★ فاز صفر: کش کردن دسترسی‌های مدیر خارج از حلقه (جلوگیری از افت CPU) ★★
// =================================================================
$can_edit_service           = kando_user_can('edit_service');
$can_show_service_type      = kando_user_can('show_service_type');
$can_show_original_price    = kando_user_can('show_original_price');
$can_show_service_log       = kando_user_can('show_service_log');
$can_delete_service         = kando_user_can('delete_service');
$enable_new_tag_service     = (bool) kando_get_option('enable-new-tag-service', 1);
$enable_single_service_page = (bool) kando_get_option('enable-single-service-page', 1);
$show_single_service_btn    = (bool) kando_get_option('show-single-service-btn', 1);
$seven_days_ago             = time() - (7 * 86400); // زمان ۷ روز پیش
$is_logged_in               = is_user_logged_in();
$current_uid                = get_current_user_id();

if ($categories) {
	foreach ($categories as $cate_id => $category) {
		$category_is_active = 1;
		if ($can_edit_service && !$category['category_status']) {
			$category_is_active = 0;
		}
		?>
        <div class="dashboard-posts-box dashboard-tickets-box service-category" data-category="<?= $category['category_id'] ?>" data-platform="<?= $category['category_platform'] ?>">
        <?php if (empty($hide_category_title)): ?>
            <div class="dashboard-posts-title-holder">
                <h5 class="dashboard-posts-title">
					<?php if ($category['category_icon']): ?><i class="<?php echo esc_attr($category['category_icon']); ?>"></i>&nbsp;<?php endif; ?>
					<?php echo esc_html($category['category_name']); ?>
					<?php if (!$category_is_active): ?><span style="color:#ff7070"><?php _e("(Inactive)", SAMYAR_TEXT_DOMAIN); ?></span><?php endif; ?>
                </h5>
				<?php if ($can_edit_service): ?>
                    <label class="custom-switch">
                        <input type="checkbox" name="disable-category" data-type="category" data-id="<?php echo esc_attr($category['category_id']); ?>" class="ajax-switch custom-switch-input" data-toggle="collapse" aria-expanded="false" <?php echo checked($category['category_status'], 1); ?>>
                        <span class="custom-switch-indicator"></span>
                    </label>
				<?php endif; ?>
            </div>
        <?php endif; ?>
            <div class="dashboard-posts-list">
				<?php if (count($category['services']) > 0): ?>
                    <table class="shop_table shop_table_responsive">
                        <thead>
                        <tr>
							<?php if ($can_edit_service): ?>
                                <th id="cb">
                                    <input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-category-<?= $category['category_id'] ?>" name="cb-select-category-<?= $category['category_id'] ?>">
                                    <label class="kando-cb-label" for="cb-select-category-<?= $category['category_id'] ?>"></label>
                                </th>
							<?php endif; ?>
                            <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Name", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Description", SAMYAR_TEXT_DOMAIN); ?></span></th>
							<?php if ($can_show_service_type): ?>
                                <th><span class="nobr"><?php _e("Type", SAMYAR_TEXT_DOMAIN); ?></span></th>
							<?php endif; ?>
                            <th><span class="nobr"><?php _e("Price per 1000 pcs", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Min/Max", SAMYAR_TEXT_DOMAIN); ?></span></th>
							<?php if ($settings['enable_average_time'] == 1): ?>
                                <th><span class="nobr"><?php _e("Estimated time to complete 1000 units", SAMYAR_TEXT_DOMAIN); ?></span></th>
							<?php endif; ?>
							<?php if ($can_edit_service): ?>
                                <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
							<?php endif; ?>
                            <th><span class="nobr"><?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        </tr>
                        </thead>
                        <tbody>
						<?php
						$prices = $prices_all ?? priceController::calculatePricesBatch($category['services'], $current_uid);
						$OriginalPrices = $original_prices_all ?? priceController::calculateOriginalPricesBatch($category['services']);

						$mergedList = [];
						foreach ($category['services'] as $service) {
							$id = $service->id;
							if (isset($prices[$id])) {
								$mergedList[] = (object)array_merge((array)$service, $prices[$id]);
							} else {
								$mergedList[] = $service;
							}
						}

						if ($settings['sort_by'] === "price") { usort($mergedList, "kando_com_price2"); } else { usort($mergedList, "kando_com_order2"); }

						$original_services_by_id = [];
						foreach ($category['services'] as $original_service) {
							$original_services_by_id[$original_service->id] = $original_service;
						}

						foreach ($mergedList as $service):
							$service = (object)$service;
							$row_class = '';
							$inactive_reason_text = '';

							if (!$category_is_active) {
								$row_class = 'inactive-row';
								$inactive_reason_text = __('Category disable', SAMYAR_TEXT_DOMAIN);
							} elseif (isset($service->api_provider_id) && $service->api_provider_id != 0 && isset($service->provider_status) && $service->provider_status != 1) {
								$row_class = 'inactive-row';
								$inactive_reason_text = __('Provider disable', SAMYAR_TEXT_DOMAIN);
							} elseif ($service->status != 1) {
								$row_class = 'inactive-row';
								$inactive_reason_text = __('Service disable', SAMYAR_TEXT_DOMAIN);
							}

							$provider_currency = $service->provider_currency ?? $service->currency ?? '';
							$service_fav = esc_attr($service->is_favorite);
							$active = $service_fav ? 'active' : '';
							?>
                            <tr id="service-<?php echo esc_attr($service->id); ?>" data-category="<?= $category['category_id'] ?>" data-service-id="<?php echo esc_attr($service->id); ?>" data-service-name="<?php echo esc_attr($service->name); ?>" data-status="<?php echo esc_attr($service->status); ?>" data-fav="<?= $service_fav ?>" class="<?php echo $row_class; ?>">
								<?php if ($can_edit_service): ?>
                                    <td data-title="<?php _e("Select", SAMYAR_TEXT_DOMAIN); ?>">
                                        <input type="checkbox" class="kando-cb-checkbox" value="1" id="cb-select-<?php echo esc_attr($service->id); ?>" name="cb-select-<?php echo esc_attr($service->id); ?>">
                                        <label class="kando-cb-label" for="cb-select-<?php echo esc_attr($service->id); ?>"></label>
										<?php if ($inactive_reason_text): ?><span class="inactive-message-in-cell"><?php echo $inactive_reason_text; ?></span><?php endif; ?>
                                    </td>
								<?php endif; ?>

                                <td data-title="<?php _e("ID", SAMYAR_TEXT_DOMAIN); ?>"><?php echo esc_attr($service->id); ?></td>
                                <td data-title="<?php _e("Name", SAMYAR_TEXT_DOMAIN); ?>">
									<?php
									$cancel = $service->cancel ? "⛔" : "";
									$refill = $service->refill ? '<span class="text-success">♻</span>' : '';
									$new = "";
									if ($enable_new_tag_service && strtotime($service->created_at) > $seven_days_ago) {
										$new = '<span class="button service-tag button-red">' . __('new', SAMYAR_TEXT_DOMAIN) . '</span>';
									}
									echo esc_attr($service->name) . " $cancel $refill $new";
									?>
                                </td>

                                <td data-title="<?php _e("Description", SAMYAR_TEXT_DOMAIN); ?>">
									<?php if ($service->description): $description = kando_filter_description($service->description); ?>
                                        <span class="kt-modal-button button button-blue samyar-show-description-service" data-modal="show-description" data-desc="<?= esc_html($description) ?>" data-id="<?php echo esc_attr($service->id); ?>"><?php _e("Description", SAMYAR_TEXT_DOMAIN); ?></span>
									<?php else: ?>-<?php endif; ?>
                                </td>

								<?php if ($can_show_service_type): ?>
                                    <td data-title="<?php _e('Type', SAMYAR_TEXT_DOMAIN); ?>">
										<?php if ($service->api_provider_id): ?>
                                            <li><?= esc_attr($service->provider_name); ?> (<?= esc_html($service->api_provider_id); ?>)
												<?php if ($service->api_service_id): echo '<br><b>' . esc_attr($service->api_service_id) . ' <span data-tooltip="' . esc_attr(__('Service ID in the provider', SAMYAR_TEXT_DOMAIN)) . '"><i class="fal fa-info-circle"></i></span> </b>'; endif; ?></li>
										<?php else: ?><li><?php _e('Manual', SAMYAR_TEXT_DOMAIN); ?></li><?php endif; ?>
                                    </td>
								<?php endif; ?>

                                <td data-title="<?php _e("Price per 1000 pcs", SAMYAR_TEXT_DOMAIN); ?>">
									<?php echo $prices[$service->id]['price_for_show_formatted']; ?>
									<?php if ($can_show_original_price && $service->original_price): ?>
                                        <br><b><?php echo $OriginalPrices[$service->id]['price_for_show_formatted']; ?> <span data-tooltip="<?php echo esc_attr(__('Price in the provider', SAMYAR_TEXT_DOMAIN) . ' (' . priceController::formatNumber($service->original_price) . ' ' . $provider_currency . ')'); ?>"><i class="fal fa-info-circle"></i></span></b>
									<?php endif; ?>
									<?php if ($settings['representation_active']==1 && $settings['show_price_representation']==1 && $service->disable_representation === "0"):
										$RepresentationPrices = priceController::calculateRepresentationPrices($original_services_by_id[$service->id], [$original_services_by_id[$service->id]]);
										if ($settings['show_price_representation_type'] == 1): ?>
                                            <div class="kando-tooltip-container"><i class="fal fa-info-circle" style="color: #8d81e6;margin-right: 7px;"></i><div class="kando-tooltip-content"><?php _e('Package prices:', SAMYAR_TEXT_DOMAIN); ?> <br><span><?php _e('Golden Package:', SAMYAR_TEXT_DOMAIN); ?> (<?= $RepresentationPrices['gold']['price_for_show_formatted'] ?? '' ?>) <br><?php _e('Silver Package:', SAMYAR_TEXT_DOMAIN); ?> (<?= $RepresentationPrices['silver']['price_for_show_formatted'] ?? '' ?>) <br><?php _e('Bronze Package:', SAMYAR_TEXT_DOMAIN); ?> (<?= $RepresentationPrices['bronze']['price_for_show_formatted'] ?? '' ?>) <br></span></div></div>
										<?php else: ?>
                                            <ul class="order-details"><li style="text-align: center;"><?php _e('Package prices', SAMYAR_TEXT_DOMAIN); ?></li><li style="font-size: 11px;"><?php _e('Golden Package:', SAMYAR_TEXT_DOMAIN); ?> (<?= $RepresentationPrices['gold']['price_for_show_formatted'] ?? '' ?>)</li><li style="font-size: 11px;"><?php _e('Silver Package:', SAMYAR_TEXT_DOMAIN); ?> (<?= $RepresentationPrices['silver']['price_for_show_formatted'] ?? '' ?>)</li><li style="font-size: 11px;"><?php _e('Bronze Package:', SAMYAR_TEXT_DOMAIN); ?> (<?= $RepresentationPrices['bronze']['price_for_show_formatted'] ?? '' ?>)</li></ul>
										<?php endif; ?>
									<?php endif; ?>
                                </td>

                                <td data-title="<?php _e("Min/Max", SAMYAR_TEXT_DOMAIN); ?>">
									<?php echo is_rtl() ? number_format_i18n(esc_attr($service->max)) . '/' . number_format_i18n(esc_attr($service->min)) : number_format_i18n(esc_attr($service->min)) . '/' . number_format_i18n(esc_attr($service->max)); ?>
                                </td>

								<?php if ($settings['enable_average_time'] == 1): ?>
                                    <td data-title="<?php _e("Estimated time to complete 1000 units", SAMYAR_TEXT_DOMAIN); ?>">
										<?php echo isset($prefetched_ave_times[$service->id]) && $prefetched_ave_times[$service->id] !== false ? esc_html($prefetched_ave_times[$service->id]) : ''; ?>
                                    </td>
								<?php endif; ?>

								<?php if ($can_edit_service): ?>
                                    <td data-title="<?php _e("Status", SAMYAR_TEXT_DOMAIN); ?>">
                                        <label class="custom-switch"><input type="checkbox" name="disable-service" data-type="service" data-id="<?php echo esc_attr($service->id); ?>" class="ajax-switch custom-switch-input" data-toggle="collapse" aria-expanded="false" <?php echo checked($service->status, 1); ?>><span class="custom-switch-indicator"></span></label>
                                    </td>
								<?php endif; ?>

                                <td data-title="<?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?>">
									<?php if ($enable_single_service_page && $show_single_service_btn): ?>
                                        <a href="<?php echo esc_url(\samyar\servicePageController::get_service_url($service->id, $service->name)); ?>" target="_blank"><span class="button button-default btn-small" data-tooltip="<?php _e("View", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-eye"></i></span></a>
									<?php endif; ?>
									<?php if ($is_logged_in || $settings['enable_order_btn_notloginuser'] == 1): ?>
                                        <a href="<?php echo esc_attr(home_url('dashboard/?action=orders&section=new&cat_id=' . esc_attr($cate_id) . '&service-id=' . esc_attr($service->id))); ?>" rel="nofollow"><span class="button button-default kt-modal-button samyar-show-order-form" data-modal="send-package" data-service="<?php echo esc_attr($service->id); ?>" data-cat="<?php echo esc_attr($cate_id); ?>" data-type="fast-order" data-tooltip="<?php _e("Order", SAMYAR_TEXT_DOMAIN); ?>"><?php _e("Order", SAMYAR_TEXT_DOMAIN); ?></span></a>
									<?php endif; ?>
									<?php if ($can_edit_service): ?>
                                        <a href="<?php echo esc_attr(home_url('dashboard/?action=services&section=edit&id=' . esc_attr($service->id))); ?>"><span class="button button-default btn-small" data-tooltip="<?php _e("Edit", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-edit"></i></span></a>
									<?php endif; ?>
									<?php if ($can_show_service_log): ?>
                                        <a href="<?php echo esc_attr(home_url('dashboard/?action=services&section=log&id=' . esc_attr($service->id))); ?>"><span class="button button-default btn-small" data-tooltip="<?php _e("Service Report", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-clipboard-list"></i></span></a>
									<?php endif; ?>
									<?php if ($can_delete_service): ?>
                                        <span class="button button-aqua btn-small delete-service" data-id="<?php echo esc_attr($service->id); ?>" data-tooltip="<?php _e("Delete", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-trash"></i></span>
									<?php endif; ?>
                                </td>
                            </tr>
						<?php endforeach; ?>
                        </tbody>
                    </table>
				<?php else: ?>
                    <span class="services-notfound"><?php _e("No service has been added yet", SAMYAR_TEXT_DOMAIN); ?></span>
				<?php endif; ?>
            </div>
        </div>
	<?php }
} else {
	include(__DIR__ . '/not-found.php');
}
?>