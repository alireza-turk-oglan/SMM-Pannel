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


/*
 * ------------------------------------------------------------------
 * کش aggregateهای آماری
 * ------------------------------------------------------------------
 * این توابع فقط برای عدد‌های نمایشی (بج‌ها، شمارنده تب‌ها، مجموع‌های داشبورد)
 * استفاده می‌شوند و هیچ‌وقت در مسیر تصمیم مالی قرار نمی‌گیرند.
 *
 * دو لایه دارد:
 *  ۱. memo داخل همین ریکوئست (تکرار کوئری در یک رندر صفر می‌شود)
 *  ۲. transient با TTL کوتاه (پیش‌فرض ۶۰ ثانیه، فیلتر kando_stats_cache_ttl؛ ۰ = غیرفعال)
 *
 * با هر نوشتن روی سفارش/پرداخت/بازگشت/لغو، شماره نسخه کش عوض می‌شود و همه مقادیر
 * کش‌شده بلافاصله بی‌اعتبار می‌شوند؛ کران staleness عملاً فقط برای تغییرات cron است.
 */
if ( ! function_exists( 'kando_stats_cache_ttl' ) ) {
	function kando_stats_cache_ttl() {
		return (int) apply_filters( 'kando_stats_cache_ttl', 60 );
	}
}

if ( ! function_exists( 'kando_stats_cache_ver' ) ) {
	/**
	 * شماره نسخه کش. با پارامتر ورودی مقدار در همین ریکوئست هم به‌روز می‌شود
	 * تا نوشتن و خواندن در یک ریکوئست نسخه اشتباه ثبت نکند.
	 */
	function kando_stats_cache_ver( $ver = null ) {
		static $current = null;
		if ( $ver !== null ) {
			$current = (string) $ver;
		}
		if ( $current === null ) {
			$current = (string) get_option( 'kando_stats_cache_ver', '1' );
		}

		return $current;
	}
}

if ( ! function_exists( 'kando_stats_cache_bump' ) ) {
	function kando_stats_cache_bump() {
		static $bumped = false;
		if ( $bumped || wp_doing_cron() || kando_stats_cache_ttl() <= 0 ) {
			return;
		}
		$bumped = true;

		$ver = (string) microtime( true );
		update_option( 'kando_stats_cache_ver', $ver, false );
		kando_stats_cache_ver( $ver );

		// مقدارهای همین ریکوئست هم باید بی‌اعتبار شوند،
		// وگرنه بعد از نوشتن، عدد قبل از نوشتن نمایش داده می‌شود.
		unset( $GLOBALS['kando_stats_memo'] );
	}
}

if ( ! function_exists( 'kando_stats_cache_flush' ) ) {
	function kando_stats_cache_flush() {
		if ( kando_stats_cache_ttl() <= 0 ) {
			return;
		}
		$ver = (string) microtime( true );
		update_option( 'kando_stats_cache_ver', $ver, false );
		kando_stats_cache_ver( $ver );
		unset( $GLOBALS['kando_stats_memo'] );
	}
}

if ( ! function_exists( 'kando_stats_key' ) ) {
	/**
	 * کلید کش از نام تابع + همه پارامترهای مؤثر (بعد از حل شدن uid) ساخته می‌شود.
	 * نسخه کش داخل مقدار ذخیره می‌شود نه در نام کلید، تا ردیف‌های بی‌صاحب در
	 * جدول option انباشته نشود.
	 */
	function kando_stats_key( $name, ...$parts ) {
		return 'kando_stats_' . $name . '_' . md5( implode( '|', array_map( 'strval', $parts ) ) );
	}
}

if ( ! function_exists( 'kando_stats_cached' ) ) {
	/**
	 * مقدار تولیدشده توسط $producer را با کش دولایه برمی‌گرداند.
	 * اگر نسخه داخل کش با نسخه فعلی فرق داشته باشد، کش بی‌اعتبار حساب می‌شود.
	 */
	function kando_stats_cached( $key, callable $producer ) {
		if ( ! isset( $GLOBALS['kando_stats_memo'] ) || ! is_array( $GLOBALS['kando_stats_memo'] ) ) {
			$GLOBALS['kando_stats_memo'] = array();
		}
		$memo =& $GLOBALS['kando_stats_memo'];

		if ( array_key_exists( $key, $memo ) ) {
			return $memo[ $key ];
		}

		$ttl = kando_stats_cache_ttl();
		if ( $ttl > 0 ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) && isset( $cached['ver'], $cached['val'] ) && $cached['ver'] === kando_stats_cache_ver() ) {
				$memo[ $key ] = $cached['val'];

				return $cached['val'];
			}
		}

		$value        = $producer();
		$memo[ $key ] = $value;
		if ( $ttl > 0 ) {
			set_transient( $key, array( 'ver' => kando_stats_cache_ver(), 'val' => $value ), $ttl );
		}

		return $value;
	}
}

