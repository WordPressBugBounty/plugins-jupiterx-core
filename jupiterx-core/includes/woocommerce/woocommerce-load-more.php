<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * This file is responsible for Woocommerce Paginagion/Load More
 *
 * @package JupiterX_Core\Woocommerce
 *
 * @since 1.9.0
 */

/**
 * Add Load More Button.
 *
 * @since 1.9.0
 *
 * @SuppressWarnings(PHPMD.ElseExpression)
 *
 * @return void
 */
function jupiterx_add_load_more() {
	if ( class_exists( 'WC_Query' ) && method_exists( 'WC_Query', 'product_query' ) && function_exists( 'wc_get_loop_prop' ) ) {
		$total    = wc_get_loop_prop( 'total' );
		$per_page = wc_get_loop_prop( 'per_page' );
		$paged    = wc_get_loop_prop( 'current_page' );
		$first    = ( $per_page * $paged ) - $per_page + 1;
		$last     = min( $total, $per_page * $paged );
	} else {
		global $wp_query;

		$paged    = max( 1, $wp_query->get( 'paged' ) );
		$per_page = $wp_query->get( 'posts_per_page' );
		$total    = $wp_query->found_posts;
		$first    = ( $per_page * $paged ) - $per_page + 1;
		$last     = min( $total, $wp_query->get( 'posts_per_page' ) * $paged );
	}

	if ( $paged && $last < $total ) {
		echo '<div class="jupiterx-wc-loadmore-wrapper"><a class="button btn-info jupiterx-wc-load-more">' . esc_html__( 'Load More', 'jupiterx-core' ) . '</a></div>';
	}
}


/**
 * Add Load More Button and enqueue required script.
 *
 * @since 1.9.0
 *
 * @return void
 */
function jupiterx_wc_load_more() {

	global $wp_query;
	wp_register_script( 'jupiterx-wc-loadmore', plugins_url( 'wc-load-more.js', __FILE__ ), [ 'jquery' ], jupiterx_core()->version(), true );
	wp_localize_script( 'jupiterx-wc-loadmore', 'jupiterx_wc_loadmore_params', [
		'ajaxurl'              => admin_url( 'admin-ajax.php' ),
		'action'               => 'jupiterx_loadmore_ajax_handler',
		'posts'                => wp_json_encode( $wp_query->query_vars ),
		'current_page'         => get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1,
		'security'             => wp_create_nonce( 'jupiterx_core_woo_load_more' ),
		'max_page'             => $wp_query->max_num_pages,
		'i18n'                 => [
			'btn_text'         => __( 'Load More', 'jupiterx-core' ),
			'btn_text_loading' => __( 'Loading', 'jupiterx-core' ),
		],
	] );

	wp_enqueue_script( 'jupiterx-wc-loadmore' );
}

/**
 * Add ajax handler for the Load More Button.
 *
 * @since 1.9.0
 *
 * @return void
 */
