<?php
defined( 'ABSPATH' ) || exit;

function kando_is_uncacheable_page() {
	if ( is_admin() ) {
		return false;
	}
	return is_page( 'login' ) || is_page_template( 'login-register.php' );
}

function kando_disable_cache_for_panel_pages() {
	if ( ! kando_is_uncacheable_page() ) {
		return;
	}

	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}

	nocache_headers();

	if ( ! headers_sent() ) {
		header( 'X-LiteSpeed-Cache-Control: no-cache, no-store' );
		header( 'X-Accel-Expires: 0' );
		header( 'CDN-Cache-Control: no-store' );
		header( 'Surrogate-Control: no-store' );
	}

	do_action( 'litespeed_control_set_nocache', 'kandopanel panel/login pages' );
}
add_action( 'template_redirect', 'kando_disable_cache_for_panel_pages', 2 );

function kando_rocket_reject_panel_uris( $uris ) {
	$uris   = (array) $uris;
	$uris[] = '/login(.*)';
	return $uris;
}
add_filter( 'rocket_cache_reject_uri', 'kando_rocket_reject_panel_uris' );