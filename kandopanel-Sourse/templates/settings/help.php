<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// Shortcode => description (numbers inside the descriptions are only examples)
$kp_shortcodes = [
    '[send_order_wizard]'          => __('Multi-step order form', 'samyar'),
    '[send_order_form]'            => __('Order form that can be added anywhere', 'samyar'),
    '[orders_list]'                => __('Orders list form that can be added anywhere', 'samyar'),
    '[samyar_services_list]'       => __('List of all services', 'samyar'),
    '[samyar_services cat=150]'    => __('List of services in one category (replace 150 with the category ID)', 'samyar'),
    '[kando_service id=10]'        => __('A single service (replace 10 with the service ID)', 'samyar'),
    '[show_user_total]'            => __('Number of users on the site', 'samyar'),
    '[show_orders_total]'          => __('Number of completed orders on the site', 'samyar'),
    '[show_answered_tickets_total]' => __('Number of closed tickets on the site', 'samyar'),
    '[show_services_total]'        => __('Number of active services on the site', 'samyar'),
    '[show_user_credit]'           => __("The current user's credit", 'samyar'),
];

$kp_example_link = 'https://yoursite.ir/dashboard/orders/new/?cat_id=1&service_id=10&link=https://instagram.com/farstheme/&quantity=1000';
?>
<div class="samyar-settings-area samyar-settings-help kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="lifesaver"></span></span>
        <strong><?php echo esc_html__('Help', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php
        // ---------- Documentation ----------
        kp_card_open(__('Documentation', 'samyar'), __('Learn how to use KandoPanel step by step from the full guide at the link below.', 'samyar'));
        ?>
        <p class="kp-block">
            <a href="https://wp-bazar.com/kandopanel-document/" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('KandoPanel documentation', 'samyar'); ?></a>
        </p>
        <?php
        kp_card_close();

        // ---------- Shortcodes ----------
        kp_card_open(__('Shortcodes', 'samyar'));
        ?>
        <div class="kp-block uk-overflow-auto">
            <table class="uk-table uk-table-divider uk-table-small uk-table-middle kp-shortcodes">
                <thead>
                <tr>
                    <th><?php echo esc_html__('Shortcode', 'samyar'); ?></th>
                    <th><?php echo esc_html__('Description', 'samyar'); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($kp_shortcodes as $kp_code => $kp_desc) { ?>
                    <tr>
                        <td><code dir="ltr"><?php echo esc_html($kp_code); ?></code></td>
                        <td><?php echo esc_html($kp_desc); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php
        kp_card_close();

        // ---------- FAQ ----------
        kp_card_open(__('Frequently asked questions', 'samyar'));
        ?>
        <div class="kp-block">
            <ul uk-accordion class="kp-faq">

                <li>
                    <a class="uk-accordion-title" href="#"><?php echo esc_html__('My header disappeared after editing the footer. How do I fix it?', 'samyar'); ?></a>
                    <div class="uk-accordion-content">
                        <p><?php echo esc_html__('Open the footer editor, click the arrow next to the Save button, go to Display conditions, remove all conditions and save. You do not need to set any condition when saving the footer; just save it.', 'samyar'); ?></p>
                    </div>
                </li>

                <li>
                    <a class="uk-accordion-title" href="#"><?php echo esc_html__('The Elementor editor never finishes loading. What should I do?', 'samyar'); ?></a>
                    <div class="uk-accordion-content">
                        <p><?php echo esc_html__("First make sure a value is entered in KandoPanel settings → General → System behavior → Advanced: API link → Prefix in your site's API link. Then go to WordPress Settings → Permalinks and click Save to rebuild the links. The problem should be fixed.", 'samyar'); ?></p>
                    </div>
                </li>

                <li>
                    <a class="uk-accordion-title" href="#"><?php echo esc_html__('How can I give a user a link so they only need to click Pay?', 'samyar'); ?></a>
                    <div class="uk-accordion-content">
                        <p><?php echo esc_html__('Build the link as shown below and give it to the user.', 'samyar'); ?></p>
                        <p><code class="kp-code" dir="ltr"><?php echo esc_html($kp_example_link); ?></code></p>
                        <ul>
                            <?php /* translators: %s: example site address inside the link */ ?>
                            <li><?php echo sprintf(esc_html__('Replace %s with your site address.', 'samyar'), '<code dir="ltr">https://yoursite.ir</code>'); ?></li>
                            <?php /* translators: %s: link parameter name */ ?>
                            <li><?php echo sprintf(esc_html__('Replace %s with the category ID.', 'samyar'), '<code dir="ltr">cat_id</code>'); ?></li>
                            <?php /* translators: %s: link parameter name */ ?>
                            <li><?php echo sprintf(esc_html__('Replace %s with the service ID.', 'samyar'), '<code dir="ltr">service_id</code>'); ?></li>
                            <?php /* translators: %s: link parameter name */ ?>
                            <li><?php echo sprintf(esc_html__('Replace %s with the link the user wants.', 'samyar'), '<code dir="ltr">link</code>'); ?></li>
                            <?php /* translators: %s: link parameter name */ ?>
                            <li><?php echo sprintf(esc_html__('Replace %s with the quantity the user wants.', 'samyar'), '<code dir="ltr">quantity</code>'); ?></li>
                        </ul>
                    </div>
                </li>

            </ul>
        </div>
        <?php
        kp_card_close();
        ?>
    </div>

</div>