add_action( 'kando_after_success_add_order', 'kando_stats_cache_bump' );
add_action( 'kando_after_success_update_order', 'kando_stats_cache_bump' );
add_action( 'kando_order_paid_successfully', 'kando_stats_cache_bump' );
add_action( 'kando_after_successful_payment', 'kando_stats_cache_bump' );
add_action( 'kando_after_success_add_credit', 'kando_stats_cache_bump' );

//وضعیتی که از api گرفته میشه رو به فارسی تبدیل میکنه
function get_api_status( $status ) {
	switch ( $status ) { // Status received from the API
		case "pending":
			$status = __( "In Progress", SAMYAR_TEXT_DOMAIN );
			break;
		case "processing":
			$status = __( "Processing", SAMYAR_TEXT_DOMAIN );
			break;
		case "inprogress":
			$status = __( "In Progress", SAMYAR_TEXT_DOMAIN );
			break;
		case "completed":
			$status = __( "Completed", SAMYAR_TEXT_DOMAIN );
			break;
		case "partial":
			$status = __( "Partial", SAMYAR_TEXT_DOMAIN );
			break;
		case "canceled":
			$status = __( "Canceled", SAMYAR_TEXT_DOMAIN );
			break;
		case "refunded":
			$status = __( "Refunded", SAMYAR_TEXT_DOMAIN );
			break;
		case "awaiting":
			$status = __( "Awaiting", SAMYAR_TEXT_DOMAIN );
			break;
		default:
			$status = $status;
			break;
	}

	return $status;
}


if ( ! function_exists( "get_admins_mobile_number" ) ) {
	function get_admins_mobile_number() {
		global $wpdb;
		$mobiles = $wpdb->get_col("
        SELECT m2.meta_value 
        FROM {$wpdb->usermeta} m1
        INNER JOIN {$wpdb->usermeta} m2 ON m1.user_id = m2.user_id
        WHERE m1.meta_key = '{$wpdb->prefix}capabilities' AND m1.meta_value LIKE '%\"administrator\"%'
        AND m2.meta_key = 'mobile' AND m2.meta_value != ''
    ");
		return $mobiles ? $mobiles : [];
	}
}

if ( ! function_exists( "kando_get_admins_ids" ) ) {
	function kando_get_admins_ids() {
		global $wpdb;
		$ids = $wpdb->get_col("
        SELECT u.ID 
        FROM {$wpdb->users} u
        INNER JOIN {$wpdb->usermeta} m ON u.ID = m.user_id
        WHERE m.meta_key = '{$wpdb->prefix}capabilities' AND m.meta_value LIKE '%\"administrator\"%'
        AND u.user_email != ''
    ");
		return $ids ? array_map('intval', $ids) : [];
	}
}

// میزان کل هزینه هایی که کاربر انجام داده
if ( ! function_exists( "samyar_get_cost_for_user" ) ) {
	function samyar_get_cost_for_user() {
		global $wpdb;

		$user_id = get_current_user_id();

		return kando_stats_cached( kando_stats_key( 'user_cost', $user_id ), function () use ( $wpdb, $user_id ) {
			// محاسبه مجموع هزینه‌های کاربر
			$total_cost = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT SUM(amount) FROM {$wpdb->prefix}samyar_payments WHERE uid = %d AND payment_type = %s AND status = %d",
					$user_id, "decrease-credit", 1
				)
			);

			$total_cost = $total_cost ? (float) $total_cost : 0; // اگر نتیجه NULL بود، مقدار 0 بدهد

			// محاسبه مجموع بازپرداخت‌های کاربر
			$total_refund = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT SUM(amount) FROM {$wpdb->prefix}samyar_payments WHERE uid = %d AND payment_type = %s AND status = %d",
					$user_id, "refund", 1
				)
			);

			$total_refund = $total_refund ? (float) $total_refund : 0; // اگر نتیجه NULL بود، مقدار 0 بدهد

			// محاسبه هزینه نهایی با کم کردن بازپرداخت‌ها از مجموع هزینه‌ها
			$final_cost = $total_cost - $total_refund;

			return priceController::kandoFormatPrice( $final_cost, false )['price_for_show_formatted'];
		} );
	}
}


