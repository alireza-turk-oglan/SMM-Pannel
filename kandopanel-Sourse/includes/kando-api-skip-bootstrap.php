<?php
/**
 * Kando — keeps the tiny mu-plugins loader in place.
 *
 * The real logic lives in includes/kando-api-skip.php and updates together with the theme.
 * mu-plugins only holds a small stub that requires that file, so there is no version
 * tracking and no second copy of the code to keep in sync.
 *
 * Runs only inside wp-admin (admin_init) and after a theme switch, never on front-end or API
 * requests. If the stub is missing or points at a different theme folder it is rewritten.
 *
 * Opt out (e.g. for wordpress.org distribution):
 *   add_filter( 'kando_api_skip_manage_stub', '__return_false' );
 */

defined( 'ABSPATH' ) || exit;

const KANDO_API_SKIP_STUB = 'kando-api-skip-loader.php';

// Files from the earlier design. They define the same hooks and must not stay around.
const KANDO_API_SKIP_LEGACY = array(
	'kando-api-skip-installer.php',
	'kando-api-skip-frontend-plugins.php',
);

/**
 * Contents of the stub for the current theme folder.
 *
 * @return string
 */
function kando_api_skip_stub_body() {
	$slug = get_template(); // Parent theme folder name, correct even with a child theme.

	return "<?php\n"
	       . "/**\n"
	       . " * Plugin Name: Kando API skip loader\n"
	       . " * Description: Loads the API optimisation shipped with the Kando theme. Managed by the theme; safe to delete.\n"
	       . " */\n"
	       . "defined( 'ABSPATH' ) || exit;\n"
	       . "\$kando_file = WP_CONTENT_DIR . '/themes/" . addcslashes( $slug, "'\\" ) . "/includes/kando-api-skip.php';\n"
	       . "if ( is_readable( \$kando_file ) ) {\n"
	       . "\trequire_once \$kando_file;\n"
	       . "}\n"
	       . "unset( \$kando_file );\n";
}

/**
 * Create or repair the stub. Returns false only on a real failure.
 *
 * @return bool
 */
function kando_api_skip_ensure_stub() {
	$dir  = rtrim( WP_CONTENT_DIR, '/\\' ) . '/mu-plugins';
	$stub = $dir . '/' . KANDO_API_SKIP_STUB;
	$body = kando_api_skip_stub_body();

	if ( ! is_readable( dirname( __DIR__ ) . '/includes/kando-api-skip.php' ) ) {
		return true; // Nothing to load, so nothing to install.
	}

	// Remove leftovers of the old design.
	foreach ( KANDO_API_SKIP_LEGACY as $old ) {
		if ( file_exists( $dir . '/' . $old ) ) {
			@unlink( $dir . '/' . $old );
		}
	}

	if ( is_readable( $stub ) && file_get_contents( $stub ) === $body ) {
		return true;
	}

	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return false;
	}

	// Temp file + rename so a failed write can never leave a broken .php in mu-plugins.
	$tmp = $stub . '.tmp' . wp_rand( 100, 999 );
	if ( false === @file_put_contents( $tmp, $body ) ) {
		return false;
	}
	if ( ! @rename( $tmp, $stub ) ) {
		@unlink( $tmp );
		return false;
	}

	if ( function_exists( 'opcache_invalidate' ) ) {
		@opcache_invalidate( $stub, true );
	}

	return true;
}

/**
 * Entry point: only for admins, only inside wp-admin.
 *
 * @return void
 */
function kando_api_skip_maybe_install() {
	if ( ! apply_filters( 'kando_api_skip_manage_stub', true ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( kando_api_skip_ensure_stub() ) {
		return;
	}

	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-warning"><p>'
			     . esc_html__( 'Kando: could not write wp-content/mu-plugins/kando-api-skip-loader.php, so the API speed-up is inactive. Make wp-content writable or copy the file manually.', SAMYAR_TEXT_DOMAIN )
			     . '</p></div>';
		}
	);
}

add_action( 'admin_init', 'kando_api_skip_maybe_install' );
add_action( 'after_switch_theme', 'kando_api_skip_maybe_install' );