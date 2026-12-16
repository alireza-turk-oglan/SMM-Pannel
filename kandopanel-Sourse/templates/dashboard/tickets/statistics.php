<?php

use samyar\Ticket;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// کاهش ۵ کوئری شمارش به ۱ کوئری (Compensating Count Query)
// ======================================================================

global $wpdb;

$enable_ticket_statics = (bool)kando_get_option('enable-ticket-statics', 1);
if ($enable_ticket_statics) {
	$can_show_user_tickets = kando_user_can('show_user_tickets');
	$current_user_id = get_current_user_id();

	// 1. کوئری یکپارچه برای شمارش تمام وضعیت‌های تیکت
	$uid_condition = $can_show_user_tickets ? "" : $wpdb->prepare(" AND uid = %d", $current_user_id);
	$tickets_table = $wpdb->prefix . 'samyar_tickets';

	$ticket_counts = $wpdb->get_row("
        SELECT 
            SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as waiting,
            SUM(CASE WHEN status = 'answered' THEN 1 ELSE 0 END) as answered,
            SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
            COUNT(id) as all_statuses
        FROM {$tickets_table} 
        WHERE 1=1 {$uid_condition}
    ");
	$counts_map = [
		'all'        => (int) ($ticket_counts->all_statuses ?? 0),
		'waiting'    => (int) ($ticket_counts->waiting ?? 0),
		'answered'   => (int) ($ticket_counts->answered ?? 0),
		'closed'     => (int) ($ticket_counts->closed ?? 0),
		'in_progress'=> (int) ($ticket_counts->in_progress ?? 0),
	];
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-12">
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-list">
                    <div class="kt-row">
                        <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3 pt13">
                            <div class="dashboard-box dashboard-box-tickets">
                                <a class="dashboard-box-inner" href="<?php echo esc_url(home_url('dashboard/?action=tickets')) ?>" data-wpel-link="internal">
                                    <span class="dashboard-box-text"><span><?php echo esc_html($counts_map['all']); ?></span></span>
                                    <h5 class="dashboard-box-title"><?php _e("tickets", SAMYAR_TEXT_DOMAIN); ?></h5>
                                    <i class="fal fa-ticket-alt dashboard-box-icon"></i>
                                </a>
                            </div>
                        </div>
                        <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3 pt13">
                            <div class="dashboard-box dashboard-box-tickets">
                                <a class="dashboard-box-inner" href="<?php echo esc_url(home_url('dashboard/?action=tickets&status=waiting')) ?>" data-wpel-link="internal">
                                    <span class="dashboard-box-text"><span><?php echo esc_html($counts_map['waiting']); ?>&nbsp;</span></span>
                                    <h5 class="dashboard-box-title"><?php _e("Waiting for reply", SAMYAR_TEXT_DOMAIN); ?></h5>
                                    <i class="fal fa-mailbox dashboard-box-icon"></i>
                                </a>
                            </div>
                        </div>
                        <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3 pt13">
                            <div class="dashboard-box dashboard-box-tickets">
                                <a class="dashboard-box-inner" href="<?php echo esc_url(home_url('dashboard/?action=tickets&status=answered')) ?>" data-wpel-link="internal">
                                    <span class="dashboard-box-text"><span><?php echo esc_html($counts_map['answered']); ?>&nbsp;</span></span>
                                    <h5 class="dashboard-box-title"><?php _e("answered", SAMYAR_TEXT_DOMAIN); ?></h5>
                                    <i class="fal fa-mailbox dashboard-box-icon"></i>
                                </a>
                            </div>
                        </div>
                        <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3 pt13">
                            <div class="dashboard-box dashboard-box-tickets">
                                <a class="dashboard-box-inner" href="<?php echo esc_url(home_url('dashboard/?action=tickets&status=closed')) ?>" data-wpel-link="internal">
                                    <span class="dashboard-box-text"><span><?php echo esc_html($counts_map['closed']); ?></span></span>
                                    <h5 class="dashboard-box-title"><?php _e("closed", SAMYAR_TEXT_DOMAIN); ?></h5>
                                    <i class="fal fa-ticket dashboard-box-icon"></i>
                                </a>
                            </div>
                        </div>
                        <div class="column kt-col-xs-12 kt-col-sm-6 kt-col-md-3 pt13">
                            <div class="dashboard-box dashboard-box-tickets">
                                <a class="dashboard-box-inner" href="<?php echo esc_url(home_url('dashboard/?action=tickets&status=in_progress')) ?>" data-wpel-link="internal">
                                    <span class="dashboard-box-text"><span><?php echo esc_html($counts_map['in_progress']); ?></span></span>
                                    <h5 class="dashboard-box-title"><?php _e("In progress", SAMYAR_TEXT_DOMAIN); ?></h5>
                                    <i class="fal fa-ticket dashboard-box-icon"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
	<?php
}