<?php

namespace kandoElementor\Widgets;


use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use samyar\priceController;
use samyar\Service;

if (!defined('ABSPATH')) {
    exit;
} // Exit if accessed directly

/**
 * Elementor Hello World
 *
 * Elementor widget for hello world.
 *
 * @since 1.0.0
 */
class kandoPack2 extends Widget_Base
{

    public function __construct($data = [], $args = null) {
        parent::__construct($data, $args);
        wp_register_script( 'jquery-nice-select', SAMYAR_DIR_JS .'/jquery.nice-select.min.js', [ 'jquery','samyar-default' ], '1.0.0', true );
    }


    public function get_script_depends() {
        return [ 'jquery-nice-select' ];
    }

    /**
     * Retrieve the widget name.
     *
     * @return string Widget name.
     * @since 1.0.0
     *
     * @access public
     *
     */
    public function get_name()
    {
        return 'kando-pack2';
    }

    /**
     * Retrieve the widget title.
     *
     * @return string Widget title.
     * @since 1.0.0
     *
     * @access public
     *
     */
    public function get_title()
    {
        return __('kando pack2', SAMYAR_TEXT_DOMAIN);
    }

    /**
     * Retrieve the widget icon.
     *
     * @return string Widget icon.
     * @since 1.0.0
     *
     * @access public
     *
     */
    public function get_icon()
    {
        return 'eicon-price-table';
    }

    /**
     * Retrieve the list of categories the widget belongs to.
     *
     * Used to determine where to display the widget in the editor.
     *
     * Note that currently Elementor supports only one category.
     * When multiple categories passed, Elementor uses the first one.
     *
     * @return array Widget categories.
     * @since 1.0.0
     *
     * @access public
     *
     */
    public function get_categories()
    {
        return ['kando-category'];
    }

    /**
     * Retrieve the list of scripts the widget depended on.
     *
     * Used to set scripts dependencies required to run the widget.
     *
     * @return array Widget scripts dependencies.
     * @since 1.0.0
     *
     * @access public
     *
     */



    public function get_style_depends() {
        return [ 'kando-elements-css' ];
    }

    /**
     * Register the widget controls.
     *
     * Adds different input fields to allow the user to change and customize the widget settings.
     *
     * @since 1.0.0
     *
     * @access protected
     */
    protected function register_controls()
    {

        global $wpdb;

        $servs = [];

        // register_controls() runs once per widget type (not per instance), so the two
        // full-table reads below are served by a request-scoped cache shared with Pack.php
        // instead of being re-queried by each of those files.
        $providers_by_id = [];
        foreach ( kando_pack_widget_lookup( 'providers' ) as $provider_row ) {
            $providers_by_id[ (int) $provider_row->id ] = $provider_row;
        }

        $services = kando_pack_widget_lookup( 'services' );

        foreach ( $services as $service ) {
            $provider = null;
            if ( $service->add_type === "api" ) {
                $provider_id = isset( $service->api_provider_id ) ? (int) $service->api_provider_id : 0;
                $provider    = isset( $providers_by_id[ $provider_id ] ) ? $providers_by_id[ $provider_id ] : null;
            }
            if ( ( $service->add_type === "api" && ( $provider && $provider->status === "1" ) ) || $service->add_type === "manual" ) {
                $servs[ $service->id ] = $service->name;
            }
        }

        $this->start_controls_section(
            'content_section',
            [
                'label' => __('settings', SAMYAR_TEXT_DOMAIN),
            ]
        );

        $this->add_control(
            'service-id',
            [
                'label' => __('API Service ID', SAMYAR_TEXT_DOMAIN),
                'type' => Controls_Manager::SELECT2,
                'options' => $servs,
                'default' => '',
                'description' => __('Select the service', SAMYAR_TEXT_DOMAIN),
            ]
        );

        $this->add_control(
            'pack-title',
            [
                'label' => __('Package Title', SAMYAR_TEXT_DOMAIN),
                'type' => Controls_Manager::TEXT,
                'description' => __('Example: View Order', SAMYAR_TEXT_DOMAIN),
            ]
        );

        $this->add_control(
            'pack-content',
            [
                'label' => __('Package Content', SAMYAR_TEXT_DOMAIN),
                'type' => Controls_Manager::WYSIWYG,
                'description' => __('Package description', SAMYAR_TEXT_DOMAIN),
            ]
        );
        $this->add_control(
            'packs', [
                'label' => __('Pricing pack', SAMYAR_TEXT_DOMAIN),
                'type' => Controls_Manager::REPEATER,
                'prevent_empty' => false,
//                'title_field' => '{{{ title }}}',
                'fields' => [
                    [
                        'name' => 'pack_number',
                        'label' => __('pack number', SAMYAR_TEXT_DOMAIN),
                        'type' => Controls_Manager::TEXT,
                        'label_block' => true,
                    ],
                ],
            ]
        );

        $this->add_control(
            'subtext-number',
            [
                'label' => __('Subtext Number', SAMYAR_TEXT_DOMAIN),
                'type' => Controls_Manager::TEXT,
                'description' => __('This text will appear after the quantity, e.g., 1000 Likes, Views, etc.', SAMYAR_TEXT_DOMAIN),
            ]
        );

        $this->add_control(
            'button-color',
            [
                'label' => __('Button Color', SAMYAR_TEXT_DOMAIN),
                'type' => Controls_Manager::COLOR,
                'default' => "#cd2653",
            ]
        );

        $this->add_control(
            'button-title-color',
            [
                'label' => __('Button Title Color', SAMYAR_TEXT_DOMAIN),
                'type' => Controls_Manager::COLOR,
                'default' => "#ffffff",
            ]
        );

        $this->end_controls_section();


    }

