<?php
defined('ABSPATH') || exit('No Access!');
?>
<ul class="sortable sortable-categories">
	<?php
	$c=0;
	foreach ($menus as $tab) {

	?>
    <li class="term_type_li <?php echo $tab['action'] ?> <?php if (!$tab['enable']) echo 'opacity6' ?>" data-item="<?php echo $tab['action'] ?>">
        <input type="hidden" name="menu[<?php echo $c; ?>][action]" value="<?php echo $tab['action']; ?>">
        <input type="hidden" name="menu[<?php echo $c; ?>][link]" value="<?php echo $tab['link']; ?>">
        <input type="hidden" name="menu[<?php echo $c; ?>][section]" value="<?php echo $tab['section']; ?>">
        <input type="hidden" name="menu[<?php echo $c; ?>][for_admin]" value="<?php echo $tab['for_admin']; ?>">
        <input type="hidden" name="menu[<?php echo $c; ?>][data-intro]" value="<?php echo $tab['data-intro']??""; ?>">
        <input type="hidden" name="menu[<?php echo $c; ?>][data-position]" value="<?php echo $tab['data-position']??""; ?>">
        <div class="manage-category-block" style="display: flex">
            <span class="reorder-grabber"><i uk-icon="icon: menu" style="margin-top: 18px;"></i></span>
            <div class="fields tight cf" style="padding-right:80px;">
                <span class="category-thumb-uploader category-thumb kando-icon-edit" data-category="<?php echo esc_attr($tab['action']); ?>" title="<?php esc_attr_e('Change icon', SAMYAR_TEXT_DOMAIN); ?>">
                    <span class="img-holder">
                        <?php
                        $kando_svg = kando_menu_svg_icon($tab);
                        echo $kando_svg !== '' ? $kando_svg : '<i class="' . esc_attr($tab['icon'] ?? '') . '"></i>';
                        ?>
                    </span>
                </span>
                <input type="hidden" name="menu[<?php echo $c; ?>][icon]" value="<?php echo esc_attr($tab['icon'] ?? ''); ?>">
                <input type="hidden" class="kando-icon-svg" name="menu[<?php echo $c; ?>][svg]" value="<?php echo esc_attr($tab['svg'] ?? ''); ?>">
            </div>

            <!-- نمایش نام پیش‌فرض (غیرقابل ویرایش) -->
            <span class="input" style="margin:0 10px;flex-grow: 2" title="<?php _e('نام پیش‌فرض سیستم (توسط سیستم ترجمه می‌شود)', SAMYAR_TEXT_DOMAIN); ?>">
                <input type="text" class="uk-input" disabled value="<?php echo isset($tab['default_name']) ? $tab['default_name'] : $tab['name']; ?>">
            </span>

            <!-- فیلد جدید برای نام دلخواه (اختیاری) -->
            <span class="input" style="margin:0 10px;flex-grow: 2">
                <input type="text" class="uk-input" name="menu[<?php echo $c; ?>][custom_name]" placeholder="<?php _e('نام دلخواه (اختیاری)', SAMYAR_TEXT_DOMAIN); ?>" value="<?php echo isset($tab['custom_name']) ? esc_attr($tab['custom_name']) : ''; ?>">
            </span>
            <span class="menu-status" data-endpoint="<?php echo $tab['action']; ?>">
                    <input type="hidden" name="menu[<?php echo $c; ?>][enable]" value="0">
                    <input type="checkbox" name="menu[<?php echo $c; ?>][enable]" <?php checked($tab['enable'], 1); ?> value="1">
                </span>
			<?php
			$c++;
			} ?>
        </div>


    </li>

</ul>