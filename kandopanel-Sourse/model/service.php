<?php


namespace samyar;
use TenQuality\WP\Database\Abstracts\DataModel;
use TenQuality\WP\Database\Traits\DataModelTrait;


class Service extends DataModel
{
	use DataModelTrait;
	/**
	 * Data table name in database (without prefix).
	 * @var string
	 */
	const TABLE = 'samyar_services';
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
     * @param \wpdb $wpdb WordPress database object.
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

    /**
     * List of properties used for keyword search.
     * @var array
     */
    protected static $keywords = ['name'];


    /**
     * Retrieves services based on category IDs, filtering by provider status based on user role.
     *
     * @param array $category_ids An array of category IDs.
     * @param bool  $is_admin     Whether the current user is an admin.
     * @param int   $user_id      The current user's ID.
     * @return array              An array of service objects.
     */
    public function get_services_by_category_ids($category_ids, $is_admin, $user_id) {
        global $wpdb;

        if (empty($category_ids)) {
            return array();
        }

        $category_ids = array_map('intval', $category_ids);
        $category_ids_string = implode(',', array_unique($category_ids));

        // Base query
        $query = "
    SELECT s.*, 
           p.name AS provider_name, 
           p.status AS provider_status, 
           p.base_currency AS provider_currency, 
           p.custom_rate AS provider_custom_rate
    FROM {$wpdb->prefix}samyar_services s
    LEFT JOIN {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
    WHERE s.cate_id IN ($category_ids_string)";

        // Add provider status condition based on user role
        if ($is_admin) {
            // For admins, show services if they are manual or have any valid provider (active or inactive).
            $query .= " AND (s.api_provider_id = 0 OR p.id IS NOT NULL)";
        } else {
            // For regular users, only show manual services or services with an ACTIVE provider.
            $query .= " AND (s.api_provider_id = 0 OR p.status = 1)";
        }

        // Add other conditions for non-admin users.
        if (!$is_admin) {
            // Only show active services to non-admins.
            $query .= " AND s.status = 1";

            // Exclude services disabled by the specific user.
            if ($user_id) {
                $query .= $wpdb->prepare(
                    " AND s.id NOT IN (SELECT service_id FROM {$wpdb->prefix}samyar_user_disable_service WHERE uid = %d)",
                    $user_id
                );
            }
        }

        $query .= " ORDER BY s.sort ASC";

        return $wpdb->get_results($query);
    }


    /**
     * Retrieves services for a single category ID, filtering by provider status based on user role.
     *
     * @param int  $category_id The category ID.
     * @param bool $is_admin    Whether the current user is an admin.
     * @param int  $user_id     The current user's ID.
     * @return array             An array of service objects.
     */
	public function get_services_by_category_id($category_id, $is_admin, $user_id) {
		global $wpdb;

		$category_id = (int)$category_id;
		if ($category_id <= 0) {
			return [];
		}

		$sql = "
    SELECT s.*, 
           p.name AS provider_name, 
           p.status AS provider_status, 
           p.base_currency AS provider_currency
    FROM {$wpdb->prefix}samyar_services s
    LEFT JOIN {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
    WHERE s.cate_id = %d";

		if ($is_admin) {
			$sql .= " AND (s.api_provider_id = 0 OR p.id IS NOT NULL)";
		} else {
			$sql .= " AND (s.api_provider_id = 0 OR p.status = 1)";
		}

		$query = $wpdb->prepare($sql, $category_id);

		if (!$is_admin) {
			$query .= " AND s.status = 1";
			if ($user_id) {
				$user_id = (int)$user_id;
				$query .= $wpdb->prepare(
					" AND s.id NOT IN (SELECT service_id FROM {$wpdb->prefix}samyar_user_disable_service WHERE uid = %d)",
					$user_id
				);
			}
		}

		$query .= " ORDER BY s.sort ASC";

		return $wpdb->get_results($query);
	}

    public function get_service_by_provider_info($service_id) {
        global $wpdb;

        // بررسی معتبر بودن شناسه سرویس
        if ($service_id <= 0) {
            return null;
        }

        // ساخت کوئری برای دریافت اطلاعات سرویس و ارائه‌دهنده
        $query = "
    SELECT s.*, p.name AS provider_name, p.status AS provider_status, p.base_currency AS provider_currency
    FROM {$wpdb->prefix}samyar_services s
    LEFT JOIN {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
    WHERE s.id = $service_id";

        // اجرای کوئری و بازگرداندن نتیجه
        return $wpdb->get_row($query);
    }

    public function get_service_metas($service_id) {
        global $wpdb;

        $query = "
            SELECT meta_key, meta_value
            FROM {$wpdb->prefix}samyar_servicemeta
            WHERE service_id = %d";
        $results = $wpdb->get_results($wpdb->prepare($query, $service_id));

        $metas = [];
        foreach ($results as $meta) {
            $metas[$meta->meta_key] = $meta->meta_value;
        }

        return $metas;
    }


    public function get_service_metas_bulk($service_ids) {
        global $wpdb;

        if (empty($service_ids)) {
            return [];
        }

        $service_ids_string = implode(',', array_map('intval', $service_ids));

        $query = "
        SELECT service_id, meta_key, meta_value
        FROM {$wpdb->prefix}samyar_servicemeta
        WHERE service_id IN ($service_ids_string)
    ";

        $results = $wpdb->get_results($query);

        $metas = [];
        foreach ($results as $row) {
            if (!isset($metas[$row->service_id])) {
                $metas[$row->service_id] = [];
            }
            $metas[$row->service_id][$row->meta_key] = $row->meta_value;
        }

        return $metas;
    }

    public function get_services_list() {
        global $wpdb;

        $sql = "
        SELECT 
            s.id,
            s.name,
            c.name AS category,
            s.price,
            s.gold_price,
            s.silver_price,
            s.bronze_price,
            s.disable_representation,
            s.min,
            s.max,
            s.type,
            s.description,
            s.dripfeed,
            s.refill,
            s.sort,
            soc.name AS brand
        FROM 
            {$wpdb->prefix}samyar_services s
        JOIN 
            {$wpdb->prefix}samyar_categories c ON s.cate_id = c.id
        LEFT JOIN 
            {$wpdb->prefix}samyar_social soc ON c.social_id = soc.id AND soc.status = 1
        LEFT JOIN 
            {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
        LEFT JOIN 
            {$wpdb->prefix}samyar_user_disable_service uds ON s.id = uds.service_id
        WHERE 
            c.status = 1 
            AND (p.status = 1 OR s.api_provider_id = 0) 
            AND s.status = 1 
            AND uds.service_id IS NULL;
    ";

        $results = $wpdb->get_results($sql, OBJECT);

        if ($results) {
            return $results;
        }

        return [];
    }

    public static function getServicesListByInfo($args = []) {
        global $wpdb;

        // لیست ستون‌های مجاز برای مرتب‌سازی
        $allowed_orderby_columns = [
            'id' => 's.id',
            'name' => 's.name',
            'price' => 's.price',
            'sort' => 's.sort',
            'category' => 'c.name' // نگاشت صحیح برای category
        ];

        // کوئری با ستون‌های مشخص
        $sql = "
    SELECT 
        s.*,
        c.name AS category,
        soc.name AS brand
    FROM 
        {$wpdb->prefix}samyar_services s
    JOIN 
        {$wpdb->prefix}samyar_categories c ON s.cate_id = c.id
    LEFT JOIN 
        {$wpdb->prefix}samyar_social soc ON c.social_id = soc.id AND soc.status = 1
    LEFT JOIN 
        {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
    LEFT JOIN 
        {$wpdb->prefix}samyar_user_disable_service uds ON s.id = uds.service_id
    WHERE 
        c.status = 1 
        AND (p.status = 1 OR s.api_provider_id = 0) 
        AND s.status = 1 
        AND uds.service_id IS NULL
    ";

        // ساخت ORDER BY به صورت امن
        $orderby_clauses = [];
        if (!empty($args['orderby']) && is_array($args['orderby'])) {
            foreach ($args['orderby'] as $column => $direction) {
                if (isset($allowed_orderby_columns[$column])) {
                    $direction = (strtoupper($direction) === 'DESC') ? 'DESC' : 'ASC';
                    $orderby_clauses[] = esc_sql($allowed_orderby_columns[$column]) . " {$direction}";
                }
            }
        }

        // ORDER BY پیش‌فرض
        if (empty($orderby_clauses)) {
            $orderby_clauses[] = 'c.name ASC, s.id ASC';
        }

        $sql .= " ORDER BY " . implode(', ', $orderby_clauses);

        // اجرای کوئری
        $results = $wpdb->get_results($sql, OBJECT);

        // بررسی خطاها
        if ($wpdb->last_error) {
            error_log('SQL Error in getServicesListByInfo: ' . $wpdb->last_error);
            return [];
        }

        return $results ?: [];
    }


	public static function get_service_info($service_id, $uid = 0) {
		// ۱. تبدیل ایمن به عدد صحیح
		$service_id = (int)$service_id;
		$uid        = (int)$uid;

		if ($service_id <= 0) {
			return false;
		}

		// ۲. بررسی کش (Object Cache) - معجزه برای پاسخگویی به هزاران درخواست
		// نسخه‌ی کش: با flush_info_cache() همه‌ی کلیدهای قبلی بی‌اعتبار می‌شوند
		$cache_ver = wp_cache_get('kando_srv_info_ver', 'kandopanel_api');
		if (false === $cache_ver) {
			$cache_ver = 1;
			wp_cache_set('kando_srv_info_ver', $cache_ver, 'kandopanel_api', 0);
		}
		$cache_key = "kando_srv_info_{$cache_ver}_{$service_id}_u{$uid}";
		$cached_data = wp_cache_get($cache_key, 'kandopanel_api');

		if (false !== $cached_data) {
			return $cached_data; // بازگشت اطلاعات از RAM در کسری از میلی‌ثانیه
		}

		global $wpdb;

		// ۳. کوئری بهینه شده با NOT EXISTS به جای LEFT JOIN
		$sql = $wpdb->prepare(
			"SELECT 
           s.id, s.name, s.cate_id, s.api_provider_id, s.api_service_id,
           s.manual_currency, s.price, s.original_price, s.gold_price,
           s.silver_price, s.bronze_price, s.gold_profit_rate,
           s.silver_profit_rate, s.bronze_profit_rate, s.disable_representation,
           s.representation_rates,
           s.min, s.max, s.type, s.description, s.dripfeed, s.refill,
           s.sort, s.add_type, s.profit_rate, s.gift_percent_quantity,
           p.base_currency AS provider_currency,
           soc.name AS brand
       FROM 
           {$wpdb->prefix}samyar_services s
       JOIN 
           {$wpdb->prefix}samyar_categories c ON s.cate_id = c.id
       LEFT JOIN 
           {$wpdb->prefix}samyar_social soc ON c.social_id = soc.id AND soc.status = 1
       LEFT JOIN 
           {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
       WHERE 
           s.id = %d 
           AND c.status = 1 
           AND (p.status = 1 OR s.api_provider_id = 0) 
           AND s.status = 1 
           AND NOT EXISTS (
               SELECT 1 FROM {$wpdb->prefix}samyar_user_disable_service uds 
               WHERE s.id = uds.service_id AND uds.uid = %d
           )",
			$service_id,
			$uid
		);

		$result = $wpdb->get_row($sql, OBJECT);

		if ($result) {
			// ذخیره در کش برای ۳۰۰ ثانیه (۵ دقیقه)
			wp_cache_set($cache_key, $result, 'kandopanel_api', 300);
			return $result;
		}

		return false;
	}

	/**
	 * بی‌اعتبار کردن کش get_service_info (بدون نیاز به wp_cache_flush_group)
	 */
	public static function flush_info_cache()
	{
		wp_cache_set('kando_srv_info_ver', microtime(true), 'kandopanel_api', 0);
	}

	/**
	 * نرمال‌سازی نوع سرویس: خالی یا ناموجود => 'default'، فاصله => _، حروف کوچک
	 */
	public static function normalize_type($type): string
	{
		$type = is_scalar($type) ? sanitize_key(str_replace(' ', '_', trim((string) $type))) : '';
		return $type === '' ? 'default' : $type;
	}

    public function get_api_service_ids_by_provider($provider_id) {
        global $wpdb;

        // نام جدول دیتابیس
        $table_name = $wpdb->prefix . 'samyar_services';

        // کوئری برای دریافت api_service_id مرتبط با api_provider_id مشخص شده
        $sql = $wpdb->prepare(
            "SELECT api_service_id 
         FROM $table_name 
         WHERE api_provider_id = %d",
            $provider_id
        );

        // اجرای کوئری و ذخیره نتایج در یک آرایه
        $results = $wpdb->get_col($sql);

        // برگرداندن نتایج به صورت آرایه
        return $results;
    }

    public function getServicesByProvider($provider_id) {
        global $wpdb;

        // نام جدول دیتابیس
        $table_name = $wpdb->prefix . 'samyar_services';

        // کوئری برای دریافت api_service_id مرتبط با api_provider_id مشخص شده
        $sql = $wpdb->prepare(
            "SELECT * 
         FROM $table_name 
         WHERE api_provider_id = %d",
            $provider_id
        );

        // اجرای کوئری و ذخیره نتایج در یک آرایه
        // برگرداندن نتایج به صورت آرایه
        return $wpdb->get_results($sql, OBJECT);
    }


    public function getUserServiceFavorites($user_id) {

        if(!$user_id){
            return [];
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'samyar_service_favorites';
        $user_favorites = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT service_id FROM $table_name WHERE user_id = %d",
                $user_id
            )
        );

        return $user_favorites;
    }

}