<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Ticket;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM، کاهش کوئری‌های شمارش و انهدام N+1 در واکشی کاربران
// ======================================================================

global $wpdb;

$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
$user_id = get_current_user_id();
$items_per_page = get_user_meta($user_id, 'items_per_page', true) ?: 30;
$limit = (int) $items_per_page;
$offset = ($limit * $paged) - $limit;

$can_show_user_tickets = kando_user_can('show_user_tickets');
$tickets_table = $wpdb->prefix . 'samyar_tickets';

// 1. جایگزینی Ticket::where اصلی با کوئری بومی
$where = "1=1";
$params = [];

if ($can_show_user_tickets) {
	if (isset($_GET['status'])) {
		$where .= " AND status = %s";
		$params[] = sanitize_text_field($_GET['status']);
		$title_map = ['waiting' => __("Tickets awaiting response", SAMYAR_TEXT_DOMAIN), 'in_progress' => __("In progress tickets", SAMYAR_TEXT_DOMAIN), 'answered' => __("Answered tickets", SAMYAR_TEXT_DOMAIN), 'closed' => __("Closed tickets", SAMYAR_TEXT_DOMAIN)];
		$title = $title_map[$_GET['status']] ?? __("Tickets", SAMYAR_TEXT_DOMAIN);
	} else {
		$title = __("Tickets", SAMYAR_TEXT_DOMAIN);
	}
} else {
	$where .= " AND uid = %d";
	$params[] = $user_id;
	$title = __("Your Tickets", SAMYAR_TEXT_DOMAIN);
	if (isset($_GET['status'])) {
		$where .= " AND status = %s";
		$params[] = sanitize_text_field($_GET['status']);
	}
}

$params[] = $limit;
$params[] = $offset;
$tickets = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT * FROM {$tickets_table} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d",
		$params
	)
);

// 2. جایگزینی Ticket::where برای admin_tickets با کوئری بومی
$admin_tickets = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT * FROM {$tickets_table} WHERE send_to = %d AND status IN ('waiting', 'answered') ORDER BY id DESC",
		$user_id
	)
);

// 3. Pre-fetch کاربران برای رفع N+1 در حلقه‌ها
$all_uids = [];
foreach ($tickets as $t) { $all_uids[] = $t->uid; }
foreach ($admin_tickets as $t) { $all_uids[] = $t->uid; }
$users_map = [];
if (!empty($all_uids)) {
	$all_uids = array_unique(array_filter($all_uids));
	if (!empty($all_uids)) {
		$ids_format = implode(',', array_fill(0, count($all_uids), '%d'));
		$users_data = $wpdb->get_results($wpdb->prepare("SELECT ID, display_name FROM {$wpdb->prefix}users WHERE ID IN ($ids_format)", $all_uids));
		foreach ($users_data as $u) {
			$users_map[$u->ID] = $u;
		}
	}
}

// 4. جایگزینی Ticket::count با کوئری بومی
$count_params = [];
if ($can_show_user_tickets) {
	$count_where = "1=1";
	if (isset($_GET['status'])) {
		$count_where .= " AND status = %s";
		$count_params[] = sanitize_text_field($_GET['status']);
	}
} else {
	$count_where = "uid = %d";
	$count_params[] = $user_id;
}
$total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$tickets_table} WHERE {$count_where}", $count_params));

?>
<div class="kt-row">
    <div class="column kt-col-xs-12">
		<?php kando_show_alerts('tickets'); ?>
    </div>
