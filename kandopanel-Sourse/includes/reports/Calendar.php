<?php
/**
 * Calendar helpers for the KandoPanel reports.
 *
 * Pure calendar arithmetic with zero library dependencies:
 *  - Jalali <-> Gregorian conversion (jalaali-js algorithm)
 *  - "today" in the WordPress timezone (NOT the PHP/UTC timezone)
 *  - month / year ranges in the active display calendar
 *
 * Every date handled here is a plain 'Y-m-d' string. Day arithmetic is done in
 * UTC so daylight-saving changes can never shift a date.
 */

namespace kandopanel\reports;

defined('ABSPATH') || exit;

final class Calendar
{
    /** null = decide from the site language; true/false = forced (tests). */
    public static $force_jalali = null;
    /** Y-m-d, only for tests. */
    public static $today_override = null;

    private const BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

    public static function is_jalali(): bool
    {
        if (self::$force_jalali !== null) {
            return (bool)self::$force_jalali;
        }
        $locale = function_exists('kando_get_user_language') ? kando_get_user_language() : get_locale();
        return $locale === 'fa_IR';
    }

    public static function tz(): \DateTimeZone
    {
        return function_exists('wp_timezone') ? wp_timezone() : new \DateTimeZone('UTC');
    }

    /** Today in the WordPress timezone. */
    public static function today(): string
    {
        if (self::$today_override) {
            return self::$today_override;
        }
        return (new \DateTimeImmutable('now', self::tz()))->format('Y-m-d');
    }

    /* ---------------------------------------------------------------- */
    /*  Plain Gregorian day arithmetic                                    */
    /* ---------------------------------------------------------------- */

    public static function ts(string $ymd): int
    {
        [$y, $m, $d] = array_map('intval', explode('-', $ymd));
        return gmmktime(0, 0, 0, $m, $d, $y);
    }

    public static function add_days(string $ymd, int $n): string
    {
        return gmdate('Y-m-d', self::ts($ymd) + $n * 86400);
    }

    /** Number of days from $a to $b (b - a). */
    public static function diff_days(string $a, string $b): int
    {
        return (int)round((self::ts($b) - self::ts($a)) / 86400);
    }

    /** 0 = Sunday ... 6 = Saturday */
    public static function weekday(string $ymd): int
    {
        return (int)gmdate('w', self::ts($ymd));
    }

