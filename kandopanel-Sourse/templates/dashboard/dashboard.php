<?php
use kandopanel\currencyController;
use samyar\orderController;
use samyar\userController;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف فاجعه N+1 در get_orders_late_update_status و کش یکپارچه تنظیمات
// ======================================================================

global $wpdb;

$options = settingsController::getInstance();

// 1. کش یکپارچه تنظیمات
$settings = [
	'dashboard_image'       => kando_fix_theme_image(kando_get_option('dashboard-image', SAMYAR_DIR_IMG . '/dashboard-welcome.webp'), SAMYAR_DIR_IMG . '/dashboard-welcome.webp'),
	'enable_welcome'        => kando_get_option('enable-welcome', 1),
	'welcome_title'         => kando_get_option('welcome-title', "Welcome to the <span>Kando Panel</span> dashboard!"),
	'welcome_content'       => kando_get_option('welcome-content', "You can place orders here and also submit your issues via tickets."),
	'enable_favorite'       => (bool) kando_get_option('enable-favorite-service', 1),
];

$dashboard_image = $settings['dashboard_image'];
if (isset($dashboard_image) && !empty($dashboard_image) && is_numeric($dashboard_image)) {
	$dashboard_image = wp_get_attachment_url($dashboard_image);
}

$priceSettings = [
	'base_currency_data' => currencyController::getInstance()->getCurrencyByCode(get_option('site_currency', "IRT")),
	'user_currency_data' => currencyController::getInstance()->getCurrencyByCode(currencyController::getInstance()->getUserCurrency()),
];

// 2. جایگزینی متد N+1 با یک کوئری COUNT بومی و سبک
$count = 0;
if (kando_user_can('edit_order')) {
	$orders_table = $wpdb->prefix . 'samyar_orders';
	$current_time = current_time('mysql');
	$count = (int) $wpdb->get_var($wpdb->prepare(
		"SELECT COUNT(id) 
         FROM {$orders_table} 
         WHERE status IN ('active', 'processing', 'inprogress', 'pending', '') 
         AND main_order_id IS NULL 
         AND api_order_id > 0 
         AND service_type <> 'subscriptions' 
         AND update_at < DATE_SUB(%s, INTERVAL 1 DAY)",
		$current_time
	));
}

if ($count):
	/*
	// این بخش کامنت شده بود و بدون تغییر باقی می‌ماند
	<div class="kt-row">
		<div class="column kt-col-xs-12">
			<div class="alert alert-warning" role="alert" style="font-size: 14px;text-align: center">
				<?php _e("Some orders have not been updated for more than 1 day. Let's process them, otherwise new orders will not be reviewed.", SAMYAR_TEXT_DOMAIN); ?>
				<a style="margin-top:20px" href="<?php echo esc_url(home_url('dashboard/?action=orders&status=late_update_status')) ?>" class="button button-red" data-wpel-link="internal"><?php _e("View Orders", SAMYAR_TEXT_DOMAIN); ?></a>
			</div>
		</div>
	</div>
	*/
endif;

// 3. کش متدهای userController برای جلوگیری از فراخوانی مجدد
$userController = new userController();
$exist_mobile = $userController->exist_mobile();
$enable_sms = $userController->enable_sms();
$approved_mobile = $userController->approved_mobile();

if (!$exist_mobile && $enable_sms) {
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12">
            <div class="alert alert-warning" role="alert" style="font-size: 14px;text-align: center">
				<?php _e("Unfortunately, you have not entered your phone number. Please enter and verify your phone number in your profile before proceeding.", SAMYAR_TEXT_DOMAIN); ?>
                <br>
                <a style="margin-top:20px" href="<?php echo esc_url(home_url('dashboard/?action=edit-profile')) ?>" class="button button-red" data-wpel-link="internal"><?php _e("Go to Profile", SAMYAR_TEXT_DOMAIN); ?></a>
            </div>
        </div>
    </div>
	<?php
}

if ($exist_mobile && !$approved_mobile) {
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12">
            <div class="alert alert-warning" role="alert" style="font-size: 14px;text-align: center">
				<?php _e("Unfortunately, you have not verified your phone number. Please verify your phone number in your profile before proceeding.", SAMYAR_TEXT_DOMAIN); ?>
                <br>
                <a style="margin-top:20px" href="<?php echo esc_url(home_url('dashboard/?action=edit-profile')) ?>" class="button button-red" data-wpel-link="internal"><?php _e("Go to Profile", SAMYAR_TEXT_DOMAIN); ?></a>
            </div>
        </div>
    </div>
	<?php
}

kando_show_alerts('dashboard');

foreach ( (array) apply_filters( 'kando_dashboard_alerts', [] ) as $kando_extra_alert ) {
    ?>
    <div class="kt-row">
        <div class="column kt-col-xs-12">
            <div class="alert alert-<?php echo esc_attr( $kando_extra_alert['tone'] ); ?>" role="alert" style="font-size: 14px;text-align: center">
                <?php echo wp_kses_post( $kando_extra_alert['content'] ); ?>
                <?php if ( ! empty( $kando_extra_alert['url'] ) && ! empty( $kando_extra_alert['label'] ) ) : ?>
                    <br>
                    <a style="margin-top:20px" href="<?php echo esc_url( $kando_extra_alert['url'] ); ?>" class="button button-red"><?php echo esc_html( $kando_extra_alert['label'] ); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}

if ($settings['enable_welcome'] === "1") {
	?>
    <!--start welcome-->
    <div class="dashboard-welcome-box">
        <div class="dashboard-welcome-box-inner clearfix">
            <i class="dashboard-welcome-close"></i>

            <img src="<?php echo esc_url($dashboard_image); ?>"/>
            <div class="dashboard-welcome-box-desc">
                <h4><?php echo str_replace("کندو پنل", "<span>Kando Panel</span>", __($settings['welcome_title'], SAMYAR_TEXT_DOMAIN)); ?></h4>
                <div class="dashboard-welcome-box-text">
                    <p><?php echo __($settings['welcome_content'], SAMYAR_TEXT_DOMAIN); ?></p>
                </div>
            </div>
        </div>
    </div>
    <!--end welcome-->
<?php } ?>

<?php include SAMYAR_DIR_TEMPLATE . '/dashboard/dashboard/notifications.php'; ?>
<?php include SAMYAR_DIR_TEMPLATE . '/dashboard/dashboard/statistics.php'; ?>
<?php include SAMYAR_DIR_TEMPLATE . '/dashboard/dashboard/chart.php'; ?>
<?php include SAMYAR_DIR_TEMPLATE . '/dashboard/dashboard/order-statistics.php'; ?>
<?php include SAMYAR_DIR_TEMPLATE . '/dashboard/dashboard/refill-statistics.php'; ?>
<?php include SAMYAR_DIR_TEMPLATE . '/dashboard/dashboard/packages-statistics.php'; ?>

<?php
$enable_favorite_service = (bool)kando_get_option('enable-favorite-service', 1);
if($enable_favorite_service){
    include SAMYAR_DIR_TEMPLATE . '/dashboard/dashboard/favorite-service.php';
}
?>
<?php include SAMYAR_DIR_TEMPLATE . '/dashboard/dashboard/tickets.php'; ?>