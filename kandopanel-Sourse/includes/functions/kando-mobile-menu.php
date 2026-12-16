<?php
/**
 * مدیریت جداگانه‌ی منوی موبایل (تنظیمات > منوی موبایل)
 *
 * - ذخیره در گزینه‌ی مستقل kando_mobile_menu (به kando_menus و samyar_options وابسته نیست)
 * - دو نوع آیتم: panel (از آیتم‌های موجود پنل) و custom (لینک دلخواه)
 * - اگر مدیر هنوز چیزی ذخیره نکرده باشد، لیست پیش‌فرض قدیمی در templates/mobile-menu.php کار می‌کند
 */

defined( 'ABSPATH' ) || exit;

const KANDO_MOBILE_MENU_OPTION = 'kando_mobile_menu';
const KANDO_MOBILE_MENU_MAX    = 20;

/* ==========================================================================
 * آیکون‌های Lucide اضافه (مخصوص لینک‌های دلخواه)
 * ========================================================================== */
add_filter( 'kando_lucide_paths', 'kando_mobile_menu_extra_icons' );
function kando_mobile_menu_extra_icons( $paths ) {
	$extra = [
		'link'           => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
		'send'           => '<path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"/><path d="m21.854 2.147-10.94 10.939"/>',
		'message-circle' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
		'phone'          => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
		'house'          => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
		'user'           => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
		'info'           => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
		'circle-help'    => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
		'file-text'      => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
		'star'           => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
		'mail'           => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 7L2 7"/>',
		'globe'          => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
		'shopping-bag'   => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
		'heart'          => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
		'percent'        => '<line x1="19" x2="5" y1="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
		'zap'            => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
	];

	// آیکون‌های موجود دست‌نخورده می‌مانند
	return $paths + $extra;
}

/* ==========================================================================
 * آیتم‌های قابل انتخاب از پنل (همان لیست منوی حساب کاربری، شامل آیتم‌های افزونه‌ها)
 * کلید: action|section
 * ========================================================================== */
function kando_mobile_menu_choices() {
	static $choices = null;

	if ( $choices !== null ) {
		return $choices;
	}

	$choices = [];
	$menus   = settingsController::getInstance()->samyar_get_menus( kandopanel_menu_list() );

	foreach ( (array) $menus as $menu ) {
		if ( empty( $menu['action'] ) ) {
			continue;
		}
		$section                                   = (string) ( $menu['section'] ?? '' );
		$choices[ $menu['action'] . '|' . $section ] = $menu;
	}

	return $choices;
}

/* ==========================================================================
 * لیست پیش‌فرض (معادل منوی قدیمی)؛ فقط برای نمایش اولیه در صفحه‌ی مدیریت
 * ========================================================================== */
function kando_mobile_menu_default_items() {
	$choices = kando_mobile_menu_choices();
	$items   = [];

	foreach ( [ 'dashboard|', 'orders|new', 'orders|', 'add-credit|', 'edit-profile|' ] as $key ) {
		if ( isset( $choices[ $key ] ) ) {
			$items[] = [ 'type' => 'panel', 'key' => $key, 'enable' => 1 ];
		}
	}

	if ( class_exists( 'wpnController' ) ) {
		$link = esc_url_raw( (string) kando_get_option( 'wpn-order-link-mobile', '' ) );
		if ( $link !== '' ) {
			$items[] = [
				'type'   => 'custom',
				'title'  => __( 'Contact', SAMYAR_TEXT_DOMAIN ),
				'url'    => $link,
				'lucide' => 'phone',
				'enable' => 1,
			];
		}
	}

	if ( function_exists( 'kandopanelWheelController_init' ) && isset( $choices['lucky-wheel|'] ) ) {
		$items[] = [ 'type' => 'panel', 'key' => 'lucky-wheel|', 'enable' => 1 ];
	}

	return $items;
}

/* ==========================================================================
 * پاک‌سازی ورودی‌ها هنگام ذخیره
 * ========================================================================== */
