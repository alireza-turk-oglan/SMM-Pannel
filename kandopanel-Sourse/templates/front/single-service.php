<?php
use samyar\Service;
use samyar\Category;
use samyar\Social;
use samyar\priceController;
use samyar\serviceController;
use kandopanel\currencyController;

// Exit if accessed directly
if (!defined('ABSPATH')) {
	exit;
}

global $wpdb;

// ---------------------------------------------------------------------------------------------
// These three switches keep the page EXACTLY as it behaved when the service/category rows were
// ORM model objects (isset()/empty() on a model were always false/true, so these three things
// never worked on this page). Set a switch to true to turn the feature on.
//   $kando_sp_show_brand  : brand name/icon next to the title
//   $kando_sp_show_speed  : the "Speed" field of the service
//   $kando_sp_agent_price : apply representation (agent) prices on this page (ON: same price as the order)
// ---------------------------------------------------------------------------------------------
$kando_sp_show_brand  = true;
$kando_sp_show_speed  = true;
$kando_sp_agent_price = true;

$service_id = get_query_var('kando_service_id');
$service = $wpdb->get_row( $wpdb->prepare(
	"SELECT * FROM {$wpdb->prefix}samyar_services WHERE id = %d LIMIT 1",
	$service_id
) );

// Validate service (also hide services disabled for the current user)
$kando_sp_disabled_for_user = false;
if ($service && get_current_user_id()) {
	$kando_sp_disabled_for_user = (bool) $wpdb->get_var( $wpdb->prepare(
		"SELECT 1 FROM {$wpdb->prefix}samyar_user_disable_service WHERE uid = %d AND service_id = %d LIMIT 1",
		get_current_user_id(), $service->id
	) );
}
if (!$service || $service->status != 1 || $kando_sp_disabled_for_user) {
	global $wp_query;
	$wp_query->set_404();
	status_header(404);
	get_template_part(404);
	exit();
}

$category = $wpdb->get_row( $wpdb->prepare(
	"SELECT id, name, social_id FROM {$wpdb->prefix}samyar_categories WHERE id = %d LIMIT 1",
	$service->cate_id
) );

// Get brand (Social) for icon/logo display
$brand_name = '';
$brand_icon_html = '';
if ($kando_sp_show_brand && $category && !empty($category->social_id) && $category->social_id != 0) {
	$social = $wpdb->get_row( $wpdb->prepare(
		"SELECT id, name, icon FROM {$wpdb->prefix}samyar_social WHERE id = %d LIMIT 1",
		$category->social_id
	) );
	if ($social) {
		$brand_name = $social->name;
		$icon_val = $social->icon;
		if (strpos($icon_val, 'http') === 0 || preg_match('/\.(svg|png|jpg|jpeg)$/i', $icon_val)) {
			$brand_icon_html = '<img src="' . esc_url($icon_val) . '" alt="' . esc_attr($brand_name) . '"/>';
		} else {
			$brand_icon_html = '<i class="' . esc_attr($icon_val) . '"></i>';
		}
	}
}

// Calculate prices using priceController
$user_id = get_current_user_id();
// priceController mutates the objects it receives, and (when the switch is off) must not see
// the representation rates, so it gets its own copy.
$service_for_price = clone $service;
if (!$kando_sp_agent_price) {
	unset($service_for_price->representation_rates);
}
$services_array = [$service_for_price];
$prices = priceController::calculatePricesBatch($services_array, $user_id);

// Extract base price for logic (System Base Currency)
$base_price = isset($prices[$service->id]['price']) ? (float)$prices[$service->id]['price'] : 0;
// Extract show price (User Selected Currency)
$base_price_for_show = isset($prices[$service->id]['price_for_show']) ? (float)$prices[$service->id]['price_for_show'] : 0;

// The exact formatted price from the controller (for 1000 units or 1 package)
$base_price_formatted = $prices[$service->id]['price_for_show_formatted'];

// Determine package type
$is_package = ($service->type === "package" || $service->type === "custom_comments_package");
$service_rate_quantity = $is_package ? 1 : 1000;


