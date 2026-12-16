<?php

namespace kandoElementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class kandoPack5 extends kandoPackBase {

	public function get_name() {
		return 'kando-pack5';
	}

	public function get_title() {
		return __( 'kando pack glow border', SAMYAR_TEXT_DOMAIN );
	}

	protected function render() {
		$d = $this->get_pack_data();
		if ( ! $d ) {
			return;
		}
		?>
		<div class="kando-elementor-pack5 kpk kpk-glow"<?php echo $d['style']; ?>>
			<?php if ( $d['badge'] ) { ?><span class="kpk-badge"><?php echo esc_html( $d['badge'] ); ?></span><?php } ?>
			<div class="kpk-glow-in">
				<div class="kpk-icon"><?php $this->render_pack_icon( $d ); ?></div>
				<div class="kpk-num"><?php echo esc_html( $d['number'] ); ?></div>
				<div class="kpk-title"><?php echo esc_html( $d['title'] ); ?></div>
				<div class="kpk-content"><?php echo wp_kses_post( $d['content'] ); ?></div>
				<div class="kpk-price"><?php echo $d['price_html']; ?></div>
				<?php $this->render_pack_button( $d ); ?>
			</div>
		</div>
		<?php
	}
}