function jupiterx_wc_loadmore_ajax_handler() {
	$query               = sanitize_text_field( $_POST['query'] ); // phpcs:ignore WordPress.Security
	$page                = sanitize_text_field( $_POST['page'] ); // phpcs:ignore WordPress.Security
	$args                = jupiterx_wc_loadmore_sanitize_query( json_decode( stripslashes( $query ), true ) );
	$order_by            = filter_input( INPUT_POST, 'orderby', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
	$args['paged']       = intval( $page ) + 1; // phpcs:ignore WordPress.Security
	$args['post_status'] = 'publish';
	$args['post_type']   = 'product';

	if ( ! check_ajax_referer( 'jupiterx_core_woo_load_more', 'security' ) ) {
		wp_send_json_error( [ 'message' => __( 'Nonce can\'t be verified', 'jupiterx-core' ) ] );
		wp_die();
	}

	if ( $order_by && in_array( $order_by, [ 'price', 'price-desc', 'rating', 'popularity' ], true ) ) {
		$args['orderby'] = [
			'meta_value_num' => 'desc',
			'ID' => 'desc',
		];
	}

	// phpcs:disable
	switch ( $order_by ) {
		case 'price':
			$args['orderby']['meta_value_num'] = 'asc';
			$args['meta_key']                  = '_price';
			break;
		case 'price-desc':
			$args['meta_key'] = '_price';
			break;
		case 'rating':
			$args['meta_key'] = '_wc_average_rating';
			break;
		case 'popularity':
			$args['meta_key'] = 'total_sales';
			break;
	}
	// phpcs:enable

	query_posts( $args ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts

	wc_setup_loop();

	$data = [
		'products'     => [],
		'result_count' => '',
	];

	$total    = wc_get_loop_prop( 'total' );
	$per_page = wc_get_loop_prop( 'per_page' );
	$current  = wc_get_loop_prop( 'current_page' );
	$last     = min( $total, $per_page * $current );

	/* translators: 1: first result 2: last result 3: total results */
	$data['result_count'] = sprintf( _nx( 'Showing %1$d&ndash;%2$d of %3$d result', 'Showing %1$d&ndash;%2$d of %3$d results', $total, 'with first and last result', 'jupiterx-core' ), 1, $last, $total );

	while ( have_posts() ) :
		the_post();

		ob_start();

		wc_get_template_part( 'content', 'product' );

		$data['products'][] = ob_get_clean();

	endwhile;

	woocommerce_reset_loop();

	wp_send_json_success( $data );
}

/**
 * Sanitize the shop archive query vars echoed back by the Load More button.
 *
 * Keeps public query vars (product taxonomies, search, ordering), the archive tax_query (product
 * visibility) and pagination; drops everything else such as meta_query or post__in.
 *
 * @since 4.62.1
 *
 * @param mixed $query Decoded query vars.
 *
 * @return array
 */
function jupiterx_wc_loadmore_sanitize_query( $query ) {
	global $wp;

	if ( ! is_array( $query ) ) {
		return [];
	}

	$public_vars = ( $wp instanceof WP ) ? apply_filters( 'query_vars', $wp->public_query_vars ) : []; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	$allowed     = array_merge( $public_vars, [ 'posts_per_page', 'wc_query', 'tax_query' ] );
	$query       = array_intersect_key( $query, array_flip( $allowed ) );

	if ( isset( $query['tax_query'] ) ) {
		$tax_query = [];

		foreach ( (array) $query['tax_query'] as $key => $clause ) {
			if ( 'relation' === $key ) {
				$tax_query['relation'] = 'OR' === strtoupper( (string) $clause ) ? 'OR' : 'AND';
				continue;
			}

			if ( is_array( $clause ) && isset( $clause['taxonomy'] ) && is_string( $clause['taxonomy'] ) && taxonomy_exists( $clause['taxonomy'] ) && ( 'product_visibility' === $clause['taxonomy'] || is_taxonomy_viewable( $clause['taxonomy'] ) ) ) {
				$tax_query[] = array_intersect_key( $clause, array_flip( [ 'taxonomy', 'field', 'terms', 'operator', 'include_children' ] ) );
			}
		}

		$query['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	$posts_per_page          = isset( $query['posts_per_page'] ) ? intval( $query['posts_per_page'] ) : 0;
	$shop_per_page           = function_exists( 'wc_get_default_products_per_row' ) ? wc_get_default_products_per_row() * wc_get_default_product_rows_per_page() : 0;
	$max_per_page            = max( 100, absint( apply_filters( 'loop_shop_per_page', $shop_per_page ) ) );
	$query['posts_per_page'] = ( $posts_per_page < 1 || $posts_per_page > $max_per_page ) ? absint( get_option( 'posts_per_page' ) ) : $posts_per_page;

	return $query;
}

add_action( 'wp_ajax_jupiterx_loadmore_ajax_handler', 'jupiterx_wc_loadmore_ajax_handler' );
add_action( 'wp_ajax_nopriv_jupiterx_loadmore_ajax_handler', 'jupiterx_wc_loadmore_ajax_handler' );
