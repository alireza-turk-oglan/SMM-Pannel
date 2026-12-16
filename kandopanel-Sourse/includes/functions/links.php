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

//تاریخ خاصی رو میگیره و مشخص میکنه چقدر ازش گذشته
function kando_date_ago( $date, $echo = true ) {
	// تاریخ مورد نظر
// تبدیل تاریخ به فرمت timestamp
	$timestamp = strtotime( $date );

// تبدیل تاریخ به "چند واحد زمانی پیش"
	$human_readable_date = human_time_diff( $timestamp, current_time( 'timestamp' ) ) . ' ' . __( "ago", SAMYAR_TEXT_DOMAIN );

	if ( ! $echo ) {
		return $human_readable_date; // مثال: "3 ساعت پیش"
	}

	echo $human_readable_date; // مثال: "3 ساعت پیش"

}

function kando_count_notification() {
	global $wpdb;
	// 🚀 انهدام ORM: جلوگیری از لود مدل Notification و استفاده از کوئری مستقیم
	$table = $wpdb->prefix . 'samyar_notifications';
	return (int) $wpdb->get_var($wpdb->prepare(
		"SELECT COUNT(id) FROM $table WHERE for_user = %d AND seen = 0",
		get_current_user_id()
	));
}


function kando_com_price( $a, $b ) {
	$key = 'service_price';
	if ( $a->$key < $b->$key ) {
		return - 1;
	} else if ( $a->$key > $b->$key ) {
		return 1;
	}

	return 0;
}

function kando_com_order( $a, $b ) {
	$key = 'ordering';
	if ( $a->$key < $b->$key ) {
		return - 1;
	} else if ( $a->$key > $b->$key ) {
		return 1;
	}

	return 0;
}

function kando_com_price2( $a, $b ) {
	$a = (object) $a;
	$b = (object) $b;

	$key = 'price';
	if ( $a->$key < $b->$key ) {
		return - 1;
	} else if ( $a->$key > $b->$key ) {
		return 1;
	}

	return 0;
}

function kando_com_order2( $a, $b ) {
	$a   = (object) $a;
	$b   = (object) $b;
	$key = 'sort';
	if ( $a->$key < $b->$key ) {
		return - 1;
	} else if ( $a->$key > $b->$key ) {
		return 1;
	}

	return 0;
}