function samyar_status_color( $status ) {

	switch ( $status ) {
		case 'completed':
			$class = 'button-green';
			break;
		case 'processing':
			$class = 'button-light';
			break;

		case 'inprogress':
			$class = 'button-default';
			break;
		case 'pending':
			$class = 'button-blue';
			break;
		case 'partial':
			$class = 'button-orange';
			break;
		case 'refunded':
			$class = 'button-red';
			break;
		case 'canceled':
			$class = 'button-aqua';
			break;
		case 'awaiting':
			$class = 'button-violet';
			break;
		case 'awaiting_cancel':
			$class = 'button-red';
			break;
		case 'success':
			$class = 'button-green';
			break;
		default:
			$class = 'button-default';
			break;


	}

	return $class;
}


if ( ! function_exists( "Total_users_money_balance" ) ) {
	/**
	 * مجموع کل موجودی کیف پول تمام کاربران را محاسبه می‌کند.
	 *
	 * @return float مجموع موجودی.
	 * @throws RuntimeException اگر خطای دیتابیس رخ دهد.
	 */
	function Total_users_money_balance() {
		global $wpdb;

		return kando_stats_cached( kando_stats_key( 'all_wallet_balance' ), function () use ( $wpdb ) {
			// اگر کلاس شما در namespace قرار دارد، به آن اشاره کنید
			// مثال: $wallet_controller = \samyar\walletController::getInstance();
			$wallet_controller = walletController::getInstance();
			$wallet_meta_key   = $wallet_controller->get_meta_key();

			$query = $wpdb->prepare(
				"SELECT SUM(CAST(meta_value AS DECIMAL(20,4))) FROM {$wpdb->usermeta} WHERE meta_key = %s",
				$wallet_meta_key
			);
			$sum   = $wpdb->get_var( $query );

			// بررسی خطای دیتابیس
			if ( $wpdb->last_error ) {
				$error_message = 'خطا در محاسبه مجموع موجودی کاربران: ' . $wpdb->last_error;
				error_log( $error_message );

				// گزینه ۱: پرتاب Exception (پیشنهادی برای مدیریت خطای بهتر)
//            throw new \RuntimeException($error_message);

				// گزینه ۲: بازگرداندن یک مقدار خاص برای خطا (مانند null یا false)
				// return null;

				// گزینه ۳: رفتار فعلی شما (بازگرداندن 0)
				return 0.0;
			}

			// اگر $sum برابر با null بود (یعنی هیچ رکوردی پیدا نشد یا خطایی رخ داده که در بالا مدیریت نشده)
			// مقدار 0.0 را برمی‌گردانیم. DECIMAL(20,4) همیشه عددی برمی‌گرداند، پس sum یا عددی است یا null از get_var.
			return $sum !== null ? (float) $sum : 0.0;
		} );
	}
}



