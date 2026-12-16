<div class="kt-row">
    <div class="column kt-col-xs-12 kt-col-md-12">
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <i class="elegant-icon icon_piechart"></i>
                <h5 class="dashboard-posts-title"><?php _e("Statistics of refill orders", SAMYAR_TEXT_DOMAIN); ?></h5>
            </div>
            <div class="dashboard-posts-list">
                <div class="kt-row dashboard-boxs">
                    <div class="kt-row dashboard-boxs">
						<?php
						$status_array = refill_order_status_array();

						if (!empty($status_array)) {
							global $wpdb;

							// 1. کش کردن توابع دسترسی و کاربر
							$is_admin = samyar_is_admin();
							$is_normal_user = kando_is_normal_user();
							$current_user_id = get_current_user_id();

							// 2. کوئری یکپارچه برای شمارش تمام وضعیت‌های ریفیل
							$uid_condition = $is_normal_user ? $wpdb->prepare(" AND uid = %d", $current_user_id) : "";
							$counts = $wpdb->get_row("
                                SELECT 
                                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                                    SUM(CASE WHEN status = 'inprogress' THEN 1 ELSE 0 END) as inprogress,
                                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                                    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error,
                                    SUM(CASE WHEN status = 'awaiting_action' THEN 1 ELSE 0 END) as awaiting_action,
                                    COUNT(id) as all_statuses
                                FROM {$wpdb->prefix}samyar_refill 
                                WHERE 1=1 {$uid_condition}
                            ");

							// 3. ساخت هش‌مپ برای دسترسی O(1) در حلقه
							$counts_map = [
								'pending'         => (int) ($counts->pending ?? 0),
								'inprogress'      => (int) ($counts->inprogress ?? 0),
								'completed'       => (int) ($counts->completed ?? 0),
								'rejected'        => (int) ($counts->rejected ?? 0),
								'error'           => (int) ($counts->error ?? 0),
								'awaiting_action' => (int) ($counts->awaiting_action ?? 0),
								'all'             => (int) ($counts->all_statuses ?? 0),
							];

							foreach ($status_array as $row_status) {
								if (!$is_admin && $row_status === 'error') {
									continue;
								}

								$count_val = $counts_map[$row_status] ?? 0;

								switch ($row_status) {
									case 'all':
										$icon = "far fa-list-ul";
										$color = "button-light";
										break;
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
									case 'rejected':
										$icon = "far fa-times-circle";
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
									default:
										$icon = "";
										break;
								}

								$is_error = ($row_status === "error");
								$is_awaiting = ($row_status === "awaiting_action");

								$box_classes = "dashboard-box dashboard-box-orders";
								$box_classes .= $is_error ? " red_border" : "";
								$box_classes .= ($is_error && $count_val > 0) ? " blink_me" : "";
								$box_classes .= $is_awaiting ? " yellow_border" : "";
								$box_classes .= ($is_awaiting && $count_val > 0) ? " blink_me" : "";
								?>
                                <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                    <div class="<?= esc_attr($box_classes) ?>">
                                        <a class="dashboard-box-inner"
                                           href="<?= esc_url(home_url('dashboard/?action=refill&status=' . $row_status)) ?>"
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