function kando_get_category_by_enable_service() {
	//start category list
	global $wpdb;

	$table_categories = $wpdb->prefix . 'samyar_categories';
	$table_services   = $wpdb->prefix . 'samyar_services';
	$table_provider   = $wpdb->prefix . 'samyar_api_provider';
	$table_user_off   = $wpdb->prefix . 'samyar_user_disable_service';

	// همان شرطی که فهرست سرویس‌های فرم سفارش و اعتبارسنجی نهایی سفارش استفاده می‌کند:
	// سرویس فعال + دسته فعال + ارائه‌دهنده فعال (یا سرویس دستی بدون ارائه‌دهنده).
	$sql = "SELECT c.*
    FROM $table_categories c
    WHERE c.status = %d
      AND EXISTS (
          SELECT 1
          FROM $table_services s
          LEFT JOIN $table_provider p ON s.api_provider_id = p.id
          WHERE s.cate_id = c.id
            AND s.status = %d
            AND ( s.api_provider_id IS NULL OR s.api_provider_id = 0 OR p.status = 1 )";

	$params = array( 1, 1 );

	// سرویس‌هایی که خود کاربر در این پنل خاموش کرده، در فهرست سرویس‌ها هم نمایش داده نمی‌شوند؛
	// پس نباید دسته‌ای را فقط به خاطر آن‌ها باز نگه دارند.
	$user_id = get_current_user_id();
	if ( $user_id ) {
		$sql      .= " AND NOT EXISTS ( SELECT 1 FROM $table_user_off u WHERE u.service_id = s.id AND u.uid = %d )";
		$params[] = $user_id;
	}

	$sql .= "      )
    ORDER BY c.sort ASC";

// اجرای کوئری و گرفتن نتایج
	$categories = $wpdb->get_results( $wpdb->prepare( $sql, ...$params ) );

	return $categories;
//end category list
}


if ( ! function_exists( 'kando_get_header_list' ) ) {
	function kando_get_header_list() {
		global $wpdb;

		// 🚀 نابودی ORM (get_posts): جلوگیری از ساخت ده‌ها آبجکت WP_Post در مموری
		$header_posts = $wpdb->get_results("SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'kandoheader' AND post_status = 'publish'");

		$headers            = array();
		$headers['0']       = __( "Theme Default", SAMYAR_TEXT_DOMAIN );
		$headers['disable'] = __( "Disabled", SAMYAR_TEXT_DOMAIN );
		foreach ( $header_posts as $value ) {
			$headers[ $value->ID ] = $value->post_title;
		}

		return $headers;
	}
}
if ( ! function_exists( 'kando_get_footer_list' ) ) {
	function kando_get_footer_list() {
		global $wpdb;

		// 🚀 نابودی ORM (get_posts)
		$footer_posts = $wpdb->get_results("SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'kandofooter' AND post_status = 'publish'");

		$footers            = array();
		$footers['0']       = __( "Theme Default", SAMYAR_TEXT_DOMAIN );
		$footers['disable'] = __( "Disabled", SAMYAR_TEXT_DOMAIN );
		foreach ( $footer_posts as $value ) {
			$footers[ $value->ID ] = $value->post_title;
		}

		return $footers;
	}
}

function get_link_types() {
	// Instagram
	$types['instagram']['instagram_profile_link']       = __( "Instagram Profile Link", SAMYAR_TEXT_DOMAIN );
	$types['instagram']['instagram_profile_id']         = __( "Instagram Profile ID", SAMYAR_TEXT_DOMAIN );
	$types['instagram']['instagram_profile_id_or_link'] = __( "Instagram Profile ID or Link", SAMYAR_TEXT_DOMAIN );
	$types['instagram']['instagram_post_id']            = __( "Instagram Post/Reels/IGTV Link", SAMYAR_TEXT_DOMAIN );

	// Telegram
	$types['telegram']['telegram_group_channel'] = __( "Telegram Group/Channel Link", SAMYAR_TEXT_DOMAIN );
	$types['telegram']['telegram_id']            = __( "Telegram Group/Channel ID", SAMYAR_TEXT_DOMAIN );
	$types['telegram']['telegram_id_or_link']    = __( "Telegram Group/Channel ID or Link", SAMYAR_TEXT_DOMAIN );
	$types['telegram']['telegram_post_link']     = __( "Telegram Post Link", SAMYAR_TEXT_DOMAIN );

	// Rubika
	$types['rubika']['rubika_link']       = __( "Rubika Link (Profile, Channel, Group, Page)", SAMYAR_TEXT_DOMAIN );
	$types['rubika']['rubika_id']         = __( "Rubika ID", SAMYAR_TEXT_DOMAIN );
	$types['rubika']['rubika_id_or_link'] = __( "Rubika ID or Link", SAMYAR_TEXT_DOMAIN );
	$types['rubika']['rubika_post_link']  = __( "Rubika Post Link", SAMYAR_TEXT_DOMAIN );

	// Bale
	$types['bale']['bale_group_link'] = __( "Bale Group Link", SAMYAR_TEXT_DOMAIN );
	$types['bale']['bale_id']         = __( "Bale ID", SAMYAR_TEXT_DOMAIN );
	$types['bale']['bale_id_or_link'] = __( "Bale Channel ID or Link", SAMYAR_TEXT_DOMAIN );
	$types['bale']['bale_post_link']  = __( "Bale Post Link", SAMYAR_TEXT_DOMAIN );

	// Rubino
	$types['rubino']['rubino_profile_id_or_link'] = __( "Rubino Profile ID or Link", SAMYAR_TEXT_DOMAIN );
	$types['rubino']['rubino_post_link']          = __( "Rubino Post Link", SAMYAR_TEXT_DOMAIN );
	$types['rubino']['rubino_story']              = __( "Rubino Story Username", SAMYAR_TEXT_DOMAIN );

	// Aparat
	$types['aparat']['aparat_profile_id_or_link'] = __( "Aparat Profile ID or Link", SAMYAR_TEXT_DOMAIN );
	$types['aparat']['aparat_video_link']         = __( "Aparat Video Link", SAMYAR_TEXT_DOMAIN );

	$types = apply_filters( 'kando_link_types', $types );
	return $types;
}

function kando_persian_text( $brand ) {
	$translated_text = $brand; // مقدار پیش‌فرض

	switch ( $brand ) {
		case 'instagram':
			return __( "Instagram", SAMYAR_TEXT_DOMAIN );
			break;
		case 'telegram':
			return __( "Telegram", SAMYAR_TEXT_DOMAIN );
			break;
		case 'rubika':
			return __( "Rubika", SAMYAR_TEXT_DOMAIN );
			break;
		case 'bale':
			return __( "Bale", SAMYAR_TEXT_DOMAIN );
			break;
		case 'rubino':
			return __( "Rubino", SAMYAR_TEXT_DOMAIN );
			break;
		case 'aparat':
			return __( "Aparat", SAMYAR_TEXT_DOMAIN );
			break;
	}
	// Allow external developers to translate their custom brands
	return apply_filters( 'kando_brand_translation', $translated_text, $brand );
}

/**
 * پاکسازی لینک/آیدی سفارش بدون اضافه‌کردن http:// به متن‌های غیرلینک.
 * فقط اگر کاربر خودش http:// یا https:// نوشته باشد از esc_url_raw استفاده می‌شود.
 */
function kando_sanitize_order_link( $link ) {
	$link = trim( wp_strip_all_tags( (string) $link ) );
	if ( preg_match( '#^https?://#i', $link ) ) {
		return esc_url_raw( $link );
	}

	return sanitize_text_field( $link );
}

function kando_link_type_checker( $link, $category = [], $service = [], $service_id = "" ) {

	$link_types = "default";

	// بهینه‌سازی سراسری و قدرتمند حافظه (Memory Efficient)
	// پاک کردن پارامترهای اضافی (مثل ?igsh=...) از انتهای تمام لینک‌ها با تابع سریع strtok
	// این کار تمام کیس‌ها را پوشش داده و نیاز به explode های تکراری داخل switch را از بین می‌برد.
	$clean_link = strtok($link, '?');

	// دریافت بهینه link_type بدون درگیر کردن Active Record و مموری بلات
	if ( ! empty( $service_id ) ) {
		$service_id = (int)$service_id;
		$cache_key = "kando_link_type_{$service_id}";

		$cached_type = wp_cache_get($cache_key, 'kandopanel_api');

		if (false !== $cached_type) {
			$link_types = $cached_type;
		} else {
			global $wpdb;
			// فقط فیلدهای مورد نیاز را با یک JOIN سریع می‌گیریم
			$sql = $wpdb->prepare(
				"SELECT s.link_type AS s_type, c.link_type AS c_type 
                 FROM {$wpdb->prefix}samyar_services s 
                 LEFT JOIN {$wpdb->prefix}samyar_categories c ON s.cate_id = c.id 
                 WHERE s.id = %d LIMIT 1",
				$service_id
			);
			$type_data = $wpdb->get_row($sql);

			if ($type_data) {
				if ($type_data->s_type !== 'default' && !is_null($type_data->s_type)) {
					$link_types = $type_data->s_type;
				} elseif ($type_data->c_type !== 'default' && !is_null($type_data->c_type)) {
					$link_types = $type_data->c_type;
				}
			}
			// کش کردن نوع لینک برای یک ساعت (چون نوع لینک یک سرویس به ندرت تغییر می‌کند)
			wp_cache_set($cache_key, $link_types, 'kandopanel_api', 3600);
		}
	} else {
		// جلوگیری از Fatal Error در PHP 8 (بررسی ایمن آرایه و آبجکت)
		if (is_object($service) && isset($service->link_type) && $service->link_type !== "default" && !is_null($service->link_type)) {
			$link_types = $service->link_type;
		} elseif (is_object($category) && isset($category->link_type) && $category->link_type !== "default" && !is_null($category->link_type)) {
			$link_types = $category->link_type;
		} elseif (is_array($service) && isset($service['link_type']) && $service['link_type'] !== "default" && !is_null($service['link_type'])) {
			$link_types = $service['link_type'];
		} elseif (is_array($category) && isset($category['link_type']) && $category['link_type'] !== "default" && !is_null($category['link_type'])) {
			$link_types = $category['link_type'];
		}
	}

	// منطق Regex کاملاً مشابه نسخه اصلی
	switch ( $link_types ) {
		case "instagram_profile_link":
			$sample  = "https://www.instagram.com/username";
			$pattern = '/^(https?:\/\/)?(www\.)?instagram\.com\/[a-zA-Z0-9_.]+\/?$/';
			if ( preg_match( $pattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This Instagram profile link is valid.", SAMYAR_TEXT_DOMAIN )];
			}
			return ['status' => false, 'message' => __( "This Instagram profile link is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case "instagram_profile_id":
			$sample = "username";
			$pattern = '/^(@?[a-zA-Z0-9_.]+)$/';
			if ( preg_match( $pattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This Instagram profile ID is valid.", SAMYAR_TEXT_DOMAIN )];
			}
			return ['status' => false, 'message' => __( "This Instagram profile ID is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case "instagram_profile_id_or_link":
			$pattern_for_id   = '/^(@?[a-zA-Z0-9_.]+)$/';
			$pattern_for_link = '/^(https?:\/\/)?(www\.)?instagram\.com\/[a-zA-Z0-9_.]+\/?$/';
			$sample = "https://www.instagram.com/username<br>" . __( "or", SAMYAR_TEXT_DOMAIN ) . "<br>username";

			if ( ! preg_match( $pattern_for_id, $clean_link ) && ! preg_match( $pattern_for_link, $clean_link ) ) {
				return ['status' => false, 'message' => __( "The link is invalid. Please enter an Instagram profile ID or profile link.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];
			}
			return ['status' => true, 'message' => __( "This Instagram profile ID or link is valid.", SAMYAR_TEXT_DOMAIN )];

		case "instagram_post_id":
			$pattern = '/^(https?:\/\/)?(www\.)?instagram\.com\/(p|reel|tv)\/[a-zA-Z0-9_\-]+\/?$/';
			$sample = "https://www.instagram.com/p/C-ABCDEF123/<br>" . __( "or", SAMYAR_TEXT_DOMAIN ) . "<br>https://www.instagram.com/reel/C-HIJKL456/";

			if ( preg_match( $pattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This is an Instagram link and it is valid.", SAMYAR_TEXT_DOMAIN )];
			}
			return ['status' => false, 'message' => __( "For this service, you must enter a post, reel, or IGTV link.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case "telegram_group_channel":
			$pattern = '/^https?:\/\/(www\.)?(t(elegram)?\.me|telegram\.org)\/[a-zA-Z0-9_.]+\/?$/';
			$sample  = "https://t.me/channel_name";
			if ( preg_match( $pattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This is a valid link.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];
			}
			return ['status' => false, 'message' => __( "The link is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case "telegram_id":
			$pattern = '/^[a-zA-Z0-9_.]+$/';
			$sample = "channel_name";
			if ( preg_match( $pattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This is a valid ID.", SAMYAR_TEXT_DOMAIN )];
			}
			return ['status' => false, 'message' => __( "The link is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case "telegram_id_or_link":
			$usernamePattern = '/^[a-zA-Z0-9_.]+$/';
			$linkPattern = '/^https?:\/\/(www\.)?(t(elegram)?\.me|telegram\.org)\/[a-zA-Z0-9_.]+\/?$/';
			$sample = "https://t.me/channel_name<br>" . __( "or", SAMYAR_TEXT_DOMAIN ) . "<br>channel_name";

			if ( preg_match( $usernamePattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This is a valid ID.", SAMYAR_TEXT_DOMAIN )];
			}
			if ( preg_match( $linkPattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This is a valid link.", SAMYAR_TEXT_DOMAIN )];
			}
			return ['status' => false, 'message' => __( "The link or ID is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case "telegram_post_link":
			$pattern = '/^https?:\/\/(www\.)?(t(elegram)?\.me|telegram\.org)\/[a-zA-Z0-9_.]+\/\d+\/?$/';
			$sample = "https://t.me/channel_name/1234";
			if ( preg_match( $pattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This is a valid link.", SAMYAR_TEXT_DOMAIN )];
			}
			return ['status' => false, 'message' => __( "The link is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case 'rubika_link':
			$pattern = '/^https?:\/\/(?:www\.)?rubika.ir\/[a-zA-Z0-9_.]+\/?$/';
			$sample = "https://rubika.ir/channel_id";

			if ( isValidRubikaPrivateGroupOrChanelLink( $clean_link ) ) {
				return ['status' => false, 'message' => __( "The entered link is a private group or channel link, and it must be a public channel.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];
			}
			if ( preg_match( $pattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This is a valid link.", SAMYAR_TEXT_DOMAIN )];
			}
			return ['status' => false, 'message' => __( "The link is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case 'rubika_id':
			$pattern = '/^[a-zA-Z0-9_.]+$/';
			$sample = "channel_id";
			if ( preg_match( $pattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This is a valid link.", SAMYAR_TEXT_DOMAIN )];
			}
			return ['status' => false, 'message' => __( "The link is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case 'rubika_id_or_link':
			$linkPattern     = '/^https?:\/\/(?:www\.)?rubika.ir\/[a-zA-Z0-9_.]+\/?$/';
			$usernamePattern = '/^[a-zA-Z0-9_.]+$/';
			$sample = "https://rubika.ir/channel_id<br>" . __( "or", SAMYAR_TEXT_DOMAIN ) . "<br>channel_id";

			if ( isValidRubikaPrivateGroupOrChanelLink( $clean_link ) ) {
				return ['status' => false, 'message' => __( "The entered link is a private group or channel link, and it must be a public channel.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];
			}
			if ( preg_match( $linkPattern, $clean_link ) || preg_match( $usernamePattern, $clean_link ) ) {
				return ['status' => true, 'message' => __( "This is a valid link.", SAMYAR_TEXT_DOMAIN )];
			}
			return ['status' => false, 'message' => __( "The link or ID is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case 'rubika_post_link':
			$pattern = '/^https?:\/\/(?:www\.)?rubika\.ir\/[a-zA-Z0-9_.]+\/[a-zA-Z0-9_.]+$/';
			$sample = "https://rubika.ir/channel_id/POSTID12345";
			if ( preg_match( $pattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid post link.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return ['status' => false, 'message' => __( "The link is not a valid post link.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample];

		case 'bale_group_link':
			$pattern = '/^https?:\/\/(?:www\.)?ble\.ir\/join\/[a-zA-Z0-9_]+\/?$/';
			$sample  = "https://ble.ir/join/nt4q4AiHp1";
			if ( preg_match( $pattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid Bale group link.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return [ 'status' => false, 'message' => __( "The link is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample ];

		case 'bale_id':
			$pattern = '/^(@?[a-zA-Z0-9_.]+)$/';
			$sample  = "@channel_id";
			if ( preg_match( $pattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid Bale ID.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return [ 'status' => false, 'message' => __( "The ID is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample ];

		case 'bale_id_or_link':
			$linkPattern = '/^https?:\/\/(?:www\.)?ble\.ir\/[a-zA-Z0-9_.]+\/?$/';
			$usernamePattern = '/^(@?[a-zA-Z0-9_.]+)$/';
			$sample = "https://ble.ir/channel_id<br>" . __( "or", SAMYAR_TEXT_DOMAIN ) . "<br>channel_id";
			if ( preg_match( $linkPattern, $clean_link ) || preg_match( $usernamePattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid Bale ID or link.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return [ 'status' => false, 'message' => __( "The link or ID is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample ];

		case 'bale_post_link':
			$pattern = '/^https?:\/\/(?:www\.)?ble\.ir\/channel\/[\-0-9]+\/[0-9]+\/?$/';
			$sample  = "https://ble.ir/channel/-2906688007971520104/1777815001120";
			if ( preg_match( $pattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid Bale post link.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return [ 'status' => false, 'message' => __( "The link is not a valid Bale post link.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample ];

		case 'rubino_profile_id_or_link':
			$linkPattern = '/^https?:\/\/(?:www\.)?rubika\.ir\/page\/[a-zA-Z0-9_.]+\/?$/';
			$usernamePattern = '/^(@?[a-zA-Z0-9_.]+)$/';
			$sample = "https://rubika.ir/page/username<br>" . __( "or", SAMYAR_TEXT_DOMAIN ) . "<br>username";
			if ( preg_match( $linkPattern, $clean_link ) || preg_match( $usernamePattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid Rubino profile ID or link.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return [ 'status' => false, 'message' => __( "The link or ID is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample ];

		case 'rubino_post_link':
			$pattern = '/^https?:\/\/(?:www\.)?rubika\.ir\/post\/[a-zA-Z0-9_]+\/?$/';
			$sample  = "https://rubika.ir/post/tZiIBkDxW";
			if ( preg_match( $pattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid Rubino post link.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return [ 'status' => false, 'message' => __( "The link is not a valid Rubino post link.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample ];

		case 'rubino_story':
			$pattern = '/^(@?[a-zA-Z0-9_.]+)$/';
			$sample  = "username";
			if ( preg_match( $pattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid Rubino username.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return [ 'status' => false, 'message' => __( "The username is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample ];

		case 'aparat_profile_id_or_link':
			$linkPattern = '/^https?:\/\/(?:www\.)?aparat\.com\/[a-zA-Z0-9_.-]+\/?$/';
			$usernamePattern = '/^(@?[a-zA-Z0-9_.-]+)$/';
			$sample = "https://www.aparat.com/username<br>" . __( "or", SAMYAR_TEXT_DOMAIN ) . "<br>username";
			if ( preg_match( $linkPattern, $clean_link ) || preg_match( $usernamePattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid Aparat profile ID or link.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return [ 'status' => false, 'message' => __( "The link or ID is not valid.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample ];

		case 'aparat_video_link':
			$pattern = '/^https?:\/\/(?:www\.)?aparat\.com\/v\/[a-zA-Z0-9_]+\/?$/';
			$sample  = "https://www.aparat.com/v/bksmixy36";
			if ( preg_match( $pattern, $clean_link ) ) {
				return [ 'status' => true, 'message' => __( "This is a valid Aparat video link.", SAMYAR_TEXT_DOMAIN ) ];
			}
			return [ 'status' => false, 'message' => __( "The link is not a valid Aparat video link.", SAMYAR_TEXT_DOMAIN ), 'sample' => $sample ];

		default :
			$default_result = [ 'status' => true ];
			return apply_filters( 'kando_custom_link_checker', $default_result, $clean_link, $link_types, $category, $service, $service_id );
	}
}


function isValidRubikaPrivateGroupOrChanelLink( $link ) {
	// الگوی عبارت منظم برای بررسی لینک گروه خصوصی روبیکا
	$groupPattern  = '/^https?:\/\/(?:www\.)?rubika\.ir\/joing\/[a-zA-Z0-9_.]+$/';
	$chanelPattern = '/^https?:\/\/(?:www\.)?rubika\.ir\/joinc\/[a-zA-Z0-9_.]+$/';

	return preg_match( $groupPattern, $link ) || preg_match( $chanelPattern, $link );
}
/**
 * convert gregorian to jalali filter handler
 *
 * @param string $j Formatted date string.
 * @param string $req_format Format to display the date.
 * @param int $i Unix timestamp.
 * @param bool $gmt Whether to convert to GMT for time. Default false.
 *
 * @return string
 */
function kando_jalali_ch_date_i18n( $j, $req_format, $i, $gmt ) {

	$req_format = str_replace( 'M', 'F', $req_format );

	return Jalalian::forge( $i )->format( $req_format );
}

function kando_date_formats( $formats ) {
	return array_merge( $formats, array(
		'd F Y',
		'Y/m/d',
		'd p Y',
	) );

}

function kando_uploader_controller( $ticket, $message, $FILES, $movefile ) {
	global $wpdb;
	$attach_id = "";

	$enable_upload_wp_media = esc_attr( kando_get_option( 'enable-upload-wp-media', 0 ) );

	if ( $enable_upload_wp_media == 1 ) {
		$attach_id = kando_insert_attachment_from_file_path( $movefile['file'], $movefile['url'] );
	}

	// 🚀 انهدام ORM (Attach::insert) و استفاده از $wpdb->insert بسیار سریع‌تر
	$table = $wpdb->prefix . 'samyar_ticket_attach';
	$attach_data = [
		'ticket_id'  => $ticket->id,
		'message_id' => $message->id,
		'file_name'  => $FILES["new-ticket-form-file"]["name"],
		'file_url'   => $movefile['url'],
		'file_path'  => $movefile['file'],
		'file_size'  => $FILES["new-ticket-form-file"]["size"],
		'file_mime'  => $movefile['type'],
		'attach_id'  => $attach_id,
		'created_at' => current_time( 'mysql' ),
		'update_at'  => current_time( 'mysql' ),
	];

	$wpdb->insert($table, $attach_data);

	// بازگرداندن ID انسرت شده جهت سازگاری با خروجی قبلی
	return $wpdb->insert_id;
}


function kando_insert_attachment_from_file_path( $file_path, $file_url ) {
	$file_name = basename( $file_path );

	$subject = $file_name ?? ''; // اگر $subject null باشد، رشته خالی جایگزین می‌شود

	$attachment = array(
		'guid'           => $file_url . '/' . $file_name,
		'post_mime_type' => wp_check_filetype( $file_name, null )['type'],
		'post_title'     => preg_replace( '/\.[^.]+$/', '', $subject ),
		'post_content'   => '',
		'post_status'    => 'inherit'
	);

	$attach_id = wp_insert_attachment( $attachment, $file_path );

	require_once( ABSPATH . 'wp-admin/includes/image.php' );
	$attach_data = wp_generate_attachment_metadata( $attach_id, $file_path );
	wp_update_attachment_metadata( $attach_id, $attach_data );

	return $attach_id;
}

/*
// تابع برای تنظیم زبان
function custom_set_user_language($locale)
{

    global $wp_locale;
    $enable_switch_language = kando_get_option('enable-switch-language', 1);
    if ($enable_switch_language == "1") {//اگر مدیر اجازه تغییر زبان نداده بود روی زبان پیشفرض تنظیمات تنظیم کن

        $base_language = kando_get_option('base-language', 'fa_IR');
        $user_language = get_user_meta(get_current_user_id(), 'user_language', true);

        $locale = ($user_language) ?: $base_language;


//        if (isset($user_language) && !empty($user_language)) {
//            $locale = $user_language; // تغییر به زبان انتخابی کاربر
//        } else {//اگر کاربر زبان رو انتخاب نکرده بود پیشفرض بزار
//            $locale = $base_language;
//        }

        if (kando_is_rtl_language($locale)) {
            $wp_locale->text_direction = 'rtl';
//        $wp_locale->text_direction = 'ltr';
        } else {
            $wp_locale->text_direction = 'ltr';
        }
    }


    return $locale;

}
add_filter('locale', 'custom_set_user_language',1);
*/
/**
 * Sets the user's language based on their preference or site default
 *
 * @param string $locale The current locale
 *
 * @return string The modified locale
 */
function kando_set_user_language($locale) {
	global $wp_locale;

	// پیشخوان وردپرس زبان خودش را از پروفایل کاربر می‌گیرد؛ فقط ایجکس پنل کاربری باید فیلتر شود
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $locale;
	}

	$enable_switch_language = (bool) kando_get_option('enable-switch-language', 0);
	$base_language          = kando_get_option('base-language', 'fa_IR');

	// اگر قابلیت تغییر زبان غیرفعال بود، همیشه از زبان پایه استفاده کن
	if (!$enable_switch_language) {
		if ($base_language) {
			$wp_locale->text_direction = kando_is_rtl_language($base_language) ? 'rtl' : 'ltr';
			return $base_language;
		}
		return $locale;
	}

	// --- منطق جدید با اولویت‌بندی صحیح ---

	$final_locale = null;

	// اولویت ۱: بررسی کوکی (انتخاب لحظه‌ای کاربر)
	if (isset($_COOKIE['kando_user_lang'])) {
		$final_locale = sanitize_text_field($_COOKIE['kando_user_lang']);
	}

	// اولویت ۲: بررسی پروفایل کاربر (فقط اگر کوکی وجود نداشت و کاربر وارد شده بود)
	if (!$final_locale && is_user_logged_in()) {
		$user_language = get_user_meta(get_current_user_id(), 'user_language', true);
		if (!empty($user_language)) {
			$final_locale = $user_language;
		}
	}

	// اگر زبانی پیدا شد، آن را برگردان. در غیر این صورت، از زبان پایه استفاده کن.
	$locale_to_use = $final_locale ?: $base_language;

	// تنظیم جهت متن بر اساس زبان نهایی
	if ($locale_to_use) {
		$wp_locale->text_direction = kando_is_rtl_language($locale_to_use) ? 'rtl' : 'ltr';
		return $locale_to_use;
	}

	return $locale;
}

/**
 * @return mixed|string|null
 * این تابع کارش اینه که می یاد زبان کاربر رو بررسی میکنه و اگر انتخاب نگرده باشه زبان انتخابی تنظیمات رو تنظیم میکنه
 */
function kando_get_user_language() {
	// اولویت ۲: بررسی پروفایل کاربر لاگین کرده
	return get_locale();
}

// تابع برای دریافت لیست زبان‌ها
function kando_get_available_languages() {
	$languages = [];
	$lang_dir  = get_template_directory() . '/languages';
	$files     = scandir( $lang_dir );

	foreach ( $files as $file ) {
		if ( pathinfo( $file, PATHINFO_EXTENSION ) === 'mo' ) {
			$locale               = pathinfo( $file, PATHINFO_FILENAME );
			$languages[ $locale ] = kando_get_locale_display_name( $locale );
		}
	}

	$languages['en_US'] = __( 'English', SAMYAR_TEXT_DOMAIN );

	return $languages;
}


function kando_get_locale_display_name( $locale ) {
	// لیست کامل‌تر زبان‌ها و کشورها
	$locales = array(
		'aa_DJ'  => 'Afar (Djibouti)',
		'aa_ER'  => 'Afar (Eritrea)',
		'aa_ET'  => 'Afar (Ethiopia)',
		'af_ZA'  => 'Afrikaans (South Africa)',
		'sq_AL'  => 'Albanian (Albania)',
		'sq_MK'  => 'Albanian (Macedonia)',
		'am_ET'  => 'Amharic (Ethiopia)',
		'ar_DZ'  => 'Arabic (Algeria)',
		'ar_BH'  => 'Arabic (Bahrain)',
		'ar_EG'  => 'Arabic (Egypt)',
		'ar_IN'  => 'Arabic (India)',
		'ar_IQ'  => 'Arabic (Iraq)',
		'ar_JO'  => 'Arabic (Jordan)',
		'ar_KW'  => 'Arabic (Kuwait)',
		'ar_LB'  => 'Arabic (Lebanon)',
		'ar_LY'  => 'Arabic (Libya)',
		'ar_MA'  => 'Arabic (Morocco)',
		'ar_OM'  => 'Arabic (Oman)',
		'ar_QA'  => 'Arabic (Qatar)',
		'ar_SA'  => 'Arabic (Saudi Arabia)',
		'ar_SD'  => 'Arabic (Sudan)',
		'ar_SY'  => 'Arabic (Syria)',
		'ar_TN'  => 'Arabic (Tunisia)',
		'ar_AE'  => 'Arabic (United Arab Emirates)',
		'ar_YE'  => 'Arabic (Yemen)',
		'an_ES'  => 'Aragonese (Spain)',
		'hy_AM'  => 'Armenian (Armenia)',
		'as_IN'  => 'Assamese (India)',
		'ast_ES' => 'Asturian (Spain)',
		'az_AZ'  => 'Azerbaijani (Azerbaijan)',
		'az_TR'  => 'Azerbaijani (Turkey)',
		'eu_FR'  => 'Basque (France)',
		'eu_ES'  => 'Basque (Spain)',
		'be_BY'  => 'Belarusian (Belarus)',
		'bem_ZM' => 'Bemba (Zambia)',
		'bn_BD'  => 'Bengali (Bangladesh)',
		'bn_IN'  => 'Bengali (India)',
		'ber_DZ' => 'Berber (Algeria)',
		'ber_MA' => 'Berber (Morocco)',
		'byn_ER' => 'Blin (Eritrea)',
		'bs_BA'  => 'Bosnian (Bosnia and Herzegovina)',
		'br_FR'  => 'Breton (France)',
		'bg_BG'  => 'Bulgarian (Bulgaria)',
		'my_MM'  => 'Burmese (Myanmar [Burma])',
		'ca_AD'  => 'Catalan (Andorra)',
		'ca_FR'  => 'Catalan (France)',
		'ca_IT'  => 'Catalan (Italy)',
		'ca_ES'  => 'Catalan (Spain)',
		'zh_CN'  => 'Chinese (China)',
		'zh_HK'  => 'Chinese (Hong Kong SAR China)',
		'zh_SG'  => 'Chinese (Singapore)',
		'zh_TW'  => 'Chinese (Taiwan)',
		'cv_RU'  => 'Chuvash (Russia)',
		'kw_GB'  => 'Cornish (United Kingdom)',
		'crh_UA' => 'Crimean Turkish (Ukraine)',
		'hr_HR'  => 'Croatian (Croatia)',
		'cs_CZ'  => 'Czech (Czech Republic)',
		'da_DK'  => 'Danish (Denmark)',
		'dv_MV'  => 'Divehi (Maldives)',
		'nl_AW'  => 'Dutch (Aruba)',
		'nl_BE'  => 'Dutch (Belgium)',
		'nl_NL'  => 'Dutch (Netherlands)',
		'dz_BT'  => 'Dzongkha (Bhutan)',
		'en_AG'  => 'English (Antigua and Barbuda)',
		'en_AU'  => 'English (Australia)',
		'en_BW'  => 'English (Botswana)',
		'en_CA'  => 'English (Canada)',
		'en_DK'  => 'English (Denmark)',
		'en_HK'  => 'English (Hong Kong SAR China)',
		'en_IN'  => 'English (India)',
		'en_IE'  => 'English (Ireland)',
		'en_NZ'  => 'English (New Zealand)',
		'en_NG'  => 'English (Nigeria)',
		'en_PH'  => 'English (Philippines)',
		'en_SG'  => 'English (Singapore)',
		'en_ZA'  => 'English (South Africa)',
		'en_GB'  => 'English (United Kingdom)',
		'en_US'  => 'English (United States)',
		'en_ZM'  => 'English (Zambia)',
		'en_ZW'  => 'English (Zimbabwe)',
		'eo'     => 'Esperanto',
		'et_EE'  => 'Estonian (Estonia)',
		'fo_FO'  => 'Faroese (Faroe Islands)',
		'fil_PH' => 'Filipino (Philippines)',
		'fi_FI'  => 'Finnish (Finland)',
		'fr_BE'  => 'French (Belgium)',
		'fr_CA'  => 'French (Canada)',
		'fr_FR'  => 'French (France)',
		'fr_LU'  => 'French (Luxembourg)',
		'fr_CH'  => 'French (Switzerland)',
		'fur_IT' => 'Friulian (Italy)',
		'ff_SN'  => 'Fulah (Senegal)',
		'gl_ES'  => 'Galician (Spain)',
		'lg_UG'  => 'Ganda (Uganda)',
		'gez_ER' => 'Geez (Eritrea)',
		'gez_ET' => 'Geez (Ethiopia)',
		'ka_GE'  => 'Georgian (Georgia)',
		'de_AT'  => 'German (Austria)',
		'de_BE'  => 'German (Belgium)',
		'de_DE'  => 'German (Germany)',
		'de_LI'  => 'German (Liechtenstein)',
		'de_LU'  => 'German (Luxembourg)',
		'de_CH'  => 'German (Switzerland)',
		'el_CY'  => 'Greek (Cyprus)',
		'el_GR'  => 'Greek (Greece)',
		'gu_IN'  => 'Gujarati (India)',
		'ht_HT'  => 'Haitian (Haiti)',
		'ha_NG'  => 'Hausa (Nigeria)',
		'iw_IL'  => 'Hebrew (Israel)',
		'he_IL'  => 'Hebrew (Israel)',
		'hi_IN'  => 'Hindi (India)',
		'hu_HU'  => 'Hungarian (Hungary)',
		'is_IS'  => 'Icelandic (Iceland)',
		'ig_NG'  => 'Igbo (Nigeria)',
		'id_ID'  => 'Indonesian (Indonesia)',
		'ia'     => 'Interlingua',
		'iu_CA'  => 'Inuktitut (Canada)',
		'ik_CA'  => 'Inupiaq (Canada)',
		'ga_IE'  => 'Irish (Ireland)',
		'it_IT'  => 'Italian (Italy)',
		'it_CH'  => 'Italian (Switzerland)',
		'ja_JP'  => 'Japanese (Japan)',
		'kl_GL'  => 'Kalaallisut (Greenland)',
		'kn_IN'  => 'Kannada (India)',
		'ks_IN'  => 'Kashmiri (India)',
		'csb_PL' => 'Kashubian (Poland)',
		'kk_KZ'  => 'Kazakh (Kazakhstan)',
		'km_KH'  => 'Khmer (Cambodia)',
		'rw_RW'  => 'Kinyarwanda (Rwanda)',
		'ky_KG'  => 'Kirghiz (Kyrgyzstan)',
		'kok_IN' => 'Konkani (India)',
		'ko_KR'  => 'Korean (South Korea)',
		'ku_TR'  => 'Kurdish (Turkey)',
		'lo_LA'  => 'Lao (Laos)',
		'lv_LV'  => 'Latvian (Latvia)',
		'li_BE'  => 'Limburgish (Belgium)',
		'li_NL'  => 'Limburgish (Netherlands)',
		'lt_LT'  => 'Lithuanian (Lithuania)',
		'nds_DE' => 'Low German (Germany)',
		'nds_NL' => 'Low German (Netherlands)',
		'mk_MK'  => 'Macedonian (Macedonia)',
		'mai_IN' => 'Maithili (India)',
		'mg_MG'  => 'Malagasy (Madagascar)',
		'ms_MY'  => 'Malay (Malaysia)',
		'ml_IN'  => 'Malayalam (India)',
		'mt_MT'  => 'Maltese (Malta)',
		'gv_GB'  => 'Manx (United Kingdom)',
		'mi_NZ'  => 'Maori (New Zealand)',
		'mr_IN'  => 'Marathi (India)',
		'mn_MN'  => 'Mongolian (Mongolia)',
		'ne_NP'  => 'Nepali (Nepal)',
		'se_NO'  => 'Northern Sami (Norway)',
		'nso_ZA' => 'Northern Sotho (South Africa)',
		'nb_NO'  => 'Norwegian Bokmål (Norway)',
		'nn_NO'  => 'Norwegian Nynorsk (Norway)',
		'oc_FR'  => 'Occitan (France)',
		'or_IN'  => 'Oriya (India)',
		'om_ET'  => 'Oromo (Ethiopia)',
		'om_KE'  => 'Oromo (Kenya)',
		'os_RU'  => 'Ossetic (Russia)',
		'pap_AN' => 'Papiamento (Netherlands Antilles)',
		'ps_AF'  => 'Pashto (Afghanistan)',
		'fa_IR'  => __( 'Persian', SAMYAR_TEXT_DOMAIN ),
		'pl_PL'  => 'Polish (Poland)',
		'pt_BR'  => 'Portuguese (Brazil)',
		'pt_PT'  => 'Portuguese (Portugal)',
		'pa_IN'  => 'Punjabi (India)',
		'pa_PK'  => 'Punjabi (Pakistan)',
		'ro_RO'  => 'Romanian (Romania)',
		'ru_RU'  => 'Russian (Russia)',
		'ru_UA'  => 'Russian (Ukraine)',
		'sa_IN'  => 'Sanskrit (India)',
		'sc_IT'  => 'Sardinian (Italy)',
		'gd_GB'  => 'Scottish Gaelic (United Kingdom)',
		'sr_ME'  => 'Serbian (Montenegro)',
		'sr_RS'  => 'Serbian (Serbia)',
		'sid_ET' => 'Sidamo (Ethiopia)',
		'sd_IN'  => 'Sindhi (India)',
		'si_LK'  => 'Sinhala (Sri Lanka)',
		'sk_SK'  => 'Slovak (Slovakia)',
		'sl_SI'  => 'Slovenian (Slovenia)',
		'so_DJ'  => 'Somali (Djibouti)',
		'so_ET'  => 'Somali (Ethiopia)',
		'so_KE'  => 'Somali (Kenya)',
		'so_SO'  => 'Somali (Somalia)',
		'nr_ZA'  => 'South Ndebele (South Africa)',
		'st_ZA'  => 'Southern Sotho (South Africa)',
		'es_AR'  => 'Spanish (Argentina)',
		'es_BO'  => 'Spanish (Bolivia)',
		'es_CL'  => 'Spanish (Chile)',
		'es_CO'  => 'Spanish (Colombia)',
		'es_CR'  => 'Spanish (Costa Rica)',
		'es_DO'  => 'Spanish (Dominican Republic)',
		'es_EC'  => 'Spanish (Ecuador)',
		'es_SV'  => 'Spanish (El Salvador)',
		'es_GT'  => 'Spanish (Guatemala)',
		'es_HN'  => 'Spanish (Honduras)',
		'es_MX'  => 'Spanish (Mexico)',
		'es_NI'  => 'Spanish (Nicaragua)',
		'es_PA'  => 'Spanish (Panama)',
		'es_PY'  => 'Spanish (Paraguay)',
		'es_PE'  => 'Spanish (Peru)',
		'es_ES'  => 'Spanish (Spain)',
		'es_US'  => 'Spanish (United States)',
		'es_UY'  => 'Spanish (Uruguay)',
		'es_VE'  => 'Spanish (Venezuela)',
		'sw_KE'  => 'Swahili (Kenya)',
		'sw_TZ'  => 'Swahili (Tanzania)',
		'ss_ZA'  => 'Swati (South Africa)',
		'sv_FI'  => 'Swedish (Finland)',
		'sv_SE'  => 'Swedish (Sweden)',
		'tl_PH'  => 'Tagalog (Philippines)',
		'tg_TJ'  => 'Tajik (Tajikistan)',
		'ta_IN'  => 'Tamil (India)',
		'tt_RU'  => 'Tatar (Russia)',
		'te_IN'  => 'Telugu (India)',
		'th_TH'  => 'Thai (Thailand)',
		'bo_CN'  => 'Tibetan (China)',
		'bo_IN'  => 'Tibetan (India)',
		'tig_ER' => 'Tigre (Eritrea)',
		'ti_ER'  => 'Tigrinya (Eritrea)',
		'ti_ET'  => 'Tigrinya (Ethiopia)',
		'ts_ZA'  => 'Tsonga (South Africa)',
		'tn_ZA'  => 'Tswana (South Africa)',
		'tr_CY'  => 'Turkish (Cyprus)',
		'tr_TR'  => 'Turkish (Turkey)',
		'tk_TM'  => 'Turkmen (Turkmenistan)',
		'ug_CN'  => 'Uighur (China)',
		'uk_UA'  => 'Ukrainian (Ukraine)',
		'hsb_DE' => 'Upper Sorbian (Germany)',
		'ur_PK'  => 'Urdu (Pakistan)',
		'uz_UZ'  => 'Uzbek (Uzbekistan)',
		've_ZA'  => 'Venda (South Africa)',
		'vi_VN'  => 'Vietnamese (Vietnam)',
		'wa_BE'  => 'Walloon (Belgium)',
		'cy_GB'  => 'Welsh (United Kingdom)',
		'fy_DE'  => 'Western Frisian (Germany)',
		'fy_NL'  => 'Western Frisian (Netherlands)',
		'wo_SN'  => 'Wolof (Senegal)',
		'xh_ZA'  => 'Xhosa (South Africa)',
		'yi_US'  => 'Yiddish (United States)',
		'yo_NG'  => 'Yoruba (Nigeria)',
		'zu_ZA'  => 'Zulu (South Africa)'
	);

	// بررسی وجود زبان و بازگشت نام قابل نمایش
	return isset( $locales[ $locale ] ) ? $locales[ $locale ] : 'Unknown Locale';
}


// تابع برای تشخیص راست‌چین یا چپ‌چین بودن زبان
/**
 * Detect if a language is RTL (Right-to-Left)
 *
 * @param string $locale Language locale (e.g. 'fa_IR', 'en_US')
 *
 * @return bool True if RTL, false if LTR
 */
function kando_is_rtl_language( $locale = '' ) {
	// اگر لوکال خالی بود، از لوکال فعلی وردپرس استفاده می‌کنیم
	if ( empty( $locale ) ) {
		$locale = get_locale();
	}

	// استخراج کد زبان اصلی (دو حرف اول)
	$lang_code = substr( $locale, 0, 2 );

	// لیست زبان‌های راست‌چین
	$rtl_languages = array(
		'ar', // عربی
		'fa', // فارسی
		'he', // عبری
		'ur', // اردو
		'ps', // پشتو
		'sd', // سندی
		'ku', // کردی (سورانی)
		'dv'  // دیوهی
	);

	/**
	 * فیلتر برای اضافه یا حذف زبان‌های راست‌چین
	 *
	 * @param array $rtl_languages آرایه کدهای زبان RTL
	 */
	$rtl_languages = apply_filters( 'kando_rtl_languages', $rtl_languages );

	return in_array( $lang_code, $rtl_languages, true );
}