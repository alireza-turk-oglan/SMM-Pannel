<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM های where و count با کوئری‌های بومی $wpdb
// ======================================================================

global $wpdb;

// * paginate
$paged  = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;
$user_id = get_current_user_id();
$items_per_page = get_user_meta($user_id, 'items_per_page', true);
$items_per_page = $items_per_page ?: 30;
$limit = (int) $items_per_page;
$offset = ( $limit * $paged ) - $limit;

$notifications_table = $wpdb->prefix . 'samyar_notifications';

// 1. واکشی مستقیم اعلان‌ها با $wpdb و شرط IN
$notifications = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT id, type, title, status, created_at 
         FROM {$notifications_table} 
         WHERE type IN ('notification', 'alert') 
         ORDER BY id DESC 
         LIMIT %d OFFSET %d",
		$limit, $offset
	)
);

// 2. کوئری شمارش کل برای صفحه‌بندی
$total = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$notifications_table} WHERE type IN ('notification', 'alert')");

$title = __("Notifications", SAMYAR_TEXT_DOMAIN);
if ( kando_user_can('show_notifications') ):
	?>
    <div class="woocommerce-MyAccount-content">
        <div class="woocommerce-notices-wrapper"></div>
        <div class="tickets-navigation">
            <a href="<?php echo esc_url( home_url( 'dashboard/?action=notifications&section=new' ) ) ?>" class="button button-light" data-wpel-link="internal"><?php _e('Send Notification', SAMYAR_TEXT_DOMAIN); ?></a>
        </div>
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <i class="elegant-icon icon_lightbulb_alt"></i>
                <h5 class="dashboard-posts-title"><?php _e('Notifications', SAMYAR_TEXT_DOMAIN); ?></h5>
            </div>
            <div class="dashboard-posts-list">

				<?php if ( $notifications ): ?>
					<?php foreach ( $notifications as $notification ):
						// 3. کش کردن strtotime برای جلوگیری از پردازش مکرر
						$timestamp = strtotime($notification->created_at);
						?>
                        <a href="<?php echo esc_url( home_url( 'dashboard/?action=notifications&section=edit&id='.$notification->id ) ) ?>" class="dashboard-post" data-wpel-link="internal" style="width: 90%;">
                            <div class="dashboard-post-date">
                                <span class="dashboard-post-date-day"><?php echo date_i18n('d', $timestamp) ?></span>
                                <span class="dashboard-post-date-month"><?php echo date_i18n('M Y', $timestamp) ?></span>
                                <span class="button button-<?php if($notification->type==="notification" || $notification->type===""){echo'violet';}else{echo'red';} ?> badge-error-orders" style="margin-top: 4px;">
                                <?php if($notification->type==="notification" || $notification->type===""){echo __('Notification', SAMYAR_TEXT_DOMAIN);}else{echo __('Alert', SAMYAR_TEXT_DOMAIN);} ?>
                            </span>
                            </div>
                            <div class="dashboard-post-inner">
                                <div class="dashboard-post-title"><?php echo esc_html($notification->title) ?></div>
								<?php
								switch ($notification->status){
									case 'pending':
										echo '<span class="dashboard-post-status dashboard-post-status-not-replied">'. __('Not Published', SAMYAR_TEXT_DOMAIN) .'</span>';
										break;
									case 'publish':
										echo '<span class="dashboard-post-status dashboard-post-status-replied">'. __('Published', SAMYAR_TEXT_DOMAIN) .'</span>';
										break;
								}
								?>
                            </div>
                            <span class="button button-aqua btn-small delete-notification" data-id="<?php echo esc_attr($notification->id) ?>" data-tooltip="<?php _e('Delete', SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-trash"></i></span>
                        </a>
					<?php endforeach; ?>
                    <div class="table-footer-container">
                        <div class="item-right">
                            <label>
                                <select name="kando_select_item_per_page">
                                    <option value="10" <?php selected($items_per_page, 10); ?>>10</option>
                                    <option value="25" <?php selected($items_per_page, 25); ?>>25</option>
                                    <option value="50" <?php selected($items_per_page, 50); ?>>50</option>
                                    <option value="100" <?php selected($items_per_page, 100); ?>>100</option>
                                </select>
                            </label>
                        </div>
                        <div class="item-center">
							<?php
							samyar_pagination( $total, $limit, $paged )
							?>
                        </div>
                    </div>


				<?php else: ?>
                    <span class="services-notfound"><?php _e('No notifications have been sent yet.', SAMYAR_TEXT_DOMAIN); ?></span>
				<?php endif; ?>
            </div>
            <a href="<?php echo esc_url( home_url( 'dashboard/?action=notifications&section=new' ) ) ?>" class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
        </div>
    </div>
<?php
endif;