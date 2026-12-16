<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// حذف ORM های where و count با کوئری‌های بومی
// ======================================================================

global $wpdb;

use samyar\serviceTag;
use samyar\Social;

?>
<div class="tickets-navigation">
    <a href="<?php echo esc_url( home_url( 'dashboard/?action=service-tags&section=new' ) ) ?>" class="button button-light" data-wpel-link="internal"><?php _e("Add Tag", SAMYAR_TEXT_DOMAIN); ?></a>
</div>
<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="fas fa-copyright"></i>
        <h5 class="dashboard-posts-title"><?php _e("Service Tags", SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list">
		<?php
		$paged  = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;

		$user_id = get_current_user_id();
		$items_per_page = get_user_meta($user_id, 'items_per_page', true);
		$items_per_page = $items_per_page ?: 30;
		$limit = (int) $items_per_page;
		$offset = ( $limit * $paged ) - $limit;

		// 1. جایگزینی serviceTag::where با کوئری بومی
		$tags_table = $wpdb->prefix . 'samyar_service_tags';
		$tags = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, name, icon, background_color, status FROM {$tags_table} ORDER BY id ASC LIMIT %d OFFSET %d",
				$limit, $offset
			)
		);

		if ($tags):
			?>
            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e("ID", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Name", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Icon", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Display", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Status", SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e("Actions", SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>

                <tbody>
				<?php
				foreach ( $tags as $tag ):
					?>
                    <tr id="tag-<?php echo esc_attr($tag->id) ?>">
                        <td data-title="<?php _e("ID", SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_attr($tag->id) ?>
                        </td>
                        <td data-title="<?php _e("Name", SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_html($tag->name) ?>
                        </td>
                        <td data-title="<?php _e("Icon", SAMYAR_TEXT_DOMAIN); ?>">
                            <?php echo kando_render_icon($tag->icon); ?>
                        </td>
                        <td data-title="<?php _e("Display", SAMYAR_TEXT_DOMAIN); ?>">
                            <span class="button service-tag <?php echo esc_attr($tag->background_color) ?>"><?php echo kando_render_icon($tag->icon); ?><?php echo esc_html($tag->name) ?></span>
                        </td>
                        <td data-title="<?php _e("Status", SAMYAR_TEXT_DOMAIN); ?>">
                            <label class="custom-switch">
                                <input type="checkbox" name="disable-tag" data-type="tag" data-id="<?php echo esc_attr($tag->id) ?>" class="ajax-switch custom-switch-input" data-toggle="collapse" aria-expanded="false" <?php echo checked($tag->status, 1); ?>>
                                <span class="custom-switch-indicator"></span>
                            </label>
                        </td>
                        <td data-title="<?php _e("Actions", SAMYAR_TEXT_DOMAIN); ?>">
                            <a href="<?php echo esc_url(home_url('dashboard/?action=service-tags&section=edit&id='. esc_attr($tag->id) )) ?>"><span class="button button-default btn-small" data-tooltip="<?php _e("Edit", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-edit"></i></span></a>
                            <span class="button button-aqua btn-small delete-tag" data-id="<?php echo esc_attr($tag->id) ?>" data-tooltip="<?php _e("Delete", SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-trash"></i></span>
                        </td>
                    </tr>
				<?php endforeach; ?>
                </tbody>
            </table>
            <div class="table-footer-container">
                <div class="item-right">
                    <label>
                        <select name="kando_select_item_per_page">
                            <option value="10" <?php selected($items_per_page, 10); ?>><?php _e("10", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="25" <?php selected($items_per_page, 25); ?>><?php _e("25", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="50" <?php selected($items_per_page, 50); ?>><?php _e("50", SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="100" <?php selected($items_per_page, 100); ?>><?php _e("100", SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                    </label>
                </div>
                <div class="item-center">
					<?php
					// 2. جایگزینی serviceTag::count با کوئری بومی
					$total = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$tags_table}");
					samyar_pagination( $total, $limit, $paged );
					?>
                </div>
            </div>
		<?php
		else:
			?>
            <span class="services-notfound"><?php _e("No tags have been added yet.", SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
    <a href="<?php echo esc_url( home_url( 'dashboard/?action=service-tags&section=new' ) ) ?>" class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
</div>