    public static function is_valid(string $ymd): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
            return false;
        }
        return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
    }

    public static function g_month_len(int $y, int $m): int
    {
        return (int)gmdate('t', gmmktime(0, 0, 0, $m, 1, $y));
    }

    /* ---------------------------------------------------------------- */
    /*  Jalali conversion (jalaali-js, public domain algorithm)           */
    /* ---------------------------------------------------------------- */

    private static function jal_cal(int $jy, bool $without_leap = false): array
    {
        $br = self::BREAKS;
        $bl = count($br);
        $gy = $jy + 621;
        $leapJ = -14;
        $jp = $br[0];
        $jump = 0;
        if ($jy < $jp || $jy >= $br[$bl - 1]) {
            throw new \InvalidArgumentException('Invalid Jalali year ' . $jy);
        }
        for ($i = 1; $i < $bl; $i++) {
            $jm = $br[$i];
            $jump = $jm - $jp;
            if ($jy < $jm) {
                break;
            }
            $leapJ += intdiv($jump, 33) * 8 + intdiv($jump % 33, 4);
            $jp = $jm;
        }
        $n = $jy - $jp;
        $leapJ += intdiv($n, 33) * 8 + intdiv(($n % 33) + 3, 4);
        if (($jump % 33) === 4 && $jump - $n === 4) {
            $leapJ += 1;
        }
        $leapG = intdiv($gy, 4) - intdiv((intdiv($gy, 100) + 1) * 3, 4) - 150;
        $march = 20 + $leapJ - $leapG;
        if ($without_leap) {
            return ['gy' => $gy, 'march' => $march];
        }
        if ($jump - $n < 6) {
            $n = $n - $jump + intdiv($jump + 4, 33) * 33;
        }
        $leap = ((($n + 1) % 33) - 1) % 4;
        if ($leap === -1) {
            $leap = 4;
        }
        return ['leap' => $leap, 'gy' => $gy, 'march' => $march];
    }

    private static function g2d(int $gy, int $gm, int $gd): int
    {
        $d = intdiv(($gy + intdiv($gm - 8, 6) + 100100) * 1461, 4)
            + intdiv(153 * (($gm + 9) % 12) + 2, 5) + $gd - 34840408;
        return $d - intdiv(intdiv($gy + 100100 + intdiv($gm - 8, 6), 100) * 3, 4) + 752;
    }

    private static function d2g(int $jdn): array
    {
        $j = 4 * $jdn + 139361631;
        $j += intdiv(intdiv(4 * $jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
        $i = intdiv($j % 1461, 4) * 5 + 308;
        $gd = intdiv($i % 153, 5) + 1;
        $gm = (intdiv($i, 153) % 12) + 1;
        $gy = intdiv($j, 1461) - 100100 + intdiv(8 - $gm, 6);
        return [$gy, $gm, $gd];
    }

    public static function is_leap_j(int $jy): bool
    {
        return self::jal_cal($jy)['leap'] === 0;
    }

    public static function j_month_len(int $jy, int $jm): int
    {
        if ($jm <= 6) {
            return 31;
        }
        if ($jm <= 11) {
            return 30;
        }
        return self::is_leap_j($jy) ? 30 : 29;
    }

    /** @return int[] [gy, gm, gd] */
    public static function j2g(int $jy, int $jm, int $jd): array
    {
        $r = self::jal_cal($jy, true);
        $jdn = self::g2d($r['gy'], 3, $r['march']) + ($jm - 1) * 31 - intdiv($jm, 7) * ($jm - 7) + $jd - 1;
        return self::d2g($jdn);
    }

    /** @return int[] [jy, jm, jd] */
    public static function g2j(int $gy, int $gm, int $gd): array
    {
        $jdn = self::g2d($gy, $gm, $gd);
        $jy = self::d2g($jdn)[0] - 621;
        $r = self::jal_cal($jy);
        $jdn1f = self::g2d($jy + 621, 3, $r['march']);
        $k = $jdn - $jdn1f;
        if ($k >= 0) {
            if ($k <= 185) {
                return [$jy, 1 + intdiv($k, 31), ($k % 31) + 1];
            }
            $k -= 186;
        } else {
            $jy -= 1;
            $k += 179;
            if ($r['leap'] === 1) {
                $k += 1;
            }
        }
        return [$jy, 7 + intdiv($k, 30), ($k % 30) + 1];
    }

    /* ---------------------------------------------------------------- */
    /*  Display-calendar helpers (Jalali for fa_IR, Gregorian otherwise)  */
    /* ---------------------------------------------------------------- */

    /** Y-m-d (Gregorian) => [y, m, d] in the display calendar. */
    public static function parts(string $ymd): array
    {
        [$y, $m, $d] = array_map('intval', explode('-', $ymd));
        return self::is_jalali() ? self::g2j($y, $m, $d) : [$y, $m, $d];
    }

    public static function month_len(int $y, int $m): int
    {
        return self::is_jalali() ? self::j_month_len($y, $m) : self::g_month_len($y, $m);
    }

    /** Display-calendar y/m/d => Gregorian Y-m-d. The day is clamped to the month length. */
    public static function from_parts(int $y, int $m, int $d): string
    {
        $d = max(1, min($d, self::month_len($y, $m)));
        if (self::is_jalali()) {
            [$y, $m, $d] = self::j2g($y, $m, $d);
        }
        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }

    /** @return string[] [first day, last day] of a display-calendar month. */
    public static function month_range(int $y, int $m): array
    {
        return [self::from_parts($y, $m, 1), self::from_parts($y, $m, self::month_len($y, $m))];
    }

    /** @return string[] */
    public static function year_range(int $y): array
    {
        return [self::from_parts($y, 1, 1), self::from_parts($y, 12, self::month_len($y, 12))];
    }

    /** Shift a display-calendar month by $delta months. @return int[] [y, m] */
    public static function shift_month(int $y, int $m, int $delta): array
    {
        $idx = $y * 12 + ($m - 1) + $delta;
        return [intdiv($idx, 12), ($idx % 12) + 1];
    }

    /** Parse user input like "1405-07-01" or "۱۴۰۵/۰۷/۰۱" in the display calendar. Returns Y-m-d or null. */
    public static function parse_input(string $s): ?string
    {
        $s = strtr($s, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        if (!preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', trim($s), $m)) {
            return null;
        }
        $y = (int)$m[1];
        $mo = (int)$m[2];
        $d = (int)$m[3];
        if ($mo < 1 || $mo > 12 || $d < 1 || $d > 31) {
            return null;
        }
        if (self::is_jalali() && ($y < 1200 || $y > 1700)) {
            return null;
        }
        if (!self::is_jalali() && ($y < 1970 || $y > 2200)) {
            return null;
        }
        return self::from_parts($y, $mo, $d);
    }

    /* ---------------------------------------------------------------- */
    /*  Names and labels                                                  */
    /* ---------------------------------------------------------------- */

    private const FA_MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    private const FA_DAYS = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];
    private const FA_DAYS_SHORT = ['ی', 'د', 'س', 'چ', 'پ', 'ج', 'ش'];

    public static function month_name(int $m, bool $short = false): string
    {
        if (self::is_jalali()) {
            return self::FA_MONTHS[$m - 1];
        }
        $ts = gmmktime(0, 0, 0, $m, 15, 2000);
        $name = function_exists('wp_date') ? wp_date($short ? 'M' : 'F', $ts, new \DateTimeZone('UTC')) : gmdate($short ? 'M' : 'F', $ts);
        return (string)$name;
    }

    /** $w: 0 = Sunday */
    public static function weekday_name(int $w, bool $short = false): string
    {
        if (self::is_jalali()) {
            return $short ? self::FA_DAYS_SHORT[$w] : self::FA_DAYS[$w];
        }
        $ts = gmmktime(0, 0, 0, 1, 2 + $w, 2000); // 2000-01-02 was a Sunday
        $name = function_exists('wp_date') ? wp_date($short ? 'D' : 'l', $ts, new \DateTimeZone('UTC')) : gmdate($short ? 'D' : 'l', $ts);
        return (string)$name;
    }

    /** First day of the week: Saturday for Jalali, WordPress setting (default Monday) otherwise. 0 = Sunday */
    public static function week_start(): int
    {
        if (self::is_jalali()) {
            return 6;
        }
        $v = function_exists('get_option') ? get_option('start_of_week', 1) : 1;
        return ((int)$v) % 7;
    }

    /** "15 مهر" / "Oct 15" */
    public static function day_label(string $ymd): string
    {
        [, $m, $d] = self::parts($ymd);
        return $d . ' ' . self::month_name($m, true);
    }

    /** "1405/07/15" / "2026-10-07" */
    public static function full_label(string $ymd): string
    {
        [$y, $m, $d] = self::parts($ymd);
        return self::is_jalali() ? sprintf('%04d/%02d/%02d', $y, $m, $d) : sprintf('%04d-%02d-%02d', $y, $m, $d);
    }

    public static function month_label(int $y, int $m): string
    {
        return self::month_name($m) . ' ' . $y;
    }
}
