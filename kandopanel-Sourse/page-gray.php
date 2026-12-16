<?php
/*
Template Name: page By Gray Background
*/
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

get_header();
?>
    <div class="wrapper">
		<?php the_content(); ?>
    </div>
<?php get_footer(); ?>