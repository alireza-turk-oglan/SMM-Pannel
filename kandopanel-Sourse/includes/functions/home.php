<?php
/**
 * Front page data layer.
 *
 * Every label is written in English and passed through the translation domain, so the same
 * template works for Persian and English visitors. Only raw rows are cached; names are
 * localised at render time by the per-language translation caches of the controllers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'kando_home_is_built_with_elementor' ) ) {
	/**
	 * A page built with Elementor brings its own layout, so the theme hero must stay out of it.
	 */
	function kando_home_is_built_with_elementor( $post_id = 0 ) {
		$post_id = $post_id ? (int) $post_id : get_queried_object_id();
		if ( ! $post_id || ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );

		return $document && $document->is_built_with_elementor();
	}
}

if ( ! function_exists( 'kando_home_is_home_layout' ) ) {
	function kando_home_is_home_layout() {
		$is_home = is_front_page() || is_page_template( 'home-page.php' );

		return (bool) apply_filters( 'kando_home_is_home_layout', $is_home );
	}
}

if ( ! function_exists( 'kando_home_show_hero' ) ) {
	function kando_home_show_hero() {
		return (bool) apply_filters( 'kando_home_show_hero', ! kando_home_is_built_with_elementor() );
	}
}

if ( ! function_exists( 'kando_home_show_sections' ) ) {
	/**
	 * The generated sections replace the empty default front page only. A page that already has
	 * its own content, or one built with Elementor, keeps the layout its author chose.
	 */
	function kando_home_show_sections() {
		if ( ! kando_home_is_home_layout() || ! kando_home_show_hero() ) {
			return false;
		}
		if ( ! kando_home_section_enabled( 'all' ) ) {
			return false;
		}

		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			// صفحه اصلی روی «نوشته‌های اخیر» است: نوشته‌ای برای محتوا وجود ندارد، پس بخش‌ها ساخته می‌شوند.
			return true;
		}

		$content = (string) get_post_field( 'post_content', $post_id );

		return trim( $content ) === '';
	}
}

if ( ! function_exists( 'kando_home_section_enabled' ) ) {
	function kando_home_section_enabled( $section ) {
		return (bool) kando_get_option( 'home-enable-' . $section, 1 );
	}
}

if ( ! function_exists( 'kando_home_sections' ) ) {
	function kando_home_sections() {
		$sections = array( 'stats', 'platforms', 'popular', 'steps', 'features', 'packages', 'posts', 'faq', 'cta' );
		$enabled  = array();
		foreach ( $sections as $section ) {
			if ( kando_home_section_enabled( $section ) ) {
				$enabled[] = $section;
			}
		}

		return apply_filters( 'kando_home_sections', $enabled );
	}
}

if ( ! function_exists( 'kando_home_section_title' ) ) {
	/**
	 * Admin text wins; otherwise the translated default is used.
	 */
	function kando_home_section_title( $section, $default ) {
		$title = trim( (string) kando_get_option( 'home-title-' . $section, '' ) );

		return '' === $title ? $default : $title;
	}
}

if ( ! function_exists( 'kando_home_section_subtitle' ) ) {
	function kando_home_section_subtitle( $section, $default ) {
		$subtitle = trim( (string) kando_get_option( 'home-sub-' . $section, '' ) );

		return '' === $subtitle ? $default : $subtitle;
	}
}

if ( ! function_exists( 'kando_home_number' ) ) {
	function kando_home_number( $limit, $fallback ) {
		$limit = (int) $limit;

		return $limit > 0 ? min( $limit, 30 ) : $fallback;
	}
}

if ( ! function_exists( 'kando_home_stats' ) ) {
	/**
	 * Display-only counters, cached by the shared stats layer and invalidated by its version bump.
	 */
	function kando_home_stats() {
		$counts = kando_stats_cached(
			kando_stats_key( 'home_stats' ),
			function () {
				return array(
					'users'     => kando_show_user_total(),
					'orders'    => kando_show_orders_total(),
					'services'  => kando_show_services_total(),
					'tickets'   => kando_answered_tickets_total(),
				);
			}
		);

		$items = array(
			array( 'icon' => 'fas fa-users', 'value' => $counts['users'], 'label' => __( 'Happy customers', SAMYAR_TEXT_DOMAIN ) ),
			array( 'icon' => 'fas fa-shopping-cart', 'value' => $counts['orders'], 'label' => __( 'Orders delivered', SAMYAR_TEXT_DOMAIN ) ),
			array( 'icon' => 'fas fa-server', 'value' => $counts['services'], 'label' => __( 'Active services', SAMYAR_TEXT_DOMAIN ) ),
			array( 'icon' => 'fas fa-headset', 'value' => $counts['tickets'], 'label' => __( 'Support tickets answered', SAMYAR_TEXT_DOMAIN ) ),
		);

		return array_filter( $items, function ( $item ) {
			return $item['value'] > 0;
		} );
	}
}

