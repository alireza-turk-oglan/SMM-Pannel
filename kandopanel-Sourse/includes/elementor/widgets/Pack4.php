<?php

namespace kandoElementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class kandoPack4 extends kandoPackBase {

	public function get_name() {
		return 'kando-pack4';
	}

	public function get_title() {
		return __( 'kando pack minimal', SAMYAR_TEXT_DOMAIN );
	}

	protected function render() {
		$d = $this->get_pack_data();
		if ( ! $d ) {
			return;
		}
		?>
		<div class="kando-elementor-pack4 kpk kpk-bignum"<?php echo $d['style']; ?>>
			<div class="kpk-head">
				<div class="kpk-icon"><?php $this->render_pack_icon( $d ); ?></div>
				<?php if ( $d['badge'] ) { ?><span class="kpk-badge"><?php echo esc_html( $d['badge'] ); ?></span><?php } ?>
			</div>
			<div class="kpk-num"><?php echo esc_html( $d['number'] ); ?></div>
			<div class="kpk-title"><?php echo esc_html( $d['title'] ); ?></div>
			<div class="kpk-content"><?php echo wp_kses_post( $d['content'] ); ?></div>
			<div class="kpk-foot">
				<div class="kpk-price"><?php echo $d['price_html']; ?></div>
				<?php $this->render_pack_button( $d ); ?>
			</div>
		</div>
		<?php
	}
}
