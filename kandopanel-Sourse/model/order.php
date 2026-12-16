<?php


namespace samyar;

use Morilog\Jalali\Jalalian;
use TenQuality\WP\Database\Abstracts\DataModel;
use TenQuality\WP\Database\Traits\DataModelTrait;

class Order extends DataModel
{
    use DataModelTrait;

    /**
     * Data table name in database (without prefix).
     * @var string
     */
    const TABLE = 'samyar_orders';
    /**
     * Data table name in database (without prefix).
     * @var string
     */
    protected $table = self::TABLE;
    /**
     * Primary key column name. Default ID
     * @var string
     */
    protected $primary_key = 'id';


    /**
     * Constructor.
     *
     * @param array $attributes
     * @param mixed $id
     */
    public function __construct($attributes = [], $id = null)
    {
        // فراخوانی سازنده کلاس والد (DataModel)
        parent::__construct($attributes, $id);

    }




    /**
     * Model properties, data column list.
     * @var string
     */
//	protected $attributes = [
//		'model_id',
//		'name',
//	];

    /**
     * Returns list of protected/readonly properties for
     * when saving or updating.
     *
     * @return array
     */
    protected function protected_properties()
    {
        // The following is the default array list
        return [$this->primary_key];
    }

    // تابع برای محاسبه تعداد و جمع فروش ماهانه
    public function calculate_monthly_sales($user_id,$start_date, $end_date) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'samyar_orders';

        $query = $wpdb->prepare(
            "SELECT COUNT(id) as order_count, SUM(charge) as total_sales 
         FROM $table_name 
         WHERE 
             uid = %d
         AND created_at BETWEEN %s AND %s ",
            $user_id,
            $start_date->format('Y-m-d H:i:s'),
            $end_date->format('Y-m-d H:i:s')
        );

        return $wpdb->get_row($query, ARRAY_A);
    }


	public static function repeat_order($user_id, $quantity, $service_id, $link)
	{
		global $wpdb;

		$repetition_type = kando_get_option('repetition-type', 'link_and_quantity');

		// پاکسازی ورودی‌ها کاملاً مشابه قبل
		$quantity   = isset($quantity) ? (int)$quantity : 0;
		$service_id = isset($service_id) ? (int)$service_id : 0;
		$link       = isset($link) ? sanitize_text_field(trim($link)) : '';

		$table_name = $wpdb->prefix . 'samyar_orders';

		// بهینه‌سازی SQL: به جای COUNT(*) از انتخاب شناسه با LIMIT 1 استفاده شده است.
		// این تغییر بار دیتابیس را برای جدول‌های بزرگ به نزدیک صفر می‌رساند.
		if ($repetition_type === 'link_and_quantity') {
			$exist_id = $wpdb->get_var($wpdb->prepare(
				"SELECT id FROM {$table_name} 
                 WHERE uid = %d 
                   AND service_id = %d 
                   AND link = %s 
                   AND quantity = %d 
                   AND status IN ('active', 'processing', 'inprogress', 'pending', '') 
                 LIMIT 1",
				$user_id,
				$service_id,
				$link,
				$quantity
			));
		} else {
			$exist_id = $wpdb->get_var($wpdb->prepare(
				"SELECT id FROM {$table_name} 
                 WHERE uid = %d 
                   AND service_id = %d 
                   AND link = %s 
                   AND status IN ('active', 'processing', 'inprogress', 'pending', '') 
                 LIMIT 1",
				$user_id,
				$service_id,
				$link
			));
		}

		// خروجی همچنان از نوع int (0 یا 1) است و منطق $exist_orders > 0 در توابع شما به درستی کار خواهد کرد.
		return $exist_id ? 1 : 0;
	}

    public function get_last_10_orders(int $uid)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'samyar_orders';

        $sql = $wpdb->prepare(
            "SELECT * FROM $table_name 
        WHERE uid = %d 
        ORDER BY id DESC 
        LIMIT 10",
            $uid
        );

        $results = $wpdb->get_results($sql);

        return $results;
    }


    function search_orders($search_term, $uid) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'samyar_orders';

        // جستجو در فیلدهای id, api_order_id, link
        $sql = $wpdb->prepare(
            "SELECT * FROM $table_name 
        WHERE (id LIKE %s) 
        AND uid = %d 
        ORDER BY id DESC",
            '%' . $wpdb->esc_like($search_term) . '%',
            $uid
        );

        // اجرای کوئری و دریافت نتایج
        $results = $wpdb->get_results($sql);

        return $results;
    }

	/**
	 * پرفروش‌ترین سرویس‌ها را بر اساس مجموع تعداد (quantity) در 30 روز گذشته محاسبه می‌کند.
	 * این یک کوئری سنگین است و برای استفاده در کرون جاب طراحی شده.
	 * @return array|null
	 */
	public static function calculate_bestsellers() {
		global $wpdb;
		$orders_table = $wpdb->prefix . self::TABLE;

		// ★★ تغییر اصلی: اضافه کردن شرط بازه زمانی ۳۰ روز گذشته ★★
		$thirty_days_ago = date('Y-m-d H:i:s', strtotime('-30 days'));

		$results = $wpdb->get_results( $wpdb->prepare(
			"SELECT 
                service_id, 
                SUM(quantity) as total_quantity, 
                COUNT(id) as order_count
             FROM {$orders_table}
             WHERE 
                service_id IS NOT NULL 
                AND service_id != 0
                AND status IN ('completed', 'processing', 'inprogress', 'partial')
                AND created_at >= %s
             GROUP BY service_id",
			$thirty_days_ago // پاس دادن تاریخ به کوئری
		) );

		return $results;
	}
}