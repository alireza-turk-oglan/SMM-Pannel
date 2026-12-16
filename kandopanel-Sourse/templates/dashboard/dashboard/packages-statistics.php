<!--start tickets-->
<?php
// 1. کش کردن تابع دسترسی
$is_admin = samyar_is_admin();

if ($is_admin) {
	global $wpdb;

	// 2. کوئری یکپارچه برای شمارش تمام سطوح نمایندگی (جایگزین فراخوانی حلقه‌ای تابع)
	$rep_counts = $wpdb->get_row("
        SELECT 
            SUM(CASE WHEN m1.meta_value = '1' THEN 1 ELSE 0 END) as level_1,
            SUM(CASE WHEN m1.meta_value = '2' THEN 1 ELSE 0 END) as level_2,
            SUM(CASE WHEN m1.meta_value = '3' THEN 1 ELSE 0 END) as level_3
        FROM {$wpdb->usermeta} m1 
        INNER JOIN {$wpdb->usermeta} m2 ON m1.user_id = m2.user_id 
        WHERE m1.meta_key = 'representation_level' 
          AND m2.meta_key = 'giving_representation' AND m2.meta_value = '1'
    ");

	// 3. ساخت هش‌مپ برای دسترسی O(1) در حلقه
	$rep_counts_map = [
		'1' => (int) ($rep_counts->level_1 ?? 0),
		'2' => (int) ($rep_counts->level_2 ?? 0),
		'3' => (int) ($rep_counts->level_3 ?? 0),
	];
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-12">
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="elegant-icon icon_piechart"></i>
                    <h5 class="dashboard-posts-title"><?php _e("Agencies Statistics", SAMYAR_TEXT_DOMAIN); ?></h5>
                </div>
                <div class="dashboard-posts-list">
                    <div class="kt-row dashboard-boxs">
						<?php
						$level_array = [
							'1' => ['text' => __("Golden Representation", SAMYAR_TEXT_DOMAIN), 'icon' => "/svg/author_golden.svg", 'link' => admin_url('users.php?representation=1')],
							'2' => ['text' => __("Silver Representation", SAMYAR_TEXT_DOMAIN), 'icon' => "/svg/author_diamond.svg", 'link' => admin_url('users.php?representation=2')],
							'3' => ['text' => __("Bronze Representation", SAMYAR_TEXT_DOMAIN), 'icon' => "/svg/author_bronze.svg", 'link' => admin_url('users.php?representation=3')],
						];

						if (!empty($level_array)) {
							foreach ($level_array as $level => $val) {
								?>
                                <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                    <div class="dashboard-box dashboard-box-orders">
                                        <a class="dashboard-box-inner" href="<?= esc_url($val['link']) ?>" data-wpel-link="internal">
                                            <div class="d-flex align-items-center">
              <span class="stamp stamp-1 stamp-md bg-danger-gradient text-white mr-3">
              <img width="35px" style="margin-top: 7px;" src="<?= esc_url(SAMYAR_DIR_IMG . $val['icon']) ?>"/>
            </span>
                                                <div class="d-flex order-lg-2 ml-left">
                                                    <div class="ml-2 d-lg-block text-right">
                                                        <h4 class="m-0  number"><?= number_format_i18n($rep_counts_map[$level]) ?></h4>
                                                        <small class="text-muted "><?= esc_html($val['text']) ?></small>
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
<?php } ?>