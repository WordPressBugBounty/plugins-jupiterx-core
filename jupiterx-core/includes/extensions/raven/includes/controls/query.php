<?php
/**
 * Adds query control. This control will fetch different type of data e.g post, author, term, taxonomy based on query param.
 *
 * @package JupiterX_Core\Raven
 * @since 1.9.4
 */

namespace JupiterX_Core\Raven\Controls;

use Elementor\Control_Select2;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Query extends Control_Select2 {

	const QUERY_SOURCE_POST = 'post';

	const QUERY_SOURCE_PAGE = 'page';

	const QUERY_SOURCE_AUTHOR = 'author';

	const QUERY_SOURCE_TAX = 'tax';

	const QUERY_SOURCE_TEMPLATE = 'template';

	const QUERY_MAX_RESULT = 15;

	public function get_type() {
		return 'raven_query';
	}

	/**
	 *  Control default settings.
	 *
	 * @since 1.9.4
	 *
	 * @return array
	 */
	protected function get_default_settings() {
		return array_merge( parent::get_default_settings(), [
			'query' => [
				'source' => 'post', // post, author, term, taxonomy.
				'control_query' => [], // Replace query object value from control.
				'default' => '',
			],
		] );
	}

	/**
	 * Get query results.
	 *
	 * @since 1.9.4
	 * @since 1.10.0 Supports autocomplete for terms and authors.
	 * @access public
	 *
	 * @param array $data Ajax params.
	 *
	 * @return array
	 */
	public static function query_autocomplete( $request ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return new \WP_Error( 'ControlQueryAutocomplete', 'Access denied' );
		}

		if ( empty( $request['source'] ) || empty( $request['query'] ) || ! is_array( $request['query'] ) ) {
			return new \WP_Error( 'ControlQueryAutocomplete', 'Empty or incomplete data' );
		}

		$request['query'] = self::sanitize_autocomplete_query( $request['source'], $request['query'] );

		add_filter( 'posts_search', [ self::class, 'search_by_title_only' ], 10, 2 );

		$results = [];

		switch ( $request['source'] ) {
			case self::QUERY_SOURCE_POST:
				$post_query = new \WP_Query( static::get_autocomplete_post_query( $request['query'] ) );

				foreach ( $post_query->posts as $post ) {
					$results[] = [
						'id'   => $post->ID,
						'text' => $post->post_title,
					];
				}
				break;
			case self::QUERY_SOURCE_PAGE:
				$request['query']['post_type'] = 'page';
				$request                       = self::get_default_woocommerce_pages( $request );

				if ( empty( $request['query'] ) ) {
					break;
				}

				$post_query = new \WP_Query( static::get_autocomplete_post_query( $request['query'] ) );

				foreach ( $post_query->posts as $post ) {
					$results[] = [
						'id'   => $post->ID,
						'text' => $post->post_title,
					];
				}
				break;
			case self::QUERY_SOURCE_AUTHOR:
				$author_query = new \WP_User_Query( static::get_autocomplete_author_query( $request['query'] ) );

				foreach ( $author_query->get_results() as $author ) {
					$results[] = [
						'id'   => $author->ID,
						'text' => $author->display_name,
					];
				}
				break;
			case self::QUERY_SOURCE_TAX:
				$tax_query = get_terms( static::get_autocomplete_tax_query( $request['query'] ) );

				foreach ( $tax_query as $term ) {
					$results[] = [
						'id'   => $term->term_id,
						'text' => static::get_term_name_with_parents( $term ),
					];
				}
				break;
			case self::QUERY_SOURCE_TEMPLATE:
				$templates = static::get_autocomplete_template_query( $request['query'] );

				foreach ( $templates as $template ) {
					$results[] = [
						'id'   => $template['template_id'],
						'text' => $template['title'],
					];
				}
				break;
		}

		return [
			'results' => $results,
		];
	}

	/**
	 * Keep only the query args the editor control legitimately sends.
	 *
	 * @since 4.62.1
	 *
	 * @param string $source Query source.
	 * @param array  $query  Query args from the request.
	 *
	 * @return array
	 */
	private static function sanitize_autocomplete_query( $source, $query ) {
		$allowed = [ 's', 'include', 'exclude' ];

		if ( in_array( $source, [ self::QUERY_SOURCE_POST, self::QUERY_SOURCE_PAGE ], true ) ) {
			$allowed = array_merge( $allowed, [ 'post_type', 'post_status', 'meta_query', 'model_name' ] );
		}

		if ( self::QUERY_SOURCE_TAX === $source ) {
			$allowed[] = 'taxonomy';
		}

		if ( self::QUERY_SOURCE_TEMPLATE === $source ) {
			$allowed[] = 'template_types';
		}

		$query = array_intersect_key( $query, array_flip( $allowed ) );

		if ( isset( $query['s'] ) ) {
			$query['s'] = is_scalar( $query['s'] ) ? sanitize_text_field( (string) $query['s'] ) : '';
		}

		foreach ( [ 'include', 'exclude' ] as $key ) {
			if ( isset( $query[ $key ] ) ) {
				$query[ $key ] = array_values( array_filter( array_map( 'absint', (array) $query[ $key ] ) ) );
			}
		}

		// Only the editor's template type filter is accepted as a meta query.
		if ( isset( $query['meta_query'] ) ) {
			$meta_query = [];

			foreach ( (array) $query['meta_query'] as $clause ) {
				if ( is_array( $clause ) && isset( $clause['key'], $clause['value'] ) && '_elementor_template_type' === $clause['key'] && is_scalar( $clause['value'] ) ) {
					$meta_query[] = [
						'key'   => '_elementor_template_type',
						'value' => sanitize_key( $clause['value'] ),
					];
				}
			}

			$query['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery
		}

		if ( isset( $query['post_type'] ) ) {
			$query['post_type'] = self::sanitize_autocomplete_post_type( $query['post_type'] );

			if ( empty( $query['post_type'] ) ) {
				$query['post_type'] = 'post';
			}
		}

		// Users who can't edit others' posts only search published content.
		$edit_others_cap = self::QUERY_SOURCE_PAGE === $source ? 'edit_others_pages' : 'edit_others_posts';

		if ( in_array( $source, [ self::QUERY_SOURCE_POST, self::QUERY_SOURCE_PAGE ], true ) && ! current_user_can( $edit_others_cap ) ) {
			$query['post_status'] = 'publish';
		}

		$woocommerce_pages = [
			'woocommerce_cart_page_id',
			'woocommerce_checkout_page_id',
			'woocommerce_myaccount_page_id',
			'woocommerce_terms_page_id',
			'woocommerce_shop_page_id',
		];

		if ( isset( $query['model_name'] ) && ! in_array( $query['model_name'], $woocommerce_pages, true ) ) {
			unset( $query['model_name'] );
		}

		return $query;
	}

	/**
	 * Keep only post types the editor controls offer: `any`, viewable post types and Elementor/popup templates.
	 *
	 * @since 4.62.1
	 *
	 * @param string|array $post_type Requested post type(s).
	 *
	 * @return string|array
	 */
	private static function sanitize_autocomplete_post_type( $post_type ) {
		$post_types = array_filter( (array) $post_type, function( $type ) {
			if ( ! is_string( $type ) ) {
				return false;
			}

			if ( 'any' === $type || in_array( $type, [ 'elementor_library', 'jupiterx-popups' ], true ) ) {
				return true;
			}

			$object = get_post_type_object( $type );

			return ! empty( $object ) && is_post_type_viewable( $object );
		} );

		if ( ! is_array( $post_type ) ) {
			return empty( $post_types ) ? '' : reset( $post_types );
		}

		return array_values( $post_types );
	}

	/**
	 * Get post query.
	 *
	 * @since 1.10.0
	 *
	 * @param array $query Query args.
	 *
	 * @return array
	 */
	public static function get_autocomplete_post_query( $query ) {
		$query = array_merge( [
			'posts_per_page' => self::QUERY_MAX_RESULT,
			'no_found_rows'  => true,
		], $query );
		if ( isset( $query['include'] ) && ! empty( $query['include'] ) ) {
			$query['post__in'] = $query['include'];
			unset( $query['include'] );
		}
		if ( isset( $query['exclude'] ) && ! empty( $query['exclude'] ) ) {
			$query['post__not_in'] = $query['exclude'];
			unset( $query['exclude'] );
		}

		// Filter query in search_by_title_only.
		$query['raven_query'] = true;

		return $query;
	}

	/**
	 * Get author query.
	 *
	 * @since 1.10.0
	 *
	 * @param array $query Query args.
	 *
	 * @return array
	 */
	public static function get_autocomplete_author_query( $query ) {
		$query = array_merge( [
			'number'         => self::QUERY_MAX_RESULT,
			'fields'         => [ 'ID', 'display_name' ],
			'search_columns' => [ 'user_login', 'user_nicename' ],
			'count_total'    => false,
			'capability'     => 'edit_posts',
		], $query );
		if ( ! empty( $query['s'] ) ) {
			$query['search'] = "*{$query['s']}*";
			unset( $query['s'] );
		}

		if ( version_compare( $GLOBALS['wp_version'], '5.9', '<' ) ) {
			$query['who'] = 'authors';

			if ( isset( $query['capability'] ) ) {
				unset( $query['capability'] );
			}
		}

		return $query;
	}

	/**
	 * Get Template query.
	 *
	 * @since 2.5.0
	 * @param array $query Query args.
	 * @return array
	 */
	public static function get_autocomplete_template_query( $query ) {
		// Load data for requested templated types.
		if ( empty( $query['template_types'] ) ) {
			$all_templates = \Elementor\Plugin::$instance->templates_manager->get_source( 'local' )->get_items();
		} else {
			$all_templates = \Elementor\Plugin::$instance->templates_manager->get_source( 'local' )->get_items( [ 'type' => $query['template_types'] ] );
		}

		// If request has "include" key, then it just wants to find the name of previously selected template to fill the select2.
		if ( ! empty( $query['include'] ) ) {
			$key = array_search( intval( $query['include'][0] ), array_column( $all_templates, 'template_id' ), true );

			if ( false !== $key ) {
				return [ $all_templates[ $key ] ];
			}

			return [];
		}

		// Otherwise, if request doesn't have "s" key, nothing is searched by user.
		if ( empty( $query['s'] ) ) {
			return [];
		}

		// Finally, list and return all the templates that math search string ("s").
		$result = [];
		foreach ( $all_templates as $key => $template ) {
			if ( false !== stristr( $template['title'], $query['s'] ) ) {
				$result[] = $template;
			}
		}

		return $result;
	}

	/**
	 * Get tax query.
	 *
	 * @since 1.10.0
	 *
	 * @param array $query Query args.
	 *
	 * @return array
	 */
	public static function get_autocomplete_tax_query( $query ) {
		$query = array_merge( [
			'number'     => self::QUERY_MAX_RESULT,
			'hide_empty' => false,
			'count'      => false,
			'pad_counts' => false,
		], $query );
		if ( ! empty( $query['s'] ) ) {
			$query['name__like'] = $query['s'];
			unset( $query['s'] );
		}
		return $query;
	}

	/**
	 * Search Posts by title only.
	 *
	 * @since 1.10.0
	 *
	 * @access public
	 *
	 * @param string $search Search clause.
	 * @param WP_Query $wp_query WP_Query instance.
	 * @return string
	 */
	public static function search_by_title_only( $search, $wp_query ) {
		global $wpdb;

		if ( empty( $search ) ) {
			return $search;
		}

		$q = $wp_query->query_vars;

		if ( empty( $q['raven_query'] ) ) {
			return $search;
		}

		$n         = ! empty( $q['exact'] ) ? '' : '%';
		$search    = '';
		$searchand = '';

		foreach ( (array) $q['search_terms'] as $term ) {
			$term = esc_sql( $wpdb->esc_like( $term ) );

			$search .= "{$searchand}($wpdb->posts.post_title LIKE '{$n}{$term}{$n}')";

			$searchand = ' AND ';
		}

		if ( ! empty( $search ) ) {
			$search = " AND ({$search}) ";

			if ( ! is_user_logged_in() ) {
				$search .= " AND ($wpdb->posts.post_password = '') ";
			}
		}

		return $search;
	}

	/**
	 * Get term name with parents.
	 *
	 * @since 1.9.5
	 *
	 * @param \WP_Term $term
	 * @param int $max
	 *
	 * @return string
	 */
	private static function get_term_name_with_parents( \WP_Term $term, $max = 3 ) {
		if ( 0 === $term->parent ) {
			return $term->name;
		}

		$separator = is_rtl() ? ' < ' : ' > ';
		$test_term = $term;

		$names = [];

		while ( $test_term->parent > 0 ) {
			$test_term = get_term( $test_term->parent );

			if ( ! $test_term ) {
				break;
			}

			$names[] = $test_term->name;
		}

		$names = array_reverse( $names );

		if ( count( $names ) < ( $max ) ) {
			return implode( $separator, $names ) . $separator . $term->name;
		}

		$name_string = '';

		for ( $i = 0; $i < ( $max - 1 ); $i++ ) {
			$name_string .= $names[ $i ] . $separator;
		}

		return $name_string . '...' . $separator . $term->name;
	}

	/**
	 * Force query to get default WooCommerce pages ID for the cases client changes options through WooCommerce options page.
	 *
	 * @param array $request ajax request.
	 * @since 3.3.0
	 */
	private static function get_default_woocommerce_pages( $request ) {
		if ( ! array_key_exists( 'model_name', $request['query'] ) ) {
			return $request;
		}

		$woocommerce_page_option_name = $request['query']['model_name'];

		if ( empty( $woocommerce_page_option_name ) ) {
			return $request;
		}

		$id = get_option( $woocommerce_page_option_name );

		if ( ! is_numeric( $id ) && $id < 1 ) {
			$request['query'] = [];
			return $request;
		}

		$request['query']['p'] = $id;

		return $request;
	}
}
