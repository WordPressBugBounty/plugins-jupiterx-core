<?php
/**
 * Listing Filters state and query integration.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Classes;

defined( 'ABSPATH' ) || die();

use Elementor\Plugin as Elementor_Plugin;
use JupiterX_Core\Raven\Modules\Listing_Filters\Module;
use JupiterX_Core\Raven\Modules\Loop_Grid\Module as Loop_Grid_Module;
use JupiterX_Core\Raven\Modules\Listing_Filters\Widgets\Base_Filter;

/**
 * Reads filter values from the request and turns them into Loop Grid query arguments.
 *
 * Only filters saved in the Elementor document can change a query: the browser sends
 * a filter's element ID and its value, never a taxonomy, meta key or query argument.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Filters_Manager {

	/**
	 * URL parameter prefix: ?jxf_{filter element ID}={value}.
	 */
	const PARAM_PREFIX = 'jxf_';

	/**
	 * Longest accepted filter value.
	 */
	const MAX_VALUE_LENGTH = 500;

	/**
	 * Most values one multi-value filter applies (each can add a join to the query).
	 */
	const MAX_VALUES = 20;

	/**
	 * Filter values of the current request, keyed by filter element ID.
	 *
	 * @var array<string, string>|null
	 */
	private static $request_filters = null;

	/**
	 * Filter elements and grids per document.
	 *
	 * @var array<int, array>
	 */
	private static $document_maps = [];

	/**
	 * Filter widget instances per document and grid.
	 *
	 * @var array<string, Base_Filter[]>
	 */
	private static $grid_filters = [];

	/**
	 * Page state and filters while a grid with its own page parameter renders.
	 *
	 * @var array
	 */
	private static $grid_paging = [];

	/**
	 * Filter values of the current request.
	 *
	 * Loop Grid AJAX requests send them as `filters[ID]`; page loads read `jxf_ID` from the URL.
	 *
	 * @return array<string, string>
	 */
	public static function get_request_filters() {
		if ( null !== self::$request_filters ) {
			return self::$request_filters;
		}

		self::$request_filters = [];

		if ( self::is_loop_grid_ajax() ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Public read-only AJAX; values are sanitized per item below.
			$raw = isset( $_POST['filters'] ) && is_array( $_POST['filters'] ) ? wp_unslash( $_POST['filters'] ) : [];

			foreach ( $raw as $id => $value ) {
				self::add_request_filter( $id, $value );
			}

			return self::$request_filters;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter state from the URL.
		foreach ( $_GET as $key => $value ) {
			if ( ! is_string( $key ) || 0 !== strpos( $key, self::PARAM_PREFIX ) ) {
				continue;
			}

			self::add_request_filter( substr( $key, strlen( self::PARAM_PREFIX ) ), wp_unslash( $value ) );
		}

		return self::$request_filters;
	}

	/**
	 * Reset the cached request state (tests and nested AJAX renders).
	 */
	public static function reset() {
		self::$request_filters = null;
		self::$document_maps   = [];
		self::$grid_filters    = [];
	}

	/**
	 * Value of one filter in the current request.
	 *
	 * @param string $filter_id Filter element ID.
	 * @return string
	 */
	public static function get_request_value( $filter_id ) {
		$filters   = self::get_request_filters();
		$filter_id = (string) $filter_id;

		return isset( $filters[ $filter_id ] ) ? $filters[ $filter_id ] : '';
	}

	/**
	 * Split a multi-value filter value ("a,b,c"; commas inside a value are sent as %2C).
	 *
	 * @param string $value Raw value.
	 * @return string[]
	 */
	public static function split_values( $value ) {
		$values = array_map( 'rawurldecode', explode( ',', (string) $value ) );
		$values = array_map( 'trim', $values );

		return array_values( array_filter( $values, 'strlen' ) );
	}

	/**
	 * Most values a multi-value filter applies to the query.
	 *
	 * @return int
	 */
	public static function get_max_values() {
		/**
		 * Filters how many values of one Listing Filter are applied to the query.
		 *
		 * With "All selected values" each value adds a meta join, so keep this low.
		 *
		 * @param int $max Most values. Default 20.
		 */
		$max = (int) apply_filters( 'jupiterx_core_listing_filters_max_values', self::MAX_VALUES );

		return max( 1, min( 50, $max ) );
	}

	/**
	 * Add Listing Filter clauses to a Loop Grid query.
	 *
	 * Hooked to `jupiterx_core_raven_loop_grid_query_args`. Returns the arguments untouched
	 * when the request carries no filter values, so grids without filters query as before.
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
	 *
	 * @param array                $args     WP_Query arguments.
	 * @param array                $settings Loop Grid settings.
	 * @param \Elementor\Widget_Base $widget Loop Grid widget.
	 * @return array
	 */
	public static function filter_query_args( $args, $settings, $widget ) {
		if ( empty( self::get_request_filters() ) || ! is_object( $widget ) ) {
			return $args;
		}

		$filters = self::get_grid_filters( $widget->get_id() );

		if ( empty( $filters ) ) {
			return $args;
		}

		$clauses = [
			'tax_query'  => [],
			'meta_query' => [], // phpcs:ignore WordPress.DB.SlowDBQuery
			'date_query' => [],
			'args'       => [],
		];

		foreach ( $filters as $filter_id => $filter ) {
			$value = self::get_request_value( $filter_id );

			if ( '' === $value ) {
				continue;
			}

			$filter_clauses = $filter->get_query_clauses( $value );

			foreach ( [ 'tax_query', 'meta_query', 'date_query' ] as $key ) {
				if ( ! empty( $filter_clauses[ $key ] ) ) {
					$clauses[ $key ] = array_merge( $clauses[ $key ], $filter_clauses[ $key ] );
				}
			}

			if ( ! empty( $filter_clauses['args'] ) ) {
				$clauses['args'] = array_merge( $clauses['args'], $filter_clauses['args'] );
			}
		}

		return self::merge_clauses( $args, $clauses );
	}

	/**
	 * Carry the active filter values into Load More / Infinite Scroll requests.
	 *
	 * @param array                  $config Pagination settings.
	 * @param \Elementor\Widget_Base $widget Loop Grid widget.
	 * @return array
	 */
	public static function filter_pagination_config( $config, $widget ) {
		if ( empty( self::get_request_filters() ) || ! is_object( $widget ) ) {
			return $config;
		}

		$values = [];

		foreach ( array_keys( self::get_grid_filters( $widget->get_id() ) ) as $filter_id ) {
			$value = self::get_request_value( $filter_id );

			if ( '' !== $value ) {
				$values[ $filter_id ] = $value;
			}
		}

		if ( ! empty( $values ) ) {
			$config['filters'] = $values;
		}

		return $config;
	}

	/**
	 * Before a Loop Grid with Listing Filters renders on a page with several grids: give it
	 * its own page number (?jxp_{grid ID}=N, page 1 without it) so paging one grid doesn't
	 * page the others, and a shared /page/N/ (paging a grid without filters) doesn't page it.
	 *
	 * Grids without Listing Filters, and pages with one grid, keep the shared /page/N/.
	 *
	 * @param \Elementor\Element_Base $element Element being rendered.
	 */
	public static function before_grid_render( $element ) {
		$param = self::get_grid_page_param( $element );

		if ( '' === $param ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page number.
		$requested = isset( $_GET[ $param ] ) && is_scalar( $_GET[ $param ] ) ? absint( $_GET[ $param ] ) : 0;

		self::$grid_paging = [
			'element'   => $element,
			'paged'     => get_query_var( 'paged' ),
			'page'      => get_query_var( 'page' ),
			'requested' => $requested,
			'link'      => function ( $result, $pagenum ) use ( $param ) {
				$url = self::get_current_url();

				return '' !== $url ? Loop_Grid_Module::get_grid_page_link( $url, $param, (int) $pagenum ) : $result;
			},
			'first'     => function ( $link ) use ( $param ) {
				return Loop_Grid_Module::remove_first_page_param( $link, $param );
			},
		];

		// Only its own parameter pages this grid: a shared /page/N/ belongs to the other grids.
		set_query_var( 'paged', max( 1, $requested ) );
		set_query_var( 'page', max( 1, $requested ) );

		add_filter( 'get_pagenum_link', self::$grid_paging['link'], 10, 2 );
		add_filter( 'paginate_links', self::$grid_paging['first'] );
	}

	/**
	 * Restore the shared page number after the grid rendered (not after the widgets in its items).
	 *
	 * @param \Elementor\Element_Base $element Element that rendered.
	 */
	public static function after_grid_render( $element ) {
		if ( empty( self::$grid_paging ) || self::$grid_paging['element'] !== $element ) {
			return;
		}

		remove_filter( 'get_pagenum_link', self::$grid_paging['link'], 10 );
		remove_filter( 'paginate_links', self::$grid_paging['first'] );

		set_query_var( 'paged', self::$grid_paging['paged'] );
		set_query_var( 'page', self::$grid_paging['page'] );

		self::$grid_paging = [];
	}

	/**
	 * Own page parameter of a Loop Grid, or an empty string when it uses the shared page.
	 *
	 * Only numbered pagination of grids with Listing Filters, when the document has several
	 * grids or the URL already carries the parameter.
	 *
	 * @param \Elementor\Element_Base $element Element.
	 * @return string
	 */
	private static function get_grid_page_param( $element ) {
		if ( ! self::has_numbered_pagination( $element ) || empty( self::get_grid_filters( $element->get_id() ) ) ) {
			return '';
		}

		$param    = Loop_Grid_Module::GRID_PAGE_PARAM_PREFIX . $element->get_id();
		$document = self::get_context_document();
		$map      = $document ? self::get_document_map( $document ) : [ 'grids' => [] ];

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check.
		return count( $map['grids'] ) > 1 || isset( $_GET[ $param ] ) ? $param : '';
	}

	/**
	 * Whether an element is a Loop Grid with numbered pagination on its own query.
	 *
	 * @param \Elementor\Element_Base $element Element.
	 * @return bool
	 */
	private static function has_numbered_pagination( $element ) {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_name' ) || 'raven-loop-grid' !== $element->get_name() ) {
			return false;
		}

		$settings = $element->get_settings();
		$type     = isset( $settings['pagination_type'] ) ? $settings['pagination_type'] : '';

		return in_array( $type, [ 'numbers', 'prev_next', 'numbers_and_prev_next' ], true ) && empty( $settings['is_archive_template'] );
	}

	/**
	 * URL of the current request on this site.
	 *
	 * @return string
	 */
	private static function get_current_url() {
		$home = wp_parse_url( home_url() );

		if ( empty( $home['host'] ) || empty( $_SERVER['REQUEST_URI'] ) ) {
			return '';
		}

		$origin = ( isset( $home['scheme'] ) ? $home['scheme'] : 'http' ) . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );

		return $origin . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Escaped as a URL.
	}

	/**
	 * Filter widgets in the current document that target a grid.
	 *
	 * @param string $grid_id Loop Grid element ID.
	 * @return Base_Filter[] Keyed by filter element ID.
	 */
	public static function get_grid_filters( $grid_id ) {
		$document = self::get_context_document();

		if ( ! $document ) {
			return [];
		}

		$cache_key = $document->get_main_id() . ':' . $grid_id;

		if ( isset( self::$grid_filters[ $cache_key ] ) ) {
			return self::$grid_filters[ $cache_key ];
		}

		$map     = self::get_document_map( $document );
		$filters = [];

		foreach ( $map['filters'] as $filter_id => $element_data ) {
			$filter = Elementor_Plugin::$instance->elements_manager->create_element_instance( $element_data );

			if ( ! $filter instanceof Base_Filter ) {
				continue;
			}

			$target = self::normalize_target( $filter->get_settings( 'target_grid' ) );

			if ( '' === $target ) {
				$target = isset( $map['grids'][0] ) ? $map['grids'][0] : '';
			} elseif ( ! in_array( $target, $map['grids'], true ) && isset( $map['css_ids'][ $target ] ) ) {
				$target = $map['css_ids'][ $target ];
			}

			if ( $target === $grid_id ) {
				$filters[ $filter_id ] = $filter;
			}
		}

		self::$grid_filters[ $cache_key ] = $filters;

		return $filters;
	}

	/**
	 * Accept an element ID or CSS ID: "abc1234", "#my-grid", ".elementor-element-abc1234" or "[data-id=abc1234]".
	 *
	 * @param mixed $target Target setting.
	 * @return string
	 */
	public static function normalize_target( $target ) {
		$target = trim( (string) $target );

		if ( preg_match( '/elementor-element-([a-z0-9]+)/i', $target, $matches ) ) {
			return $matches[1];
		}

		if ( preg_match( '/data-id=["\']?([a-z0-9]+)/i', $target, $matches ) ) {
			return $matches[1];
		}

		$target = ltrim( $target, '#' );

		return preg_match( '/^[a-z0-9_\-]+$/i', $target ) ? $target : '';
	}

	/**
	 * Filter elements and Loop Grid IDs of a document, in page order.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @return array{filters: array<string, array>, grids: string[], css_ids: array<string, string>}
	 */
	public static function get_document_map( $document ) {
		$document_id = $document->get_main_id();

		if ( isset( self::$document_maps[ $document_id ] ) ) {
			return self::$document_maps[ $document_id ];
		}

		$map = [
			'filters' => [],
			'grids'   => [],
			'css_ids' => [],
		];

		$elements = $document->get_elements_data();

		self::collect_elements( is_array( $elements ) ? $elements : [], $map );

		self::$document_maps[ $document_id ] = $map;

		return $map;
	}

	/**
	 * @param array $elements Elements data.
	 * @param array $map      Map being built.
	 */
	private static function collect_elements( array $elements, array &$map ) {
		$filter_names = Module::get_filter_widget_names();

		foreach ( $elements as $element ) {
			$widget_type = isset( $element['widgetType'] ) ? $element['widgetType'] : '';

			if ( 'raven-loop-grid' === $widget_type ) {
				$map['grids'][] = $element['id'];

				if ( ! empty( $element['settings']['_element_id'] ) && ! isset( $map['css_ids'][ $element['settings']['_element_id'] ] ) ) {
					$map['css_ids'][ $element['settings']['_element_id'] ] = $element['id'];
				}
			} elseif ( in_array( $widget_type, $filter_names, true ) ) {
				$map['filters'][ $element['id'] ] = $element;
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				self::collect_elements( $element['elements'], $map );
			}
		}
	}

	/**
	 * Combine filter clauses with the grid's own query (AND).
	 *
	 * @param array $args    WP_Query arguments.
	 * @param array $clauses Collected clauses.
	 * @return array
	 */
	private static function merge_clauses( array $args, array $clauses ) {
		foreach ( [ 'tax_query', 'meta_query', 'date_query' ] as $key ) {
			if ( empty( $clauses[ $key ] ) ) {
				continue;
			}

			$query = [ 'relation' => 'AND' ];

			if ( ! empty( $args[ $key ] ) && is_array( $args[ $key ] ) ) {
				$query[] = $args[ $key ];
			}

			$args[ $key ] = array_merge( $query, $clauses[ $key ] );
		}

		if ( ! empty( $clauses['args'] ) ) {
			if ( array_key_exists( 'orderby', $clauses['args'] ) ) {
				unset( $args['meta_key'] );
			}

			$args = array_merge( $args, $clauses['args'] );
		}

		return $args;
	}

	/**
	 * Document being rendered, or the requested document in a Loop Grid AJAX request.
	 *
	 * @return \Elementor\Core\Base\Document|null
	 */
	private static function get_context_document() {
		$document = Elementor_Plugin::$instance->documents->get_current();

		if ( $document || ! self::is_loop_grid_ajax() ) {
			return $document;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public read-only AJAX.
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		return $post_id ? Elementor_Plugin::$instance->documents->get( $post_id ) : null;
	}

	/**
	 * Whether this is a `raven_loop_grid_render` AJAX request.
	 *
	 * @return bool
	 */
	private static function is_loop_grid_ajax() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only check of the action name.
		return wp_doing_ajax() && isset( $_POST['action'] ) && 'raven_loop_grid_render' === $_POST['action'];
	}

	/**
	 * @param mixed $filter_id Filter element ID.
	 * @param mixed $value     Raw value.
	 */
	private static function add_request_filter( $filter_id, $value ) {
		// PHP turns all-digit array keys such as filters[1234567] into integers.
		if ( is_int( $filter_id ) && $filter_id >= 0 ) {
			$filter_id = (string) $filter_id;
		}

		if ( ! is_string( $filter_id ) || ! preg_match( '/^[a-z0-9]{1,20}$/i', $filter_id ) || ! is_scalar( $value ) ) {
			return;
		}

		// Values only feed prepared WP_Query clauses and escaped output; keep %2C so commas inside a value survive.
		$value = trim( wp_strip_all_tags( wp_check_invalid_utf8( (string) $value ) ) );

		if ( '' === $value ) {
			return;
		}

		self::$request_filters[ $filter_id ] = substr( $value, 0, self::MAX_VALUE_LENGTH );
	}
}
