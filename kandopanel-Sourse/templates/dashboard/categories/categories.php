<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// نابودی ORM و حذف فاجعه N+1 با تکنیک Pre-fetching و Group By
// ======================================================================

global $wpdb;

// 1. کش کردن اطلاعات صفحه‌بندی
$user_id = get_current_user_id();
$items_per_page = get_user_meta($user_id, 'items_per_page', true);
$items_per_page = $items_per_page ?: 30;
$limit = (int) $items_per_page;
$paged  = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;
$offset = ( $limit * $paged ) - $limit;

$categories_table = $wpdb->prefix . 'samyar_categories';
$socials_table = $wpdb->prefix . 'samyar_social';
$services_table = $wpdb->prefix . 'samyar_services';

// 2. واکشی مستقیم دسته‌ها با $wpdb
$categories = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT id, name, icon, sort, social_id, description, status, link_type 
         FROM {$categories_table} 
         ORDER BY sort ASC 
         LIMIT %d OFFSET %d",
		$limit, $offset
	)
);

// 3. کوئری شمارش کل برای صفحه‌بندی
$total = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$categories_table}");

?>
<div class="tickets-navigation">
    <a href="<?php echo esc_attr( home_url( 'dashboard/?action=categories&section=new' ) ) ?>" class="button button-light" data-wpel-link="internal"><?php _e('Add Category', SAMYAR_TEXT_DOMAIN); ?></a>
</div>
<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_folder-alt"></i>
        <h5 class="dashboard-posts-title"><?php _e('Service Categories', SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list">
		<?php
		if ($categories):

			// 4. Pre-fetching و انهدام N+1 برای برندها و تعداد سرویس‌ها
			$cat_ids = [];
			$social_ids = [];
			foreach ($categories as $cat) {
				$cat_ids[] = (int) $cat->id;
				if (!empty($cat->social_id)) {
					$social_ids[] = (int) $cat->social_id;
				}
			}

			$socials_map = [];
			if (!empty($social_ids)) {
				$social_ids = array_unique($social_ids);
				$ids_format = implode(',', array_fill(0, count($social_ids), '%d'));
				$socials_data = $wpdb->get_results($wpdb->prepare("SELECT id, name, icon FROM {$socials_table} WHERE id IN ($ids_format)", $social_ids));
				foreach ($socials_data as $s) {
					$socials_map[$s->id] = $s;
				}
			}

			$services_count_map = [];
			if (!empty($cat_ids)) {
				$ids_format = implode(',', array_fill(0, count($cat_ids), '%d'));
				$counts_data = $wpdb->get_results($wpdb->prepare("SELECT cate_id, COUNT(id) as cnt FROM {$services_table} WHERE cate_id IN ($ids_format) GROUP BY cate_id", $cat_ids));
				foreach ($counts_data as $c) {
					$services_count_map[$c->cate_id] = $c->cnt;
				}
			}
			?>

            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e('ID', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Name', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Sort Order', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Number of Services', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Brand', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Description', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Status', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>

                <tbody>
				<?php
				foreach ( $categories as $category ):
					?>
                    <tr id="category-<?php echo esc_attr($category->id) ?>">
                        <td data-title="<?php _e('ID', SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_attr($category->id) ?>
                        </td>
                        <td data-title="<?php _e('Name', SAMYAR_TEXT_DOMAIN); ?>">
							<?php
							if($category->icon):
								echo kando_render_icon($category->icon) . '&nbsp;';
							endif;
							?>
							<?php echo esc_attr($category->name) ?>
                        </td>
                        <td data-title="<?php _e('Sort Order', SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_attr($category->sort) ?>
                        </td>
                        <td data-title="<?php _e('Number of Services', SAMYAR_TEXT_DOMAIN); ?>">
							<?php echo esc_attr($services_count_map[$category->id] ?? 0) ?>
                        </td>
                        <td data-title="<?php _e('Brand', SAMYAR_TEXT_DOMAIN); ?>">
							<?php
							if(!empty($category->social_id) || $category->social_id !=0):
								$social = $socials_map[$category->social_id] ?? null;
								if($social):
									$icon_val = $social->icon;
									if (strpos($icon_val, 'http') === 0 || preg_match('/\.(svg|png|jpg|jpeg)$/i', $icon_val)) {
										echo '<img src="' . esc_url($icon_val) . '" style="width: 16px; height: 16px; object-fit: contain; margin-left: 5px;" alt="brand"/>';
									} else {
										echo '<i class="' . esc_attr($icon_val) . '"></i>&nbsp;';
									}
									echo esc_html($social->name);
								endif;
							endif; ?>
                        </td>
                        <td data-title="<?php _e('Description', SAMYAR_TEXT_DOMAIN); ?>">
							<?php
							if($category->description){
								echo html_entity_decode( $category->description, ENT_QUOTES );
							}
							?>
                        </td>
                        <td data-title="<?php _e('Status', SAMYAR_TEXT_DOMAIN); ?>">
                            <label class="custom-switch">
                                <input type="checkbox" name="disable-category" data-type="category" data-id="<?php echo esc_attr($category->id) ?>" class="ajax-switch custom-switch-input" data-toggle="collapse" aria-expanded="false" <?php echo checked($category->status, 1); ?>>
                                <span class="custom-switch-indicator"></span>
                            </label>
                        </td>
                        <td data-title="<?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?>">
                            <a href="<?php echo esc_attr(home_url('dashboard/?action=categories&section=edit&id='. esc_attr($category->id) )) ?>"><span class="button button-default btn-small" data-tooltip="<?php _e('Edit', SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-edit"></i></span></a>
                            <span class="button button-aqua btn-small delete-category" data-id="<?php echo esc_attr($category->id) ?>" data-tooltip="<?php _e('Delete', SAMYAR_TEXT_DOMAIN); ?>"><i class="fal fa-trash"></i></span>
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
					samyar_pagination( $total, $limit, $paged )
					?>
                </div>
            </div>

		<?php
		else:
			?>
            <span class="services-notfound"><?php _e('No categories have been added yet.', SAMYAR_TEXT_DOMAIN); ?></span>
		<?php
		endif;
		?>
    </div>
    <a href="<?php echo esc_attr( home_url( 'dashboard/?action=categories&section=new' ) ) ?>" class="dashboard-add-post-button elegant-icon icon_plus" data-wpel-link="internal"></a>
</div>