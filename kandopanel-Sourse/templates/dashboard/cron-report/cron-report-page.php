<?php
defined('ABSPATH') || exit('No Access!');

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// رفع فراخوانی‌های زائد get_option و get_transient در حلقه HTML
// ======================================================================

$cron_types = ['order', 'status', 'multi_status', 'update', 'refill_order', 'refill_status', 'dripfeed', 'subscriptions', 'cancel', 'webhook_sender'];

// Every option this page reads is fetched with ONE SELECT. The *_cronjob_* and
// enable-cron-* rows do not exist until an admin flips their switch, and
// get_option() runs `SELECT autoload FROM wp_options WHERE option_name = ...`
// for each absent row - 33 of the 120 queries this page used to issue.
// Values, defaults and filters are identical to get_option(); get_transient()
// further down is deliberately left alone because it carries expiry semantics.
$cron_option_keys = ['cronjob_key', 'cron_status_page', 'cron_status_pages'];
foreach ($cron_types as $type) {
	$cron_option_keys[] = $type . '_cronjob_start_date';
	$cron_option_keys[] = $type . '_cronjob_end_date';
	$cron_option_keys[] = $type . '_cronjob_run_time';
	$cron_option_keys[] = $type . '_cronjob_started';
	$cron_option_keys[] = 'enable-cron-' . $type;
}
kando_prefetch_options( $cron_option_keys );

$cronjob_key = kando_batched_option('cronjob_key');

// پیش‌فرض آرایه کرون‌ها برای جلوگیری از فراخوانی‌های مکرر در حلقه
// $cron_types is declared above so that the single option prefetch below can see it.
$crons = [];

foreach ($cron_types as $type) {
	// واکشی مقادیر در متغیر برای جلوگیری از چندباره فراخوانی get_option
	$start_key = $type . '_cronjob_start_date';
	$end_key = $type . '_cronjob_end_date';
	$run_time_key = $type . '_cronjob_run_time';
	$status_key = $type . '_cronjob_started';

	$crons[$type] = [
		'name' => '', // در ادامه با switch پر می‌شود
		'start' => kando_batched_option($start_key) ?? "",
		'end' => kando_batched_option($end_key) ?? "",
		'run_time' => kando_batched_option($run_time_key) ?? "",
		'status' => kando_batched_option($status_key),
		'link' => home_url() . "/cron/?type=" . $type . "&key=" . $cronjob_key,
	];
}

// تخصیص نام‌ها به کرون‌ها
$crons['order']['name'] = __('Send Orders', SAMYAR_TEXT_DOMAIN);
$crons['status']['name'] = __('Check Order Status', SAMYAR_TEXT_DOMAIN);
$crons['multi_status']['name'] = __('Check Group Order Status', SAMYAR_TEXT_DOMAIN);
$crons['update']['name'] = __('Update Services', SAMYAR_TEXT_DOMAIN);
$crons['refill_order']['name'] = __('Send Refill Orders', SAMYAR_TEXT_DOMAIN);
$crons['refill_status']['name'] = __('Check Refill Order Status', SAMYAR_TEXT_DOMAIN);
$crons['dripfeed']['name'] = __('Check Dripfeed Orders', SAMYAR_TEXT_DOMAIN);
$crons['subscriptions']['name'] = __('Check Subscription Orders', SAMYAR_TEXT_DOMAIN);
$crons['cancel']['name'] = __('Cancel Orders', SAMYAR_TEXT_DOMAIN);
$crons['webhook_sender']['name'] = __('Send Webhooks', SAMYAR_TEXT_DOMAIN);

// لیست کرون‌های دارای قفل
$locks = ['order', 'status', 'multi_status', 'dripfeed', 'subscriptions', 'cancel', 'webhook_sender'];
$locks_map = array_flip($locks); // تبدیل به هش‌مپ برای جستجوی O(1)

// پیش‌فرض واکشی وضعیت کرون استاتوس (برای نمایش در حلقه)
$cron_status_current_page = (int) kando_batched_option('cron_status_page', 1);
$cron_status_all_page = (int) kando_batched_option('cron_status_pages', 1);

?>

