<?php
/**
 * KandoPanel reports - data engine.
 *
 * Instead of scanning the (huge) orders / payments tables every time a report is
 * opened, every calendar day is aggregated ONCE into two small summary tables:
 *
 *   samyar_report_daily  one row per day  (orders, sales, cost, profit, charges, new users)
 *   samyar_report_dim    one row per day + dimension + key
 *                        (status, hour, service, buyer, charger, payment ledger, currency)
 *
 * Reports then read at most a few hundred tiny, primary-key-indexed rows.
 *
 * Keeping the summary correct:
 *   - days are built on demand, oldest first, in small time-boxed chunks;
 *   - any order / payment changed since the last sync (update_at) marks its day dirty;
 *   - a nightly cron re-checks the last days and keeps filling old history;
 *   - everything runs under a DB lock so two requests never rebuild the same days.
 */

namespace kandopanel\reports;

defined('ABSPATH') || exit;

final class Engine
{
    public const SCHEMA = 1;
    /** Statuses that count as a sale (same list the old report used). */
    public const SALE = ['partial', 'inprogress', 'pending', 'completed', 'processing'];
    public const DIMS = ['status', 'cur', 'hour', 'service', 'ubuy', 'uchg', 'ledger'];

    private const STATE_OPTION = 'kando_report_state';

    private static $inst = null;

    public $t_daily;
    public $t_dim;
    public $t_orders;
    public $t_payments;

    private $state = null;
    private $lock_name = null;

    public static function instance(): self
    {
        if (self::$inst === null) {
            self::$inst = new self();
        }
        return self::$inst;
    }

    private function __construct()
    {
        global $wpdb;
        $this->t_daily = $wpdb->prefix . 'samyar_report_daily';
        $this->t_dim = $wpdb->prefix . 'samyar_report_dim';
        $this->t_orders = $wpdb->prefix . 'samyar_orders';
        $this->t_payments = $wpdb->prefix . 'samyar_payments';
    }

    /* ================================================================ */
    /*  State                                                             */
    /* ================================================================ */

    public function state(bool $fresh = false): array
    {
        if ($this->state === null || $fresh) {
            $s = get_option(self::STATE_OPTION, []);
            $this->state = is_array($s) ? $s : [];
        }
        return $this->state;
    }

    public function save_state(array $patch): void
    {
        $this->state = array_merge($this->state(), $patch);
        update_option(self::STATE_OPTION, $this->state, false);
    }

    /* ================================================================ */
    /*  Schema                                                            */
    /* ================================================================ */

    public function ensure_schema(): void
    {
        global $wpdb;
        if (($this->state()['schema'] ?? 0) >= self::SCHEMA) {
            return;
        }
        $cc = $wpdb->get_charset_collate();

        $wpdb->query("CREATE TABLE IF NOT EXISTS {$this->t_daily} (
            report_date DATE NOT NULL,
            o_cnt INT UNSIGNED NOT NULL DEFAULT 0,
            o_amount DECIMAL(20,4) NOT NULL DEFAULT 0,
            o_cost DECIMAL(20,4) NOT NULL DEFAULT 0,
            o_profit DECIMAL(20,4) NOT NULL DEFAULT 0,
            c_cnt INT UNSIGNED NOT NULL DEFAULT 0,
            c_amount DECIMAL(20,4) NOT NULL DEFAULT 0,
            new_users INT UNSIGNED NOT NULL DEFAULT 0,
            built_at DATETIME NOT NULL,
            PRIMARY KEY (report_date)
        ) ENGINE=InnoDB {$cc}");

        $wpdb->query("CREATE TABLE IF NOT EXISTS {$this->t_dim} (
            dim VARCHAR(12) NOT NULL,
            report_date DATE NOT NULL,
            dim_key VARCHAR(100) NOT NULL,
            cnt INT UNSIGNED NOT NULL DEFAULT 0,
            qty BIGINT UNSIGNED NOT NULL DEFAULT 0,
            amount DECIMAL(20,4) NOT NULL DEFAULT 0,
            cost DECIMAL(20,4) NOT NULL DEFAULT 0,
            profit DECIMAL(20,4) NOT NULL DEFAULT 0,
            PRIMARY KEY (dim, report_date, dim_key),
            KEY idx_key (dim, dim_key, report_date)
        ) ENGINE=InnoDB {$cc}");

        $st = $this->state();
        $this->save_state([
            'schema' => self::SCHEMA,
            // Everything changed from now on is picked up by the dirty-day detection.
            'wm' => $st['wm'] ?? $this->db_now(),
        ]);
    }

