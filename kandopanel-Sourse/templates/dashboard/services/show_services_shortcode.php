<?php
if (!defined('ABSPATH')) {
	exit;
}

use samyar\categoryController;
use samyar\serviceController;

global $wpdb;

$options = settingsController::getInstance();
$ctranslates = categoryController::getInstance()->get_translates();
$stranslates = serviceController::getInstance()->get_translates();

// ★ کش متغیرهای پرکاربرد وردپرس برای جلوگیری از محاسبه مجدد در حلقه‌های Style ★
$is_admin = current_user_can('administrator');
$user_id  = (int) get_current_user_id();
$is_user_logged_in = $user_id > 0;

$settings = [
	'enable_average_time'            => (int) kando_get_option('enable-average-time', 1),
	'sort_by'                        => kando_get_option('select_service_order', 'price'),
	'enable_order_btn_notloginuser'  => (int) kando_get_option('enable-order-btn-notloginuser', 1),
	'representation_active'          => (int) kando_get_option('representation-active', 0),
	'show_price_representation'      => (int) kando_get_option('show-price-representation', 0),
	'show_price_representation_type' => (int) kando_get_option('show-price-representation-type', 1),
];

$service_style              = isset($atts['style']) ? (int) $atts['style'] : (int) kando_get_option('service-style', 1);
$category_id                = isset($atts['cat']) ? (int) $atts['cat'] : 0;
$enable_new_tag_service     = (bool) kando_get_option('enable-new-tag-service', 1);
$enable_single_service_page = (bool) kando_get_option('enable-single-service-page', 1);
$show_single_service_btn    = (bool) kando_get_option('show-single-service-btn', 1);
$seven_days_ago             = time() - (7 * 86400); // 7 روز قبل به ثانیه

// کش دسترسی‌ها
$can_edit_service        = kando_user_can('edit_service');
$can_show_service_type   = kando_user_can('show_service_type');
$can_show_original_price = kando_user_can('show_original_price');
$can_show_service_log    = kando_user_can('show_service_log');
$can_delete_service      = kando_user_can('delete_service');

