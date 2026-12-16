<?php
/**
 * Kando installer wizard (replaces Merlin WP + TGMPA).
 *
 * One full-screen page, steps are switched on the client side and everything
 * heavy (license, plugin install, demo import) is done with small ajax calls.
 *
 * @package kandopanel
 */

defined( 'ABSPATH' ) || exit;

class Kando_Installer {

	const PAGE       = 'kandopanel-installer';
	const NONCE      = 'kando_installer';
	const PRODUCT_ID = 42690;

	/** @var Kando_Installer */
	protected static $instance = null;

	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	protected function __construct() {
		add_action( 'after_switch_theme', [ $this, 'flag_redirect' ] );
		add_action( 'admin_init', [ $this, 'maybe_redirect' ], 30 );
		add_action( 'admin_init', [ $this, 'maybe_dismiss' ], 5 );
		add_action( 'admin_menu', [ $this, 'add_menu' ] );
		add_action( 'admin_init', [ $this, 'render_page' ], 31 );
		add_action( 'admin_notices', [ $this, 'invite_notice' ] );

		foreach ( [ 'license', 'plugin', 'import', 'cron_key', 'cron_status', 'finish' ] as $action ) {
			add_action( 'wp_ajax_kando_inst_' . $action, [ $this, 'ajax_' . $action ] );
		}

		// Persian texts for the wizard (only loaded on the wizard page and its ajax calls).
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : '';
		$page   = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';

		if ( self::PAGE === $page || 0 === strpos( $action, 'kando_inst_' ) ) {
			add_filter( 'gettext', [ $this, 'translate' ], 10, 3 );
		}
	}

	/* ------------------------------------------------------------------ Entry points */

	public function flag_redirect() {
		if ( ! is_child_theme() ) {
			set_transient( 'kando_installer_redirect', 1, 60 );
		}
	}