function kando_mobile_menu_sanitize_items( $data ) {
	$out    = [];
	$paths  = kando_lucide_paths();
	$seen   = [];
	$data   = array_slice( (array) $data, 0, KANDO_MOBILE_MENU_MAX );

	foreach ( $data as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$type = ( ( $item['type'] ?? '' ) === 'custom' ) ? 'custom' : 'panel';

		$row = [
			'type'       => $type,
			'title'      => mb_substr( sanitize_text_field( (string) ( $item['title'] ?? '' ) ), 0, 40 ),
			'enable'     => ! empty( $item['enable'] ) ? 1 : 0,
			'new_tab'    => ! empty( $item['new_tab'] ) ? 1 : 0,
			'admin_only' => ! empty( $item['admin_only'] ) ? 1 : 0,
		];

		// آیکون: SVG دلخواه (پاک‌سازی‌شده) یا آیکون Lucide؛ هر دو خالی یعنی آیکون پیش‌فرض آیتم
		$svg = kando_sanitize_svg( $item['svg'] ?? '' );
		if ( $svg !== '' ) {
			$row['svg'] = $svg;
		} else {
			$lucide = sanitize_key( (string) ( $item['lucide'] ?? '' ) );
			if ( $lucide !== '' && isset( $paths[ $lucide ] ) ) {
				$row['lucide'] = $lucide;
			}
		}

		if ( $type === 'panel' ) {
			$key = strtolower( preg_replace( '/[^a-zA-Z0-9_\-|]/', '', (string) ( $item['key'] ?? '' ) ) );
			if ( $key === '' || strpos( $key, '|' ) === false || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$row['key']   = $key;
		} else {
			$url = esc_url_raw( trim( (string) ( $item['url'] ?? '' ) ) );
			if ( $url === '' || $row['title'] === '' ) {
				continue;
			}
			$row['url'] = $url;
		}

		$out[] = $row;
	}

	return $out;
}

/* ==========================================================================
 * داده‌ی صفحه‌ی مدیریت
 * ========================================================================== */
function kando_mobile_menu_admin_state() {
	$choices = kando_mobile_menu_choices();
	$saved   = get_option( KANDO_MOBILE_MENU_OPTION, null );
	$is_saved = is_array( $saved );
	$source  = $is_saved ? $saved : kando_mobile_menu_default_items();

	$items = [];
	foreach ( $source as $item ) {
		$row = [
			'type'       => ( $item['type'] ?? 'panel' ) === 'custom' ? 'custom' : 'panel',
			'key'        => (string) ( $item['key'] ?? '' ),
			'title'      => (string) ( $item['title'] ?? '' ),
			'url'        => (string) ( $item['url'] ?? '' ),
			'lucide'     => (string) ( $item['lucide'] ?? '' ),
			'svg'        => (string) ( $item['svg'] ?? '' ),
			'enable'     => ! empty( $item['enable'] ) ? 1 : 0,
			'new_tab'    => ! empty( $item['new_tab'] ) ? 1 : 0,
			'admin_only' => ! empty( $item['admin_only'] ) ? 1 : 0,
			'default_title' => '',
			'fa'         => '',
			'default_svg' => '',
			'missing'    => 0,
		];

		if ( $row['type'] === 'panel' ) {
			if ( isset( $choices[ $row['key'] ] ) ) {
				$choice               = $choices[ $row['key'] ];
				$row['default_title'] = (string) ( $choice['name'] ?? '' );
				$row['fa']            = (string) ( $choice['icon'] ?? '' );
				$row['default_svg']   = kando_menu_svg_icon( $choice );
			} else {
				$row['missing']       = 1;
				$row['default_title'] = $row['key'];
			}
		}

		$items[] = $row;
	}

	$list = [];
	foreach ( $choices as $key => $choice ) {
		$list[] = [
			'key'         => $key,
			'name'        => (string) ( $choice['name'] ?? $key ),
			'fa'          => (string) ( $choice['icon'] ?? '' ),
			'default_svg' => kando_menu_svg_icon( $choice ),
		];
	}

	return [
		'items'   => $items,
		'choices' => $list,
		'saved'   => $is_saved ? 1 : 0,
	];
}

/* ==========================================================================
 * آیتم‌های نهایی برای نمایش در templates/mobile-menu.php
 * اگر مدیر چیزی ذخیره نکرده باشد null برمی‌گرداند (یعنی لیست پیش‌فرض قدیمی)
 * ========================================================================== */
function kando_mobile_menu_frontend_items() {
	$saved = get_option( KANDO_MOBILE_MENU_OPTION, null );

	if ( ! is_array( $saved ) ) {
		return null;
	}

	$choices  = kando_mobile_menu_choices();
	$is_admin = current_user_can( 'manage_options' );
	$items    = [];
	$index    = 0;

	foreach ( $saved as $item ) {
		$index++;

		if ( empty( $item['enable'] ) ) {
			continue;
		}
		if ( ! empty( $item['admin_only'] ) && ! $is_admin ) {
			continue;
		}

		$title  = (string) ( $item['title'] ?? '' );
		$lucide = (string) ( $item['lucide'] ?? '' );
		$svg    = (string) ( $item['svg'] ?? '' );
		if ( $svg === '' && $lucide !== '' ) {
			$svg = kando_lucide_svg( $lucide, 18 );
		}

		if ( ( $item['type'] ?? 'panel' ) === 'custom' ) {
			$url = (string) ( $item['url'] ?? '' );
			if ( $url === '' || $title === '' ) {
				continue;
			}

			$items[] = [
				'id'       => 'custom-' . $index,
				'label'    => $title,
				'icon'     => 'fal fa-link',
				'svg'      => $svg !== '' ? $svg : kando_lucide_svg( 'link', 18 ),
				'url'      => $url,
				'badge'    => '',
				'new_tab'  => ! empty( $item['new_tab'] ) ? 1 : 0,
				'external' => 1,
			];
			continue;
		}

		// آیتم پنل
		$key    = (string) ( $item['key'] ?? '' );
		$choice = $choices[ $key ] ?? null;

		if ( ! $choice || empty( $choice['enable'] ) ) {
			continue;
		}
		if ( ! empty( $choice['for_admin'] ) && ( empty( $choice['access_key'] ) || ! kando_user_can( $choice['access_key'] ) ) ) {
			continue;
		}

		$action  = (string) $choice['action'];
		$section = (string) ( $choice['section'] ?? '' );
		$label   = $title !== '' ? $title : (string) ( $choice['name'] ?? '' );

		if ( $svg === '' ) {
			$svg = kando_menu_svg_icon( $choice );
		}

		$items[] = [
			'id'      => $action . ( $section !== '' ? '-' . $section : '' ),
			'action'  => $action,
			'section' => $section,
			'label'   => $label,
			'icon'    => (string) ( $choice['icon'] ?? 'fal fa-circle' ),
			'svg'     => $svg,
			'url'     => $action === 'logout' ? kando_logout_url() : kando_panel_url( $action, $section ),
			'badge'   => ! empty( $choice['numbers'] ) ? (int) $choice['numbers'] : '',
			'new_tab' => ! empty( $item['new_tab'] ) ? 1 : 0,
		];
	}

	return $items;
}

/* ==========================================================================
 * AJAX: ذخیره و بازگشت به پیش‌فرض
 * ========================================================================== */
add_action( 'wp_ajax_kando_mobile_menu_save', 'kando_mobile_menu_ajax_save' );
add_action( 'wp_ajax_kando_mobile_menu_reset', 'kando_mobile_menu_ajax_reset' );

function kando_mobile_menu_ajax_check() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( [ 'message' => __( 'You do not have the necessary permissions', SAMYAR_TEXT_DOMAIN ) ], 403 );
	}

	if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'kando_mobile_menu' ) ) {
		wp_send_json_error( [ 'message' => _x( 'Invalid security token', 'security', SAMYAR_TEXT_DOMAIN ) ], 403 );
	}
}

