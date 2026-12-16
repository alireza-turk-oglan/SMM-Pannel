<?php
/**
 * Installer wizard page (full screen, no wp-admin chrome).
 * Variables come from Kando_Installer::render_page().
 *
 * @var array  $config
 * @var string $base  assets url
 * @var string $ver
 * @var string $brand
 * @var array  $steps     id => title
 * @var array  $checks
 * @var array  $plugins
 * @var array  $demos
 * @var array  $cron
 * @var bool   $licenseOk
 * @var array  $links
 */
defined( 'ABSPATH' ) || exit;

$d          = SAMYAR_TEXT_DOMAIN;
$theme_name = wp_get_theme( get_template() )->get( 'Name' );
$step_ids   = array_keys( $steps );

$icons = [
	'ok'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	'warn' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7v6M12 17h.01" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>',
	'bad'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>',
];
?><!DOCTYPE html>
<html <?php language_attributes(); ?> data-theme="auto">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo esc_html( $theme_name . ' — ' . __( 'Easy Theme Installation', $d ) ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( $base . 'installer.css?ver=' . rawurlencode( $ver ) ); ?>">
	<style>:root{--k-brand:<?php echo esc_html( $brand ); ?>}</style>
</head>
<body class="<?php echo is_rtl() ? 'is-rtl' : 'is-ltr'; ?>">

<header class="k-top">
	<div class="k-brand">
		<svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><path d="M16 2l12 7v14l-12 7L4 23V9z" fill="var(--k-brand)"/><path d="M16 9l6 3.5v7L16 23l-6-3.5v-7z" fill="#fff" opacity=".92"/></svg>
		<span><?php echo esc_html( $theme_name ); ?></span>
	</div>
	<ol class="k-steps" id="kinst-steps">
		<?php foreach ( $steps as $id => $title ) : ?>
			<li data-step="<?php echo esc_attr( $id ); ?>"><b><?php echo (int) ( array_search( $id, $step_ids, true ) + 1 ); ?></b><span><?php echo esc_html( $title ); ?></span></li>
		<?php endforeach; ?>
	</ol>
	<a class="k-exit" href="<?php echo esc_url( admin_url() ); ?>"><?php esc_html_e( 'Return to Dashboard', $d ); ?></a>
</header>

<div class="k-bar"><i id="kinst-bar"></i></div>

<main class="k-main">
	<noscript><p class="k-note k-bad"><?php esc_html_e( 'JavaScript is required for the installer.', $d ); ?></p></noscript>

	<!-- 1. System check -->
	<section class="k-step" data-step="welcome">
		<h1><?php esc_html_e( 'Welcome! Let us set up your site', $d ); ?></h1>
		<p class="k-lead"><?php esc_html_e( 'This wizard checks your server, installs the needed plugins, imports the demo and prepares the cron jobs. It only takes a few minutes and you can skip any step.', $d ); ?></p>

		<ul class="k-checks">
			<?php foreach ( $checks as $c ) : ?>
				<li class="is-<?php echo esc_attr( $c['status'] ); ?>">
					<span class="k-ico"><?php echo $icons[ $c['status'] ]; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<div>
						<strong><?php echo esc_html( $c['label'] ); ?></strong>
						<?php if ( 'ok' !== $c['status'] && $c['hint'] ) : ?>
							<small><?php echo esc_html( $c['hint'] ); ?></small>
						<?php endif; ?>
					</div>
					<em dir="ltr"><?php echo esc_html( $c['value'] ); ?></em>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="k-actions">
			<button class="k-btn k-primary" data-go="next"><?php esc_html_e( 'Start', $d ); ?></button>
		</div>
	</section>

	<!-- 2. License -->
	<section class="k-step" data-step="license" hidden>
		<h1><?php esc_html_e( 'Activate the theme', $d ); ?></h1>
		<p class="k-lead"><?php esc_html_e( 'Enter your license key to enable updates and support.', $d ); ?></p>

		<div class="k-note k-ok" id="kinst-license-ok" <?php echo $licenseOk ? '' : 'hidden'; ?>>
			<?php esc_html_e( 'The theme is already activated, so you can continue to the next step.', $d ); ?>
		</div>

		<div id="kinst-license-form" <?php echo $licenseOk ? 'hidden' : ''; ?>>
			<label class="k-field">
				<span><?php esc_html_e( 'License Key', $d ); ?></span>
				<input type="text" id="kinst-license" dir="ltr" autocomplete="off" spellcheck="false" placeholder="XXXX-XXXX-XXXX-XXXX">
			</label>
			<p class="k-msg" id="kinst-license-msg" role="status"></p>
		</div>

		<div class="k-actions">
			<button class="k-btn" data-go="prev"><?php esc_html_e( 'Back', $d ); ?></button>
			<span class="k-spacer"></span>
			<button class="k-btn" data-go="next" id="kinst-license-skip" <?php echo $licenseOk ? 'hidden' : ''; ?>><?php esc_html_e( 'Later', $d ); ?></button>
			<button class="k-btn k-primary" id="kinst-license-btn" <?php echo $licenseOk ? 'hidden' : ''; ?>><?php esc_html_e( 'Activate', $d ); ?></button>
			<button class="k-btn k-primary" data-go="next" id="kinst-license-next" <?php echo $licenseOk ? '' : 'hidden'; ?>><?php esc_html_e( 'Next', $d ); ?></button>
		</div>
	</section>

	<!-- 3. Plugins -->
	<section class="k-step" data-step="plugins" hidden>
		<h1><?php esc_html_e( 'Install plugins', $d ); ?></h1>
		<p class="k-lead"><?php esc_html_e( 'Choose the plugins to install. Required plugins cannot be unchecked.', $d ); ?></p>

		<ul class="k-plugins" id="kinst-plugins">
			<?php foreach ( $plugins as $p ) : ?>
				<li data-slug="<?php echo esc_attr( $p['slug'] ); ?>" data-state="<?php echo esc_attr( $p['state'] ); ?>" data-required="<?php echo $p['required'] ? '1' : '0'; ?>">
					<label class="k-check">
						<input type="checkbox" <?php echo 'active' === $p['state'] ? '' : 'checked'; ?> <?php echo $p['required'] ? 'disabled' : ''; ?>>
						<i></i>
					</label>
					<div class="k-grow">
						<strong><?php echo esc_html( $p['name'] ); ?></strong>
						<span class="k-badge <?php echo $p['required'] ? 'is-req' : ''; ?>"><?php echo $p['required'] ? esc_html__( 'Required', $d ) : esc_html__( 'Optional', $d ); ?></span>
						<small><?php echo esc_html( $p['desc'] ); ?></small>
						<small class="k-err" hidden></small>
					</div>
					<span class="k-state"></span>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="k-actions">
			<button class="k-btn" data-go="prev"><?php esc_html_e( 'Back', $d ); ?></button>
			<span class="k-spacer"></span>
			<button class="k-btn" data-go="next" id="kinst-plugins-skip"><?php esc_html_e( 'Skip', $d ); ?></button>
			<button class="k-btn k-primary" id="kinst-plugins-btn"><?php esc_html_e( 'Install Plugins', $d ); ?></button>
		</div>
	</section>

	<!-- 4. Demo -->
	<section class="k-step" data-step="demo" hidden>
		<h1><?php esc_html_e( 'Choose a demo', $d ); ?></h1>
		<p class="k-lead"><?php esc_html_e( 'Import a ready-made design to start from. You can change everything later.', $d ); ?></p>

		<?php if ( ! $demos ) : ?>
			<p class="k-note k-warn"><?php esc_html_e( 'No demo was found.', $d ); ?></p>
		<?php else : ?>
			<?php
			$all_tags = [];
			foreach ( $demos as $demo ) {
				$all_tags = array_merge( $all_tags, $demo['tags'] );
			}
			$all_tags = array_values( array_unique( $all_tags ) );
			?>
			<?php if ( count( $demos ) > 3 && $all_tags ) : ?>
				<div class="k-chips" id="kinst-chips">
					<button type="button" class="is-on" data-tag=""><?php esc_html_e( 'All', $d ); ?></button>
					<?php foreach ( $all_tags as $tag ) : ?>
						<button type="button" data-tag="<?php echo esc_attr( $tag ); ?>"><?php echo esc_html( $tag ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="k-demos" id="kinst-demos">
				<?php foreach ( $demos as $demo ) : ?>
					<label class="k-demo" data-tags="<?php echo esc_attr( implode( ',', $demo['tags'] ) ); ?>"
					       data-home="<?php echo $demo['has_home'] ? '1' : '0'; ?>" data-footer="<?php echo $demo['has_footer'] ? '1' : '0'; ?>" data-pages="<?php echo $demo['has_pages'] ? '1' : '0'; ?>">
						<input type="radio" name="kinst-demo" value="<?php echo esc_attr( $demo['slug'] ); ?>">
						<span class="k-demo-img">
							<?php if ( $demo['image_url'] ) : ?>
								<img src="<?php echo esc_url( $demo['image_url'] ); ?>" alt="" loading="lazy" width="320" height="200">
							<?php else : ?>
								<?php echo $demo['svg']; // phpcs:ignore WordPress.Security.EscapeOutput -- generated and escaped in Kando_Demos::placeholder_svg() ?>
							<?php endif; ?>
							<em class="k-dir"><?php echo 'ltr' === $demo['direction'] ? 'LTR' : 'RTL'; ?></em>
						</span>
						<span class="k-demo-body">
							<strong><?php echo esc_html( $demo['name'] ); ?></strong>
							<?php if ( $demo['description'] ) : ?>
								<small><?php echo esc_html( $demo['description'] ); ?></small>
							<?php endif; ?>
							<?php if ( $demo['preview_url'] ) : ?>
								<a href="<?php echo esc_url( $demo['preview_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Live preview', $d ); ?></a>
							<?php endif; ?>
						</span>
					</label>
				<?php endforeach; ?>
			</div>

			<fieldset class="k-parts" id="kinst-parts" hidden>
				<legend><?php esc_html_e( 'What should be imported?', $d ); ?></legend>
				<label data-part="elementor"><input type="checkbox" value="elementor" checked><span><?php esc_html_e( 'Elementor templates (home page and footer)', $d ); ?></span></label>
				<label data-part="pages"><input type="checkbox" value="pages" checked><span><?php esc_html_e( 'Pages and main menu', $d ); ?></span></label>
				<label data-part="settings"><input type="checkbox" value="settings" checked><span><?php esc_html_e( 'Typography and basic settings', $d ); ?></span></label>
			</fieldset>

			<p class="k-note k-warn" id="kinst-demo-warn" hidden><?php esc_html_e( 'The demo adds new pages and menus. Existing content is not deleted, and items that already exist are skipped.', $d ); ?></p>

			<ul class="k-progress" id="kinst-import" hidden></ul>
			<p class="k-msg" id="kinst-import-msg" role="status"></p>
		<?php endif; ?>

		<div class="k-actions">
			<button class="k-btn" data-go="prev" id="kinst-demo-back"><?php esc_html_e( 'Back', $d ); ?></button>
			<span class="k-spacer"></span>
			<button class="k-btn" data-go="next" id="kinst-demo-skip"><?php esc_html_e( 'Skip', $d ); ?></button>
			<?php if ( $demos ) : ?>
				<button class="k-btn k-primary" id="kinst-import-btn" disabled><?php esc_html_e( 'Import', $d ); ?></button>
			<?php endif; ?>
			<button class="k-btn k-primary" data-go="next" id="kinst-demo-next" hidden><?php esc_html_e( 'Next', $d ); ?></button>
		</div>
	</section>

	<!-- 5. Cron jobs -->
	<section class="k-step" data-step="cron" hidden>
		<h1><?php esc_html_e( 'Set up cron jobs', $d ); ?></h1>
		<p class="k-lead"><?php esc_html_e( 'Cron jobs send orders to providers and update their status automatically. Your private links are ready below; add them in your hosting panel.', $d ); ?></p>

		<div class="k-toolbar">
			<div class="k-seg" id="kinst-mode" role="group">
				<button type="button" class="is-on" data-mode="cmd"><?php esc_html_e( 'wget command', $d ); ?></button>
				<button type="button" data-mode="url"><?php esc_html_e( 'URL only', $d ); ?></button>
			</div>
			<span class="k-spacer"></span>
			<button type="button" class="k-btn k-sm" id="kinst-cron-copyall"><?php esc_html_e( 'Copy all', $d ); ?></button>
			<button type="button" class="k-btn k-sm" id="kinst-cron-newkey"><?php esc_html_e( 'Generate New Cron Job Link', $d ); ?></button>
		</div>
		<p class="k-hint" id="kinst-mode-hint"><?php esc_html_e( 'Use the wget command in cPanel / DirectAdmin. Use "URL only" for Plesk or external services such as cron-job.org.', $d ); ?></p>

		<ul class="k-cron" id="kinst-cron" data-mode="cmd">
			<?php foreach ( $cron as $job ) : ?>
				<li data-type="<?php echo esc_attr( $job['type'] ); ?>" data-schedule="<?php echo esc_attr( $job['schedule'] ); ?>" data-cmd="<?php echo esc_attr( $job['command'] ); ?>" data-url="<?php echo esc_attr( $job['url'] ); ?>" data-label="<?php echo esc_attr( $job['label'] ); ?>">
					<div class="k-cron-head">
						<i class="k-dot" title=""></i>
						<strong><?php echo esc_html( $job['label'] ); ?></strong>
						<?php if ( $job['new'] ) : ?><span class="k-badge is-new"><?php esc_html_e( 'New', $d ); ?></span><?php endif; ?>
						<span class="k-badge"><?php echo esc_html( $job['interval'] ); ?></span>
					</div>
					<div class="k-copy"><small><?php esc_html_e( 'Schedule', $d ); ?></small><code dir="ltr"><?php echo esc_html( $job['schedule'] ); ?></code><button type="button" class="k-btn k-xs" data-copy="schedule"><?php esc_html_e( 'Copy', $d ); ?></button></div>
					<div class="k-copy"><small data-cmdlabel><?php esc_html_e( 'Command', $d ); ?></small><code dir="ltr" data-value><?php echo esc_html( $job['command'] ); ?></code><button type="button" class="k-btn k-xs" data-copy="value"><?php esc_html_e( 'Copy', $d ); ?></button></div>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="k-hint"><?php esc_html_e( 'Bulk status: use it only if all your providers support it (you can enable it in the cron settings). Otherwise use the normal status job.', $d ); ?></p>

		<div class="k-note" id="kinst-cron-status"><span class="k-spin"></span><span data-text><?php esc_html_e( 'Waiting for the first run...', $d ); ?></span></div>

		<div class="k-howto">
			<h2><?php esc_html_e( 'How to add them on your host', $d ); ?></h2>
			<div class="k-tabs" id="kinst-hosts" role="tablist">
				<button type="button" class="is-on" data-host="cpanel">cPanel</button>
				<button type="button" data-host="directadmin">DirectAdmin</button>
				<button type="button" data-host="plesk">Plesk</button>
				<button type="button" data-host="external">cron-job.org</button>
			</div>
			<div class="k-tabpane" data-host="cpanel">
				<ol>
					<li><?php esc_html_e( 'Log in to cPanel and open "Cron Jobs".', $d ); ?></li>
					<li><?php esc_html_e( 'Under "Add New Cron Job", type the five schedule parts (for example * * * * *) in Minute, Hour, Day, Month and Weekday.', $d ); ?></li>
					<li><?php esc_html_e( 'Paste the wget command in the "Command" field.', $d ); ?></li>
					<li><?php esc_html_e( 'Click "Add New Cron Job". Repeat for every item in the list.', $d ); ?></li>
				</ol>
			</div>
			<div class="k-tabpane" data-host="directadmin" hidden>
				<ol>
					<li><?php esc_html_e( 'Log in to DirectAdmin and open "Cron Jobs" (Advanced Features).', $d ); ?></li>
					<li><?php esc_html_e( 'Click "Create" and fill Minute, Hour, Day of month, Month and Day of week from the schedule.', $d ); ?></li>
					<li><?php esc_html_e( 'Paste the wget command in the "Command" field and save.', $d ); ?></li>
					<li><?php esc_html_e( 'Repeat for every item in the list.', $d ); ?></li>
				</ol>
			</div>
			<div class="k-tabpane" data-host="plesk" hidden>
				<ol>
					<li><?php esc_html_e( 'In Plesk open "Scheduled Tasks" of your domain.', $d ); ?></li>
					<li><?php esc_html_e( 'Click "Add Task", choose the type "Fetch a URL" and switch to "URL only" above.', $d ); ?></li>
					<li><?php esc_html_e( 'Paste the URL and set the run schedule in "Cron style" with the schedule value.', $d ); ?></li>
					<li><?php esc_html_e( 'Save and repeat for every item in the list.', $d ); ?></li>
				</ol>
			</div>
			<div class="k-tabpane" data-host="external" hidden>
				<ol>
					<li><?php esc_html_e( 'Use this when your host has no cron jobs or only allows long intervals. Create a free account on cron-job.org (or a similar service).', $d ); ?></li>
					<li><?php esc_html_e( 'Switch to "URL only" above, create a new cron job and paste the URL.', $d ); ?></li>
					<li><?php esc_html_e( 'Set the execution schedule to match the interval shown on the card, then save.', $d ); ?></li>
					<li><?php esc_html_e( 'Repeat for every item in the list.', $d ); ?></li>
				</ol>
			</div>
			<?php if ( $links['cronHelp'] ) : ?>
				<a class="k-btn k-sm" href="<?php echo esc_url( $links['cronHelp'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Watch the full tutorial', $d ); ?></a>
			<?php endif; ?>
		</div>

		<div class="k-actions">
			<button class="k-btn" data-go="prev"><?php esc_html_e( 'Back', $d ); ?></button>
			<span class="k-spacer"></span>
			<button class="k-btn" data-go="next"><?php esc_html_e( 'I will do it later from the settings', $d ); ?></button>
			<button class="k-btn k-primary" data-go="next"><?php esc_html_e( 'Next', $d ); ?></button>
		</div>
	</section>

	<!-- 6. Ready -->
	<section class="k-step" data-step="ready" hidden>
		<div class="k-done"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
		<h1 class="k-center"><?php esc_html_e( 'All done, enjoy!', $d ); ?></h1>
		<p class="k-lead k-center"><?php esc_html_e( 'Your theme is ready. Here is a summary and a few good places to continue.', $d ); ?></p>

		<ul class="k-summary" id="kinst-summary"></ul>

		<div class="k-cards">
			<a class="k-card" href="<?php echo esc_url( $links['settings'] ); ?>" data-needs-license hidden><strong><?php esc_html_e( 'Start Settings', $d ); ?></strong><small><?php esc_html_e( 'Payment, providers and theme options', $d ); ?></small></a>
			<a class="k-card" href="<?php echo esc_url( $links['docs'] ); ?>" target="_blank" rel="noopener"><strong><?php esc_html_e( 'Kandopanel Documentation', $d ); ?></strong><small><?php esc_html_e( 'Guides and tutorials', $d ); ?></small></a>
			<a class="k-card" href="<?php echo esc_url( $links['support'] ); ?>" target="_blank" rel="noopener"><strong><?php esc_html_e( 'Product Support', $d ); ?></strong><small><?php esc_html_e( 'Ask your questions', $d ); ?></small></a>
		</div>

		<div class="k-actions k-center">
			<a class="k-btn k-primary" id="kinst-finish" href="<?php echo esc_url( $links['site'] ); ?>"><?php esc_html_e( 'View Website', $d ); ?></a>
		</div>
	</section>
</main>

<script>window.KandoInst = <?php echo wp_json_encode( $config ); ?>;</script>
<script src="<?php echo esc_url( $base . 'installer.js?ver=' . rawurlencode( $ver ) ); ?>"></script>
</body>
</html>
