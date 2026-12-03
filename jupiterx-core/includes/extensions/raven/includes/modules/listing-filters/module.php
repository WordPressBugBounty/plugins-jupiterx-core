<?php
/**
 * Listing Filters module (Jupiter X Listings).
 *
 * Filter widgets that narrow a Loop Grid by taxonomy terms, custom fields, a number range
 * or a keyword, plus sort, apply/reset and active-filter widgets. Filters share one state
 * per target grid, refresh it over AJAX and mirror the state in the URL.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters;

defined( 'ABSPATH' ) || die();

use Elementor\Utils as Elementor_Utils;
use JupiterX_Core\Raven\Base\Module_Base;
use JupiterX_Core\Raven\Modules\Listing_Filters\Classes\Filters_Manager;
use JupiterX_Core\Raven\Plugin;

/**
 * Registers the filter widgets, their assets and the Loop Grid query integration.
 */
class Module extends Module_Base {

	const SCRIPT_HANDLE = 'jupiterx-core-raven-listing-filters';

	public function __construct() {
		parent::__construct();

		add_filter( 'jupiterx_core_raven_loop_grid_query_args', [ Filters_Manager::class, 'filter_query_args' ], 5, 3 );
		add_filter( 'jupiterx_core_raven_loop_grid_pagination_config', [ Filters_Manager::class, 'filter_pagination_config' ], 10, 2 );
		add_action( 'elementor/frontend/widget/before_render', [ Filters_Manager::class, 'before_grid_render' ] );
		add_action( 'elementor/frontend/widget/after_render', [ Filters_Manager::class, 'after_grid_render' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_scripts' ] );
		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_styles' ] );
	}

	public function get_widgets() {
		return [
			'listing-filter',
			'listing-range-filter',
			'listing-search-filter',
			'listing-sort-filter',
			'listing-date-filter',
			'listing-rating-filter',
			'listing-apply-filters',
			'listing-active-filters',
		];
	}

	/**
	 * Widget names that hold a filter value and change the grid query.
	 *
	 * @return string[]
	 */
	public static function get_filter_widget_names() {
		return [
			'raven-listing-filter',
			'raven-listing-range-filter',
			'raven-listing-search-filter',
			'raven-listing-sort-filter',
			'raven-listing-date-filter',
			'raven-listing-rating-filter',
		];
	}

	public function register_scripts() {
		$suffix = Elementor_Utils::is_script_debug() ? '' : '.min';

		wp_register_script(
			self::SCRIPT_HANDLE,
			Plugin::$plugin_assets_url . 'js/listing-filters' . $suffix . '.js',
			[ 'jquery', 'elementor-frontend' ],
			Plugin::$plugin_version,
			true
		);

		wp_localize_script(
			self::SCRIPT_HANDLE,
			'jupiterxListingFilters',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'prefix'  => Filters_Manager::PARAM_PREFIX,
				'i18n'    => [
					/* translators: %d: number of items shown. */
					'result'        => esc_html__( '%d item shown', 'jupiterx-core' ),
					/* translators: %d: number of items shown. */
					'results'       => esc_html__( '%d items shown', 'jupiterx-core' ),
					'noResults'     => esc_html__( 'No items found', 'jupiterx-core' ),
					'invalidNumber' => esc_html__( 'Enter a number, such as 150 or 150.5.', 'jupiterx-core' ),
				],
			]
		);
	}

	public function register_styles() {
		$rtl    = is_rtl() ? '-rtl' : '';
		$suffix = Elementor_Utils::is_script_debug() ? '' : '.min';

		wp_register_style(
			self::SCRIPT_HANDLE,
			Plugin::$plugin_assets_url . 'css/listing-filters' . $rtl . $suffix . '.css',
			[],
			Plugin::$plugin_version
		);
	}
}
