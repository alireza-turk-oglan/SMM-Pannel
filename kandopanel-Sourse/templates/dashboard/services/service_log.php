<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM و کاهش ۳۰ کوئری شمارش به ۱ کوئری (Compensating Count Query)
// ======================================================================

global $wpdb;

// 1. امن‌سازی ورودی و جایگزینی Service::find با کوئری بومی (فقط name)
$service_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$services_table = $wpdb->prefix . 'samyar_services';
$service = $wpdb->get_row($wpdb->prepare("SELECT id, name FROM {$services_table} WHERE id = %d", $service_id));

// 2. کوئری یکپارچه برای شمارش تمام وضعیت‌های سفارشات این سرویس (جایگزینی ۱۰ کوئری)
$orders_table = $wpdb->prefix . 'samyar_orders';
$service_counts = $wpdb->get_row($wpdb->prepare("
    SELECT 
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
        SUM(CASE WHEN status = 'inprogress' THEN 1 ELSE 0 END) as inprogress,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) as partial,
        SUM(CASE WHEN status = 'canceled' THEN 1 ELSE 0 END) as canceled,
        SUM(CASE WHEN status = 'refunded' THEN 1 ELSE 0 END) as refunded,
        SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error,
        SUM(CASE WHEN status = 'awaiting' THEN 1 ELSE 0 END) as awaiting,
        SUM(CASE WHEN status = 'awaiting_action' THEN 1 ELSE 0 END) as awaiting_action,
        SUM(CASE WHEN status = 'awaiting_cancel' THEN 1 ELSE 0 END) as awaiting_cancel,
        SUM(CASE WHEN status = 'late_update_status' THEN 1 ELSE 0 END) as late_update_status,
        SUM(CASE WHEN status = 'custom_order' THEN 1 ELSE 0 END) as custom_order,
        SUM(CASE WHEN status <> 'awaiting' THEN 1 ELSE 0 END) as all_statuses
    FROM {$orders_table} 
    WHERE service_id = %d AND (service_type <> 'subscriptions' OR service_type IS NULL) AND is_drip_feed <> 1
", $service_id));

$service_counts_map = [
	'all'                => (int) ($service_counts->all_statuses ?? 0),
	'pending'            => (int) ($service_counts->pending ?? 0),
	'processing'         => (int) ($service_counts->processing ?? 0),
	'inprogress'         => (int) ($service_counts->inprogress ?? 0),
	'completed'          => (int) ($service_counts->completed ?? 0),
	'partial'            => (int) ($service_counts->partial ?? 0),
	'canceled'           => (int) ($service_counts->canceled ?? 0),
	'refunded'           => (int) ($service_counts->refunded ?? 0),
	'error'              => (int) ($service_counts->error ?? 0),
	'awaiting'           => (int) ($service_counts->awaiting ?? 0),
	'awaiting_action'    => (int) ($service_counts->awaiting_action ?? 0),
	'awaiting_cancel'    => (int) ($service_counts->awaiting_cancel ?? 0),
	'late_update_status' => (int) ($service_counts->late_update_status ?? 0),
	'custom_order'       => (int) ($service_counts->custom_order ?? 0),
];

// 3. کش کردن شمارش‌های گلوبال (جایگزینی فراخوانی مکرر get_count_orders در حلقه)
$global_error_count = get_count_orders('error');
$global_awaiting_action_count = get_count_orders('awaiting_action');

$is_normal_user = kando_is_normal_user();
?>

<div class="kt-row">
    <div class="column kt-col-xs-12 kt-col-md-12">
		<?php kando_show_alerts('credit'); ?>
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <i class="fal fa-clipboard-list"></i>
                <h5 class="dashboard-posts-title"><?php _e('Service Report "', SAMYAR_TEXT_DOMAIN); ?><?php echo esc_html($service->name ?? ''); ?>"</h5>
            </div>
            <div class="dashboard-posts-list">
                <div class="kt-row">

                    <div class="column kt-col-md-12">
                        <!-- آمار سفارشات -->
                        <style>
                            @-webkit-keyframes pulse-1 {
                                0% { -webkit-box-shadow: 0 0 0 0 rgba(115, 103, 240, 0.4); }
                                70% { -webkit-box-shadow: 0 0 0 10px rgba(115, 103, 240, 0); }
                                100% { -webkit-box-shadow: 0 0 0 0 rgba(115, 103, 240, 0); }
                            }
                            @-webkit-keyframes pulse-2 {
                                0% { -webkit-box-shadow: 0 0 0 0 rgba(255, 159, 67, 0.4); }
                                70% { -webkit-box-shadow: 0 0 0 10px rgba(255, 159, 67, 0); }
                                100% { -webkit-box-shadow: 0 0 0 0 rgba(255, 159, 67, 0); }
                            }
                            @-webkit-keyframes pulse-3 {
                                0% { -webkit-box-shadow: 0 0 0 0 rgba(234, 84, 85, 0.4); }
                                70% { -webkit-box-shadow: 0 0 0 10px rgba(234, 84, 85, 0); }
                                100% { -webkit-box-shadow: 0 0 0 0 rgba(234, 84, 85, 0); }
                            }
                            @-webkit-keyframes pulse-4 {
                                0% { -webkit-box-shadow: 0 0 0 0 rgba(40, 199, 111, 0.4); }
                                70% { -webkit-box-shadow: 0 0 0 10px rgba(40, 199, 111, 0); }
                                100% { -webkit-box-shadow: 0 0 0 0 rgba(40, 199, 111, 0); }
                            }
                            .align-items-center {
                                -ms-flex-align: center !important;
                                align-items: center !important;
                                display: flex;
                                justify-content: center;
                            }
                            .d-flex { display: -ms-flexbox !important; display: flex !important; }
                            .dashboard-box-orders .stamp-1 {
                                background: rgba(115, 103, 240, .15) !important;
                                border-radius: 100%;
                                border: 1px solid rgba(115, 103, 240, .25);
                                animation: 2s pulse-1 infinite;
                            }
                            .dashboard-box-orders .stamp { color: #6b6b6b; font-size: 30px; background: #fff; }
                            .dashboard-box-orders .stamp-md {
                                min-width: 3.5rem !important;
                                height: 3.5rem !important;
                                line-height: 3.8rem !important;
                            }
                            .stamp {
                                color: #fff;
                                background: #868e96;
                                display: inline-block;
                                min-width: 2rem;
                                height: 2rem;
                                padding: 0 .25rem;
                                line-height: 2rem;
                                text-align: center;
                                border-radius: 3px;
                                font-weight: 600;
                            }
                            .text-white { color: #fff !important; }
                            .ml-auto, .mx-auto { margin-right: auto !important; }
                            .order-lg-2 { -ms-flex-order: 2; order: 2; }
                            .text-right { text-align: left !important; }
                            .ml-2, .mx-2 { margin-right: 0.5rem !important; }
                            .d-lg-block { display: block !important; }
                            .dashboard-box-orders .number { font-size: 20px; font-weight: 500; }
                            .m-0 { margin: 0 !important; }
                            .text-muted { color: #9aa0ac !important; }
                            small, .small { font-size: 87.5%; font-weight: 400; }
                            small { font-size: 80%; }
                            .dashboard-box-orders .stamp-1 .feather, .dashboard-box-orders .stamp-1 .far { color: #7367F0 !important; }
                            .dashboard-box-orders {
                                border: 1px solid #e1e1e1;
                                border-radius: .2rem;
                                -webkit-box-shadow: 0 4px 25px 0 rgba(0, 0, 0, .1);
                                box-shadow: 0 4px 25px 0 rgba(0, 0, 0, .1);
                                -webkit-transition: all .3s ease-in-out;
                                -o-transition: all .3s ease-in-out;
                                -moz-transition: all .3s ease-in-out;
                                transition: all .3s ease-in-out;
                                position: relative;
                                width: 100%;
                            }
                            .blink_me { animation: blinker 1s linear infinite; }
                            @keyframes blinker { 50% { opacity: 0; } }
                            .red_border { border: 1px solid #cc0909; }
                            .yellow_border { border: 1px solid #ffd04a; }
                        </style>
                        <div class="kt-row dashboard-boxs">
							<?php
							$status_array = order_status_array();
							if (!empty($status_array)) {
								foreach ($status_array as $row_status) {
									if ($is_normal_user && ($row_status === 'error' || $row_status === 'late_update_status' || $row_status === 'awaiting_action')) {
										continue;
									}

									switch ($row_status) {
										case 'all': $icon = "far fa-list-ul"; $color = "button-light"; break;
										case 'processing': $icon = "far fa-chart-line"; $color = "button-light"; break;
										case 'awaiting':
										case 'pending': $icon = "far fa-clock"; $color = "button-blue"; break;
										case 'inprogress': $icon = "far fa-spinner"; $color = "button-default"; break;
										case 'completed': $icon = "far fa-check"; $color = "button-green"; break;
										case 'partial': $icon = "far fa-hourglass-half"; $color = "button-orange"; break;
										case 'canceled': $icon = "far fa-times-circle"; $color = "button-aqua"; break;
										case 'refunded': $icon = "far fa-undo-alt"; $color = "button-red"; break;
										case 'error': $icon = "far fa-exclamation-triangle"; $color = "button-red"; break;
										case 'awaiting_action': $icon = "far fa-bell-exclamation"; $color = "button-red"; break;
										case 'awaiting_cancel': $icon = "far fa-alarm-snooze"; $color = "button-red"; break;
										case 'late_update_status': $icon = "far fa-calendar-exclamation"; $color = "button-red"; break;
										case 'custom_order': $icon = "far fa-hand-point-up"; $color = "button-red"; break;
										default: $icon = ""; $color = "button-light"; break;
									}

									// استفاده از مقادیر کش شده از کوئری یکپارچه
									$service_count_val = $service_counts_map[$row_status] ?? 0;

									$box_classes = "dashboard-box dashboard-box-orders";
									if ($row_status === "error") {
										$box_classes .= " red_border";
										if ($global_error_count > 0) {
											$box_classes .= " blink_me";
										}
									}
									if ($row_status === "awaiting_action") {
										$box_classes .= " yellow_border";
										if ($global_awaiting_action_count > 0) {
											$box_classes .= " blink_me";
										}
									}
									?>
                                    <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                        <div class="<?php echo esc_attr($box_classes); ?>">
                    <span class="dashboard-box-inner">
                        <div class="d-flex align-items-center">
              <span class="stamp stamp-1 stamp-md bg-danger-gradient text-white mr-3">
              <i class="<?php echo esc_attr($icon); ?>"></i>
            </span>
                            <div class="d-flex order-lg-2 ml-left">
                                <div class="ml-2 d-lg-block text-right">
                                    <h4 class="m-0 text-right number"><?php echo esc_html($service_count_val); ?></h4>
                                    <small class="text-muted "><?php echo esc_html(samyar_order_status_title($row_status)); ?></small>
                                </div>
                            </div>
                        </div>
                    </span>
                                        </div>
                                    </div>
								<?php }
							} ?>
                        </div>
                        <!-- اتمام آمار سفارشات -->
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>