// Torob: single-unit price mode (only when the Kando Torob plugin is active)
$kando_sp_single = false;
if (!$is_package && class_exists('\Kando_Torob\Torob_Price_Unit')) {
    $kando_sp_public_price = $base_price;
    if ($user_id) {
        // تصمیم تکی/هزارتایی باید با قیمت عمومی (همان که ترب می‌بیند) گرفته شود
        $kando_sp_pub = priceController::calculatePricesBatch([clone $service], null);
        $kando_sp_public_price = isset($kando_sp_pub[$service->id]['price']) ? (float)$kando_sp_pub[$service->id]['price'] : 0;
    }
    $kando_sp_single = \Kando_Torob\Torob_Price_Unit::is_single($service, $kando_sp_public_price);
}
if ($kando_sp_single) {
    $base_price_formatted = priceController::kandoFormatPrice(\Kando_Torob\Torob_Price_Unit::unit_price($base_price), false)['price_for_show_formatted'];
}
$base_price_meta = $kando_sp_single ? \Kando_Torob\Torob_Price_Unit::unit_price($base_price) : $base_price;


// Calculator initial values
$min_quantity = $service->min > 0 ? $service->min : 1;
$max_quantity = $service->max > 0 ? $service->max : 9999999;

// Set default quantity
if ($is_package) {
	$initial_quantity = 1;
} else {
	$initial_quantity = $kando_sp_single ? 1 : 1000;
	if ($initial_quantity < $min_quantity) {
		$initial_quantity = $min_quantity;
	} elseif ($initial_quantity > $max_quantity) {
		$initial_quantity = $max_quantity;
	}
}

// Torob single mode: show the price for the minimum order (not for 1 unit)
if ($kando_sp_single && $initial_quantity > 1) {
    $base_price_formatted = priceController::kandoFormatPrice($base_price * $initial_quantity / 1000, false)['price_for_show_formatted'];
}

// Get user currency details for JS logic
$user_currency_code = currencyController::getInstance()->getUserCurrency();
$user_currency_data = currencyController::getInstance()->getCurrencyByCode($user_currency_code);
$currency_symbol = $user_currency_data['symbol'] ?? 'IRT';
$currency_pos = $user_currency_data['currency_pos'] ?? 'left_space';
$decimal_place = isset($user_currency_data['decimal_place']) ? (int)$user_currency_data['decimal_place'] : 2;

// Extract multilingual title and description
$stranslates = serviceController::getInstance()->get_translates();
$service_title = serviceController::getInstance()->get_title($stranslates, $service);
$service_desc = kando_filter_description(serviceController::getInstance()->get_description($stranslates, $service));
$category_name = $category ? $category->name : '';
$service_image = kando_get_service_image($service);
// SEO and Torob bot meta tags
add_action('wp_head', function() use ($service_title, $service_desc, $base_price_meta, $service, $service_image) {
	$current_url = home_url(add_query_arg(null, null));
	?>
    <title><?= esc_html($service_title) ?> | <?= get_bloginfo('name') ?></title>
    <meta name="description" content="<?= esc_attr(wp_trim_words(strip_tags($service_desc), 20)) ?>">
    <meta property="og:title" content="<?= esc_attr($service_title) ?>" />
    <meta property="og:description" content="<?= esc_attr(wp_trim_words(strip_tags($service_desc), 20)) ?>" />
    <meta property="og:url" content="<?= esc_url($current_url) ?>" />
    <?php if ($service_image) : ?>
        <meta property="og:image" content="<?= esc_url($service_image) ?>" />
    <?php endif; ?>
    <meta property="product:price:amount" content="<?= esc_attr($base_price_meta) ?>" />
    <meta property="product:price:currency" content="IRT" />
    <meta name="torob:price" content="<?= esc_attr($base_price_meta) ?>" />
	<?php
}, 1);

