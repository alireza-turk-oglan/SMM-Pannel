<?php

namespace kandoElementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use samyar\priceController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared logic for the new pack designs (kando-pack3 ... kando-pack6).
 * Same control ids and same price/button contract as Pack.php, so switching
 * a widget between designs keeps its settings.
 */
abstract class kandoPackBase extends Widget_Base {

	public function get_icon() {
		return 'eicon-price-table';
	}

	public function get_categories() {
		return [ 'kando-category' ];
	}

	public function get_style_depends() {
		return [ 'kando-elements-css' ];
	}

	protected function register_controls() {
		$servs = [];

		$providers_by_id = [];
		foreach ( kando_pack_widget_lookup( 'providers' ) as $provider_row ) {
			$providers_by_id[ (int) $provider_row->id ] = $provider_row;
		}

		$services = kando_pack_widget_lookup( 'services' );
		if ( $services ) {
			foreach ( $services as $service ) {
				$provider = null;
				if ( $service->add_type === 'api' ) {
					$provider_id = isset( $service->api_provider_id ) ? (int) $service->api_provider_id : 0;
					$provider    = isset( $providers_by_id[ $provider_id ] ) ? $providers_by_id[ $provider_id ] : null;
				}
				if ( ( $service->add_type === 'api' && ( $provider && $provider->status === '1' ) ) || $service->add_type === 'manual' ) {
					$servs[ $service->id ] = $service->name;
				}
			}
		}

		$this->start_controls_section( 'content_section', [ 'label' => __( 'settings', SAMYAR_TEXT_DOMAIN ) ] );

		$this->add_control( 'service-id', [
			'label'       => __( 'Service', SAMYAR_TEXT_DOMAIN ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $servs,
			'default'     => '',
			'description' => __( 'Select the service', SAMYAR_TEXT_DOMAIN ),
		] );

		$this->add_control( 'pack-title', [
			'label'       => __( 'Package Title', SAMYAR_TEXT_DOMAIN ),
			'type'        => Controls_Manager::TEXT,
			'description' => __( 'Example: View Order', SAMYAR_TEXT_DOMAIN ),
		] );

		$this->add_control( 'pack-number', [
			'label' => __( 'Package Number', SAMYAR_TEXT_DOMAIN ),
			'type'  => Controls_Manager::TEXT,
		] );

		$this->add_control( 'pack-content', [
			'label'       => __( 'Package Content', SAMYAR_TEXT_DOMAIN ),
			'type'        => Controls_Manager::WYSIWYG,
			'description' => __( 'Package description', SAMYAR_TEXT_DOMAIN ),
		] );

		$this->add_control( 'badge-text', [
			'label'       => __( 'Badge Text', SAMYAR_TEXT_DOMAIN ),
			'type'        => Controls_Manager::TEXT,
			'description' => __( 'Leave empty for no badge', SAMYAR_TEXT_DOMAIN ),
		] );

		$this->add_control( 'pack-icon', [
			'label' => __( 'pack icon', SAMYAR_TEXT_DOMAIN ),
			'type'  => Controls_Manager::ICONS,
		] );

		$this->add_control( 'accent-color', [
			'label' => __( 'Accent Color', SAMYAR_TEXT_DOMAIN ),
			'type'  => Controls_Manager::COLOR,
		] );

		$this->add_control( 'accent-color-2', [
			'label' => __( 'Second Accent Color', SAMYAR_TEXT_DOMAIN ),
			'type'  => Controls_Manager::COLOR,
		] );

		$this->add_control( 'button-title-color', [
			'label' => __( 'Button Title Color', SAMYAR_TEXT_DOMAIN ),
			'type'  => Controls_Manager::COLOR,
		] );

		$this->end_controls_section();
	}

	/**
	 * Builds everything a design needs. Returns null (after an editor-only notice) when it can't render.
	 */
	protected function get_pack_data() {
		global $wpdb;

		$settings  = $this->get_settings_for_display();
		$is_edit   = \Elementor\Plugin::$instance->editor->is_edit_mode();
		$serviceId = isset( $settings['service-id'] ) ? (int) $settings['service-id'] : 0;

		if ( ! $serviceId ) {
			if ( $is_edit ) {
				echo '<div class="elementor-alert elementor-alert-warning">' . esc_html__( 'Please select a service from the widget settings.', SAMYAR_TEXT_DOMAIN ) . '</div>';
			}
			return null;
		}

		// Raw row cached per request; each instance works on a clone because calculatePricesBatch() mutates it.
		static $service_rows = [];
		if ( ! array_key_exists( $serviceId, $service_rows ) ) {
			$service_rows[ $serviceId ] = $wpdb->get_row( $wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}samyar_services WHERE id = %d LIMIT 1",
				$serviceId
			) );
		}
		$service = $service_rows[ $serviceId ] ? clone $service_rows[ $serviceId ] : null;

