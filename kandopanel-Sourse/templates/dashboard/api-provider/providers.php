<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM، جلوگیری از N+1 در توابع کاپبیلیتی و فرمت تاریخ
// ======================================================================

global $wpdb;

// 1. پیش‌فرض متغیرهای صفحه‌بندی
$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
$user_id = get_current_user_id();
$items_per_page = get_user_meta($user_id, 'items_per_page', true);
$items_per_page = $items_per_page ?: 30;

$limit = (int) $items_per_page;
$offset = ($limit * $paged) - $limit;

// 2. ساخت شرط فیلتر بدون استفاده از ORM
$where = " WHERE 1=1";
if (isset($_GET['active']) && $_GET['active'] == 1) {
	$where .= " AND status = 1";
}
if (isset($_GET['active']) && $_GET['active'] == 0) {
	$where .= " AND status = 0";
}

$table_name = $wpdb->prefix . 'samyar_api_provider';

// 3. کوئری مستقیم دیتابیس برای واکشی پروایدرها (فقط فیلدهای ضروری)
$providers = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT id, name, balance, base_currency, description, update_at, autosync, multi_status, status, site_link 
         FROM {$table_name} 
         {$where} 
         ORDER BY id DESC 
         LIMIT %d OFFSET %d",
		$limit, $offset
	)
);

// 4. کوئری شمارش کل آیتم‌ها برای صفحه‌بندی (با در نظر گرفتن فیلتر)
$total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_name} {$where}");

// 5. کش کردن توابع سنگین وردپرسی خارج از حلقه (Loop Caching)
$can_update_provider_status = kando_user_can('update_provider_status');
$can_edit_provider = kando_user_can('edit_provider');
$can_update_provider_balance = kando_user_can('update_provider_balance');
$can_update_provider_sync = kando_user_can('update_provider_sync');
$can_update_provider_services = kando_user_can('update_provider_services');
$can_delete_provider = kando_user_can('delete_provider');

$date_format = get_option('date_format');
$time_format = get_option('time_format');

?>
<div class="kando-buttons-wrapper">
    <!--    <span class="button button-default">API Providers</span>-->
    <a href="<?php echo esc_attr(home_url('dashboard/?action=providers&section=new')) ?>"
       class="button button-light add-api-provider" data-wpel-link="internal"><?php _e('Add Provider', SAMYAR_TEXT_DOMAIN); ?></a>

    <a href="<?php echo esc_attr(home_url('dashboard/?action=providers&section=new-service')) ?>"
       class="button button-light add-api-provider" data-wpel-link="internal"><?php _e('New Services', SAMYAR_TEXT_DOMAIN); ?></a>


    <a href="<?php echo esc_attr(home_url('dashboard/?action=providers&active=0')) ?>"
       class="button button-red" data-wpel-link="internal"><?php _e('Inactive Providers', SAMYAR_TEXT_DOMAIN); ?></a>
    <a href="<?php echo esc_attr(home_url('dashboard/?action=providers&active=1')) ?>"
       class="button button-green" data-wpel-link="internal"><?php _e('Active Providers', SAMYAR_TEXT_DOMAIN); ?></a>
    <a href="<?php echo esc_attr(home_url('dashboard/?action=providers&section=status-check')) ?>" class="button button-blue" data-wpel-link="internal"><?php _e('Check Providers Status', SAMYAR_TEXT_DOMAIN); ?></a>

