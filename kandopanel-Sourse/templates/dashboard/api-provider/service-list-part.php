<?php
// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// Pre-fetching wp_kses و انهدام N+1 توابع پردازش رشته در حلقه
// ======================================================================

// 1. کش کردن نماد ارز پروایدر (خارج از حلقه)
$currency_text = get_currency_text($provider->base_currency, false);

// 2. تبدیل آرایه جستجوی سرویس‌های موجود در سایت به Hash Map (O(1)) برای نابود کردن in_array سنگین
$services_in_site_map = !empty($services_in_site) ? array_flip($services_in_site) : [];

// 3. Pre-fetching و فیلتر کردن توضیحات سرویس‌ها قبل از حلقه اصلی
// تابع wp_kses بسیار سنگین است و نباید در حلقه HTML اجرا شود
$filtered_descs = [];
$filtered_descs_newline = [];
if ($services) {
	foreach ($services as $service) {
		$sid = $service['service'];
		if (isset($service['desc']) && $service['desc']) {
			$filtered_descs[$sid] = kando_filter_description($service['desc']);
			$filtered_descs_newline[$sid] = kando_filter_description($service['desc'], true);
		} else {
			$filtered_descs[$sid] = '';
			$filtered_descs_newline[$sid] = '';
		}
	}
}
?>

<div class="dashboard-posts-box dashboard-tickets-box service-category-group" style="margin-top: 10px">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">
            <input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-category-<?= $c ?>"
                   name="cb-select-category-<?= $c ?>">
            <label class="kando-cb-label" for="cb-select-category-<?= $c ?>"></label>
        </h5>
        <h5 class="dashboard-posts-title category-name-in-provider"><?php echo $category_name ?></h5>
    </div>
    <div class="dashboard-posts-list">
		<?php

		if ($services):
			?>

            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th id="cb">
                        <!--                            <input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-category--->
						<?php //= $c
						?><!--"-->
                        <!--                                   name="cb-select-category---><?php //= $c
						?><!--">-->
                        <!--                            <label class="kando-cb-label" for="cb-select-category--->
						<?php //= $c
						?><!--"></label>-->
                    </th>
                    <th><span class="nobr"><?php _e('ID', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Name', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Description', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Price', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>

                <tbody>
				<?php
				foreach ($services as $service):
					$sid = $service['service'];
					$cancel = $service['cancel'] ?? 0;

					// 4. استفاده از هش‌مپ (O(1)) به جای in_array (O(N))
					$added_to_site = isset($services_in_site_map[$sid]) ? "added" : "";

					// 5. پردازش‌های رشته‌ای را یکبار در متغیر می‌ریزیم تا در HTML چندبار اجرا نشوند
					$rate_clean = esc_attr(str_replace(array(',', '،'), '', $service['rate']));
					$type_clean = esc_attr(strtolower(str_replace(" ", "_", $service['type'])));
					$desc_html = $filtered_descs[$sid];
					$desc_newline = $filtered_descs_newline[$sid];
					?>
                    <tr id="service-<?php echo esc_attr($sid) ?>" class="service-item-in-provider">

                        <td class="<?= $added_to_site ?>" data-title="<?php _e("Select", SAMYAR_TEXT_DOMAIN); ?>">
                            <input type="checkbox" class="kando-cb-checkbox" value="1"
                                   id="cb-select-<?php echo esc_attr($sid); ?>"
                                   name="services[<?php echo esc_attr($sid); ?>]">
                            <label class="kando-cb-label"
                                   for="cb-select-<?php echo esc_attr($sid); ?>"></label>
                        </td>
                        <td data-title="<?php _e('ID', SAMYAR_TEXT_DOMAIN); ?>" class="service-id-in-provider">
							<?php echo esc_attr($sid) ?>
                        </td>
                        <td data-title="<?php _e('Name', SAMYAR_TEXT_DOMAIN); ?>">
                            <span class="service-name"><?php echo esc_attr($service['name']) ?></span>
                        </td>
                        <td data-title="<?php _e('Description', SAMYAR_TEXT_DOMAIN); ?>">
							<?php if ($desc_html): ?>
                                <span class="kt-modal-button button button-default samyar-show-description-service-local"
                                      data-modal="show-description"
                                      data-desc="<?php echo esc_html($desc_html) ?>"><?php _e('Description', SAMYAR_TEXT_DOMAIN); ?></span>

							<?php
							else:
								echo "-";
							endif; ?>
                        </td>
                        <td data-title="<?php _e('Price', SAMYAR_TEXT_DOMAIN); ?>">
							<?php
							if ($provider->base_currency === "USD") {
								echo esc_attr(str_replace(array('.'), '/', $service['rate'])) ?>
                                &nbsp;<?php echo $currency_text;
							} else {
								echo number_format_i18n($rate_clean) ?>&nbsp;<?php echo $currency_text;
							}
							?>
                        </td>
                        <td data-title="<?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?>">
                            <div class="header-phone-holder">
                                <i class="kt-modal-buttonactive" data-modal="service"></i>
                            </div>

                            <span class="kt-modal-button button button-default btn-small add_service_from_list"
                                  data-modal="service" data-tooltip="<?php _e('Add', SAMYAR_TEXT_DOMAIN); ?>"
                                  data-provider="<?php echo esc_attr($provider->id) ?>"
                                  data-service="<?php echo esc_attr($sid) ?>"
                                  data-name="<?php echo esc_attr($service['name']) ?>"
                                  data-category="<?php echo esc_attr($service['category']) ?>"
                                  data-rate="<?php echo $rate_clean ?>"
                                  data-min="<?php echo esc_attr($service['min']) ?>"
                                  data-max="<?php echo esc_attr($service['max']) ?>"
                                  data-type="<?php echo $type_clean ?>"
                                  data-desc="<?= esc_html($desc_newline) ?>"
                                  data-dripfeed="<?php echo esc_attr($service['dripfeed']) ?>"
                                  data-refill="<?php echo esc_attr($service['refill']) ?>"
                                  data-cancel="<?php echo esc_attr($cancel) ?>"
                                  data-brand="<?php echo esc_attr($service['brand']) ?>"
                                  data-currency="<?php echo $currency_text ?>"
                            ><i class="fal fa-plus"></i></span>

                        </td>
                    </tr>
				<?php endforeach; ?>
                </tbody>
            </table>
		<?php
		else:
			?>
            <span class="services-notfound"><?php _e('No services available for this category', SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
</div>