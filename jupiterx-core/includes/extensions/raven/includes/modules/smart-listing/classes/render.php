<?php
/**
 * Smart Listing front-end output.
 *
 * @package JupiterX_Core\Raven
 * @since 4.64.0
 */

namespace JupiterX_Core\Raven\Modules\Smart_Listing\Classes;

defined( 'ABSPATH' ) || die();

use Elementor\Group_Control_Image_Size;
use Elementor\Utils as Elementor_Utils;
use JupiterX_Core\Raven\Utils;

/**
 * Builds the query and prints the Smart Listing markup.
 *
 * @since 4.64.0
 *
 * @SuppressWarnings(PHPMD.TooManyMethods)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Render {

	/**
	 * Widget instance.
	 *
	 * @var \Elementor\Widget_Base
	 */
	private $widget;

	/**
	 * Widget settings for display.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Post the widget is rendered for (for "Exclude current post").
	 *
	 * @var int
	 */
	private $current_id = 0;

	/**
	 * Request language (Polylang / WPML), or an empty string.
	 *
	 * @var string
	 */
	private $lang = '';

	/**
	 * Highest page number served.
	 */
	const MAX_PAGES = 100;

	/**
	 * Constructor.
	 *
	 * @param \Elementor\Widget_Base $widget Widget instance.
	 */
	public function __construct( $widget ) {
		$this->widget   = $widget;
		$this->settings = self::with_defaults( $widget, $widget->get_settings_for_display() );
	}

	/**
	 * Fills in the widget defaults Elementor didn't store (it skips controls with selectors, and the
	 * front end doesn't load every control).
	 *
	 * @param \Elementor\Widget_Base $widget   Widget instance.
	 * @param array                  $settings Settings.
	 * @return array
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
	 */
	private static function with_defaults( $widget, $settings ) {
		$defaults = [
			'title' => '',
			'title_tag' => 'h2',
			'title_link' => [],
			'show_filter' => '',
			'filter_taxonomy' => 'category',
			'show_all' => 'yes',
			'all_label' => esc_html__( 'All', 'jupiterx-core' ),
			'featured_post' => 'yes',
			'featured_layout' => 'boxed',
			'featured_position' => 'left',
			'featured_title_tag' => 'h3',
			'posts_rows' => 3,
			'posts_columns' => '1',
			'show_image' => 'yes',
			'image_position' => 'left',
			'post_title_tag' => 'h4',
			'show_arrows' => '',
			'scroll_top' => '',
			'no_posts_message' => esc_html__( 'No posts found.', 'jupiterx-core' ),
			'query_post_type' => 'post',
			'query_offset' => 0,
			'query_excludes' => [],
			'query_ignore_sticky_posts' => 'yes',
			'query_orderby' => 'date',
			'query_order' => 'DESC',
		];

		foreach ( [ 'featured_', '' ] as $prefix ) {
			$defaults += [
				$prefix . 'excerpt_length' => 10,
				$prefix . 'excerpt_ending' => '...',
				$prefix . 'meta_position' => 'after',
				$prefix . 'show_author' => '',
				$prefix . 'show_date' => 'yes',
				$prefix . 'show_comments' => '',
				$prefix . 'show_terms' => '',
				$prefix . 'terms_taxonomy' => 'category',
				$prefix . 'terms_count' => 1,
				$prefix . 'read_more' => '',
				$prefix . 'read_more_text' => esc_html__( 'Read More', 'jupiterx-core' ),
			];
		}

		return array_merge( $defaults, is_array( $settings ) ? $settings : [] );
	}

	/**
	 * Raw settings (query fields kept even when their editor conditions are not met), with defaults.
	 *
	 * @return array
	 */
	private function get_raw_settings() {
		return self::with_defaults( $this->widget, $this->widget->get_settings() );
	}

	/**
	 * Whether the featured post is shown.
	 *
	 * @return bool
	 */
	private function has_featured() {
		return 'yes' === $this->settings['featured_post'];
	}

	/**
	 * Posts per page: the list (rows x desktop columns), plus the featured post.
	 *
	 * @return int
	 */
	public function get_posts_per_page() {
		$rows    = max( 1, absint( $this->settings['posts_rows'] ) );
		$columns = max( 1, absint( $this->settings['posts_columns'] ) );

		return $rows * $columns + ( $this->has_featured() ? 1 : 0 );
	}

	/**
	 * Query arguments shared by every page and term (without paging).
	 *
	 * @param int $term Validated filter term ID, 0 for all.
	 * @return array
	 */
	public function get_query_args( $term = 0 ) {
		// Raw settings: the display settings drop query fields whose editor conditions are not met.
		$settings = $this->get_raw_settings();

		unset( $settings['query_offset'] );

		$settings['query_posts_per_page'] = $this->get_posts_per_page();
		$settings['query_excludes']       = $this->resolve_excludes( isset( $settings['query_excludes'] ) ? $settings['query_excludes'] : [] );

		$args = Utils::get_query_args( $settings );

		unset( $args['offset_proper'] );

		$args['paged']               = 1;
		$args['no_found_rows']       = true;
		$args['ignore_sticky_posts'] = true; // Sticky posts are placed by fetch_posts(), the same way for every request.

		$taxonomy = $this->get_filter_taxonomy();

		if ( $term > 0 && $taxonomy ) {
			$clause = [
				'taxonomy' => $taxonomy,
				'field' => 'term_id',
				'terms' => [ $term ],
			];

			// AND the filter term with the widget's own taxonomy query.
			$args['tax_query'] = empty( $args['tax_query'] ) ? [ $clause ] : [
				'relation' => 'AND',
				$args['tax_query'],
				$clause,
			];
		}

		if ( '' !== $this->lang && function_exists( 'pll_current_language' ) ) {
			$args['lang'] = $this->lang;
		}

		return apply_filters( 'jupiterx_core_raven_smart_listing_query_args', $args, $this->settings, $term );
	}

	/**
	 * Replaces "current post" in the excludes with the post the widget was rendered for.
	 *
	 * @param mixed $excludes Saved excludes.
	 * @return array
	 */
	private function resolve_excludes( $excludes ) {
		$excludes = is_array( $excludes ) ? $excludes : [];
		$key      = array_search( 'current_post', $excludes, true );

		if ( false === $key ) {
			return $excludes;
		}

		if ( $this->current_id > 0 ) {
			$excludes[ $key ] = $this->current_id;
		} else {
			unset( $excludes[ $key ] );
		}

		return array_values( $excludes );
	}

	/**
	 * Posts of a page: sticky posts first (unless ignored), then the others, plus one more to tell if a next page exists.
	 *
	 * @param int $page Page number.
	 * @param int $term Validated filter term ID.
	 * @return \WP_Post[]
	 */
	private function fetch_posts( $page, $term ) {
		$settings = $this->get_raw_settings();
		$limit    = $this->get_posts_per_page();
		$start    = ( isset( $settings['query_offset'] ) ? max( 0, (int) $settings['query_offset'] ) : 0 ) + ( $page - 1 ) * $limit;
		$want     = $limit + 1;
		$args     = $this->get_query_args( $term );
		$stickies = $this->get_sticky_ids( $args, $settings );
		$posts    = [];
		$sticky   = array_slice( $stickies, $start, $want );

		if ( ! empty( $sticky ) ) {
			$posts = ( new \WP_Query( array_merge( $args, [
				'post__in' => $sticky,
				'orderby' => 'post__in',
				'posts_per_page' => count( $sticky ), // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- At most one page of posts.
				'offset' => 0,
			] ) ) )->posts;
		}

		$rest = $want - count( $posts );

		if ( $rest > 0 ) {
			$others = array_merge( $args, [
				'offset' => max( 0, $start - count( $stickies ) ),
				'posts_per_page' => $rest,
			] );

			if ( ! empty( $stickies ) ) {
				$others['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : [], $stickies );
			}

			$posts = array_merge( $posts, ( new \WP_Query( $others ) )->posts );
		}

		return $posts;
	}

	/**
	 * Sticky post IDs matching the query, in query order, when sticky posts are not ignored.
	 *
	 * @param array $args     Query arguments.
	 * @param array $settings Raw settings.
	 * @return int[]
	 */
	private function get_sticky_ids( array $args, array $settings ) {
		$sticky = get_option( 'sticky_posts' );

		if ( ! empty( $settings['query_ignore_sticky_posts'] ) || 'post' !== $args['post_type'] || empty( $sticky ) || ! is_array( $sticky ) ) {
			return [];
		}

		$sticky = array_map( 'absint', $sticky );

		if ( ! empty( $args['post__in'] ) ) {
			$sticky = array_values( array_intersect( $sticky, array_map( 'absint', (array) $args['post__in'] ) ) );
		}

		if ( empty( $sticky ) ) {
			return [];
		}

		return array_map( 'absint', ( new \WP_Query( array_merge( $args, [
			'post__in' => $sticky,
			'posts_per_page' => -1,
			'offset' => 0,
			'fields' => 'ids',
		] ) ) )->posts );
	}

	/**
	 * The filter term when it is one of the printed filter links, else 0 (all).
	 *
	 * @param int $term Requested term ID.
	 * @return int
	 */
	public function sanitize_term( $term ) {
		$term = absint( $term );

		if ( 0 === $term || 'yes' !== $this->settings['show_filter'] ) {
			return 0;
		}

		$terms = $this->get_filter_terms();

		return isset( $terms[ $term ] ) ? $term : 0;
	}

	/**
	 * Sets the request context of an AJAX render.
	 *
	 * @param int    $current_id Post the widget was rendered for (validated), 0 for none.
	 * @param string $lang       Language code, or an empty string.
	 */
	public function set_context( $current_id, $lang ) {
		$this->current_id = absint( $current_id );
		$this->lang       = (string) $lang;
	}

	/**
	 * Post the widget is rendered for on a front-end request (used by "Exclude current post").
	 *
	 * @return int
	 */
	public static function get_context_post_id() {
		if ( is_singular() ) {
			return (int) get_queried_object_id();
		}

		return (int) get_the_ID();
	}

	/**
	 * Language of the current request (Polylang or WPML), or an empty string.
	 *
	 * @return string
	 */
	private static function get_current_language() {
		$lang = '';

		if ( function_exists( 'pll_current_language' ) ) {
			$lang = (string) pll_current_language();
		}

		if ( '' === $lang && class_exists( 'SitePress' ) ) {
			$lang = (string) apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		}

		return $lang;
	}

	/**
	 * Taxonomy of the filter links, or an empty string.
	 *
	 * @return string
	 */
	private function get_filter_taxonomy() {
		$taxonomy  = isset( $this->settings['filter_taxonomy'] ) ? $this->settings['filter_taxonomy'] : 'category';
		$raw       = $this->get_raw_settings();
		$post_type = ! empty( $raw['query_post_type'] ) ? $raw['query_post_type'] : 'post';

		// Only a taxonomy of the queried post type can filter it.
		return taxonomy_exists( $taxonomy ) && is_object_in_taxonomy( $post_type, $taxonomy ) ? $taxonomy : '';
	}

	/**
	 * Prints the widget.
	 */
	public function render() {
		$position = $this->has_featured() ? $this->settings['featured_position'] : 'none';
		$initial  = $this->get_initial_term();

		$this->set_context( self::get_context_post_id(), self::get_current_language() );

		$this->widget->add_render_attribute( 'wrapper', [
			'class' => [
				'raven-smart-listing',
				'raven-smart-listing--featured-' . $position,
			],
			'data-post-id' => Utils::get_current_post_id(),
			'data-ajax-url' => admin_url( 'admin-ajax.php' ),
			'data-current-id' => $this->current_id,
			'data-lang' => $this->lang,
			'data-page' => 1,
			'data-term' => $initial,
		] );

		if ( self::is_editor() ) {
			$this->widget->add_render_attribute( 'wrapper', 'data-editor-notice', esc_html__( 'Filters and paging load the saved widget, so they work on the published page. Save the page and view it to try them.', 'jupiterx-core' ) );
		}

		if ( 'yes' === $this->settings['scroll_top'] ) {
			$this->widget->add_render_attribute( 'wrapper', 'data-scroll-top', 'yes' );
		}

		?>
		<div <?php echo $this->widget->get_render_attribute_string( 'wrapper' ); ?>>
			<?php $this->render_heading( $initial ); ?>
			<div class="raven-smart-listing__body raven-smart-listing__body--featured-<?php echo esc_attr( $position ); ?>" tabindex="-1">
				<?php $state = $this->render_body( 1, $initial ); ?>
			</div>
			<?php
			// No arrows when the query has no posts at all.
			if ( 'yes' === $this->settings['show_arrows'] && ! $state['empty'] ) {
				$this->render_arrows( $state['has_next'] );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Whether the widget renders in the Elementor editor preview.
	 *
	 * @return bool
	 */
	private static function is_editor() {
		$elementor = \Elementor\Plugin::$instance;

		return $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode();
	}

	/**
	 * Prints the featured post and the list for a page and a term.
	 *
	 * @param int $page Page number (capped to MAX_PAGES).
	 * @param int $term Requested filter term ID; anything but a printed filter link means all.
	 * @return array State: has_next.
	 */
	public function render_body( $page, $term ) {
		$page  = min( max( 1, absint( $page ) ), self::MAX_PAGES );
		$posts = $this->fetch_posts( $page, $this->sanitize_term( $term ) );
		$limit = $this->get_posts_per_page();
		$next  = count( $posts ) > $limit;
		$posts = array_slice( $posts, 0, $limit );

		if ( empty( $posts ) ) {
			// A blank message prints nothing, so its background and padding don't show as an empty box.
			if ( '' !== trim( (string) $this->settings['no_posts_message'] ) ) {
				printf( '<div class="raven-smart-listing__empty">%s</div>', esc_html( $this->settings['no_posts_message'] ) );
			}

			return [
				'has_next' => false,
				'empty' => true,
			];
		}

		if ( $this->has_featured() ) {
			$this->setup_post( array_shift( $posts ) );
			$this->render_featured();
		}

		echo '<div class="raven-smart-listing__posts">';

		foreach ( $posts as $post ) {
			$this->setup_post( $post );
			$this->render_post();
		}

		echo '</div>';

		wp_reset_postdata();

		return [
			'has_next' => $next,
			'empty' => false,
		];
	}

	/**
	 * Sets up the global post.
	 *
	 * @param \WP_Post $post Post.
	 */
	private function setup_post( $post ) {
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );
	}

	/**
	 * Prints the heading: title and filter links.
	 */
	private function render_heading( $active = 0 ) {
		$title  = $this->settings['title'];
		$filter = 'yes' === $this->settings['show_filter'] ? $this->get_filter_terms() : [];

		if ( '' === trim( (string) $title ) && empty( $filter ) ) {
			return;
		}

		echo '<div class="raven-smart-listing__heading">';

		if ( '' !== trim( (string) $title ) ) {
			$tag = Elementor_Utils::validate_html_tag( $this->settings['title_tag'] );

			if ( ! empty( $this->settings['title_link']['url'] ) ) {
				$this->widget->add_link_attributes( 'title_link', $this->settings['title_link'] );
				$title = '<a ' . $this->widget->get_render_attribute_string( 'title_link' ) . '>' . esc_html( $title ) . '</a>';
			} else {
				$title = esc_html( $title );
			}

			printf( '<%1$s class="raven-smart-listing__heading-title">%2$s</%1$s>', esc_attr( $tag ), $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}

		if ( ! empty( $filter ) ) {
			echo '<div class="raven-smart-listing__filter" role="group">';

			foreach ( $filter as $term_id => $name ) {
				printf(
					'<button type="button" class="raven-smart-listing__filter-link%1$s" data-term="%2$s" aria-pressed="%3$s">%4$s</button>',
					$active === $term_id ? ' raven-smart-listing__filter-link--active' : '',
					esc_attr( $term_id ),
					$active === $term_id ? 'true' : 'false',
					esc_html( $name )
				);
			}

			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Term shown at load: none ("All"), or the first filter term when the All link is off.
	 *
	 * @return int
	 */
	private function get_initial_term() {
		if ( 'yes' !== $this->settings['show_filter'] || 'yes' === $this->settings['show_all'] ) {
			return 0;
		}

		$terms = $this->get_filter_terms();

		return empty( $terms ) ? 0 : (int) key( $terms );
	}

	/**
	 * Filter terms: "All", then the terms picked in the query or else every term with posts.
	 *
	 * @return array Term ID => name.
	 */
	private function get_filter_terms() {
		$taxonomy = $this->get_filter_taxonomy();

		if ( ! $taxonomy ) {
			return [];
		}

		$items = [];

		if ( 'yes' === $this->settings['show_all'] ) {
			$items[0] = $this->settings['all_label'];
		}

		$raw    = $this->get_raw_settings();
		$picked = isset( $raw[ 'query_' . $taxonomy . '_ids' ] ) ? Utils::normalize_query_ids( $raw[ 'query_' . $taxonomy . '_ids' ] ) : [];
		$args   = [
			'taxonomy' => $taxonomy,
			'hide_empty' => true,
		];

		if ( ! empty( $picked ) ) {
			$args['include'] = $picked;
			$args['orderby'] = 'include';
		}

		$terms = get_terms( $args );

		if ( is_wp_error( $terms ) ) {
			return $items;
		}

		foreach ( $terms as $term ) {
			$items[ $term->term_id ] = $term->name;
		}

		return count( $items ) > 1 || ! isset( $items[0] ) ? $items : [];
	}

	/**
	 * Prints the featured post.
	 */
	private function render_featured() {
		$layout    = 'simple' === $this->settings['featured_layout'] ? 'simple' : 'boxed';
		$thumbnail = get_post_thumbnail_id();
		$classes   = [
			'raven-smart-listing__featured',
			'raven-smart-listing__featured--' . $layout,
		];

		if ( $thumbnail ) {
			$classes[] = 'raven-smart-listing__featured--has-thumb';
		}

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		if ( 'boxed' === $layout ) {
			$this->render_image( $thumbnail, 'featured_image', 'raven-smart-listing__featured-image' );
			$this->render_terms( 'featured_' );
			echo '<div class="raven-smart-listing__featured-content">';
			$this->render_content( 'featured_' );
			echo '</div>';
			printf(
				'<a href="%1$s" class="raven-smart-listing__featured-link" aria-label="%2$s"></a>',
				esc_url( get_permalink() ),
				esc_attr( wp_strip_all_tags( $this->get_post_title() ) )
			);
		} else {
			$this->render_thumbnail( $thumbnail, 'featured_image', 'featured_' );
			echo '<div class="raven-smart-listing__featured-content">';
			$this->render_content( 'featured_' );
			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Prints a list post.
	 */
	private function render_post() {
		$thumbnail = 'yes' === $this->settings['show_image'] ? get_post_thumbnail_id() : 0;
		$classes   = [
			'raven-smart-listing__post',
			'raven-smart-listing__post--image-' . $this->settings['image_position'],
		];

		if ( $thumbnail ) {
			$classes[] = 'raven-smart-listing__post--has-thumb';
		}

		echo '<div class="raven-smart-listing__post-wrapper">';
		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		if ( $thumbnail ) {
			$this->render_thumbnail( $thumbnail, 'image', '' );
		} else {
			$this->render_terms( '' );
		}

		echo '<div class="raven-smart-listing__post-content">';
		$this->render_content( '' );
		echo '</div>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Prints a linked thumbnail with the terms badge on it.
	 *
	 * @param int    $thumbnail Attachment ID.
	 * @param string $size_key  Image size control name.
	 * @param string $prefix    Settings prefix.
	 */
	private function render_thumbnail( $thumbnail, $size_key, $prefix ) {
		if ( ! $thumbnail ) {
			$this->render_terms( $prefix );
			return;
		}

		echo '<div class="raven-smart-listing__thumb">';
		printf( '<a href="%s" class="raven-smart-listing__thumb-link">', esc_url( get_permalink() ) );
		$this->render_image( $thumbnail, $size_key, 'raven-smart-listing__thumb-image' );
		echo '</a>';
		$this->render_terms( $prefix );
		echo '</div>';
	}

	/**
	 * Prints an image.
	 *
	 * @param int    $thumbnail Attachment ID.
	 * @param string $size_key  Image size control name.
	 * @param string $class     Image class.
	 */
	private function render_image( $thumbnail, $size_key, $class ) {
		if ( ! $thumbnail ) {
			return;
		}

		$src = Group_Control_Image_Size::get_attachment_image_src( $thumbnail, $size_key, $this->settings );

		if ( empty( $src ) ) {
			return;
		}

		printf(
			'<img class="%1$s" src="%2$s" alt="%3$s" loading="lazy" decoding="async">',
			esc_attr( $class ),
			esc_url( $src ),
			esc_attr( get_post_meta( $thumbnail, '_wp_attachment_image_alt', true ) )
		);
	}

	/**
	 * Prints meta, title, excerpt and read more.
	 *
	 * @param string $prefix Settings prefix: 'featured_' or ''.
	 */
	private function render_content( $prefix ) {
		$meta_after = 'before' !== $this->settings[ $prefix . 'meta_position' ];

		if ( ! $meta_after ) {
			$this->render_meta( $prefix );
		}

		$tag_key = $prefix ? 'featured_title_tag' : 'post_title_tag';
		$tag     = Elementor_Utils::validate_html_tag( $this->settings[ $tag_key ] );

		printf(
			'<%1$s class="raven-smart-listing__title"><a href="%2$s">%3$s</a></%1$s>',
			esc_attr( $tag ),
			esc_url( get_permalink() ),
			wp_kses_post( $this->get_post_title() )
		);

		if ( $meta_after ) {
			$this->render_meta( $prefix );
		}

		$this->render_excerpt( $prefix );

		if ( 'yes' === $this->settings[ $prefix . 'read_more' ] ) {
			printf(
				'<div class="raven-smart-listing__more-wrap"><a href="%1$s" class="raven-smart-listing__more">%2$s</a></div>',
				esc_url( get_permalink() ),
				esc_html( $this->settings[ $prefix . 'read_more_text' ] )
			);
		}
	}

	/**
	 * Prints the meta line.
	 *
	 * @param string $prefix Settings prefix.
	 */
	private function render_meta( $prefix ) {
		$items = [];

		if ( 'yes' === $this->settings[ $prefix . 'show_author' ] && '' !== get_the_author() ) {
			$items['author'] = sprintf(
				'<a href="%1$s" rel="author">%2$s</a>',
				esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ),
				esc_html( get_the_author() )
			);
		}

		if ( 'yes' === $this->settings[ $prefix . 'show_date' ] ) {
			$items['date'] = sprintf(
				'<time datetime="%1$s">%2$s</time>',
				esc_attr( get_the_date( 'c' ) ),
				esc_html( get_the_date() )
			);
		}

		if ( 'yes' === $this->settings[ $prefix . 'show_comments' ] ) {
			$items['comments'] = esc_html( get_comments_number() );
		}

		if ( empty( $items ) ) {
			return;
		}

		echo '<div class="raven-smart-listing__meta">';

		foreach ( $items as $type => $content ) {
			echo '<span class="raven-smart-listing__meta-item raven-smart-listing__meta-item--' . esc_attr( $type ) . '">' . $content . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}

		echo '</div>';
	}

	/**
	 * Prints the excerpt.
	 *
	 * @param string $prefix Settings prefix.
	 */
	private function render_excerpt( $prefix ) {
		$length = absint( $this->settings[ $prefix . 'excerpt_length' ] );

		if ( 0 === $length ) {
			return;
		}

		$text = $this->get_post_text();
		$text = wp_trim_words( strip_shortcodes( wp_strip_all_tags( $text ) ), $length, $this->settings[ $prefix . 'excerpt_ending' ] );

		if ( '' === $text ) {
			return;
		}

		echo '<div class="raven-smart-listing__excerpt">' . esc_html( $text ) . '</div>';
	}

	/**
	 * Post title as the front end shows it, also in AJAX (admin) requests, where WordPress skips the "Protected:" prefix.
	 *
	 * @return string
	 */
	private function get_post_title() {
		$post  = get_post();
		$title = get_the_title( $post );

		if ( is_admin() && $post && ! empty( $post->post_password ) ) {
			/* translators: %s: Protected post title. */
			$format = apply_filters( 'protected_title_format', __( 'Protected: %s' ), $post ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core string and filter.
			$title  = sprintf( $format, $title );
		}

		return $title;
	}

	/**
	 * Text the excerpt is made from; WordPress's own message for password protected posts.
	 *
	 * @return string
	 */
	private function get_post_text() {
		if ( post_password_required() ) {
			return __( 'There is no excerpt because this is a protected post.' ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- WordPress core string.
		}

		return has_excerpt() ? get_the_excerpt() : get_the_content();
	}

	/**
	 * Prints the terms badge.
	 *
	 * @param string $prefix Settings prefix.
	 */
	private function render_terms( $prefix ) {
		if ( 'yes' !== $this->settings[ $prefix . 'show_terms' ] ) {
			return;
		}

		$taxonomy = $this->settings[ $prefix . 'terms_taxonomy' ];
		$terms    = taxonomy_exists( $taxonomy ) ? get_the_terms( get_the_ID(), $taxonomy ) : [];

		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return;
		}

		$terms = array_slice( $terms, 0, max( 1, absint( $this->settings[ $prefix . 'terms_count' ] ) ) );

		echo '<div class="raven-smart-listing__terms">';

		foreach ( $terms as $term ) {
			$link = get_term_link( $term );

			printf(
				'<a href="%1$s" class="raven-smart-listing__term raven-smart-listing__term--%2$s">%3$s</a>',
				esc_url( is_wp_error( $link ) ? '' : $link ),
				esc_attr( $term->term_id ),
				esc_html( $term->name )
			);
		}

		echo '</div>';
	}

	/**
	 * Prints the paging arrows.
	 *
	 * @param bool $has_next Whether a next page exists.
	 */
	private function render_arrows( $has_next ) {
		$path = 'M14.6 5.4l1.7 1.7-4.95 4.95 4.95 4.95-1.7 1.65-6.6-6.6z';
		?>
		<div class="raven-smart-listing__arrows">
			<button type="button" class="raven-smart-listing__arrow raven-smart-listing__arrow--prev" data-dir="prev" aria-label="<?php esc_attr_e( 'Previous', 'jupiterx-core' ); ?>" disabled>
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo esc_attr( $path ); ?>" fill="currentColor"/></svg>
			</button>
			<button type="button" class="raven-smart-listing__arrow raven-smart-listing__arrow--next" data-dir="next" aria-label="<?php esc_attr_e( 'Next', 'jupiterx-core' ); ?>"<?php echo $has_next ? '' : ' disabled'; ?>>
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo esc_attr( $path ); ?>" fill="currentColor"/></svg>
			</button>
		</div>
		<?php
	}
}