if ( ! function_exists( 'Total_providers_money_balance_with_conversion' ) ) {

	/**
	 * موجودی کل ارائه‌دهندگان را با در نظر گرفتن تبدیل ارز محاسبه می‌کند.
	 *
	 * این تابع لیست تمام ارائه‌دهندگان را از دیتابیس دریافت کرده،
	 * ارز پایه هر کدام را با ارز پایه سایت مقایسه می‌کند و در صورت نیاز،
	 * موجودی را قبل از افزودن به جمع کل، تبدیل می‌کند.
	 *
	 * @return float مجموع کل موجودی به ارز پایه سایت.
	 */
	function Total_providers_money_balance_with_conversion() {

		global $wpdb;

		return kando_stats_cached( kando_stats_key( 'providers_balance', get_option( 'site_currency', 'IRT' ) ), function () use ( $wpdb ) {

			// مرحله ۱: دریافت ارز پایه سایت از تنظیمات وردپرس (پیش‌فرض: IRT)
			$siteCurrency = get_option( 'site_currency', 'IRT' );

			// مرحله ۲: دریافت موجودی و ارز پایه تمام ارائه‌دهندگان از دیتابیس
			$table_name = $wpdb->prefix . 'samyar_api_provider';
			$providers  = $wpdb->get_results( "SELECT balance, base_currency FROM {$table_name} WHERE balance IS NOT NULL" );

			$total_balance = 0.0;

			// اگر هیچ ارائه‌دهنده‌ای یافت نشد، صفر را برگردان
			if ( empty( $providers ) ) {
				return 0.0;
			}

			// مرحله ۳: حلقه برای پیمایش بین ارائه‌دهندگان و محاسبه مجموع موجودی
			foreach ( $providers as $provider ) {

				$balance          = (float) $provider->balance;
				// اگر ارز پایه برای ارائه‌دهنده مشخص نشده بود، ارز سایت را به عنوان پیش‌فرض در نظر بگیر
				$providerCurrency = ! empty( $provider->base_currency ) ? $provider->base_currency : $siteCurrency;

				// مرحله ۴: بررسی و تبدیل ارز در صورت نیاز
				if ( $providerCurrency === $siteCurrency ) {
					// اگر ارز ارائه‌دهنده با ارز سایت یکی بود، موجودی را مستقیم به جمع اضافه کن
					$total_balance += $balance;
				} else {
					// اگر ارزها متفاوت بودند، از فانکشن تبدیل ارز استفاده کن
					// این بخش فرض می‌کند که کلاس 'samyar\priceController' در دسترس است
					if ( class_exists( 'samyar\priceController' ) ) {
						// با فراخوانی متد kandoConvertCurrency، مبلغ به ارز پایه سایت تبدیل می‌شود
						// پارامتر سوم (false) باعث می‌شود که عدد خام (float) برگردانده شود نه آرایه فرمت شده
						$converted_balance = \samyar\priceController::kandoConvertCurrency( $balance, $providerCurrency, $siteCurrency, false );
						$total_balance    += (float) $converted_balance;
					} else {
						// اگر به هر دلیلی کلاس در دسترس نبود، برای جلوگیری از محاسبه اشتباه، این موجودی را نادیده می‌گیریم
						// می‌توانید در اینجا یک لاگ خطا نیز ثبت کنید
						error_log( "Error: Class 'samyar\priceController' not found for currency conversion." );
					}
				}
			}

			// مرحله ۵: برگرداندن مجموع کل به صورت float
			return (float) $total_balance;
		} );
	}
}

if ( ! function_exists( "order_status_array" ) ) {
	function order_status_array() {
		$data = array(
			'error',
			'awaiting_action',
			'custom_order',
			'pending',
			'processing',
			'inprogress',
			'completed',
			'partial',
			'canceled',
			'refunded',
			'awaiting',
//            'late_update_status',
			'awaiting_cancel',
		);

		return $data;
	}
}

if ( ! function_exists( "refill_order_status_array" ) ) {
	function refill_order_status_array() {
		$data = array( 'pending', 'inprogress', 'completed', 'rejected', 'error', 'awaiting_action' );

		return $data;
	}
}

if ( ! function_exists( "cancel_order_status_array" ) ) {
	function cancel_order_status_array() {
		return array( 'pending', 'success', 'error' );
	}
}


