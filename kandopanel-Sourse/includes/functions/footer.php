<?php
/**
 * Footer data layer.
 *
 * Two layouts ship with the theme: `legacy` reproduces the original widget footer exactly, so a site
 * that updates the theme keeps its current look until the owner opts in, and `modern` builds the
 * configured store footer. Every label is written in English and passed through the translation
 * domain, so one template serves both Persian and English visitors.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'kando_footer_option' ) ) {
	/**
	 * An empty field means "not configured", so the caller's default is used. Hiding a block is the
	 * job of its own toggle, never of clearing its text.
	 */
	function kando_footer_option( $key, $default = '' ) {
		$value = kando_get_option( 'footer-' . $key, null );

		if ( null === $value ) {
			return $default;
		}
		$value = trim( (string) $value );

		return '' === $value ? $default : $value;
	}
}

if ( ! function_exists( 'kando_footer_flag' ) ) {
	function kando_footer_flag( $key, $default = true ) {
		$value = kando_get_option( 'footer-' . $key, null );

		if ( null === $value || '' === $value ) {
			return $default;
		}

		return (bool) (int) $value;
	}
}

if ( ! function_exists( 'kando_footer_int' ) ) {
	function kando_footer_int( $value, $min, $max, $fallback ) {
		$value = (int) $value;

		return ( $value < $min || $value > $max ) ? $fallback : $value;
	}
}

if ( ! function_exists( 'kando_footer_image_url' ) ) {
	/**
	 * Upload fields store an attachment id, but an older import may have left a raw url behind.
	 */
	function kando_footer_image_url( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}
		if ( is_numeric( $value ) ) {
			return (string) wp_get_attachment_url( (int) $value );
		}

		return 0 === strpos( $value, 'http' ) ? $value : '';
	}
}

if ( ! function_exists( 'kando_footer_mode' ) ) {
	function kando_footer_mode() {
		$mode = kando_footer_option( 'mode', 'legacy' );
		$mode = in_array( $mode, array( 'legacy', 'modern' ), true ) ? $mode : 'legacy';

		return apply_filters( 'kando_footer_mode', $mode );
	}
}

if ( ! function_exists( 'kando_footer_is_modern' ) ) {
	function kando_footer_is_modern() {
		return 'modern' === kando_footer_mode();
	}
}

if ( ! function_exists( 'kando_footer_renders_modern' ) ) {
	/**
	 * True only when footer.php actually prints the modern layout. `samyar-footer` is the master
	 * switch, so a builder footer or "Disabled" must not pull the footer stylesheet in behind it.
	 */
	function kando_footer_renders_modern() {
		$choice = kando_get_option( 'samyar-footer', 0 );

		if ( 'disable' === $choice ) {
			return false;
		}

		return ( empty( $choice ) || 0 == $choice ) && kando_footer_is_modern();
	}
}

if ( ! function_exists( 'kando_footer_theme' ) ) {
	function kando_footer_theme() {
		$theme = kando_footer_option( 'theme', 'dark' );

		return in_array( $theme, array( 'dark', 'light' ), true ) ? $theme : 'dark';
	}
}

if ( ! function_exists( 'kando_footer_columns' ) ) {
	function kando_footer_columns() {
		return kando_footer_int( kando_get_option( 'footer-columns', 3 ), 2, 4, 3 );
	}
}

if ( ! function_exists( 'kando_footer_style_vars' ) ) {
	/**
	 * Inline custom properties, so the accent colour picked in the admin reaches every footer rule
	 * without a second stylesheet request.
	 */
	function kando_footer_style_vars() {
		$vars   = array();
		$accent = sanitize_hex_color( (string) kando_get_option( 'footer-accent', '' ) );

		if ( $accent ) {
			$vars[] = '--kando-footer-accent:' . $accent;
		}

		return implode( ';', apply_filters( 'kando_footer_style_vars', $vars ) );
	}
}

if ( ! function_exists( 'kando_footer_brand' ) ) {
	function kando_footer_brand() {
		$logo = kando_footer_image_url( kando_get_option( 'footer-brand-logo', '' ) );

		if ( '' === $logo ) {
			$logo = (string) kando_get_option( 'site-logo', '' );
		}

		return array(
			'logo'  => $logo,
			'text'  => kando_footer_option( 'about', __( 'Kandopanel is a social media services panel: order, track and refill your campaigns from one dashboard.', SAMYAR_TEXT_DOMAIN ) ),
		);
	}
}

if ( ! function_exists( 'kando_footer_contacts' ) ) {
	function kando_footer_contacts() {
		return array(
			'phone'   => kando_footer_option( 'phone', (string) kando_get_option( 'support-phone', '' ) ),
			'email'   => kando_footer_option( 'email', (string) get_option( 'admin_email', '' ) ),
			'address' => kando_footer_option( 'address', '' ),
		);
	}
}

