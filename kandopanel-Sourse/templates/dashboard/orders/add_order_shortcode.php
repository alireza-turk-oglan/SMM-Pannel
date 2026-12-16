<?php
use kandopanel\currencyController;
use kandopanel\packageController;
use samyar\categoryController;
use samyar\priceController;
use samyar\socialController;
use samyar\walletController;

// --- تنظیمات اولیه و دریافت پارامترها ---
global $wpdb;
$options = settingsController::getInstance();
$current_user_id = get_current_user_id();

// دریافت و پاک‌سازی پارامترهای ورودی از URL
$order_id   = !empty($_GET['order_id']) ? absint($_GET['order_id']) : null;
$service_id = !empty($_GET['service_id']) ? absint($_GET['service_id']) : null;
$cat_id     = !empty($_GET['cat_id']) ? absint($_GET['cat_id']) : null;
$fast_order = (isset($_GET['type']) && $_GET['type'] === "fast-order");

// --- بارگذاری اطلاعات اصلی ---
$categories = kando_get_category_by_enable_service();
$ctranslates = categoryController::getInstance()->get_translates();

// 🔴 نابودی ORM: واکشی مستقیم شبکه‌های اجتماعی با $wpdb (فقط ستون‌های مورد نیاز برای کاهش مصرف RAM)
$socials_table = $wpdb->prefix . 'samyar_social';
$socials = $wpdb->get_results("SELECT id, name, icon FROM {$socials_table} WHERE status = 1 ORDER BY sort ASC");
$titles = socialController::getInstance()->get_titles();

// --- مقداردهی اولیه متغیرها ---
$order = null;
$service_info = null;

// --- منطق تعیین دسته‌بندی و سرویس فعال ---

// 1. حالت پیش‌فرض: انتخاب اولین دسته‌بندی اگر هیچ پارامتری مشخص نشده باشد
if (!empty($categories) && is_null($cat_id)) {
	$cat_id = $categories[0]->id;
}

// 2. اگر order_id وجود دارد، اطلاعات را بازخوانی کن (بالاترین اولویت)
if ($order_id) {
	$query = $wpdb->prepare(
		"SELECT o.id, o.link, o.quantity, o.charge, o.username, s.cate_id, s.name AS service_name, s.id AS service_id, s.type AS service_type
         FROM {$wpdb->prefix}samyar_orders AS o
         JOIN {$wpdb->prefix}samyar_services AS s ON o.service_id = s.id
         WHERE o.id = %d AND o.uid = %d LIMIT 1",
		$order_id,
		$current_user_id
	);
	$order = $wpdb->get_row($query);

	if ($order) {
		$cat_id = $order->cate_id ?: $cat_id;
		$service_id = $order->service_id;
	}
}
// 3. اگر service_id (بدون order_id) وجود دارد، دسته‌بندی آن را پیدا کن
else if ($service_id) {
	// 🔴 نابودی ORM: واکشی سریع و مستقیم با انتخاب دقیق ستون cate_id
	$services_table = $wpdb->prefix . 'samyar_services';
	$service_info = $wpdb->get_row($wpdb->prepare("SELECT cate_id FROM {$services_table} WHERE id = %d LIMIT 1", $service_id));

	if ($service_info) {
		$cat_id = $service_info->cate_id ?: $cat_id;
	}
}

// 4. اگر دسته انتخابی (از لینک مستقیم یا سفارش قبلی) در فهرست دسته‌های قابل‌سفارش نیست، اولین دسته معتبر جایگزین شود
if (!empty($categories)) {
	$available_cat_ids = array_map('intval', wp_list_pluck($categories, 'id'));
	if (!in_array((int) $cat_id, $available_cat_ids, true)) {
		$cat_id = $available_cat_ids[0];
	}
}

// 5. اگر حالت fast_order فعال است، سرویس‌های دسته‌بندی انتخاب شده را 미리 بارگذاری کن
$services = [];
if ($fast_order && $cat_id) {
	$services = \samyar\serviceController::getInstance()->get_services_by_category_id($cat_id);
}

// --- دریافت تنظیمات دیگر ---
$enable_average_time = kando_get_option('enable-average-time', 1);
$enable_send_order_mass = kando_get_option('enable-send-order-mass', 1);
unset($socials_table, $services_table); // Garbage Collection دستی متغیرهای موقت
?>