    /**
     * Render the widget output on the frontend.
     *
     * Written in PHP and used to generate the final HTML.
     *
     * @since 1.0.0
     *
     * @access protected
     */
    /**
     * Render the widget output on the frontend.
     *
     * Written in PHP and used to generate the final HTML.
     *
     * @since 1.0.0
     *
     * @access protected
     */
    protected function render()
    {
        global $wpdb;
        $settings = $this->get_settings_for_display();
        $element_id = $this->get_id();

        // --- STEP 1: VALIDATE SETTINGS & PREVENT ERRORS ---
        $pack_api_id = $settings['service-id'] ?? null;
        if (empty($pack_api_id)) {
            // Show error in Elementor editor if service is not selected
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="elementor-alert elementor-alert-warning">' . esc_html__('Please select a service from the widget settings.', SAMYAR_TEXT_DOMAIN) . '</div>';
            }
            return; // Stop rendering if no service is chosen
        }

        $packs_from_repeater = $settings['packs'] ?? [];
        if (empty($packs_from_repeater)) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="elementor-alert elementor-alert-warning">' . esc_html__('Please add at least one pricing pack with a quantity.', SAMYAR_TEXT_DOMAIN) . '</div>';
            }
            return; // Stop rendering if no packs are defined
        }


        // --- STEP 2: CALCULATE PRICE DYNAMICALLY (As you requested) ---
        // Several widget instances on one page can select the same service, so the raw row is
        // cached for the current request only. Every instance works on its own copy because
        // priceController::calculatePricesBatch() mutates the objects it receives.
        static $service_rows = [];
        $pack_api_id_int = (int) $pack_api_id;
        if ( ! array_key_exists( $pack_api_id_int, $service_rows ) ) {
            $service_rows[ $pack_api_id_int ] = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}samyar_services WHERE id = %d LIMIT 1",
                $pack_api_id
            ) );
        }
        $service_row = $service_rows[ $pack_api_id_int ];
        $service = $service_row ? clone $service_row : null;

        if (!$service) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="elementor-alert elementor-alert-danger">' . sprintf(esc_html__('Error: Service with ID %s not found.', SAMYAR_TEXT_DOMAIN), esc_html($pack_api_id)) . '</div>';
            }
            return; // Stop if service is not valid
        }

        $user_id = get_current_user_id();
        $prices = priceController::calculatePricesBatch([$service], $user_id);
        $base_price_per_rate = $prices[$pack_api_id]['price'] ?? null;

        if ($base_price_per_rate === null) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="elementor-alert elementor-alert-danger">' . esc_html__('Error: Could not calculate the base price for the selected service.', SAMYAR_TEXT_DOMAIN) . '</div>';
            }
            return; // Stop if price calculation fails
        }

        // Assumption: The base price is for a certain quantity (e.g., 1000). We get this from the service object.
        $service_rate_quantity = 1000;


        // --- STEP 3: PREPARE DATA FOR FRONTEND (WITHOUT DISCOUNTS) ---
        $v_pcks = []; // This will hold our calculated packs data
        foreach ($packs_from_repeater as $pack) {
            if (!empty($pack['pack_number']) && is_numeric($pack['pack_number'])) {
                $pack_quantity = (float)kando_english_number($pack['pack_number']);

                if ($pack_quantity > 0 && $service_rate_quantity > 0) {
                    // Calculate the final price for this pack's quantity
                    $final_price = ($pack_quantity / $service_rate_quantity) * $base_price_per_rate;

                    // Use pack_number as key for easy access in the dropdown
                    $v_pcks[$pack['pack_number']] = [
                        'quantity' => $pack_quantity,
                        'price'    => priceController::kandoFormatPrice((float)$final_price)['price_for_show_formatted']
                    ];
                }
            }
        }

        if (empty($v_pcks)) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="elementor-alert elementor-alert-warning">' . esc_html__('No valid packs with a quantity greater than zero were found.', SAMYAR_TEXT_DOMAIN) . '</div>';
            }
            return; // Stop if there are no valid packs to show
        }

        // Get initial values from the very first valid pack for display
        $first_pack = reset($v_pcks);
        $initial_price = $first_pack['price'];
        $initial_quantity = $first_pack['quantity'];

        // Get other settings for display
        $pack_title = $settings['pack-title'] ?? '';
        $pack_content = $settings['pack-content'] ?? '';
        $subtext_number = $settings['subtext-number'] ?? '';
        $button_color = $settings['button-color'] ?? '#CD2653';
        $button_title_color = $settings['button-title-color'] ?? '#FFFFFF';

        // --- STEP 4: RENDER THE HTML (CLEANED UP) ---
        ?>
        <div style="text-align: center">
            <div class="kando-elementor-pack2 pckg" id="viewplans-<?php echo esc_attr($element_id); ?>">
                <div class="pckg-head">
                    <h2 class="pckg-title"><?php echo esc_html($pack_title); ?></h2>
                    <div>
                        <span class="comboChooser">
                            <select name="<?php echo esc_attr($element_id); ?>_combo" class="fl_combo <?php echo esc_attr($element_id); ?>combo niceSelect">
                                <?php foreach ($v_pcks as $pack_key => $pack_data) : ?>
                                    <option value="<?php echo esc_attr($pack_key); ?>">
                                        <?php echo esc_html($pack_data['quantity'] . ' ' . $subtext_number); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </span>
                    </div>
                </div>

                <div class="pckg-price">
                    <span>
                        <i style="font-style: normal" id="<?php echo esc_attr($element_id); ?>_price">
                           <?php echo $initial_price; ?>
                        </i>
                    </span>
                </div>

                <div class="normal-text">
                    <?php echo wp_kses_post($pack_content); ?>
                </div>

                <form id="form_<?php echo esc_attr($element_id); ?>" action="#" method="get" onsubmit="return false;">
                    <div class="pckg_view-foot">
                        <input class="btn btn-blue-bg kt-modal-button samyar-show-package-form"
                               data-modal="send-package"
                               data-price="<?php echo esc_attr($initial_price); ?>"
                               data-title="<?php echo esc_attr($pack_title); ?>"
                               data-service="<?php echo esc_attr($pack_api_id); ?>"
                               data-quantity="<?php echo esc_attr($initial_quantity); ?>"
                               style="background:<?php echo esc_attr($button_color); ?>;color:<?php echo esc_attr($button_title_color); ?>;border-radius: 3px;"
                               type="submit"
                               value="<?php esc_attr_e('Order', SAMYAR_TEXT_DOMAIN); ?>">
                    </div>
                </form>
            </div>
        </div>

        <script>
            jQuery(document).ready(function ($) {
                // Data for packs, encoded safely. We pass the whole object.
                var pcks_<?php echo esc_attr($element_id); ?> = <?php echo wp_json_encode($v_pcks); ?>;

                // Attach change event handler
                $(document).on('change', '.<?php echo esc_attr($element_id); ?>combo', function () {
                    var selectedKey = $(this).val(); // This will be the pack_number, e.g., "1000"
                    var selectedPack = pcks_<?php echo esc_attr($element_id); ?>[selectedKey];

                    if (selectedPack) {
                        var newPrice = selectedPack.price;
                        var newQuantity = selectedPack.quantity;

                        // Update displayed price
                        $('#<?php echo esc_attr($element_id); ?>_price').html(newPrice);

                        // Update button data attributes
                        var $formButton = $('#form_<?php echo esc_attr($element_id); ?> input.samyar-show-package-form');
                        $formButton.attr('data-price', newPrice);
                        $formButton.attr('data-quantity', newQuantity);
                    }
                });
            });
        </script>
        <?php
    }


}
