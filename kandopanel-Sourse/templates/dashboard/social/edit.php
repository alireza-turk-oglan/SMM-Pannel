<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

use samyar\Social;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM و امن‌سازی ورودی
// ======================================================================

global $wpdb;

// 1. امن‌سازی ورودی و جایگزینی Social::find با کوئری بومی
$social_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$socials_table = $wpdb->prefix . 'samyar_social';
$social = $wpdb->get_row(
	$wpdb->prepare(
		"SELECT id, name, icon, sort, status FROM {$socials_table} WHERE id = %d",
		$social_id
	)
);

if ($social):
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-5 float-left">
            <div class="new-ticket-help">
                <img src="<?php echo SAMYAR_DIR_IMG ?>/new-ticket-help.webp"/>
                <ul>
                    <li><?php _e("You can read the tips related to this section here", SAMYAR_TEXT_DOMAIN); ?></li>
                    <li><?php _e("To use icons for Iranian social networks, use the following icon fonts:", SAMYAR_TEXT_DOMAIN); ?></li>
                    <li>knd icon-gap</li>
                    <li>knd icon-eitaa</li>
                    <li>knd icon-rubika</li>
                    <li>knd icon-soroush</li>
                    <li>knd icon-aparat</li>
                    <li>knd icon-bale</li>
                    <li>knd icon-x</li>
                    <li>knd icon-threads</li>
                </ul>
            </div>
        </div>
        <div class="column kt-col-xs-12 kt-col-md-7 float-left">
            <div class="new-api-form-outer">
                <h4 class="new-ticket-title"><?php _e("Edit Category", SAMYAR_TEXT_DOMAIN); ?></h4>
                <span class="new-ticket-text"><?php _e("Enter the information and click on update", SAMYAR_TEXT_DOMAIN); ?></span>
                <form method="POST" class="samyar-form new-social-form">
                    <input type="hidden" name="action" value="samyar_social_edit">
                    <input type="hidden" name="id" value="<?php echo esc_attr($social->id) ?>">
                    <div class="new-api-provider-form-errors"></div>
                    <div class="samyar-form-loading"></div>
                    <div class="clearfix">
                        <input type="text" name="name" value="<?php echo esc_attr($social->name) ?>" placeholder="<?php _e("Name", SAMYAR_TEXT_DOMAIN); ?>"/>
                        <label><?php _e("Icon", SAMYAR_TEXT_DOMAIN); ?></label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="text" id="kando_brand_icon" name="icon" dir="ltr" value="<?php echo esc_attr($social->icon); ?>" placeholder="<?php _e("ex: fab fa-instagram or image URL", SAMYAR_TEXT_DOMAIN); ?>" style="flex: 1;"/>
                            <button type="button" class="button button-default" id="kando_upload_icon_btn">آپلود / انتخاب فایل</button>
                        </div>
                        <div class="kt-col-xs-12">
                            <div class="kt-wc-coupon-box"><a href="https://fontawesome.com/v5/search"><?php _e("Icon List", SAMYAR_TEXT_DOMAIN); ?></a></div>
                        </div>
                        <input type="text" name="sort" value="<?php echo esc_attr($social->sort) ?>" placeholder="<?php _e("Sorting", SAMYAR_TEXT_DOMAIN); ?>"/>
                        <select name="status">
                            <option <?php echo selected($social->status, 1, false); ?> value="1"><?php _e("Active", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option <?php echo selected($social->status, 0, false); ?> value="0"><?php _e("Inactive", SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>

						<?php \samyar\socialController::getInstance()->language_translations_ui($social->id) ?>

                        <input type="submit" class="button button-green new-ticket-form-submit" value="<?php _e("Update", SAMYAR_TEXT_DOMAIN); ?>"/>
                    </div>
                </form>
            </div>
        </div>

    </div>
    <script>
        jQuery(document).ready(function($){
            var mediaUploader;
            $('#kando_upload_icon_btn').on('click', function(e) {
                e.preventDefault();
                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }
                mediaUploader = wp.media.frames.file_frame = wp.media({
                    title: 'انتخاب آیکون برند',
                    button: {
                        text: 'انتخاب تصویر'
                    },
                    multiple: false // کاربر فقط یک فایل انتخاب کند
                });
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    // قرار دادن آدرس فایل در فیلد متنی
                    $('#kando_brand_icon').val(attachment.url);
                });
                mediaUploader.open();
            });
        });
    </script>
<?php
else:
	echo '<p>' . __('Social network not found.', SAMYAR_TEXT_DOMAIN) . '</p>';
endif;