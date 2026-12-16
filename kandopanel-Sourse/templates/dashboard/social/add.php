<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}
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
                <li>knd icon-x</li>
                <li>knd icon-threads</li>
            </ul>
        </div>
    </div>
    <div class="column kt-col-xs-12 kt-col-md-7 float-left">
        <div class="new-api-form-outer">
            <h4 class="new-ticket-title"><?php _e("Add New Brand", SAMYAR_TEXT_DOMAIN); ?></h4>
            <span class="new-ticket-text"><?php _e("Enter the information and click on add", SAMYAR_TEXT_DOMAIN); ?></span>
            <form method="POST" class="samyar-form new-social-form">
                <input type="hidden" name="action" value="samyar_social_add">
                <div class="new-api-provider-form-errors"></div>
                <div class="samyar-form-loading"></div>
                <div class="clearfix">
                    <input type="text" name="name" placeholder="<?php _e("Name", SAMYAR_TEXT_DOMAIN); ?>"/>
                    <label><?php _e("Icon", SAMYAR_TEXT_DOMAIN); ?></label>
<!--                    <input type="text" name="icon" dir="ltr" placeholder="--><?php //_e("ex: fab fa-instagram or knd icon-aparat", SAMYAR_TEXT_DOMAIN); ?><!--"/>-->
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="text" id="kando_brand_icon" name="icon" dir="ltr" value="" placeholder="<?php _e("ex: fab fa-instagram or image URL", SAMYAR_TEXT_DOMAIN); ?>" style="flex: 1;"/>
                        <button type="button" class="button button-default" id="kando_upload_icon_btn">آپلود / انتخاب فایل</button>
                    </div>
                    <div class="kt-col-xs-12">
                        <div class="kt-wc-coupon-box"><a href="https://fontawesome.com/v5/search"><?php _e("Icon List", SAMYAR_TEXT_DOMAIN); ?></a></div>
                    </div>

                    <input type="text" name="sort" placeholder="<?php _e("Sorting", SAMYAR_TEXT_DOMAIN); ?>"/>

                    <?php \samyar\socialController::getInstance()->language_translations_ui() ?>
                    <input type="submit" class="button button-green new-ticket-form-submit" value="<?php _e("Submit", SAMYAR_TEXT_DOMAIN); ?>"/>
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