    public function tables_exist(): bool
    {
        global $wpdb;
        return (bool)$wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->t_daily));
    }

    /**
     * Indexes the report queries rely on. They are created once, from a background
     * job (an ALTER on a big table must not run inside a visitor's page load).
     * The same index names are used in databaseController, so nothing is duplicated.
     */
    public function ensure_indexes(): bool
    {
        global $wpdb;
        if (!empty($this->state()['idx_ok'])) {
            return true;
        }
        $want = [
            [$this->t_orders, 'idx_orders_main_order_id', '(main_order_id)'],
            [$this->t_orders, 'idx_orders_update_at', '(update_at)'],
            [$this->t_payments, 'idx_payments_created_at', '(created_at)'],
            [$this->t_payments, 'idx_payments_update_at', '(update_at)'],
        ];
        $all = true;
        $wpdb->suppress_errors(true);
        foreach ($want as [$table, $name, $cols]) {
            $exists = $wpdb->get_var($wpdb->prepare("SHOW INDEX FROM {$table} WHERE Key_name = %s", $name));
            if ($exists) {
                continue;
            }
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            $r = $wpdb->query("ALTER TABLE {$table} ADD INDEX {$name} {$cols}");
            if ($r === false) {
                $all = false;
            }
        }
        $wpdb->suppress_errors(false);
        if ($all) {
            $this->save_state(['idx_ok' => 1]);
        }
        return $all;
    }

    /* ================================================================ */
    /*  Locking                                                           */
    /* ================================================================ */

    private function lock(): bool
    {
        global $wpdb;
        if ($this->lock_name !== null) {
            return true;
        }
        $name = 'kando_rep_' . substr(md5((defined('DB_NAME') ? DB_NAME : '') . $wpdb->prefix), 0, 16);
        $wpdb->last_error = '';
        $r = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $name));
        if ((string)$r === '1') {
            $this->lock_name = $name;
            return true;
        }
        if ($r === null && $wpdb->last_error !== '') {
            // GET_LOCK is not supported by this server: run unlocked rather than never.
            $this->lock_name = '';
            return true;
        }
        return false;
    }

    private function unlock(): void
    {
        global $wpdb;
        if ($this->lock_name) {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $this->lock_name));
        }
        $this->lock_name = null;
    }

    public function db_now(): string
    {
        global $wpdb;
        return (string)$wpdb->get_var('SELECT NOW()');
    }

    /* ================================================================ */
    /*  Aggregation                                                       */
    /* ================================================================ */

    /**
     * Compute (without storing) every metric for the days $a..$b (inclusive, Y-m-d).
     *
     * @return array{days: array, dim: array}
     */
    private function compute(string $a, string $b): array
    {
        global $wpdb;
        $o = $this->t_orders;
        $p = $this->t_payments;
        $from = $a . ' 00:00:00';
        $to = Calendar::add_days($b, 1) . ' 00:00:00';

        // Package parents that have children are skipped (the children are counted instead).
        $pkg = "(o.service_type IS NULL OR o.service_type <> 'package' OR NOT EXISTS (SELECT 1 FROM {$o} ch WHERE ch.main_order_id = o.id))";
        $sale = "'" . implode("','", self::SALE) . "'";

        $days = [];
        for ($d = $a; $d <= $b; $d = Calendar::add_days($d, 1)) {
            $days[$d] = ['o_cnt' => 0, 'o_amount' => 0.0, 'o_cost' => 0.0, 'o_profit' => 0.0, 'c_cnt' => 0, 'c_amount' => 0.0, 'new_users' => 0];
        }
        $dim = [];
        $add = static function (string $dm, string $d, string $key, $cnt, $qty, $amount, $cost, $profit) use (&$dim) {
            $k = $dm . "\x1f" . $d . "\x1f" . $key;
            if (!isset($dim[$k])) {
                $dim[$k] = [$dm, $d, $key, 0, 0, 0.0, 0.0, 0.0];
            }
            $dim[$k][3] += (int)$cnt;
            $dim[$k][4] += (int)$qty;
            $dim[$k][5] += (float)$amount;
            $dim[$k][6] += (float)$cost;
            $dim[$k][7] += (float)$profit;
        };

        // 1) status / currency
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(o.created_at) AS d, o.status AS st, o.order_currency AS cur, COUNT(*) AS cnt,
                    SUM(o.charge) AS amount, SUM(o.formal_charge) AS cost, SUM(CAST(o.profit AS DECIMAL(20,4))) AS profit
             FROM {$o} o
             WHERE o.created_at >= %s AND o.created_at < %s AND {$pkg}
             GROUP BY d, st, cur",
            $from, $to
        ), ARRAY_A);
        foreach ((array)$rows as $r) {
            $d = $r['d'];
            if (!isset($days[$d])) {
                continue;
            }
            $st = ($r['st'] === null || $r['st'] === '') ? 'unknown' : $r['st'];
            $add('status', $d, $st, $r['cnt'], 0, $r['amount'], $r['cost'], $r['profit']);
            if (in_array($st, self::SALE, true)) {
                $days[$d]['o_cnt'] += (int)$r['cnt'];
                $days[$d]['o_amount'] += (float)$r['amount'];
                $days[$d]['o_cost'] += (float)$r['cost'];
                $days[$d]['o_profit'] += (float)$r['profit'];
                $add('cur', $d, (string)($r['cur'] ?: 'unknown'), $r['cnt'], 0, $r['amount'], $r['cost'], $r['profit']);
            }
        }

        // 2) hour of day
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(o.created_at) AS d, HOUR(o.created_at) AS h, COUNT(*) AS cnt,
                    SUM(o.charge) AS amount, SUM(CAST(o.profit AS DECIMAL(20,4))) AS profit
             FROM {$o} o
             WHERE o.created_at >= %s AND o.created_at < %s AND o.status IN ({$sale}) AND {$pkg}
             GROUP BY d, h",
            $from, $to
        ), ARRAY_A);
        foreach ((array)$rows as $r) {
            if (isset($days[$r['d']])) {
                $add('hour', $r['d'], (string)(int)$r['h'], $r['cnt'], 0, $r['amount'], 0, $r['profit']);
            }
        }

        // 3) services
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(o.created_at) AS d, COALESCE(o.service_id, 0) AS sid, COUNT(*) AS cnt, SUM(o.quantity) AS qty,
                    SUM(o.charge) AS amount, SUM(o.formal_charge) AS cost, SUM(CAST(o.profit AS DECIMAL(20,4))) AS profit
             FROM {$o} o
             WHERE o.created_at >= %s AND o.created_at < %s AND o.status IN ({$sale}) AND {$pkg}
             GROUP BY d, sid",
            $from, $to
        ), ARRAY_A);
        foreach ((array)$rows as $r) {
            if (isset($days[$r['d']])) {
                $add('service', $r['d'], (string)(int)$r['sid'], $r['cnt'], $r['qty'], $r['amount'], $r['cost'], $r['profit']);
            }
        }

        // 4) buyers
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(o.created_at) AS d, COALESCE(o.uid, 0) AS u, COUNT(*) AS cnt,
                    SUM(o.charge) AS amount, SUM(o.formal_charge) AS cost, SUM(CAST(o.profit AS DECIMAL(20,4))) AS profit
             FROM {$o} o
             WHERE o.created_at >= %s AND o.created_at < %s AND o.status IN ({$sale}) AND {$pkg}
             GROUP BY d, u",
            $from, $to
        ), ARRAY_A);
        foreach ((array)$rows as $r) {
            if (isset($days[$r['d']])) {
                $add('ubuy', $r['d'], (string)(int)$r['u'], $r['cnt'], 0, $r['amount'], $r['cost'], $r['profit']);
            }
        }

        // 5) payment ledger (every payment type / order type / gateway / status)
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(p.created_at) AS d, COALESCE(p.payment_type, '') AS t, COALESCE(p.order_type, '') AS ot,
                    COALESCE(p.gateway, '') AS gw, COALESCE(p.status, 0) AS st, COUNT(*) AS cnt, SUM(p.amount) AS amount
             FROM {$p} p
             WHERE p.created_at >= %s AND p.created_at < %s
             GROUP BY d, t, ot, gw, st",
            $from, $to
        ), ARRAY_A);
        foreach ((array)$rows as $r) {
            $d = $r['d'];
            if (!isset($days[$d])) {
                continue;
            }
            $add('ledger', $d, substr($r['t'] . '|' . $r['ot'] . '|' . $r['gw'] . '|' . (int)$r['st'], 0, 100), $r['cnt'], 0, $r['amount'], 0, 0);
            if ($r['t'] === 'add-credit' && (int)$r['st'] === 1) {
                $days[$d]['c_cnt'] += (int)$r['cnt'];
                $days[$d]['c_amount'] += (float)$r['amount'];
            }
        }

        // 6) users who charged their wallet (successful add-credit, same rule as the old report)
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(p.created_at) AS d, COALESCE(p.uid, 0) AS u, COUNT(*) AS cnt, SUM(p.amount) AS amount
             FROM {$p} p
             WHERE p.created_at >= %s AND p.created_at < %s AND p.payment_type = 'add-credit' AND p.status = 1
             GROUP BY d, u",
            $from, $to
        ), ARRAY_A);
        foreach ((array)$rows as $r) {
            if (isset($days[$r['d']])) {
                $add('uchg', $r['d'], (string)(int)$r['u'], $r['cnt'], 0, $r['amount'], 0, 0);
            }
        }

        // 7) new registrations (user_registered is stored in UTC by WordPress)
        $tz = Calendar::tz();
        $utc = new \DateTimeZone('UTC');
        $s = new \DateTimeImmutable($from, $tz);
        $e = new \DateTimeImmutable($to, $tz);
        $offset = $tz->getOffset($s);
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(DATE_ADD(user_registered, INTERVAL %d SECOND)) AS d, COUNT(*) AS cnt
             FROM {$wpdb->users}
             WHERE user_registered >= %s AND user_registered < %s
             GROUP BY d",
            $offset,
            $s->setTimezone($utc)->format('Y-m-d H:i:s'),
            $e->setTimezone($utc)->format('Y-m-d H:i:s')
        ), ARRAY_A);
        foreach ((array)$rows as $r) {
            if (isset($days[$r['d']])) {
                $days[$r['d']]['new_users'] = (int)$r['cnt'];
            }
        }

        return ['days' => $days, 'dim' => array_values($dim)];
    }

    private function dec($v): string
    {
        return number_format((float)$v, 4, '.', '');
    }

    /** Replace the stored rows of $a..$b with freshly computed data (atomic). */
    private function store(string $a, string $b, array $c): bool
    {
        global $wpdb;
        $in = "'" . implode("','", self::DIMS) . "'";
        $now = gmdate('Y-m-d H:i:s');

        $wpdb->query('START TRANSACTION');
        $ok = $wpdb->query($wpdb->prepare("DELETE FROM {$this->t_dim} WHERE dim IN ({$in}) AND report_date BETWEEN %s AND %s", $a, $b)) !== false;
        $ok = $ok && $wpdb->query($wpdb->prepare("DELETE FROM {$this->t_daily} WHERE report_date BETWEEN %s AND %s", $a, $b)) !== false;

        if ($ok) {
            foreach (array_chunk($c['days'], 150, true) as $part) {
                $ph = [];
                $args = [];
                foreach ($part as $d => $v) {
                    $ph[] = '(%s,%d,%s,%s,%s,%d,%s,%d,%s)';
                    array_push($args, $d, $v['o_cnt'], $this->dec($v['o_amount']), $this->dec($v['o_cost']), $this->dec($v['o_profit']),
                        $v['c_cnt'], $this->dec($v['c_amount']), $v['new_users'], $now);
                }
                $ok = $wpdb->query($wpdb->prepare(
                    "INSERT INTO {$this->t_daily} (report_date,o_cnt,o_amount,o_cost,o_profit,c_cnt,c_amount,new_users,built_at) VALUES " . implode(',', $ph),
                    $args
                )) !== false;
                if (!$ok) {
                    break;
                }
            }
        }
        if ($ok) {
            foreach (array_chunk($c['dim'], 300) as $part) {
                $ph = [];
                $args = [];
                foreach ($part as $r) {
                    $ph[] = '(%s,%s,%s,%d,%d,%s,%s,%s)';
                    array_push($args, $r[0], $r[1], $r[2], $r[3], max(0, $r[4]), $this->dec($r[5]), $this->dec($r[6]), $this->dec($r[7]));
                }
                $ok = $wpdb->query($wpdb->prepare(
                    "INSERT INTO {$this->t_dim} (dim,report_date,dim_key,cnt,qty,amount,cost,profit) VALUES " . implode(',', $ph),
                    $args
                )) !== false;
                if (!$ok) {
                    break;
                }
            }
        }
        $wpdb->query($ok ? 'COMMIT' : 'ROLLBACK');
        return $ok;
    }

    /** Recompute and store the days $a..$b. Callers keep the span small (see chunk size). */
    public function rebuild(string $a, string $b): bool
    {
        return $this->store($a, $b, $this->compute($a, $b));
    }

    /** Forget stored days so they are rebuilt on the next read (admin "rebuild" button). */
    public function invalidate(string $a, string $b): void
    {
        global $wpdb;
        $in = "'" . implode("','", self::DIMS) . "'";
        $wpdb->query($wpdb->prepare("DELETE FROM {$this->t_dim} WHERE dim IN ({$in}) AND report_date BETWEEN %s AND %s", $a, $b));
        $wpdb->query($wpdb->prepare("DELETE FROM {$this->t_daily} WHERE report_date BETWEEN %s AND %s", $a, $b));
    }

    /* ================================================================ */
    /*  Which days exist / are built                                      */
    /* ================================================================ */

    /** First day that has any order or payment (null when the store is empty). */
    public function first_date(bool $refresh = false): ?string
    {
        global $wpdb;
        $st = $this->state();
        if (!$refresh && !empty($st['first'])) {
            return $st['first'];
        }
        $x = $wpdb->get_var("SELECT DATE(MIN(created_at)) FROM {$this->t_orders} WHERE created_at >= '2000-01-01 00:00:00'");
        $y = $wpdb->get_var("SELECT DATE(MIN(created_at)) FROM {$this->t_payments} WHERE created_at >= '2000-01-01 00:00:00'");
        $min = null;
        foreach ([$x, $y, $st['first'] ?? null] as $v) {
            if ($v && ($min === null || $v < $min)) {
                $min = $v;
            }
        }
        if ($min !== null) {
            $this->save_state(['first' => $min]);
        }
        return $min;
    }

    /**
     * Make sure every day of $a..$b (limited to first_date..today) is built.
     * Works in time-boxed chunks; call again when ['ready' => false].
     *
     * @return array{ready: bool, missing: int, total: int}
     */
    public function ensure_built(string $a, string $b, float $budget = 6.0): array
    {
        global $wpdb;
        $today = Calendar::today();
        $first = $this->first_date();
        if ($first === null) {
            return ['ready' => true, 'missing' => 0, 'total' => 0];
        }
        $a = max($a, $first);
        $b = min($b, $today);
        if ($a > $b) {
            return ['ready' => true, 'missing' => 0, 'total' => 0];
        }

        $have = array_flip((array)$wpdb->get_col($wpdb->prepare(
            "SELECT report_date FROM {$this->t_daily} WHERE report_date BETWEEN %s AND %s", $a, $b
        )));
        $missing = [];
        for ($d = $a; $d <= $b; $d = Calendar::add_days($d, 1)) {
            if (!isset($have[$d])) {
                $missing[] = $d;
            }
        }
        $total = Calendar::diff_days($a, $b) + 1;
        if (!$missing) {
            return ['ready' => true, 'missing' => 0, 'total' => $total];
        }
        if (!$this->lock()) {
            return ['ready' => false, 'missing' => count($missing), 'total' => $total];
        }

        $started = microtime(true);
        $chunk = (int)($this->state()['chunk'] ?? 7);
        $chunk = max(1, min(31, $chunk));
        $left = $missing;
        try {
            while ($left) {
                // contiguous run starting at the oldest missing day, at most $chunk days
                $run_a = $left[0];
                $n = 1;
                while ($n < $chunk && isset($left[$n]) && $left[$n] === Calendar::add_days($left[$n - 1], 1)) {
                    $n++;
                }
                $run_b = $left[$n - 1];

                $t0 = microtime(true);
                $ok = $this->rebuild($run_a, $run_b);
                $dt = microtime(true) - $t0;
                if (!$ok) {
                    break;
                }
                $left = array_slice($left, $n);

                if ($dt > $budget / 3) {
                    $chunk = max(1, intdiv($chunk, 2));
                } elseif ($dt < $budget / 12) {
                    $chunk = min(31, $chunk * 2);
                }
                if (microtime(true) - $started >= $budget) {
                    break;
                }
            }
        } finally {
            $this->save_state(['chunk' => $chunk]);
            $this->unlock();
        }
        return ['ready' => !$left, 'missing' => count($left), 'total' => $total];
    }

    /* ================================================================ */
    /*  Keeping the summary fresh                                         */
    /* ================================================================ */

    /**
     * Rebuild today (new registrations, new orders) and every day whose orders or
     * payments were modified since the last sync. Cheap; throttled to once per 15 s.
     */
    public function sync(float $budget = 5.0, bool $force = false): void
    {
        $st = $this->state(true);
        if (!$force && (time() - (int)($st['last_sync'] ?? 0)) < 15) {
            return;
        }
        if (!$this->tables_exist() || $this->first_date() === null) {
            return;
        }
        if (!$this->lock()) {
            return;
        }
        $started = microtime(true);
        try {
            global $wpdb;
            $st = $this->state(true);
            $today = Calendar::today();
            $queue = (isset($st['queue']) && is_array($st['queue'])) ? $st['queue'] : [];

            // days between the last sync and today (midnight roll-over)
            $last = $st['last_date'] ?? null;
            $from_d = ($last && $last <= $today) ? max($last, Calendar::add_days($today, -7)) : Calendar::add_days($today, -1);
            for ($d = $from_d; $d <= $today; $d = Calendar::add_days($d, 1)) {
                $queue[$d] = 1;
            }

            // days with modified orders / payments
            $wm = $st['wm'] ?? null;
            $new_wm = null;
            if (!empty($st['idx_ok']) && $wm) {
                $new_wm = $this->db_now();
                $skew = abs(strtotime($new_wm . ' UTC') - strtotime(current_time('mysql') . ' UTC'));
                $since = gmdate('Y-m-d H:i:s', strtotime($wm . ' UTC') - 300 - $skew);
                $a = (array)$wpdb->get_col($wpdb->prepare("SELECT DISTINCT DATE(created_at) FROM {$this->t_orders} WHERE update_at >= %s", $since));
                $b = (array)$wpdb->get_col($wpdb->prepare("SELECT DISTINCT DATE(created_at) FROM {$this->t_payments} WHERE update_at >= %s", $since));
                foreach (array_merge($a, $b) as $d) {
                    if ($d && $d <= $today) {
                        $queue[$d] = 1;
                    }
                }
            }

            // process, oldest first, merging neighbours into runs
            ksort($queue);
            $chunk = max(1, min(31, (int)($st['chunk'] ?? 7)));
            $dates = array_keys($queue);
            $i = 0;
            $n = count($dates);
            while ($i < $n) {
                $run_a = $dates[$i];
                $run_b = $run_a;
                $j = $i;
                while ($j + 1 < $n && Calendar::diff_days($run_b, $dates[$j + 1]) <= 2 && Calendar::diff_days($run_a, $dates[$j + 1]) < $chunk) {
                    $j++;
                    $run_b = $dates[$j];
                }
                if (microtime(true) - $started >= $budget && $run_b < $today) {
                    break; // keep the rest queued for the next sync
                }
                if (!$this->rebuild($run_a, $run_b)) {
                    break;
                }
                for ($k = $i; $k <= $j; $k++) {
                    unset($queue[$dates[$k]]);
                }
                $i = $j + 1;
            }
            if (count($queue) > 2000) {
                $queue = array_slice($queue, -2000, null, true);
            }

            $patch = ['queue' => $queue, 'last_sync' => time(), 'last_date' => $today];
            if ($new_wm !== null) {
                $patch['wm'] = $new_wm;
            }
            $this->save_state($patch);
        } finally {
            $this->unlock();
        }
    }

    /** Nightly safety net: re-check the last days (catches deleted rows) and refresh history start. */
    public function nightly(float $budget = 25.0): void
    {
        $this->ensure_schema();
        $this->ensure_indexes();
        $this->first_date(true);
        $today = Calendar::today();
        $this->sync($budget, true);
        if ($this->lock()) {
            try {
                $this->rebuild(Calendar::add_days($today, -3), $today);
            } finally {
                $this->unlock();
            }
        }
        $first = $this->first_date();
        if ($first !== null) {
            $this->ensure_built($first, $today, max(1.0, $budget / 2));
        }
    }

    /** One background step of the history import. @return bool true when finished */
    public function backfill_step(float $budget = 4.0): bool
    {
        $this->ensure_schema();
        if (!$this->ensure_indexes()) {
            // Without the indexes the import could hammer the server: do nothing, try again later.
            return false;
        }
        $first = $this->first_date(true);
        if ($first === null) {
            $this->save_state(['done' => 1]);
            return true;
        }
        $r = $this->ensure_built($first, Calendar::today(), $budget);
        if ($r['ready']) {
            $this->save_state(['done' => 1]);
            return true;
        }
        return false;
    }

    public function history_done(): bool
    {
        return !empty($this->state()['done']);
    }
}
