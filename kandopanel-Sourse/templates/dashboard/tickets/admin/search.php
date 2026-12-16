<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
use samyar\Ticket;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// بهبود امنیت (XSS)
// ======================================================================

$title = __("Search Results", SAMYAR_TEXT_DOMAIN);

// Define default values for pagination
$limit = $limit ?? 10;
$paged = $paged ?? (get_query_var('paged') ? get_query_var('paged') : 1);
?>

<div class="dashboard-posts-title-holder">
    <i class="elegant-icon icon_lifesaver"></i>
    <h5 class="dashboard-posts-title"><?php echo esc_html($title); ?></h5>
</div>
<div class="dashboard-posts-list">
	<?php if ( $tickets ): ?>
		<?php foreach ( $tickets as $ticket ): ?>
            <a href="<?php echo esc_url(home_url('dashboard/?action=tickets&section=show&id=' . $ticket->id)); ?>" class="dashboard-post" data-wpel-link="internal">
                <div class="dashboard-post-date">
                    <span class="dashboard-post-date-day"><?php echo date_i18n('d', strtotime($ticket->created_at)); ?></span>
                    <span class="dashboard-post-date-month"><?php echo date_i18n('M Y', strtotime($ticket->created_at)); ?></span>
                    <span class="button button-blue badge-error-orders" style="margin-top: 4px;"><?php echo esc_html($ticket->id); ?></span>
                </div>
                <div class="dashboard-post-inner">
                    <div class="dashboard-post-title"><?php echo esc_html($ticket->title); ?></div>
					<?php
					switch ($ticket->status){
						case 'waiting':
							echo '<span class="dashboard-post-status dashboard-post-status-not-replied">' . esc_html__("Waiting for reply", SAMYAR_TEXT_DOMAIN) . '</span>';
							break;
						case 'answered':
							echo '<span class="dashboard-post-status dashboard-post-status-replied">' . esc_html__("Answered", SAMYAR_TEXT_DOMAIN) . '</span>';
							break;
						case 'closed':
							echo '<span class="dashboard-post-status dashboard-post-status-closed">' . esc_html__("Closed", SAMYAR_TEXT_DOMAIN) . '</span>';
							break;
					}
					?>
                </div>
            </a>
		<?php endforeach; ?>
		<?php
		$total = $total ?? count($tickets);
		if ($total > $limit) {
			samyar_pagination($total, $limit, $paged);
		}
		?>
	<?php else: ?>
        <p><?php esc_html_e("No tickets found matching your search criteria.", SAMYAR_TEXT_DOMAIN); ?></p>
	<?php endif; ?>
</div>
<a href="<?php echo esc_url(home_url('dashboard/?action=tickets&section=new')); ?>" class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>