if ( ! function_exists( "get_user_order_counts" ) ) {

	function get_user_order_counts( $uid = '' ) {
		global $wpdb;

		// تغییر مهم: استفاده از kando_is_normal_user به جای samyar_is_admin
		if ( kando_is_normal_user() ) {
			$uid = get_current_user_id();
		}

		return kando_stats_cached( kando_stats_key( 'order_counts', $uid ), function () use ( $wpdb, $uid ) {
			// 1. لیست کامل و هماهنگ وضعیت‌ها با دیتابیس
			$statuses = [
				'all'             => 0,
				'custom_order'    => 0, // شمارنده سفارشات دستی
				'pending'         => 0,
				'processing'      => 0,
				'inprogress'      => 0,
				'completed'       => 0,
				'partial'         => 0,
				'canceled'        => 0,
				'refunded'        => 0,
				'error'           => 0,
				'fail'            => 0,
				'awaiting'        => 0,
				'awaiting_action' => 0,
				'awaiting_cancel' => 0,
				'active'          => 0,
			];

			// 2. کوئری اصلی برای شمارش تمام وضعیت‌ها
			$query = "SELECT status, COUNT(*) as count
	                  FROM {$wpdb->prefix}samyar_orders
	                  WHERE (service_type <> %s OR service_type IS NULL) AND is_drip_feed <> %d AND main_order_id IS NULL";

			$queryParams = [ 'subscriptions', 1 ];

			if ( ! empty( $uid ) ) {
				$query         .= " AND uid = %d";
				$queryParams[] = $uid;
			}

			$main_results = $wpdb->get_results( $wpdb->prepare( $query . " GROUP BY status", ...$queryParams ) );

			// پر کردن آرایه با نتایج اصلی
			if ( $main_results ) {
				foreach ( $main_results as $result ) {
					if ( array_key_exists( $result->status, $statuses ) ) {
						$statuses[ $result->status ] = (int) $result->count;
					}
				}
			}


			// 3. کوئری دوم برای شمارش جداگانه سفارشات دستی (pending و non-api)
			$queryCustomOrder = "SELECT COUNT(*) as count
	                             FROM {$wpdb->prefix}samyar_orders
	                             WHERE status = %s
	                               AND (service_type <> %s OR service_type IS NULL)
	                               AND api_provider_id = %d
	                               AND is_drip_feed <> %d
	                               AND main_order_id IS NULL";

			$queryCustomOrderParams = [ 'pending', 'subscriptions', 0, 1 ];

			if ( ! empty( $uid ) ) {
				$queryCustomOrder         .= " AND uid = %d";
				$queryCustomOrderParams[] = $uid;
			}

			$custom_order_count = $wpdb->get_var( $wpdb->prepare( $queryCustomOrder, ...$queryCustomOrderParams ) );
			if ( $custom_order_count ) {
				$statuses['custom_order'] = (int) $custom_order_count;
			}


			// 4. محاسبه تعداد کل سفارشات (همچنان بدون در نظر گرفتن 'awaiting')
			$statuses['all'] = array_sum( array_filter( $statuses, function ( $key ) {
				// 'awaiting' و 'custom_order' را از جمع کل حذف می‌کنیم چون custom_order زیرمجموعه pending است.
				return ! in_array( $key, [ 'awaiting', 'custom_order' ] );
			}, ARRAY_FILTER_USE_KEY ) );


			return $statuses;
		} );
	}
}

if ( ! function_exists( "get_count_orders" ) ) {
	function get_count_orders( $status = "", $uid = '' ) {
		global $wpdb;
		if ( kando_is_normal_user() ) {
			$uid = get_current_user_id();
		}

		if ( $status === "late_update_status" ) {
			$order_class = new orderController();
			return $order_class->get_orders_late_update_status( true );
		}
		if ( $status === "custom_order" ) {
			$order_class = new orderController();
			return $order_class->get_orders_custom();
		}

		return kando_stats_cached( kando_stats_key( 'count_orders', $status, $uid ), function () use ( $wpdb, $status, $uid ) {
			$where  = [ "(service_type <> 'subscriptions' OR service_type IS NULL)", "is_drip_feed <> 1", "main_order_id IS NULL" ];
			$params = [];

			if ( $status === "all" ) {
				$where[]  = "status <> %s";
				$params[] = "awaiting";
			} elseif ( ! empty( $status ) ) {
				$where[]  = "status = %s";
				$params[] = $status;
			}

			if ( ! empty( $uid ) ) {
				$where[]  = "uid = %d";
				$params[] = $uid;
			}

			$query = "SELECT COUNT(id) FROM {$wpdb->prefix}samyar_orders";
			if ( ! empty( $where ) ) {
				$query .= " WHERE " . implode( " AND ", $where );

				return (int) $wpdb->get_var( $wpdb->prepare( $query, ...$params ) );
			}

			return (int) $wpdb->get_var( $query );
		} );
	}
}

if ( ! function_exists( "get_count_dripfeed_orders" ) ) {
	function get_count_dripfeed_orders( $status = "", $uid = '' ) {
		global $wpdb;
		if ( kando_is_normal_user() ) {
			$uid = get_current_user_id();
		}

		return kando_stats_cached( kando_stats_key( 'count_dripfeed', $status, $uid ), function () use ( $wpdb, $status, $uid ) {
			$where  = [ "is_drip_feed = 1" ];
			$params = [];

			if ( $status !== "all" && ! empty( $status ) ) {
				$where[]  = "status = %s";
				$params[] = $status;
			}
			if ( ! empty( $uid ) ) {
				$where[]  = "uid = %d";
				$params[] = $uid;
			}

			$query = "SELECT COUNT(id) FROM {$wpdb->prefix}samyar_orders WHERE " . implode( " AND ", $where );

			return (int) $wpdb->get_var( $wpdb->prepare( $query, ...$params ) );
		} );
	}
}

