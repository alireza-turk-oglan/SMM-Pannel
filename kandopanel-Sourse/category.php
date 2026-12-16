<?php
get_header();
include_once(SAMYAR_PATH . '/templates/parts/blog-header.php');

// =========================================================================
// 1. Static Initializations (Out of the Loop)
// =========================================================================
// جلوگیری از instantiation مکرر کلاس در هر چرخش حلقه
$user_ctrl   = new \samyar\userController();
$date_format = get_option('date_format');

// فقط در فایل index.php این خط را نگه دارید:
 $paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;
// =========================================================================
?>
    <div class="wrapper blog-page-posts-outer">
        <div class="kt-row blog-items-holder flex-row">
            <div class="masonry-size masonry-item kt-col-md-4 kt-col-sm-6 kt-col-xs-12"></div>

			<?php
			if (have_posts()) {
				while (have_posts()) {
					the_post();

					// کش کردن آیدی پست و تعداد اینگیجمنت در متغیرهای موقت داخل رم برای جلوگیری از دابل کوئری
					$current_post_id = get_the_ID();
					$engagements     = $user_ctrl->countEngagements($current_post_id);
					?>
                    <div class="column masonry-item kt-col-sm-6 kt-col-xs-12 kt-col-md-4">
                        <div class="blog-item-holder">
                            <div class="blog-image-holder">
								<?php if ( has_post_thumbnail() ): ?>
                                    <a href="<?php the_permalink(); ?>" data-wpel-link="internal">
										<?php the_post_thumbnail(array(925, 397), [ 'class' => 'kt-lazyload', 'data-src' => get_the_post_thumbnail_url() ] ); ?>
                                    </a>
								<?php endif; ?>
                            </div>
                            <div class="blog-item-desc-holder">
                                <div class="blog-item-top-holder">
									<?php
									$categories = get_the_category();
									$separator  = '،';
									$output     = '';
									if ( ! empty( $categories ) ) {
										foreach ( $categories as $category ) {
											$output .= '<a href="' . esc_url( get_category_link( $category->term_id ) ) . '" rel="category">' . esc_html( $category->name ) . '</a>' . $separator;
										}
									}
									?>
                                    <div class="blog-item-categories">
										<?php echo trim( $output, $separator ); ?>
                                    </div>
                                </div>
                                <h3 class="blog-item-title"><a href="<?php the_permalink(); ?>" data-wpel-link="internal"><?php the_title(); ?></a></h3>

                                <!-- برای فایل index.php کد the_excerpt() کامنت شده است. به کامنت یا عدم کامنت در فایل خود دقت کنید -->
                                <span class="blog-item-content"><?php the_excerpt(); ?></span>

                                <div class="blog-item-bottom-holder clearfix">
                                    <span class="blog-item-readtime"><?php echo date_i18n( $date_format, get_the_time( 'U' ) ); ?></span>

                                    <div class="blog-engagements" data-tooltip="<?php echo esc_attr(sprintf(__('%s people have interacted with this post.', SAMYAR_TEXT_DOMAIN), $engagements)); ?>">
                                        <div class="blog-engagements-icon"><img src="<?php echo esc_url(SAMYAR_DIR_IMG) ?>/fire-muted.svg"/></div>
                                        <span><?= esc_html($engagements) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
					<?php
				}
			} else {
				echo '<h2>' . esc_html__('Currently, there is no content available', SAMYAR_TEXT_DOMAIN) . '</h2>';
			}
			?>
        </div>
        <div class="pagination-holder blog-pagination">
			<?php
			the_posts_pagination( array(
				'mid_size'  => 2,
				'prev_text' => '<i class="far fa-angle-right"></i>',
				'next_text' => '<i class="far fa-angle-left"></i>',
			) );
			?>
        </div>
    </div>

<?php get_footer(); ?>