<?php
/**
 * Turns the request (preset / year+month / custom dates / comparison mode) into
 * concrete Gregorian date ranges, always in the WordPress timezone.
 */

namespace kandopanel\reports;

defined('ABSPATH') || exit;

final class Range
{
    public const PRESETS = ['today', 'yesterday', '7d', '30d', 'month', 'last_month', 'year', 'last_year', 'ym', 'custom'];
    public const MAX_DAYS = 1830;

    /**
     * @return array{preset:string,kind:string,y:int,m:int,a:string,b:string,through:?string,days:int,gran:string,label:string,cmp_mode:string,cmp:?array,prev:?array}
     */
    public static function resolve(array $req): array
    {
        $today = Calendar::today();
        [$ty, $tm] = Calendar::parts($today);
        $jal = Calendar::is_jalali();

        $preset = (string)($req['preset'] ?? 'month');
        if (!in_array($preset, self::PRESETS, true)) {
            $preset = 'month';
        }
        $kind = 'days';
        $y = 0;
        $m = 0;
        $a = $b = $today;

        if ($preset === 'ym') {
            $y = (int)($req['y'] ?? 0);
            $m = (int)($req['m'] ?? 0);
            $ok_year = $jal ? ($y >= 1300 && $y <= 1600) : ($y >= 2000 && $y <= 2200);
            if (!$ok_year || $m < 0 || $m > 12) {
                $preset = 'month';
            }
        }
        if ($preset === 'custom') {
            $ca = Calendar::parse_input((string)($req['from'] ?? ''));
            $cb = Calendar::parse_input((string)($req['to'] ?? ''));
            if ($ca === null || $cb === null) {
                $preset = 'month';
            } else {
                if ($ca > $cb) {
                    [$ca, $cb] = [$cb, $ca];
                }
                if (Calendar::diff_days($ca, $cb) + 1 > self::MAX_DAYS) {
                    $ca = Calendar::add_days($cb, -(self::MAX_DAYS - 1));
                }
                $a = $ca;
                $b = $cb;
            }
        }

        switch ($preset) {
            case 'today':
                break;
            case 'yesterday':
                $a = $b = Calendar::add_days($today, -1);
                break;
            case '7d':
                $a = Calendar::add_days($today, -6);
                break;
            case '30d':
                $a = Calendar::add_days($today, -29);
                break;
            case 'month':
                [$y, $m] = [$ty, $tm];
                $kind = 'month';
                break;
            case 'last_month':
                [$y, $m] = Calendar::shift_month($ty, $tm, -1);
                $kind = 'month';
                break;
            case 'year':
                $y = $ty;
                $kind = 'year';
                break;
            case 'last_year':
                $y = $ty - 1;
                $kind = 'year';
                break;
            case 'ym':
                $kind = $m > 0 ? 'month' : 'year';
                break;
        }
        if ($kind === 'month') {
            [$a, $b] = Calendar::month_range($y, $m);
        } elseif ($kind === 'year') {
            [$a, $b] = Calendar::year_range($y);
        }

        $through = ($a > $today) ? null : min($b, $today);
        $days = Calendar::diff_days($a, $b) + 1;
        if ($kind === 'year') {
            $gran = 'month';
        } else {
            $gran = $days <= 62 ? 'day' : ($days <= 190 ? 'week' : 'month');
        }

        $cmp_mode = (string)($req['cmp'] ?? 'prev');
        if (!in_array($cmp_mode, ['none', 'prev', 'yoy'], true)) {
            $cmp_mode = 'prev';
        }

        return [
            'preset' => $preset,
            'kind' => $kind,
            'y' => $y,
            'm' => $m,
            'a' => $a,
            'b' => $b,
            'through' => $through,
            'days' => $days,
            'gran' => $gran,
            'label' => self::label($kind, $y, $m, $a, $b),
            'cmp_mode' => $cmp_mode,
            'cmp' => $cmp_mode === 'none' ? null : self::compare($a, $b, $through, $cmp_mode),
            'prev' => self::compare($a, $b, $through, 'prev'),
        ];
    }

    private static function label(string $kind, int $y, int $m, string $a, string $b): string
    {
        if ($kind === 'month') {
            return Calendar::month_label($y, $m);
        }
        if ($kind === 'year') {
            return Strings::t('year') . ' ' . $y;
        }
        if ($a === $b) {
            return Calendar::full_label($a);
        }
        return Calendar::full_label($a) . ' ' . Strings::t('to') . ' ' . Calendar::full_label($b);
    }

    private static function shift_year(string $ymd, int $delta): string
    {
        [$y, $m, $d] = Calendar::parts($ymd);
        return Calendar::from_parts($y + $delta, $m, $d);
    }

    /** The period a range is compared with (like-for-like for month / year to date). */
    public static function compare(string $a, string $b, ?string $through, string $mode): ?array
    {
        if ($through === null) {
            return null;
        }
        if ($mode === 'yoy') {
            $pa = self::shift_year($a, -1);
            $pb = self::shift_year($b, -1);
            $pt = ($through === $b) ? $pb : self::shift_year($through, -1);
        } else {
            [$ay, $am, $ad] = Calendar::parts($a);
            [$by, $bm, $bd] = Calendar::parts($b);
            $is_month = ($ad === 1 && $ay === $by && $am === $bm && $bd === Calendar::month_len($by, $bm));
            $is_year = ($ad === 1 && $am === 1 && $ay === $by && $bm === 12 && $bd === Calendar::month_len($by, 12));
            if ($is_year) {
                [$pa, $pb] = Calendar::year_range($ay - 1);
                $pt = ($through === $b) ? $pb : self::shift_year($through, -1);
            } elseif ($is_month) {
                [$py, $pm] = Calendar::shift_month($ay, $am, -1);
                [$pa, $pb] = Calendar::month_range($py, $pm);
                if ($through === $b) {
                    $pt = $pb;
                } else {
                    [, , $td] = Calendar::parts($through);
                    $pt = Calendar::from_parts($py, $pm, min($td, Calendar::month_len($py, $pm)));
                }
            } else {
                $n = Calendar::diff_days($a, $b) + 1;
                $pa = Calendar::add_days($a, -$n);
                $pb = Calendar::add_days($a, -1);
                $pt = Calendar::add_days($pa, Calendar::diff_days($a, $through));
            }
        }
        if ($pt > $pb) {
            $pt = $pb;
        }
        return ['a' => $pa, 'b' => $pb, 'through' => $pt, 'label' => Calendar::full_label($pa) . ' ' . Strings::t('to') . ' ' . Calendar::full_label($pb)];
    }
}
