<?php
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}

class Kando_API_Log_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct( [
			'singular' => __( 'Log', SAMYAR_TEXT_DOMAIN ),
			'plural'   => __( 'Logs', SAMYAR_TEXT_DOMAIN ),
			'ajax'     => false
		] );
	}

	/**
	 * افزودن فیلترهای دراپ‌دان
	 * این تابع توسط display() فراخوانی می‌شود
	 */
	protected function extra_tablenav( $which ) {
		// فیلترها فقط در بالای جدول نمایش داده شوند
		if ( $which !== 'top' ) {
			return;
		}

		$filter_type = isset( $_REQUEST['filter_log_type'] ) ? sanitize_text_field( $_REQUEST['filter_log_type'] ) : '';
		$filter_status = isset( $_REQUEST['filter_status'] ) ? sanitize_text_field( $_REQUEST['filter_status'] ) : '';
		?>
        <div class="alignleft actions">
            <select name="filter_log_type">
                <option value=""><?php _e( 'All Types', SAMYAR_TEXT_DOMAIN ); ?></option>
                <option value="api" <?php selected( $filter_type, 'api' ); ?>><?php _e( 'API', SAMYAR_TEXT_DOMAIN ); ?></option>
                <option value="sms" <?php selected( $filter_type, 'sms' ); ?>><?php _e( 'SMS', SAMYAR_TEXT_DOMAIN ); ?></option>
                <option value="gateway" <?php selected( $filter_type, 'gateway' ); ?>><?php _e( 'Gateway', SAMYAR_TEXT_DOMAIN ); ?></option>
                <option value="webhook" <?php selected( $filter_type, 'webhook' ); ?>><?php _e( 'Webhook Inbound', SAMYAR_TEXT_DOMAIN ); ?></option>
                <option value="webhook_outbound" <?php selected( $filter_type, 'webhook_outbound' ); ?>><?php _e( 'Webhook Outbound', SAMYAR_TEXT_DOMAIN ); ?></option>
            </select>

            <select name="filter_status">
                <option value=""><?php _e( 'All Statuses', SAMYAR_TEXT_DOMAIN ); ?></option>
                <option value="success" <?php selected( $filter_status, 'success' ); ?>><?php _e( 'Success', SAMYAR_TEXT_DOMAIN ); ?></option>
                <option value="error" <?php selected( $filter_status, 'error' ); ?>><?php _e( 'Error', SAMYAR_TEXT_DOMAIN ); ?></option>
            </select>

			<?php submit_button( __( 'Filter' ), 'button', 'filter_action', false, [ 'id' => 'post-query-submit' ] ); ?>
        </div>
		<?php
	}

	/**
	 * تعریف ستون‌ها
	 */
	public function get_columns() {
		return [
			'log_date'      => __( 'Date', SAMYAR_TEXT_DOMAIN ),
			'log_type'      => __( 'Type', SAMYAR_TEXT_DOMAIN ),
			'provider'      => __( 'Provider / URL', SAMYAR_TEXT_DOMAIN ),
			'service_id'    => __( 'Order ID', SAMYAR_TEXT_DOMAIN ),
			'status'        => __( 'Status', SAMYAR_TEXT_DOMAIN ),
			'request_data'  => __( 'Request', SAMYAR_TEXT_DOMAIN ),
			'response_data' => __( 'Response', SAMYAR_TEXT_DOMAIN ),
		];
	}

	/**
	 * نحوه نمایش محتوای هر ستون
	 */
	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'log_date':
				return !empty($item[$column_name]) ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item[$column_name])) : '—';
			case 'log_type':
				// این بخش ویرایش شود
				$type_text = 'API'; // پیش‌فرض
				$color     = '#2563eb';
				if ($item[$column_name] === 'sms') {
					$type_text = 'SMS';
				} elseif ($item[$column_name] === 'gateway') {
					$type_text = 'Gateway';
				} elseif ($item[$column_name] === 'webhook') {
					$type_text = 'Webhook';
					$color = '#f59e0b'; // نارنجی برای وبهوک
				} elseif ($item[$column_name] === 'webhook_outbound') {
					$type_text = 'Webhook Sent';
					$color = '#059669'; // سبز تیره برای ارسالی‌ها
				}
				return '<strong style="background: '.$color.'; color: white; padding: 3px 8px; border-radius: 4px; font-size: 11px;">' . $type_text . '</strong>';
			case 'provider':
				return '<code>' . esc_html($item[$column_name]) . '</code>';
			case 'service_id':
				return $item[ $column_name ] ? esc_html($item[ $column_name ]) : '---';
			case 'status':
				$status_class = $item[ $column_name ] === 'success' ? 'color: #28a745;' : 'color: #dc3545;';
				return '<strong style="' . $status_class . '">' . esc_html(ucfirst($item[ $column_name ])) . '</strong>';
			case 'request_data':
			case 'response_data':
				$data = $item[ $column_name ];
				if (empty($data)) return '---';
				$json_data = json_decode($data, true);

				// اگر پیام خطا بود، فقط پیام را نشان بده
				if ($column_name === 'response_data' && $item['status'] === 'error' && isset($item['error_message'])) {
					return '<span style="color: #dc3545;">' . esc_html($item['error_message']) . '</span><br><details><summary>' . __('Show Full Response', SAMYAR_TEXT_DOMAIN) . '</summary><pre style="white-space: pre-wrap; word-break: break-all; max-height: 200px; overflow-y: auto;">' . esc_html(print_r($json_data, true)) . '</pre></details>';
				}

				return '<details><summary>' . __('View Data', SAMYAR_TEXT_DOMAIN) . '</summary><pre style="white-space: pre-wrap; word-break: break-all; max-height: 200px; overflow-y: auto;">' . esc_html(print_r($json_data, true)) . '</pre></details>';

			default:
				return print_r( $item, true );
		}
	}

	/**
	 * آماده‌سازی آیتم‌ها (واکشی از دیتابیس، جستجو و فیلتر)
	 */
	public function prepare_items() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'samyar_api_logs';

		$per_page = 20;
		$columns = $this->get_columns();
		$hidden = [];
		$sortable = [];
		$this->_column_headers = [ $columns, $hidden, $sortable ];

		$current_page = $this->get_pagenum();
		$offset = ( $current_page - 1 ) * $per_page;

		// --- شروع منطق جدید جستجو و فیلتر ---
		$where = []; // آرایه‌ای برای نگهداری تمام شروط WHERE

		// بخش جستجو (Search Box)
		if ( ! empty( $_REQUEST['s'] ) ) {
			$search_term = sanitize_text_field( $_REQUEST['s'] );
			$search_like = '%' . $wpdb->esc_like( $search_term ) . '%';

			$search_conditions = [];

			// اگر کاربر عدد وارد کرد، در شناسه سرویس هم بگرد
			if ( is_numeric( $search_term ) ) {
				$search_conditions[] = $wpdb->prepare( "service_id = %d", (int) $search_term );
			}

			// همیشه در ستون‌های متنی بگرد (برای جستجوی لینک، ارائه‌دهنده، موبایل در دیتا و...)
			$search_conditions[] = $wpdb->prepare( "provider LIKE %s", $search_like );
			$search_conditions[] = $wpdb->prepare( "request_url LIKE %s", $search_like );
			$search_conditions[] = $wpdb->prepare( "request_data LIKE %s", $search_like ); // لینک‌ها اینجا هستند
			$search_conditions[] = $wpdb->prepare( "response_data LIKE %s", $search_like );
			$search_conditions[] = $wpdb->prepare( "error_message LIKE %s", $search_like );

			// همه‌ی شرط‌های جستجو را با OR ترکیب کن
			$where[] = "(" . implode( " OR ", $search_conditions ) . ")";
		}

		// بخش فیلتر نوع لاگ (Type Filter)
		if ( ! empty( $_REQUEST['filter_log_type'] ) ) {
			$where[] = $wpdb->prepare( "log_type = %s", sanitize_text_field($_REQUEST['filter_log_type']) );
		}

		// بخش فیلتر وضعیت (Status Filter)
		if ( ! empty( $_REQUEST['filter_status'] ) ) {
			$where[] = $wpdb->prepare( "status = %s", sanitize_text_field($_REQUEST['filter_status']) );
		}

		// همه‌ی شرط‌ها را با AND ترکیب کن
		$where_clause = ! empty( $where ) ? ' WHERE ' . implode( ' AND ', $where ) : '';
		// --- پایان منطق جدید ---

		// اجرای کوئری برای گرفتن تعداد کل آیتم‌ها
		$total_items = $wpdb->get_var( "SELECT COUNT(log_id) FROM $table_name $where_clause" );

		// اجرای کوئری اصلی برای گرفتن داده‌های صفحه فعلی
		$this->items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM $table_name $where_clause ORDER BY log_id DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			), ARRAY_A
		);

		// تنظیمات صفحه‌بندی
		$this->set_pagination_args( [
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => ceil( $total_items / $per_page )
		] );
	}
}