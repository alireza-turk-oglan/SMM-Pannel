<div class="kt-row">
    <div class="column kt-col-xs-12 kt-col-md-12">
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <i class="elegant-icon icon_piechart"></i>
                <h5 class="dashboard-posts-title"><?php _e("Order statistics", SAMYAR_TEXT_DOMAIN); ?></h5>
            </div>
            <div class="dashboard-posts-list">
                <div class="kt-row dashboard-boxs">
                    <div class="kt-row dashboard-boxs">
						<?php
						// ======================================================================
						// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
						// نابودی فاجعه N+1 با حذف get_count_orders در حلقه
						// ======================================================================

						$status_array = order_status_array();

						if (!empty($status_array)) {
							// 1. کش کردن توابع و واکشی یکپارچه تعداد سفارشات (خارج از حلقه)
							$orders_counts = get_user_order_counts();
							$is_admin = samyar_is_admin();

							foreach ($status_array as $row_status) {
								if (!$is_admin && ($row_status === 'error' || $row_status === 'late_update_status' || $row_status === 'awaiting_action' || $row_status === 'custom_order')) {
									continue;
								}

								// 2. استفاده از هش‌مپ واکشی شده به جای کوئری زائد در هر سطر
								$count_val = (int) ($orders_counts[$row_status] ?? 0);

								switch ($row_status) {
									case 'all':
										$icon = "far fa-list-ul";
										$color = "button-light";
										break;
									case 'processing':
										$icon = "far fa-chart-line";
										$color = "button-light";
										break;
									case 'awaiting':
									case 'pending':
										$icon = "far fa-clock";
										$color = "button-blue";
										break;
									case 'inprogress':
										$icon = "far fa-spinner";
										$color = "button-default";
										break;
									case 'completed':
										$icon = "far fa-check";
										$color = "button-green";
										break;
									case 'partial':
										$icon = "far fa-hourglass-half";
										$color = "button-orange";
										break;
									case 'canceled':
										$icon = "far fa-times-circle";
										$color = "button-aqua";
										break;
									case 'refunded':
										$icon = "far fa-undo-alt";
										$color = "button-red";
										break;
									case 'error':
										$icon = "far fa-exclamation-triangle";
										$color = "button-red";
										break;
									case 'awaiting_action':
										$icon = "far fa-bell-exclamation";
										$color = "button-red";
										break;
									case 'awaiting_cancel':
										$icon = "far fa-alarm-snooze";
										$color = "button-red";
										break;
//                                    case 'late_update_status':
//                                        $icon = "far fa-calendar-exclamation";
//                                        $color = "button-red";
//                                        break;
									case 'custom_order':
										$icon = "far fa-hand-point-up";
										$color = "button-red";
										break;
									default:
										$icon = "";
										break;
								}

								// بررسی وجود استاتوس‌های خاص برای اعمال استایل
								$is_error = ($row_status === "error");
								$is_custom = ($row_status === "custom_order");
								$is_awaiting_action = ($row_status === "awaiting_action");

								$box_classes = "dashboard-box dashboard-box-orders";
								$box_classes .= ($is_error || $is_custom) ? " red_border" : "";
								$box_classes .= ($is_custom && $count_val > 0) ? " blink_me" : "";
								$box_classes .= ($is_error && $count_val > 0) ? " blink_me" : "";
								$box_classes .= $is_awaiting_action ? " yellow_border" : "";
								$box_classes .= ($is_awaiting_action && $count_val > 0) ? " blink_me" : "";

								?>
                                <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                    <div class="<?= esc_attr($box_classes) ?>">
                                        <a class="dashboard-box-inner"
                                           href="<?= esc_url(home_url('dashboard/?action=orders&status=' . $row_status)) ?>"
                                           data-wpel-link="internal">
                                            <div class="d-flex align-items-center">
              <span class="stamp stamp-1 stamp-md bg-danger-gradient text-white mr-3">
              <i class="<?= esc_attr($icon) ?>"></i>
            </span>
                                                <div class="d-flex order-lg-2 ml-left">
                                                    <div class="ml-2 d-lg-block text-right">
                                                        <h4 class="m-0  number"><?= number_format_i18n($count_val) ?></h4>
                                                        <small class="text-muted "><?= samyar_order_status_title($row_status) ?></small>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                </div>
							<?php }
						} ?>


                    </div>
                </div>
            </div>
        </div>
    </div>
</div>