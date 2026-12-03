<?php
/**
 * Date Filter widget: a date range on a date field.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;

/**
 * From and To date inputs that keep items whose date falls in the range.
 */
class Listing_Date_Filter extends Base_Filter {

	public function get_name() {
		return 'raven-listing-date-filter';
	}

	public function get_title() {
		return esc_html__( 'Date Filter', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-listing-date-filter';
	}

	protected function get_filter_type() {
		return 'date';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_filter',
			[ 'label' => esc_html__( 'Filter', 'jupiterx-core' ) ]
		);

		$this->register_label_controls();

		$this->add_control(
			'date_source',
			[
				'label'   => esc_html__( 'Date', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'meta',
				'options' => [
					'meta'      => esc_html__( 'Custom field', 'jupiterx-core' ),
					'post_date' => esc_html__( 'Publish date', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'meta_key',
			[
				'label'       => esc_html__( 'Field name', 'jupiterx-core' ),
				'description' => esc_html__( 'The ACF field name or meta key.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => [ 'date_source' => 'meta' ],
			]
		);

		$this->add_control(
			'stored_format',
			[
				'label'     => esc_html__( 'Field stores', 'jupiterx-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'Ymd',
				'options'   => [
					'Ymd'       => esc_html__( 'ACF date (20261231)', 'jupiterx-core' ),
					'Y-m-d'     => esc_html__( 'Date text (2026-12-31)', 'jupiterx-core' ),
					'timestamp' => esc_html__( 'Timestamp', 'jupiterx-core' ),
				],
				'condition' => [ 'date_source' => 'meta' ],
			]
		);

		$this->add_control(
			'from_placeholder',
			[
				'label'   => esc_html__( 'From label', 'jupiterx-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'From', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'to_placeholder',
			[
				'label'   => esc_html__( 'To label', 'jupiterx-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'To', 'jupiterx-core' ),
			]
		);

		$this->register_target_controls();

		$this->end_controls_section();

		$this->register_label_style_controls();
		$this->register_field_style_controls( 'input', esc_html__( 'Inputs', 'jupiterx-core' ), '.jupiterx-listing-filter__input' );
		$this->register_icon_style_controls();
	}

	/**
	 * Style of the browser's calendar icon in the date inputs.
	 *
	 * Only Chromium browsers (Chrome, Edge, Opera) let a page style it. Firefox draws it in
	 * the input's text color and Safari shows none.
	 */
	private function register_icon_style_controls() {
		$this->start_controls_section(
			'section_icon_style',
			[
				'label' => esc_html__( 'Calendar icon', 'jupiterx-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$selector = '{{WRAPPER}} .jupiterx-listing-filter__input::-webkit-calendar-picker-indicator';

		// A calendar shape painted in the color: the browser's own icon is an image.
		$mask = 'url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\'%3E%3Cpath fill-rule=\'evenodd\' d=\'M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zM5 10h14v10H5V10z\'/%3E%3C/svg%3E") center / contain no-repeat';

		$this->add_control(
			'icon_color',
			[
				'label'       => esc_html__( 'Color', 'jupiterx-core' ),
				'description' => esc_html__( 'Chrome and Edge. Firefox uses the inputs\' text color, Safari shows no icon.', 'jupiterx-core' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => [ $selector => 'background: {{VALUE}}; -webkit-mask: ' . $mask . '; mask: ' . $mask . ';' ],
			]
		);

		$this->add_responsive_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Size', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [
						'min' => 8,
						'max' => 48,
					],
				],
				'selectors'  => [ $selector => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Parse "YYYY-MM-DD_YYYY-MM-DD" (either side may be empty).
	 *
	 * @param string $value Raw value.
	 * @return array{0: \DateTimeImmutable|null, 1: \DateTimeImmutable|null} Days at 00:00 in the site's timezone.
	 */
	public static function parse_value( $value ) {
		$parts = explode( '_', (string) $value, 2 );
		$dates = [];

		foreach ( [ 0, 1 ] as $index ) {
			$date = isset( $parts[ $index ] ) ? trim( $parts[ $index ] ) : '';
			$day  = null;

			// A full date with a plausible year (a typed year passes through 0002, 0020, 0202).
			if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches ) && (int) $matches[1] >= 1000 && checkdate( (int) $matches[2], (int) $matches[3], (int) $matches[1] ) ) {
				$day = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
			}

			$dates[] = $day ? $day : null;
		}

		// From after To: swap, like the Range Filter does.
		if ( null !== $dates[0] && null !== $dates[1] && $dates[0] > $dates[1] ) {
			$dates = [ $dates[1], $dates[0] ];
		}

		return $dates;
	}

	/**
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 *
	 * @param string $value Request value.
	 * @return array
	 */
	public function get_query_clauses( $value ) {
		$settings = $this->get_settings();

		list( $from, $to ) = self::parse_value( $value );

		if ( null === $from && null === $to ) {
			return [];
		}

		if ( 'post_date' === $settings['date_source'] ) {
			$query = [ 'inclusive' => true ];

			if ( null !== $from ) {
				$query['after'] = $from->format( 'Y-m-d' );
			}

			if ( null !== $to ) {
				$query['before'] = $to->format( 'Y-m-d' );
			}

			// Added to the grid's own date query (AND), see Filters_Manager::merge_clauses().
			return [ 'date_query' => [ $query ] ];
		}

		$key = trim( (string) $settings['meta_key'] );

		if ( '' === $key ) {
			return [];
		}

		$format = $settings['stored_format'];
		$type   = 'Y-m-d' === $format ? 'DATE' : 'NUMERIC';
		$from   = null === $from ? null : $this->to_stored( $from, $format, false );
		$to     = null === $to ? null : $this->to_stored( $to, $format, true );
		$clause = [
			'key'  => $key,
			'type' => $type,
		];

		if ( null !== $from && null !== $to ) {
			$clause['value']   = [ $from, $to ];
			$clause['compare'] = 'BETWEEN';
		} else {
			$clause['value']   = null !== $from ? $from : $to;
			$clause['compare'] = null !== $from ? '>=' : '<=';
		}

		return [ 'meta_query' => [ $clause ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * A day in the field's storage format.
	 *
	 * @param \DateTimeImmutable $day    Day at 00:00 in the site's timezone.
	 * @param string             $format Storage format.
	 * @param bool               $end    End of the day (for timestamps).
	 * @return string|int
	 */
	private function to_stored( $day, $format, $end ) {
		if ( 'timestamp' === $format ) {
			// The site's local day, also on daylight saving days.
			return $end ? $day->modify( '+1 day' )->getTimestamp() - 1 : $day->getTimestamp();
		}

		return $day->format( 'Y-m-d' === $format ? 'Y-m-d' : 'Ymd' );
	}

	/**
	 * Chip texts and the site's date format, for the Active Filters chips.
	 *
	 * @return array
	 */
	private function get_chip_config() {
		global $wp_locale;

		return [
			'dateFormat'    => (string) get_option( 'date_format', 'F j, Y' ),
			'months'        => array_values( $wp_locale->month ),
			'monthsShort'   => array_values( $wp_locale->month_abbrev ),
			'weekdays'      => array_values( $wp_locale->weekday ),
			'weekdaysShort' => array_values( $wp_locale->weekday_abbrev ),
			/* translators: %s: date. */
			'fromText'      => __( 'From %s', 'jupiterx-core' ),
			/* translators: %s: date. */
			'untilText'     => __( 'Until %s', 'jupiterx-core' ),
		];
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		list( $from, $to ) = self::parse_value( $this->get_request_value() );

		$this->render_wrapper_start( $this->get_chip_config() );

		echo '<div class="jupiterx-listing-filter__dates">';

		$label = ! empty( $settings['label'] ) ? wp_strip_all_tags( $settings['label'] ) : '';

		foreach ( [
			/* translators: %s: filter label, such as Event date. */
			'from' => [ $from, $settings['from_placeholder'], '' !== $label ? sprintf( __( '%s: from', 'jupiterx-core' ), $label ) : __( 'From', 'jupiterx-core' ) ],
			/* translators: %s: filter label, such as Event date. */
			'to'   => [ $to, $settings['to_placeholder'], '' !== $label ? sprintf( __( '%s: to', 'jupiterx-core' ), $label ) : __( 'To', 'jupiterx-core' ) ],
		] as $part => $data ) {
			printf(
				'<label class="jupiterx-listing-filter__date"><span class="jupiterx-listing-filter__date-label">%1$s</span><input type="date" class="jupiterx-listing-filter__input jupiterx-listing-filter__date-%2$s" value="%3$s"%4$s></label>',
				esc_html( $data[1] ),
				esc_attr( $part ),
				null === $data[0] ? '' : esc_attr( $data[0]->format( 'Y-m-d' ) ),
				// Without a visible label the input still needs a name.
				'' === trim( (string) $data[1] ) ? ' aria-label="' . esc_attr( $data[2] ) . '"' : ''
			);
		}

		echo '</div>';

		$this->render_wrapper_end();
	}
}
