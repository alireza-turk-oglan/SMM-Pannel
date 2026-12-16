<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM سنگین و رفع باگ مقایسه نوع داده‌ها (Type Juggling)
// ======================================================================

global $wpdb;

// 1. واکشی مستقیم پروایدرها با $wpdb (فقط ستون‌های id و name برای کاهش مصرف RAM)
$providers_table = $wpdb->prefix . 'samyar_api_provider';
$providers = $wpdb->get_results(
	"SELECT id, name FROM {$providers_table} ORDER BY id DESC"
);

// 2. متغیر ID انتخاب شده کاربر را قبل از حلقه پارس و کش می‌کنیم تا از خطای Type Juggling در PHP 8+ جلوگیری شود
$selected_id = isset($_GET['id']) ? sanitize_text_field($_GET['id']) : '';

if ($providers):
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-5 float-left">
            <div class="new-ticket-help">
                <img src="<?php echo SAMYAR_DIR_IMG ?>/new-ticket-help.webp"/>
                <ul>
                    <li><?php _e('You can read the tips related to this section here', SAMYAR_TEXT_DOMAIN); ?></li>
                </ul>
            </div>
        </div>
        <div class="column kt-col-xs-12 kt-col-md-7 float-left">
            <div class="new-api-form-outer">
                <h4 class="new-ticket-title"><?php _e('Service List', SAMYAR_TEXT_DOMAIN); ?></h4>
                <span class="new-ticket-text"><?php _e('Please select the desired provider and click on "Get Services"', SAMYAR_TEXT_DOMAIN); ?></span>
                <form method="POST" class="samyar-form provider-service-list-form">
                    <input type="hidden" name="action" value="samyar_service_list">
                    <div class="new-api-provider-form-errors"></div>
                    <div class="samyar-form-loading"></div>
                    <div class="clearfix">
                        <label><?php _e('Please select the desired provider', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="provider_id">
							<?php foreach ($providers as $provider): ?>
                                <option value="<?php echo esc_attr($provider->id) ?>"
								        <?php if ($selected_id !== '' && (string)$provider->id === $selected_id): ?>selected="selected"<?php endif; ?>>
									<?php echo esc_attr($provider->name) ?>
                                </option>
							<?php endforeach; ?>
                        </select>
                        <input type="submit" class="button button-green new-ticket-form-submit" value="<?php _e('Get Services', SAMYAR_TEXT_DOMAIN); ?>"/>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-12" id="provider-services-result"></div>
    </div>
<?php
endif;