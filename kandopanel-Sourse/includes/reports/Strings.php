<?php
namespace kandopanel\reports;

defined('ABSPATH') || exit;

/** Persian / English dictionary of the reports UI. Persian is used when the site locale is fa_IR. */
class Strings
{
    public static function t(string $key): string
    {
        $all = self::all();
        return $all[$key] ?? $key;
    }

    public static function all(): array
    {
        static $cache = [];
        $fa = function_exists('get_locale') && get_locale() === 'fa_IR';
        $k = $fa ? 'fa' : 'en';
        if (!isset($cache[$k])) {
            $cache[$k] = $fa ? self::fa() : self::en();
        }
        return $cache[$k];
    }

    private static function fa(): array
    {
        return [
            'year' => 'سال', 'month' => 'ماه', 'to' => 'تا', 'from' => 'از', 'whole_year' => 'کل سال', 'apply' => 'اعمال',
            'compare' => 'مقایسه', 'cmp_prev' => 'با دوره قبل', 'cmp_yoy' => 'با سال قبل', 'cmp_none' => 'بدون مقایسه',
            'prev' => 'دوره قبل', 'vs' => 'در مقایسه با', 'until_today' => 'تا {d}', 'pts' => 'امتیاز',
            'p_today' => 'امروز', 'p_yesterday' => 'دیروز', 'p_7d' => '۷ روز اخیر', 'p_30d' => '۳۰ روز اخیر', 'p_month' => 'این ماه',
            'p_last_month' => 'ماه قبل', 'p_year' => 'امسال', 'p_last_year' => 'سال قبل',
            'tab_overview' => 'نمای کلی', 'tab_sales' => 'فروش', 'tab_charges' => 'شارژها و کیف پول', 'tab_services' => 'خدمات', 'tab_users' => 'کاربران',
            'csv' => 'خروجی CSV', 'print' => 'چاپ', 'rebuild' => 'بازسازی آمار', 'rebuild_help' => 'آمار این بازه از روی سفارش‌ها دوباره ساخته می‌شود',
            'rebuild_confirm' => 'آمار این بازه دوباره ساخته شود؟',
            'loading' => 'در حال بارگذاری…', 'error' => 'خطا در دریافت گزارش', 'retry' => 'تلاش دوباره', 'no_data' => 'داده‌ای وجود ندارد',
            'building' => 'در حال آماده‌سازی آمار', 'building_help' => 'اولین بار آمار روزانه از سفارش‌های قبلی ساخته می‌شود. این کار مرحله‌ای و سبک است و خودکار ادامه پیدا می‌کند.',
            'days_left' => '{n} روز باقی مانده',
            'history_running' => 'آمار سال‌های گذشته در پس‌زمینه در حال ساخته شدن است؛ برخی بخش‌ها (مثل وفاداری مشتری) پس از اتمام کامل می‌شوند.',
            'sales' => 'فروش', 'orders' => 'سفارش', 'profit' => 'سود', 'margin' => 'حاشیه سود', 'avg_order' => 'میانگین سفارش', 'cost' => 'هزینه (تامین‌کننده)',
            'charges' => 'شارژ کاربران', 'charge_cnt' => 'تعداد شارژ', 'charge_avg' => 'میانگین شارژ', 'charge_success' => 'نرخ موفقیت شارژ',
            'new_users' => 'کاربران جدید', 'buyers' => 'خریداران', 'chargers' => 'شارژکنندگان', 'pending_amt' => 'شارژ در انتظار تایید',
            'wallet_spent' => 'خرید از کیف پول', 'wallet_gift' => 'شارژ دستی/هدیه ادمین', 'wallet_refund' => 'بازگشت وجه',
            'trend' => 'روند', 'orders_per_period' => 'تعداد سفارش', 'order_status' => 'وضعیت سفارش‌ها', 'sale_note' => 'وضعیت‌های «تکمیل، نیمه‌کاره، در حال انجام، در انتظار، در حال پردازش» در فروش حساب می‌شوند.',
            'counted_sale' => 'محاسبه در فروش', 'status' => 'وضعیت', 'best_worst' => 'بهترین و ضعیف‌ترین روز', 'best_day' => 'بهترین روز', 'worst_day' => 'ضعیف‌ترین روز',
            'heatmap' => 'ساعت‌های شلوغی', 'day' => 'روز', 'date' => 'تاریخ',
            'goal' => 'هدف فروش', 'set_goal' => 'تنظیم هدف', 'goal_empty' => 'هدف ماهانه هنوز تنظیم نشده است.', 'goal_help' => 'هدف ماه جاری را وارد کنید (به واحد پول سایت). برای حذف، صفر بگذارید.',
            'sales_goal' => 'هدف فروش', 'profit_goal' => 'هدف سود', 'achieved' => 'محقق‌شده', 'projection' => 'پیش‌بینی پایان ماه', 'day_x_of_y' => 'روز {x} از {y}',
            'save' => 'ذخیره', 'cancel' => 'انصراف',
            'wallet' => 'وضعیت کیف پول', 'wallet_balance' => 'مجموع موجودی کاربران', 'wallet_holders' => 'کاربران دارای موجودی', 'pending_c2c' => 'کارت‌به‌کارت در انتظار', 'stuck_orders' => 'سفارش معلق بیش از ۳ روز',
            'wallet_note' => 'این بخش وضعیت لحظه‌ای است و به بازه انتخابی بستگی ندارد.',
            'top_services' => 'پرفروش‌ترین خدمات', 'top_buyers' => 'بهترین خریداران', 'top_chargers' => 'بیشترین شارژکنندگان',
            'service' => 'خدمت', 'category' => 'دسته', 'qty' => 'تعداد کل', 'user' => 'کاربر', 'uncategorized' => 'بدون دسته',
            'categories' => 'دسته‌بندی‌ها', 'by_sales' => 'بر اساس فروش', 'by_profit' => 'بر اساس سود', 'by_qty' => 'بر اساس تعداد',
            'best_services' => 'جدول کامل خدمات', 'losers' => 'خدمات زیان‌ده',
            'charges_vs_sales' => 'شارژ در برابر فروش', 'gateways' => 'درگاه‌های شارژ', 'tx' => 'تراکنش', 'ledger' => 'ریز تراکنش‌های مالی',
            'ledger_note' => 'ردیف‌های آینه‌ای (مثل تایید کارت‌به‌کارت) ممکن است با ردیف شارژ اصلی تکراری دیده شوند؛ در جمع شارژ دوباره حساب نمی‌شوند.',
            'type' => 'نوع', 'order_type' => 'نوع سفارش', 'gateway' => 'درگاه', 'count' => 'تعداد', 'amount' => 'مبلغ',
            'new_users_trend' => 'ثبت‌نام کاربران جدید', 'loyalty' => 'وفاداری مشتریان', 'first_time_buyers' => 'خریدار جدید', 'returning_buyers' => 'خریدار قبلی',
            'retention' => 'حفظ مشتری از دوره قبل', 'retention_note' => 'خریدار جدید یعنی اولین خرید او در تاریخچه همین بازه باشد.', 'loyalty_wait' => 'پس از تکمیل ساخت آمار تاریخچه نمایش داده می‌شود.',
            'u_k' => 'هزار', 'u_m' => 'میلیون', 'u_b' => 'میلیارد',
            'st_completed' => 'تکمیل‌شده', 'st_partial' => 'نیمه‌کاره', 'st_inprogress' => 'در حال انجام', 'st_processing' => 'در حال پردازش', 'st_pending' => 'در انتظار',
            'st_canceled' => 'لغو‌شده', 'st_refunded' => 'بازگشت‌شده', 'st_failed' => 'ناموفق',
            'gw_zarinpal' => 'زرین‌پال', 'gw_card_to_card' => 'کارت به کارت', 'gw_wallet' => 'کیف پول',
            'lt_add-credit' => 'افزایش اعتبار', 'lt_decrease-credit' => 'کسر از کیف پول', 'lt_increase-credit' => 'افزایش دستی', 'lt_refund' => 'بازگشت وجه', 'lt_bonus' => 'پاداش', 'lt_coupon' => 'کد تخفیف',
            'ps_1' => 'موفق', 'ps_2' => 'در انتظار', 'ps_0' => 'ناموفق',
            'al_sales_drop' => 'فروش {pct}٪ نسبت به دوره قبل کمتر شده است.', 'al_sales_up' => 'فروش {pct}٪ نسبت به دوره قبل رشد کرده است.',
            'al_profit_drop' => 'سود {pct}٪ نسبت به دوره قبل کاهش یافته است.', 'al_margin_drop' => 'حاشیه سود {pts} امتیاز کمتر شده است.',
            'al_cancel_rate' => '{pct}٪ سفارش‌ها ({n} مورد) لغو یا ناموفق بوده‌اند.', 'al_loss_services' => '{n} خدمت زیان‌ده دارید (مجموع زیان {money}).',
            'al_mixed_currency' => 'در این بازه سفارش‌هایی با ارز متفاوت از ارز سایت ثبت شده‌اند؛ جمع‌ها ممکن است دقیق نباشند.',
            'al_pending_c2c' => '{n} کارت‌به‌کارت به مبلغ {money} منتظر تایید است.', 'al_stuck_orders' => '{n} سفارش بیش از ۳ روز معلق مانده است.',
            'al_goal_reached' => 'هدف فروش این ماه محقق شد.', 'al_goal_behind' => 'با روند فعلی فقط به {pct}٪ هدف ماه می‌رسید.',
        ];
    }

