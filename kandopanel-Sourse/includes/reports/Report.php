<?php
/**
 * Read side of the reports: turns the summary tables into the JSON the page draws.
 * Every query here touches only the tiny summary tables (primary-key range scans).
 */

namespace kandopanel\reports;

defined('ABSPATH') || exit;

final class Report
{
    public const TABS = ['overview', 'sales', 'charges', 'services', 'users'];
    private const BAD_STATUSES = ['canceled', 'refunded', 'error', 'fail'];

    /* ================================================================ */
    /*  Entry point                                                       */
    /* ================================================================ */

    public static function build(array $req): array
    {
        $tab = in_array($req['tab'] ?? '', self::TABS, true) ? $req['tab'] : 'overview';
        $e = Engine::instance();
        $e->ensure_schema();
        $e->sync();

        $r = Range::resolve($req);
        $cmp = $r['cmp'];
        $prev = $r['prev'];

        // Make sure every day we are about to read is built (time-boxed).
        $need = [];
        if ($r['through'] !== null) {
            $need[] = [$r['a'], $r['through']];
        }
        if ($cmp) {
            $need[] = [$cmp['a'], $cmp['through']];
        }
        if ($tab === 'users' && $prev) {
            $need[] = [$prev['a'], $prev['through']];
        }
        $missing = 0;
        $total = 0;
        $deadline = microtime(true) + 8.0;
        foreach ($need as [$na, $nb]) {
            $left = max(1.0, $deadline - microtime(true));
            $x = $e->ensure_built($na, $nb, $left);
            $missing += $x['missing'];
            $total += $x['total'];
        }

        $out = [
            'ok' => true,
            'tab' => $tab,
            'meta' => self::meta($r, $e),
        ];
        if ($missing > 0) {
            $out['pending'] = ['missing' => $missing, 'total' => $total];
            return $out;
        }

        $a = $r['a'];
        $t = $r['through'];
        $kpi_cur = self::kpis($a, $t);
        $kpi_prev = $cmp ? self::kpis($cmp['a'], $cmp['through']) : null;
        $out['kpi'] = ['cur' => $kpi_cur, 'prev' => $kpi_prev, 'delta' => $kpi_prev ? self::deltas($kpi_cur, $kpi_prev) : null];

        $series = self::series($a, $t, $r['gran']);
        if ($cmp) {
            $series['prev'] = self::series($cmp['a'], $cmp['through'], $r['gran'], true);
        }
        $out['series'] = $series;

        switch ($tab) {
            case 'overview':
                $out['status'] = self::status($a, $t);
                $out['best'] = self::best_days($a, $t);
                $out['goal'] = self::goal();
                $out['wallet'] = self::wallet();
                $out['top_services'] = self::decorate_services(self::top('service', $a, $t, 'amount', 5));
                $out['top_buyers'] = self::decorate_users(self::top('ubuy', $a, $t, 'amount', 5, true));
                $out['alerts'] = self::alerts($r, $out);
                break;

            case 'sales':
                $out['status'] = self::status($a, $t);
                $out['best'] = self::best_days($a, $t);
                $out['heat'] = self::heatmap($a, $t);
                $out['goal'] = self::goal();
                break;

            case 'charges':
                $out['ledger'] = self::ledger_rows($a, $t);
                $out['gateways'] = self::gateways($a, $t);
                $out['top_chargers'] = self::decorate_users(self::top('uchg', $a, $t, 'amount', 15, true));
                $out['wallet'] = self::wallet();
                break;

            case 'services':
                $out['by_amount'] = self::decorate_services(self::top('service', $a, $t, 'amount', 15));
                $out['by_profit'] = self::decorate_services(self::top('service', $a, $t, 'profit', 15));
                $out['by_qty'] = self::decorate_services(self::top('service', $a, $t, 'qty', 15));
                $out['losers'] = self::decorate_services(self::top('service', $a, $t, 'profit', 15, false, true));
                $out['categories'] = self::categories($a, $t);
                break;

            case 'users':
                $out['top_buyers'] = self::decorate_users(self::top('ubuy', $a, $t, 'amount', 15, true));
                $out['top_chargers'] = self::decorate_users(self::top('uchg', $a, $t, 'amount', 15, true));
                $out['loyalty'] = self::loyalty($r);
                break;
        }
        return $out;
    }

    /* ================================================================ */
    /*  Meta                                                              */
    /* ================================================================ */