</div>
<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_link"></i>
        <h5 class="dashboard-posts-title"><?php _e('API Providers', SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list">
		<?php
		if ($providers):
			?>

            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e('ID', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Name', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Balance', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Description', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Last Sync', SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php if ($can_update_provider_status) { ?>
                        <th><span class="nobr"><?php _e('Auto Sync', SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e('Group Status Check', SAMYAR_TEXT_DOMAIN); ?><span class=" button-orange btn-small"
                                                                                                           data-tooltip="<?php _e('Make sure this feature is enabled in the provider', SAMYAR_TEXT_DOMAIN); ?>"><i
                                            class="fal fa-info-circle"></i></span></span></th>
                        <th><span class="nobr"><?php _e('Status', SAMYAR_TEXT_DOMAIN); ?></span></th>
					<?php } ?>
                    <th><span class="nobr"><?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>

                <tbody>
				<?php
				foreach ($providers as $provider):
					?>
                    <tr id="provider-<?php echo esc_attr($provider->id) ?>">
                        <td data-title="<?php _e('ID', SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_attr($provider->id) ?>
                        </td>
                        <td data-title="<?php _e('Name', SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_attr($provider->name) ?>
                        </td>
                        <td class="credit" data-title="<?php _e('Balance', SAMYAR_TEXT_DOMAIN); ?>">
							<?php
							$credit = "";
							switch ($provider->base_currency) {
								case "USD":
									if (!is_null($provider->balance)) {
										$credit = number_format($provider->balance, 2) . ' ' . __('USD', SAMYAR_TEXT_DOMAIN);
									}

									break;
								case "IRT":

									if (!is_null($provider->balance)) {
										$credit = number_format($provider->balance, 0) . ' ' . __('Toman', SAMYAR_TEXT_DOMAIN);
									}
									break;
								case "IRR":
									if (!is_null($provider->balance)) {
										$credit = number_format($provider->balance, 0) . ' ' . __('Rial', SAMYAR_TEXT_DOMAIN);
									}
									break;
								default:
									if (!is_null($provider->balance)) {
										$credit = number_format($provider->balance, 0);
									}
									break;
							}
							?>
							<?php echo $credit ?>
                        </td>
                        <td data-title="<?php _e('Description', SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_attr($provider->description) ?>
                        </td>
                        <td data-title="<?php _e('Last Sync', SAMYAR_TEXT_DOMAIN); ?>">
							<?php
							if ($provider->update_at) {
								echo date_i18n($date_format . ' ' . $time_format, strtotime($provider->update_at));
							} else {
								echo __('Not Synced', SAMYAR_TEXT_DOMAIN);
							}
							?>
                        </td>
						<?php if ($can_update_provider_status) { ?>
                            <td data-title="<?php _e('Auto Sync', SAMYAR_TEXT_DOMAIN); ?>">

                                <label class="custom-switch">
                                    <input type="checkbox" name="autosync-provider" data-type="autosync_provider"
                                           data-id="<?php echo esc_attr($provider->id) ?>"
                                           class="ajax-switch custom-switch-input"
                                           data-toggle="collapse"
                                           aria-expanded="false" <?php echo checked($provider->autosync, 1); ?>>
                                    <span class="custom-switch-indicator"></span>
                                </label>

                            </td>
                            <td data-title="<?php _e('Group Status Check', SAMYAR_TEXT_DOMAIN); ?>">

                                <label class="custom-switch">
                                    <input type="checkbox" name="multistatus-provider" data-type="multistatus_provider"
                                           data-id="<?php echo esc_attr($provider->id) ?>"
                                           class="ajax-switch custom-switch-input"
                                           data-toggle="collapse"
                                           aria-expanded="false" <?php echo checked($provider->multi_status, 1); ?>>
                                    <span class="custom-switch-indicator"></span>
                                </label>

                            </td>
                            <td data-title="<?php _e('Status', SAMYAR_TEXT_DOMAIN); ?>">

                                <label class="custom-switch">
                                    <input type="checkbox" name="disable-provider" data-type="provider"
                                           data-id="<?php echo esc_attr($provider->id) ?>"
                                           class="ajax-switch custom-switch-input"
                                           data-toggle="collapse"
                                           aria-expanded="false" <?php echo checked($provider->status, 1); ?>>
                                    <span class="custom-switch-indicator"></span>
                                </label>

                            </td>
						<?php } ?>
                        <td data-title="<?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?>">
							<?php if (!is_null($provider->site_link)) { ?>
                                <a href="<?= esc_attr($provider->site_link) ?>" target="_blank"><span
                                            class="button button-orange btn-small"
                                            data-tooltip="<?php _e('Go to Provider Website', SAMYAR_TEXT_DOMAIN); ?>"><i
                                                class="fal fa-link"></i></span></a>
							<?php } ?>
							<?php if ($can_edit_provider) { ?>
                                <a href="<?php echo esc_attr(home_url('dashboard/?action=providers&section=edit&id=' . esc_attr($provider->id))) ?>">
                                    <span class="button button-default btn-small" data-tooltip="<?php _e('Edit', SAMYAR_TEXT_DOMAIN); ?>"><i
                                                class="fal fa-edit"></i></span>
                                </a>
							<?php } ?>

							<?php if ($can_update_provider_balance) { ?>
                                <span class="button button-violet btn-small sync-credit-provider"
                                      data-id="<?php echo esc_attr($provider->id) ?>" data-tooltip="<?php _e('Update Balance', SAMYAR_TEXT_DOMAIN); ?>"><i
                                            class="fal fa-dollar-sign"></i></span>
							<?php } ?>

							<?php if ($can_update_provider_sync) { ?>
                                <a href="<?php echo esc_attr(home_url('dashboard/?action=providers&section=sync-services&id=' . esc_attr($provider->id))) ?>"><span
                                            class="button button-green btn-small"
                                            data-tooltip="<?php _e('Sync Services', SAMYAR_TEXT_DOMAIN); ?>"><i
                                                class="fal fa-sync"></i></span></a>
							<?php } ?>

							<?php if ($can_update_provider_services) { ?>
                                <a href="<?php echo esc_attr(home_url('dashboard/?action=providers&section=service-list&id=' . esc_attr($provider->id))) ?>"><span
                                            class="button button-blue btn-small"
                                            data-tooltip="<?php _e('Service List', SAMYAR_TEXT_DOMAIN); ?>"><i
                                                class="fal fa-list"></i></span></a>
							<?php } ?>

							<?php if ($can_update_provider_balance) { ?>
                                <span class="button button-orange btn-small run-smart-diagnostics"
                                      data-id="<?php echo esc_attr($provider->id) ?>"
                                      data-tooltip="<?php _e('تست و عیب‌یابی هوشمند', SAMYAR_TEXT_DOMAIN); ?>">
        <i class="fal fa-stethoscope"></i>
    </span>
							<?php } ?>

							<?php if ($can_delete_provider) { ?>
                                <span class="button button-aqua btn-small delete-provider"
                                      data-id="<?php echo esc_attr($provider->id) ?>" data-tooltip="<?php _e('Delete', SAMYAR_TEXT_DOMAIN); ?>"><i
                                            class="fal fa-trash"></i></span>

							<?php } ?>


                        </td>
                    </tr>
				<?php endforeach; ?>
                </tbody>
            </table>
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
					samyar_pagination($total, $limit, $paged)
					?>
                </div>
            </div>


		<?php
		else:
			?>
            <span class="services-notfound"><?php _e('No providers have been added yet.', SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
    <a href="<?php echo esc_attr(home_url('dashboard/?action=providers&section=new')) ?>"
       class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
</div>

<style>
    /* استایل‌های مدرن و واکنش‌گرای عیب‌یاب */
    .kando-diag-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.75);
        backdrop-filter: blur(4px);
        z-index: 99999;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }
    .kando-diag-content {
        background: #ffffff;
        width: 100%;
        max-width: 650px;
        border-radius: 12px;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        max-height: 90vh;
        animation: diagFadeIn 0.3s ease-out;
    }
    @keyframes diagFadeIn {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .kando-diag-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px 25px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .kando-diag-header h3 {
        margin: 0;
        font-size: 1.25rem;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .kando-diag-close {
        font-size: 1.5rem;
        color: #64748b;
        cursor: pointer;
        transition: color 0.2s;
        line-height: 1;
    }
    .kando-diag-close:hover {
        color: #ef4444;
    }
    .kando-diag-body {
        padding: 25px;
        overflow-y: auto;
    }
    .kando-diag-steps {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 25px;
    }
    .kando-diag-step {
        display: flex;
        align-items: center;
        gap: 15px;
        font-size: 0.95rem;
        color: #475569;
        padding: 15px;
        background: #f1f5f9;
        border-radius: 8px;
        transition: all 0.3s ease;
        border: 1px solid transparent;
    }
    .kando-diag-step.active-step {
        background: #fff;
        border-color: #cbd5e1;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .kando-diag-step i {
        font-size: 1.2rem;
        width: 24px;
        text-align: center;
    }
    .kando-diag-alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 0.95rem;
        line-height: 1.6;
        display: none;
    }
    .kando-diag-alert strong {
        display: block;
        margin-bottom: 5px;
        font-size: 1.05rem;
    }
    .kando-diag-ticket {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
    }
    .kando-diag-ticket h4 {
        margin: 0 0 12px 0;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .kando-diag-ticket textarea {
        width: 100%;
        padding: 12px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-family: inherit;
        font-size: 0.9rem;
        color: #334155;
        resize: vertical;
        direction: rtl;
        line-height: 1.5;
    }
    .kando-diag-actions {
        padding: 20px 25px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        justify-content: flex-end;
    }
    .kando-diag-actions button {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 20px;
        font-size: 0.95rem;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        transition: opacity 0.2s;
    }
    .kando-diag-actions button:hover {
        opacity: 0.9;
    }

    /* واکنش‌گرایی برای موبایل */
    @media (max-width: 600px) {
        .kando-diag-actions {
            flex-direction: column;
        }
        .kando-diag-actions button {
            width: 100%;
        }
        .kando-diag-body {
            padding: 15px;
        }
    }
</style>

<div id="samyar-diagnostics-modal" class="kando-diag-overlay">
    <div class="kando-diag-content">
        <div class="kando-diag-header">
            <h3><i class="fal fa-stethoscope" style="color:#f59e0b;"></i> <?php _e('Smart Connection Diagnostics', SAMYAR_TEXT_DOMAIN); ?></h3>
            <span class="kando-diag-close">&times;</span>
        </div>

        <div class="kando-diag-body">
            <!-- نمایش مراحل تست -->
            <div class="kando-diag-steps">
                <div class="kando-diag-step" id="step-dns">
                    <i class="fal fa-circle step-icon"></i> 1. <?php _e('DNS & Domain Resolution Check', SAMYAR_TEXT_DOMAIN); ?>
                </div>
                <div class="kando-diag-step" id="step-tcp">
                    <i class="fal fa-circle step-icon"></i> 2. <?php _e('Port & Firewall (TCP) Check', SAMYAR_TEXT_DOMAIN); ?>
                </div>
                <div class="kando-diag-step" id="step-proxy">
                    <i class="fal fa-circle step-icon"></i> 3. <?php _e('Proxy Health & Reachability Check', SAMYAR_TEXT_DOMAIN); ?>
                </div>
                <div class="kando-diag-step" id="step-ssl">
                    <i class="fal fa-circle step-icon"></i> 4. <?php _e('Secure Connection (SSL/TLS) Validation', SAMYAR_TEXT_DOMAIN); ?>
                </div>
                <div class="kando-diag-step" id="step-http">
                    <i class="fal fa-circle step-icon"></i> 5. <?php _e('Final HTTP/cURL Request Test', SAMYAR_TEXT_DOMAIN); ?>
                </div>
            </div>

            <div id="diag-final-message" class="kando-diag-alert"></div>

            <!-- بخش نمایش تیکت‌ها -->
            <div id="diag-tickets-area" style="display:none;">
                <div class="kando-diag-ticket" id="box-ticket-host" style="display:none;">
                    <h4 style="color:#ef4444;"><i class="fal fa-server"></i> <?php _e('Suggested Ticket for Hosting Support:', SAMYAR_TEXT_DOMAIN); ?></h4>
                    <textarea id="text-ticket-host" readonly rows="5"></textarea>
                    <button class="button button-default copy-ticket-btn" data-target="text-ticket-host" style="margin-top: 10px;"><?php _e('Copy Ticket Text', SAMYAR_TEXT_DOMAIN); ?></button>
                </div>

                <div class="kando-diag-ticket" id="box-ticket-provider" style="display:none;">
                    <h4 style="color:#3b82f6;"><i class="fal fa-cloud"></i> <?php _e('Suggested Ticket for API Provider:', SAMYAR_TEXT_DOMAIN); ?></h4>
                    <textarea id="text-ticket-provider" readonly rows="5"></textarea>
                    <button class="button button-default copy-ticket-btn" data-target="text-ticket-provider" style="margin-top: 10px;"><?php _e('Copy Ticket Text', SAMYAR_TEXT_DOMAIN); ?></button>
                </div>
            </div>
        </div>

        <!-- دکمه‌ها و توضیحات راهنما که به صورت هوشمند مدیریت می‌شوند -->
        <div id="diag-actions-area" class="kando-diag-actions" style="display: none; flex-direction: column; align-items: flex-end; gap: 10px;">
            <p id="diag-helper-text" style="margin: 0; font-size: 0.85rem; color: #64748b; text-align: right; display: none;">
				<?php _e('If network restrictions or Cloudflare blocks your connection, you can let the system automatically test and bypass network rules using alternative protocols.', SAMYAR_TEXT_DOMAIN); ?>
            </p>
            <div style="display: flex; gap: 10px; width: 100%; justify-content: flex-end;" id="diag-buttons-wrapper">
                <button class="button button-green" id="btn-fix-connection" style="display: none;">
                    <i class="fal fa-magic"></i> <?php _e('Try to Find Alternative Route', SAMYAR_TEXT_DOMAIN); ?>
                </button>
                <button class="button button-secondary" id="btn-reset-connection" style="background:#ef4444; color:white; display: none;">
                    <i class="fal fa-undo"></i> <?php _e('Reset to Default', SAMYAR_TEXT_DOMAIN); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    jQuery(document).ready(function($) {
        let currentProviderId = null;

        $(document).on('click', '.run-smart-diagnostics', function(e) {
            e.preventDefault();

            currentProviderId = $(this).data('id');
            let $modal = $('#samyar-diagnostics-modal');

            // ریست کردن ظاهر مدال
            $('.step-icon').removeClass('fa-check-circle fa-times-circle fa-minus-circle fa-spinner fa-spin').addClass('fa-circle').css('color', '#94a3b8');
            $('.kando-diag-step').removeClass('active-step');
            $('#diag-final-message, #diag-tickets-area, #box-ticket-host, #box-ticket-provider, #diag-actions-area, #btn-fix-connection, #btn-reset-connection, #diag-helper-text').hide();
            $modal.css('display', 'flex');

            $('#step-dns').addClass('active-step');
            $('#step-dns .step-icon').removeClass('fa-circle').addClass('fa-spinner fa-spin').css('color', '#3b82f6');

            $.ajax({
                url: kando_data.ajaxurl,
                type: 'POST',
                dataType: 'JSON',
                data: {
                    action: 'samyar_run_smart_diagnostics',
                    id: currentProviderId
                },
                success: function(response) {
                    if (response.success) {
                        updateDiagnosticSteps(response.data);
                    } else {
                        alert('<?php _e('Error running diagnostics:', SAMYAR_TEXT_DOMAIN); ?> ' + response.data);
                        $modal.hide();
                    }
                },
                error: function() {
                    alert('<?php _e('Server connection error. Please try again.', SAMYAR_TEXT_DOMAIN); ?>');
                    $modal.hide();
                }
            });
        });

        $(document).on('click', '#btn-fix-connection', function() {
            let $btn = $(this);
            let originalHtml = $btn.html();
            $btn.html('<i class="fal fa-spinner fa-spin"></i> <?php _e('Testing protocols...', SAMYAR_TEXT_DOMAIN); ?>').prop('disabled', true);

            $.post(kando_data.ajaxurl, { action: 'samyar_fix_connection', id: currentProviderId }, function(res) {
                alert(res.data);
                $btn.html(originalHtml).prop('disabled', false);
                if(res.success) { $('#samyar-diagnostics-modal').fadeOut(200); }
            });
        });

        $(document).on('click', '#btn-reset-connection', function() {
            if(confirm('<?php _e('Are you sure you want to reset the connection settings to default?', SAMYAR_TEXT_DOMAIN); ?>')) {
                $.post(kando_data.ajaxurl, { action: 'samyar_reset_connection', id: currentProviderId }, function(res) {
                    alert(res.data);
                    if(res.success) { $('#samyar-diagnostics-modal').fadeOut(200); }
                });
            }
        });

        $(document).on('click', '.kando-diag-close', function() {
            $('#samyar-diagnostics-modal').fadeOut(200);
        });

        $(document).on('click', '.copy-ticket-btn', function() {
            let targetId = $(this).data('target');
            let copyText = document.getElementById(targetId);
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            document.execCommand("copy");

            let $btn = $(this);
            let originalText = $btn.text();
            $btn.html('<i class="fal fa-check"></i> <?php _e('Copied!', SAMYAR_TEXT_DOMAIN); ?>').css({'background': '#10b981', 'color': '#fff', 'border-color': '#10b981'});

            setTimeout(() => {
                $btn.html(originalText).css({'background': '', 'color': '', 'border-color': ''});
            }, 2000);
        });

        function updateDiagnosticSteps(data) {
            const steps = ['dns', 'tcp', 'proxy', 'ssl', 'http'];
            $('.kando-diag-step').removeClass('active-step');

            steps.forEach(function(step) {
                let $icon = $('#step-' + step + ' .step-icon');
                $icon.removeClass('fa-spinner fa-spin fa-circle');

                if (data.steps[step]) {
                    if (data.steps[step].status) {
                        $icon.addClass('fa-check-circle').css('color', '#10b981');
                    } else {
                        $icon.addClass('fa-times-circle').css('color', '#ef4444');
                        $('#step-' + step).addClass('active-step');
                    }
                } else {
                    $icon.addClass('fa-minus-circle').css('color', '#cbd5e1');
                }
            });

            let $msgBox = $('#diag-final-message');
            $msgBox.html('<strong><?php _e('Diagnostics Result:', SAMYAR_TEXT_DOMAIN); ?> </strong>' + data.recommended_action).slideDown();

            $('#diag-actions-area').css('display', 'flex');

            if (data.success) {
                // اگر اتصال سالم باشد، دکمه یافتن مسیر جایگزین پنهان می‌شود و کاربر سردرگم نمی‌شود (پیشنهاد ۱)
                $msgBox.css({'background-color': '#ecfdf5', 'color': '#065f46', 'border': '1px solid #a7f3d0'});
                $('#btn-fix-connection').hide();
                $('#diag-helper-text').hide();

                // دکمه ریست فقط در صورتی نمایش داده می‌شود که کاربر قبلاً تنظیمات دستی داشته باشد (پیشنهاد ۲)
                // فرض بر این است که اگر مشکلی نیست، دکمه ریست هم نیازی به نمایش ندارد مگر اینکه بخواهید همیشه فعال باشد
                $('#btn-reset-connection').show();
            } else {
                // اگر خطا وجود داشته باشد، دکمه‌ها و راهنما همراه با متن توضیحی ظاهر می‌شوند (پیشنهاد ۳)
                $msgBox.css({'background-color': '#fef2f2', 'color': '#991b1b', 'border': '1px solid #fecaca'});
                $('#btn-fix-connection').show();
                $('#diag-helper-text').show();
                $('#btn-reset-connection').show();

                if (data.ticket_host || data.ticket_provider) {
                    $('#diag-tickets-area').slideDown();
                    if (data.ticket_host) {
                        $('#text-ticket-host').val(data.ticket_host);
                        $('#box-ticket-host').show();
                    }
                    if (data.ticket_provider) {
                        $('#text-ticket-provider').val(data.ticket_provider);
                        $('#box-ticket-provider').show();
                    }
                }
            }
        }
    });
</script>