if ($category_id > 0) {

	// 1. واکشی مستقیم دسته‌بندی با $wpdb به جای Category::find
	$selected_categories = $wpdb->get_results($wpdb->prepare(
		"SELECT * FROM {$wpdb->prefix}samyar_categories WHERE id = %d AND status = 1 ORDER BY sort ASC",
		$category_id
	));

	if (empty($selected_categories)) {
		echo '<span class="services-notfound">' . __("There is no service for this category", SAMYAR_TEXT_DOMAIN) . '</span>';
		return;
	}

	$category_ids_string = (int) $category_id;

	// 2. واکشی مستقیم و بهینه سرویس‌ها (نجات از متدهای سنگین کلاس Service)
	$services_sql = "
        SELECT s.*, 
               p.name AS provider_name, 
               p.status AS provider_status, 
               p.base_currency AS provider_currency, 
               p.custom_rate AS provider_custom_rate
        FROM {$wpdb->prefix}samyar_services s
        LEFT JOIN {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
        WHERE s.cate_id = {$category_ids_string}
    ";

	if ($is_admin) {
		$services_sql .= " AND (s.api_provider_id = 0 OR p.id IS NOT NULL)";
	} else {
		$services_sql .= " AND (s.api_provider_id = 0 OR p.status = 1) AND s.status = 1";
		if ($is_user_logged_in) {
			$services_sql .= $wpdb->prepare(" AND s.id NOT IN (SELECT service_id FROM {$wpdb->prefix}samyar_user_disable_service WHERE uid = %d)", $user_id);
		}
	}
	$services_sql .= " ORDER BY s.sort ASC";
	$services = $wpdb->get_results($services_sql);

	$service_ids = array_column($services, 'id');

	// 3. واکشی مستقیم علاقه‌مندی‌ها
	$user_favorites = [];
	if ($is_user_logged_in && !empty($service_ids)) {
		$user_favorites = $wpdb->get_col($wpdb->prepare(
			"SELECT service_id FROM {$wpdb->prefix}samyar_service_favorites WHERE user_id = %d",
			$user_id
		));
	}

	// 4. رفع N+1 Query: واکشی یکباره تمام زمان‌های میانگین سرویس‌ها به جای کوئری زدن در حلقه
	$prefetched_ave_times = [];
	if (!empty($service_ids) && $settings['enable_average_time'] == 1) {
		$ids_str = implode(',', array_map('intval', $service_ids));
		$times = $wpdb->get_results("
            SELECT service_id, meta_key, meta_value 
            FROM {$wpdb->prefix}samyar_servicemeta 
            WHERE service_id IN ($ids_str) AND meta_key IN ('ave_time', 'average_time')
            ORDER BY smeta_id ASC 
        "); // ASC باعث می‌شود رکوردهای جدیدتر جایگزین قبلی‌ها شوند

		$temp_times = [];
		foreach ($times as $t) {
			$temp_times[$t->service_id][$t->meta_key] = $t->meta_value;
		}
		foreach ($service_ids as $sid) {
			if (isset($temp_times[$sid]['ave_time'])) {
				$real_seconds = ((float) $temp_times[$sid]['ave_time'] / 1000) * 1000;
				$prefetched_ave_times[$sid] = format_interval((int) round($real_seconds));
			} elseif (isset($temp_times[$sid]['average_time'])) {
				$prefetched_ave_times[$sid] = $temp_times[$sid]['average_time'];
			} else {
				$prefetched_ave_times[$sid] = false;
			}
		}
	}

	$categories = [];
	foreach ($selected_categories as $category) {
		$categories[$category->id] = [
			'category_id'          => $category->id,
			'category_name'        => categoryController::getInstance()->get_title($ctranslates, $category),
			'category_description' => categoryController::getInstance()->get_description($ctranslates, $category),
			'category_icon'        => $category->icon,
			'category_image'       => $category->image,
			'category_status'      => $category->status,
			'category_platform'    => $category->social_id,
			'services'             => [],
		];
	}

	foreach ($services as $service) {
		$is_favorite = in_array($service->id, $user_favorites);
		$categories[$service->cate_id]['services'][] = (object)[
			'id'                     => $service->id,
			'name'                   => serviceController::getInstance()->get_title($stranslates, $service),
			'description'            => serviceController::getInstance()->get_description($stranslates, $service),
			'min'                    => $service->min,
			'max'                    => $service->max,
			'status'                 => $service->status,
			'price'                  => $service->price,
			'profit_rate'            => $service->profit_rate,
			'currency'               => $service->manual_currency,
			'original_price'         => $service->original_price,
			'disable_representation' => $service->disable_representation,
            'representation_rates'   => $service->representation_rates,
			'gold_price'             => $service->gold_price,
			'silver_price'           => $service->silver_price,
			'bronze_price'           => $service->bronze_price,
			'provider_name'          => $service->provider_name,
			'provider_currency'      => $service->provider_currency,
			'provider_custom_rate'   => $service->provider_custom_rate,
			'api_service_id'         => $service->api_service_id,
			'api_provider_id'        => $service->api_provider_id,
			'cancel'                 => $service->cancel,
			'refill'                 => $service->refill,
			'add_type'               => $service->add_type,
			'manual_currency'        => $service->manual_currency,
			'gold_profit_rate'       => $service->gold_profit_rate,
			'silver_profit_rate'     => $service->silver_profit_rate,
			'bronze_profit_rate'     => $service->bronze_profit_rate,
			'type'                   => $service->type,
			'created_at'             => $service->created_at,
            'is_favorite'            => $is_favorite,
            'provider_status'        => $service->provider_status,
            'sort'                   => $service->sort ?? 0
        ];
	}

	if (count($categories) > 0) {
		if ($service_style == 1) {
			include(SAMYAR_DIR_VIEW . '/services/service/style1.php');
		} else {
			include(SAMYAR_DIR_VIEW . '/services/service/style2.php');
		}
		?>
        <script>
            jQuery(document).ready(function ($) {
                $(document).on("mouseover", ".custom-popup", function () {
                    $(this).find('.popuptext').css({"visibility": "visible", "animation": "fadeIn 1s"});
                }).on("mouseout", ".custom-popup", function () {
                    $(this).find('.popuptext').css({"visibility": "hidden", "animation": "fadeOut 1s"});
                });
            });
        </script>
		<?php
	} else {
		echo '<span class="services-notfound">' . __("There is no service for this category", SAMYAR_TEXT_DOMAIN) . '</span>';
	}
} else {
	// فرم دریافت دسته‌بندی‌ها (بدون ORM)
	$cate_sql = "SELECT * FROM {$wpdb->prefix}samyar_categories";
	if (!kando_is_normal_user()) {
		$cate_sql .= " WHERE status = 1";
	}
	$cate_sql .= " ORDER BY sort ASC";
	$all_categories = $wpdb->get_results($cate_sql);
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-5 float-left">
            <div class="new-ticket-help">
                <img src="<?php echo SAMYAR_DIR_IMG ?>/new-ticket-help.webp"/>
                <ul><li><?php _e("You can read the tips related to this part here", SAMYAR_TEXT_DOMAIN); ?></li></ul>
            </div>
        </div>
        <div class="column kt-col-xs-12 kt-col-md-7 float-left">
            <div class="new-api-form-outer">
                <h4 class="new-ticket-title"><?php _e("Services", SAMYAR_TEXT_DOMAIN); ?></h4>
                <span class="new-ticket-text"><?php _e("Please select your desired category and click on receive services", SAMYAR_TEXT_DOMAIN); ?></span>
                <form method="POST" class="samyar-form get-service-list-category-form">
                    <input type="hidden" name="action" value="samyar_get_services_for_category">
                    <div class="samyar-form-loading"></div>
                    <div class="clearfix">
                        <select name="cate_id">
                            <option value="0"><?php _e("Please select your desired category", SAMYAR_TEXT_DOMAIN); ?></option>
							<?php foreach ($all_categories as $cat): ?>
                                <option value="<?php echo esc_attr($cat->id) ?>">
									<?php echo esc_attr(categoryController::getInstance()->get_title($ctranslates, $cat)); ?>
									<?php if ($cat->status === "0"): ?><?php _e("(inactive category)", SAMYAR_TEXT_DOMAIN); ?><?php endif; ?>
                                </option>
							<?php endforeach; ?>
                        </select>
                        <input type="submit" class="button button-green new-ticket-form-submit" value="<?php _e("Get services", SAMYAR_TEXT_DOMAIN); ?>"/>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="kt-row"><div class="column kt-col-xs-12 kt-col-md-12" id="services-result"></div></div>
<?php }