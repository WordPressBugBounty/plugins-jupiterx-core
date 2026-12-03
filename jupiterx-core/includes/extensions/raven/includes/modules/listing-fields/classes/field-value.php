<?php
/**
 * Reads and formats custom field values for Jupiter X Listings.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Fields\Classes;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Modules\Loop_Grid\Widgets\Loop_Grid;
use JupiterX_Core\Raven\Utils;

/**
 * Field resolver: ACF field object when there is one, plain post or term meta otherwise.
 *
 * Works the same with ACF, ACF Pro and Secure Custom Fields, and with values saved by
 * other plugins (JetEngine checkbox maps and repeater arrays are read as-is).
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Field_Value {

	/**
	 * Most repeater rows read from one field.
	 */
	const MAX_ROWS = 500;

	/**
	 * Stored meta values that mean "no value" when picking an editor preview object.
	 */
	const EMPTY_META_VALUES = [ '', 'a:0:{}' ];

	/**
	 * WooCommerce keys that are protected meta but public product data (products only).
	 */
	const PUBLIC_PROTECTED_KEYS = [
		'_price',
		'_regular_price',
		'_sale_price',
		'_sku',
		'_stock',
		'_stock_status',
		'_weight',
		'_length',
		'_width',
		'_height',
		'_wc_average_rating',
		'_wc_review_count',
	];

	/**
	 * Object the field belongs to: the current post, or the current term in a term loop or archive.
	 *
	 * @param string $source post or term.
	 * @param string $field  Field name; in the editor it picks a preview term when there is no current term.
	 * @return array{type: string, id: int}
	 */
	public static function get_context( $source = 'post', $field = '' ) {
		if ( 'term' === $source ) {
			$term = class_exists( Loop_Grid::class ) ? Loop_Grid::get_current_loop_term() : null;

			if ( ! $term instanceof \WP_Term ) {
				$queried = get_queried_object();
				$term    = $queried instanceof \WP_Term ? $queried : null;
			}

			if ( ! $term instanceof \WP_Term ) {
				$term = self::get_preview_term( $field );
			}

			return [
				'type' => 'term',
				'id'   => $term ? (int) $term->term_id : 0,
			];
		}

		$post_id = (int) get_the_ID();

		$preview_id = self::is_loop_item_template( $post_id ) ? self::get_preview_post_id( $field ) : 0;

		if ( $preview_id ) {
			$post_id = $preview_id;
		}

		return [
			'type' => 'post',
			'id'   => $post_id,
		];
	}

	/**
	 * Whether the editor is showing a Loop Item template itself, which has no fields of its own.
	 *
	 * @param int $post_id Current post ID.
	 * @return bool
	 */
	private static function is_loop_item_template( $post_id ) {
		return $post_id
			&& self::is_editor_preview()
			&& 'jupiterx-loop-item' === get_post_meta( $post_id, '_elementor_template_type', true );
	}

	/**
	 * Post to preview a "Current post" field with in a Loop Item template in the editor:
	 * the latest published post that has a value for the field.
	 *
	 * @param string $field Field name.
	 * @return int Post ID, or 0.
	 */
	private static function get_preview_post_id( $field ) {
		static $posts = [];

		$field = (string) $field;

		if ( '' === $field ) {
			return 0;
		}

		if ( ! array_key_exists( $field, $posts ) ) {
			$found = get_posts(
				[
					'post_type'        => 'any',
					'post_status'      => 'publish',
					'posts_per_page'   => 1,
					'fields'           => 'ids',
					'suppress_filters' => false,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One post, editor preview only.
					'meta_query'       => [
						[
							'key'     => $field,
							'value'   => self::EMPTY_META_VALUES,
							'compare' => 'NOT IN',
						],
					],
				]
			);

			$posts[ $field ] = empty( $found ) ? 0 : (int) $found[0];
		}

		return $posts[ $field ];
	}

	/**
	 * Term to preview a "Current term" field with in the Elementor editor, where a Loop Item
	 * template (or an archive template without Preview Settings) has no term: the first term
	 * that has a value for the field. Front-end requests never use it.
	 *
	 * @param string $field Field name.
	 * @return \WP_Term|null
	 */
	private static function get_preview_term( $field ) {
		static $terms = [];

		$field = (string) $field;

		if ( '' === $field || ! self::is_editor_preview() ) {
			return null;
		}

		if ( ! array_key_exists( $field, $terms ) ) {
			$found = get_terms(
				[
					'hide_empty' => false,
					'number'     => 1,
					'orderby'    => 'term_id',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One term, editor preview only.
					'meta_query' => [
						[
							'key'     => $field,
							'value'   => self::EMPTY_META_VALUES,
							'compare' => 'NOT IN',
						],
					],
				]
			);

			$terms[ $field ] = ! is_wp_error( $found ) && ! empty( $found ) ? reset( $found ) : null;
		}

		return $terms[ $field ];
	}

	/**
	 * Whether this request renders the Elementor editor or its preview.
	 *
	 * @return bool
	 */
	private static function is_editor_preview() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}

		$plugin = \Elementor\Plugin::$instance;

		if ( $plugin->editor->is_edit_mode() || $plugin->preview->is_preview_mode() ) {
			return true;
		}

		// The editor renders dynamic tags through elementor_ajax "render_tags", which is not edit mode.
		$ajax   = wp_doing_ajax() && isset( $plugin->common ) ? $plugin->common->get_component( 'ajax' ) : null;
		$action = $ajax ? $ajax->get_current_action_data() : false;

		return ! empty( $action['action'] ) && 'render_tags' === $action['action'];
	}

	/**
	 * Whether the current visitor may see a meta key.
	 *
	 * @param string $key     Meta key.
	 * @param array  $context Context.
	 * @return bool
	 */
	public static function can_read( $key, array $context ) {
		if ( ! is_protected_meta( $key, $context['type'] ) ) {
			return true;
		}

		if ( 'post' !== $context['type'] ) {
			return current_user_can( 'manage_categories' );
		}

		$is_public = in_array( $key, self::PUBLIC_PROTECTED_KEYS, true ) &&
			in_array( get_post_type( $context['id'] ), [ 'product', 'product_variation' ], true );

		return $is_public ?
			Utils::can_render_post( $context['id'] ) :
			current_user_can( 'edit_post', $context['id'] );
	}

	/**
	 * Raw stored value.
	 *
	 * @param string $key     Field name or meta key.
	 * @param array  $context Context.
	 * @return mixed
	 */
	public static function get_raw( $key, array $context ) {
		if ( empty( $context['id'] ) || '' === $key || ! self::can_read( $key, $context ) ) {
			return '';
		}

		return 'term' === $context['type'] ?
			get_term_meta( $context['id'], $key, true ) :
			get_post_meta( $context['id'], $key, true );
	}

	/**
	 * ACF field definition for a field name, if ACF knows it.
	 *
	 * @param string $key     Field name.
	 * @param array  $context Context.
	 * @return array|null
	 */
	public static function get_acf_field( $key, array $context ) {
		if ( ! function_exists( 'get_field_object' ) || empty( $context['id'] ) ) {
			return null;
		}

		$selector = 'term' === $context['type'] ? 'term_' . $context['id'] : $context['id'];
		$field    = get_field_object( $key, $selector, false, false );

		// Values saved without ACF's field reference (imports, migrations): look the name up.
		if ( ! is_array( $field ) && function_exists( 'acf_get_field' ) ) {
			$field = acf_get_field( $key );
		}

		return is_array( $field ) ? $field : null;
	}

	/**
	 * Values of a multi-value field as a list.
	 *
	 * Accepts arrays, serialized arrays, JetEngine checkbox maps (value => "true"/"false")
	 * and comma-separated text.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function to_list( $value ) {
		$value = maybe_unserialize( $value );

		if ( is_array( $value ) ) {
			$is_map = ! empty( $value ) && count( array_filter( $value, [ __CLASS__, 'is_bool_string' ] ) ) === count( $value );

			if ( $is_map ) {
				return array_map( 'strval', array_keys( array_filter( $value, [ __CLASS__, 'is_true_string' ] ) ) );
			}

			return array_values( array_map( 'strval', array_filter( $value, 'is_scalar' ) ) );
		}

		if ( '' === (string) $value ) {
			return [];
		}

		return [ (string) $value ];
	}

	/**
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_bool_string( $value ) {
		return in_array( $value, [ 'true', 'false', true, false ], true );
	}

	/**
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_true_string( $value ) {
		return true === $value || 'true' === $value;
	}

	/**
	 * Map values to their ACF choice labels.
	 *
	 * @param string[]   $values Values.
	 * @param array|null $field  ACF field.
	 * @return string[]
	 */
	public static function to_labels( array $values, $field ) {
		if ( empty( $field['choices'] ) || ! is_array( $field['choices'] ) ) {
			return $values;
		}

		return array_map(
			function ( $value ) use ( $field ) {
				return isset( $field['choices'][ $value ] ) ? (string) $field['choices'][ $value ] : $value;
			},
			$values
		);
	}

	/**
	 * IDs of posts a field points to: a relationship or post object field, or a meta key
	 * saved once per related post (JetEngine's legacy relations).
	 *
	 * @param string $key     Field name or meta key.
	 * @param array  $context Context.
	 * @return int[]
	 */
	public static function get_post_ids( $key, array $context ) {
		if ( empty( $context['id'] ) || '' === $key || ! self::can_read( $key, $context ) ) {
			return [];
		}

		$rows = 'term' === $context['type'] ? get_term_meta( $context['id'], $key, false ) : get_post_meta( $context['id'], $key, false );
		$ids  = [];

		foreach ( (array) $rows as $row ) {
			$row = maybe_unserialize( $row );

			foreach ( is_array( $row ) ? $row : explode( ',', (string) $row ) as $id ) {
				$id = is_array( $id ) && isset( $id['ID'] ) ? $id['ID'] : $id;

				if ( is_numeric( $id ) && (int) $id > 0 ) {
					$ids[] = (int) $id;
				}
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Titles of related posts, linked or not.
	 *
	 * Only publicly viewable posts are shown, and only of the post types the ACF field allows.
	 *
	 * @param string $key     Field name or meta key.
	 * @param array  $args    delimiter, posts_linked (yes|''), posts_limit.
	 * @param array  $context Context.
	 * @return string HTML.
	 */
	public static function get_post_titles( $key, array $args, array $context ) {
		$ids   = self::get_post_ids( $key, $context );
		$limit = ! empty( $args['posts_limit'] ) ? absint( $args['posts_limit'] ) : 0;
		$items = [];

		if ( empty( $ids ) ) {
			return '';
		}

		$post_types = self::get_relation_post_types( $key, $context );

		// One query for all related posts instead of one per post.
		_prime_post_caches( $ids, true, false );

		foreach ( $ids as $id ) {
			$post = get_post( $id );

			if ( ! self::is_public_post( $post, $post_types ) ) {
				continue;
			}

			$title = esc_html( get_the_title( $post ) );

			$items[] = ! empty( $args['posts_linked'] ) ? '<a href="' . esc_url( get_permalink( $post ) ) . '">' . $title . '</a>' : $title;

			if ( $limit && count( $items ) >= $limit ) {
				break;
			}
		}

		return implode( isset( $args['delimiter'] ) ? esc_html( $args['delimiter'] ) : ', ', $items );
	}

	/**
	 * Post types an ACF relationship, post object or page link field is limited to.
	 *
	 * @param string $key     Field name.
	 * @param array  $context Context.
	 * @return string[] Empty when any post type is allowed.
	 */
	public static function get_relation_post_types( $key, array $context ) {
		$field = self::get_acf_field( $key, $context );

		if ( empty( $field['type'] ) || ! in_array( $field['type'], [ 'relationship', 'post_object', 'page_link' ], true ) ) {
			return [];
		}

		return empty( $field['post_type'] ) ? [] : array_values( array_filter( (array) $field['post_type'], 'is_string' ) );
	}

	/**
	 * Post types never shown as related posts, whatever the field allows.
	 *
	 * @return string[]
	 */
	public static function get_unlisted_post_types() {
		$post_types = [
			'attachment',
			'elementor_library',
			'elementor_snippet',
			'elementor_font',
			'elementor_icons',
			'e-floating-buttons',
			'jupiterx-popups',
			'jupiterx-codes',
			'jupiterx-fonts',
			'jupiterx-icons',
			'jet-engine',
			'jet-popup',
			'wp_block',
			'wp_template',
			'wp_template_part',
			'wp_navigation',
		];

		/**
		 * Filters the post types never shown as related posts by the Listing Field tag.
		 *
		 * @since NEXT
		 *
		 * @param string[] $post_types Post type names.
		 */
		return (array) apply_filters( 'jupiterx_listing_field_unlisted_post_types', $post_types );
	}

	/**
	 * Whether a related post may be shown to every visitor.
	 *
	 * @param \WP_Post|null $post       Post.
	 * @param string[]      $post_types Allowed post types; empty for any.
	 * @return bool
	 */
	public static function is_public_post( $post, array $post_types ) {
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		if ( ! empty( $post_types ) && ! in_array( $post->post_type, $post_types, true ) ) {
			return false;
		}

		// Registered as public but not pages to browse (templates, popups, media).
		if ( in_array( $post->post_type, self::get_unlisted_post_types(), true ) ) {
			return false;
		}

		if ( function_exists( 'is_post_publicly_viewable' ) ) {
			return is_post_publicly_viewable( $post );
		}

		return 'publish' === $post->post_status && is_post_type_viewable( $post->post_type );
	}

	/**
	 * Formatted text of a field.
	 *
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 *
	 * @param string $key     Field name.
	 * @param array  $args    format (auto, text, date, number, labels), date_format, decimals,
	 *                        decimal_separator, thousands_separator, delimiter.
	 * @param array  $context Context.
	 * @return string
	 */
	public static function get_formatted( $key, array $args, array $context ) {
		$format = ! empty( $args['format'] ) ? $args['format'] : 'auto';

		if ( 'posts' === $format ) {
			return self::get_post_titles( $key, $args, $context );
		}

		$raw = self::get_raw( $key, $context );

		if ( '' === $raw || null === $raw || false === $raw ) {
			return '';
		}

		$delimiter = isset( $args['delimiter'] ) ? (string) $args['delimiter'] : ', ';
		$field     = self::get_acf_field( $key, $context );
		$value     = maybe_unserialize( $raw );

		if ( is_array( $value ) || in_array( $format, [ 'labels', 'auto' ], true ) && ! empty( $field['choices'] ) ) {
			$values = self::to_list( $value );

			if ( 'text' !== $format ) {
				$values = self::to_labels( $values, $field );
			}

			return implode( $delimiter, $values );
		}

		if ( 'date' === $format ) {
			return self::format_date( $value, ! empty( $args['date_format'] ) ? $args['date_format'] : get_option( 'date_format' ) );
		}

		if ( 'number' === $format ) {
			return self::format_number( $value, $args );
		}

		return (string) $value;
	}

	/**
	 * Format a stored date: timestamp, Ymd (ACF date picker) or any strtotime() text.
	 *
	 * @param mixed  $value  Stored value.
	 * @param string $format PHP date format.
	 * @return string
	 */
	public static function format_date( $value, $format ) {
		$value = trim( (string) $value );

		if ( preg_match( '/^\d{8}$/', $value ) ) {
			$timestamp = strtotime( substr( $value, 0, 4 ) . '-' . substr( $value, 4, 2 ) . '-' . substr( $value, 6, 2 ) );
		} elseif ( preg_match( '/^-?\d{9,11}$/', $value ) ) {
			$timestamp = (int) $value;
		} else {
			$timestamp = strtotime( $value );
		}

		if ( false === $timestamp ) {
			return $value;
		}

		return wp_date( $format, $timestamp, new \DateTimeZone( 'UTC' ) );
	}

	/**
	 * Format a number; text that is not numeric is returned unchanged.
	 *
	 * @param mixed $value Stored value.
	 * @param array $args  decimals, decimal_separator, thousands_separator.
	 * @return string
	 */
	public static function format_number( $value, array $args ) {
		if ( ! is_numeric( $value ) ) {
			return (string) $value;
		}

		return number_format(
			(float) $value,
			isset( $args['decimals'] ) ? absint( $args['decimals'] ) : 0,
			isset( $args['decimal_separator'] ) ? (string) $args['decimal_separator'] : '.',
			isset( $args['thousands_separator'] ) ? (string) $args['thousands_separator'] : ','
		);
	}

	/**
	 * Sub-field values saved as {field}_{row}_{sub field}, keyed by row.
	 *
	 * @param string $key     Field name.
	 * @param array  $context Context.
	 * @param int    $count   Rows to read.
	 * @return array<int, array<string, mixed>>
	 */
	private static function get_row_meta( $key, array $context, $count ) {
		$meta   = 'term' === $context['type'] ? get_term_meta( $context['id'] ) : get_post_meta( $context['id'] );
		$found  = [];
		$prefix = '/^' . preg_quote( $key, '/' ) . '_(\d+)_(.+)$/';

		foreach ( (array) $meta as $meta_key => $values ) {
			if ( ! preg_match( $prefix, $meta_key, $matches ) || (int) $matches[1] >= $count ) {
				continue;
			}

			$found[ (int) $matches[1] ][ $matches[2] ] = maybe_unserialize( is_array( $values ) ? reset( $values ) : $values );
		}

		return $found;
	}

	/**
	 * Rows of a repeater field.
	 *
	 * Reads ACF's storage (row count in the field, sub-fields in {field}_{row}_{sub}) and
	 * arrays of rows saved in the field itself.
	 *
	 * @param string $key     Field name.
	 * @param array  $context Context.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_rows( $key, array $context ) {
		$raw = maybe_unserialize( self::get_raw( $key, $context ) );

		if ( is_array( $raw ) ) {
			return array_values( array_filter( $raw, 'is_array' ) );
		}

		if ( ! is_numeric( $raw ) || (int) $raw < 1 ) {
			return [];
		}

		$count = min( (int) $raw, self::MAX_ROWS );
		$field = self::get_acf_field( $key, $context );
		$found = self::get_row_meta( $key, $context, $count );

		// A plain number is not a row count: only a repeater field, or one with row meta, has rows.
		if ( empty( $found ) && ( empty( $field['type'] ) || 'repeater' !== $field['type'] ) ) {
			return [];
		}

		$rows = array_fill( 0, $count, [] );

		foreach ( $found as $index => $row ) {
			$rows[ $index ] = $row;
		}

		return $rows;
	}
}
