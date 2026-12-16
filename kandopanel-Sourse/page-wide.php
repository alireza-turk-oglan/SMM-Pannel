<?php
/*
Template Name: page wide
*/
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

get_header();
?>
    <div class="page-content-outer-holder">
        <div class="wrapper">
            <div class="page-content-holder-wide">
				<?php
				while (have_posts()) : the_post();

					the_content();

					if (comments_open() || get_comments_number()) {
						comments_template();
					}

				endwhile;
				?>
            </div>
        </div>
    </div>
<?php get_footer(); ?>