function kando_mobile_menu_ajax_save() {
	kando_mobile_menu_ajax_check();

	$raw  = isset( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : '[]';
	$data = json_decode( (string) $raw, true );

	if ( ! is_array( $data ) ) {
		wp_send_json_error( [ 'message' => __( 'Invalid data submitted', SAMYAR_TEXT_DOMAIN ) ], 400 );
	}

	// بدون autoload؛ فقط در صفحه‌ی پنل خوانده می‌شود
	update_option( KANDO_MOBILE_MENU_OPTION, kando_mobile_menu_sanitize_items( $data ), false );

	wp_send_json_success( [ 'message' => __( 'Mobile menu saved', SAMYAR_TEXT_DOMAIN ) ] );
}

function kando_mobile_menu_ajax_reset() {
	kando_mobile_menu_ajax_check();

	delete_option( KANDO_MOBILE_MENU_OPTION );

	wp_send_json_success( [ 'message' => __( 'Mobile menu reset to default', SAMYAR_TEXT_DOMAIN ) ] );
}

function kando_mobile_menu_page() {
	include SAMYAR_DIR_TEMPLATE . '/custom-menu/mobile-menu-page.php';
}

/* ==========================================================================
 * استایل و اسکریپت‌های صفحه‌ی مدیریت (فقط همین صفحه)
 * ========================================================================== */
add_action( 'admin_enqueue_scripts', 'kando_mobile_menu_admin_assets', 30 );
function kando_mobile_menu_admin_assets( $hook ) {
	if ( strpos( (string) $hook, 'kando-mobile-menu' ) === false ) {
		return;
	}

	wp_enqueue_style(
		'kando-mobile-menu-uikit',
		SAMYAR_DIR_CSS . ( is_rtl() ? '/uikit-rtl.min.css' : '/uikit.min.css' ),
		[],
		SAMYAR_THEME_VER
	);
	wp_enqueue_script( 'samyar-admin-uikit-scripts' );
	wp_enqueue_script( 'kando-mobile-menu-uikit-icons-js', SAMYAR_DIR_JS . '/uikit-icons.min.js', [ 'jquery', 'samyar-admin-uikit-scripts' ], SAMYAR_THEME_VER, true );
	wp_enqueue_script( 'jquery-ui-sortable' );

	wp_enqueue_style( 'kando-mobile-menu-fa', SAMYAR_DIR_FONT . '/fontawesome/fontawesome.min.css', [], SAMYAR_THEME_VER );
	wp_enqueue_script(
		'kando-mobile-menu-admin',
		SAMYAR_DIR_JS . '/kando-mobile-menu-admin.js',
		[ 'jquery', 'jquery-ui-sortable', 'samyar-admin-uikit-scripts', 'kando-mobile-menu-uikit-icons-js' ],
		SAMYAR_THEME_VER,
		true
	);

	$icons = [];
	foreach ( array_keys( kando_lucide_paths() ) as $name ) {
		$icons[ $name ] = kando_lucide_svg( $name, 20 );
	}

	wp_localize_script( 'kando-mobile-menu-admin', 'kandoMobileMenu', [
		'ajax_url' => admin_url( 'admin-ajax.php' ),
		'nonce'    => wp_create_nonce( 'kando_mobile_menu' ),
		'state'    => kando_mobile_menu_admin_state(),
		'icons'    => $icons,
		'slots'    => max( 3, min( 5, (int) kando_get_option( 'mobile-menu-slots', 5 ) ) ),
		'max'      => KANDO_MOBILE_MENU_MAX,
		'i18n'     => [
			'panel'         => __( 'Panel', SAMYAR_TEXT_DOMAIN ),
			'custom'        => __( 'Custom link', SAMYAR_TEXT_DOMAIN ),
			'title'         => __( 'Title', SAMYAR_TEXT_DOMAIN ),
			'missing'       => __( 'This item no longer exists', SAMYAR_TEXT_DOMAIN ),
			'enable'        => __( 'Enabled', SAMYAR_TEXT_DOMAIN ),
			'new_tab'       => __( 'New tab', SAMYAR_TEXT_DOMAIN ),
			'admin_only'    => __( 'Admins only', SAMYAR_TEXT_DOMAIN ),
			'remove'        => __( 'Remove', SAMYAR_TEXT_DOMAIN ),
			'more'          => __( 'More', SAMYAR_TEXT_DOMAIN ),
			'in_more'       => __( 'Items inside "More"', SAMYAR_TEXT_DOMAIN ),
			'empty'         => __( 'No items yet. Add a panel item or a custom link.', SAMYAR_TEXT_DOMAIN ),
			'none_left'     => __( 'All panel items are already added', SAMYAR_TEXT_DOMAIN ),
			'max'           => __( 'Maximum number of items reached', SAMYAR_TEXT_DOMAIN ),
			'need_fields'   => __( 'Custom links need a title and a URL', SAMYAR_TEXT_DOMAIN ),
			'choose_icon'   => __( 'Choose icon', SAMYAR_TEXT_DOMAIN ),
			'bad_svg'       => __( 'Invalid SVG', SAMYAR_TEXT_DOMAIN ),
			'failed'        => __( 'Request failed', SAMYAR_TEXT_DOMAIN ),
			'confirm_reset' => __( 'Reset the mobile menu to the default list?', SAMYAR_TEXT_DOMAIN ),
			'move_up'       => __( 'Move Up', SAMYAR_TEXT_DOMAIN ),
			'move_down'     => __( 'Move Down', SAMYAR_TEXT_DOMAIN ),
			'saving'        => __( 'Saving...', SAMYAR_TEXT_DOMAIN ),
		],
	] );

}