if ( ! function_exists( 'kando_home_categories' ) ) {
	/**
	 * Categories that currently expose at least one orderable service, busiest first.
	 */
	function kando_home_categories( $limit = 8 ) {
		$limit = kando_home_number( $limit, 8 );

		$rows = kando_stats_cached(
			kando_stats_key( 'home_categories', $limit ),
			function () use ( $limit ) {
				global $wpdb;

				return $wpdb->get_results( $wpdb->prepare(
					"SELECT c.id, c.name, c.icon, COUNT(DISTINCT s.id) AS service_count
					 FROM {$wpdb->prefix}samyar_categories c
					 INNER JOIN {$wpdb->prefix}samyar_services s ON s.cate_id = c.id AND s.status = 1
					 LEFT JOIN {$wpdb->prefix}samyar_api_provider p ON s.api_provider_id = p.id
					 WHERE c.status = 1 AND (s.api_provider_id = 0 OR p.status = 1)
					 GROUP BY c.id, c.name, c.icon
					 ORDER BY service_count DESC, c.sort ASC
					 LIMIT %d",
					$limit
				) );
			}
		);

		if ( empty( $rows ) ) {
			return array();
		}

		$translations = \samyar\categoryController::getInstance()->get_translates();
		$categories   = array();
		foreach ( $rows as $row ) {
			$categories[] = array(
				'id'       => (int) $row->id,
				'name'     => \samyar\categoryController::getInstance()->get_title( $translations, $row ),
				'icon'     => (string) $row->icon,
				'count'    => (int) $row->service_count,
				'url'      => kando_home_services_page_url(),
			);
		}

		return $categories;
	}
}

if ( ! function_exists( 'kando_home_popular_services' ) ) {
	/**
	 * Bestselling services with the exact price the visitor would pay.
	 *
	 * The controller rows are cloned because \samyar\priceController::calculatePricesBatch() writes onto
	 * the objects it receives, and the cached rows must stay untouched for the next request.
	 */
	function kando_home_popular_services( $limit = 6 ) {
		$limit    = kando_home_number( $limit, 6 );
		$services = array();

		foreach ( (array) kando_home_bestseller_rows( $limit ) as $row ) {
			$services[] = clone $row;
		}

		if ( empty( $services ) ) {
			return array();
		}

		global $wpdb;
		$ids       = wp_list_pluck( $services, 'id' );
		$in        = implode( ',', array_map( 'intval', $ids ) );
		$extra_rows = $wpdb->get_results( "SELECT id, refill, refill_period, created_at FROM {$wpdb->prefix}samyar_services WHERE id IN ($in)" );
		$extras    = array();
		foreach ( (array) $extra_rows as $row ) {
			$extras[ (int) $row->id ] = $row;
		}

		$prices       = \samyar\priceController::calculatePricesBatch( $services, get_current_user_id() );
		$translations = \samyar\serviceController::getInstance()->get_translates();
		$show_new     = (bool) kando_get_option( 'enable-new-tag-service', 1 );
		$single_pages = (bool) kando_get_option( 'enable-single-service-page', 1 );
		$new_cutoff   = time() - ( 7 * DAY_IN_SECONDS );
		$items        = array();

		foreach ( $services as $service ) {
			if ( ! isset( $prices[ $service->id ] ) ) {
				continue;
			}

			$extra = isset( $extras[ $service->id ] ) ? $extras[ $service->id ] : null;
			$is_package = in_array( $service->type, array( 'package', 'custom_comments_package' ), true );
			$description = '';
			if ( ! empty( $service->description ) ) {
				$description = kando_filter_description( $service->description );
			}

			$items[] = array(
				'id'          => (int) $service->id,
				'cate_id'     => (int) $service->cate_id,
				'name'        => \samyar\serviceController::getInstance()->get_title( $translations, $service ),
				'description' => $description,
				'price'       => $prices[ $service->id ]['price_for_show_formatted'],
				'is_package'  => $is_package,
				'min'         => (int) $service->min,
				'max'         => (int) $service->max,
				'orders'      => isset( $service->order_count ) ? (int) $service->order_count : 0,
				'refill'      => $extra ? (int) $extra->refill : 0,
				'refill_period' => $extra ? (int) $extra->refill_period : 0,
				'is_new'      => $show_new && $extra && strtotime( $extra->created_at ) > $new_cutoff,
				'url'         => $single_pages ? \samyar\servicePageController::get_service_url( $service->id, $service->name ) : '',
			);
		}

		return $items;
	}
}

