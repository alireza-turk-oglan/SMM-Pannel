<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM های سنگین و کش کردن توابع پرتکرار
// ======================================================================

global $wpdb;

// 1. واکشی مستقیم پروایدرها با $wpdb (فقط ستون‌های ضروری برای کاهش RAM)
$providers_table = $wpdb->prefix . 'samyar_api_provider';
$providers = $wpdb->get_results(
	"SELECT id, name FROM {$providers_table} ORDER BY id DESC"
);

// 2. کش کردن تابع سنگین kando_user_can خارج از لایه‌های HTML و JS
$can_update_balance = false;
if (function_exists('kando_user_can')) {
	$can_update_balance = kando_user_can('update_provider_balance');
}

?>
<style>
    /* استایل‌های badge برای متن وضعیت */
    .status-text.provider-success {
        background-color: #28a745 !important;
        color: white;
        border-radius: 0.25rem;
        padding: 0.25rem 0.5rem;
        display: inline-block;
    }
    .status-text.provider-error {
        background-color: #dc3545 !important;
        color: white;
        border-radius: 0.25rem;
        padding: 0.25rem 0.5rem;
        display: inline-block;
    }
    .status-text.provider-checking {
        background-color: #fd7e14 !important;
        color: white;
        border-radius: 0.25rem;
        padding: 0.25rem 0.5rem;
        display: inline-block;
    }
    .status-text.provider-canceled {
        background-color: #6c757d !important;
        color: white;
        border-radius: 0.25rem;
        padding: 0.25rem 0.5rem;
        display: inline-block;
    }
    /* استایل لودینگ */
    .provider-status-loading {
        display: inline-block;
        margin-right: 8px;
        width: 16px;
        height: 16px;
        border: 2px solid #ccc;
        border-top: 2px solid #343a40;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        vertical-align: middle;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    /* استایل پیام‌ها */
    .error-message {
        color: #dc3545;
        font-size: 12px;
        max-width: 300px;
        word-wrap: break-word;
    }
    .success-message {
        color: #28a745;
        font-size: 12px;
        max-width: 300px;
        word-wrap: break-word;
    }
    .status-loading {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

</style>
<div class="kando-buttons-wrapper">
    <span class="button button-blue check-all-providers"><?php _e('Check Providers Status', SAMYAR_TEXT_DOMAIN); ?></span>
    <span class="button button-red cancel-check" style="display: none;"><?php _e('Cancel Check', SAMYAR_TEXT_DOMAIN); ?></span>
</div>
<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_link"></i>
        <h5 class="dashboard-posts-title"><?php _e('Providers Status', SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list">
		<?php
		if ($providers):
			?>
            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e('Provider Name', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Status', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Message', SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>
                <tbody>
				<?php
				foreach ($providers as $provider):
					?>
                    <tr id="provider-<?php echo esc_attr($provider->id) ?>">
                        <td data-title="<?php _e('Provider Name', SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_attr($provider->name) ?>
                        </td>
                        <td data-title="<?php _e('Status', SAMYAR_TEXT_DOMAIN); ?>" class="status">
                            <span class="status-text"><?php echo __('Pending', SAMYAR_TEXT_DOMAIN); ?></span>
                        </td>
                        <td data-title="<?php _e('Message', SAMYAR_TEXT_DOMAIN); ?>" class="message"></td>
                    </tr>
				<?php endforeach; ?>
                </tbody>
            </table>
		<?php else: ?>
            <span class="services-notfound"><?php _e('No providers have been added yet.', SAMYAR_TEXT_DOMAIN); ?></span>
		<?php endif; ?>
    </div>
</div>
<script>
    'use strict';
    var $j = jQuery;
    let isChecking = false; // متغیر برای کنترل وضعیت بررسی
    let providerRows; // تعریف متغیر سراسری برای ردیف‌های ارائه‌دهندگان

    $j(document).on('click', '.check-all-providers', function (e) {
        e.preventDefault();

        // غیرفعال کردن دکمه بررسی و نمایش دکمه لغو
        $j(this).prop('disabled', true).addClass('disabled');
        $j('.cancel-check').show();
        isChecking = true;

        // گرفتن تمام ردیف‌های ارائه‌دهندگان
        providerRows = $j('.dashboard-posts-list table tbody tr');
        let index = 0;

        function checkNextProvider() {
            if (index >= providerRows.length || !isChecking) {
                // فعال کردن دوباره دکمه بررسی و مخفی کردن دکمه لغو
                $j('.check-all-providers').prop('disabled', false).removeClass('disabled');
                $j('.cancel-check').hide();
                isChecking = false;
                return;
            }

            let $row = $j(providerRows[index]);
            let provider_id = $row.attr('id').replace('provider-', '');

            // بررسی مجوز کاربر (استفاده از متغیر کش شده سرور)
			<?php if ($can_update_balance): ?>
            // اضافه کردن لودینگ و متن "در حال بررسی" در ستون وضعیت
            $row.find('.status').html('<span class="status-loading"><span class="provider-status-loading"></span><span class="status-text provider-checking"><?php _e('Checking', SAMYAR_TEXT_DOMAIN); ?></span></span>');
            $row.find('.provider-status-loading').fadeIn(200);

            // ارسال درخواست AJAX
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'POST',
                dataType: 'JSON',
                data: { id: provider_id, action: 'samyar_check_provider' },
                success: function (response) {
                    // حذف لودینگ
                    $row.find('.provider-status-loading').fadeOut(200, function() {
                        $j(this).remove();
                    });

                    // به‌روزرسانی وضعیت و پیام
                    if (response.success) {
                        $row.find('.status').html('<span class="status-text provider-success"><?php _e('Success', SAMYAR_TEXT_DOMAIN); ?></span>');
                        $row.find('.message').html('<span class="success-message"><?php _e('Connection established successfully', SAMYAR_TEXT_DOMAIN); ?></span>');
                    } else {
                        $row.find('.status').html('<span class="status-text provider-error"><?php _e('Failed', SAMYAR_TEXT_DOMAIN); ?></span>');
                        $row.find('.message').html('<span class="error-message">' + (response.data || '<?php _e('Unknown error', SAMYAR_TEXT_DOMAIN); ?>') + '</span>');
                    }

                    // بررسی ارائه‌دهنده بعدی
                    index++;
                    setTimeout(checkNextProvider, 1000); // تاخیر 3 ثانیه
                },
                error: function (xhr, status, error) {
                    // حذف لودینگ
                    $row.find('.provider-status-loading').fadeOut(200, function() {
                        $j(this).remove();
                    });

                    // نمایش خطا
                    $row.find('.status').html('<span class="status-text provider-error"><?php _e('Failed', SAMYAR_TEXT_DOMAIN); ?></span>');
                    $row.find('.message').html('<span class="error-message"><?php _e('Server connection error', SAMYAR_TEXT_DOMAIN); ?></span>');

                    // بررسی ارائه‌دهنده بعدی
                    index++;
                    setTimeout(checkNextProvider, 3000); // تاخیر 3 ثانیه
                }
            });
			<?php else: ?>
            // اگر کاربر مجوز نداشته باشد، به ارائه‌دهنده بعدی برو
            $row.find('.status').html('<span class="status-text provider-error"><?php _e('Failed', SAMYAR_TEXT_DOMAIN); ?></span>');
            $row.find('.message').html('<span class="error-message"><?php _e('You do not have permission to check the balance', SAMYAR_TEXT_DOMAIN); ?></span>');
            index++;
            setTimeout(checkNextProvider, 3000); // تاخیر 3 ثانیه
			<?php endif; ?>
        }

        // شروع بررسی از اولین ارائه‌دهنده
        checkNextProvider();
    });

    $j(document).on('click', '.cancel-check', function (e) {
        e.preventDefault();
        isChecking = false; // توقف فرآیند بررسی
        let $currentRow = $j('.status-text.provider-checking').closest('tr');
        if ($currentRow.length) {
            $currentRow.find('.provider-status-loading').fadeOut(200, function() {
                $j(this).remove();
            });
            $currentRow.find('.status').html('<span class="status-text provider-canceled"><?php _e('Canceled', SAMYAR_TEXT_DOMAIN); ?></span>');
            $currentRow.find('.message').html('<span class="error-message"><?php _e('Check canceled', SAMYAR_TEXT_DOMAIN); ?></span>');
        }
        $j('.check-all-providers').prop('disabled', false).removeClass('disabled');
        $j('.cancel-check').hide();
    });
</script>