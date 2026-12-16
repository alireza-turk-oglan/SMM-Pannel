<?php
/**
 * Kando — skip Elementor on API requests.
 *
 * IMPORTANT: this file is loaded ONLY by the stub in wp-content/mu-plugins
 * (kando-api-skip-loader.php), never from functions.php. mu-plugins load before regular
 * plugins, which is the only moment option_active_plugins can still be filtered.
 *
 * It only affects two kinds of request:
 *   1. paths that look like /{slug}/api/v1
 *   2. calls to the theme's cron page that carry a valid ?key= and an allowed ?type=
 * Admin, normal front-end pages and everything else are untouched.
 *
 * Switch it off completely:   define( 'KANDO_API_SKIP_DISABLE', true );  in wp-config.php
 * Extend the list:            add_filter( 'kando_api_skip_plugins', ... );
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'KANDO_API_SKIP_LOADED' ) ) {
	return;
}
define( 'KANDO_API_SKIP_LOADED', true );

if ( defined( 'KANDO_API_SKIP_DISABLE' ) && KANDO_API_SKIP_DISABLE ) {
	return;
}

/**
 * Path of the current request, always starting with a single slash.
 *
 * @return string '' when it cannot be determined.
 */
function kando_api_skip_request_path() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( '' === $uri ) {
		return '';
	}

	$path = (string) parse_url( $uri, PHP_URL_PATH );
	if ( '' === $path ) {
		return '';
	}

	return '/' . ltrim( $path, '/' );
}

/**
 * Is this path our API route, i.e. ".../{slug}/api/v1" (optionally followed by more)?
 *
 * The slug is whatever the admin configured, so it is read from the path.
 *
 * @param string $path Request path.
 * @return bool
 */
function kando_api_skip_is_api_path( $path ) {
	if ( '' === $path ) {
		return false;
	}

	// Core REST and admin/content paths are never ours.
	if ( preg_match( '~^/(?:[^/]+/)*(?:wp-json|wp-admin|wp-content|wp-includes)(?:/|$)~i', $path ) ) {
		return false;
	}

	if ( ! preg_match( '~/([a-z0-9_-]+)/(?:api|kando-app|kando-telebot)/v1(?:/|$)~i', $path, $m ) ) {
		return false;
	}

	return '' !== sanitize_title( $m[1] );
}

/**
 * Plain-permalink form: /index.php?rest_route=/kando-app/v1/...
 *
 * @return bool
 */
function kando_api_skip_is_rest_route_param() {
	$route = isset( $_GET['rest_route'] ) ? $_GET['rest_route'] : '';

	return is_string( $route ) && (bool) preg_match( '~^/?(?:api|kando-app|kando-telebot)/v1(?:/|$)~i', $route );
}

/**
 * Is this a legitimate call to the theme's cron page?
 *
 * The cron page is a normal WordPress page, so its URL depends on the slug the admin chose.
 * Instead of guessing the path, the request is recognised by its credentials: an allowed
 * ?type= plus a ?key= that matches the stored cronjob_key. Without the secret key nothing
 * is skipped, so nobody can use this to change how other pages load.
 *
 * Keep the type list in sync with templates/cron.php.
 *
 * @return bool
 */
function kando_api_skip_is_cron_request() {
	static $result = null;

	if ( null !== $result ) {
		return $result;
	}

	$result = false;

	$key  = isset( $_GET['key'] ) ? $_GET['key'] : '';
	$type = isset( $_GET['type'] ) ? $_GET['type'] : '';

	if ( ! is_string( $key ) || ! is_string( $type ) || '' === $key || '' === $type ) {
		return $result;
	}

	$allowed = array(
		'order', 'status', 'multi_status', 'update', 'refill_order',
		'refill_status', 'dripfeed', 'subscriptions', 'cancel', 'webhook_sender',
	);

	if ( ! in_array( $type, $allowed, true ) ) {
		return $result;
	}

	// wpdb and the object cache already exist when mu-plugins load, so get_option() works.
	$stored = get_option( 'cronjob_key' );

	if ( is_string( $stored ) && '' !== $stored && hash_equals( $stored, $key ) ) {
		$result = true;
	}

	return $result;
}

add_filter(
	'option_active_plugins',
	function ( $plugins ) {
		if ( ! is_array( $plugins ) ) {
			return $plugins;
		}

		if ( ! kando_api_skip_is_api_path( kando_api_skip_request_path() ) && ! kando_api_skip_is_rest_route_param() && ! kando_api_skip_is_cron_request() ) {
			return $plugins;
		}

		// Don't let API hits spawn WP-Cron; the Telegram bot already does this on its own route.
		if ( ! defined( 'DISABLE_WP_CRON' ) && ! kando_api_skip_is_cron_request() ) {
			define( 'DISABLE_WP_CRON', true );
		}

		// Plugins that are only needed for rendering pages. Slugs that are not installed are
		// simply ignored. Add-ons are listed because they usually assume Elementor is loaded.
		$skip = apply_filters(
			'kando_api_skip_plugins',
			array(
				'elementor/elementor.php',
				'elementor-pro/elementor-pro.php',
				'elementskit-lite/elementskit-lite.php',
				'elementskit/elementskit.php',
				'happy-elementor-addons/plugin.php',
				'essential-addons-for-elementor-lite/essential_adons_elementor.php',
				'premium-addons-for-elementor/premium-addons-elementor.php',
				'ultimate-elementor/ultimate-elementor.php',
				'header-footer-elementor/header-footer-elementor.php',
				'royal-elementor-addons/wpr-addons.php',
				'the-plus-addons-for-elementor-page-builder/theplus_elementor_addon.php',
				'unlimited-elements-for-elementor/unlimited_elements.php',
				// Other page builders.
				'beaver-builder-lite-version/fl-builder.php',
				'bb-plugin/fl-builder.php',
				'js_composer/js_composer.php',
				'oxygen/functions.php',
				// Sliders.
				'revslider/revslider.php',
				'smart-slider-3/smart-slider-3.php',
				'LayerSlider/layerslider.php',
				'master-slider/master-slider.php',
				// SEO (they only decorate rendered pages).
				'wordpress-seo/wp-seo.php',
				'wordpress-seo-premium/wp-seo-premium.php',
				'seo-by-rank-math/rank-math.php',
				'seo-by-rank-math-pro/rank-math-pro.php',
				'all-in-one-seo-pack/all_in_one_seo_pack.php',
				'wp-seopress/seopress.php',
				'autodescription/autodescription.php',
				// Forms.
				'contact-form-7/wp-contact-form-7.php',
				'wpforms-lite/wpforms.php',
				'wpforms/wpforms.php',
				'fluentform/fluentform.php',
				'ninja-forms/ninja-forms.php',
				'gravityforms/gravityforms.php',
				'forminator/forminator.php',
				// Analytics, marketing and pop-ups.
				'google-site-kit/google-site-kit.php',
				'google-analytics-for-wordpress/googleanalytics.php',
				'jetpack/jetpack.php',
				'popup-maker/popup-maker.php',
				'mailchimp-for-wp/mailchimp-for-wp.php',
				'optinmonster/optin-monster-wp-api.php',
			)
		);

		if ( ! is_array( $skip ) || empty( $skip ) ) {
			return $plugins;
		}

		$filtered = array_values( array_diff( $plugins, $skip ) );

		// Never return an empty list because of a malformed option.
		return $filtered ? $filtered : $plugins;
	},
	999
);