if ( ! function_exists( 'kando_home_bestseller_rows' ) ) {
	function kando_home_bestseller_rows( $limit ) {
		return kando_stats_cached(
			kando_stats_key( 'home_bestsellers', $limit ),
			function () use ( $limit ) {
				$rows = \samyar\serviceController::getInstance()->get_bestselling_services_data( array( 'limit' => $limit ) );

				return is_array( $rows ) ? $rows : array();
			}
		);
	}
}

if ( ! function_exists( 'kando_home_latest_posts' ) ) {
	function kando_home_latest_posts( $limit = 3 ) {
		$limit = kando_home_number( $limit, 3 );

		$posts = get_posts(
			array(
				'numberposts'      => $limit,
				'post_status'      => 'publish',
				'suppress_filters' => false,
				'no_found_rows'    => true,
			)
		);

		$items = array();
		foreach ( $posts as $post ) {
			$excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 22 );
			$items[] = array(
				'title'   => get_the_title( $post ),
				'url'     => get_permalink( $post ),
				'excerpt' => $excerpt,
				'date'    => get_the_date( '', $post ),
				'image'   => has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, 'medium_large' ) : '',
			);
		}

		return $items;
	}
}

if ( ! function_exists( 'kando_home_faq' ) ) {
	/**
	 * One question per line, written as: Question :: Answer
	 */
	function kando_home_faq() {
		$raw   = (string) kando_get_option( 'home-faq', '' );
		$items = array();

		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}

			$parts = array_map( 'trim', explode( '::', $line, 2 ) );
			if ( count( $parts ) < 2 || '' === $parts[0] || '' === $parts[1] ) {
				continue;
			}

			$items[] = array( 'question' => $parts[0], 'answer' => $parts[1] );
		}

		return $items;
	}
}

if ( ! function_exists( 'kando_home_has_packages' ) ) {
	/**
	 * The representation plans shortcode renders nothing until the admin fills in at least one price.
	 */
	function kando_home_has_packages() {
		$representations = kando_get_option( 'representations' );
		if ( ! is_array( $representations ) ) {
			return false;
		}

		foreach ( $representations as $plan ) {
			if ( is_array( $plan ) && ! empty( $plan['amount'] ) ) {
				return true;
			}
		}

		return false;
	}
}

if ( ! function_exists( 'kando_home_services_page_url' ) ) {
	function kando_home_services_page_url() {
		static $url = null;

		if ( $url === null ) {
			$page = get_page_by_path( 'services' );
			$url  = $page ? get_permalink( $page ) : home_url( '/services/' );
			$url  = apply_filters( 'kando_home_services_page_url', $url );
		}

		return $url;
	}
}

if ( ! function_exists( 'kando_home_order_allowed_for_guest' ) ) {
	function kando_home_order_allowed_for_guest() {
		return (bool) kando_get_option( 'enable_order_btn_notloginuser', 0 );
	}
}

if ( ! function_exists( 'kando_home_min_max' ) ) {
	/**
	 * Persian readers expect the ceiling first, English readers the floor.
	 */
	function kando_home_min_max( $service, $is_rtl = null ) {
		$min = number_format_i18n( $service['min'] );
		$max = number_format_i18n( $service['max'] );

		if ( $is_rtl === null ) {
			$is_rtl = is_rtl();
		}

		return $is_rtl ? $max . '/' . $min : $min . '/' . $max;
	}
}

if ( ! function_exists( 'kando_home_service_badges' ) ) {
	function kando_home_service_badges( $service ) {
		$badges = array();

		if ( ! empty( $service['refill'] ) && ! empty( $service['refill_period'] ) ) {
			$badges[] = '<span class="kando-home-badge kando-home-badge-refill"><i class="fas fa-sync-alt"></i>'
			            . esc_html__( 'Refill', SAMYAR_TEXT_DOMAIN ) . ' '
			            . sprintf( esc_html__( '%d Days', SAMYAR_TEXT_DOMAIN ), number_format_i18n( (int) $service['refill_period'] ) )
			            . '</span>';
		}

		if ( ! empty( $service['is_new'] ) ) {
			$badges[] = '<span class="kando-home-badge kando-home-badge-new">' . esc_html__( 'New', SAMYAR_TEXT_DOMAIN ) . '</span>';
		}

		if ( ! empty( $service['orders'] ) ) {
			$badges[] = '<span class="kando-home-badge kando-home-badge-hot"><i class="fas fa-fire"></i>' . esc_html__( 'Bestseller', SAMYAR_TEXT_DOMAIN ) . '</span>';
		}

		return implode( '', $badges );
	}
}

