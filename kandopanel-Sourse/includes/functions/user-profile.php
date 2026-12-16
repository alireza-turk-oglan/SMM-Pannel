<?php

use kandopanel\databaseManager;
use kandopanel\currencyController;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;
use samyar\apiLoggerController;
use samyar\Attach;
use samyar\Cancel;
use samyar\Category;
use samyar\Ifile;
use samyar\notificationController;
use samyar\Ometa;
use samyar\Order;
use samyar\orderController;
use samyar\Payment;
use samyar\priceController;
use samyar\Provider;
use samyar\cronController;
use samyar\Refill;
use samyar\Service;
use samyar\Smeta;
use samyar\Ticket;
use samyar\Umeta;
use samyar\walletController;

/**
 * Checks if the specified comment is written by the author of the post commented on.
 * (Optimized for KandoPanel High-Performance Loop)
 *
 * @param object $comment Comment data.
 *
 * @return bool
 */
function samyar_is_comment_by_post_author( $comment = null ) {
	// بررسی اولیه و سریع
	if ( ! is_object( $comment ) || empty( $comment->user_id ) ) {
		return false;
	}

	static $post_authors = [];
	$post_id = (int) $comment->comment_post_ID;

	// ۱. کش درون‌حلقه‌ای (Loop Caching) و جایگزینی get_post
	if ( ! array_key_exists( $post_id, $post_authors ) ) {
		global $wpdb;
		// واکشی مستقیم فقط ستون post_author برای جلوگیری از لود کل داده‌های مقاله
		$author = $wpdb->get_var( $wpdb->prepare( "SELECT post_author FROM {$wpdb->posts} WHERE ID = %d LIMIT 1", $post_id ) );
		$post_authors[ $post_id ] = $author ? (int) $author : false;
	}

	$post_author = $post_authors[ $post_id ];

	if ( $post_author === false ) {
		return false;
	}

	// ۲. ارزیابی اتصال‌کوتاه (Short-Circuit Evaluation):
	// اگر شناسه کاربر با شناسه نویسنده یکی نیست، اصلا نیازی به چک کردن وجودِ کاربر در دیتابیس نیست!
	$user_id = (int) $comment->user_id;
	if ( $user_id !== $post_author ) {
		return false;
	}

	// ۳. بررسی وجود کاربر (فقط در صورتی اجرا می‌شود که کامنت واقعاً مال نویسنده باشد)
	static $valid_users = [];

	if ( ! array_key_exists( $user_id, $valid_users ) ) {
		global $wpdb;
		// جایگزینی get_userdata برای جلوگیری از لود نقش‌ها (Roles) و متادیتاهای کاربر در RAM
		$user_exists = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE ID = %d LIMIT 1", $user_id ) );
		$valid_users[ $user_id ] = ! empty( $user_exists );
	}

	return $valid_users[ $user_id ];
}