    private static function meta(array $r, Engine $e): array
    {
        $start = Calendar::week_start();
        $years = [];
        [$ty] = Calendar::parts(Calendar::today());
        $first = $e->first_date();
        $fy = $first ? Calendar::parts($first)[0] : $ty;
        $jal = Calendar::is_jalali();
        for ($y = $ty; $y >= min($fy, $ty); $y--) {
            $years[] = ['y' => $y, 'leap' => $jal ? Calendar::is_leap_j($y) : false];
        }
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[] = Calendar::month_name($m);
        }
        return [
            'jalali' => $jal,
            'rtl' => function_exists('is_rtl') ? (bool)is_rtl() : $jal,
            'today' => Calendar::today(),
            'first' => $first,
            'years' => $years,
            'months' => $months,
            'week_start' => $start,
            'currency' => self::currency(),
            'history_done' => $e->history_done(),
            'range' => [
                'preset' => $r['preset'], 'kind' => $r['kind'], 'y' => $r['y'], 'm' => $r['m'],
                'a' => $r['a'], 'b' => $r['b'], 'through' => $r['through'], 'days' => $r['days'],
                'gran' => $r['gran'], 'label' => $r['label'],
                'a_in' => Calendar::full_label($r['a']), 'b_in' => Calendar::full_label($r['b']),
            ],
            'compare' => $r['cmp'] ? ['mode' => $r['cmp_mode']] + $r['cmp'] : null,
            'cmp_mode' => $r['cmp_mode'],
        ];
    }

    private static function currency(): array
    {
        $code = (string)get_option('site_currency', 'IRT');
        $data = [];
        if (class_exists('\kandopanel\currencyController')) {
            $data = (array)\kandopanel\currencyController::getInstance()->getCurrencyByCode($code);
        }
        return [
            'code' => $code,
            'symbol' => (string)($data['symbol'] ?? ($code === 'IRT' ? 'تومان' : $code)),
            'pos' => (string)($data['currency_pos'] ?? 'right_space'),
            'thou' => (string)($data['price_thousand_sep'] ?? ','),
            'dsep' => (string)($data['price_decimal_sep'] ?? '.'),
            'dec' => (int)($data['decimal_place'] ?? ($code === 'IRT' ? 0 : 2)),
        ];
    }

    /* ================================================================ */
    /*  Low-level readers                                                 */
    /* ================================================================ */

    private static function db(): \wpdb
    {
        global $wpdb;
        return $wpdb;
    }

    /** @return array<string,array> date => row, every day from $a to $t present (zero-filled) */
    private static function daily_rows(string $a, ?string $t): array
    {
        $rows = [];
        if ($t === null || $a > $t) {
            return $rows;
        }
        $e = Engine::instance();
        $w = self::db();
        $found = [];
        foreach ((array)$w->get_results($w->prepare(
            "SELECT report_date, o_cnt, o_amount, o_cost, o_profit, c_cnt, c_amount, new_users FROM {$e->t_daily} WHERE report_date BETWEEN %s AND %s",
            $a, $t
        ), ARRAY_A) as $r) {
            $found[$r['report_date']] = $r;
        }
        for ($d = $a; $d <= $t; $d = Calendar::add_days($d, 1)) {
            $rows[$d] = $found[$d] ?? ['report_date' => $d, 'o_cnt' => 0, 'o_amount' => 0, 'o_cost' => 0, 'o_profit' => 0, 'c_cnt' => 0, 'c_amount' => 0, 'new_users' => 0];
        }
        return $rows;
    }

    private static function distinct_keys(string $dim, string $a, string $t): int
    {
        $e = Engine::instance();
        $w = self::db();
        return (int)$w->get_var($w->prepare(
            "SELECT COUNT(DISTINCT dim_key) FROM {$e->t_dim} WHERE dim = %s AND dim_key <> '0' AND report_date BETWEEN %s AND %s",
            $dim, $a, $t
        ));
    }

    /** @return array<string,array{cnt:int,amount:float}> parsed ledger keys */
    public static function ledger_rows(string $a, ?string $t): array
    {
        if ($t === null) {
            return [];
        }
        $e = Engine::instance();
        $w = self::db();
        $out = [];
        foreach ((array)$w->get_results($w->prepare(
            "SELECT dim_key, SUM(cnt) AS cnt, SUM(amount) AS amount FROM {$e->t_dim}
             WHERE dim = 'ledger' AND report_date BETWEEN %s AND %s GROUP BY dim_key ORDER BY cnt DESC",
            $a, $t
        ), ARRAY_A) as $r) {
            $p = explode('|', $r['dim_key']);
            $out[] = [
                'type' => $p[0] ?? '', 'order_type' => $p[1] ?? '', 'gateway' => $p[2] ?? '', 'status' => (int)($p[3] ?? 0),
                'cnt' => (int)$r['cnt'], 'amount' => (float)$r['amount'],
            ];
        }
        return $out;
    }

    /* ================================================================ */
    /*  KPIs                                                              */
    /* ================================================================ */

    public static function kpis(string $a, ?string $t): array
    {
        $z = ['orders' => 0, 'amount' => 0.0, 'cost' => 0.0, 'profit' => 0.0, 'margin' => null, 'avg' => null,
            'charges' => 0.0, 'charge_cnt' => 0, 'charge_avg' => null, 'new_users' => 0, 'buyers' => 0, 'chargers' => 0,
            'wallet_spent' => 0.0, 'wallet_refund' => 0.0, 'wallet_gift' => 0.0, 'pending_cnt' => 0, 'pending_amount' => 0.0,
            'fail_cnt' => 0, 'charge_success' => null, 'days' => 0];
        if ($t === null || $a > $t) {
            return $z;
        }
        $e = Engine::instance();
        $w = self::db();
        $r = $w->get_row($w->prepare(
            "SELECT COUNT(*) AS days, SUM(o_cnt) AS oc, SUM(o_amount) AS oa, SUM(o_cost) AS ocost, SUM(o_profit) AS op,
                    SUM(c_cnt) AS cc, SUM(c_amount) AS ca, SUM(new_users) AS nu
             FROM {$e->t_daily} WHERE report_date BETWEEN %s AND %s",
            $a, $t
        ), ARRAY_A);
        $z['days'] = Calendar::diff_days($a, $t) + 1;
        $z['orders'] = (int)$r['oc'];
        $z['amount'] = (float)$r['oa'];
        $z['cost'] = (float)$r['ocost'];
        $z['profit'] = (float)$r['op'];
        $z['charge_cnt'] = (int)$r['cc'];
        $z['charges'] = (float)$r['ca'];
        $z['new_users'] = (int)$r['nu'];
        $z['margin'] = $z['amount'] > 0 ? $z['profit'] / $z['amount'] * 100 : null;
        $z['avg'] = $z['orders'] > 0 ? $z['amount'] / $z['orders'] : null;
        $z['charge_avg'] = $z['charge_cnt'] > 0 ? $z['charges'] / $z['charge_cnt'] : null;
        $z['buyers'] = self::distinct_keys('ubuy', $a, $t);
        $z['chargers'] = self::distinct_keys('uchg', $a, $t);

        $ok_cnt = 0;
        foreach (self::ledger_rows($a, $t) as $l) {
            if ($l['type'] === 'decrease-credit' && $l['status'] === 1) {
                $z['wallet_spent'] += $l['amount'];
            } elseif ($l['type'] === 'refund' && $l['status'] === 1) {
                $z['wallet_refund'] += $l['amount'];
            } elseif (in_array($l['type'], ['increase-credit', 'bonus', 'coupon'], true) && $l['status'] === 1
                && !in_array($l['order_type'], ['card-to-card-approve', 'refund-rejected'], true)) {
                // manual / bonus credit. Mirrors of other rows (card-to-card approval, rejected refund) are excluded.
                $z['wallet_gift'] += $l['amount'];
            } elseif ($l['type'] === 'add-credit') {
                if ($l['status'] === 1) {
                    $ok_cnt += $l['cnt'];
                } elseif ($l['status'] === 2) {
                    $z['pending_cnt'] += $l['cnt'];
                    $z['pending_amount'] += $l['amount'];
                } else {
                    $z['fail_cnt'] += $l['cnt'];
                }
            }
        }
        $den = $ok_cnt + $z['fail_cnt'];
        $z['charge_success'] = $den > 0 ? $ok_cnt / $den * 100 : null;
        return $z;
    }

    private static function deltas(array $cur, array $prev): array
    {
        $o = [];
        foreach (['orders', 'amount', 'cost', 'profit', 'avg', 'charges', 'charge_cnt', 'charge_avg', 'new_users', 'buyers', 'chargers', 'wallet_spent', 'wallet_refund', 'wallet_gift'] as $k) {
            $p = $prev[$k];
            $c = $cur[$k];
            $o[$k] = (is_numeric($p) && (float)$p != 0.0 && is_numeric($c)) ? ($c - $p) / abs($p) * 100 : null;
        }
        // margin and success rate change in percentage points
        foreach (['margin', 'charge_success'] as $k) {
            $o[$k] = (is_numeric($cur[$k]) && is_numeric($prev[$k])) ? $cur[$k] - $prev[$k] : null;
        }
        return $o;
    }

    /* ================================================================ */
    /*  Time series                                                       */
    /* ================================================================ */

    private static function series(string $a, ?string $t, string $gran, bool $compact = false): array
    {
        $s = ['labels' => [], 'titles' => [], 'from' => [], 'to' => [], 'orders' => [], 'amount' => [], 'cost' => [], 'profit' => [],
            'charges' => [], 'charge_cnt' => [], 'new_users' => []];
        $rows = self::daily_rows($a, $t);
        if (!$rows) {
            return $s;
        }
        $jal = Calendar::is_jalali();
        $ws = Calendar::week_start();
        [$ya] = Calendar::parts($a);
        [$yb] = Calendar::parts($t);
        $multi_year = $ya !== $yb;

        $idx = -1;
        $cur_key = null;
        foreach ($rows as $d => $r) {
            if ($gran === 'day') {
                $key = $d;
            } elseif ($gran === 'week') {
                $key = Calendar::add_days($d, -((Calendar::weekday($d) - $ws + 7) % 7));
            } else {
                [$py, $pm] = Calendar::parts($d);
                $key = $py . '-' . $pm;
            }
            if ($key !== $cur_key) {
                $cur_key = $key;
                $idx++;
                foreach (['orders', 'amount', 'cost', 'profit', 'charges', 'charge_cnt', 'new_users'] as $f) {
                    $s[$f][$idx] = 0;
                }
                $s['from'][$idx] = $d;
                $s['to'][$idx] = $d;
                if ($gran === 'day') {
                    $s['labels'][$idx] = Calendar::day_label($d);
                    $s['titles'][$idx] = Calendar::weekday_name(Calendar::weekday($d)) . ' ' . Calendar::full_label($d);
                } elseif ($gran === 'week') {
                    $s['labels'][$idx] = Calendar::day_label(max($d, $a));
                    $s['titles'][$idx] = '';
                } else {
                    [$py, $pm] = Calendar::parts($d);
                    $s['labels'][$idx] = Calendar::month_name($pm, !$jal && false) . ($multi_year ? ' ' . $py : '');
                    $s['titles'][$idx] = Calendar::month_label($py, $pm);
                }
            }
            $s['to'][$idx] = $d;
            $s['orders'][$idx] += (int)$r['o_cnt'];
            $s['amount'][$idx] += (float)$r['o_amount'];
            $s['cost'][$idx] += (float)$r['o_cost'];
            $s['profit'][$idx] += (float)$r['o_profit'];
            $s['charges'][$idx] += (float)$r['c_amount'];
            $s['charge_cnt'][$idx] += (int)$r['c_cnt'];
            $s['new_users'][$idx] += (int)$r['new_users'];
        }
        if ($gran === 'week') {
            foreach ($s['from'] as $i => $f) {
                $s['titles'][$i] = Calendar::full_label($f) . ' – ' . Calendar::full_label($s['to'][$i]);
            }
        }
        foreach (['amount', 'cost', 'profit', 'charges'] as $f) {
            foreach ($s[$f] as $i => $v) {
                $s[$f][$i] = round($v, 4);
            }
        }
        return $s;
    }

    private static function best_days(string $a, ?string $t): array
    {
        $best = null;
        $worst = null;
        foreach (self::daily_rows($a, $t) as $d => $r) {
            if ((int)$r['o_cnt'] === 0) {
                continue;
            }
            $v = (float)$r['o_amount'];
            if ($best === null || $v > $best['amount']) {
                $best = ['date' => $d, 'label' => Calendar::weekday_name(Calendar::weekday($d)) . ' ' . Calendar::full_label($d), 'amount' => $v, 'orders' => (int)$r['o_cnt']];
            }
            if ($worst === null || $v < $worst['amount']) {
                $worst = ['date' => $d, 'label' => Calendar::weekday_name(Calendar::weekday($d)) . ' ' . Calendar::full_label($d), 'amount' => $v, 'orders' => (int)$r['o_cnt']];
            }
        }
        return ['best' => $best, 'worst' => $worst];
    }

    /* ================================================================ */
    /*  Dimensions                                                        */
    /* ================================================================ */

    private static function status(string $a, ?string $t): array
    {
        if ($t === null) {
            return [];
        }
        $e = Engine::instance();
        $w = self::db();
        $out = [];
        foreach ((array)$w->get_results($w->prepare(
            "SELECT dim_key AS k, SUM(cnt) AS cnt, SUM(amount) AS amount FROM {$e->t_dim}
             WHERE dim = 'status' AND report_date BETWEEN %s AND %s GROUP BY dim_key ORDER BY cnt DESC",
            $a, $t
        ), ARRAY_A) as $r) {
            $out[] = ['k' => $r['k'], 'cnt' => (int)$r['cnt'], 'amount' => (float)$r['amount'], 'sale' => in_array($r['k'], Engine::SALE, true)];
        }
        return $out;
    }

    /** @return array<int,array> rows: k, cnt, qty, amount, cost, profit */
    private static function top(string $dim, string $a, ?string $t, string $order, int $limit, bool $skip_zero_key = false, bool $losers = false): array
    {
        if ($t === null) {
            return [];
        }
        $order = in_array($order, ['amount', 'profit', 'cnt', 'qty'], true) ? $order : 'amount';
        $e = Engine::instance();
        $w = self::db();
        $extra = $skip_zero_key ? "AND dim_key <> '0'" : '';
        $having = $losers ? 'HAVING SUM(profit) < 0' : '';
        $dir = $losers ? 'ASC' : 'DESC';
        $col = $losers ? 'profit' : $order;
        $rows = (array)$w->get_results($w->prepare(
            "SELECT dim_key AS k, SUM(cnt) AS cnt, SUM(qty) AS qty, SUM(amount) AS amount, SUM(cost) AS cost, SUM(profit) AS profit
             FROM {$e->t_dim} WHERE dim = %s AND report_date BETWEEN %s AND %s {$extra}
             GROUP BY dim_key {$having} ORDER BY SUM({$col}) {$dir}, dim_key LIMIT %d",
            $dim, $a, $t, $limit
        ), ARRAY_A);
        foreach ($rows as &$r) {
            $r = ['k' => $r['k'], 'cnt' => (int)$r['cnt'], 'qty' => (int)$r['qty'], 'amount' => (float)$r['amount'], 'cost' => (float)$r['cost'], 'profit' => (float)$r['profit']];
        }
        return $rows;
    }

    private static function heatmap(string $a, ?string $t): array
    {
        $ws = Calendar::week_start();
        $order = [];
        for ($i = 0; $i < 7; $i++) {
            $order[] = ($ws + $i) % 7;
        }
        $names = array_map(static function ($w) {
            return Calendar::weekday_name($w);
        }, $order);
        $cnt = array_fill(0, 7, array_fill(0, 24, 0));
        $amt = array_fill(0, 7, array_fill(0, 24, 0.0));
        if ($t !== null) {
            $e = Engine::instance();
            $db = self::db();
            $pos = array_flip($order);
            foreach ((array)$db->get_results($db->prepare(
                "SELECT DAYOFWEEK(report_date) AS dw, dim_key AS hk, SUM(cnt) AS c, SUM(amount) AS a FROM {$e->t_dim}
                 WHERE dim = 'hour' AND report_date BETWEEN %s AND %s GROUP BY dw, hk",
                $a, $t
            ), ARRAY_A) as $r) {
                $w = ((int)$r['dw'] - 1) % 7; // MySQL: 1 = Sunday
                $h = (int)$r['hk'];
                if (isset($pos[$w]) && $h >= 0 && $h < 24) {
                    $cnt[$pos[$w]][$h] += (int)$r['c'];
                    $amt[$pos[$w]][$h] += (float)$r['a'];
                }
            }
        }
        return ['rows' => $names, 'cnt' => $cnt, 'amount' => $amt];
    }

    private static function gateways(string $a, ?string $t): array
    {
        $g = [];
        foreach (self::ledger_rows($a, $t) as $l) {
            if ($l['type'] === 'add-credit' && $l['status'] === 1) {
                $k = $l['gateway'] ?: 'unknown';
                $g[$k] = ($g[$k] ?? ['k' => $k, 'cnt' => 0, 'amount' => 0.0]);
                $g[$k]['cnt'] += $l['cnt'];
                $g[$k]['amount'] += $l['amount'];
            }
        }
        usort($g, static function ($x, $y) {
            return $y['amount'] <=> $x['amount'];
        });
        return array_values($g);
    }

    /* ================================================================ */
    /*  Names for services and users                                      */
    /* ================================================================ */

    private static function decorate_services(array $rows): array
    {
        if (!$rows) {
            return $rows;
        }
        $info = self::services_info(array_column($rows, 'k'));
        foreach ($rows as &$r) {
            $i = $info[(int)$r['k']] ?? null;
            $r['name'] = $i ? $i['name'] : '';
            $r['category'] = $i ? $i['cat'] : '';
            $r['id'] = (int)$r['k'];
        }
        return $rows;
    }

    /** @return array<int,array{name:string,cat:string,cate_id:int}> */
    private static function services_info(array $ids): array
    {
        $w = self::db();
        $out = [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        foreach (array_chunk($ids, 400) as $part) {
            $in = implode(',', $part);
            foreach ((array)$w->get_results(
                "SELECT s.id, s.name, s.cate_id, c.name AS cat FROM {$w->prefix}samyar_services s
                 LEFT JOIN {$w->prefix}samyar_categories c ON c.id = s.cate_id WHERE s.id IN ({$in})",
                ARRAY_A
            ) as $r) {
                $out[(int)$r['id']] = ['name' => (string)$r['name'], 'cat' => (string)$r['cat'], 'cate_id' => (int)$r['cate_id']];
            }
        }
        return $out;
    }

    private static function decorate_users(array $rows): array
    {
        if (!$rows) {
            return $rows;
        }
        $w = self::db();
        $ids = array_values(array_unique(array_filter(array_map('intval', array_column($rows, 'k')))));
        $info = [];
        if ($ids) {
            $in = implode(',', $ids);
            foreach ((array)$w->get_results("SELECT ID, display_name, user_email FROM {$w->users} WHERE ID IN ({$in})", ARRAY_A) as $r) {
                $info[(int)$r['ID']] = ['name' => $r['display_name'], 'email' => $r['user_email'], 'mobile' => ''];
            }
            foreach ((array)$w->get_results("SELECT user_id, meta_value FROM {$w->usermeta} WHERE meta_key = 'mobile' AND user_id IN ({$in})", ARRAY_A) as $r) {
                if (isset($info[(int)$r['user_id']])) {
                    $info[(int)$r['user_id']]['mobile'] = (string)$r['meta_value'];
                }
            }
        }
        foreach ($rows as &$r) {
            $i = $info[(int)$r['k']] ?? ['name' => '', 'email' => '', 'mobile' => ''];
            $r['uid'] = (int)$r['k'];
            $r['name'] = $i['name'];
            $r['email'] = $i['email'];
            $r['mobile'] = $i['mobile'];
        }
        return $rows;
    }

    private static function categories(string $a, ?string $t): array
    {
        if ($t === null) {
            return [];
        }
        $e = Engine::instance();
        $w = self::db();
        $rows = (array)$w->get_results($w->prepare(
            "SELECT dim_key AS k, SUM(cnt) AS cnt, SUM(amount) AS amount, SUM(profit) AS profit FROM {$e->t_dim}
             WHERE dim = 'service' AND report_date BETWEEN %s AND %s GROUP BY dim_key",
            $a, $t
        ), ARRAY_A);
        $info = self::services_info(array_column($rows, 'k'));
        $cats = [];
        foreach ($rows as $r) {
            $i = $info[(int)$r['k']] ?? null;
            $key = $i ? $i['cate_id'] : 0;
            $cats[$key] = $cats[$key] ?? ['name' => $i ? ($i['cat'] ?: '#' . $key) : '', 'cnt' => 0, 'amount' => 0.0, 'profit' => 0.0];
            $cats[$key]['cnt'] += (int)$r['cnt'];
            $cats[$key]['amount'] += (float)$r['amount'];
            $cats[$key]['profit'] += (float)$r['profit'];
        }
        usort($cats, static function ($x, $y) {
            return $y['amount'] <=> $x['amount'];
        });
        return array_values($cats);
    }

    /* ================================================================ */
    /*  Customers: new vs returning, retention                           */
    /* ================================================================ */

    private static function loyalty(array $r): array
    {
        $a = $r['a'];
        $t = $r['through'];
        $out = ['available' => false];
        if ($t === null) {
            return $out;
        }
        $e = Engine::instance();
        $w = self::db();
        $active = self::distinct_keys('ubuy', $a, $t);
        $out['active'] = $active;
        if (!$e->history_done()) {
            return $out; // "first purchase ever" is only reliable when the whole history is built
        }
        $returning = (int)$w->get_var($w->prepare(
            "SELECT COUNT(DISTINCT d.dim_key) FROM {$e->t_dim} d
             WHERE d.dim = 'ubuy' AND d.dim_key <> '0' AND d.report_date BETWEEN %s AND %s
               AND EXISTS (SELECT 1 FROM {$e->t_dim} p WHERE p.dim = 'ubuy' AND p.dim_key = d.dim_key AND p.report_date < %s)",
            $a, $t, $a
        ));
        $out['available'] = true;
        $out['returning'] = $returning;
        $out['new'] = max(0, $active - $returning);
        $out['retention'] = null;
        $out['prev_buyers'] = 0;
        if ($r['prev']) {
            $pa = $r['prev']['a'];
            $pt = $r['prev']['through'];
            $prev_buyers = self::distinct_keys('ubuy', $pa, $pt);
            $kept = (int)$w->get_var($w->prepare(
                "SELECT COUNT(DISTINCT p.dim_key) FROM {$e->t_dim} p
                 WHERE p.dim = 'ubuy' AND p.dim_key <> '0' AND p.report_date BETWEEN %s AND %s
                   AND EXISTS (SELECT 1 FROM {$e->t_dim} c WHERE c.dim = 'ubuy' AND c.dim_key = p.dim_key AND c.report_date BETWEEN %s AND %s)",
                $pa, $pt, $a, $t
            ));
            $out['prev_buyers'] = $prev_buyers;
            $out['retention'] = $prev_buyers > 0 ? $kept / $prev_buyers * 100 : null;
        }
        return $out;
    }

    /* ================================================================ */
    /*  Wallet snapshot and live counters (cached 2 minutes)              */
    /* ================================================================ */

    private static function wallet(): array
    {
        $c = get_transient('kando_report_wallet');
        if (is_array($c)) {
            return $c;
        }
        $e = Engine::instance();
        $w = self::db();
        $key = class_exists('\samyar\walletController') ? \samyar\walletController::getInstance()->get_meta_key() : 'samyar_wallet';
        $row = $w->get_row($w->prepare(
            "SELECT COUNT(*) AS n, SUM(CAST(meta_value AS DECIMAL(20,4))) AS s,
                    SUM(CASE WHEN CAST(meta_value AS DECIMAL(20,4)) > 0 THEN 1 ELSE 0 END) AS pos
             FROM {$w->usermeta} WHERE meta_key = %s", $key
        ), ARRAY_A);
        $pend = $w->get_row("SELECT COUNT(*) AS n, COALESCE(SUM(amount), 0) AS s FROM {$e->t_payments} WHERE status = 2 AND gateway = 'card_to_card'", ARRAY_A);
        $limit = (new \DateTimeImmutable('now', Calendar::tz()))->modify('-3 days')->format('Y-m-d H:i:s');
        $stuck = (int)$w->get_var($w->prepare(
            "SELECT COUNT(*) FROM {$e->t_orders} WHERE status IN ('pending','processing','inprogress') AND created_at < %s", $limit
        ));
        $data = [
            'balance' => (float)($row['s'] ?? 0),
            'holders' => (int)($row['pos'] ?? 0),
            'users' => (int)$w->get_var("SELECT COUNT(*) FROM {$w->users}"),
            'pending_cnt' => (int)($pend['n'] ?? 0),
            'pending_amount' => (float)($pend['s'] ?? 0),
            'stuck' => $stuck,
        ];
        set_transient('kando_report_wallet', $data, 120);
        return $data;
    }

    /* ================================================================ */
    /*  Monthly goal                                                      */
    /* ================================================================ */

    public static function goal_values(): array
    {
        $g = get_option('kando_report_goal', []);
        return [
            'sales' => max(0.0, (float)($g['sales'] ?? 0)),
            'profit' => max(0.0, (float)($g['profit'] ?? 0)),
        ];
    }

    private static function goal(): array
    {
        $today = Calendar::today();
        [$y, $m, $d] = Calendar::parts($today);
        [$a, $b] = Calendar::month_range($y, $m);
        $len = Calendar::month_len($y, $m);
        $g = self::goal_values();
        $rows = self::daily_rows($a, $today);
        $cum_s = [];
        $cum_p = [];
        $s = 0.0;
        $p = 0.0;
        foreach ($rows as $r) {
            $s += (float)$r['o_amount'];
            $p += (float)$r['o_profit'];
            $cum_s[] = round($s, 4);
            $cum_p[] = round($p, 4);
        }
        $labels = [];
        for ($i = 1; $i <= $len; $i++) {
            $labels[] = $i;
        }
        return [
            'sales' => $g['sales'], 'profit' => $g['profit'],
            'label' => Calendar::month_label($y, $m),
            'achieved_sales' => $s, 'achieved_profit' => $p,
            'elapsed' => $d, 'total' => $len,
            'proj_sales' => $d > 0 ? $s / $d * $len : 0,
            'proj_profit' => $d > 0 ? $p / $d * $len : 0,
            'labels' => $labels, 'cum_sales' => $cum_s, 'cum_profit' => $cum_p,
            'ready' => Engine::instance()->ensure_built($a, $today, 1.0)['ready'],
        ];
    }

    /* ================================================================ */
    /*  Alerts                                                            */
    /* ================================================================ */

    private static function alerts(array $r, array $out): array
    {
        $al = [];
        $cur = $out['kpi']['cur'];
        $prev = $out['kpi']['prev'];
        $d = $out['kpi']['delta'];
        if ($prev && $d) {
            if ($d['amount'] !== null && $d['amount'] <= -15) {
                $al[] = ['k' => 'sales_drop', 'level' => 'warn', 'p' => ['pct' => abs($d['amount'])]];
            } elseif ($d['amount'] !== null && $d['amount'] >= 20) {
                $al[] = ['k' => 'sales_up', 'level' => 'good', 'p' => ['pct' => $d['amount']]];
            }
            if ($d['profit'] !== null && $d['profit'] <= -15) {
                $al[] = ['k' => 'profit_drop', 'level' => 'bad', 'p' => ['pct' => abs($d['profit'])]];
            }
            if ($d['margin'] !== null && $d['margin'] <= -3) {
                $al[] = ['k' => 'margin_drop', 'level' => 'warn', 'p' => ['pts' => abs($d['margin'])]];
            }
        }
        // problem orders
        $total = 0;
        $bad = 0;
        foreach ($out['status'] as $s) {
            $total += $s['cnt'];
            if (in_array($s['k'], self::BAD_STATUSES, true)) {
                $bad += $s['cnt'];
            }
        }
        if ($total >= 20 && $bad / $total >= 0.10) {
            $al[] = ['k' => 'cancel_rate', 'level' => 'warn', 'p' => ['pct' => $bad / $total * 100, 'n' => $bad]];
        }
        // loss-making services
        if ($r['through'] !== null) {
            $e = Engine::instance();
            $w = self::db();
            $row = $w->get_row($w->prepare(
                "SELECT COUNT(*) AS n, COALESCE(SUM(p), 0) AS s FROM
                   (SELECT SUM(profit) AS p FROM {$e->t_dim} WHERE dim = 'service' AND report_date BETWEEN %s AND %s GROUP BY dim_key HAVING SUM(profit) < 0) x",
                $r['a'], $r['through']
            ), ARRAY_A);
            if ((int)$row['n'] > 0) {
                $al[] = ['k' => 'loss_services', 'level' => 'warn', 'p' => ['n' => (int)$row['n'], 'money' => abs((float)$row['s'])]];
            }
            $cur_n = (int)$w->get_var($w->prepare(
                "SELECT COUNT(DISTINCT dim_key) FROM {$e->t_dim} WHERE dim = 'cur' AND report_date BETWEEN %s AND %s", $r['a'], $r['through']
            ));
            if ($cur_n > 1) {
                $al[] = ['k' => 'mixed_currency', 'level' => 'warn', 'p' => []];
            }
        }
        $wal = $out['wallet'];
        if ($wal['pending_cnt'] > 0) {
            $al[] = ['k' => 'pending_c2c', 'level' => 'info', 'p' => ['n' => $wal['pending_cnt'], 'money' => $wal['pending_amount']]];
        }
        if ($wal['stuck'] > 0) {
            $al[] = ['k' => 'stuck_orders', 'level' => 'warn', 'p' => ['n' => $wal['stuck']]];
        }
        $g = $out['goal'];
        if ($g['sales'] > 0 && $g['ready']) {
            if ($g['achieved_sales'] >= $g['sales']) {
                $al[] = ['k' => 'goal_reached', 'level' => 'good', 'p' => []];
            } elseif ($g['elapsed'] >= 5 && $g['proj_sales'] < $g['sales'] * 0.9) {
                $al[] = ['k' => 'goal_behind', 'level' => 'warn', 'p' => ['pct' => $g['proj_sales'] / $g['sales'] * 100]];
            }
        }
        return $al;
    }
}