if ( ! function_exists( 'kando_home_service_actions' ) ) {
	/**
	 * Reuses the fast order modal and the description modal that the theme already loads on every page.
	 */
	function kando_home_service_actions( $service, $can_order ) {
		$actions = '';

		if ( $can_order ) {
			$actions .= '<a href="' . esc_url( home_url( 'dashboard/?action=orders&section=new&service-id=' . (int) $service['id'] ) ) . '" rel="nofollow"'
			            . ' class="button button-default kt-modal-button samyar-show-order-form"'
			            . ' data-modal="send-package"'
			            . ' data-service="' . esc_attr( $service['id'] ) . '"'
			            . ' data-cat="' . esc_attr( $service['cate_id'] ) . '"'
			            . ' data-type="fast-order">' . esc_html__( 'Order', SAMYAR_TEXT_DOMAIN ) . '</a>';
		} else {
			$actions .= '<button type="button" class="button button-default kt-modal-button kt-login-button" data-modal="login">' . esc_html__( 'Login to order', SAMYAR_TEXT_DOMAIN ) . '</button>';
		}

		if ( ! empty( $service['description'] ) ) {
			$actions .= '<span class="button button-light kt-modal-button samyar-show-description-service"'
			            . ' data-modal="show-description"'
			            . ' data-desc="' . esc_attr( $service['description'] ) . '"'
			            . ' data-id="' . esc_attr( $service['id'] ) . '">' . esc_html__( 'Details', SAMYAR_TEXT_DOMAIN ) . '</span>';
		}

		return $actions;
	}
}

if ( ! function_exists( 'kando_home_steps' ) ) {
	function kando_home_steps() {
		return array(
			array(
				'title' => __( 'Create an account', SAMYAR_TEXT_DOMAIN ),
				'text'  => __( 'Register in less than a minute and confirm your mobile number.', SAMYAR_TEXT_DOMAIN ),
			),
			array(
				'title' => __( 'Add funds', SAMYAR_TEXT_DOMAIN ),
				'text'  => __( 'Top up your wallet with any local or international currency we support.', SAMYAR_TEXT_DOMAIN ),
			),
			array(
				'title' => __( 'Place your order', SAMYAR_TEXT_DOMAIN ),
				'text'  => __( 'Pick a service, set the quantity and watch the delivery start automatically.', SAMYAR_TEXT_DOMAIN ),
			),
		);
	}
}

if ( ! function_exists( 'kando_home_features' ) ) {
	function kando_home_features() {
		return array(
			array(
				'icon'  => 'fas fa-bolt',
				'title' => __( 'Instant delivery', SAMYAR_TEXT_DOMAIN ),
				'text'  => __( 'Orders are pushed to the provider the moment they are paid for, around the clock.', SAMYAR_TEXT_DOMAIN ),
			),
			array(
				'icon'  => 'fas fa-shield-alt',
				'title' => __( 'Guaranteed services', SAMYAR_TEXT_DOMAIN ),
				'text'  => __( 'Refill and cancel options are shown on every service before you spend a single credit.', SAMYAR_TEXT_DOMAIN ),
			),
			array(
				'icon'  => 'fas fa-wallet',
				'title' => __( 'Pay only for what you use', SAMYAR_TEXT_DOMAIN ),
				'text'  => __( 'A prepaid wallet, transparent pricing and no subscription fee.', SAMYAR_TEXT_DOMAIN ),
			),
			array(
				'icon'  => 'fas fa-headset',
				'title' => __( 'Real human support', SAMYAR_TEXT_DOMAIN ),
				'text'  => __( 'A ticket desk answered by our own team, not a bot.', SAMYAR_TEXT_DOMAIN ),
			),
		);
	}
}

