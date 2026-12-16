<?php
defined('ABSPATH') || exit('No Access!');

/**
 * Settings side menu: 7 collapsible categories (details.kp-cat) holding the same 26 menu items.
 *
 * Contract with admin-scripts.js (do not change):
 *  - every item is li.samyar-menu-item > a[data-toggle=X] and activates .samyar-settings-X
 *  - the main ul keeps uk-list-divider; the default item is a.samyar-active (general)
 * Open/close of categories, the "active category" logic and the global search live in kp-settings-ui.js.
 *
 * Each item: [data-toggle, uk-icon, title, description]
 */
$kp_menu_cats = [
    [
        'id'    => 'appearance',
        'icon'  => 'desktop',
        'title' => __('Appearance & Site', 'samyar'),
        'items' => [
            ['general', 'settings', __('General', 'samyar'), __('Basic plugin settings', 'samyar')],
            ['footer', 'grid', __('Footer', 'samyar'), __('Footer layout and columns', 'samyar')],
            ['blog', 'file-text', __('Blog', 'samyar'), __('Blog Settings', 'samyar')],
            ['not-found', 'warning', __('404 Page', 'samyar'), __('Not found page settings', 'samyar')],
            ['float-buttons', 'plus-circle', __('Float Buttons', 'samyar'), __('Float Buttons settings', 'samyar')],
            ['header-notification', 'bell', __('Header Notification', 'samyar'), __('Header notification settings', 'samyar')],
            ['language', 'world', __('Language', 'samyar'), __('Language and translation settings', 'samyar')],
        ],
    ],
    [
        'id'    => 'users',
        'icon'  => 'users',
        'title' => __('Users & Login', 'samyar'),
        'items' => [
            ['auth', 'user', __('Auth', 'samyar'), __('Auth settings', 'samyar')],
            ['user', 'users', __('User', 'samyar'), __('User Settings', 'samyar')],
        ],
    ],
    [
        'id'    => 'orders',
        'icon'  => 'cart',
        'title' => __('Orders & Services', 'samyar'),
        'items' => [
            ['services', 'menu', __('Services', 'samyar'), __('Services settings', 'samyar')],
            ['order', 'cart', __('Order', 'samyar'), __('Order settings', 'samyar')],
            ['dashboard', 'home', __('Dashboard', 'samyar'), __('Dashboard settings', 'samyar')],
        ],
    ],
    [
        'id'    => 'financial',
        'icon'  => 'credit-card',
        'title' => __('Financial', 'samyar'),
        'items' => [
            ['gateways', 'credit-card', __('Gateways', 'samyar'), __('Gateways Payments', 'samyar')],
            ['currency', 'pencil', __('Currency', 'samyar'), __('Profit and currency conversion', 'samyar')],
            ['packages', 'tag', __('Packages and Profits', 'samyar'), __('Representation and profits', 'samyar')],
        ],
    ],
    [
        'id'    => 'provider',
        'icon'  => 'refresh',
        'title' => __('Provider & Automation', 'samyar'),
        'items' => [
            ['cron', 'future', __('Cronjob', 'samyar'), __('Cronjob settings', 'samyar')],
            ['sync', 'refresh', __('Sync', 'samyar'), __('Auto-sync settings', 'samyar')],
            ['spsync', 'cloud-download', __('Smartpanel Sync', 'samyar'), __('Smartpanel user sync', 'samyar')],
            ['api', 'api', __('API', 'samyar'), __('API Settings', 'samyar')],
        ],
    ],
    [
        'id'    => 'communications',
        'icon'  => 'mail',
        'title' => __('Communications', 'samyar'),
        'items' => [
            ['sms', 'phone', __('SMS', 'samyar'), __('SMS settings', 'samyar')],
            ['email', 'mail', __('EMAIL', 'samyar'), __('Email settings', 'samyar')],
            ['ticket', 'lifesaver', __('Tickets', 'samyar'), __('Ticket Settings', 'samyar')],
        ],
    ],
        [
                'id'    => 'plugins',
                'icon'  => 'bolt',
                'title' => __('Plugin Settings', 'samyar'),
                'hook'  => true, // output of kando_add_settings_menu goes here
                'items' => [],
        ],
    [
        'id'    => 'system',
        'icon'  => 'settings',
        'title' => __('System', 'samyar'),
        'items' => [
            ['minor-cleaning', 'trash', __('Minor Data Cleanup', 'samyar'), __('Partial data cleanup', 'samyar')],
            ['backup', 'database', __('Backup', 'samyar'), __('Export and import settings', 'samyar')],
            ['info', 'info', __('Info and Plugins', 'samyar'), __('Info and Plugins', 'samyar')],
            ['help', 'lifesaver', __('Help', 'samyar'), __('Kandopanel Help', 'samyar')],
        ],
    ],
];