if ( ! function_exists( "get_count_refill_orders" ) ) {
	function get_count_refill_orders( $status = "", $uid = '' ) {
		global $wpdb;
		if ( kando_is_normal_user() ) {
			$uid = get_current_user_id();
		}

		return kando_stats_cached( kando_stats_key( 'count_refill', $status, $uid ), function () use ( $wpdb, $status, $uid ) {
			$where  = [ "1=1" ];
			$params = [];

			if ( $status !== "all" && ! empty( $status ) ) {
				$where[]  = "status = %s";
				$params[] = $status;
			}
			if ( ! empty( $uid ) ) {
				$where[]  = "uid = %d";
				$params[] = $uid;
			}

			$query = "SELECT COUNT(id) FROM {$wpdb->prefix}samyar_refill WHERE " . implode( " AND ", $where );

			return (int) $wpdb->get_var( ! empty( $params ) ? $wpdb->prepare( $query, ...$params ) : $query );
		} );
	}
}

if ( ! function_exists( "get_count_cancel_orders" ) ) {
	function get_count_cancel_orders( $status = "", $uid = '' ) {
		global $wpdb;
		if ( kando_is_normal_user() ) {
			$uid = get_current_user_id();
		}

		return kando_stats_cached( kando_stats_key( 'count_cancel', $status, $uid ), function () use ( $wpdb, $status, $uid ) {
			$where  = [ "1=1" ];
			$params = [];

			if ( $status !== "all" && ! empty( $status ) ) {
				$where[]  = "status = %s";
				$params[] = $status;
			}
			if ( ! empty( $uid ) ) {
				$where[]  = "uid = %d";
				$params[] = $uid;
			}

			$query = "SELECT COUNT(id) FROM {$wpdb->prefix}samyar_order_cancel WHERE " . implode( " AND ", $where );

			return (int) $wpdb->get_var( ! empty( $params ) ? $wpdb->prepare( $query, ...$params ) : $query );
		} );
	}
}

if ( ! function_exists( "get_count_payments" ) ) {
	function get_count_payments( $gateway = "" ) {
		global $wpdb;

		// uid مؤثر باید بیرون از_closure و داخل کلید کش حل شود،
		// وگرنه شمارنده یک کاربر به کاربر دیگر سرو می‌شود.
		$uid = kando_is_normal_user() ? get_current_user_id() : 0;

		return kando_stats_cached( kando_stats_key( 'count_payments', $gateway, $uid ), function () use ( $wpdb, $gateway, $uid ) {
			$where  = [ "payment_type = 'add-credit'", "order_id IS NULL" ];
			$params = [];

			if ( ! empty( $uid ) ) {
				$where[]  = "uid = %d";
				$params[] = $uid;
			}
			if ( $gateway !== "all" && ! empty( $gateway ) ) {
				$where[]  = "gateway = %s";
				$params[] = $gateway;
			}

			$query = "SELECT COUNT(id) FROM {$wpdb->prefix}samyar_payments WHERE " . implode( " AND ", $where );

			return (int) $wpdb->get_var( ! empty( $params ) ? $wpdb->prepare( $query, ...$params ) : $query );
		} );
	}
}

if ( ! function_exists( "get_count_payments_all" ) ) {
	function get_count_payments_all( $gateway = "" ) {
		global $wpdb;

		$uid = kando_is_normal_user() ? get_current_user_id() : 0;

		return kando_stats_cached( kando_stats_key( 'count_payments_all', $gateway, $uid ), function () use ( $wpdb, $gateway, $uid ) {
			$where  = [ "1=1" ];
			$params = [];

			if ( ! empty( $uid ) ) {
				$where[]  = "uid = %d";
				$params[] = $uid;
			}
			if ( $gateway !== "all" && ! empty( $gateway ) ) {
				$where[]  = "gateway = %s";
				$params[] = $gateway;
			}

			$query = "SELECT COUNT(id) FROM {$wpdb->prefix}samyar_payments WHERE " . implode( " AND ", $where );

			return (int) $wpdb->get_var( ! empty( $params ) ? $wpdb->prepare( $query, ...$params ) : $query );
		} );
	}
}