if ( ! function_exists( 'kando_home_section_labels' ) ) {
	/**
	 * Section names for the settings screen.
	 */
	function kando_home_section_labels() {
		return array(
			'stats'     => __( 'Counters', SAMYAR_TEXT_DOMAIN ),
			'platforms' => __( 'Platforms', SAMYAR_TEXT_DOMAIN ),
			'popular'   => __( 'Popular services', SAMYAR_TEXT_DOMAIN ),
			'steps'     => __( 'How it works', SAMYAR_TEXT_DOMAIN ),
			'features'  => __( 'Strengths', SAMYAR_TEXT_DOMAIN ),
			'packages'  => __( 'Plans', SAMYAR_TEXT_DOMAIN ),
			'posts'     => __( 'Latest articles', SAMYAR_TEXT_DOMAIN ),
			'faq'       => __( 'Questions and answers', SAMYAR_TEXT_DOMAIN ),
			'cta'       => __( 'Closing call to action', SAMYAR_TEXT_DOMAIN ),
		);
	}
}

if ( ! function_exists( 'kando_home_default_headings' ) ) {
	/**
	 * English heading of every section; used as the fallback and as the settings placeholder.
	 */
	function kando_home_default_headings() {
		return array(
			'platforms' => array(
				'title' => __( 'Services for every platform', SAMYAR_TEXT_DOMAIN ),
				'sub'   => __( 'Pick a network and jump straight to its services.', SAMYAR_TEXT_DOMAIN ),
			),
			'popular'   => array(
				'title' => __( 'Most ordered this month', SAMYAR_TEXT_DOMAIN ),
				'sub'   => __( 'Updated every few hours from real, paid orders.', SAMYAR_TEXT_DOMAIN ),
			),
			'steps'     => array(
				'title' => __( 'Start in three steps', SAMYAR_TEXT_DOMAIN ),
				'sub'   => __( 'No paperwork, no waiting for approval.', SAMYAR_TEXT_DOMAIN ),
			),
			'features'  => array(
				'title' => __( 'Built for resellers and brands', SAMYAR_TEXT_DOMAIN ),
				'sub'   => __( 'Everything you need to run campaigns without a single phone call.', SAMYAR_TEXT_DOMAIN ),
			),
			'packages'  => array(
				'title' => __( 'Save more with a plan', SAMYAR_TEXT_DOMAIN ),
				'sub'   => __( 'Representative accounts unlock lower rates on every service.', SAMYAR_TEXT_DOMAIN ),
			),
			'posts'     => array(
				'title' => __( 'From the blog', SAMYAR_TEXT_DOMAIN ),
				'sub'   => __( 'Guides, price comparisons and platform news from our own team.', SAMYAR_TEXT_DOMAIN ),
			),
			'faq'       => array(
				'title' => __( 'Frequently asked questions', SAMYAR_TEXT_DOMAIN ),
				'sub'   => __( 'Still unsure? Open a ticket and a person will answer.', SAMYAR_TEXT_DOMAIN ),
			),
			'cta'       => array(
				'title' => __( 'Ready to grow?', SAMYAR_TEXT_DOMAIN ),
				'sub'   => __( 'Create an account, add funds and place your first order in a couple of minutes.', SAMYAR_TEXT_DOMAIN ),
			),
		);
	}
}

if ( ! function_exists( 'kando_home_section_head' ) ) {
	/**
	 * Shared heading for a front page section; admin text wins over the English default.
	 */
	function kando_home_section_head( $section ) {
		$headings = kando_home_default_headings();
		$default  = isset( $headings[ $section ] ) ? $headings[ $section ] : array( 'title' => '', 'sub' => '' );
		$title    = kando_home_section_title( $section, $default['title'] );
		$subtitle = kando_home_section_subtitle( $section, $default['sub'] );
		?>
        <div class="kando-home-head">
            <h2 class="kando-home-title"><?php echo esc_html( $title ); ?></h2>
			<?php if ( '' !== $subtitle ) : ?>
                <p class="kando-home-sub"><?php echo esc_html( $subtitle ); ?></p>
			<?php endif; ?>
        </div>
		<?php
	}
}

if ( ! function_exists( 'kando_home_render' ) ) {
	/**
	 * Prints the hero, and on an untouched front page the generated sections.
	 *
	 * index.php runs for the front page and for every fallback archive, so the hero is scoped to
	 * the home layout; the return value tells the template whether the generated sections replaced
	 * the default loop (a "latest posts" front page would otherwise dump raw posts under the store).
	 */
	function kando_home_render() {
		if ( kando_home_is_home_layout() && kando_home_show_hero() ) {
			get_template_part( 'templates/front/home/hero' );
		}

		if ( kando_home_show_sections() ) {
			include SAMYAR_PATH . '/templates/front/home.php';

			return true;
		}

		return false;
	}
}
