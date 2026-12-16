<?php

namespace kandoElementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class kandoPack6 extends kandoPackBase {

	public function get_name() {
		return 'kando-pack6';
	}

	public function get_title() {
		return __( 'kando pack row', SAMYAR_TEXT_DOMAIN );
	}

	protected function render() {
		$d = $this->get_pack_data();
		if ( ! $d ) {
			return;
		}
		?>
		<div class="kando-elementor-pack6 kpk kpk-row"<?php echo $d['style']; ?>>
			<div class="kpk-icon"><?php $this->render_pack_icon( $d ); ?></div>
			<div class="kpk-main">
				<div class="kpk-line">
					<span class="kpk-num"><?php echo esc_html( $d['number'] ); ?></span>
					<span class="kpk-title"><?php echo esc_html( $d['title'] ); ?></span>
					<?php if ( $d['badge'] ) { ?><span class="kpk-badge"><?php echo esc_html( $d['badge'] ); ?></span><?php } ?>
				</div>
				<div class="kpk-content"><?php echo wp_kses_post( $d['content'] ); ?></div>
			</div>
			<div class="kpk-side">
				<div class="kpk-price"><?php echo $d['price_html']; ?></div>
				<?php $this->render_pack_button( $d ); ?>
			</div>
		</div>
		<?php
	}
}
