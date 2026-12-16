<?php

use kandopanel\packageController;

if (!class_exists('WP_List_Table')) {
	require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

class Purchased_Packages_List_Table extends WP_List_Table
{
	public function __construct()
	{
		parent::__construct([
			'singular' => 'package', // ★★ اصلاح شد: نام غیرقابل ترجمه و ثابت
			'plural'   => 'packages', // ★★ اصلاح شد: نام غیرقابل ترجمه و ثابت
			'ajax'     => false
		]);
	}

	public function get_columns()
	{
		$columns = [
			'cb'           => '<input type="checkbox" />',
			'package_id'   => __('Package', 'samyar'),
			'user'         => __('User', 'samyar'),
			'email'        => __('Email', 'samyar'),
			'mobile'       => __('Mobile', 'samyar'),
			'amount'       => __('Amount', 'samyar'),
			'start_date'   => __('Start Date', 'samyar'),
			'end_date'     => __('End Date', 'samyar'),
			'status'       => __('Status', 'samyar'),
		];
		return $columns;
	}

	public function column_default($item, $column_name)
	{
		switch ($column_name) {
			case 'email':
				// ایمیل را مستقیماً از آیتم برمی‌گردانیم (چون قبلاً AS email زدیم)
				return $item['email'];

			case 'amount':
				// از تابع قدرتمند kandoFormatPrice برای فرمت‌بندی کامل استفاده می‌کنیم
				// و خروجی مربوط به ارز پایه سایت را نمایش می‌دهیم.
				$formatted_price_data = \samyar\priceController::kandoFormatPrice((float)$item['amount'], false); // رند کردن غیرفعال است تا مبلغ دقیق نمایش داده شود
				return $formatted_price_data['price_formatted'];

			case 'start_date':
			case 'end_date':
				return !empty($item[$column_name]) ? date_i18n(get_option('date_format'), strtotime($item[$column_name])) : '—';

			default:
				// این خط را برای دیباگ می‌توانید نگه دارید یا حذف کنید
				// return print_r($item, true);
				return ''; // بهتر است در حالت پیش‌فرض چیزی نمایش داده نشود
		}
	}

	protected function get_views()
	{
		global $wpdb;
		$table_name = $wpdb->prefix . 'samyar_package_order';
		$current = isset($_GET['package_filter']) ? $_GET['package_filter'] : '';
		$status_current = isset($_GET['status_filter']) ? $_GET['status_filter'] : '';

		$total_items = $wpdb->get_var("SELECT COUNT(id) FROM $table_name");
		$views['all'] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			remove_query_arg(['package_filter', 'status_filter']),
			($current === '' && $status_current === '') ? ' class="current"' : '',
			__('All', 'samyar'),
			$total_items
		);

		$package_names = [
			'1' => __('Gold', 'samyar'),
			'2' => __('Silver', 'samyar'),
			'3' => __('Bronze', 'samyar')
		];

		foreach ($package_names as $id => $name) {
			$count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM $table_name WHERE package_id = %d", $id));

			if ($count > 0) {
				$views[$id] = sprintf(
					'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
					add_query_arg('package_filter', $id),
					($current == $id) ? ' class="current"' : '',
					$name,
					$count
				);
			}
		}

		$successful_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM $table_name WHERE status = %d", 1));
		$views['successful'] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			add_query_arg('status_filter', '1'),
			($status_current === '1') ? ' class="current"' : '',
			__('Successful', 'samyar'),
			$successful_count
		);

		$unsuccessful_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM $table_name WHERE status = %d", 0));
		$views['unsuccessful'] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			add_query_arg('status_filter', '0'),
			($status_current === '0') ? ' class="current"' : '',
			__('Unsuccessful', 'samyar'),
			$unsuccessful_count
		);

		return $views;
	}

	public function column_cb($item)
	{
		return sprintf(
			'<input type="checkbox" name="%1$s[]" value="%2$s" />',
			$this->_args['singular'],
			$item['id']
		);
	}

	function get_bulk_actions() {
		$actions = array(
			'delete' => __('Delete', 'samyar')
		);
		return $actions;
	}

	public function column_package_id($item)
	{
		$package_names = [
			'1' => __('Gold', 'samyar'),
			'2' => __('Silver', 'samyar'),
			'3' => __('Bronze', 'samyar'),
		];
		return isset($package_names[$item['package_id']]) ? $package_names[$item['package_id']] : __('Unknown', 'samyar');
	}

	public function column_status($item)
	{
		// از تابع کمکی که قبلا ساخته‌ایم برای نمایش وضعیت هوشمند استفاده می‌کنیم
		// WP_List_Table یک آرایه به ما می‌دهد، اما تابع ما یک آبجکت انتظار دارد، پس آن را تبدیل می‌کنیم
		return packageController::getInstance()->kando_get_package_display_status( (object) $item );
	}

	public function column_user($item)
	{
		// ساخت nonce منحصر به فرد برای هر آیتم
		$delete_nonce = wp_create_nonce('delete_package_' . $item['id']);

		$actions = [
//			'edit'   => sprintf('<a href="#" class="edit-package" data-id="%d">%s</a>', $item['id'], __('Edit', 'samyar')),
			'delete' => sprintf(
				'<a href="?page=%s&action=delete&package=%d&_wpnonce=%s">%s</a>',
				esc_attr($_REQUEST['page']),
				$item['id'],
				$delete_nonce, // استفاده از nonce جدید
				__('Delete', 'samyar')
			),
		];

		return sprintf('%1$s %2$s', $item['display_name'], $this->row_actions($actions));
	}

	public function column_mobile($item) {
		// دیگر نیازی به کوئری نیست، چون موبایل در خود آیتم وجود دارد
		return !empty($item['mobile']) ? $item['mobile'] : '—';
	}

	public function prepare_items()
	{
		global $wpdb;
		$table_name = $wpdb->prefix . 'samyar_package_order';
		$users_table = $wpdb->users;
		$usermeta_table = $wpdb->usermeta;

		$per_page = 20;
		$columns = $this->get_columns();
		$hidden = [];
		$sortable = $this->get_sortable_columns();
		$this->_column_headers = [$columns, $hidden, $sortable];

		$this->process_bulk_action();
		$this->process_single_action();

		$current_page = $this->get_pagenum();
		$offset = ($current_page - 1) * $per_page;

		$select = "SELECT p.*, u.user_login, u.display_name, u.user_email AS email, um_mobile.meta_value AS mobile";
		$from = "FROM {$table_name} p 
         LEFT JOIN {$users_table} u ON p.uid = u.ID
         LEFT JOIN {$usermeta_table} um_mobile ON p.uid = um_mobile.user_id AND um_mobile.meta_key = 'mobile'";
		$where_clauses = [];
		$params = [];

		if (isset($_GET['package_filter']) && !empty($_GET['package_filter'])) {
			$where_clauses[] = "p.package_id = %d";
			$params[] = absint($_GET['package_filter']);
		}
		if (isset($_GET['status_filter']) && $_GET['status_filter'] !== '') {
			$where_clauses[] = "p.status = %d";
			$params[] = absint($_GET['status_filter']);
		}

		if (!empty($_GET['s'])) {
			$search = '%' . $wpdb->esc_like(sanitize_text_field($_GET['s'])) . '%';

			// ★★ خط زیر حذف شود چون JOIN تکراری و اشتباه است ★★
			// $from .= " LEFT JOIN {$usermeta_table} um ON u.ID = um.user_id AND um.meta_key = 'mobile'";

			// در شرط WHERE از um_mobile که از قبل وجود دارد استفاده کنید
			$where_clauses[] = "(u.user_login LIKE %s OR u.user_email LIKE %s OR um_mobile.meta_value LIKE %s)";
			$params[] = $search;
			$params[] = $search;
			$params[] = $search;
		}


		$where = !empty($where_clauses) ? " WHERE " . implode(' AND ', $where_clauses) : '';
		$count_query = "SELECT COUNT(DISTINCT p.id) {$from} {$where}";

		if (!empty($params)) {
			$total_items = $wpdb->get_var($wpdb->prepare($count_query, $params));
		} else {
			$total_items = $wpdb->get_var($count_query);
		}

		$this->set_pagination_args([
			'total_items' => $total_items,
			'per_page'    => $per_page,
		]);

		$orderby = isset($_GET['orderby']) && array_key_exists($_GET['orderby'], $this->get_sortable_columns()) ? esc_sql($_GET['orderby']) : 'id';
		$order = isset($_GET['order']) && in_array(strtoupper($_GET['order']), ['ASC', 'DESC']) ? esc_sql($_GET['order']) : 'DESC';

		$data_query = "{$select} {$from} {$where} GROUP BY p.id ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$final_params = array_merge($params, [$per_page, $offset]);

		$this->items = $wpdb->get_results($wpdb->prepare($data_query, $final_params), ARRAY_A);
	}

	public function process_single_action() {
		// اطمینان حاصل کنید که یک اکشن و شناسه معتبر وجود دارد
		if ('delete' === $this->current_action() && !empty($_GET['package']) && !is_array($_GET['package'])) {

			$package_id = absint($_GET['package']);
			$nonce = esc_attr($_REQUEST['_wpnonce']);

			// بررسی nonce منحصر به فرد مربوط به همین آیتم
			if (!wp_verify_nonce($nonce, 'delete_package_' . $package_id)) {
				// استفاده از پیام خطای استاندارد وردپرس
				wp_die(__('Security check failed. Please try again.', 'samyar'), __('Error', 'samyar'), ['response' => 403]);
			}

			// اگر nonce معتبر بود، آیتم را حذف کن
			global $wpdb;
			$table_name = $wpdb->prefix . 'samyar_package_order';
			$wpdb->delete($table_name, ['id' => $package_id], ['%d']);
		}
	}

	public function process_bulk_action() {
		// فقط زمانی اکشن را پردازش کن که واقعا یک فرم حذف دسته‌جمعی ارسال شده باشد
		if ('delete' === $this->current_action() && isset($_REQUEST['package']) && is_array($_REQUEST['package'])) {

			// nonce حذف دسته‌جمعی را فقط در همین حالت بررسی کن
			check_admin_referer('bulk-' . $this->_args['plural']);

			$package_ids = array_map('absint', $_REQUEST['package']);

			global $wpdb;
			$table_name = $wpdb->prefix . 'samyar_package_order';

			foreach ($package_ids as $id) {
				$wpdb->delete($table_name, ['id' => $id], ['%d']);
			}
		}
	}

	public function get_sortable_columns() {
		$sortable_columns = [
			'package_id' => ['package_id', true],
			'user'       => ['display_name', false],
			'email'      => ['email', false],
			'amount'     => ['amount', false],
			'start_date' => ['start_date', true],
			'end_date'   => ['end_date', true],
			'status'     => ['status', true],
		];
		return $sortable_columns;
	}
}