	public function maybe_redirect() {
		if ( ! get_transient( 'kando_installer_redirect' ) ) {
			return;
		}

		delete_transient( 'kando_installer_redirect' );

		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) || get_option( 'kando_installer_completed' ) ) {
			return;
		}

		wp_safe_redirect( self::url() );
		exit;
	}

	public static function url() {
		return admin_url( 'themes.php?page=' . self::PAGE );
	}

	public function add_menu() {
		add_submenu_page( 'themes.php', __( 'Easy Theme Installation', SAMYAR_TEXT_DOMAIN ), __( 'Easy Theme Installation', SAMYAR_TEXT_DOMAIN ), 'manage_options', self::PAGE, '__return_null' );
	}

	public function maybe_dismiss() {
		if ( isset( $_GET['kando_installer_dismiss'], $_GET['_wpnonce'] ) && current_user_can( 'manage_options' ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'kando_installer_dismiss' ) ) {
			update_option( 'kando_installer_completed', 'dismissed' );
		}
	}

	public function invite_notice() {
		if ( get_option( 'kando_installer_completed' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( 'samyar-settings' !== $page && ( ! $screen || 'dashboard' !== $screen->id ) ) {
			return;
		}

		$dismiss = wp_nonce_url( add_query_arg( 'kando_installer_dismiss', 1 ), 'kando_installer_dismiss' );

		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Welcome to Kandopanel', SAMYAR_TEXT_DOMAIN ) . '</strong> — '
		     . esc_html__( 'Set up your site in a few minutes: plugins, demo content and cron jobs.', SAMYAR_TEXT_DOMAIN ) . '</p><p>'
		     . '<a class="button button-primary" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Start easy installation', SAMYAR_TEXT_DOMAIN ) . '</a> '
		     . '<a class="button" href="' . esc_url( $dismiss ) . '">' . esc_html__( 'Dismiss', SAMYAR_TEXT_DOMAIN ) . '</a></p></div>';
	}

	/* ------------------------------------------------------------------ Texts */

	public function translate( $translated, $text, $domain ) {
		if ( SAMYAR_TEXT_DOMAIN !== $domain || $translated !== $text || 0 !== strpos( get_user_locale(), 'fa' ) ) {
			return $translated;
		}

		static $dict = null;

		if ( null === $dict ) {
			$dict = (array) include __DIR__ . '/lang-fa.php';
		}

		return isset( $dict[ $text ] ) ? $dict[ $text ] : $translated;
	}

	/* ------------------------------------------------------------------ Data helpers */

	protected function plugins() {
		$plugins = [
			[ 'slug' => 'elementor', 'name' => 'Elementor', 'desc' => __( 'Page builder used by the demo pages.', SAMYAR_TEXT_DOMAIN ), 'required' => true ],
			[ 'slug' => 'classic-editor', 'name' => 'Classic Editor', 'desc' => __( 'The classic WordPress editor.', SAMYAR_TEXT_DOMAIN ), 'required' => false ],
			[ 'slug' => 'user-switching', 'name' => 'User Switching', 'desc' => __( 'Quickly switch between users for support.', SAMYAR_TEXT_DOMAIN ), 'required' => false ],
			[ 'slug' => 'loco-translate', 'name' => 'Loco Translate', 'desc' => __( 'Edit translations from the dashboard.', SAMYAR_TEXT_DOMAIN ), 'required' => false ],
		];

		return (array) apply_filters( 'kando_installer_plugins', $plugins );
	}

	/**
	 * Plugin main file (e.g. elementor/elementor.php) for a slug, or ''.
	 */
	protected function plugin_file( $slug ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( 0 === strpos( $file, $slug . '/' ) || $file === $slug . '.php' ) {
				return $file;
			}
		}

		return '';
	}

	/**
	 * installed / active state for each plugin.
	 */
	protected function plugins_state() {
		$out = [];

		foreach ( $this->plugins() as $plugin ) {
			$file = $this->plugin_file( $plugin['slug'] );

			$plugin['state'] = $file ? ( is_plugin_active( $file ) ? 'active' : 'installed' ) : 'missing';
			$out[]           = $plugin;
		}

		return $out;
	}

	protected function license_active() {
		return class_exists( '\kandopanel\Dezhban_SDK' ) && \kandopanel\Dezhban_SDK::is_active( self::PRODUCT_ID );
	}

	/**
	 * System requirements: [ label, value, status (ok|warn|bad), hint ]
	 */
	protected function system_checks() {
		$checks = [];
		$add    = function ( $label, $value, $status, $hint = '' ) use ( &$checks ) {
			$checks[] = [ 'label' => $label, 'value' => $value, 'status' => $status, 'hint' => $hint ];
		};

		$php = PHP_VERSION;
		$add( 'PHP', $php, version_compare( $php, '8.1', '>=' ) ? 'ok' : ( version_compare( $php, '8.0', '>=' ) ? 'warn' : 'bad' ), __( 'PHP 8.1 or newer is required. You can change it from your hosting panel.', SAMYAR_TEXT_DOMAIN ) );

		global $wp_version;
		$add( 'WordPress', $wp_version, version_compare( $wp_version, '6.0', '>=' ) ? 'ok' : 'warn', __( 'Please update WordPress to the latest version.', SAMYAR_TEXT_DOMAIN ) );

		$memory = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
		$add( __( 'Memory limit', SAMYAR_TEXT_DOMAIN ), ini_get( 'memory_limit' ), ( - 1 === $memory || $memory >= 256 * MB_IN_BYTES ) ? 'ok' : ( $memory >= 128 * MB_IN_BYTES ? 'warn' : 'bad' ), __( 'At least 256M is recommended. Raise memory_limit in your hosting panel.', SAMYAR_TEXT_DOMAIN ) );

		$time = (int) ini_get( 'max_execution_time' );
		$add( __( 'Max execution time', SAMYAR_TEXT_DOMAIN ), $time ? $time . 's' : '∞', ( 0 === $time || $time >= 60 ) ? 'ok' : ( $time >= 30 ? 'warn' : 'bad' ), __( 'At least 60 seconds is recommended for the import and cron jobs.', SAMYAR_TEXT_DOMAIN ) );

		$upload = wp_max_upload_size();
		$add( __( 'Upload limit', SAMYAR_TEXT_DOMAIN ), size_format( $upload ), $upload >= 32 * MB_IN_BYTES ? 'ok' : 'warn', __( 'At least 32MB is recommended.', SAMYAR_TEXT_DOMAIN ) );

		$add( 'cURL', function_exists( 'curl_init' ) ? __( 'Enabled', SAMYAR_TEXT_DOMAIN ) : __( 'Disabled', SAMYAR_TEXT_DOMAIN ), function_exists( 'curl_init' ) ? 'ok' : 'bad', __( 'The cURL extension is needed to connect to providers.', SAMYAR_TEXT_DOMAIN ) );

		$writable = wp_is_writable( WP_PLUGIN_DIR ) && wp_is_writable( wp_upload_dir()['basedir'] );
		$add( __( 'Folder permissions', SAMYAR_TEXT_DOMAIN ), $writable ? __( 'Writable', SAMYAR_TEXT_DOMAIN ) : __( 'Not writable', SAMYAR_TEXT_DOMAIN ), $writable ? 'ok' : 'warn', __( 'Plugins cannot be installed automatically. Install them manually from the Plugins page.', SAMYAR_TEXT_DOMAIN ) );

		$pretty = (bool) get_option( 'permalink_structure' );
		$add( __( 'Permalinks', SAMYAR_TEXT_DOMAIN ), $pretty ? __( 'Pretty', SAMYAR_TEXT_DOMAIN ) : __( 'Plain', SAMYAR_TEXT_DOMAIN ), $pretty ? 'ok' : 'warn', __( 'They will be set to "post name" automatically during the demo import.', SAMYAR_TEXT_DOMAIN ) );

		return $checks;
	}

	/**
	 * Data for the cron step.
	 */
	protected function cron_data() {
		$key   = kando_cron_ensure_key();
		$types = [];

		foreach ( kando_cron_types() as $type => $info ) {
			$types[] = [
				'type'     => $type,
				'label'    => $info['label'],
				'interval' => kando_cron_interval_label( $info['minutes'] ),
				'schedule' => kando_cron_schedule_expr( $info['minutes'] ),
				'command'  => trim( kando_cron_command( $type, $key ) ),
				'url'      => kando_cron_url( $type, $key ),
				'new'      => ! empty( $info['new'] ),
			];
		}

		return $types;
	}

	/* ------------------------------------------------------------------ Page */

	public function render_page() {
		if ( empty( $_GET['page'] ) || self::PAGE !== $_GET['page'] || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$base = get_template_directory_uri() . '/includes/installer/assets/';
		$ver  = defined( 'SAMYAR_THEME_VER' ) ? SAMYAR_THEME_VER : '1';

		$config = [
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( self::NONCE ),
			'i18n'  => [
				'working'    => __( 'Working...', SAMYAR_TEXT_DOMAIN ),
				'done'       => __( 'Done', SAMYAR_TEXT_DOMAIN ),
				'failed'     => __( 'Failed', SAMYAR_TEXT_DOMAIN ),
				'retry'      => __( 'Retry', SAMYAR_TEXT_DOMAIN ),
				'copied'     => __( 'Copied', SAMYAR_TEXT_DOMAIN ),
				'copy'       => __( 'Copy', SAMYAR_TEXT_DOMAIN ),
				'waiting'    => __( 'Waiting for the first run...', SAMYAR_TEXT_DOMAIN ),
				'cronOk'     => __( 'Your cron job is active.', SAMYAR_TEXT_DOMAIN ),
				'confirmKey' => __( 'A new key makes all old cron job links stop working. Continue?', SAMYAR_TEXT_DOMAIN ),
				'networkErr' => __( 'Connection error. Please try again.', SAMYAR_TEXT_DOMAIN ),
				'leave'      => __( 'The installation is running. Please do not close this page.', SAMYAR_TEXT_DOMAIN ),
				'missing'    => __( 'Not installed', SAMYAR_TEXT_DOMAIN ),
				'installed'  => __( 'Installed', SAMYAR_TEXT_DOMAIN ),
				'active'     => __( 'Active', SAMYAR_TEXT_DOMAIN ),
				'installing' => __( 'Installing...', SAMYAR_TEXT_DOMAIN ),
				'pickDemo'   => __( 'Please choose a demo first.', SAMYAR_TEXT_DOMAIN ),
				'next'       => __( 'Next', SAMYAR_TEXT_DOMAIN ),
				'skipped'    => __( 'Skipped', SAMYAR_TEXT_DOMAIN ),
				'sumLicense' => __( 'Theme license', SAMYAR_TEXT_DOMAIN ),
				'sumPlugins' => __( 'Required plugins', SAMYAR_TEXT_DOMAIN ),
				'sumDemo'    => __( 'Demo content', SAMYAR_TEXT_DOMAIN ),
				'sumCron'    => __( 'Cron jobs', SAMYAR_TEXT_DOMAIN ),
			],
		];

		$brand     = apply_filters( 'kando_installer_brand_color', '#5b5bd6' );
		$steps     = [
			'welcome' => __( 'System check', SAMYAR_TEXT_DOMAIN ),
			'license' => __( 'License', SAMYAR_TEXT_DOMAIN ),
			'plugins' => __( 'Plugins', SAMYAR_TEXT_DOMAIN ),
			'demo'    => __( 'Demo', SAMYAR_TEXT_DOMAIN ),
			'cron'    => __( 'Cron jobs', SAMYAR_TEXT_DOMAIN ),
			'ready'   => __( 'Finish', SAMYAR_TEXT_DOMAIN ),
		];
		$checks    = $this->system_checks();
		$plugins   = $this->plugins_state();
		$demos     = Kando_Demos::for_view();
		$cron      = $this->cron_data();
		$licenseOk = $this->license_active();
		$links     = [
			'docs'     => 'https://wp-bazar.com/kandopanel-document/',
			'support'  => 'https://wp-bazar.com/support/',
			// Tutorial link for the cron step (video / article). Empty = the button is hidden.
			'cronHelp' => (string) apply_filters( 'kando_installer_cron_help_url', '' ),
			'settings' => admin_url( 'admin.php?page=samyar-settings' ),
			'site'     => home_url( '/' ),
		];

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );

		include __DIR__ . '/views/page.php';
		exit;
	}

	/* ------------------------------------------------------------------ Ajax */

	protected function guard() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'You do not have permission to do this.', SAMYAR_TEXT_DOMAIN ) ], 403 );
		}
	}

	public function ajax_license() {
		$this->guard();

		$key = isset( $_POST['license_key'] ) ? preg_replace( '/\s+/', '', sanitize_text_field( wp_unslash( $_POST['license_key'] ) ) ) : '';

		if ( '' === $key ) {
			wp_send_json_error( [ 'message' => __( 'Please enter your license key.', SAMYAR_TEXT_DOMAIN ) ] );
		}

		$result = $this->activate_license( $key );

		if ( $result['success'] ) {
			wp_send_json_success( [ 'message' => $result['message'] ] );
		}

		wp_send_json_error( [ 'message' => $result['message'] ] );
	}

	/**
	 * Same flow as the old kando_merlin_proccess_license(): talks to the Dezhban servers.
	 */
	protected function activate_license( $license_key ) {
		if ( ! class_exists( '\kandopanel\Dezhban_SDK' ) ) {
			return [ 'success' => false, 'message' => __( 'The licensing system was not found. Please reinstall the theme.', SAMYAR_TEXT_DOMAIN ) ];
		}

		global $dezhban_hub_products;
		$product_id = self::PRODUCT_ID;

		if ( empty( $dezhban_hub_products[ $product_id ] ) ) {
			return [ 'success' => false, 'message' => __( 'The product configuration was not found.', SAMYAR_TEXT_DOMAIN ) ];
		}

		$product = $dezhban_hub_products[ $product_id ];
		$servers = is_array( $product['config']['server_urls'] ) ? $product['config']['server_urls'] : [ $product['config']['server_urls'] ];

		$host = parse_url( home_url(), PHP_URL_HOST );
		if ( ! $host ) {
			$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		}
		$domain = trim( str_ireplace( 'www.', '', preg_replace( '/:\d+$/', '', $host ) ) );

		$active_server = get_transient( 'dezhban_active_server' );
		if ( $active_server && in_array( $active_server, $servers, true ) ) {
			$servers = array_diff( $servers, [ $active_server ] );
			array_unshift( $servers, $active_server );
		}

		$response = null;

		foreach ( $servers as $server ) {
			$parsed    = parse_url( trim( $server ) );
			$scheme    = isset( $parsed['scheme'] ) ? $parsed['scheme'] : 'https';
			$s_host    = isset( $parsed['host'] ) ? $parsed['host'] : '';
			$port      = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
			$path      = isset( $parsed['path'] ) ? trim( $parsed['path'], '/' ) : '';
			$rest_base = ! empty( $path ) ? $path : 'wp-json';

			$url = trailingslashit( $scheme . '://' . $s_host . $port ) . $rest_base . '/dezhban/v1/activate';

			$res = \kandopanel\Dezhban_SDK::robust_http_request( $url, [
				'method'  => 'POST',
				'timeout' => 7,
				'body'    => [ 'license' => $license_key, 'url' => $domain, 'product_id' => $product_id ],
			] );

			$code = wp_remote_retrieve_response_code( $res );

			if ( ! is_wp_error( $res ) && ! empty( $code ) && $code < 500 ) {
				set_transient( 'dezhban_active_server', $server, WEEK_IN_SECONDS );
				$response = $res;
				break;
			}

			if ( $active_server === $server ) {
				delete_transient( 'dezhban_active_server' );
				$active_server = null;
			}
		}

		if ( ! $response || is_wp_error( $response ) ) {
			return [ 'success' => false, 'message' => __( 'Could not connect to the license server.', SAMYAR_TEXT_DOMAIN ) ];
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! empty( $body['success'] ) ) {
			$data = isset( $body['data'] ) ? $body['data'] : $body;

			update_option( $product['option'], [
				'status'            => 'active',
				'license'           => $license_key,
				'domain'            => $domain,
				'expire_at'         => isset( $data['expire_at'] ) ? $data['expire_at'] : '',
				'support_expire_at' => isset( $data['support_expire_at'] ) ? $data['support_expire_at'] : '',
				'hash'              => \kandopanel\Dezhban_SDK::generate_local_hash( $license_key, $domain, $product_id ),
			] );

			return [ 'success' => true, 'message' => __( 'The theme was activated successfully.', SAMYAR_TEXT_DOMAIN ) ];
		}

		return [ 'success' => false, 'message' => ! empty( $body['message'] ) ? wp_strip_all_tags( $body['message'] ) : __( 'The license key is not valid.', SAMYAR_TEXT_DOMAIN ) ];
	}

	/**
	 * Installs (if missing) and activates one plugin.
	 */
	public function ajax_plugin() {
		$this->guard();

		$slug   = isset( $_POST['slug'] ) ? sanitize_key( $_POST['slug'] ) : '';
		$known  = wp_list_pluck( $this->plugins(), 'slug' );

		if ( ! $slug || ! in_array( $slug, $known, true ) ) {
			wp_send_json_error( [ 'message' => __( 'Unknown plugin.', SAMYAR_TEXT_DOMAIN ) ] );
		}

		if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error( [ 'message' => __( 'You do not have permission to do this.', SAMYAR_TEXT_DOMAIN ) ] );
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$file = $this->plugin_file( $slug );

		if ( ! $file ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/misc.php';
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

			$api = plugins_api( 'plugin_information', [ 'slug' => $slug, 'fields' => [ 'sections' => false ] ] );

			if ( is_wp_error( $api ) ) {
				wp_send_json_error( [ 'message' => __( 'Could not reach the WordPress plugin directory. Install this plugin manually from the Plugins page.', SAMYAR_TEXT_DOMAIN ) ] );
			}

			$skin     = new WP_Ajax_Upgrader_Skin();
			$upgrader = new Plugin_Upgrader( $skin );
			$result   = $upgrader->install( $api->download_link );

			if ( is_wp_error( $result ) || is_wp_error( $skin->result ) || ! $result ) {
				$error = is_wp_error( $skin->result ) ? $skin->result : ( is_wp_error( $result ) ? $result : null );
				$msg   = $error ? $error->get_error_message() : __( 'The installation failed.', SAMYAR_TEXT_DOMAIN );

				wp_send_json_error( [ 'message' => wp_strip_all_tags( $msg ) ] );
			}

			wp_clean_plugins_cache( true );
			$file = $this->plugin_file( $slug );
		}

		if ( ! $file ) {
			wp_send_json_error( [ 'message' => __( 'The plugin was installed but could not be found.', SAMYAR_TEXT_DOMAIN ) ] );
		}

		if ( ! is_plugin_active( $file ) ) {
			$activated = activate_plugin( $file );

			if ( is_wp_error( $activated ) ) {
				wp_send_json_error( [ 'message' => wp_strip_all_tags( $activated->get_error_message() ) ] );
			}
		}

		// Elementor redirects to its own onboarding after activation, which would pull the user out of the wizard.
		delete_transient( 'elementor_activation_redirect' );

		wp_send_json_success( [ 'state' => 'active' ] );
	}

	/**
	 * Runs one import step.
	 */
	public function ajax_import() {
		$this->guard();

		$demo = Kando_Demos::get( isset( $_POST['demo'] ) ? sanitize_key( $_POST['demo'] ) : '' );

		if ( ! $demo ) {
			wp_send_json_error( [ 'message' => __( 'The demo was not found.', SAMYAR_TEXT_DOMAIN ) ] );
		}

		$parts = isset( $_POST['parts'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['parts'] ) ) : [];
		$steps = Kando_Demo_Importer::steps( $demo, $parts );
		$step  = isset( $_POST['step'] ) ? sanitize_key( $_POST['step'] ) : '';

		// First call: just tell the client which steps to run.
		if ( '' === $step ) {
			wp_send_json_success( [ 'steps' => $steps ] );
		}

		if ( ! isset( $steps[ $step ] ) ) {
			wp_send_json_error( [ 'message' => __( 'Unknown step.', SAMYAR_TEXT_DOMAIN ) ] );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 );
		}

		$result = Kando_Demo_Importer::run( $demo, $step );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => wp_strip_all_tags( $result->get_error_message() ) ] );
		}

		update_option( 'kando_installer_demo', $demo['slug'] );

		wp_send_json_success( [ 'note' => is_string( $result ) ? $result : '' ] );
	}

	/**
	 * Regenerates the cron key (the old links stop working, the client asks for confirmation first).
	 */
	public function ajax_cron_key() {
		$this->guard();

		$key = KandoGenerateRandomString();
		update_option( 'cronjob_key', $key );

		wp_send_json_success( [ 'cron' => $this->cron_data() ] );
	}

	/**
	 * Which cron jobs ran in the last 15 minutes?
	 * Every cron job already stores <type>_cronjob_start_date (site time) when it starts.
	 */
	public function ajax_cron_status() {
		$this->guard();

		$offset = wp_timezone()->getOffset( new DateTime( 'now' ) );
		$limit  = time() - 15 * MINUTE_IN_SECONDS;
		$seen   = [];

		foreach ( array_keys( kando_cron_types() ) as $type ) {
			$date = get_option( $type . '_cronjob_start_date' );
			$ts   = $date ? strtotime( $date . ' UTC' ) : 0;

			if ( $ts && ( $ts - $offset ) >= $limit ) {
				$seen[] = $type;
			}
		}

		wp_send_json_success( [ 'seen' => $seen ] );
	}

	public function ajax_finish() {
		$this->guard();

		update_option( 'kando_installer_completed', time() );

		wp_send_json_success();
	}
}
