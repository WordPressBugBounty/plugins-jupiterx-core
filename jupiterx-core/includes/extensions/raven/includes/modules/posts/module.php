<?php
namespace JupiterX_Core\Raven\Modules\Posts;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Utils;
use JupiterX_Core\Raven\Base\Module_Base;
use JupiterX_Core\Raven\Modules\Posts\Post;
use JupiterX_Core\Raven\Modules\Posts\Carousel;

class Module extends Module_Base {

	public $actions = [];

	public function __construct() {
		parent::__construct();

		add_action( 'pre_get_posts', [ $this, 'fix_query_offset' ], 1 );
		add_filter( 'found_posts', [ $this, 'fix_query_found_posts' ], 1, 2 );

		add_action( 'wp_ajax_raven_get_render_posts', [ $this, 'ajax_get_render_posts' ] );
		add_action( 'wp_ajax_nopriv_raven_get_render_posts', [ $this, 'ajax_get_render_posts' ] );

		// For posts element.
		$this->add_action( 'post_classic_post', new Post\Actions\Post_Classic() );
		$this->add_action( 'post_cover_post', new Post\Actions\Post_Cover() );

		// For carousel element.
		$this->add_action( 'carousel_classic_post', new Carousel\Actions\Post_Classic() );
		$this->add_action( 'carousel_cover_post', new Carousel\Actions\Post_Cover() );
	}

	public function get_widgets() {
		return [ 'posts', 'posts-carousel' ];
	}

	public function add_action( $action_id, $instance ) {
		if ( ! isset( $this->actions[ $action_id ] ) ) {
			$this->actions[ $action_id ] = $instance;
		}
	}

	public function get_actions( $action_id ) {
		if ( isset( $this->actions[ $action_id ] ) ) {
			return $this->actions[ $action_id ];
		}

		return $this->actions;
	}

	public function ajax_get_render_posts() {
		$post_id       = filter_input( INPUT_POST, 'post_id' );
		$model_id      = filter_input( INPUT_POST, 'model_id' );
		$paged         = filter_input( INPUT_POST, 'paged' );
		$category      = filter_input( INPUT_POST, 'category' );
		$archive_query = filter_input( INPUT_POST, 'archive_query' );
		$lang          = $this->get_ajax_language();

		$this->maybe_switch_wpml_language( $lang );

		if ( false !== $archive_query ) {
			$archive_query          = $archive_query ? self::sanitize_archive_query( json_decode( $archive_query, true ) ) : [];
			$archive_query['paged'] = absint( $paged );
		}

		if ( empty( $post_id ) ) {
			wp_send_json_error( new \WP_Error( 'no_post_id', 'No post_id defined.' ) );
		}

		if ( empty( $model_id ) ) {
			wp_send_json_error( new \WP_Error( 'no_model_id', 'No model_id defined.' ) );
		}

		$elementor = \Elementor\Plugin::$instance;

		$document = Utils::can_render_post( $post_id ) ? $elementor->documents->get( absint( $post_id ) ) : null;

		if ( empty( $document ) ) {
			wp_send_json_error();
		}

		$meta = $document->get_elements_data();

		$posts_data = Utils::find_element_recursive( $meta, $model_id );

		if ( ! empty( $paged ) ) {
			$posts_data['settings']['paged'] = intval( $paged );
		}

		if ( ! empty( $category ) ) {
			$posts_data['settings']['category'] = intval( $category );
		}

		$widget = $elementor->elements_manager->create_element_instance( $posts_data );

		if ( ! $widget ) {
			wp_send_json_error();
		}

		$archive_query['post_status'] = 'publish';

		$queried_posts = $widget->ajax_get_queried_posts( $archive_query );

		wp_send_json_success( $queried_posts );
	}

	/**
	 * Sanitize the archive query sent back by the browser for archive templates.
	 *
	 * The client echoes the archive's own query vars, so only public query vars (plus a few
	 * pagination/taxonomy keys) are kept, post types must be viewable and page size is bounded.
	 *
	 * @param mixed $query Decoded archive query.
	 *
	 * @return array
	 */
	public static function sanitize_archive_query( $query ) {
		global $wp;

		if ( ! is_array( $query ) ) {
			return [];
		}

		$public_vars = ( $wp instanceof \WP ) ? apply_filters( 'query_vars', $wp->public_query_vars ) : []; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		$allowed     = array_merge( $public_vars, [ 'paged', 'posts_per_page', 'ignore_sticky_posts', 'tax_query' ] );
		$query       = array_intersect_key( $query, array_flip( $allowed ) );

		if ( isset( $query['post_type'] ) ) {
			$post_types = [];

			foreach ( (array) $query['post_type'] as $post_type ) {
				// 'any' would also match non-public post types that are not excluded from search.
				if ( 'any' === $post_type ) {
					$post_types = array_merge( $post_types, array_values( array_filter( get_post_types( [ 'exclude_from_search' => false ] ), 'is_post_type_viewable' ) ) );
					continue;
				}

				if ( is_string( $post_type ) && is_post_type_viewable( $post_type ) ) {
					$post_types[] = $post_type;
				}
			}

			$post_types = array_values( array_unique( $post_types ) );

			// An empty string lets WP_Query pick the default (or the taxonomy's object types), as on the archive itself.
			$query['post_type'] = '';

			if ( ! empty( $post_types ) ) {
				$query['post_type'] = 1 === count( $post_types ) ? $post_types[0] : $post_types;
			}
		}

		if ( isset( $query['tax_query'] ) ) {
			$query['tax_query'] = self::sanitize_archive_tax_query( $query['tax_query'] );
		}

		$posts_per_page          = isset( $query['posts_per_page'] ) ? intval( $query['posts_per_page'] ) : 0;
		$query['posts_per_page'] = ( $posts_per_page < 1 || $posts_per_page > 500 ) ? absint( get_option( 'posts_per_page' ) ) : $posts_per_page;
		$query['post_status']    = 'publish';

		return $query;
	}

