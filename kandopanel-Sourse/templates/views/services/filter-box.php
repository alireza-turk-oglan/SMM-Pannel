<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use kandopanel\currencyController;
use samyar\categoryController;
use samyar\socialController;

global $wpdb;

// =========================================================================
// 1. RAM Caching & Pre-fetching Layer (Micro-Optimizations)
// =========================================================================
$social_ctrl   = socialController::getInstance();
$category_ctrl = categoryController::getInstance();
$currency_ctrl = currencyController::getInstance();

// واکشی ترجمه‌ها فقط یک‌بار
$titles      = $social_ctrl->get_titles();
$ctranslates = $category_ctrl->get_translates();

// کش کردن دسترسی‌ها و تنظیمات وردپرس
$can_edit_service       = kando_user_can('edit_service');
$enable_switch_currency = kando_get_option('enable-switch-currency', 0);

// =========================================================================
// 2. Native Database Queries (Replacing heavy ORMs)
// =========================================================================
$table_social     = $wpdb->prefix . 'samyar_social';
$table_categories = $wpdb->prefix . 'samyar_categories';

// جایگزینی دستور سنگین Social::where با کوئری بومی و O(1)
$brands = $wpdb->get_results("SELECT id, name, icon FROM {$table_social} WHERE status = 1 ORDER BY sort ASC");

// کوئری بومی دسته‌بندی‌ها (فقط فیلدهای مورد نیاز واکشی می‌شوند)
$categoriess = $wpdb->get_results("SELECT id, name, icon FROM {$table_categories} WHERE status = 1 ORDER BY sort ASC");

// =========================================================================
// 3. Pre-fetch Currencies
// =========================================================================
$currencies = [];
$selected_currency = '';
if ($enable_switch_currency == "1") {
	// جلوگیری از اجرای ۲ باره getUserCurrency در کد قبلی
	$selected_currency = $currency_ctrl->getUserCurrency();
	$currencies        = $currency_ctrl->get_all_currencies();
}
// =========================================================================
?>
<div class="kt-row">
    <div class="column kt-col-xs-12 kt-col-md-12 dashboard-notifications">
        <div class="dashboard-posts-box dashboard-tickets-box margin-top-0">
            <div class="dashboard-posts-list dashboard-notifications-items">
                <div class="kt-col-lg-2 kt-col-sm-3 kt-col-xs-12 ml-10 mb-sm-10 align-items-center">
                    <select class="form-control form-select" id="sel_platforms">
                        <option value="all"><?php _e("All Platforms", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php if ($brands) { foreach ($brands as $brand) { ?>
                            <option value="<?= esc_attr($brand->id) ?>"><?= esc_html($social_ctrl->get_title($titles, $brand)) ?></option>
						<?php } } ?>
                    </select>
                </div>

                <div class="kt-col-lg-2 kt-col-sm-3 kt-col-xs-12 ml-10 mb-sm-10 align-items-center">
                    <input type="text" name="search" class="input-text"
                           placeholder="<?php esc_attr_e("Search Service ID or Service Name", SAMYAR_TEXT_DOMAIN); ?>"
                           id="searchService" value=""/>
                </div>

                <div class="kt-col-lg-2 kt-col-sm-3 kt-col-xs-12 ml-10 mb-sm-10 align-items-center">
                    <select class="form-control form-select" id="sel_category">
                        <option value="all"><?php _e("All Categories", SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="fav"><?php _e("Favorite services", SAMYAR_TEXT_DOMAIN); ?></option>
						<?php if ($categoriess) { foreach ($categoriess as $category) { ?>
                            <option value="<?= esc_attr($category->id) ?>"><?= esc_html($category_ctrl->get_title($ctranslates, $category)) ?></option>
						<?php } } ?>
                    </select>
                </div>

				<?php if ($can_edit_service): ?>
                    <div class="kt-col-lg-2 kt-col-sm-3 kt-col-xs-12 ml-10 mb-sm-10 align-items-center">
                        <select class="form-control form-select" id="activeService">
                            <option value="all"><?php _e("all status", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="1"><?php _e("Active services", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="0"><?php _e("Inactive services", SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                    </div>
				<?php endif; ?>

				<?php if ($enable_switch_currency == "1" && !empty($currencies)): ?>
                    <div class="kt-col-lg-2 kt-col-sm-3 kt-col-xs-12 ml-10 mb-sm-10 align-items-center">
                        <select id="currency-select" class="form-control form-select">
							<?php foreach ($currencies as $key => $value) : ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected($selected_currency, $key); ?>>
									<?php echo esc_html($value['symbol'] . ' ' . $value['currency_code']); ?>
                                </option>
							<?php endforeach; ?>
                        </select>
                    </div>
				<?php endif; ?>

                <!--
                <div class="kt-col-lg-1 kt-col-sm-12 kt-col-xs-12 ml-10 mb-sm-10 align-items-center">
                    <i class="fal fa-info-circle" id="infoIcon"></i>

                    <div class="main_category hidden" id="mainCategory">
                        <div class="service_type text_color">
                            <p>
                                <span>⛔</span>
                                <?php echo esc_html__('Cancel Button Available', SAMYAR_TEXT_DOMAIN); ?>
                            </p>
                            <p class="rba_btn">
                                <span class="text-success">♻</span>
                                <?php echo esc_html__('Refill Button Available', SAMYAR_TEXT_DOMAIN); ?>
                            </p>
                        </div>
                    </div>
                </div>
                -->
            </div>
        </div>
    </div>
</div>