<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

global $wpdb;

use samyar\priceController;
use samyar\Service;

// =========================================================================
// 1. RAM Caching & Pre-fetching Layer (Micro-Optimizations)
// =========================================================================
$user_id = get_current_user_id();
$is_admin = false;

// کش کردن تمامی استرینگ‌های ترجمه برای جلوگیری از اجرای مکرر توابع I18N داخل حلقه‌ها
$txt_title           = __('Sort Categories and Services', SAMYAR_TEXT_DOMAIN);
$txt_settings_path   = '<strong>' . __('Kandopanel Settings → Services → Select Service Sorting Method', SAMYAR_TEXT_DOMAIN) . '</strong>';
$txt_manual_setting  = '<strong>' . __('Custom', SAMYAR_TEXT_DOMAIN) . '</strong>';
$txt_notice          = sprintf(__('Please note: Sorting for services will only be applied if the %s section is set to %s.', SAMYAR_TEXT_DOMAIN), $txt_settings_path, $txt_manual_setting);
$txt_desc            = __('On desktop, drag and drop items to re-order. On mobile, use the control buttons.', SAMYAR_TEXT_DOMAIN);
$txt_expand_all      = __('Expand All', SAMYAR_TEXT_DOMAIN);
$txt_collapse_all    = __('Collapse All', SAMYAR_TEXT_DOMAIN);
$txt_categories      = __('Categories', SAMYAR_TEXT_DOMAIN);
$txt_no_cats         = __('No categories found.', SAMYAR_TEXT_DOMAIN);
$txt_current_order   = __('Current Order', SAMYAR_TEXT_DOMAIN);
$txt_toggle_services = __('Toggle services', SAMYAR_TEXT_DOMAIN);
$txt_move_up         = __('Move Up', SAMYAR_TEXT_DOMAIN);
$txt_move_down       = __('Move Down', SAMYAR_TEXT_DOMAIN);
$txt_go              = __('Go', SAMYAR_TEXT_DOMAIN);
$txt_services_in_cat = __('Services in this category', SAMYAR_TEXT_DOMAIN);
$txt_no_services     = __('No services found for your user level in this category.', SAMYAR_TEXT_DOMAIN);

// =========================================================================
// 2. Data Fetching & Memory Management
// =========================================================================
$categories_table = $wpdb->prefix . 'samyar_categories';
// استفاده مستقیم از دیتابیس بومی وردپرس بدون ORM
$categories = $wpdb->get_results("SELECT id, name, sort FROM {$categories_table} ORDER BY sort ASC, id ASC");

$services_by_cat = [];
$prices = [];

if (!empty($categories)) {
	$serviceModel = new Service();
	$category_ids = array_column($categories, 'id');

	$all_services = $serviceModel->get_services_by_category_ids($category_ids, $is_admin, $user_id);

	if (!empty($all_services)) {
		$prices = priceController::calculatePricesBatch($all_services);

		// Group the fetched services by their category ID (Hash Map - O(1) Lookup)
		foreach ($all_services as $service) {
			$services_by_cat[$service->cate_id][] = $service;
		}
	}

	// Garbage Collection: انهدام متغیرهای حجیم از RAM پس از Map شدن
	unset($all_services, $category_ids);
}
// =========================================================================
?>

<div class="wrap" id="samyar-sorter-wrapper">
    <h1><?php echo esc_html($txt_title); ?></h1>

    <div class="notice notice-info">
        <p><?php echo wp_kses_post($txt_notice); ?></p>
    </div>

    <p class="description"><?php echo esc_html($txt_desc); ?></p>

    <div class="global-controls">
        <button id="expand-all" class="button"><?php echo esc_html($txt_expand_all); ?></button>
        <button id="collapse-all" class="button"><?php echo esc_html($txt_collapse_all); ?></button>
    </div>

    <div id="status-message"></div>

    <div class="sort-container">
        <h2><?php echo esc_html($txt_categories); ?></h2>

        <ul id="sortable-categories" class="sortable-list">
			<?php if (empty($categories)) : ?>
                <p><?php echo esc_html($txt_no_cats); ?></p>
			<?php else : ?>
				<?php foreach ($categories as $category) : ?>
                    <li id="category_<?php echo esc_attr($category->id); ?>" class="sortable-item category-item collapsed" data-id="<?php echo esc_attr($category->id); ?>">
                        <div class="item-header">
                            <span class="dashicons dashicons-move handle desktop-handle"></span>
                            <span class="item-order" title="<?php echo esc_attr($txt_current_order); ?>"><?php echo esc_html($category->sort); ?></span>
                            <strong class="item-title"><?php echo esc_html($category->name); ?></strong>
                            <span class="category-toggle-icon dashicons dashicons-plus-alt2" data-tooltip="<?php echo esc_attr($txt_toggle_services); ?>"></span>
                        </div>

                        <div class="mobile-controls">
                            <button class="btn-move-up" aria-label="<?php echo esc_attr($txt_move_up); ?>">▲</button>
                            <button class="btn-move-down" aria-label="<?php echo esc_attr($txt_move_down); ?>">▼</button>
                            <input type="number" class="move-to-input" min="1" step="1" placeholder="#">
                            <button class="btn-move-to"><?php echo esc_html($txt_go); ?></button>
                        </div>

                        <div class="services-wrapper">
                            <h4 class="services-title"><?php echo esc_html($txt_services_in_cat); ?></h4>
                            <ul class="sortable-list sortable-services" data-cat-id="<?php echo esc_attr($category->id); ?>">
								<?php if (isset($services_by_cat[$category->id]) && !empty($services_by_cat[$category->id])) : ?>
									<?php foreach ($services_by_cat[$category->id] as $service) : ?>
                                        <li id="service_<?php echo esc_attr($service->id); ?>" class="sortable-item service-item" data-id="<?php echo esc_attr($service->id); ?>">
                                            <span class="dashicons dashicons-move handle desktop-handle"></span>
                                            <span class="item-order" title="<?php echo esc_attr($txt_current_order); ?>"><?php echo esc_html($service->sort); ?></span>
                                            <div class="service-details">
                                                <span class="item-title"><?php echo esc_html($service->name); ?></span>

                                                <span class="item-price">
                                                    <?php
                                                    if (isset($prices[$service->id])) {
	                                                    echo wp_kses_post($prices[$service->id]['price_for_show_formatted']);
                                                    }
                                                    ?>
                                                </span>

                                            </div>
                                            <div class="mobile-controls">
                                                <button class="btn-move-up" aria-label="<?php echo esc_attr($txt_move_up); ?>">▲</button>
                                                <button class="btn-move-down" aria-label="<?php echo esc_attr($txt_move_down); ?>">▼</button>
                                                <input type="number" class="move-to-input" min="1" step="1" placeholder="#">
                                                <button class="btn-move-to"><?php echo esc_html($txt_go); ?></button>
                                            </div>
                                        </li>
									<?php endforeach; ?>
								<?php else : ?>
                                    <li class="no-services-li"><p class="no-services"><?php echo esc_html($txt_no_services); ?></p></li>
								<?php endif; ?>
                            </ul>
                        </div>
                    </li>
				<?php endforeach; ?>
			<?php endif; ?>
        </ul>
    </div>
</div>