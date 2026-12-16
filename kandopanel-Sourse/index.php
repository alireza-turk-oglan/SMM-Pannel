<?php
get_header();

// Hero and, on an untouched front page, the generated sections.
$kando_home_generated = kando_home_render();

// The generated sections already carry their own latest-posts grid, so the default loop stays out.
if ( ! $kando_home_generated ) :
	while ( have_posts() ) : the_post();
		the_content();
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
endif;

get_footer();
