<?php
/**
 * Site footer.
 *
 * `samyar-footer` stays the master switch: "disable" prints nothing, a page id renders that builder
 * footer, and the theme footer itself is either the classic widget markup or the modern layout.
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// =========================================================================
// 1. Static Initialization
// =========================================================================
$samyar_footer = kando_get_option('samyar-footer', 0);
$copyright_txt = kando_get_option('copyright', __("All material and intellectual property rights of this website belong to <a href=\"http://127.0.0.1/kandopanel\" data-wpel-link=\"internal\">Kando Panel</a>. Any form of copying is subject to legal action.", SAMYAR_TEXT_DOMAIN));
// =========================================================================
?>

<?php if ($samyar_footer !== "disable") : ?>
	<?php if (kando_footer_renders_modern()) : ?>
		<?php include SAMYAR_PATH . '/templates/front/footer.php'; ?>
	<?php elseif (empty($samyar_footer) || $samyar_footer == 0) : ?>
        <footer class="footer">
            <div class="kt-row">
                <div class="wrapper">
					<?php if (is_active_sidebar('footer_1')) : ?>
                        <div class="column kt-col-lg-3 kt-col-sm-5 kt-col-xs-12">
                            <div class="footer-widget">
								<?php dynamic_sidebar('footer_1'); ?>
                            </div>
                        </div>
					<?php endif; ?>
					<?php if (is_active_sidebar('footer_2')) : ?>
                        <div class="column kt-col-lg-5 kt-col-sm-7 kt-col-xs-12">
                            <div class="footer-widget">
								<?php dynamic_sidebar('footer_2'); ?>
                            </div>
                        </div>
					<?php endif; ?>
                </div>
            </div>
            <div class="footer-bottom clearfix">
                <div class="wrapper">
                    <div class="footer-logos"></div>
                    <div class="copyright">
						<?php echo wp_kses_post($copyright_txt); ?>
                    </div>
                </div>
            </div>
        </footer>
	<?php else :
		if (class_exists('\Elementor\Plugin')) {
			echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($samyar_footer);
		}
	endif; ?>
<?php endif; ?>

</div>
<?php wp_footer(); ?>
</body>
</html>