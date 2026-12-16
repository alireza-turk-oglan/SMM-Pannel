<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <h6 class="dashboard-posts-title"></h6>
    </div>
    <div class="dashboard-posts-list">
        <div class="kt-row service-info-container">
			<?php

			$services = array(
				array(
					'label' => __('Min', SAMYAR_TEXT_DOMAIN),
					'icon' => 'elegant-icon arrow_carrot-down',
					'text' => '<span data-id="serviceMin">-</span>',
					'option_name' => 'enable-service-min'
				),
				array(
					'label' => __('Max', SAMYAR_TEXT_DOMAIN),
					'icon' => 'elegant-icon arrow_carrot-up',
					'text' => '<span data-id="serviceMax">-</span>',
					'option_name' => 'enable-service-max'
				),
				array(
					'label' => __('Quality', SAMYAR_TEXT_DOMAIN),
					'icon' => 'elegant-icon icon_star',
					'text' => '<span data-id="serviceQuality">-</span>',
					'option_name' => 'enable-service-quality'
				),
				array(
					'label' => __('Speed', SAMYAR_TEXT_DOMAIN),
					'icon' => 'elegant-icon icon_shield',
					'text' => '<span data-id="serviceSpeed">-</span>',
					'option_name' => 'enable-service-speed'
				),
				array(
					'label' => __('Refill', SAMYAR_TEXT_DOMAIN),
					'icon' => 'elegant-icon icon_check',
					'text' => '<span data-id="serviceRefill">-</span>',
					'option_name' => 'enable-service-refill'
				),
				array(
					'label' => __('Link', SAMYAR_TEXT_DOMAIN),
					'icon' => 'elegant-icon icon_link_alt',
					'text' => '<span data-id="serviceLink">-</span>',
					'option_name' => 'enable-service-link'
				),
				array(
					'label' => __('Cancel Button', SAMYAR_TEXT_DOMAIN),
					'icon' => 'elegant-icon icon_stop_alt',
					'text' => '<span id="cancel_text">-</span>',
					'option_name' => 'enable-service-cancel-button'
				),
				array(
					'label' => __('Refill Button', SAMYAR_TEXT_DOMAIN),
					'icon' => 'elegant-icon icon_refresh',
					'text' => '<span id="refill_text">-</span>',
					'option_name' => 'enable-service-refill-button'
				),
			);

			// 1. پیش‌فرچ تنظیمات به صورت گروهی قبل از حلقه
			$cached_options = [];
			foreach ($services as $service) {
				$opt_name = $service['option_name'];
				if (!isset($cached_options[$opt_name])) {
					$cached_options[$opt_name] = kando_get_option($opt_name, 1);
				}
			}

			foreach ($services as $service) {
				// 2. استفاده از هش‌مپ کش شده به جای فراخوانی مکرر تابع
				if ($cached_options[$service['option_name']] == 1) {
					echo '<div class="kt-col-md-6 kt-col-xs-6 mb-4 px-10">
                        <div class="form-label">' . esc_html($service['label']) . '</div>
                        <div class="desc-list">
                            <div class="icon">
                                <i class="' . esc_attr($service['icon']) . '"></i>
                            </div>
                            <div class="text">' . $service['text'] . '</div>
                        </div>
                    </div>';
				}
			}
			?>
        </div>
        <div class="kt-row">
            <div class="kt-col-md-12 kt-col-xs-12 mb-4 px-10">
                <div class="desc-list description" id="srv-desc" data-id="serviceDesc"
                     style="height: auto; padding: 10px; font-size: 13px; line-height: 24px; display: none"></div>
            </div>
        </div>
    </div>
</div>