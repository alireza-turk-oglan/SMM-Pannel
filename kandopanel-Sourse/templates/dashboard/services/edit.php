<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Category;
use samyar\Provider;
use samyar\Service;
use samyar\Smeta;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM های ممنوعه و کوئری‌های تکراری
// ======================================================================

global $wpdb;

$options = settingsController::getInstance();

// 1. جایگزینی Category::where با کوئری بومی
$categories_table = $wpdb->prefix . 'samyar_categories';
$categories = $wpdb->get_results("SELECT id, name FROM {$categories_table} ORDER BY sort ASC");

// 2. جایگزینی Provider::all با کوئری بومی
$providers_table = $wpdb->prefix . 'samyar_api_provider';
$providers = $wpdb->get_results("SELECT id, name FROM {$providers_table}");

// 3. امن‌سازی ورودی و جایگزینی Service::find با کوئری بومی
$service_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$services_table = $wpdb->prefix . 'samyar_services';
$service = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$services_table} WHERE id = %d", $service_id));

$currency = "";
$api_currency_display = "none";
$manual_currency_display = "none";
$USD_rate = kando_get_option('new-currecry-rate');
$convert_to_toman = "";

// 4. واکشی متاهای سرویس با کوئری بومی
$service_meta_table = $wpdb->prefix . 'samyar_servicemeta';
$is_service_free = $wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$service_meta_table} WHERE service_id = %d AND meta_key = 'is-service-free' LIMIT 1", $service_id));
$is_free_number = $wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$service_meta_table} WHERE service_id = %d AND meta_key = 'is-free-number' LIMIT 1", $service_id));

$site_currency = get_option('site_currency','IRT');

// 5. پیش‌فرچ پروایدر (جایگزینی ۲ بار فراخوانی Provider::find)
$provider = null;
if (!empty($service->api_provider_id) && $service->api_provider_id !== "0") {
	$provider = $wpdb->get_row($wpdb->prepare("SELECT id, name, base_currency FROM {$providers_table} WHERE id = %d", $service->api_provider_id));
}