get_header();
?>

    <div class="kando-single-product-container">
        <div class="kando-product-wrapper">

            <div class="kando-product-info">
                <div class="kando-product-header">
					<?php if ($service_image) : ?>
                        <div class="kando-product-image">
                            <img src="<?= esc_url($service_image) ?>" alt="<?= esc_attr($service_title) ?>" width="120" height="120" decoding="async">
                        </div>
					<?php endif; ?>
                    <div class="kando-product-header-text">
                        <div class="kando-product-brand-cat">
							<?= $brand_icon_html ?>
                            <span><?= esc_html($brand_name) ?> <?= $brand_name ? '-' : '' ?> <?= esc_html($category_name) ?></span>
                        </div>
                        <h1 class="kando-product-title"><?= esc_html($service_title) ?></h1>
                    </div>
                </div>

                <div class="kando-product-description">
					<?= html_entity_decode($service_desc) ?>
                </div>
            </div>

            <div class="kando-product-buy-box">

                <div class="kando-product-price-wrap">
                <span class="kando-product-price-label">
                    <?= $is_package ? __('Package Price:', SAMYAR_TEXT_DOMAIN) : ($kando_sp_single ? __('Total price:', SAMYAR_TEXT_DOMAIN) : __('Price per 1000 pcs:', SAMYAR_TEXT_DOMAIN)) ?>
                </span>
                    <!-- چاپ قیمت محاسبه شده در سرور بدون هیچ دستکاری -->
                    <span class="kando-product-price" id="kando-live-price"><?= $base_price_formatted ?></span>
                    <?php if ($kando_sp_single && $min_quantity > 1): ?>
                        <small class="kando-min-order-note" style="display:block;margin-top:6px;opacity:.8;">
                            <?= esc_html(sprintf(__('Minimum order for this service is %s pcs', SAMYAR_TEXT_DOMAIN), number_format_i18n($min_quantity))) ?>
                        </small>
                    <?php endif; ?>
                </div>

                <ul class="kando-product-meta-list">
                    <li>
                        <span><?php _e('Minimum quantity:', SAMYAR_TEXT_DOMAIN); ?></span>
                        <strong><?= esc_html(number_format_i18n($min_quantity)) ?></strong>
                    </li>
                    <li>
                        <span><?php _e('Maximum quantity:', SAMYAR_TEXT_DOMAIN); ?></span>
                        <strong><?= esc_html(number_format_i18n($max_quantity)) ?></strong>
                    </li>
                    <li>
                        <span><?php _e('Speed:', SAMYAR_TEXT_DOMAIN); ?></span>
                        <strong><?= ($kando_sp_show_speed && !empty($service->speed)) ? esc_html($service->speed) : '-' ?></strong>
                    </li>
                    <li>
                        <span><?php _e('Guarantee:', SAMYAR_TEXT_DOMAIN); ?></span>
                        <strong><?= $service->refill ? sprintf(__('%d Days', SAMYAR_TEXT_DOMAIN), $service->refill_period) : __('No', SAMYAR_TEXT_DOMAIN) ?></strong>
                    </li>
                    <?php if (!empty($service->quality)) : ?>
                        <li>
                            <span><?php _e('Quality', SAMYAR_TEXT_DOMAIN); ?></span>
                            <strong><?= esc_html($service->quality) ?></strong>
                        </li>
                    <?php endif; ?>
                </ul>

				<?php if (!$is_package) : ?>
                    <div class="kando-calculator">
                        <label for="kando-qty-input"><?php _e('Quantity:', SAMYAR_TEXT_DOMAIN); ?></label>
                        <input type="number" id="kando-qty-input" min="<?= esc_attr($min_quantity) ?>" max="<?= esc_attr($max_quantity) ?>" value="<?= esc_attr($initial_quantity) ?>" step="1">
                        <div class="kando-calculator-error" id="kando-qty-error"></div>
                    </div>
				<?php endif; ?>

                <!-- دکمه سفارش (لینک به پاپ آپ کندو پنل) -->
                <a href="#"
                   class="kando-order-btn kt-modal-button samyar-show-package-form"
                   id="kando-order-submit-btn"
                   data-modal="send-package"
                   data-service="<?= esc_attr($service->id) ?>"
                   data-title="<?= esc_attr($service_title) ?>"
                   data-price="<?= esc_attr($base_price) ?>"
                   data-quantity="<?= esc_attr($initial_quantity) ?>">
					<?php _e('Order', SAMYAR_TEXT_DOMAIN); ?>
                </a>

				<?php if (!is_user_logged_in()): ?>
                    <div style="text-align: center; margin-top: 15px; font-size: 0.85em; color: #888;">
						<?php _e('Please login to your account first', SAMYAR_TEXT_DOMAIN); ?>
                    </div>
				<?php endif; ?>

            </div>

        </div>
    </div>

    <script>
        jQuery(document).ready(function($) {
            var isPackage = <?= $is_package ? 'true' : 'false' ?>;

            var basePriceForShow = <?= (float)$base_price_for_show ?>;
            var basePriceSystem = <?= (float)$base_price ?>;
            var rateQuantity = <?= $service_rate_quantity ?>;
            var minQty = <?= $min_quantity ?>;
            var maxQty = <?= $max_quantity ?>;

            // دریافت تنظیمات ارز دقیقاً از CurrencyController
            var currencySymbol = '<?= esc_js($currency_symbol) ?>';
            var currencyPos = '<?= esc_js($currency_pos) ?>';
            var decimalPlace = <?= $decimal_place ?>;

            var $qtyInput = $('#kando-qty-input');
            var $priceDisplay = $('#kando-live-price');
            var $priceLabel = $('.kando-product-price-label');
            var $orderBtn = $('#kando-order-submit-btn');
            var $errorMsg = $('#kando-qty-error');

            function formatPrice(number) {
                // اطمینان از حذف اعشار اضافی در صورت عدد صحیح بودن
                var isInteger = (number % 1 === 0);
                var decPlaces = isInteger ? 0 : decimalPlace;

                // استفاده از en-US برای حفظ اعداد انگلیسی (عدم تبدیل به فارسی)
                var formattedNumber = new Intl.NumberFormat('en-US', {
                    minimumFractionDigits: decPlaces,
                    maximumFractionDigits: decimalPlace
                }).format(number);

                // قرار دادن نماد ارز طبق تنظیمات پنل
                if (currencyPos === 'right') return formattedNumber + currencySymbol;
                if (currencyPos === 'right_space') return formattedNumber + ' ' + currencySymbol;
                if (currencyPos === 'left') return currencySymbol + formattedNumber;
                if (currencyPos === 'left_space') return currencySymbol + ' ' + formattedNumber;

                return formattedNumber + ' ' + currencySymbol;
            }

            if (!isPackage && $qtyInput.length) {
                $qtyInput.on('input', function() {
                    var val = parseInt($(this).val());

                    if (isNaN(val) || val < minQty) {
                        $errorMsg.text('<?php echo sprintf(__('Minimum quantity is %s.', SAMYAR_TEXT_DOMAIN), number_format_i18n($min_quantity)); ?>').show();
                        return;
                    } else if (val > maxQty) {
                        $errorMsg.text('<?php echo sprintf(__('Maximum quantity is %s.', SAMYAR_TEXT_DOMAIN), number_format_i18n($max_quantity)); ?>').show();
                        return;
                    } else {
                        $errorMsg.hide();
                    }

                    // محاسبه دقیق قیمت بدون گرد کردن اضافی
                    var newDisplayPrice = (val / rateQuantity) * basePriceForShow;
                    var newSystemPrice = (val / rateQuantity) * basePriceSystem;

                    // تغییر لیبل به قیمت انتخابی
                    $priceLabel.text('<?php _e('Total price:', SAMYAR_TEXT_DOMAIN); ?>');
                    $priceDisplay.text(formatPrice(newDisplayPrice));

                    $orderBtn.attr('data-quantity', val);
                    $orderBtn.attr('data-price', newSystemPrice);
                });

                // اگر مقدار پیش‌فرض از 1000 تغییر کرده بود (بخاطر محدودیت min)، قیمت اولیه را آپدیت کند
                if ($qtyInput.val() != 1000) {
                    $qtyInput.trigger('input');
                }
            }
        });
    </script>

<?php get_footer(); ?>