<?php if (kando_get_option('enable-only-logo-brand', 0) == 1) { ?>
    <style>
        .brand-company .media-body {
            display: none;
        }

        .brand-company .kt-col-md-3 {
            display: flex;
            width: auto;
        }

        .brand-company .media .icon {
            margin-right: 0;
        }
    </style>
<?php } ?>
<div class="kt-row kando-sendo-order-box <?php if($fast_order) {echo 'is-fast-order';} ?>">
    <?php $enable_show_brands = kando_get_option('enable-show-brands', 1); ?>
    <?php if (!$fast_order && $enable_show_brands == 1 && $socials) {

        ?>
        <div class="column kt-col-xs-12 kt-col-md-12 brand-company">

            <div class="dashboard-posts-box">
                <div class="dashboard-posts-list" style="padding: 10px 25px;">
                    <div class="kt-row">
                        <?php foreach ($socials as $social):
                            if (!empty($titles) && isset($titles[$social->id])) {
                                $brand_title = $titles[$social->id];
                            } else {
                                $brand_title = $social->name;
                            }

                            ?>
                            <div class="kt-col-xs-6 kt-col-md-3">
                                <a href="#" class="media brand-category" data-tooltip="<?= $brand_title ?>"
                                   data-id="<?= $social->id ?>">
                                    <div class="icon">
		                                <?php
		                                $icon_val = $social->icon;
		                                if (strpos($icon_val, 'http') === 0 || preg_match('/\.(svg|png|jpg|jpeg)$/i', $icon_val)) {
			                                echo '<img src="' . esc_url($icon_val) . '" style="width: 32px; height: 32px; object-fit: contain;" alt="brand"/>';
		                                } else {
			                                echo '<i class="' . esc_attr($icon_val) . '" aria-hidden="true"></i>';
		                                }
		                                ?>
                                    </div>
<!--                                    <div class="icon"><i class="--><?php //= $social->icon ?><!--" aria-hidden="true"></i></div>-->
                                    <span class="media-body">
                                        <?= $brand_title ?>
                                    </span>
                                </a>
                            </div>
                        <?php endforeach; ?>
                        <div class="kt-col-xs-6 kt-col-md-3">
                            <a href="#" class="media brand-category" data-id="others"
                               data-tooltip="<?php _e("Other", SAMYAR_TEXT_DOMAIN); ?>">
                                <div class="icon"><i class="fas fa-asterisk" aria-hidden="true"></i></div>
                                <span class="media-body"><?php _e("Other", SAMYAR_TEXT_DOMAIN); ?></span>
                            </a>
                        </div>
                        <div class="kt-col-xs-6 kt-col-md-3">
                            <a href="#" class="media brand-category" data-id="all"
                               data-tooltip="<?php _e("All items", SAMYAR_TEXT_DOMAIN); ?>">
                                <div class="icon"><i class="fab fa-audible" aria-hidden="true"></i></div>
                                <span class="media-body"><?php _e("All items", SAMYAR_TEXT_DOMAIN); ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    <?php } ?>
    <div class="column kt-col-xs-12 kt-col-md-12">
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder" style="padding: 25px 30px 0px 35px;">
                <a href="#new_order" style="margin-right: 5px;border-radius: 10px 10px 0px 0px !important;"
                   class="button button-default multi-btn kando-select-order"><?php _e("single order", SAMYAR_TEXT_DOMAIN); ?></a>
                <?php if (!$fast_order && $enable_send_order_mass == 1): ?>
                    <a href="#mass-order" style="margin-right: 5px;border-radius: 10px 10px 0px 0px !important;"
                       class="button button-default kando-select-order"><?php _e("Mass", SAMYAR_TEXT_DOMAIN); ?></a>
                <?php endif; ?>
            </div>
            <div class="dashboard-posts-list">
                <div class="kt-row">
                    <div class="column kt-col-xs-12">
                        <?php kando_show_alerts('order'); ?>
                    </div>
                    <?php
                    if (!empty($order_id) && $order):
                        // 🔴 نابودی ORM: دریافت متا با $wpdb<-get_var (O(1) و بدون نیاز به Instantiate کردن آبجکت)
                        $ometa_table = $wpdb->prefix . 'samyar_ordermeta';
                        $quantity_gift = $wpdb->get_var($wpdb->prepare(
                            "SELECT meta_value FROM {$ometa_table} WHERE order_id = %d AND meta_key = 'quantity_gift' LIMIT 1",
                            $order->id
                        ));
                    ?>
                        <div class="column kt-col-xs-12">
                            <div class="alert alert-success" role="alert">
                                <ul>
                                    <li>
                                        <h3><?php _e("Your order has been successfully received", SAMYAR_TEXT_DOMAIN); ?></h3>
                                    </li>
                                    <li><?php _e('ID:', SAMYAR_TEXT_DOMAIN); ?> <strong><?= $order->id ?></strong></li>
                                    <?php if (!empty($service_name)) { ?>
                                        <li><?php _e('Service:', SAMYAR_TEXT_DOMAIN); ?>
                                            <strong><?= $service_name ?></strong></li>
                                    <?php } ?>

                                    <?php if ($order->service_type == "subscriptions") { ?>
                                        <li><?php _e('Link:', SAMYAR_TEXT_DOMAIN); ?>
                                            <strong><?= $order->username ?></strong></li>
                                        <li><?php _e('Quantity:', SAMYAR_TEXT_DOMAIN); ?>
                                            <strong><?= $order->quantity ?></strong>
                                            <?php if ($quantity_gift !== NULL) { ?>
                                                <span style="color:#f58">(<?php _e("Quantity gift", SAMYAR_TEXT_DOMAIN); ?>:<?php echo $quantity_gift ?>)</span>
                                            <?php } ?>
                                        </li>
                                    <?php } else { ?>
                                        <li><?php _e('Link:', SAMYAR_TEXT_DOMAIN); ?>
                                            <strong><?= $order->link ?></strong></li>
                                        <li><?php _e('Quantity:', SAMYAR_TEXT_DOMAIN); ?>
                                            <strong><?= $order->quantity ?></strong>
                                            <?php if ($quantity_gift !== NULL) { ?>
                                                <span style="color:#f58">(<?php _e("Quantity gift", SAMYAR_TEXT_DOMAIN); ?>:<?php echo $quantity_gift ?>)</span>
                                            <?php } ?>
                                        </li>
                                    <?php } ?>
                                    <li><?php _e('Charge:', SAMYAR_TEXT_DOMAIN); ?>
                                        <strong><?= priceController::kandoFormatPrice($order->charge, false)['price_for_show_formatted'] ?></strong>
                                    </li>
                                    <li><?php _e('Balance:', SAMYAR_TEXT_DOMAIN); ?>
                                        <strong><?= walletController::getInstance()->getUserCredit(get_current_user_id())['price_for_show_formatted'] ?></strong>
                                    </li>
                                </ul>
                            </div>
                            <?php do_action('kando_alert_after_success_order', $order); ?>
                        </div>
                    <?php
                    endif; ?>
                    <form method="POST" class="samyar-form new-order-form single-order-form">
                        <?php wp_nonce_field('new_order_nonce', 'new_order_nonce'); ?>
                        <!--        <h4 style="text-align: center;margin-bottom: 40px" class="new-ticket-title">افزودن سفارش جدید</h4>-->
                        <input type="hidden" name="action" value="samyar_order_add">


                        <input type="hidden" id="kando_selected_service" value="<?= $service_id ?>">


                        <?php
                        $col = $fast_order ? 12 : 7;
                        ?>
                        <div class="column kt-col-xs-12 kt-col-md-<?= $col ?>">

                            <div class="new-api-form-outer">

                                <!--                <span class="new-ticket-text">اطلاعات را وارد کرده و بر روی افزودن کلیک کنید</span>-->


                                <div class="new-api-provider-form-errors"></div>
                                <div class="samyar-form-loading"></div>

                                <?php
                                $enable_search_service = (bool)kando_get_option('enable-search-service', 1);
                                if ($enable_search_service && !$fast_order) {
                                    ?>
                                    <div class="clearfix">
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <button class="button button-default search-service-btn kt-ajax-button"
                                                        type="button">
                                                    <span class="fas fa-search"></span>
                                                </button>
                                            </div>
                                            <input id="input_service" dir="ltr" class="form-control" inputmode="numeric" type="number"
                                                   placeholder="<?php _e("Search by Service ID", SAMYAR_TEXT_DOMAIN); ?>"
                                                   autocomplete="off">

                                        </div>
                                    </div>
                                <?php } ?>

                                <div class="clearfix">
                                    <label><?php _e("Category:", SAMYAR_TEXT_DOMAIN); ?></label>
                                    <select name="cate_id" id="samyar_select_category">

                                        <!--                                        <option value="0">-->
                                        <?php //_e("Please select your desired category", SAMYAR_TEXT_DOMAIN); ?><!--</option>-->
                                        <?php foreach ($categories as $category):

                                            ?>
                                            <option value="<?php echo esc_attr($category->id) ?>"
                                                    data-brand="<?php if ($category->social_id): echo $category->social_id; endif; ?>"
                                                    data-icon="<?php echo $category->icon ?>"
                                                    <?php if ((int) $category->id === (int) $cat_id): ?>selected<?php endif; ?>><?php echo esc_attr(categoryController::getInstance()->get_title($ctranslates, $category)) ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                    <div id="select-order-service"
                                         style="display: none">
                                        <label><?php _e("Service:", SAMYAR_TEXT_DOMAIN); ?></label>
                                        <select name="service" id="samyar_select_service">
                                            <?php if($fast_order && $cat_id && $services){ ?>
                                                <?php if (!empty($services['services'])) { ?>
                                                    <?php foreach ($services['services'] as $service) {
                                                        $display_text = str_replace('&nbsp;', ' ', $service['text'] );
                                                        ?>
                                                        <option
                                                                value="<?php echo htmlspecialchars($service['service_id'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-average="<?php echo htmlspecialchars($service['average'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-min="<?php echo htmlspecialchars($service['min'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-max="<?php echo htmlspecialchars($service['max'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-type="<?php echo htmlspecialchars($service['type'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-cancel="<?php echo htmlspecialchars($service['cancel'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-refill="<?php echo htmlspecialchars($service['refill'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-refill-period="<?php echo htmlspecialchars($service['refill_period'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-link-type="<?php echo htmlspecialchars($service['link_type'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-dripfeed="<?php echo htmlspecialchars($service['dripfeed'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-price="<?php echo htmlspecialchars($service['price'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-name="<?php echo htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-speed="<?php echo htmlspecialchars($service['speed'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-quality="<?php echo htmlspecialchars($service['quality'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-description="<?php echo htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-is-free="<?php echo htmlspecialchars($service['is_free'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-free-number="<?php echo htmlspecialchars($service['free_number'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-tags="<?php echo htmlspecialchars(json_encode($service['tags']), ENT_QUOTES, 'UTF-8'); ?>"
                                                        >
                                                            <?php echo htmlspecialchars($display_text, ENT_QUOTES, 'UTF-8'); ?>
                                                        </option>
                                                    <?php } ?>
                                                <?php } ?>
                                            <?php } ?>
                                        </select>
                                        <span class="help-block service-tags"></span>
                                    </div>
                                    <?php
                                    $hidden_desc = $fast_order ? "" : "";
                                    ?>

                                    <?php if (!$fast_order): //اگر سفارش سریع بود نشون نده ?>
                                        <div class="kt-col-xs-12 kt-col-md-12 service-info-box" id="descBoxMobile">
                                            <?php include(__DIR__ . '/service-info-box.php') ?>
                                        </div>
                                    <?php endif; ?>
                                    <div id="insert-order-data" style="display: none">
                                        <div class="order-default-link">
                                            <label><?php _e("Link", SAMYAR_TEXT_DOMAIN); ?></label>
                                            <input type="text" name="link" dir="ltr"
                                                   placeholder="<?php _e("Enter the link", SAMYAR_TEXT_DOMAIN); ?>"
                                                   <?php if (isset($_GET['link']) && !empty($_GET['link'])): ?>value="<?= esc_attr($_GET['link']) ?>"<?php endif; ?>/>

                                            <?php
                                            //                                            $enable_process_link = kando_get_option('enable-process-link', "1");
                                            $enable_process_link = 0;//فعلا غیر فعال میشه
                                            ?>
                                            <?php if ($enable_process_link == 1 || $enable_process_link === "1"): ?>
                                                <!--                                                <button class="button button-green kt-ajax-button alt process-link" id="process-link">بررسی لینک</button>-->
                                            <?php endif; ?>
                                        </div>
                                        <div class="process-link-result"></div>

                                        <div class="order-default-quantity">
                                            <label><?php _e('Quantity', SAMYAR_TEXT_DOMAIN); ?></label>
                                            <input inputmode="numeric" type="number" step="1" min="0" style="margin-bottom: 0"
                                                   autocomplete="off" name="quantity"
                                                   class="ajaxQuantity" dir="ltr"
                                                   value="<?php echo(isset($_GET['quantity']) && !empty($_GET['quantity']) ? esc_attr($_GET['quantity']) : ""); ?>"
                                                   placeholder="<?php _e('desired quantity', SAMYAR_TEXT_DOMAIN); ?>"/>
                                            <span class="help-block min-max"></span>
                                        </div>
	                                    <?php if ($enable_average_time == 1) { ?>
                                            <div class="order-average-time d-none">
                                                <label><?php _e("Estimated time to complete 1000 units", SAMYAR_TEXT_DOMAIN); ?></label>
                                                <input type="text" id="order-average-time" class="" disabled
                                                       placeholder="<?php _e("Estimated time to complete 1000 units", SAMYAR_TEXT_DOMAIN); ?>"/>
                                            </div>
	                                    <?php } ?>
                                        <div class="order-comments d-none">
                                            <label for=""><?php _e("Comments", SAMYAR_TEXT_DOMAIN) ?><?php _e('(1 per line)', SAMYAR_TEXT_DOMAIN) ?></label>
                                            <textarea rows="10" name="comments"
                                                      class="form-control square ajax_custom_comments"></textarea>
                                        </div>

                                        <div class="order-comments-custom-package d-none">
                                            <label for=""><?php _e("Comments", SAMYAR_TEXT_DOMAIN) ?><?php _e('(1 per line)', SAMYAR_TEXT_DOMAIN) ?></label>
                                            <textarea rows="10" name="comments_custom_package"
                                                      class="form-control square"></textarea>
                                        </div>

                                        <div class="order-usernames d-none">
                                            <label for=""><?php _e("Usernames", SAMYAR_TEXT_DOMAIN) ?></label>
                                            <input type="text" class="form-control input-tags" dir="ltr"
                                                   name="usernames" value="usenameA,usenameB,usenameC,usenameD">
                                        </div>

                                        <div class="order-usernames-custom d-none">
                                            <label for=""><?php _e("Usernames", SAMYAR_TEXT_DOMAIN) ?><?php _e('(1 per line)', SAMYAR_TEXT_DOMAIN) ?></label>
                                            <textarea rows="10" name="usernames_custom" dir="ltr"
                                                      class="form-control square ajax_custom_lists"></textarea>
                                        </div>

                                        <div class="order-hashtags d-none">
                                            <label for=""><?php _e("Hashtags (Format: #hashtag)", SAMYAR_TEXT_DOMAIN) ?></label>
                                            <input type="text" class="form-control input-tags" name="hashtags"
                                                   value="#goodphoto,#love,#nice,#sunny">
                                        </div>

                                        <div class="order-hashtag d-none">
                                            <label for=""><?php _e("Hashtag", SAMYAR_TEXT_DOMAIN) ?> </label>
                                            <input class="form-control square" type="text" name="hashtag">
                                        </div>

                                        <div class="order-username d-none">
                                            <label for=""><?php _e("Username", SAMYAR_TEXT_DOMAIN) ?></label>
                                            <input class="form-control square" dir="ltr" name="username" type="text">
                                        </div>

                                        <!-- Mentions Media Likers -->
                                        <div class="order-media d-none">
                                            <label for=""><?php _e("Media Url", SAMYAR_TEXT_DOMAIN) ?></label>
                                            <input class="form-control square" name="media_url" dir="ltr" type="link">
                                        </div>


                                        <div class="order-poll d-none">
                                            <label for=""><?php _e("Answer number", SAMYAR_TEXT_DOMAIN) ?> </label>
                                            <input class="form-control square" type="text" dir="ltr"
                                                   name="answer_number">
                                        </div>

                                        <div class="order-groups d-none">
                                            <label for=""><?php _e("Groups", SAMYAR_TEXT_DOMAIN) ?><?php _e('(1 per line)', SAMYAR_TEXT_DOMAIN) ?></label>
                                            <textarea rows="10" name="groups" class="form-control square"></textarea>
                                        </div>

                                        <!-- Subscriptions  -->
                                        <div class="row order-subscriptions d-none">

                                            <div class="kt-col-md-6">

                                                <label><?php _e("Username", SAMYAR_TEXT_DOMAIN) ?></label>
                                                <input class="form-control square" type="text" name="sub_username">

                                            </div>

                                            <div class="kt-col-md-6">

                                                <label><?php _e("New posts", SAMYAR_TEXT_DOMAIN) ?></label>
                                                <input class="form-control square" inputmode="numeric" type="number"
                                                       placeholder="" name="sub_posts">

                                            </div>

                                            <div class="kt-col-md-6">

                                                <label><?php _e("Old posts", SAMYAR_TEXT_DOMAIN) ?></label>
                                                <input class="form-control square" inputmode="numeric" type="number"
                                                       placeholder="<?php _e("minimum 1 post", SAMYAR_TEXT_DOMAIN) ?>" name="sub_old_posts">

                                            </div>

                                            <div class="kt-col-md-6">

                                                <label><?php _e("Min", SAMYAR_TEXT_DOMAIN); ?></label>
                                                <input class="form-control square" inputmode="numeric" type="number" name="sub_min"
                                                       placeholder="<?php _e("min", SAMYAR_TEXT_DOMAIN) ?>">

                                            </div>
                                            <div class="kt-col-md-6">

                                                <label><?php _e("Max", SAMYAR_TEXT_DOMAIN); ?></label>
                                                <input class="form-control square" inputmode="numeric" type="number" name="sub_max"
                                                       placeholder="<?php _e("max", SAMYAR_TEXT_DOMAIN) ?>">

                                            </div>

                                            <div class="kt-col-md-6">

                                                <label><?php _e("Delay", SAMYAR_TEXT_DOMAIN) ?>
                                                    (<?php _e("minutes", SAMYAR_TEXT_DOMAIN) ?>)</label>
                                                <select name="sub_delay" class="form-control square">
                                                    <option value="0"><?php _e("No delay", SAMYAR_TEXT_DOMAIN) ?></option>
                                                    <option value="5">5</option>
                                                    <option value="10">10</option>
                                                    <option value="15">15</option>
                                                    <option value="30">30</option>
                                                    <option value="60">60</option>
                                                    <option value="90">90</option>
                                                </select>

                                            </div>

                                            <div class="kt-col-md-6">

                                                <label><?php _e("Expiry", SAMYAR_TEXT_DOMAIN) ?></label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control" onkeydown="return false" placeholder=""
                                                           id="expiry">
                                                    <input type="hidden" id="expiry-db" name="sub_expiry" />
                                                    <?php
                                                    $current_language = kando_get_user_language();
                                                    $is_persian = $current_language === 'fa_IR';
                                                    ?>
                                                    <samyar-datepicker
                                                            target="#expiry"
                                                            <?php if($current_language !== 'fa_IR'){ ?>
                                                                calendar="miladi"
                                                            <?php } ?>
                                                            hidden-target="#expiry-db"
                                                            format="YYYY/MM/DD"
                                                            hide-sub-dates>
                                                    </samyar-datepicker>
                                                </div>

                                            </div>

                                        </div>
                                        <?php
                                        //	                    if (get_option("enable_drip_feed", "") == 1) {
                                        ?>
                                        <div class="row drip-feed-option d-none">
                                            <div class="kt-col-md-12">

                                                <div class="form-label"><?php _e("Drip-feed", SAMYAR_TEXT_DOMAIN) ?>
                                                    <label class="custom-switch">
                                        <span class="custom-switch-description m-r-20"><i class="fas fa-question-circle"
                                                                                          data-tooltip="<?php _e("What is Drip-feed?", SAMYAR_TEXT_DOMAIN) ?>"></i></span>

                                                        <input type="hidden" name="is_drip_feed" value="0">
                                                        <input type="checkbox" name="is_drip_feed" value="1"
                                                               class="is_drip_feed custom-switch-input"
                                                               data-tooltip="<?php _e("What is Drip-feed?", SAMYAR_TEXT_DOMAIN) ?>"
                                                               data-toggle="collapse" data-target="#drip-feed"
                                                               aria-expanded="false"
                                                               aria-controls="drip-feed">
                                                        <span class="custom-switch-indicator"></span>
                                                    </label>
                                                </div>


                                                <div class="row collapse" id="drip-feed">

                                                    <div class="kt-col-md-6" style="padding-left: 3px">

                                                        <label><?php _e("Runs", SAMYAR_TEXT_DOMAIN) ?></label>
                                                        <input class="form-control square ajaxDripFeedRuns" inputmode="numeric"
                                                               type="number" name="runs" value="1">

                                                    </div>
                                                    <div class="kt-col-md-6" style="padding-right: 3px">

                                                        <label><?php _e("Interval (in minutes)", SAMYAR_TEXT_DOMAIN) ?></label>
                                                        <input class="form-control square" min="0" step="1" inputmode="numeric"
                                                               type="number" name="interval" value="10">
                                                        <!--
                                                        <select name="interval" class="form-control square">
                                                            <?php
                                                        for ($i = 1; $i <= 60; $i++) {
                                                            if ($i % 10 == 0) {
                                                                ?>
                                                                    <option value="<?= $i ?>"><?= $i ?></option>
                                                                <?php }
                                                        } ?>
                                                        </select>
-->
                                                    </div>

                                                    <div class="kt-col-md-12">

                                                        <label><?php _e("Total Quantity", SAMYAR_TEXT_DOMAIN) ?></label>
                                                        <input class="form-control square" name="total_quantity" inputmode="numeric"
                                                               type="number" disabled>

                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php //} ?>
                                    </div>
                                </div>

                            </div>

                            <div class="kt-row">
                                <div class="samyar-form-loading"></div>
                                <div id="order_review" class=" column kt-col-xs-12 kt-col-md-12 kando_show_factor"
                                     style="margin-top: 40px;display: none">
                                    <table class="shop_table kandopanel-factor-table">
                                        <thead>
                                        <tr>
                                            <th class="product-name"><?php _e("Service", SAMYAR_TEXT_DOMAIN); ?></th>
                                            <th class="product-total"><?php _e("Price", SAMYAR_TEXT_DOMAIN); ?></th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <tr class="cart_item">
                                            <td class="product-name">
                            <span class="product-title">
							    <?php _e("Service name", SAMYAR_TEXT_DOMAIN); ?>&nbsp;<strong class="product-quantity">&times; <?php _e('Quantity', SAMYAR_TEXT_DOMAIN); ?> </strong></span>
                                            </td>
                                            <td class="product-total">
                                                0
                                            </td>
                                        </tr>
                                        </tbody>
                                        <tfoot>

                                        <tr class="cart-subtotal" style="display: none">
                                            <th> <?php _e('Total price', SAMYAR_TEXT_DOMAIN); ?></th>
                                            <td><span class=" amount">0&nbsp;<span
                                                            class=""></span></span>
                                            </td>
                                        </tr>


                                        <tr class="cart-discount" style="display: none">
                                            <th>تخفیف سبد خرید</th>
                                            <td class="align-left" data-title="تخفیف سبد خرید">
                                                0
                                            </td>
                                        </tr>
                                        <tr class="order-total">
                                            <th><?php _e("Amount payable", SAMYAR_TEXT_DOMAIN); ?></th>
                                            <td><strong><span class="amount">0&nbsp;<span
                                                                class=""><?php kando_get_currency_base_text(true) ?></span></span></strong>
                                            </td>
                                        </tr>


                                        </tfoot>
                                    </table>

                                    <?php if (!is_user_logged_in()): ?>
                                        <?php

                                        //اگر مدیر در تنظیمات گفته که نیازی به تایید موبایل نیست
                                        $enable_otp_order = (bool)kando_get_option('enable-otp-order', 1);
                                        $email_verification = (bool)kando_get_option('enable-email-verification', 0);
                                        $note = __("Note: If you don't need to confirm the mobile number for each order, just register on the site and log in to your account.", SAMYAR_TEXT_DOMAIN);
                                        if ($email_verification) {
                                            $note = __("Note: If you don't need to confirm the email for each order, just register on the site and log in to your account.", SAMYAR_TEXT_DOMAIN);
                                        }
                                        ?>
                                        <?php if ($enable_otp_order) {// اگر تایید شماره همراه فعال هست ?>
                                            <p style="margin-top:20px;color:#AF0000"><?php echo $note; ?></p>
                                        <?php } ?>
                                        <div class="checkout_coupon" style="margin-top:30px">

                                            <?php if ($email_verification) { ?>
                                                <p class="form-row form-row-first">
                                                    <input type="text" name="email" dir="ltr" class="input-text"
                                                           placeholder="<?php _e("Email", SAMYAR_TEXT_DOMAIN); ?>"
                                                           id="email" value=""/>
                                                </p>
                                            <?php } else { ?>
                                                <p class="form-row form-row-first">
                                                    <input type="text" name="mobile" dir="ltr" class="input-text"
                                                           placeholder="<?php _e("Mobile", SAMYAR_TEXT_DOMAIN); ?>"
                                                           id="mobile-number" value=""/>
                                                </p>
                                            <?php } ?>
                                            <?php if ($enable_otp_order) {// اگر تایید شماره همراه فعال هست ?>
	                                            <?php if ( kando_get_option('google-captcha-enable') == 1 ) : ?>
                                                    <div class="form-group" style="display: flex; justify-content: center; margin-bottom: 15px;">
                                                        <div class="g-recaptcha" data-sitekey="<?php echo esc_attr( kando_get_option('google-captcha-key') ); ?>"></div>
                                                    </div>
	                                            <?php endif; ?>
                                                <p class="form-row form-row-last">
                                                    <a href="#"
                                                       class="button button-red kt-ajax-button samyar-verify-send"
                                                       style="margin-top:-10px;line-height: 28px;"><?php _e("Send verification code", SAMYAR_TEXT_DOMAIN); ?></a>
                                                </p>

                                                <div class="clear"></div>
                                                <?php kando_order_otp_boxes(); ?>
                                            <?php } ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php
                                    $enable_note_for_admin = kando_get_option('enable-note-for-admin', 1);

                                    if ($enable_note_for_admin == "1"):
                                        ?>
                                        <div>
                                        <textarea style="height: 110px;margin-top: 20px;" name="user_note"
                                                  class="input-text " id="user_note"
                                                  placeholder="<?php _e("Your note to the manager (not necessary)", SAMYAR_TEXT_DOMAIN); ?>"></textarea>
                                        </div>
                                    <?php endif ?>
                                    <?php
                                    $enable_agree_order = kando_get_option('enable-agree-order', "1");
                                    $agree_order_text = kando_get_option('samyar-agree-order-text', __("I have read and agree to [term].", SAMYAR_TEXT_DOMAIN));
                                    $link = kando_get_option('samyar-agree-order-link', "");

                                    // تعیین URL بر اساس وجود یا عدم وجود لینک
                                    $url = empty($link)
                                        ? __("Rules and regulations", SAMYAR_TEXT_DOMAIN)
                                        : sprintf(
                                            '<a class="terms-tag" href="%s" target="_blank">%s</a>',
                                            esc_url($link),
                                            __("Rules and regulations", SAMYAR_TEXT_DOMAIN)
                                        );

                                    // جایگزینی [term] با URL
                                    $text = str_replace('[term]', $url, $agree_order_text);


                                    if ($enable_agree_order === "1"):
                                        ?>

                                        <input type="hidden" name="agree" value="0">
                                        <input type="checkbox" value="1" id="agree-order" name="agree">
                                        <label style="margin: 20px 0;font-size: 15px;font-weight: bold;"
                                               class="publish-notification" for="agree-order"><?= $text ?></label>
                                    <?php endif; ?>

                                    <?php include(SAMYAR_DIR_TEMPLATE . '/gateways-list/gateways-list.php') ?>
                                    <div class="form-row place-order" style="display: flex; gap: 10px;">

	                                    <?php if (class_exists('Kando_Plus_Cart_Manager') && (bool)kando_get_option('kando_plus_cart_enable', '0')): ?>
                                            <button type="button" class="button button-secondary kt-ajax-button alt" id="kando_add_to_cart_btn" style="flex: 1; background-color: #f0ad4e; border-color: #eea236; color: white;">
                                                <i class="fa fa-shopping-cart"></i> <?php _e('Add to Cart', 'kando-plus'); ?>
                                            </button>
	                                    <?php endif; ?>

                                        <button class="button button-green kt-ajax-button alt" style="flex: 1;"
                                                id="place_order"><?php _e("Add order", SAMYAR_TEXT_DOMAIN); ?></button>
                                    </div>
                                </div>
                            </div>

                        </div>
                        <?php if (!$fast_order): //اگر سفارش سریع بود نشون نده ?>
                            <div class="column kt-col-xs-12 kt-col-md-5 service-info-box" id="descBoxDesktop">
                                <?php include(__DIR__ . '/service-info-box.php') ?>
                            </div>
                        <?php endif; ?>
                    </form>
                    <form method="POST" class="samyar-form mass-order-form" style="display:none">
                        <?php wp_nonce_field('new_order_mass_nonce', 'new_order_mass_nonce'); ?>
                        <input type="hidden" name="action" value="samyar_order_mass">
                        <?php
                        $col = $fast_order ? 12 : 7;
                        ?>
                        <div class="column kt-col-xs-12 kt-col-md-<?= $col ?>">

                            <div class="new-api-form-outer">
                                <div class="new-api-provider-form-errors"></div>
                                <div class="samyar-form-loading"></div>
                                <div class="clearfix">

                                    <?php
                                    $hidden_desc = $fast_order ? "" : "kt-hidden-md kt-hidden-lg";
                                    ?>
                                    <div class="new-ticket-help <?= $hidden_desc ?>"
                                         style="padding: 6px 30px;margin-bottom: 11px;">
                                        <ul>
                                            <li><?php _e("Description Here you can place your orders easily! Please be sure to check all prices and delivery times before ordering! Once an order has been submitted, it cannot be cancelled.", SAMYAR_TEXT_DOMAIN); ?></li>
                                            <li><?php _e("To send a bulk order, you must first log in to your account.", SAMYAR_TEXT_DOMAIN); ?></li>
                                            <li><?php _e("To send a bulk order, you must charge your wallet first.", SAMYAR_TEXT_DOMAIN); ?></li>
                                        </ul>
                                    </div>
                                    <div id="insert-order-data">
                                        <div class="order-default-link">
                                            <textarea id="editor" rows="14" dir="ltr" name="mass_order"
                                                      class="form-control square"
                                                      placeholder="service_id|quantity|link"></textarea>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <div class="kt-row">

                                <div id="order_review" class=" column kt-col-xs-12 kt-col-md-12"
                                     style="margin-top: 5px;">
                                    <?php
                                    if ($enable_note_for_admin == "1"):
                                        ?>
                                        <div>
                                        <textarea style="height: 110px;margin-top: 20px;" name="user_note"
                                                  class="input-text " id="user_note"
                                                  placeholder="<?php _e("Your note to the manager (not necessary)", SAMYAR_TEXT_DOMAIN); ?>"></textarea>
                                        </div>
                                    <?php endif ?>
                                    <?php
                                    $enable_agree_order = kando_get_option('enable-agree-order', "1");
                                    $agree_order_text = kando_get_option('samyar-agree-order-text', __("I have read and agree to [term].", SAMYAR_TEXT_DOMAIN));
                                    $link = kando_get_option('samyar-agree-order-link', "");

                                    // تعیین URL بر اساس وجود یا عدم وجود لینک
                                    $url = empty($link)
                                        ? __("Rules and regulations", SAMYAR_TEXT_DOMAIN)
                                        : sprintf(
                                            '<a class="terms-tag" href="%s" target="_blank">%s</a>',
                                            esc_url($link),
                                            __("Rules and regulations", SAMYAR_TEXT_DOMAIN)
                                        );

                                    // جایگزینی [term] با URL
                                    $text = str_replace('[term]', $url, $agree_order_text);


                                    if ($enable_agree_order === "1"):
                                        ?>

                                        <input type="hidden" name="agree" value="0">
                                        <input type="checkbox" value="1" id="agree-mass-order" name="agree">
                                        <label style="margin: 20px 0;font-size: 15px;font-weight: bold;"
                                               class="publish-notification" for="agree-mass-order"><?= $text ?></label>
                                    <?php endif; ?>
                                    <div id="payment" class="woocommerce-checkout-payment">
                                        <div class="form-row place-order">
                                            <button class="button button-green kt-ajax-button alt"
                                                    id="place_order"><?php _e("Add order", SAMYAR_TEXT_DOMAIN); ?></button>
                                        </div>
                                    </div>
                                    <div id="kando-mass-errors" style="margin-top: 12px;"></div>
                                </div>
                            </div>

                        </div>

                        <?php if (!$fast_order && $enable_send_order_mass == 1): //اگر سفارش سریع بود نشون نده ?>
                            <div class="column kt-col-xs-12 kt-col-md-5 kt-hidden-xs kt-hidden-sm">
                                <div class="new-ticket-help">
                                    <!--                <img src="-->
                                    <?php //echo SAMYAR_DIR_IMG ?><!--/new-ticket-help.webp"/>-->
                                    <h3 style="text-align: center"><?php _e("Service description", SAMYAR_TEXT_DOMAIN); ?></h3>
                                    <ul>
                                        <li><?php _e("Description Here you can place your orders easily! Please be sure to check all prices and delivery times before ordering! Once an order has been submitted, it cannot be cancelled.", SAMYAR_TEXT_DOMAIN); ?></li>
                                        <li><?php _e("To send a bulk order, you must first log in to your account.", SAMYAR_TEXT_DOMAIN); ?></li>
                                        <li><?php _e("To send a bulk order, you must charge your wallet first.", SAMYAR_TEXT_DOMAIN); ?></li>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>


                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    var catId = "<?= isset($cat_id) ? $cat_id : '' ?>";
    var GetQuantity = "<?= isset($_GET['quantity']) ? $_GET['quantity'] : '' ?>";
</script>


<script>
    jQuery(function ($) {
        var $form = $('.single-order-form');
        if (!$form.length) return;

        kandoSetDefaultGateway($form);
        kandoToggleCardSelect($form);
        // روش صحیح: تابع را مستقیماً پاس دهید، نه نتیجه آن را
        $(document).on("change", '.single-order-form #payment_method', function () {
            kandoToggleCardSelect($form);
        });

        $(document).on("change", '.single-order-form input[name="payment_method"]', function () {
            kandoToggleCardSelect($form);
        });
    });
</script>