if ($service):
	?>
    <style type="text/css">
        .shop_table.shop_table_responsive tbody tr:nth-child(odd) td{
            padding: 4px !important;
        }
        .shop_table.shop_table_responsive tbody tr:nth-child(even) td {
            padding: 4px !important;
        }
        .select2-container {
            margin-top: 10px;
        }

        .select2-selection.select2-selection--single {
            height: 51px;
            background: #fff;
            background-position-x: 0%;
            background-position-y: 0%;
            background-repeat: repeat;
            background-image: none;
            border: 1px solid #ededed;
            border-radius: 3px;
            color: #7f8187;
            font-family: "IRANSans";
            font-size: 13px;
            width: 100%;
            -webkit-transition: color .15s ease-in-out, background .15s ease-in-out, border .15s ease-in-out;
            transition: color .15s ease-in-out, background .15s ease-in-out, border .15s ease-in-out;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            text-indent: .01px;
            text-overflow: "";
        }

        .select2-dropdown {
            background: #fff;
            border: 1px solid #ededed;
        }

        .select2-selection__rendered {
            padding: 13px 15px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 46px;
        }

        .select2-container--open .select2-dropdown {
            top: 21px;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border: 1px solid #ededed;
        }

        .select2-container--default .select2-selection--multiple {
            /*height: 40px;*/
            border: 1px solid #ededed;
        }

        .select2-container--default[dir="rtl"] .select2-selection--multiple .select2-selection__clear {
            color: #c2c2c2;
        }

    </style>
    <div class="kt-row">
        <form method="POST" class="samyar-form new-service-form">
            <div class="column kt-col-xs-12 kt-col-md-5 float-left">
                <div class="new-ticket-help">
                    <ul>
                        <li><?php _e("If you want the prices to be calculated based on the settings, simply leave the price fields empty.", SAMYAR_TEXT_DOMAIN); ?></li>
                        <li><?php _e("If desired, you can enter a custom rate for each service.", SAMYAR_TEXT_DOMAIN); ?></li>
                    </ul>
                </div>

                <div class="kt-col-xs-12 service-rate" style="margin-top:15px">
                    <label><?php _e("Original Price (The price at which you purchase)", SAMYAR_TEXT_DOMAIN); ?></label>
					<?php
					if ($service->add_type === "manual") {
						switch ($service->manual_currency) {
							case "USD":
								$original_price = number_format($service->original_price, 4);
								$convert_to_toman = number_format($service->original_price * $USD_rate, 0);
								break;
							case "IRR":
							case "IRT":
								$original_price = number_format($service->original_price, 0, '', '');
								break;
							default:
								$original_price = "";
								break;
						}
					} else {
						$provider_currency = $provider->base_currency ?? '';
						switch ($provider_currency) {
							case "USD":
								$original_price = number_format($service->original_price, 4);
								$convert_to_toman = number_format($service->original_price * $USD_rate, 0);
								break;
							case "IRR":
							case "IRT":
								$original_price = number_format($service->original_price, 0, '', '');
								break;
							default:
								$original_price = "";
								break;
						}
					}

					?>
                    <input type="text" name="original_price" step="any" dir="ltr"
                           style="padding: 9px 15px;float: right;width: calc(100% - 150px);margin-left: 10px;"
                           value="<?php echo esc_attr($original_price) ?>" placeholder="<?php _e("Original Price", SAMYAR_TEXT_DOMAIN); ?>"/>
					<?php
					if ($service->add_type === "manual") {
						$manual_currency_display = 'block';
					} else {
						if ($provider) {
							$api_currency_display = 'block';
							$currency = get_currency_text($provider->base_currency, false);
						}
					}
					?>
                    <span id="api_currency"
                          style="font-size: 20px;display:<?php echo esc_attr($api_currency_display); ?>"><?php echo esc_html($currency); ?></span>
                    <select id="manual_currency" style='width: 20%;padding: 9px;display:<?php echo esc_attr($manual_currency_display); ?>'
                            name="manual_currency">
                        <option <?php echo selected($service->manual_currency, 'USD', false); ?> value="USD"><?php _e("Dollar", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option <?php echo selected($service->manual_currency, 'IRT', false); ?> value="IRT"><?php _e("Toman", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option <?php echo selected($service->manual_currency, 'IRR', false); ?> value="IRR"><?php _e("Rial", SAMYAR_TEXT_DOMAIN); ?></option>
                    </select>
					<?php if (!empty($convert_to_toman)): ?>
                        <span style="font-size:13px;float: right;"><?php _e("Convert to", SAMYAR_TEXT_DOMAIN); ?> <?php echo esc_html($site_currency); ?>: <b><?php echo esc_html($convert_to_toman); ?><?php echo esc_html($site_currency); ?> </b>    </span>
					<?php endif; ?>
                </div>
                <style type="text/css">
                    .service-rate {
                        margin-bottom: 15px;
                    }
                    .service-rate-padding {
                        padding-left: 5px;
                    }
                </style>
                <script type="text/javascript">
                    jQuery(document).ready(function () {
                        jQuery(document).on("change", "#disable-representation", function () {
                            if (jQuery(this).is(':checked')) {
                                jQuery('.representation-rates').slideUp();
                            } else {
                                jQuery('.representation-rates').slideDown();
                            }
                        });

                        jQuery(document).on("change", "#is-service-free", function () {
                            if (jQuery(this).is(':checked')) {
                                jQuery('.not-free').slideUp();
                                jQuery('.service-free').slideDown();
                            } else {
                                jQuery('.not-free').slideDown();
                                jQuery('.service-free').slideUp();
                            }
                        });
                    });
                </script>
                <div class="kt-col-xs-12" style="margin-top:15px">
                    <input type="hidden" value="0" name="is-service-free">
                    <input type="checkbox" value="1" id="is-service-free"
					       <?php if ($is_service_free): ?>checked<?php endif; ?> name="is-service-free">
                    <label style="margin: 20px 0;" for="is-service-free"><?php _e("This service is free", SAMYAR_TEXT_DOMAIN); ?></label>
                    <div class="kt-col-xs-12 service-free"
					     <?php if (!$is_service_free): ?>style="display: none;"<?php endif; ?>>
                        <div class="kt-col-xs-3 kt-col-md-2" style="margin-top: 11px;font-size: 14px;">
							<?php _e("Daily User", SAMYAR_TEXT_DOMAIN); ?>
                        </div>
                        <div class="service-rate-padding kt-col-xs-3 kt-col-md-2">
                            <input type="number" dir="ltr" name="is-free-number" placeholder="" value="<?php echo esc_attr($is_free_number); ?>"/>
                        </div>
                        <div class="service-rate-padding kt-col-xs-6 kt-col-md-8"
                             style="margin-top: 11px;font-size: 14px;">
							<?php _e("Times allowed to place a free order.", SAMYAR_TEXT_DOMAIN); ?>
                        </div>
                    </div>
                </div>
				<?php
				$representation_active = !empty(kando_get_option('representation-active')) ? kando_get_option('representation-active') : 0;
				if ($representation_active):
					?>
                    <div class="kt-col-xs-12 service-rate not-free"
                         style="margin-top:15px;<?php if ($is_service_free): ?>display: none;<?php endif; ?>">
						<?php
						$disable_representation = $service->disable_representation;
						?>
                        <input type="hidden" value="0" name="disable-representation">
                        <input type="checkbox" value="1" <?php if ($disable_representation): ?>checked<?php endif; ?>
                               id="disable-representation" name="disable-representation">
                        <label style="margin: 20px 0;" for="disable-representation"><?php _e("Disable representation prices for this service", SAMYAR_TEXT_DOMAIN); ?></label>
                    </div>
				<?php endif; ?>


                <div class="kt-col-xs-12 service-rate not-free"
				     <?php if ($is_service_free): ?>style="display:none"<?php endif; ?>>

                    <table class="shop_table shop_table_responsive">
                        <thead>
                        <tr>
                            <th><span class="nobr"><?php _e("Type", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php
									echo sprintf(
										__('Price (%s)', SAMYAR_TEXT_DOMAIN),
										esc_html($site_currency)
									);
									?></span></th>
                            <th><span class="nobr"><?php _e("Rate (Percentage)", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Displayed price", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        </tr>
                        </thead>

                        <tbody>

                        <tr>
                            <td data-title="<?php _e("Type", SAMYAR_TEXT_DOMAIN); ?>"><?php _e("Regular User", SAMYAR_TEXT_DOMAIN); ?></td>
                            <td data-title="<?php
							echo sprintf(
								__('Price (%s)', SAMYAR_TEXT_DOMAIN),
								esc_html($site_currency)
							);
							?>"><input type="number" step="any" dir="ltr" name="price" placeholder="<?php _e("Price", SAMYAR_TEXT_DOMAIN); ?>"
                                       value="<?php echo esc_attr($service->price) ?>"/></td>
                            <td data-title="Rate (Percentage)"><input type="number" dir="ltr" step="any" name="profit_rate" placeholder="<?php _e("Profit Rate", SAMYAR_TEXT_DOMAIN); ?>"
                                                                      value="<?php echo esc_attr($service->profit_rate) ?>"/></td>
							<?php
							$prices = \samyar\priceController::calculatePricesBatch([$service],null);
							?>
                            <td data-title="<?php _e("Displayed price", SAMYAR_TEXT_DOMAIN); ?>"><input type="text" step="any" disabled placeholder="<?php _e("Displayed price", SAMYAR_TEXT_DOMAIN); ?>"
                                                                                                        value="<?php echo esc_html($prices[$service->id]['price_formatted']); ?>"/></td>
                        </tr>

                        </tbody>
                    </table>


                </div>

                <!-- Start Representation Prices -->
				<?php
				if ($representation_active) {
					$representation_rates = [
						'gold' => [
							'name' => __('Golden Representation', SAMYAR_TEXT_DOMAIN),
							'price' => $service->gold_price,
							'profit_rate' => $service->gold_profit_rate ?? '',
							'show_price' => \samyar\priceController::calculateRepresentationPrices($service,[$service])['gold'] ?? ''
						],
						'silver' => [
							'name' => __('Silver Representation', SAMYAR_TEXT_DOMAIN),
							'price' => $service->silver_price,
							'profit_rate' => $service->silver_profit_rate ?? '',
							'show_price' => \samyar\priceController::calculateRepresentationPrices($service,[$service])['silver'] ?? ''
						],
						'bronze' => [
							'name' => __('Bronze Representation', SAMYAR_TEXT_DOMAIN),
							'price' => $service->bronze_price,
							'profit_rate' => $service->bronze_profit_rate ?? '',
							'show_price' => \samyar\priceController::calculateRepresentationPrices($service,[$service])['bronze'] ?? ''
						],
					];

					?>

                    <div class="representation-rates not-free"
					     <?php if ($disable_representation || $is_service_free): ?>style="display:none"<?php endif; ?>>
                        <table class="shop_table shop_table_responsive">
                            <thead>
                            <tr>
                                <th><span class="nobr"><?php _e("Type", SAMYAR_TEXT_DOMAIN); ?></span></th>
                                <th><span class="nobr"><?php
										echo sprintf(
											__('Price (%s)', SAMYAR_TEXT_DOMAIN),
											esc_html($site_currency)
										);
										?></span></th>
                                <th><span class="nobr"><?php _e("Discount", SAMYAR_TEXT_DOMAIN); ?></span></th>
                                <th><span class="nobr"><?php _e("Displayed price", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            </tr>
                            </thead>

                            <tbody>
							<?php foreach ($representation_rates as $key => $rate) { ?>
                                <tr>
                                    <td data-title="<?php _e("Type", SAMYAR_TEXT_DOMAIN); ?>"><?php echo esc_html($rate['name']); ?></td>
                                    <td data-title="<?php
									echo sprintf(
										__('Price (%s)', SAMYAR_TEXT_DOMAIN),
										esc_html($site_currency)
									);
									?>"><input type="number" dir="ltr" step="any" name="<?php echo esc_attr($key); ?>_price"
                                               placeholder="<?php _e("Price", SAMYAR_TEXT_DOMAIN); ?>"
                                               value="<?php echo esc_attr($rate['price']) ?>"/></td>
                                    <td data-title="<?php _e("Discount", SAMYAR_TEXT_DOMAIN); ?>"><input type="number" dir="ltr" step="any" name="<?php echo esc_attr($key); ?>_profit_rate"
                                                                                                         placeholder="<?php _e("Discount", SAMYAR_TEXT_DOMAIN); ?>"
                                                                                                         value="<?php echo esc_attr($rate['profit_rate']) ?>"/></td>
                                    <td data-title="<?php _e("Displayed price", SAMYAR_TEXT_DOMAIN); ?>"><input type="text" disabled
                                                                                                                placeholder="<?php _e("Displayed price", SAMYAR_TEXT_DOMAIN); ?>"
                                                                                                                value="<?php echo esc_attr($rate['show_price']['price_formatted']) ?>"/></td>
                                </tr>
							<?php } ?>
                            </tbody>
                        </table>

                    </div>
                    <!-- End Representation Prices -->
				<?php } ?>


            </div>
            <div class="column kt-col-xs-12 kt-col-md-6 float-left">
                <div class="new-api-form-outer">
                    <h4 class="new-ticket-title"><?php _e("Edit Service", SAMYAR_TEXT_DOMAIN); ?></h4>
                    <span class="new-ticket-text"><?php _e("Enter the information and click on submit", SAMYAR_TEXT_DOMAIN); ?></span>
                    <input type="hidden" name="action" value="samyar_service_edit">
                    <input type="hidden" name="id" value="<?php echo esc_attr($service->id) ?>">
                    <div class="new-api-provider-form-errors"></div>
                    <div class="samyar-form-loading"></div>
                    <div class="clearfix">
                        <input type="text" class="text-emoji" name="name" value="<?php echo esc_attr($service->name) ?>"
                               placeholder="<?php _e('Service Name', SAMYAR_TEXT_DOMAIN); ?>" data-emojiable="true"/>
                        <label><?php _e('Please select a category', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="cate_id">
							<?php foreach ($categories as $category): ?>
                                <option <?php if ($category->id == $service->cate_id): ?>selected<?php endif; ?>
                                        value="<?php echo esc_attr($category->id) ?>"><?php echo esc_html($category->name) ?></option>
							<?php endforeach; ?>
                        </select>
                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-6">
                                <input type="text" name="min" value="<?php echo esc_attr($service->min) ?>"
                                       placeholder="<?php _e('Minimum Quantity', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                            <div class="column kt-col-xs-12 kt-col-md-6">
                                <input type="text" name="max" value="<?php echo esc_attr($service->max) ?>"
                                       placeholder="<?php _e('Maximum Quantity', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                        </div>
                        <label><?php _e('Please select service type', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="type" id="select-service-type">
							<?php
							$service_type_array = array(
								'default' => __("Default", SAMYAR_TEXT_DOMAIN),
								'subscriptions' => __("Subscriptions", SAMYAR_TEXT_DOMAIN),
								'custom_comments' => __("Custom Comments", SAMYAR_TEXT_DOMAIN),
								'custom_comments_package' => __("Custom Comments Package", SAMYAR_TEXT_DOMAIN),
								'mentions_with_hashtags' => __("Mentions with Hashtags", SAMYAR_TEXT_DOMAIN),
								'mentions' => __("Mentions", SAMYAR_TEXT_DOMAIN),
								'mentions_custom_list' => __("Mentions Custom List", SAMYAR_TEXT_DOMAIN),
								'mentions_hashtag' => __("Mentions Hashtag", SAMYAR_TEXT_DOMAIN),
								'mentions_user_followers' => __("Mentions User Followers", SAMYAR_TEXT_DOMAIN),
								'mentions_media_likers' => __("Mentions Media Likers", SAMYAR_TEXT_DOMAIN),
								'package' => __("Package", SAMYAR_TEXT_DOMAIN),
								'comment_likes' => __("Comment Likes", SAMYAR_TEXT_DOMAIN),
								'poll' => __("Poll", SAMYAR_TEXT_DOMAIN),
								'comment_replies' => __("Comment Replies", SAMYAR_TEXT_DOMAIN),
								'invites_from_groups' => __("Invites From Groups", SAMYAR_TEXT_DOMAIN)
							);
							$service_type_array = apply_filters('kando_type_list', $service_type_array);
							foreach ($service_type_array as $type => $service_type) {
								?>
                                <option value="<?php echo esc_attr($type); ?>" <?php echo selected($service->type, $type, false); ?>><?php echo esc_html($service_type); ?></option>
							<?php } ?>
                        </select>
						<?php do_action('kando_service_form_after_type', esc_attr($service->id), $service->type); ?>
                        <label><?php _e('Dripfeed Investment', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="dripfeed">
                            <option value="0" <?php echo selected($service->dripfeed, "0", false); ?>><?php _e('Disabled', SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="1" <?php echo selected($service->dripfeed, "1", false); ?>><?php _e('Enabled', SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                        <label><?php _e('Type', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="add_type" id="service_add_type_select">
                            <option value="manual" <?php echo selected($service->add_type, "manual", false); ?>><?php _e('Manual', SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="api" <?php echo selected($service->add_type, "api", false); ?>><?php _e('API', SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                        <div class="kt-row" id="add_type_api" <?php if ($service->add_type === "manual"): ?>style="display: none"<?php endif; ?>>
                            <div class="column kt-col-xs-12 kt-col-md-6">
                                <label><?php _e('Select API Provider', SAMYAR_TEXT_DOMAIN); ?></label>
                                <select name="api_provider_id">
                                    <option value="0"><?php _e('Select Provider', SAMYAR_TEXT_DOMAIN); ?></option>
									<?php foreach ($providers as $provider_opt): ?>
                                        <option <?php if ($service->api_provider_id == $provider_opt->id): ?>selected<?php endif; ?>
                                                value="<?php echo esc_attr($provider_opt->id) ?>"><?php echo esc_html($provider_opt->name) ?></option>
									<?php endforeach; ?>
                                </select>
                            </div>
                            <div class="column kt-col-xs-12 kt-col-md-6">
                                <label><?php _e('Enter Service ID', SAMYAR_TEXT_DOMAIN); ?></label>
                                <input type="text" name="api_service_id" value="<?php echo esc_attr($service->api_service_id) ?>" placeholder="<?php _e('Service ID (ServiceID) API', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                        </div>

                        <label><?php _e('Status', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="status">
                            <option value="1" <?php echo selected($service->status, "1", false); ?>><?php _e('Active', SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="0" <?php echo selected($service->status, "0", false); ?>><?php _e('Inactive', SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                        <label><?php _e('Sorting', SAMYAR_TEXT_DOMAIN); ?></label>
                        <input type="text" name="sort" value="<?php echo esc_attr($service->sort) ?>" placeholder="<?php _e('Sorting', SAMYAR_TEXT_DOMAIN); ?>"/>
                        <label><?php _e('Gift Percentage Quantity (Only Number)', SAMYAR_TEXT_DOMAIN); ?></label>
                        <input type="number" dir="ltr" min="0" max="100" name="gift-percent-quantity" value="<?php echo esc_attr($service->gift_percent_quantity) ?>" placeholder="<?php _e('Percentage', SAMYAR_TEXT_DOMAIN); ?>"/>
                        <label><?php _e('Refill', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="refill" id="refill_enable">
                            <option value="0" <?php echo selected($service->refill, "0", false); ?>><?php _e('Disabled', SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="1" <?php echo selected($service->refill, "1", false); ?>><?php _e('Enabled', SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                        <div class="refill_type_container" <?php if ($service->refill == 0): ?>style="display:none"<?php endif; ?>>
                            <label><?php _e('Refill Type', SAMYAR_TEXT_DOMAIN); ?></label>
                            <select name="refill_type">
                                <option value="custom" <?php echo selected($service->refill_type, "custom", false); ?>><?php _e('Manual', SAMYAR_TEXT_DOMAIN); ?></option>
                                <option value="api" <?php echo selected($service->refill_type, "api", false); ?>><?php _e('Via API', SAMYAR_TEXT_DOMAIN); ?></option>
                            </select>

                            <label><?php _e('Refill Time Limit', SAMYAR_TEXT_DOMAIN); ?></label>
                            <select name="refill_period">
                                <option <?php echo selected($service->refill_period, 30, false); ?> value="30"><?php _e('1 Month', SAMYAR_TEXT_DOMAIN); ?></option>
                                <option <?php echo selected($service->refill_period, 60, false); ?> value="60"><?php _e('2 Months', SAMYAR_TEXT_DOMAIN); ?></option>
                                <option <?php echo selected($service->refill_period, 90, false); ?> value="90"><?php _e('3 Months', SAMYAR_TEXT_DOMAIN); ?></option>
                                <option <?php echo selected($service->refill_period, 180, false); ?> value="180"><?php _e('6 Months', SAMYAR_TEXT_DOMAIN); ?></option>
                                <option <?php echo selected($service->refill_period, 360, false); ?> value="360"><?php _e('12 Months', SAMYAR_TEXT_DOMAIN); ?></option>
                            </select>
                        </div>

                        <label><?php _e('Cancellation', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="cancel" id="cancel_enable">
                            <option value="0" <?php echo selected($service->cancel, "0", false); ?>><?php _e('Disabled', SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="1" <?php echo selected($service->cancel, "1", false); ?>><?php _e('Enabled', SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>

						<?php
						// 6. جایگزینی serviceTag::where با کوئری بومی
						$table_service_tag = $wpdb->prefix . 'samyar_service_tag';
						$current_tags = $wpdb->get_col($wpdb->prepare("SELECT tag_id FROM {$table_service_tag} WHERE service_id = %d", $service_id));

						$tags_table = $wpdb->prefix . 'samyar_service_tags';
						$tags = $wpdb->get_results(
							$wpdb->prepare(
								"SELECT id, name, icon, background_color FROM {$tags_table} WHERE status = %d",
								1
							)
						);
						?>
                        <label><?php _e('Service Tags', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select id="service-tag-select" class="form-control select2" name="tags[]" style="width: 100%;" multiple="multiple">
							<?php foreach ($tags as $tag): ?>
                                <option value="<?php echo esc_attr($tag->id); ?>"
                                        data-icon="<?php echo esc_attr($tag->icon); ?>"
                                        data-background-color="<?php echo esc_attr($tag->background_color); ?>"
									<?php echo in_array($tag->id, $current_tags) ? 'selected' : ''; ?>>
									<?php echo esc_html($tag->name); ?>
                                </option>
							<?php endforeach; ?>
                        </select>


                        <label><?php _e('Service Link Type (Not Required)', SAMYAR_TEXT_DOMAIN); ?></label>
                        <input type="radio" value="default" id="default"
                               name="link-type" <?php checked($service->link_type, "default"); ?>>
                        <label class="link-type" style="margin: 10px 12px;" for="default"><?php _e('Default', SAMYAR_TEXT_DOMAIN); ?></label>

                        <a href="#" class="button button-green show-other-types">
							<?php _e('View Other Types', SAMYAR_TEXT_DOMAIN); ?>
                            <i class="fal fa-chevron-down"></i>
                        </a>

						<?php

						$types = get_link_types();

						foreach ($types as $brand => $data) {
							?>

                            <fieldset class="link-type-fieldset">
                                <legend><?php echo esc_html(kando_persian_text($brand)); ?></legend>
								<?php
								$checked = "";
								foreach ($data as $k => $t) {
									?>
                                    <input type="radio" value="<?php echo esc_attr($k); ?>"
                                           id="<?php echo esc_attr($k); ?>" <?php checked($service->link_type, $k); ?> name="link-type">
                                    <label class="link-type" for="<?php echo esc_attr($k); ?>"><?php echo esc_html($t); ?></label>
									<?php
								}
								?>
                            </fieldset>
							<?php
						}
						?>
                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-6">
                                <label><?php _e('Quality', SAMYAR_TEXT_DOMAIN); ?></label>
                                <input type="text" name="quality" value="<?php echo esc_attr($service->quality); ?>" placeholder="<?php _e('Example: Real - Nice Quality', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                            <div class="column kt-col-xs-12 kt-col-md-6">
                                <label><?php _e('Speed', SAMYAR_TEXT_DOMAIN); ?></label>
                                <input type="text" name="speed" value="<?php echo esc_attr($service->speed); ?>" placeholder="<?php _e('Example: Fast | Super Fast | 50k/day', SAMYAR_TEXT_DOMAIN); ?>"/>
                            </div>
                        </div>
                        <label><?php _e('Service image', SAMYAR_TEXT_DOMAIN); ?></label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="text" id="kando_service_image" name="image" dir="ltr" value="<?php echo esc_attr((string)($service->image ?? '')); ?>" placeholder="<?php _e('If empty, the default image from settings is used', SAMYAR_TEXT_DOMAIN); ?>" style="flex: 1;"/>
                            <button type="button" class="button button-default" id="kando_upload_service_image_btn"><?php _e('Upload / Select', SAMYAR_TEXT_DOMAIN); ?></button>
                        </div>
                        <script>
                            jQuery(document).ready(function ($) {
                                var kandoServiceImageFrame;
                                $('#kando_upload_service_image_btn').on('click', function (e) {
                                    e.preventDefault();
                                    if (kandoServiceImageFrame) { kandoServiceImageFrame.open(); return; }
                                    kandoServiceImageFrame = wp.media({ multiple: false });
                                    kandoServiceImageFrame.on('select', function () {
                                        $('#kando_service_image').val(kandoServiceImageFrame.state().get('selection').first().toJSON().url);
                                    });
                                    kandoServiceImageFrame.open();
                                });
                            });
                        </script>
                        <label><?php _e('Description', SAMYAR_TEXT_DOMAIN); ?></label>
						<?php wp_editor($service->description, 'description', array(
							'media_buttons' => false,
							'drag_drop_upload' => false
						)); ?>

						<?php kando_language_translations_ui(); ?>
						<?php do_action('kando_service_form_after_translations', $service_id ?? null, $service->type ?? ''); ?>
                        <input type="submit" class="button button-green new-ticket-form-submit" value="<?php _e('Update', SAMYAR_TEXT_DOMAIN); ?>"/>
                    </div>


                </div>
            </div>
        </form>
    </div>
    <script type="text/javascript">
        jQuery(document).ready(function () {
            jQuery(".text-emoji").emojioneArea({
                pickerPosition: "bottom",
                tonesStyle: "bullet"
            });

            jQuery('#refill_enable').on('change', function () {
                if (this.value == 1) {
                    jQuery('.refill_type_container').slideDown(400, 'easeOutCubic');//نمایش بده
                } else {
                    jQuery('.refill_type_container').slideUp(400, 'easeOutCubic');//مخفی کن
                }
            });
        });
    </script>

    <script>
        jQuery(document).ready(function($) {
            $('#service-tag-select').select2({
                templateResult: formatTag, // فرمت‌دهی آیتم‌ها در dropdown
                templateSelection: formatTagSelection, // فرمت‌دهی آیتم‌های انتخاب‌شده
                // closeOnSelect: false // برای جلوگیری از بسته شدن dropdown پس از هر انتخاب
            });

            // تابع برای فرمت‌دهی آیتم‌ها در dropdown
            function formatTag(tag) {
                if (!tag.id) { return tag.text; }
                var $tag = $(
                    '<span class="button service-tag ' + $(tag.element).data('background-color') + '">' +
                    '<i class="' + $(tag.element).data('icon') + '"></i>' + tag.text + '</span>'
                );
                return $tag;
            }

            // تابع برای فرمت‌دهی آیتم‌های انتخاب‌شده
            function formatTagSelection(tag) {
                if (!tag.id) { return tag.text; }
                var $tag = $(
                    '<span class="button service-tag ' + $(tag.element).data('background-color') + '">' +
                    '<i class="' + $(tag.element).data('icon') + '"></i>' + tag.text + '</span>'
                );
                return $tag;
            }
        });
    </script>


<?php
endif;