function samyar_related_posts( $args = array() ) {
	global $post, $wpdb;

	$args = wp_parse_args( $args, array(
		'post_id'   => ! empty( $post ) ? $post->ID : '',
		'taxonomy'  => 'category',
		'limit'     => 4,
		'post_type' => ! empty( $post ) ? $post->post_type : 'post',
		'orderby'   => 'date',
		'order'     => 'DESC'
	) );

	if ( ! taxonomy_exists( $args['taxonomy'] ) ) {
		return;
	}

	// 🚀 نابودی ORM: واکشی سریع Termها با کوئری مستقیم
	$term_ids = $wpdb->get_col($wpdb->prepare("
        SELECT tr.term_taxonomy_id 
        FROM {$wpdb->term_relationships} tr 
        WHERE tr.object_id = %d
    ", $args['post_id']));

	if ( empty( $term_ids ) ) {
		return;
	}

	$term_ids_str = implode(',', array_map('intval', $term_ids));
	$limit = (int) $args['limit'];
	$order_sql = $args['order'] === 'ASC' ? 'ASC' : 'DESC';

	// 🚀 نابودی ORM (get_posts) و اجرای یک کوئری قدرتمند با JOIN
	$related_posts = $wpdb->get_results($wpdb->prepare("
        SELECT p.* 
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
        WHERE p.post_type = %s 
          AND p.post_status = 'publish' 
          AND p.ID != %d
          AND tr.term_taxonomy_id IN ($term_ids_str)
        GROUP BY p.ID
        ORDER BY p.post_date {$order_sql}
        LIMIT %d
    ", $args['post_type'], $args['post_id'], $limit));

	include( locate_template( 'templates/related-posts-template.php', false, false ) );
	wp_reset_postdata();
}


//افزودن ستون شماره همراه به لیست کاربران
function samyar_modify_user_table( $column ) {
	$column['mobile']     = 'شماره همراه(وضعیت تایید)';
	$column['balance']    = 'اعتبار کاربر';
	$column['app_platform'] = 'نسخه اپ';
	$column['user_price'] = 'دلخواه';
	unset( $column['posts'] );

	return $column;
}


function samyar_modify_user_table_row( $val, $column_name, $user_id ) {
	$approved = "";
	switch ( $column_name ) {
		case 'mobile' :
			$mobile_approved = get_the_author_meta( 'mobile_approved', $user_id );
			switch ( $mobile_approved ) {
				case 0:
					$approved = '<span style="color: #d01426"><span class="dashicons dashicons-no"></span></span>';
					break;
				case 1:
					$approved = '<span style="color:#6F9C1B"><span class="dashicons dashicons-yes-alt"></span></span>';
					break;
			}

			return get_the_author_meta( 'mobile', $user_id ) . '&nbsp' . $approved;
		case 'user_price' :

			$output = '<button id="kando-show-user-price" class="button button-primary kando-show-info" data-user="' . $user_id . '" data-type="show-user-price">' . __( 'Custom Price', SAMYAR_TEXT_DOMAIN ) . '</button>';
			$output .= '<button id="kando-show-user-disable-service" style="margin-top:10px" class="button button-primary kando-show-info" data-user="' . $user_id . '" data-type="show-user-disable-service">' . __( 'Disable Service', SAMYAR_TEXT_DOMAIN ) . '</button>';

			return $output;
		case 'balance' :
			$wallet = walletController::getInstance();

			$balance_cell     = $wallet->getUserCredit( $user_id, true )['price_formatted'];
			$locked_formatted = $wallet->get_locked_credit_formatted( (int) $user_id );
			if ( $locked_formatted !== '' ) {
				$balance_cell .= sprintf(
					/* translators: %s: amount locked for in-app (market) purchases */
					' (' . esc_html__( '%s locked', SAMYAR_TEXT_DOMAIN ) . ')',
					esc_html( $locked_formatted )
				);
			}

			return $balance_cell;
        case 'app_platform' :
            $platform_labels = [ 'myket' => 'مایکت', 'cafebazaar' => 'بازار', 'direct' => 'نسخه مستقیم' ];
            $platform        = get_user_meta( $user_id, 'kando_app_platform', true );

            return $platform ? esc_html( $platform_labels[ $platform ] ?? $platform ) : '-';
		default:
	}

	return $val;
}

function kando_footer_function( $hook ) {
	?>
    <!-- This is a button toggling the modal -->
    <!--	<button uk-toggle="target: #dai-add-shortcode-modal" type="button" style="display: none"></button>-->

    <!-- This is the modal -->
    <div id="kando-user-price-modal" uk-modal style="display: none">
        <div class="uk-modal-dialog" style="width: 900px;">
            <button class="uk-modal-close-default" type="button" uk-close></button>

        </div>
    </div>

	<?php
}
function samyar_extra_user_profile_fields( $user ) {
	if ( ! current_user_can( 'edit_user', $user->ID ) ) {
		return false;
	}
	if ( samyar_is_admin() ):
		// گرفتن وضعیت واقعی کاربر از کلاس پکیج کنترلر (مبتنی بر تاریخ دیتابیس)
		$active_package_id = \kandopanel\packageController::getInstance()->kando_get_package_type($user->ID);
		$giving_representation = ($active_package_id > 0) ? "1" : "0";
		$representation_level = (string)$active_package_id;
		?>
        <h3><?php _e( 'Additional Information', SAMYAR_TEXT_DOMAIN ); ?></h3>

        <table class="form-table">
            <tr>
                <th><label for="mobile"><?php _e( 'Mobile', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                <td>
                    <input type="text" name="mobile" id="mobile"
                           value="<?php echo esc_attr( get_the_author_meta( 'mobile', $user->ID ) ); ?>"
                           class="regular-text"/><br/>
                    <span class="description"><?php _e( 'Your mobile number', SAMYAR_TEXT_DOMAIN ); ?></span>
                </td>
            </tr>
            <tr>
                <th><label for="mobile_approved"><?php _e( 'Verify Mobile Number', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                <td>
					<?php $mobile_approved = get_the_author_meta( 'mobile_approved', $user->ID ); ?>
                    <label for="mobile_approved">
                        <input name="mobile_approved" type="hidden" value="0">
                        <input name="mobile_approved" type="checkbox" id="mobile_approved"
                               value="1" <?php if ( $mobile_approved == 1 ): ?> checked="checked" <?php endif; ?>>
						<?php _e( 'Verify Mobile', SAMYAR_TEXT_DOMAIN ); ?>
                    </label>
                    <br>
                </td>
            </tr>
            <tr>
                <script type="text/javascript">
                    jQuery(document).ready(function () {
                        jQuery(document).on("change", "#giving_representation", function () {
                            if (jQuery(this).is(':checked')) {
                                jQuery('.representation-level-name-wrap').show();
                            } else {
                                jQuery('.representation-level-name-wrap').hide();
                            }
                        });
                    });
                </script>
                <th><label for="giving_representation"><?php _e( 'Grant Package', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                <td>

                    <label for="giving_representation">
                        <input name="giving_representation" type="hidden" value="0">

                        <input name="giving_representation" type="checkbox" id="giving_representation"
                               value="1" <?php if ( $giving_representation === "1" ): ?> checked="checked" <?php endif; ?>>
						<?php _e( 'Enable Package', SAMYAR_TEXT_DOMAIN ); ?>
                    </label>


                    <span class="description" style="color: #d63638; display: block; margin-top: 5px; font-weight: bold;">
    ⚠️ هشدار: برای جلوگیری از باگ انقضا، پکیج‌ها دیگر از این بخش فعال نمی شوند!
    برای مدیریت، تمدید یا اعطای پکیج جدید با تاریخ انقضای دقیق، به صفحه
    <a href="<?php echo admin_url('admin.php?page=kando-purchased-packages'); ?>" style="color: #0073aa; text-decoration: underline; font-weight: bold;">
        بسته‌های خریداری شده کندوپنل
    </a>
    مراجعه کنید.
</span>
                </td>
            </tr>
            <!--
            <tr class="representation-level-name-wrap"
			    <?php if ( $giving_representation === "0" ): ?>style="display: none"<?php endif; ?>>
                <th><label for="representation_level"><?php _e( 'Package Level', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                <td>
                    <select name="representation_level" id="representation_level">
                        <option value="0"><?php _e( 'Select Package Level', SAMYAR_TEXT_DOMAIN ); ?></option>
                        <option value="1"
						        <?php if ( $representation_level === "1" ): ?>selected="selected"<?php endif; ?>><?php _e( 'Gold Level', SAMYAR_TEXT_DOMAIN ); ?>
                        </option>
                        <option value="2"
						        <?php if ( $representation_level === "2" ): ?>selected="selected"<?php endif; ?>><?php _e( 'Silver Level', SAMYAR_TEXT_DOMAIN ); ?>
                        </option>
                        <option value="3"
						        <?php if ( $representation_level === "3" ): ?>selected="selected"<?php endif; ?>><?php _e( 'Bronze Level', SAMYAR_TEXT_DOMAIN ); ?>
                        </option>
                    </select>
                </td>
            </tr>
            -->
            <tr>
                <script type="text/javascript">
                    jQuery(document).ready(function () {
                        jQuery(document).on("change", "#ban_user", function () {
                            if (jQuery(this).is(':checked')) {
                                jQuery('.ban_user_reason_wrap').show();
                            } else {
                                jQuery('.ban_user_reason_wrap').hide();
                            }
                        });
                    });
                </script>
                <th><label for="ban_user"><?php _e( 'Ban User', SAMYAR_TEXT_DOMAIN ); ?></label></th>
                <td>
					<?php $ban_user = get_the_author_meta( 'ban_user', $user->ID ); ?>
                    <label for="ban_user">
                        <input name="ban_user" type="hidden" value="0">
                        <input name="ban_user" type="checkbox" id="ban_user"
                               value="1" <?php if ( $ban_user === "1" ): ?> checked="checked" <?php endif; ?>>
						<?php _e( 'Ban User', SAMYAR_TEXT_DOMAIN ); ?>
                    </label>
                    <br>
                </td>
            </tr>
            <tr class="ban_user_reason_wrap"
			    <?php if ( $ban_user === 0 || ! isset( $ban_user ) || empty( $ban_user ) ): ?>style="display: none"<?php endif; ?>>
				<?php $ban_user_reason = get_the_author_meta( 'ban_user_reason', $user->ID ); ?>
                <th>
                    <label for="ban_user_reason"><?php _e( 'Reason for Banning User (Optional)', SAMYAR_TEXT_DOMAIN ); ?></label>
                </th>
                <td>
                    <textarea name="ban_user_reason" id="ban_user_reason"><?= $ban_user_reason ?></textarea>
                </td>
            </tr>
        </table>
	<?php
	endif;
}
function samyar_save_extra_user_profile_fields( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return false;
	}
	if ( samyar_is_admin() ) {

		update_user_meta( $user_id, 'mobile', $_POST['mobile'] );


		if ( isset( $_POST['mobile_approved'] ) ) {
			update_user_meta( $user_id, 'mobile_approved', $_POST['mobile_approved'] );
		}

		if ( isset( $_POST['giving_representation'] ) ) {
			update_user_meta( $user_id, 'giving_representation', $_POST['giving_representation'] );
		}

		update_user_meta( $user_id, 'representation_level', $_POST['representation_level'] );


		if ( isset( $_POST['ban_user'] ) ) {
			update_user_meta( $user_id, 'ban_user', $_POST['ban_user'] );
		}

		if ( isset( $_POST['ban_user_reason'] ) ) {
			update_user_meta( $user_id, 'ban_user_reason', $_POST['ban_user_reason'] );
		}
	}
}