<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use samyar\Provider;
use samyar\Service;
use samyar\Category;
use samyar\Udisableservice;
use TenQuality\WP\Database\QueryBuilder;

global $wpdb;

$options = settingsController::getInstance();

//$cate_args = ['order' => 'ASC', 'order_by' => 'sort'];
//if (!samyar_is_admin()) {
//    $cate_args['status'] = 1;
//}
//$categories = Category::where($cate_args);

$enable_average_time = kando_get_option('enable-average-time', 1);
$sort_by = kando_get_option('select_service_order', 'price');



// was: QueryBuilder::create() ... ->get() — same JOIN / WHERE / ORDER BY, built directly with $wpdb.
$where_sql = [];
$where_val = [];

if (kando_is_normal_user()) {//اگر کاربر عادی هست
    $where_sql[] = 'service.status = 1';
    $where_sql[] = 'category.status = 1';
} else {//اگر مدیر هست
    if (isset($_GET['active']) && $_GET['active'] == 0) {
        $where_sql[] = 'service.status = 0';
    } else if (isset($_GET['active']) && $_GET['active'] == 1) {
        $where_sql[] = 'service.status = 1';
    }
}

// Same value handling as the old builder: numbers -> intval/floatval (%d), text -> sanitize_text_field (%s).
$kando_clean = static function ($v) {
    if (is_numeric($v)) {
        return (strpos((string)$v, '.') !== false) ? floatval($v) : intval($v);
    }
    return sanitize_text_field($v);
};

if (isset($_POST['filter_type'])) {
    $filter_columns = [
        'provider-id'         => 'service.api_provider_id',
        'service-id'          => 'service.id',
        'provider-service-id' => 'service.api_service_id',
    ];
    if (isset($filter_columns[$_POST['filter_type']])) {
        $filter_value = $kando_clean($_POST['query'] ?? '');
        $where_sql[]  = $filter_columns[$_POST['filter_type']] . ' = ' . (is_numeric($filter_value) ? '%d' : '%s');
        $where_val[]  = $filter_value;
    }
}

if (isset($_POST['search']) && !empty($_POST['search'])) {
    foreach (explode(' ', $_POST['search']) as $kando_word) {
        $where_sql[] = '(service.name LIKE %s)';
        $where_val[] = '%' . $kando_clean($kando_word) . '%';
    }
}

$search_sql = "SELECT category.id as `category_id`, category.name as `category_name`, category.status as `category_status`, service.*
    FROM {$wpdb->prefix}samyar_categories as `category`
    JOIN {$wpdb->prefix}samyar_services as `service` ON service.cate_id = category.id"
    . ($where_sql ? ' WHERE ' . implode(' AND ', $where_sql) : '')
    . ' ORDER BY category.sort';

$services = $wpdb->get_results($where_val ? $wpdb->prepare($search_sql, $where_val) : $search_sql);


//اینجا می یایم و سرویسی که برای این کاربر غیر فعال شده رو حذف می کنیم
//این ویژگی در ورژن 12 اضافه شده
$disable_user_service = [];
if (is_user_logged_in()) {
    // was: Udisableservice::where(['uid' => ...]) followed by a foreach push - only
    // service_id was ever read from those rows, so the single value column is fetched
    // straight into the array.
    $disable_user_service = $wpdb->get_col( $wpdb->prepare(
        "SELECT service_id FROM {$wpdb->prefix}samyar_user_disable_service WHERE uid = %d",
        get_current_user_id()
    ) );
}


//لیست ارائه دهنده ها رو بگیر
$providers_list = [];
//$providers = Provider::all();
// was: Provider::builder()->select(...)->get() - QueryBuilder::get() returns plain
// stdClass rows and the builder carries no WHERE / ORDER BY / LIMIT here, so the same
// result set is fetched directly.
$providers = $wpdb->get_results(
    "SELECT id, name, status, base_currency FROM {$wpdb->prefix}samyar_api_provider"
);
foreach ($providers as $provider) {
    $providers_list[$provider->id] = $provider;
}

$categories = [];
foreach ($services as $serv) {
    $categories[$serv->category_id]['category_name'] = $serv->category_name;
    $categories[$serv->category_id]['category_status'] = $serv->category_status;
    if (!in_array($serv->id, $disable_user_service, true)) {
        $categories[$serv->category_id]['services'][$serv->id] = $serv;
        if ($serv->api_provider_id !== "0") {
            $categories[$serv->category_id]['services'][$serv->id]->provider_status = (int)$providers_list[$serv->api_provider_id]->status;
            $categories[$serv->category_id]['services'][$serv->id]->provider = $providers_list[$serv->api_provider_id];
        } else {
            $categories[$serv->category_id]['services'][$serv->id]->provider_status = 1;//اگر سرویس دستی هست
        }


        $categories[$serv->category_id]['services'][$serv->id]->service_price = calculate_service_price($serv->id);


        $categories[$serv->category_id]['services'][$serv->id]->ordering = $serv->sort;
    }

}
?>


<div class="kando-services-box">
    <?php foreach ($categories as $key => $cat) { ?>

        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <h5 class="dashboard-posts-title"><?php echo $cat['category_name'] ?> <?php if ($cat['category_status'] === "0"): ?><span style="color:#ff7070">(دسته غیر فعال)</span><?php endif; ?>
                </h5>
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
                            <?php if (kando_user_can('edit_service')): ?>
                                <th id="cb">
                                    <input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-1" name="cb-select-all-1">
                                    <label class="kando-cb-label" for="cb-select-all-1"></label>
                                </th>
                            <?php endif; ?>
                            <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Name", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Description", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <?php if (kando_user_can('show_original_price')): ?>
                                <th><span class="nobr"><?php _e("Original Price", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <?php endif; ?>
                            <?php if (kando_user_can('show_service_type')): ?>
                                <th><span class="nobr"><?php _e("Type", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <?php endif; ?>
                            <th><span class="nobr"><?php _e("Price per 1000 Items", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Minimum/Maximum", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <?php if ($enable_average_time == 1) { ?>
                                <th><span class="nobr"><?php _e("Approximate Order Completion Time", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <?php } ?>
                            <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
                            <th><span class="nobr"><?php _e("Actions", SAMYAR_TEXT_DOMAIN); ?></span></th>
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
                    <span class="services-notfound"><?php _e("No services have been added yet.", SAMYAR_TEXT_DOMAIN); ?></span>
                <?php
                endif;
                ?>
            </div>
        </div>

        <script>
            jQuery(document).ready(function ($) {
                $(document).on("mouseover", ".custom-popup", function () {
                    $(this).find('.popuptext').css("visibility", "visible");
                    $(this).find('.popuptext').css("-webkit-animation", "fadeIn 1s");
                    $(this).find('.popuptext').css("animation", "fadeIn 1s");
                });

                $(".custom-popup").mouseout(function () {
                    $(this).find('.popuptext').css("visibility", "hidden");
                    $(this).find('.popuptext').css("-webkit-animation", "fadeOut 1s");
                    $(this).find('.popuptext').css("animation", "fadeOut 1s");
                });
            });

        </script>
    <?php } ?>
</div>
