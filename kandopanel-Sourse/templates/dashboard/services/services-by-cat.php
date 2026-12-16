<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Provider;
use samyar\Service;
use samyar\Category;
use samyar\Udisableservice;
use TenQuality\WP\Database\QueryBuilder;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف Query Builder و ORM با کوئری‌های بومی $wpdb
// ======================================================================

global $wpdb;

$category_id = isset($_POST['cate_id']) ? intval($_POST['cate_id']) : 0;
$options = settingsController::getInstance();

$enable_average_time = kando_get_option('enable-average-time', 1);
$sort_by = kando_get_option('select_service_order', 'price');

// 1. جایگزینی QueryBuilder با کوئری بومی JOIN
$categories_table = $wpdb->prefix . 'samyar_categories';
$services_table = $wpdb->prefix . 'samyar_services';

$is_normal_user = kando_is_normal_user();
$where = "service.cate_id = category.id AND category.id = %d";
$params = [$category_id];

if ($is_normal_user) {
	$where .= " AND service.status = 1 AND category.status = 1";
}

$sql = $wpdb->prepare(
	"SELECT category.id as category_id, category.name as category_name, category.status as category_status, service.* 
     FROM {$categories_table} as category 
     INNER JOIN {$services_table} as service ON service.cate_id = category.id 
     WHERE {$where} 
     ORDER BY category.sort ASC",
	$params
);
$services = $wpdb->get_results($sql);

// 2. جایگزینی Udisableservice::where با کوئری بومی
$disable_user_service = [];
if (is_user_logged_in()) {
	$current_user_id = get_current_user_id();
	$udisable_table = $wpdb->prefix . 'samyar_user_disable_service';
	$disable_data = $wpdb->get_results($wpdb->prepare("SELECT service_id FROM {$udisable_table} WHERE uid = %d", $current_user_id));
	foreach ($disable_data as $d) {
		$disable_user_service[] = $d->service_id;
	}
}

// 3. جایگزینی Provider::builder با کوئری بومی
$providers_table = $wpdb->prefix . 'samyar_api_provider';
$providers_data = $wpdb->get_results("SELECT id, name, status, base_currency FROM {$providers_table}");
$providers_list = [];
foreach ($providers_data as $p) {
	$providers_list[$p->id] = $p;
}

$categories = [];
if ($services) {
	foreach ($services as $serv) {
		$categories[$serv->category_id]['category_name'] = $serv->category_name;
		$categories[$serv->category_id]['category_status'] = $serv->category_status;
		if (!in_array($serv->id, $disable_user_service, true)) {
			$categories[$serv->category_id]['services'][$serv->id] = $serv;
			if ($serv->api_provider_id !== "0") {
				$categories[$serv->category_id]['services'][$serv->id]->provider_status = (int)($providers_list[$serv->api_provider_id]->status ?? 1);
				$categories[$serv->category_id]['services'][$serv->id]->provider = $providers_list[$serv->api_provider_id] ?? null;
			} else {
				$categories[$serv->category_id]['services'][$serv->id]->provider_status = 1;//اگر سرویس دستی هست
			}

			// ⚠️ گلوگاه بالقوه: این تابع در حلقه فراخوانی می‌شود
			$categories[$serv->category_id]['services'][$serv->id]->service_price = calculate_service_price($serv->id);

			$categories[$serv->category_id]['services'][$serv->id]->ordering = $serv->sort;
		}
	}
}

// 4. کش توابع کاپبیلیتی برای استفاده در هدر جدول
$can_edit_service = kando_user_can('edit_service');
$can_show_original_price = kando_user_can('show_original_price');
$can_show_service_type = kando_user_can('show_service_type');

foreach ($categories as $key => $cat) {
	?>
    <div class="dashboard-posts-box dashboard-tickets-box" style="margin-top: 10px">
        <div class="dashboard-posts-title-holder">
            <h5 class="dashboard-posts-title"><?php echo esc_html($cat['category_name']) ?></h5>
        </div>
        <div class="dashboard-posts-list">
			<?php
			if ($sort_by === "price") {
				usort($cat['services'], "kando_com_price");
			} else {
				usort($cat['services'], "kando_com_order");
			}

			if (count($cat['services']) > 0):
				?>
                <table class="shop_table shop_table_responsive">
                    <thead>
                    <tr>
						<?php if ($can_edit_service): ?>
                            <th id="cb">
                                <input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-1" name="cb-select-all-1">
                                <label class="kando-cb-label" for="cb-select-all-1"></label>
                            </th>
						<?php endif; ?>
                        <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Name", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Description", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php if ($can_show_original_price): ?>
                            <th><span class="nobr"><?php _e("Original Price", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php endif; ?>
						<?php if ($can_show_service_type): ?>
                            <th><span class="nobr"><?php _e("Type", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php endif; ?>
                        <th><span class="nobr"><?php _e("Price per 1000 pcs", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Min/Max", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php if ($enable_average_time == 1) { ?>
                            <th><span class="nobr"><?php _e("Estimated time to complete 1000 units", SAMYAR_TEXT_DOMAIN); ?></span></th>
						<?php } ?>
                        <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e("Operations", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    </tr>
                    </thead>

                    <tbody>
					<?php
					foreach ($cat['services'] as $id => $service):
						if ($service->provider_status === 1) {
							include(__DIR__ . '/service.php');
						}
					endforeach; ?>
                    </tbody>
                </table>
			<?php
			else:
				?>
                <span class="services-notfound"><?php _e("No service has been added yet", SAMYAR_TEXT_DOMAIN); ?></span>
			<?php
			endif;
			?>
        </div>
    </div>
	<?php
}
?>

<script>
    jQuery(document).ready(function ($) {
        $(document).on("mouseover", ".custom-popup", function () {
            $(this).find('.popuptext').css("visibility", "visible");
            $(this).find('.popuptext').css("-webkit-animation", "fadeIn 1s");
            $(this).find('.popuptext').css("animation", "fadeIn 1s");
        });

        $(".custom-popup").mouseout(function(){
            $(this).find('.popuptext').css("visibility", "hidden");
            $(this).find('.popuptext').css("-webkit-animation", "fadeOut 1s");
            $(this).find('.popuptext').css("animation", "fadeOut 1s");
        });
    });
</script>