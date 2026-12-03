<?php
/**
 * Range Filter widget: number range on a custom field.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Slider and/or min-max inputs for a numeric field such as price, salary or year.
 */
class Listing_Range_Filter extends Base_Filter {

	public function get_name() {
		return 'raven-listing-range-filter';
	}

	public function get_title() {
		return esc_html__( 'Range Filter', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-listing-range-filter';
	}

	protected function get_filter_type() {
		return 'range';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_filter',
			[ 'label' => esc_html__( 'Filter', 'jupiterx-core' ) ]
		);

		$this->register_label_controls();

		$this->add_control(
			'meta_key',
			[
				'label'       => esc_html__( 'Field name', 'jupiterx-core' ),
				'description' => esc_html__( 'The ACF field name or meta key. For WooCommerce prices use _price.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
			]
		);

		$this->add_control(
			'ui',
			[
				'label'   => esc_html__( 'Show as', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slider',
				'options' => [
					'slider'        => esc_html__( 'Slider', 'jupiterx-core' ),
					'inputs'        => esc_html__( 'Min and max inputs', 'jupiterx-core' ),
					'slider_inputs' => esc_html__( 'Slider and inputs', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'min',
			[
				'label'       => esc_html__( 'Minimum', 'jupiterx-core' ),
				'description' => esc_html__( 'Leave empty to use the lowest saved value.', 'jupiterx-core' ),
				'type'        => Controls_Manager::NUMBER,
			]
		);

		$this->add_control(
			'max',
			[
				'label'       => esc_html__( 'Maximum', 'jupiterx-core' ),
				'description' => esc_html__( 'Leave empty to use the highest saved value.', 'jupiterx-core' ),
				'type'        => Controls_Manager::NUMBER,
			]
		);

		$this->add_control(
			'step',
			[
				'label'   => esc_html__( 'Step', 'jupiterx-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 1,
				'min'     => 0.01,
			]
		);

		$this->add_control(
			'prefix',
			[
				'label' => esc_html__( 'Prefix', 'jupiterx-core' ),
				'type'  => Controls_Manager::TEXT,
			]
		);

		$this->add_control(
			'suffix',
			[
				'label' => esc_html__( 'Suffix', 'jupiterx-core' ),
				'type'  => Controls_Manager::TEXT,
			]
		);

		$this->add_control(
			'thousands_separator',
			[
				'label'   => esc_html__( 'Thousands separator', 'jupiterx-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => ',',
			]
		);

		$this->add_control(
			'decimal_separator',
			[
				'label'   => esc_html__( 'Decimal separator', 'jupiterx-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '.',
			]
		);

		$this->add_control(
			'decimals',
			[
				'label'   => esc_html__( 'Decimals', 'jupiterx-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 0,
				'min'     => 0,
				'max'     => 4,
			]
		);

		$this->register_target_controls();

		$this->end_controls_section();

		$this->register_label_style_controls();
		$this->register_slider_style_controls();
		$this->register_field_style_controls( 'inputs', esc_html__( 'Inputs', 'jupiterx-core' ), '.jupiterx-listing-filter__input', [ 'ui!' => 'slider' ], true );
	}

	private function register_slider_style_controls() {
		$this->start_controls_section(
			'section_slider_style',
			[
				'label'     => esc_html__( 'Slider', 'jupiterx-core' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [ 'ui!' => 'inputs' ],
			]
		);

		$this->add_control(
			'track_color',
			[
				'label'     => esc_html__( 'Track color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__range' => '--jx-range-track: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'range_color',
			[
				'label'     => esc_html__( 'Selected range color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__range' => '--jx-range-fill: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'handle_color',
			[
				'label'     => esc_html__( 'Handle color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__range' => '--jx-range-handle: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'values_typography',
				'label'    => esc_html__( 'Values typography', 'jupiterx-core' ),
				'selector' => '{{WRAPPER}} .jupiterx-listing-filter__range-values',
			]
		);

		$this->add_control(
			'values_color',
			[
				'label'     => esc_html__( 'Values color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__range-values' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Parse "min_max" (either side may be empty).
	 *
	 * @param string $value Raw value.
	 * @return array{0: float|null, 1: float|null}
	 */
	public static function parse_value( $value ) {
		$parts = explode( '_', (string) $value, 2 );
		$min   = isset( $parts[0] ) && is_numeric( $parts[0] ) ? (float) $parts[0] : null;
		$max   = isset( $parts[1] ) && is_numeric( $parts[1] ) ? (float) $parts[1] : null;

		return [ $min, $max ];
	}

	public function get_query_clauses( $value ) {
		$key = trim( (string) $this->get_settings( 'meta_key' ) );

		list( $min, $max ) = self::parse_value( $value );

		if ( '' === $key || ( null === $min && null === $max ) ) {
			return [];
		}

		$clause = [
			'key'  => $key,
			'type' => 'DECIMAL(20,4)',
		];

		if ( null !== $min && null !== $max ) {
			$clause['value']   = [ min( $min, $max ), max( $min, $max ) ];
			$clause['compare'] = 'BETWEEN';
		} elseif ( null !== $min ) {
			$clause['value']   = $min;
			$clause['compare'] = '>=';
		} else {
			$clause['value']   = $max;
			$clause['compare'] = '<=';
		}

		return [ 'meta_query' => [ $clause ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * Lowest and highest saved values of the field.
	 *
	 * @param string $meta_key Meta key.
	 * @return array{0: float, 1: float}
	 */
	private function get_saved_bounds( $meta_key ) {
		global $wpdb;

		$cache_key = 'jx_listing_bounds_' . md5( $meta_key );
		$bounds    = wp_cache_get( $cache_key, 'jupiterx_listings' );

		if ( false === $bounds ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Range bounds for a filter; cached below.
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT MIN(CAST(pm.meta_value AS DECIMAL(20,4))) AS min_value, MAX(CAST(pm.meta_value AS DECIMAL(20,4))) AS max_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish' AND pm.meta_value <> ''",
					$meta_key
				)
			);

			$bounds = [
				$row && null !== $row->min_value ? (float) $row->min_value : 0.0,
				$row && null !== $row->max_value ? (float) $row->max_value : 100.0,
			];

			wp_cache_set( $cache_key, $bounds, 'jupiterx_listings', HOUR_IN_SECONDS );
		}

		return $bounds;
	}

	/**
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$key      = trim( (string) $settings['meta_key'] );
		$step     = ! empty( $settings['step'] ) ? (float) $settings['step'] : 1;
		$bounds   = '' !== $key ? $this->get_saved_bounds( $key ) : [ 0.0, 100.0 ];
		$min      = is_numeric( $settings['min'] ) ? (float) $settings['min'] : floor( $bounds[0] / $step ) * $step;
		$max      = is_numeric( $settings['max'] ) ? (float) $settings['max'] : ceil( $bounds[1] / $step ) * $step;
		$ui       = ! empty( $settings['ui'] ) ? $settings['ui'] : 'slider';

		list( $from, $to ) = self::parse_value( $this->get_request_value() );

		// Accessible names: "Price: minimum" with a label, "Minimum" without.
		$label = ! empty( $settings['label'] ) ? wp_strip_all_tags( $settings['label'] ) : '';

		/* translators: %s: filter label, such as Price. */
		$min_label = '' !== $label ? sprintf( __( '%s: minimum', 'jupiterx-core' ), $label ) : __( 'Minimum', 'jupiterx-core' );
		/* translators: %s: filter label, such as Price. */
		$max_label = '' !== $label ? sprintf( __( '%s: maximum', 'jupiterx-core' ), $label ) : __( 'Maximum', 'jupiterx-core' );

		$from = null === $from ? $min : min( $max, max( $min, $from ) );
		$to   = null === $to ? $max : max( $min, min( $max, $to ) );

		$this->render_wrapper_start(
			[
				'ui'       => $ui,
				'min'      => $min,
				'max'      => $max,
				'step'     => $step,
				'prefix'   => (string) $settings['prefix'],
				'suffix'   => (string) $settings['suffix'],
				'thousand' => (string) $settings['thousands_separator'],
				'decimal'  => (string) $settings['decimal_separator'],
				'decimals' => absint( $settings['decimals'] ),
			],
			[ 'jupiterx-listing-filter--range-' . $ui ]
		);

		if ( 'inputs' !== $ui ) {
			printf(
				'<div class="jupiterx-listing-filter__range" style="--jx-range-from:%1$s;--jx-range-to:%2$s"><div class="jupiterx-listing-filter__range-track"></div><input type="range" class="jupiterx-listing-filter__range-min" min="%3$s" max="%4$s" step="%5$s" value="%6$s" aria-label="%7$s"><input type="range" class="jupiterx-listing-filter__range-max" min="%3$s" max="%4$s" step="%5$s" value="%8$s" aria-label="%9$s"></div>',
				esc_attr( $this->get_percent( $from, $min, $max ) ),
				esc_attr( $this->get_percent( $to, $min, $max ) ),
				esc_attr( $min ),
				esc_attr( $max ),
				esc_attr( $step ),
				esc_attr( $from ),
				esc_attr( $min_label ),
				esc_attr( $to ),
				esc_attr( $max_label )
			);
		}

		if ( 'slider' === $ui ) {
			printf(
				'<div class="jupiterx-listing-filter__range-values"><span class="jupiterx-listing-filter__range-from">%1$s</span><span class="jupiterx-listing-filter__range-separator"> — </span><span class="jupiterx-listing-filter__range-to">%2$s</span></div>',
				esc_html( $this->format_number( $from, $settings ) ),
				esc_html( $this->format_number( $to, $settings ) )
			);
		} else {
			// Text boxes with a decimal keyboard: engines read a decimal comma in type=number
			// differently (WebKit turns "150,5" into 1505), so the script parses the text itself.
			printf(
				'<div class="jupiterx-listing-filter__range-inputs"><input type="text" inputmode="decimal" autocomplete="off" spellcheck="false" class="jupiterx-listing-filter__input jupiterx-listing-filter__input-min" value="%1$s" aria-label="%2$s"><span class="jupiterx-listing-filter__range-separator">—</span><input type="text" inputmode="decimal" autocomplete="off" spellcheck="false" class="jupiterx-listing-filter__input jupiterx-listing-filter__input-max" value="%3$s" aria-label="%4$s"></div>',
				esc_attr( $this->format_input( $from, $settings ) ),
				esc_attr( $min_label ),
				esc_attr( $this->format_input( $to, $settings ) ),
				esc_attr( $max_label )
			);
		}

		$this->render_wrapper_end();
	}

	/**
	 * @param float $value Value.
	 * @param float $min   Minimum.
	 * @param float $max   Maximum.
	 * @return string
	 */
	private function get_percent( $value, $min, $max ) {
		$span = $max - $min;

		return ( $span > 0 ? round( ( $value - $min ) / $span * 100, 2 ) : 0 ) . '%';
	}

	/**
	 * A number for the text boxes: the widget's decimal separator, no thousands separator.
	 *
	 * @param float $value    Value.
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private function format_input( $value, array $settings ) {
		$decimal = '' !== (string) $settings['decimal_separator'] ? (string) $settings['decimal_separator'] : '.';

		return str_replace( '.', $decimal, (string) ( 0.0 + $value ) );
	}

	/**
	 * @param float $value    Value.
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private function format_number( $value, array $settings ) {
		$number = number_format( $value, absint( $settings['decimals'] ), (string) $settings['decimal_separator'], (string) $settings['thousands_separator'] );

		return $settings['prefix'] . $number . $settings['suffix'];
	}
}
