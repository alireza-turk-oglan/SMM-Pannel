<?php

use kandopanel\databaseManager;
use kandopanel\currencyController;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;
use samyar\apiLoggerController;
use samyar\Attach;
use samyar\Cancel;
use samyar\Category;
use samyar\Ifile;
use samyar\notificationController;
use samyar\Ometa;
use samyar\Order;
use samyar\orderController;
use samyar\Payment;
use samyar\priceController;
use samyar\Provider;
use samyar\cronController;
use samyar\Refill;
use samyar\Service;
use samyar\Smeta;
use samyar\Ticket;
use samyar\Umeta;
use samyar\walletController;

//نمایش عرض بر اساس نماد
function get_currency_text( $currency, $echo = true ) {
	switch ( $currency ) {
		case "USD":
			$text = __( "Dollar", SAMYAR_TEXT_DOMAIN );
			break;
		case "IRT":
			$text = __( "Toman", SAMYAR_TEXT_DOMAIN );
			break;
		case "IRR":
			$text = __( "Rial", SAMYAR_TEXT_DOMAIN );
			break;
		case "AFN":
			$text = __( "Afghani", SAMYAR_TEXT_DOMAIN );
			break;
		default:
			$text = "";
			break;
	}

	if ( $echo ) {
		echo $text;
	} else {
		return $text;
	}
}

//نمایش عرض بر اساس نماد
function kando_get_currency_base_text( $echo = true ) {

	$currency = kando_get_option( 'base_rate', 'IRT' );//قیمت ها در سایت به چه نرخی هستن


	switch ( $currency ) {
		case "USD":
			$text = __( "Dollar", SAMYAR_TEXT_DOMAIN );
			break;
		case "IRT":
			$text = __( "Toman", SAMYAR_TEXT_DOMAIN );
			break;
		case "IRR":
			$text = __( "Rial", SAMYAR_TEXT_DOMAIN );
			break;
		case "AFN":
			$text = __( "Afghani", SAMYAR_TEXT_DOMAIN );
			break;
		default:
			$text = "";
			break;
	}

	if ( $echo ) {
		echo $text;
	} else {
		return $text;
	}
}


//محاسبه قیمت هر سرویس و تبدیل به واحد تومان
//ابتدا بررسی میکند ببینید برای سرویس نرخ خاصی تعیین شده یا خیر اگر تعیین شده باشد آن را در نظر می گیرد
// اگر تعیین نشده بود نرخ عمومی رو برای محاسبه در نظر کی گیره

// محاسبه قیمت هر سرویس و تبدیل به واحد تومان

function get_user_service_price( int $service_id, array $price_list ): ?float {
	// بررسی واردات
	if ( ! is_array( $price_list ) || empty( $price_list ) ) {
		return null; // اگر لیست خالی است یا یک آرایه نیست، null برگردانید
	}

	// جستجو در لیست قیمت‌ها
	foreach ( $price_list as $item ) {
		if ( isset( $item->service_id ) && isset( $item->service_price ) && $item->service_id == $service_id ) {
			return (float) $item->service_price; // تبدیل به عدد اعشاری
		}
	}

	return null; // اگر سرویس پیدا نشد، null برگردانید
}