// Plugin items (hook) are buffered so the category count in the header includes them.
ob_start();
do_action('kando_add_settings_menu');
$kp_menu_hook_html  = ob_get_clean();
$kp_menu_hook_count = (int) preg_match_all('/<li\b[^>]*\bsamyar-menu-item\b/i', $kp_menu_hook_html);
?>
<ul class="uk-list uk-list-divider samyar-side-menu-list">
    <li class="samyar-menu-item samyar-theme-name">
        <img src="<?php echo SAMYAR_DIR_IMG . '/icon/cando.webp'; ?>" alt="logo">
        <strong class="samyar-theme-name"><?php _e('Kandopanel Theme', 'samyar'); ?></strong>
        <br>
        <span class="samyar-version"><?php echo __('Version', 'samyar') . ' ' . SAMYAR_THEME_VER; ?></span>
    </li>

    <li class="samyar-menu-search">
        <input type="text" id="samyar-menu-search-input" class="uk-input" autocomplete="off" placeholder="<?php esc_attr_e('Search settings...', 'samyar'); ?>">
    </li>

    <?php foreach ($kp_menu_cats as $kp_cat_index => $kp_cat) :
        $kp_cat_count = count($kp_cat['items']) + (!empty($kp_cat['hook']) ? $kp_menu_hook_count : 0);
        if ($kp_cat_count === 0) {
            continue; // e.g. "Plugin Settings" when no plugin adds a menu item
        }
        ?>
        <li class="kp-cat-item">
            <details class="kp-cat" data-kp-cat="<?php echo esc_attr($kp_cat['id']); ?>"<?php echo $kp_cat_index === 0 ? ' open' : ''; ?>>
                <summary class="kp-cat-summary">
                    <span class="kp-cat-icon" uk-icon="<?php echo esc_attr($kp_cat['icon']); ?>"></span>
                    <span class="kp-cat-title"><?php echo esc_html($kp_cat['title']); ?></span>
                    <span class="kp-cat-count"><?php echo esc_html(number_format_i18n($kp_cat_count)); ?></span>
                </summary>
                <ul class="kp-cat-list">
                    <?php foreach ($kp_cat['items'] as $kp_item) : ?>
                        <li class="samyar-menu-item">
                            <a href="#" data-toggle="<?php echo esc_attr($kp_item[0]); ?>"<?php echo $kp_item[0] === 'general' ? ' class="samyar-active"' : ''; ?>>
                                <span class="samyar-menu-icon" uk-icon="<?php echo esc_attr($kp_item[1]); ?>"></span>
                                <div class="samyar-menu-title"><?php echo esc_html($kp_item[2]); ?></div>
                                <div class="samyar-menu-description"><?php echo esc_html($kp_item[3]); ?></div>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <?php
                    if (!empty($kp_cat['hook'])) {
                        echo $kp_menu_hook_html; // output of the kando_add_settings_menu hook (plugins), unchanged
                    }
                    ?>
                </ul>
            </details>
        </li>
    <?php endforeach; ?>

    <li class="kp-gsearch">
        <ul class="kp-gsearch-list" data-kp-gsearch-list></ul>
    </li>
</ul>
