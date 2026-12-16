<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM و امن‌سازی ورودی
// ======================================================================

global $wpdb;

// 1. امن‌سازی ورودی و جایگزینی serviceTag::find با کوئری بومی
$tag_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$tags_table = $wpdb->prefix . 'samyar_service_tags';
$tag = $wpdb->get_row(
	$wpdb->prepare(
		"SELECT id, name, icon, background_color, status FROM {$tags_table} WHERE id = %d",
		$tag_id
	)
);

if ($tag):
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
                <form method="POST" class="samyar-form new-tag-form">
                    <input type="hidden" name="action" value="samyar_tag_edit">
                    <input type="hidden" name="id" value="<?php echo esc_attr($tag->id) ?>">
                    <div class="new-api-provider-form-errors"></div>
                    <div class="samyar-form-loading"></div>
                    <div class="clearfix">
                        <input type="text" name="name" value="<?php echo esc_attr($tag->name) ?>" placeholder="<?php _e("Name", SAMYAR_TEXT_DOMAIN); ?>"/>
                        <label><?php _e("Icon", SAMYAR_TEXT_DOMAIN); ?></label>
                        <?php kando_icon_field( 'icon', $tag->icon ); ?>
                        <div class="kt-col-xs-12">
                            <div class="kt-wc-coupon-box"><a href="https://fontawesome.com/v5/search"><?php _e("Icon List", SAMYAR_TEXT_DOMAIN); ?></a></div>
                        </div>
                        <select name="background_color" id="background_color">
                            <option value="0"><?php _e("Please select background color", SAMYAR_TEXT_DOMAIN); ?></option>
							<?php foreach (service_tags_color() as $key => $color): ?>
                                <option <?php echo selected($tag->background_color, $key, false); ?> value="<?php echo esc_attr($key) ?>"><?php echo esc_html($color['name']) ?></option>
							<?php endforeach; ?>
                        </select>

                        <select name="status">
                            <option <?php echo selected($tag->status, 1, false); ?> value="1"><?php _e("Active", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option <?php echo selected($tag->status, 0, false); ?> value="0"><?php _e("Inactive", SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>

                        <input type="submit" class="button button-green new-ticket-form-submit" value="<?php _e("Update", SAMYAR_TEXT_DOMAIN); ?>"/>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php
else:
	echo '<p>' . __('Tag not found.', SAMYAR_TEXT_DOMAIN) . '</p>';
endif;