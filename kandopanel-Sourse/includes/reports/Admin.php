<?php
namespace kandopanel\reports;

defined('ABSPATH') || exit;

/**
 * Admin glue: page shell, assets, ajax endpoints and background jobs of the new reports.
 */
class Admin
{
    const PAGES = ['kando-reports', 'kando-users-reports'];
    const CAP = 'manage_options';
    const TICK = 'kando_report_backfill_tick';
    const NIGHT = 'kando_report_nightly';

    private static $booted = false;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('wp_ajax_kando_report_data', [__CLASS__, 'ajax_data']);
        add_action('wp_ajax_kando_report_goal', [__CLASS__, 'ajax_goal']);
        add_action('wp_ajax_kando_report_rebuild', [__CLASS__, 'ajax_rebuild']);
        add_action(self::TICK, [__CLASS__, 'tick']);
        add_action(self::NIGHT, [__CLASS__, 'night']);
        add_action('init', [__CLASS__, 'schedule']);
    }

    /* ---------------------------------------------------------------- */

    private static function on_page(): bool
    {
        return is_admin() && isset($_GET['page']) && in_array((string)$_GET['page'], self::PAGES, true);
    }

    private static function base_url(): string
    {
        $dir = wp_normalize_path(dirname(__DIR__, 2));
        $root = wp_normalize_path(get_theme_root());
        return untrailingslashit(str_replace($root, get_theme_root_uri(), $dir));
    }

    /** Called by the (replaced) report page template. */
    public static function render(): void
    {
        if (!current_user_can(self::CAP)) {
            wp_die(esc_html__('Access denied', 'default'));
        }
        echo '<div class="wrap kr-wrap"><div id="kr-app" class="kr-root"><div class="kr-loading">…</div></div></div>';
    }

    public static function assets(): void
    {
        if (!self::on_page() || !current_user_can(self::CAP)) {
            return;
        }
        $dir = dirname(__DIR__, 2) . '/assets/reports/';
        $url = self::base_url() . '/assets/reports/';
        $v = @filemtime($dir . 'reports.js') ?: '1';
        // دیت‌پیکر خود قالب (کامپوننت <samyar-datepicker>) با همان handle قالب
        $deps = [];
        if (defined('SAMYAR_DIR_PLUGINS')) {
            wp_enqueue_script('persian-date', SAMYAR_DIR_PLUGINS . '/datepicker/js/samyar-datepicker.min.js', [], 1, true);
            $deps[] = 'persian-date';
        }
        // اسم handle ها با قبلی فرق دارد چون قالب هنوز 'kando-reports' قدیمی را لود می‌کند
        wp_enqueue_style('kando-reports-v2', $url . 'reports.css', [], $v);
        wp_enqueue_script('kando-reports-v2', $url . 'reports.js', $deps, $v, true);
        $init = [];
        foreach (['tab', 'preset', 'y', 'm', 'from', 'to', 'cmp'] as $k) {
            if (isset($_GET['r_' . $k])) {
                $init[$k] = sanitize_text_field(wp_unslash($_GET['r_' . $k]));
            }
        }
        if (!isset($init['tab']) && isset($_GET['page']) && $_GET['page'] === 'kando-users-reports') {
            $init['tab'] = 'charges'; // the old "user charges" page now opens the charges tab
        }
        wp_localize_script('kando-reports-v2', 'KandoReports', [
            'ajax' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('kando_reports'),
            'i18n' => Strings::all(),
            'jalali' => Calendar::is_jalali(),
            'init' => $init,
        ]);
    }

    /* ---------------------------------------------------------------- */

    private static function guard(): void
    {
        if (!current_user_can(self::CAP) || !check_ajax_referer('kando_reports', 'nonce', false)) {
            wp_send_json_error(['message' => Strings::t('error')], 403);
        }
    }

    private static function req(): array
    {
        $o = [];
        foreach (['tab', 'preset', 'y', 'm', 'from', 'to', 'cmp'] as $k) {
            if (isset($_POST[$k])) {
                $o[$k] = sanitize_text_field(wp_unslash($_POST[$k]));
            }
        }
        return $o;
    }

    public static function ajax_data(): void
    {
        self::guard();
        @set_time_limit(30);
        try {
            $out = Report::build(self::req());
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => Strings::t('error')]);
        }
        if (!Engine::instance()->history_done()) {
            self::schedule_tick(5);
        }
        wp_send_json_success($out);
    }

    public static function ajax_goal(): void
    {
        self::guard();
        $s = isset($_POST['sales']) ? max(0, (float)$_POST['sales']) : 0;
        $p = isset($_POST['profit']) ? max(0, (float)$_POST['profit']) : 0;
        update_option('kando_report_goal', ['sales' => $s, 'profit' => $p], false);
        wp_send_json_success(['sales' => $s, 'profit' => $p]);
    }

    public static function ajax_rebuild(): void
    {
        self::guard();
        $r = Range::resolve(self::req());
        if (!empty($r['through'])) {
            Engine::instance()->invalidate($r['a'], $r['through']);
        }
        delete_transient('kando_report_wallet');
        wp_send_json_success(true);
    }

    /* ---------------------------------------------------------------- */
    /*  Background work                                                  */
    /* ---------------------------------------------------------------- */

    public static function schedule(): void
    {
        if (!wp_next_scheduled(self::NIGHT)) {
            wp_schedule_event(strtotime('tomorrow 03:10', time()), 'daily', self::NIGHT);
        }
    }

    private static function schedule_tick(int $delay = 60): void
    {
        if (!wp_next_scheduled(self::TICK)) {
            wp_schedule_single_event(time() + $delay, self::TICK);
        }
    }

    /** One small step of the history import, then chain the next one until it is finished. */
    public static function tick(): void
    {
        $e = Engine::instance();
        if ($e->history_done()) {
            return;
        }
        $done = $e->backfill_step(8.0);
        if (!$done) {
            self::schedule_tick(60);
        }
    }

    public static function night(): void
    {
        Engine::instance()->nightly();
    }
}