if ( ! function_exists( 'kando_footer_socials' ) ) {
	/**
	 * The social urls already live in the general settings; the footer is the first place that shows
	 * them site-wide. Icons reuse the Font Awesome set the blog header loads.
	 */
	function kando_footer_socials() {
		if ( ! kando_footer_flag( 'social', true ) ) {
			return array();
		}

		$networks = array(
			'telegram'  => array( 'telegram-url', 'fab fa-telegram-plane', __( 'Telegram', SAMYAR_TEXT_DOMAIN ) ),
			'instagram' => array( 'instagram-url', 'fab fa-instagram', __( 'Instagram', SAMYAR_TEXT_DOMAIN ) ),
			'twitter'   => array( 'twitter-url', 'fab fa-twitter', __( 'Twitter', SAMYAR_TEXT_DOMAIN ) ),
			'linkedin'  => array( 'linkedin-url', 'fab fa-linkedin', __( 'LinkedIn', SAMYAR_TEXT_DOMAIN ) ),
		);

		$socials = array();
		foreach ( $networks as $network => $config ) {
			$url = trim( (string) kando_get_option( $config[0], '' ) );
			if ( '' === $url ) {
				continue;
			}
			$socials[] = array(
				'network' => $network,
				'url'     => $url,
				'icon'    => $config[1],
				'label'   => $config[2],
			);
		}

		return apply_filters( 'kando_footer_socials', $socials );
	}
}

if ( ! function_exists( 'kando_footer_menu_columns' ) ) {
	/**
	 * A column is driven by the menu chosen in the footer settings, or by the matching theme location
	 * when the admin preferred to assign it under Appearance → Menus.
	 */
	function kando_footer_menu_columns() {
		$columns = array();

		for ( $i = 1; $i <= 3; $i++ ) {
			$menu_id  = (int) kando_get_option( 'footer-menu-' . $i, 0 );
			$location = 'footer-' . $i;

			if ( ! $menu_id && ! has_nav_menu( $location ) ) {
				continue;
			}

			$title = trim( (string) kando_get_option( 'footer-menu-' . $i . '-title', '' ) );
			if ( '' === $title ) {
				$title = $menu_id ? (string) wp_get_nav_menu_name( $menu_id ) : '';
			}

			$columns[] = array(
				'title'          => $title,
				'menu'           => $menu_id ? $menu_id : 0,
				'theme_location' => $menu_id ? '' : $location,
			);
		}

		return apply_filters( 'kando_footer_menu_columns', $columns );
	}
}

if ( ! function_exists( 'kando_footer_print_menu' ) ) {
	/**
	 * Prints one footer menu, chosen either by id in the settings or by theme location.
	 *
	 * @param array $column Item of kando_footer_menu_columns().
	 */
	function kando_footer_print_menu( $column ) {
		$args = array(
			'container'   => '',
			'items_wrap'  => '<ul class="kando-footer-list">%3$s</ul>',
			'depth'       => 1,
			'fallback_cb' => false,
		);

		if ( ! empty( $column['menu'] ) ) {
			$args['menu'] = (int) $column['menu'];
		} else {
			$args['theme_location'] = (string) $column['theme_location'];
		}

		wp_nav_menu( $args );
	}
}

if ( ! function_exists( 'kando_footer_default_links' ) ) {
	/**
	 * A footer with no menu configured yet still has to navigate somewhere.
	 */
	function kando_footer_default_links() {
		$posts_page = (int) get_option( 'page_for_posts' );
		$blog_url   = $posts_page ? (string) get_permalink( $posts_page ) : home_url( '/blog/' );

		$links = array(
			array( 'title' => __( 'Home', SAMYAR_TEXT_DOMAIN ), 'url' => home_url( '/' ) ),
			array( 'title' => __( 'Services', SAMYAR_TEXT_DOMAIN ), 'url' => kando_home_services_page_url() ),
			array( 'title' => __( 'Blog', SAMYAR_TEXT_DOMAIN ), 'url' => $blog_url ),
			array( 'title' => __( 'Dashboard', SAMYAR_TEXT_DOMAIN ), 'url' => home_url( '/dashboard/' ) ),
		);

		if ( ! is_user_logged_in() ) {
			$links[] = array( 'title' => __( 'Create an account', SAMYAR_TEXT_DOMAIN ), 'url' => home_url( '/login/' ) );
		}

		return apply_filters( 'kando_footer_default_links', $links );
	}
}

