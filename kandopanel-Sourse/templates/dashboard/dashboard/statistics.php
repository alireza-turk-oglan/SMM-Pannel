<?php

use kandopanel\packageController;
use samyar\Order;
use samyar\orderController;
use samyar\priceController;
use samyar\Ticket;
use samyar\ticketController;
use samyar\walletController;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

global $wpdb;
// 1. کش کردن تابع ادمین
$is_admin = samyar_is_admin();
?>
<div class="kt-row">
    <div class="column kt-col-xs-12 kt-col-md-12">
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <i class="elegant-icon icon_piechart"></i>
                <h5 class="dashboard-posts-title"><?php _e( "Statistics", SAMYAR_TEXT_DOMAIN ); ?></h5>
            </div>
            <div class="dashboard-posts-list">
                <div class="kt-row dashboard-boxs">
                    <div class="kt-row dashboard-boxs">

						<?php if ( ! $is_admin ) { ?>
                            <!--start statics-->

							<?php
							$current_user_id = get_current_user_id();

							// 2. جایگزینی متدهای ORM با کوئری بومی سبک
							$order_number = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$wpdb->prefix}samyar_orders WHERE uid = %d", $current_user_id));
							$ticket_number = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$wpdb->prefix}samyar_tickets WHERE uid = %d", $current_user_id));

							$text    = __( "Regular User", SAMYAR_TEXT_DOMAIN );
							$icon    = "/svg/author.svg";
							$bgcolor = "#0f1c70";

							$package = packageController::getInstance();
							$giving_representation = $package->kando_user_has_package( $current_user_id );//آیا اصلا نمایندگی بهش داده شده
							$representation_level = $package->kando_get_package_type( $current_user_id );//می یاد بررسی میکنه ببینه بسته خریداری شده چی هست؟

							if ( $giving_representation ) {
								switch ( $representation_level ) {
									case '1'://طلایی
										$text    = __( "Golden Package", SAMYAR_TEXT_DOMAIN );
										$icon    = "/svg/author_golden.svg";
										$bgcolor = "#7d4309";
										break;
									case '2'://نقره ای
										$text    = __( "Silver Package", SAMYAR_TEXT_DOMAIN );
										$icon    = "/svg/author_diamond.svg";
										$bgcolor = "#08506e";
										break;
									case '3'://برنزی
										$text    = __( "Bronze Package", SAMYAR_TEXT_DOMAIN );
										$icon    = "/svg/author_bronze.svg";
										$bgcolor = "#4b2607";
										break;
									default://عادی
										$text    = __( "Regular User", SAMYAR_TEXT_DOMAIN );
										$icon    = "/svg/author.svg";
										$bgcolor = "#0f1c70";
										break;
								}
							}

							$representation_active = (bool) kando_get_option( 'representation-active', 0 );
							$end_package_date      = $package->kando_get_active_package_end_date( $current_user_id );
							?>
							<?php if ( $representation_active ): ?>
                                <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                    <div class="dashboard-box" style="background-color:<?= esc_attr($bgcolor) ?>">
                <span class="dashboard-box-inner" style="text-align: center;display: block;">
                    <span class="dashboard-box-text"><span><img width="56%" src="<?= esc_url(SAMYAR_DIR_IMG . $icon) ?>"/></span></span>
                    <h5 class="dashboard-box-title"><?php _e( "Type", SAMYAR_TEXT_DOMAIN ); ?>: <?= esc_html($text) ?></h5>
                    <?php if ( ! is_null( $end_package_date ) && $giving_representation && $representation_level > 0 ) { ?>
                        <h5 class="dashboard-box-title"><?php _e( "End date:", SAMYAR_TEXT_DOMAIN ); ?><?= esc_html(date_i18n('Y/m/d', strtotime($end_package_date))) ?></h5>
                    <?php } ?>
                </span>
                                    </div>
                                </div>
							<?php endif; ?>

                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-default">
                                    <a class="dashboard-box-inner"
                                       href="<?= esc_url( home_url( 'dashboard/?action=orders' ) ) ?>"
                                       data-wpel-link="internal">
                                        <span class="dashboard-box-text"><span><?= esc_html($order_number) ?></span></span>
                                        <h5 class="dashboard-box-title"><?php _e( "Orders", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="elegant-icon icon_toolbox_alt dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>

							<?php
							$enable_show_cost_user = kando_get_option( 'enable-show-cost-user', 1 );
							if ( $enable_show_cost_user || $enable_show_cost_user === "1" ): ?>

                                <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                    <div class="dashboard-box dashboard-box-blue">
                                        <a class="dashboard-box-inner"
                                           href="<?= esc_url( home_url( 'dashboard/?action=payments' ) ) ?>"
                                           data-wpel-link="internal">
                <span class="dashboard-box-text">
                    <span><?php echo samyar_get_cost_for_user() ?></span>
                </span>
                                            <h5 class="dashboard-box-title"><?php _e( "Amount of Cost", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                            <i class="elegant-icon icon_book_alt dashboard-box-icon"></i>
                                        </a>
                                    </div>
                                </div>

							<?php endif; ?>

                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-green">
                                    <a class="dashboard-box-inner"
                                       href="<?= esc_url( home_url( 'dashboard/?action=tickets' ) ) ?>"
                                       data-wpel-link="internal">
                                        <span class="dashboard-box-text"><span><?= esc_html($ticket_number) ?></span></span>
                                        <h5 class="dashboard-box-title"><?php _e( "Tickets", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="elegant-icon icon_lifesaver dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-violet">
                                    <a class="dashboard-box-inner"
                                       href="<?= esc_url( home_url( 'dashboard/?action=add-credit' ) ) ?>"
                                       data-wpel-link="internal">
                <span class="dashboard-box-text">
                    <span class="woocommerce-Price-amount amount"><?= walletController::getInstance()->getUserCredit( $current_user_id )['price_for_show_formatted'] ?></span>
                </span>
                                        <h5 class="dashboard-box-title"><?php _e( "Balance", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="elegant-icon icon_wallet dashboard-box-icon"></i>
                                    </a>
                                    <a href="<?= esc_url( home_url( 'dashboard/?action=add-credit' ) ) ?>"
                                       class="dashboard-add-credit-button elegant-icon icon_plus"
                                       data-wpel-link="internal"></a>
                                </div>
                            </div>

                            <!--end statics-->
						<?php } ?>

						<?php if ( $is_admin ) { ?>
                            <!--start statics for admin-->
                            <!-- آمار کلی-->

                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-default">
                                    <a class="dashboard-box-inner" href="<?= esc_url( admin_url( 'users.php' ) ) ?>"
                                       data-wpel-link="internal">
                                        <span class="dashboard-box-text"><span><?= number_format_i18n( (int) kando_stats_cached( kando_stats_key( 'total_users' ), function () { $c = count_users(); return (int) $c['total_users']; } ) ) ?></span></span>
                                        <h5 class="dashboard-box-title"><?php _e( "Number of Users", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="fas fa-users dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>
							<?php
							// 3. کوئری یکپارچه برای شمارش سفارشات و تمام وضعیت‌های تیکت‌ها (کاهش ۵ کوئری به ۲ کوئری)
							$order_counts = (int) kando_stats_cached( kando_stats_key( 'orders_total_count' ), function () use ( $wpdb ) {
	return (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$wpdb->prefix}samyar_orders" );
} );

							$ticket_counts = $wpdb->get_row("
                                SELECT 
                                    SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as waiting,
                                    SUM(CASE WHEN status = 'answered' THEN 1 ELSE 0 END) as answered,
                                    SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed,
                                    COUNT(id) as all_statuses
                                FROM {$wpdb->prefix}samyar_tickets
                            ");
							?>
                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-blue">
                                    <a class="dashboard-box-inner"
                                       href="<?= esc_url( home_url( 'dashboard/?action=orders' ) ) ?>"
                                       data-wpel-link="internal">
                <span class="dashboard-box-text">
                    <span><?php echo number_format_i18n($order_counts) ?> </span>
                </span>
                                        <h5 class="dashboard-box-title"><?php _e( "Orders", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="fas fa-shopping-basket dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>
							<?php

							?>
                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-green">
                                    <a class="dashboard-box-inner" href="<?= esc_url( admin_url( 'users.php' ) ) ?>"
                                       data-wpel-link="internal">
                <span class="dashboard-box-text">
                    <span class="woocommerce-Price-amount amount"><?php echo priceController::kandoFormatPrice( Total_users_money_balance(), false )['price_for_show_formatted'] ?> </span>
                </span>
                                        <h5 class="dashboard-box-title"><?php _e( "Total Users Balance", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="elegant-icon icon_wallet dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-violet">
                                    <a class="dashboard-box-inner"
                                       href="<?= esc_url( home_url( 'dashboard/?action=providers' ) ) ?>"
                                       data-wpel-link="internal">
                <span class="dashboard-box-text">
                    <span class="woocommerce-Price-amount amount"><?php echo priceController::kandoFormatPrice( (float) Total_providers_money_balance_with_conversion(), false )['price_for_show_formatted'] ?> </span>
                </span>
                                        <h5 class="dashboard-box-title"><?php _e( "Total Providers Balance", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="elegant-icon icon_wallet dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>


                            <!--آمار تیکت ها-->

                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-tickets">
                                    <a class="dashboard-box-inner"
                                       href="<?= esc_url( home_url( 'dashboard/?action=tickets' ) ) ?>"
                                       data-wpel-link="internal">
                                        <span class="dashboard-box-text"><span><?= number_format_i18n((int)$ticket_counts->all_statuses) ?></span></span>
                                        <h5 class="dashboard-box-title"><?php _e( "Tickets", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="fal fa-ticket-alt dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-tickets">
                                    <a class="dashboard-box-inner"
                                       href="<?= esc_url( home_url( 'dashboard/?action=tickets' ) ) ?>"
                                       data-wpel-link="internal">
                <span class="dashboard-box-text">
                    <span><?= number_format_i18n((int)$ticket_counts->waiting) ?> </span>
                </span>
                                        <h5 class="dashboard-box-title"><?php _e( "Response", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="fal fa-mailbox dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-tickets">
                                    <a class="dashboard-box-inner"
                                       href="<?= esc_url( home_url( 'dashboard/?action=tickets' ) ) ?>"
                                       data-wpel-link="internal">
                <span class="dashboard-box-text">
                    <span><?= number_format_i18n((int)$ticket_counts->answered) ?> </span>
                </span>
                                        <h5 class="dashboard-box-title"><?php _e( "Answered", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="fal fa-mailbox dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3">
                                <div class="dashboard-box dashboard-box-tickets">
                                    <a class="dashboard-box-inner"
                                       href="<?= esc_url( home_url( 'dashboard/?action=tickets&section=closed' ) ) ?>"
                                       data-wpel-link="internal">
                                        <span class="dashboard-box-text"><span><?= number_format_i18n((int)$ticket_counts->closed) ?></span></span>
                                        <h5 class="dashboard-box-title"><?php _e( "Closed", SAMYAR_TEXT_DOMAIN ); ?></h5>
                                        <i class="fal fa-ticket dashboard-box-icon"></i>
                                    </a>
                                </div>
                            </div>


							<?php do_action( 'kando_dashboard_stats' ) ?>
                            <!--end statics for admin-->
						<?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>