function calculate_representation_price( $service_id, $level = 0 ) {
	global $wpdb;

	// مقداردهی اولیه
	$public_profit_rate = kando_get_option( 'representation-level-0' ); // درصد سود عمومی
	$USD_rate           = kando_get_option( 'new-currecry-rate' ); // نرخ دلار

	// ★ بهینه‌سازی: نابودی ORM و استفاده از LEFT JOIN
	// به جای دو بار واکشی جداگانه با ORM (Service::find و Provider::find)،
	// همه چیز با یک Query فوق سریع از دیتابیس استخراج شد.
	$query = $wpdb->prepare("
        SELECT s.original_price, s.add_type, s.manual_currency, s.profit_rate, s.representation_rates,
               p.base_currency, p.custom_rate AS api_custom_rate
        FROM {$wpdb->prefix}samyar_services s
        LEFT JOIN {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
        WHERE s.id = %d
    ", $service_id);

	$service_data = $wpdb->get_row($query);

	if ( ! $service_data ) {
		return false; // در صورت عدم وجود سرویس
	}

	// بررسی نرخ‌های نمایندگی مربوط به سرویس
	$representation_rates = $service_data->representation_rates ? json_decode( $service_data->representation_rates, true ) : [];

	// استفاده از مقادیر واکشی شده در JOIN بدون فراخوانی مجدد
	$base_currency        = $service_data->add_type === "manual" ? $service_data->manual_currency : $service_data->base_currency;
	$api_custom_rate      = $service_data->add_type !== "manual" ? $service_data->api_custom_rate : null;

	// تعیین نرخ سود و قیمت بر اساس سطح نمایندگی
	$profit_rate = $public_profit_rate;
	if ( $level > 0 && isset( $representation_rates[ $level ] ) ) {
		$rate        = $representation_rates[ $level ];
		$profit_rate = ! empty( $rate['profit_rate'] ) ? $rate['profit_rate'] : $public_profit_rate;
		if ( ! empty( $rate['price'] ) && $rate['price'] > 0 ) {
			return floatval( $rate['price'] );
		}
	}

	// انتخاب نرخ سود دلخواه برای سطح مشخص یا نرخ عمومی
	if ( $level === 0 && $service_data->profit_rate ) {
		$profit_rate = $service_data->profit_rate;
	} elseif ( $api_custom_rate ) {
		$profit_rate = $api_custom_rate;
	}

	$original_price  = (float) $service_data->original_price;
	$converted_price = kando_convert_price( $original_price, $base_currency );
	$last_price      = floatval( $converted_price + ( $converted_price * ( $profit_rate / 100 ) ) );

	return kando_round_price( $last_price );
}


//محاسبه قیمت نمایندگی

//قیمت اصلی سرویس رو محاسبه میکنه
// این رو می خوایم برای محاسبه سود استفاده کنیم


//محاسبه قیمت نمایندگی
function kando_convert_price_for_original( $original_price, $base_currency ) {
	$price = 0;
	// 🚀 نجات CPU (Loop Caching): استفاده از کش استاتیک برای جلوگیری از فراخوانی مکرر دیتابیس در حلقه‌ها
	static $usd_currecry_rate = null;
	if ($usd_currecry_rate === null) {
		$usd_currecry_rate = kando_get_option( 'new-currecry-rate', 1 );
	}

	switch ( $base_currency ) {
		case "USD":
			$price = $usd_currecry_rate * $original_price;
			break;
		case "IRT":
			$price = $original_price;
			break;
		case "IRR":
			$price = $original_price / 10;
			break;
	}
	return $price;
}

function kando_convert_price( $original_price, $base_currency ) {
	$price = 0;
	// 🚀 نجات CPU: کش کردن مقدار آپشن‌ها در حافظه RAM
	static $usd_currency_rate = null;
	if ($usd_currency_rate === null) {
		$usd_currency_rate = kando_get_option( 'new-currecry-rate', 1 );
	}

	switch ( $base_currency ) {
		case "USD":
			$price = $usd_currency_rate * $original_price;
			break;
		case "IRT":
			$price = $original_price;
			break;
		case "IRR":
			$price = $original_price / 10;
			break;
	}
	return $price;
}


function kando_round_price( $number ) {
	// 🚀 نجات CPU: جلوگیری از دو بار کوئری get_option به ازای هر بار فراخوانی
	static $options_cache = [];
	if (empty($options_cache)) {
		$options_cache['round_price_status'] = (bool) get_option( 'round-price', 0 );
		$options_cache['round_price_number'] = max( 1, (int) get_option( 'round-price-number', 10 ) );
		$options_cache['base_currency']      = get_option( 'site_currency', 'IRT' );
	}

	if ( $options_cache['base_currency'] === "IRT" && $options_cache['round_price_status'] ) {
		$number = floor( $number );

		if ( $options_cache['round_price_number'] === 1000 && $number < 1000 ) {
			return ceil( $number / 100 ) * 100;
		}
		return ceil( $number / $options_cache['round_price_number'] ) * $options_cache['round_price_number'];
	}
	return $number;
}