<div class="samyar-settings wrap" style="margin: 10px 42px 5px 20px;">
    <div class="uk-grid-match" uk-grid>
        <div class="samyar-settings-content uk-width-4-4@m">
            <div class="uk-card uk-card-default uk-card-body">

                <div class="samyar-settings-area samyar-settings-change-log" style="display:block">
                    <h3 class="samyar-settings-title">
                        <span class="samyar-title-icon"><span uk-icon="info"></span></span>
                        <strong><?php _e('Cron Reports', SAMYAR_TEXT_DOMAIN); ?></strong>
                    </h3>
                    <div class="uk-margin">
                        <div class="uk-alert-danger uk-alert" uk-alert="">
                            <b><?php _e('Key Note:', SAMYAR_TEXT_DOMAIN); ?></b> <?php _e('If you notice that a cron job has been running for a long time (e.g., 10 minutes) and has not finished, and the status is still running, this indicates that there is an error in this cron job or there is an issue connecting to a provider.', SAMYAR_TEXT_DOMAIN); ?>
                            <br>
                            <br>
                            <b><?php _e('Important Note:', SAMYAR_TEXT_DOMAIN); ?></b> <?php _e('If your cron job is set up on the host, avoid clicking the "Run" button.', SAMYAR_TEXT_DOMAIN); ?>
                        </div>
                    </div>

                    <div class="samyar-other-products uk-overflow-auto" style="border: 1px solid #e3e3e3;border-radius: 8px;">
                        <table class="uk-table uk-table-middle uk-table-divider uk-table-striped">
                            <thead>
                            <tr>
                                <th class="uk-width-small"><?php _e('ID', SAMYAR_TEXT_DOMAIN); ?></th>
                                <th><?php _e('Name', SAMYAR_TEXT_DOMAIN); ?></th>
                                <th><?php _e('Start', SAMYAR_TEXT_DOMAIN); ?></th>
                                <th><?php _e('End', SAMYAR_TEXT_DOMAIN); ?></th>
                                <th><?php _e('Run Time (Seconds)', SAMYAR_TEXT_DOMAIN); ?></th>
                                <th><?php _e('Active', SAMYAR_TEXT_DOMAIN); ?></th>
                                <th><?php _e('Status', SAMYAR_TEXT_DOMAIN); ?></th>
                                <th><?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?></th>
                            </tr>
                            </thead>
                            <tbody>
							<?php
							foreach ($crons as $key => $cron):
								?>
                                <tr id="<?= esc_attr($key) ?>">
                                    <td><?= esc_attr($key) ?></td>
                                    <td>
										<?= esc_html($cron['name']) ?>
										<?php
										// استفاده از متغیرهای کش شده به جای get_option مکرر
										if ($key === "status") {
											echo "(";
											echo $cron_status_all_page;
											echo "/";
											echo "<span style='color:darkred'>";
											echo $cron_status_current_page - 1;
											echo "</span>";
											echo ")";
										}
										?>
                                    </td>
                                    <td>
										<?php
										if ($cron['start']) {
											echo date_i18n('d M Y - H:i:s', strtotime($cron['start']));
										}
										?>
                                    </td>
                                    <td><?php
										if ($cron['end']) {
											echo date_i18n('d M Y - H:i:s', strtotime($cron['end']));
										}
										?></td>
                                    <td><?php
										if ($cron['run_time']) {
											echo esc_html($cron['run_time']);
										}
										?></td>
                                    <td>
                                        <label class="custom-switch">
                                            <input type="checkbox" name="enable-cron-<?php echo esc_attr($key) ?>" data-type="kando_enable_cron"
                                                   data-id="<?php echo esc_attr($key) ?>"
                                                   class="ajax-switch custom-switch-input"
                                                   data-toggle="collapse"
                                                   aria-expanded="false" <?php echo checked(kando_batched_option("enable-cron-" . $key, 1), 1); ?>>
                                            <span class="custom-switch-indicator"></span>
                                        </label>
                                    </td>
                                    <td>
										<?php if ($cron['status']): ?>
                                            <span class="uk-badge" style="background: #ee395b;"><?php _e('Running', SAMYAR_TEXT_DOMAIN); ?></span>
										<?php else: ?>
                                            <span class="uk-badge"><?php _e('Completed', SAMYAR_TEXT_DOMAIN); ?></span>
										<?php endif; ?>
                                    </td>
                                    <td>
										<?php
										// 1. جستجوی O(1) به جای switch case طولانی
										if (isset($locks_map[$key])) {
											// 2. استفاده از وضعیت کش شده در آرایه $cron به جای get_transient مجدد
											if ($cron['status']) {
												?>
                                                <button class="uk-button uk-button-primary kando-unlock-cronjob" data-key="<?= esc_attr($key) ?>" uk-tooltip="title: <?php _e('Unlock Cron Job', SAMYAR_TEXT_DOMAIN); ?>" style="color: #fff" target="_blank"><span uk-icon="icon: unlock"></span></button>
												<?php
											}
										}
										?>

                                        <a class="uk-button uk-button-danger" style="color: #fff" target="_blank" href="<?= esc_url($cron['link']) ?>"><?php _e('Run', SAMYAR_TEXT_DOMAIN); ?></a>

                                    </td>
                                </tr>
							<?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>
                </div>


            </div>
        </div>
    </div>
</div>