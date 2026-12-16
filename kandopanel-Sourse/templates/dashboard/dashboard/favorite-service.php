<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\priceController;

// ۱. دریافت داده‌های کامل سرویس‌ها
$bestselling_services = \samyar\serviceController::getInstance()->get_bestselling_services_data();

// ۲. آماده‌سازی برای محاسبه قیمت‌ها
$user_id = get_current_user_id();
$prices = priceController::calculatePricesBatch($bestselling_services, $user_id);

// ۳. کش کردن تابع is_rtl خارج از حلقه (جلوگیری از Call Overhead مکرر)
$is_rtl = is_rtl();

// ۴. Pre-fetching و فیلتر کردن توضیحات سرویس‌ها قبل از حلقه
// تابع kando_filter_description حاوی wp_kses است و در حلقه فاجعه CPU می‌سازد
$filtered_descs = [];
if (!empty($bestselling_services)) {
	foreach ($bestselling_services as $service) {
		if (!empty($service->description)) {
			$filtered_descs[$service->id] = kando_filter_description($service->description);
		}
	}
}
?>
<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title"><?php _e('Popular Services (last 30 days)', SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list">
		<?php
		if (count($bestselling_services) > 0):
			?>

            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <h5 class="dashboard-posts-title">
                        🏆 &nbsp; <?php _e("Bestselling Services", SAMYAR_TEXT_DOMAIN); ?>
                    </h5>
                </div>
                <div class="dashboard-posts-list">
                    <table class="shop_table shop_table_responsive">
                        <thead>
                        <tr>
                            <th><span class="nobr">#</span></th>
                            <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Name", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Price per 1000", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <!--                            <th><span class="nobr">--><?php //_e("Total Orders", SAMYAR_TEXT_DOMAIN); ?><!--</span></th>-->
                            <th><span class="nobr"><?php _e("Min/Max", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        </tr>
                        </thead>
                        <tbody>
						<?php
						$rank = 1;
						foreach ($bestselling_services as $service):
							?>
                            <tr id="service-<?php echo esc_attr($service->id); ?>">
                                <td data-title="#">
									<?php echo $rank++; ?>
                                </td>
                                <td data-title="<?php _e("ID", SAMYAR_TEXT_DOMAIN); ?>">
									<?php echo esc_attr($service->id); ?>
                                </td>
                                <td data-title="<?php _e("Name", SAMYAR_TEXT_DOMAIN); ?>">
									<?php echo esc_html($service->name); ?>
                                </td>
                                <td data-title="<?php _e("Price per 1000", SAMYAR_TEXT_DOMAIN); ?>">
									<?php echo esc_html($prices[$service->id]['price_for_show_formatted']); ?>
                                </td>
                                <!--
                                <td data-title="<?php _e("Total Orders", SAMYAR_TEXT_DOMAIN); ?>">
                                    <?php echo number_format_i18n((int)$service->order_count); ?>
                                </td>
                                -->
                                <td data-title="<?php _e("Min/Max", SAMYAR_TEXT_DOMAIN); ?>">
									<?php if($is_rtl){ ?>
										<?php echo number_format_i18n((int)$service->max); ?>/<?php echo number_format_i18n((int)$service->min); ?>
									<?php }else{ ?>
										<?php echo number_format_i18n((int)$service->min); ?>/<?php echo number_format_i18n((int)$service->max); ?>
									<?php } ?>
                                </td>
                                <td data-title="<?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?>">
									<?php if (!empty($filtered_descs[$service->id])): ?>
                                        <span class="kt-modal-button button button-blue samyar-show-description-service"
                                              data-modal="show-description"
                                              data-desc="<?php echo esc_attr($filtered_descs[$service->id]); ?>"
                                              data-id="<?php echo esc_attr($service->id); ?>"><?php _e("Description", SAMYAR_TEXT_DOMAIN); ?></span>
									<?php endif; ?>
                                    <a href="<?php echo esc_attr(home_url('dashboard/?action=orders&section=new&service-id=' . esc_attr($service->id))); ?>" rel="nofollow"
                                       class="button button-default kt-modal-button samyar-show-order-form"
                                       data-modal="send-package"
                                       data-service="<?php echo esc_attr($service->id); ?>"
                                       data-cat="<?php echo esc_attr($service->cate_id); ?>" data-type="fast-order">
                                        <span class="button button-default" data-tooltip="<?php _e("Order", SAMYAR_TEXT_DOMAIN); ?>"><?php _e("Order", SAMYAR_TEXT_DOMAIN); ?></span>
                                    </a>
                                </td>
                            </tr>
						<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
		<?php
		else:
			?>
            <span class="services-notfound"><?php _e('No services have been added yet.', SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
</div>
<script>


</script>