	/**
	 * Keep only tax_query clauses on public taxonomies (and WooCommerce product visibility).
	 *
	 * @param mixed $tax_query Tax query.
	 * @param int   $depth     Nesting depth.
	 *
	 * @return array
	 */
	private static function sanitize_archive_tax_query( $tax_query, $depth = 0 ) {
		if ( ! is_array( $tax_query ) || $depth > 2 ) {
			return [];
		}

		$sanitized = [];

		foreach ( $tax_query as $key => $clause ) {
			if ( 'relation' === $key ) {
				$sanitized['relation'] = 'OR' === strtoupper( (string) $clause ) ? 'OR' : 'AND';
				continue;
			}

			if ( ! is_array( $clause ) ) {
				continue;
			}

			if ( isset( $clause['taxonomy'] ) ) {
				if (
					! is_string( $clause['taxonomy'] ) ||
					! taxonomy_exists( $clause['taxonomy'] ) ||
					( 'product_visibility' !== $clause['taxonomy'] && ! is_taxonomy_viewable( $clause['taxonomy'] ) )
				) {
					continue;
				}

				$sanitized[] = array_intersect_key( $clause, array_flip( [ 'taxonomy', 'field', 'terms', 'operator', 'include_children' ] ) );
				continue;
			}

			$nested = self::sanitize_archive_tax_query( $clause, $depth + 1 );

			if ( ! empty( $nested ) ) {
				$sanitized[] = $nested;
			}
		}

		return $sanitized;
	}

	private function get_ajax_language() {
		if ( empty( $_POST['lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return '';
		}

		return sanitize_key( wp_unslash( $_POST['lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	private function maybe_switch_wpml_language( $lang ) {
		if ( empty( $lang ) || ! class_exists( 'SitePress' ) ) {
			return;
		}

		if ( ! apply_filters( 'wpml_language_is_active', null, $lang ) ) {
			return;
		}

		do_action( 'wpml_switch_language', $lang );
		$this->maybe_switch_wp_locale( $lang );
	}

	private function maybe_switch_wp_locale( $lang ) {
		$languages = apply_filters( 'wpml_active_languages', null, 'skip_missing=0' );
		$locale    = '';

		if ( ! empty( $languages[ $lang ]['default_locale'] ) ) {
			$locale = $languages[ $lang ]['default_locale'];
		}

		if ( empty( $locale ) ) {
			global $sitepress;

			if ( is_object( $sitepress ) && method_exists( $sitepress, 'get_locale' ) ) {
				$locale = $sitepress->get_locale( $lang );
			}
		}

		if ( empty( $locale ) ) {
			return;
		}

		switch_to_locale( $locale );
	}

	public function fix_query_offset( &$query ) {
		if ( ! empty( $query->query_vars['offset_proper'] ) ) {
			if ( $query->is_paged ) {
				$query->set( 'offset', $query->query_vars['offset_proper'] + ( ( $query->query_vars['paged'] - 1 ) * $query->query_vars['posts_per_page'] ) );
				return;
			}

			$query->set( 'offset', $query->query_vars['offset_proper'] );
		}
	}

	public function fix_query_found_posts( $found_posts, $query ) {
		$offset_proper = $query->get( 'fix_pagination_offset' );

		if ( $offset_proper ) {
			$found_posts -= $offset_proper;
		}

		return $found_posts;
	}

	public static function get_post_types() {
		$post_types = get_post_types( [ 'show_in_nav_menus' => true ], 'objects' );

		foreach ( $post_types as $post_type ) {
			if ( 'product' === $post_type->name ) {
				$items[ $post_type->name ] = 'Products (Deprecated)';
				continue;
			}

			$items[ $post_type->name ] = $post_type->labels->name;
		}

		return $items;
	}
}