		if ( ! $service ) {
			if ( $is_edit ) {
				echo '<div class="elementor-alert elementor-alert-danger">' . esc_html__( 'Service not found.', SAMYAR_TEXT_DOMAIN ) . '</div>';
			}
			return null;
		}

		$number = ! empty( $settings['pack-number'] ) ? kando_english_number( $settings['pack-number'] ) : '';

		$prices = priceController::calculatePricesBatch( [ $service ], get_current_user_id() );
		$amount = $prices[ $serviceId ]['price'] ?? 0;

		if ( $service->type === 'package' || $service->type === 'custom_comments_package' ) {
			$price = $amount;
		} else {
			$price = ( $amount / 1000 ) * (int) $number;
		}
		$price     = is_numeric( $price ) ? $price : 0;
		$formatted = priceController::kandoFormatPrice( (float) $price );

		$css = '';
		if ( ! empty( $settings['accent-color'] ) ) {
			$css .= '--kpk-a:' . $settings['accent-color'] . ';';
		}
		if ( ! empty( $settings['accent-color-2'] ) ) {
			$css .= '--kpk-b:' . $settings['accent-color-2'] . ';';
		}
		if ( ! empty( $settings['button-title-color'] ) ) {
			$css .= '--kpk-t:' . $settings['button-title-color'] . ';';
		}

		return [
			'service_id' => $serviceId,
			'title'      => ! empty( $settings['pack-title'] ) ? $settings['pack-title'] : '',
			'number'     => $number,
			'content'    => ! empty( $settings['pack-content'] ) ? $settings['pack-content'] : '',
			'badge'      => ! empty( $settings['badge-text'] ) ? $settings['badge-text'] : '',
			'icon'       => ! empty( $settings['pack-icon']['value'] ) ? $settings['pack-icon'] : null,
			'price'      => $price,
			'price_html' => $formatted['price_for_show_formatted'],
			'style'      => $css !== '' ? ' style="' . esc_attr( $css ) . '"' : '',
		];
	}

	protected function render_pack_icon( $d ) {
		if ( $d['icon'] ) {
			Icons_Manager::render_icon( $d['icon'], [ 'aria-hidden' => 'true' ] );
		}
	}

	/**
	 * Order button: same classes and data-attributes the packages JS module listens to.
	 */
	protected function render_pack_button( $d, $class = 'kpk-btn' ) {
		?>
		<a class="<?php echo esc_attr( $class ); ?> kt-modal-button samyar-show-package-form"
		   data-modal="send-package"
		   data-price="<?php echo esc_attr( $d['price'] ); ?>"
		   data-title="<?php echo esc_attr( $d['title'] ); ?>"
		   data-service="<?php echo esc_attr( $d['service_id'] ); ?>"
		   data-quantity="<?php echo esc_attr( $d['number'] ); ?>"
		   href="#"><?php _e( 'Order', SAMYAR_TEXT_DOMAIN ); ?></a>
		<?php
	}
}
