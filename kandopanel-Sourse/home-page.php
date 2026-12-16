<?php
/*
Template Name: Home
*/
get_header();

// Same layout as the default front page; kept for sites that assign this template.
$kando_home_generated = kando_home_render();

if ( ! $kando_home_generated ) :
	while ( have_posts() ) : the_post();
		the_content();
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
endif;

get_footer();
