<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\walletController;

get_header();

// =========================================================================
// 1. RAM Caching & Pre-fetching Layer (Micro-Optimizations)
// =========================================================================
$options = settingsController::getInstance();
$wallet  = walletController::getInstance();

// واکشی یکباره شناسه کاربر و جلوگیری از اجرای مکرر توابع وردپرس
$current_user_id = get_current_user_id();

// واکشی اعتبار فقط یک بار و ذخیره در رم جهت جلوگیری از کوئری مجدد در HTML
$user_credit_data = $wallet->getUserCredit($current_user_id);
$user_credit_formatted = isset($user_credit_data['price_for_show_formatted']) ? $user_credit_data['price_for_show_formatted'] : '0';

// کش کردن URLها برای جلوگیری از پردازش مجدد رشته‌ها
$add_credit_url = home_url('dashboard/?action=add-credit');

// جلوگیری از XSS و کش کردن متغیرهای GET
$action  = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : "";
$section = isset($_GET['section']) ? sanitize_text_field($_GET['section']) : "";
// =========================================================================
?>
    <div class="wrapper <?= esc_attr($action) ?>">
        <div class="page-inner-holder">
            <nav class="panel-header clearfix">
                <div class="panel-menu-button">
                    <i class="panel-menu-button-inner"></i>
                </div>
                <ul class="panel-header-inner">
					<?php include(SAMYAR_DIR_TEMPLATE . '/dashboard/menu-li.php'); ?>
                </ul>

                <a href="<?php echo esc_url($add_credit_url) ?>" class="panel-header-wallet"
                   style="display: none" data-wpel-link="internal">
                    <?php echo kando_lucide_svg('wallet', 18); ?>
                    <span>
                    <span class="woocommerce-Price-amount amount">
                        <?= esc_html($user_credit_formatted) ?>
                    </span>
                </span>
                </a>

                <div class="panel-responsive-menu clearfix">
                    <ul>
						<?php include(SAMYAR_DIR_TEMPLATE . '/dashboard/menu-li.php'); ?>
                    </ul>
                </div>
            </nav>

            <div class="woocommerce-MyAccount-content">
                <div class="woocommerce-notices-wrapper"></div>
				<?php include(SAMYAR_DIR_TEMPLATE . '/template-switcher.php') ?>
            </div>
        </div>
    </div>
<?php get_footer(); ?>