if ( ! function_exists( 'samyar_truncate_string' ) ) {
	function samyar_truncate_string( $string = "", $max_length = 50, $ellipsis = "...", $trim = true ) {
		$max_length = (int) $max_length;
		if ( $max_length < 1 ) {
			$max_length = 50;
		}

		if ( ! is_string( $string ) ) {
			$string = "";
		}

		if ( $trim ) {
			$string = trim( $string );
		}

		if ( ! is_string( $ellipsis ) ) {
			$ellipsis = "...";
		}

		$string_length   = mb_strlen( $string );
		$ellipsis_length = mb_strlen( $ellipsis );
		if ( $string_length > $max_length ) {
			if ( $ellipsis_length >= $max_length ) {
				$string = mb_substr( $ellipsis, 0, $max_length );
			} else {
				$string = mb_substr( $string, 0, $max_length - $ellipsis_length )
				          . $ellipsis;
			}
		}

		return $string;
	}
}

function samyar_new_action_user( $actions, $user ) {
	$actions['new_action'] = "<a class='new_action' target='_blank' href='" . home_url( "dashboard/?action=timeline&user=$user->ID" ) . "'>" . esc_html__( 'user actions', SAMYAR_TEXT_DOMAIN ) . "</a>  | ";
	$actions['new_action'] .= "<a class='new_action' target='_blank' href='" . home_url( "dashboard/?action=orders&user=$user->ID" ) . "'>" . esc_html__( 'user orders', SAMYAR_TEXT_DOMAIN ) . "</a>";

	return $actions;
}
function kando_pre_user_search( $user_search ) {
	global $wpdb;
	if ( ! isset( $_GET['s'] ) ) {
		return;
	}

	//Enter Your Meta Fields To Query
	$search_array = array( "mobile", "first_name", "last_name" );

	$user_search->query_from .= " INNER JOIN {$wpdb->usermeta} ON {$wpdb->users}.ID={$wpdb->usermeta}.user_id AND (";
	for ( $i = 0, $iMax = count( $search_array ); $i < $iMax; $i ++ ) {
		if ( $i > 0 ) {
			$user_search->query_from .= " OR ";
		}
		$user_search->query_from .= "{$wpdb->usermeta}.meta_key='" . $search_array[ $i ] . "'";
	}
	$user_search->query_from  .= ")";
	$custom_where             = $wpdb->prepare( "{$wpdb->usermeta}.meta_value LIKE '%s'", "%" . $_GET['s'] . "%" );
	$user_search->query_where = str_replace( 'WHERE 1=1 AND (', "WHERE 1=1 AND ({$custom_where} OR ", $user_search->query_where );

}


if ( ! function_exists( 'kandoGetUserByMobile' ) ) {
	/**
	 * کاربر را بر اساس شماره موبایل با استفاده از یک کوئری بهینه JOIN پیدا می‌کند.
	 *
	 * @param string $mobile شماره موبایل برای جستجو.
	 *
	 * @return \WP_User|false آبجکت کاربر در صورت یافتن، در غیر این صورت false.
	 */
	function kandoGetUserByMobile( $mobile ) {
		global $wpdb;

		// نام جداول وردپرس
		$users_table    = $wpdb->users;
		$usermeta_table = $wpdb->usermeta;

		$candidates   = \samyar\smsController::getInstance()->mobileCandidates( $mobile );
		$placeholders = implode( ',', array_fill( 0, count( $candidates ), '%s' ) );

		// کوئری واحد با INNER JOIN برای پیدا کردن مستقیم کاربر
		$user = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT u.*
                FROM {$users_table} AS u
                INNER JOIN {$usermeta_table} AS um ON u.ID = um.user_id
                WHERE um.meta_key = 'mobile' AND um.meta_value IN ($placeholders)
                LIMIT 1",
				$candidates
			)
		);

		// get_row یا آبجکت کاربر را برمی‌گرداند یا null.
		// ما برای سازگاری با خروجی قبلی، در صورت عدم یافتن، false برمی‌گردانیم.
		if ( $user ) {
			return new \WP_User( $user );
		}

		return false;
	}
}