    private static function en(): array
    {
        return [
            'year' => 'Year', 'month' => 'Month', 'to' => 'to', 'from' => 'From', 'whole_year' => 'Whole year', 'apply' => 'Apply',
            'compare' => 'Compare', 'cmp_prev' => 'Previous period', 'cmp_yoy' => 'Same period last year', 'cmp_none' => 'No comparison',
            'prev' => 'previous', 'vs' => 'vs', 'until_today' => 'until {d}', 'pts' => 'pts',
            'p_today' => 'Today', 'p_yesterday' => 'Yesterday', 'p_7d' => 'Last 7 days', 'p_30d' => 'Last 30 days', 'p_month' => 'This month',
            'p_last_month' => 'Last month', 'p_year' => 'This year', 'p_last_year' => 'Last year',
            'tab_overview' => 'Overview', 'tab_sales' => 'Sales', 'tab_charges' => 'Charges & wallet', 'tab_services' => 'Services', 'tab_users' => 'Users',
            'csv' => 'Export CSV', 'print' => 'Print', 'rebuild' => 'Rebuild stats', 'rebuild_help' => 'Rebuild the statistics of this range from the orders',
            'rebuild_confirm' => 'Rebuild the statistics of this range?',
            'loading' => 'Loading…', 'error' => 'Could not load the report', 'retry' => 'Retry', 'no_data' => 'No data',
            'building' => 'Preparing statistics', 'building_help' => 'Daily statistics are being built from your existing orders. It runs in small steps and continues automatically.',
            'days_left' => '{n} days left',
            'history_running' => 'Older statistics are still being built in the background; some parts (like customer loyalty) complete afterwards.',
            'sales' => 'Sales', 'orders' => 'Orders', 'profit' => 'Profit', 'margin' => 'Margin', 'avg_order' => 'Average order', 'cost' => 'Provider cost',
            'charges' => 'User top-ups', 'charge_cnt' => 'Top-up count', 'charge_avg' => 'Average top-up', 'charge_success' => 'Top-up success rate',
            'new_users' => 'New users', 'buyers' => 'Buyers', 'chargers' => 'Top-up users', 'pending_amt' => 'Pending top-ups',
            'wallet_spent' => 'Spent from wallet', 'wallet_gift' => 'Admin credit / gifts', 'wallet_refund' => 'Refunds',
            'trend' => 'Trend', 'orders_per_period' => 'Orders', 'order_status' => 'Order status', 'sale_note' => 'Completed, partial, in progress, pending and processing orders are counted as sales.',
            'counted_sale' => 'Counted as sale', 'status' => 'Status', 'best_worst' => 'Best and weakest day', 'best_day' => 'Best day', 'worst_day' => 'Weakest day',
            'heatmap' => 'Busy hours', 'day' => 'Day', 'date' => 'Date',
            'goal' => 'Sales goal', 'set_goal' => 'Set goal', 'goal_empty' => 'No monthly goal set yet.', 'goal_help' => 'Enter this month\'s goal in the site currency. Use 0 to remove it.',
            'sales_goal' => 'Sales goal', 'profit_goal' => 'Profit goal', 'achieved' => 'Achieved', 'projection' => 'Month-end projection', 'day_x_of_y' => 'Day {x} of {y}',
            'save' => 'Save', 'cancel' => 'Cancel',
            'wallet' => 'Wallet status', 'wallet_balance' => 'Total user balance', 'wallet_holders' => 'Users with balance', 'pending_c2c' => 'Pending card-to-card', 'stuck_orders' => 'Orders stuck over 3 days',
            'wallet_note' => 'Live snapshot, independent of the selected range.',
            'top_services' => 'Top services', 'top_buyers' => 'Top buyers', 'top_chargers' => 'Top top-up users',
            'service' => 'Service', 'category' => 'Category', 'qty' => 'Total qty', 'user' => 'User', 'uncategorized' => 'Uncategorized',
            'categories' => 'Categories', 'by_sales' => 'By sales', 'by_profit' => 'By profit', 'by_qty' => 'By quantity',
            'best_services' => 'All services', 'losers' => 'Loss-making services',
            'charges_vs_sales' => 'Top-ups vs sales', 'gateways' => 'Top-up gateways', 'tx' => 'transactions', 'ledger' => 'Financial ledger',
            'ledger_note' => 'Mirror rows (such as card-to-card approval) may look like duplicates of the main top-up row; they are not counted twice in totals.',
            'type' => 'Type', 'order_type' => 'Order type', 'gateway' => 'Gateway', 'count' => 'Count', 'amount' => 'Amount',
            'new_users_trend' => 'New registrations', 'loyalty' => 'Customer loyalty', 'first_time_buyers' => 'New buyers', 'returning_buyers' => 'Returning buyers',
            'retention' => 'Retained from previous period', 'retention_note' => 'A new buyer is someone whose first purchase ever falls in this range.', 'loyalty_wait' => 'Shown once the full history has been built.',
            'u_k' => 'K', 'u_m' => 'M', 'u_b' => 'B',
            'st_completed' => 'Completed', 'st_partial' => 'Partial', 'st_inprogress' => 'In progress', 'st_processing' => 'Processing', 'st_pending' => 'Pending',
            'st_canceled' => 'Canceled', 'st_refunded' => 'Refunded', 'st_failed' => 'Failed',
            'gw_zarinpal' => 'Zarinpal', 'gw_card_to_card' => 'Card to card', 'gw_wallet' => 'Wallet',
            'lt_add-credit' => 'Add credit', 'lt_decrease-credit' => 'Wallet debit', 'lt_increase-credit' => 'Manual credit', 'lt_refund' => 'Refund', 'lt_bonus' => 'Bonus', 'lt_coupon' => 'Coupon',
            'ps_1' => 'Success', 'ps_2' => 'Pending', 'ps_0' => 'Failed',
            'al_sales_drop' => 'Sales are down {pct}% vs the previous period.', 'al_sales_up' => 'Sales are up {pct}% vs the previous period.',
            'al_profit_drop' => 'Profit is down {pct}% vs the previous period.', 'al_margin_drop' => 'Margin dropped by {pts} points.',
            'al_cancel_rate' => '{pct}% of orders ({n}) were canceled or failed.', 'al_loss_services' => '{n} services lose money (total loss {money}).',
            'al_mixed_currency' => 'Orders in a currency different from the site currency exist in this range; totals may be inexact.',
            'al_pending_c2c' => '{n} card-to-card payments worth {money} await approval.', 'al_stuck_orders' => '{n} orders have been pending for over 3 days.',
            'al_goal_reached' => 'This month\'s sales goal has been reached.', 'al_goal_behind' => 'At the current pace you will reach only {pct}% of the monthly goal.',
        ];
    }
}
