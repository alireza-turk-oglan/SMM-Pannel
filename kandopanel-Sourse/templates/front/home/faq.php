<?php
/**
 * Section: questions and answers, with FAQPage structured data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kando_faq = kando_home_faq();
if ( empty( $kando_faq ) ) {
	return;
}

$kando_faq_schema = array(
	'@context'   => 'https://schema.org',
	'@type'      => 'FAQPage',
	'mainEntity' => array(),
);
foreach ( $kando_faq as $kando_item ) {
	$kando_faq_schema['mainEntity'][] = array(
		'@type'          => 'Question',
		'name'           => $kando_item['question'],
		'acceptedAnswer' => array(
			'@type' => 'Answer',
			'text'  => $kando_item['answer'],
		),
	);
}
?>
<section class="kando-home-section kando-home-faq">
    <div class="wrapper">
		<?php kando_home_section_head( 'faq' ); ?>
        <div class="kando-home-faq-holder accordions">
			<?php foreach ( $kando_faq as $kando_item ) : ?>
                <div class="accordion">
                    <h4 class="accordion-title"><?php echo esc_html( $kando_item['question'] ); ?></h4>
                    <div class="accordion-content">
                        <div class="accordion-content-inner"><?php echo esc_html( $kando_item['answer'] ); ?></div>
                    </div>
                </div>
			<?php endforeach; ?>
        </div>
    </div>
    <script type="application/ld+json"><?php echo wp_json_encode( $kando_faq_schema ); // phpcs:ignore WordPress.Security.EscapeOutput ?></script>
</section>