</div>
<div class="woocommerce-MyAccount-content">
    <div class="woocommerce-notices-wrapper"></div>

	<?php include_once(__DIR__ . '/statistics.php') ?>
	<?php include_once(__DIR__ . '/buttons.php') ?>

	<?php if ($can_show_user_tickets): ?>
        <div class="kt-row">
            <div class="column kt-col-xs-12 kt-col-md-12 float-right">
                <form method="POST" class="samyar-form filter-tickets-form" style="display: none">
                    <input type="hidden" name="action" value="samyar_filter_tickets_form">
                    <div class="new-api-provider-form-errors"></div>
                    <div class="samyar-form-loading"></div>
                    <div class="clearfix">
                        <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                            <input type="text" name="query" placeholder="<?php _e("Enter here", SAMYAR_TEXT_DOMAIN); ?>">
                        </div>
                        <div class="column kt-col-xs-12 kt-col-md-5 float-right">
                            <select name="search_type">
                                <option value="0"><?php _e("Select the search type", SAMYAR_TEXT_DOMAIN); ?></option>
                                <option value="ticket-id"><?php _e("Ticket ID", SAMYAR_TEXT_DOMAIN); ?></option>
                                <option value="email"><?php _e("User email", SAMYAR_TEXT_DOMAIN); ?></option>
                                <option value="mobile"><?php _e("Mobile", SAMYAR_TEXT_DOMAIN); ?></option>
                            </select>
                        </div>
                        <div class="column kt-col-xs-12 kt-col-md-2 float-right">
                            <input type="submit" class="button button-green sen" value="<?php _e("Search", SAMYAR_TEXT_DOMAIN); ?>">
                        </div>
                    </div>
                </form>
            </div>
        </div>
	<?php endif; ?>

	<?php if ($admin_tickets): ?>
        <!-- شروع تیکت های ارسالی از مدیر -->
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <i class="elegant-icon icon_lifesaver"></i>
                <h5 class="dashboard-posts-title"><?php _e("Tickets sent by the manager", SAMYAR_TEXT_DOMAIN); ?></h5>
            </div>
            <div class="dashboard-posts-list">
				<?php foreach ($admin_tickets as $ticket): ?>
                    <a href="<?php echo esc_url(home_url('dashboard/?action=tickets&section=show&id=' . $ticket->id)) ?>" class="dashboard-post" data-wpel-link="internal">
                        <div class="dashboard-post-date">
                            <span class="dashboard-post-date-day"><?php echo date_i18n('d', strtotime($ticket->created_at)) ?></span>
                            <span class="dashboard-post-date-month"><?php echo date_i18n('M Y', strtotime($ticket->created_at)) ?></span>
                            <span class="button button-blue badge-error-orders" style="margin-top: 4px;"><?php echo esc_html($ticket->id) ?></span>
                        </div>
                        <div class="dashboard-post-inner">
                            <div class="dashboard-post-title"><?php echo esc_html($ticket->title) ?></div>
							<?php
							switch ($ticket->status) {
								case 'waiting': echo '<span class="dashboard-post-status dashboard-post-status-not-replied">'.__("Awaiting reply", SAMYAR_TEXT_DOMAIN).'</span>'; break;
								case 'in_progress': echo '<span class="dashboard-post-status dashboard-post-status-in-progress">'.__("In progress", SAMYAR_TEXT_DOMAIN).'</span>'; break;
								case 'answered': echo '<span class="dashboard-post-status dashboard-post-status-replied">'.__("Answered", SAMYAR_TEXT_DOMAIN).'</span>'; break;
								case 'closed': echo '<span class="ticket-single-status ticket-single-status-closed">'.__("closed", SAMYAR_TEXT_DOMAIN).'</span>'; break;
							}
							?>
							<?php
							if ($can_show_user_tickets && isset($users_map[$ticket->uid])) {
								echo esc_html($users_map[$ticket->uid]->display_name);
							}
							?>
                        </div>
                    </a>
				<?php endforeach; ?>
            </div>
        </div>
	<?php endif; ?>

    <div class="dashboard-posts-box dashboard-tickets-box">
        <div class="dashboard-posts-title-holder">
            <i class="elegant-icon icon_lifesaver"></i>
            <h5 class="dashboard-posts-title"><?php echo esc_html($title); ?></h5>
        </div>
        <div class="dashboard-posts-list">

			<?php if ($tickets): ?>
				<?php foreach ($tickets as $ticket): ?>
                    <a href="<?php echo esc_url(home_url('dashboard/?action=tickets&section=show&id=' . $ticket->id)) ?>" class="dashboard-post" data-wpel-link="internal">
                        <div class="dashboard-post-date">
                            <span class="dashboard-post-date-day"><?php echo date_i18n('d', strtotime($ticket->created_at)) ?></span>
                            <span class="dashboard-post-date-month"><?php echo date_i18n('M Y', strtotime($ticket->created_at)) ?></span>
                            <span class="button button-blue badge-error-orders" style="margin-top: 4px;"><?php echo esc_html($ticket->id) ?></span>
                        </div>
                        <div class="dashboard-post-inner">
                            <div class="dashboard-post-title"><?php echo esc_html($ticket->title) ?></div>
							<?php
							switch ($ticket->status) {
								case 'waiting': echo '<span class="dashboard-post-status dashboard-post-status-not-replied">'.__("Awaiting reply", SAMYAR_TEXT_DOMAIN).'</span>'; break;
								case 'in_progress': echo '<span class="dashboard-post-status dashboard-post-status-in-progress">'.__("In progress", SAMYAR_TEXT_DOMAIN).'</span>'; break;
								case 'answered': echo '<span class="dashboard-post-status dashboard-post-status-replied">'.__("Answered", SAMYAR_TEXT_DOMAIN).'</span>'; break;
								case 'closed': echo '<span class="ticket-single-status ticket-single-status-closed">'.__("closed", SAMYAR_TEXT_DOMAIN).'</span>'; break;
							}
							?>
							<?php
							if ($can_show_user_tickets && isset($users_map[$ticket->uid])) {
								echo esc_html($users_map[$ticket->uid]->display_name);
							}
							?>
                        </div>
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
						<?php samyar_pagination($total, $limit, $paged); ?>
                    </div>
                </div>
			<?php else: ?>
                <span class="services-notfound"><?php _e("No support requests have been submitted yet.", SAMYAR_TEXT_DOMAIN); ?></span>
			<?php endif; ?>
        </div>
        <a href="<?php echo esc_url(home_url('dashboard/?action=tickets&section=new')) ?>" class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
    </div>
</div>