if ( ! function_exists( 'kando_footer_services' ) ) {
	/**
	 * Best sellers are the strongest footer links an SMM panel can offer, and the rows are already
	 * cached by the home data layer. Prices are deliberately not calculated here: the footer prints
	 * names only, and \samyar\priceController::calculatePricesBatch() writes onto its argument rows.
	 */
	function kando_footer_services() {
		if ( ! kando_footer_flag( 'services', true ) || ! function_exists( 'kando_home_bestseller_rows' ) ) {
			return array();
		}

		$limit        = kando_footer_int( kando_get_option( 'footer-services-count', 6 ), 1, 12, 6 );
		$single_pages = (bool) kando_get_option( 'enable-single-service-page', 1 );
		$controller   = \samyar\serviceController::getInstance();
		$translations = $controller->get_translates();
		$items        = array();

		foreach ( (array) kando_home_bestseller_rows( $limit ) as $row ) {
			$items[] = array(
				'title' => $controller->get_title( $translations, $row ),
				'url'   => $single_pages ? \samyar\servicePageController::get_service_url( $row->id, $row->name ) : kando_home_services_page_url(),
			);
		}

		return apply_filters( 'kando_footer_services', $items );
	}
}

if ( ! function_exists( 'kando_footer_columns_config' ) ) {
	/**
	 * Ordered column descriptors for the main band.
	 */
	function kando_footer_columns_config() {
		$columns = array();

		if ( kando_footer_flag( 'brand', true ) ) {
			$columns[] = array( 'type' => 'brand' );
		}

		foreach ( kando_footer_menu_columns() as $column ) {
			$columns[] = array( 'type' => 'menu', 'data' => $column );
		}

		if ( kando_footer_services() ) {
			$columns[] = array( 'type' => 'services' );
		}

		if ( kando_footer_flag( 'widgets', true ) && ( is_active_sidebar( 'footer_1' ) || is_active_sidebar( 'footer_2' ) ) ) {
			$columns[] = array( 'type' => 'widgets' );
		}

		if ( empty( $columns ) ) {
			$columns[] = array( 'type' => 'default' );
		}

		return apply_filters( 'kando_footer_columns_config', $columns );
	}
}

if ( ! function_exists( 'kando_footer_trust_badges' ) ) {
	function kando_footer_trust_badges() {
		if ( ! kando_footer_flag( 'trust', true ) ) {
			return array();
		}

		$badges = array();
		for ( $i = 1; $i <= 3; $i++ ) {
			$image = kando_footer_image_url( kando_get_option( 'footer-trust-' . $i . '-image', '' ) );
			if ( '' === $image ) {
				continue;
			}
			$badges[] = array(
				'image' => $image,
				'url'   => trim( (string) kando_get_option( 'footer-trust-' . $i . '-url', '' ) ),
				'title' => trim( (string) kando_get_option( 'footer-trust-' . $i . '-title', '' ) ),
			);
		}

		return apply_filters( 'kando_footer_trust_badges', $badges );
	}
}

if ( ! function_exists( 'kando_footer_topbar' ) ) {
	function kando_footer_topbar() {
		if ( ! kando_footer_flag( 'topbar', true ) ) {
			return array();
		}

		$contacts = kando_footer_contacts();
		$telegram = '';
		foreach ( kando_footer_socials() as $social ) {
			if ( 'telegram' === $social['network'] ) {
				$telegram = $social['url'];
				break;
			}
		}

		$bar = array(
			'text'     => kando_footer_option( 'topbar-text', __( 'Need help placing an order? Our support team answers around the clock.', SAMYAR_TEXT_DOMAIN ) ),
			'phone'    => $contacts['phone'],
			'telegram' => $telegram,
		);

		return ( '' === $bar['phone'] && '' === $bar['telegram'] ) ? array() : $bar;
	}
}

if ( ! function_exists( 'kando_footer_copyright_html' ) ) {
	/**
	 * The dedicated field wins, otherwise the long-standing `copyright` option keeps working.
	 */
	function kando_footer_copyright_html() {
		$text = trim( (string) kando_get_option( 'footer-copyright', '' ) );

		if ( '' === $text ) {
			$text = (string) kando_get_option( 'copyright', __( 'All material and intellectual property rights of this website belong to Kandopanel.', SAMYAR_TEXT_DOMAIN ) );
		}

		return $text;
	}
}

if ( ! function_exists( 'kando_footer_legal_menu' ) ) {
	function kando_footer_legal_menu() {
		$menu_id = (int) kando_get_option( 'footer-legal-menu', 0 );

		if ( ! $menu_id && ! has_nav_menu( 'footer-legal' ) ) {
			return array();
		}

		return array(
			'menu'           => $menu_id ? $menu_id : 0,
			'theme_location' => $menu_id ? '' : 'footer-legal',
		);
	}
}

if ( ! function_exists( 'kando_footer_show_totop' ) ) {
	function kando_footer_show_totop() {
		return kando_footer_flag( 'totop', true );
	}
}
