<?php
/**
 * Listing Calendar widget (Jupiter X Listings).
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Calendar\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Controls\Query as Control_Query;
use JupiterX_Core\Raven\Core\Document_Types\Type\Jupiterx_Loop_Item_Document;
use JupiterX_Core\Raven\Modules\Loop_Grid\Module as Loop_Grid_Module;
use JupiterX_Core\Raven\Utils;

/**
 * A month grid of posts placed on the day of a date field, each shown with a Loop Item template.
 *
 * Months change with the arrows; the shown month travels in the URL (?jxcal_{widget id}=YYYY-MM),
 * so every month has its own link.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Listing_Calendar extends Base_Widget {

	/**
	 * Most posts read for one month.
	 */
	const MAX_POSTS = 300;

	public function get_name() {
		return 'raven-listing-calendar';
	}

	public function get_title() {
		return esc_html__( 'Listing Calendar', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-loop-grid';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), [ 'listing', 'calendar', 'events', 'month', 'date', 'loop' ] );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_calendar',
			[ 'label' => esc_html__( 'Calendar', 'jupiterx-core' ) ]
		);

		$this->add_control(
			'loop_template_id',
			[
				'label'       => esc_html__( 'Loop item template', 'jupiterx-core' ),
				'type'        => 'raven_query',
				'label_block' => true,
				'query'       => [
					'source'         => Control_Query::QUERY_SOURCE_TEMPLATE,
					'template_types' => [ Jupiterx_Loop_Item_Document::SLUG ],
				],
			]
		);

		$this->add_control(
			'post_type',
			[
				'label'   => esc_html__( 'Post type', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post',
				'options' => $this->get_post_type_options(),
			]
		);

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
			'date_field',
			[
				'label'       => esc_html__( 'Field name', 'jupiterx-core' ),
				'description' => esc_html__( 'The ACF field name or meta key of the date.', 'jupiterx-core' ),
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
			'start_month',
			[
				'label'       => esc_html__( 'First month shown', 'jupiterx-core' ),
				'description' => esc_html__( 'YYYY-MM. Leave empty for the current month.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '2026-05',
			]
		);

		$this->add_control(
			'week_days_format',
			[
				'label'   => esc_html__( 'Week day names', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'short',
				'options' => [
					'full'    => esc_html__( 'Full (Monday)', 'jupiterx-core' ),
					'short'   => esc_html__( 'Short (Mon)', 'jupiterx-core' ),
					'initial' => esc_html__( 'Initial (M)', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'hide_past_items',
			[
				'label'        => esc_html__( 'Hide items in past days', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			]
		);

		$this->end_controls_section();

		$this->register_style_controls();
	}

	private function register_style_controls() {
		$this->start_controls_section(
			'section_caption_style',
			[
				'label' => esc_html__( 'Month and arrows', 'jupiterx-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'caption_typography',
				'selector' => '{{WRAPPER}} .jupiterx-listing-calendar__title',
			]
		);

		$this->add_control(
			'caption_color',
			[
				'label'     => esc_html__( 'Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .jupiterx-listing-calendar__caption' => 'color: {{VALUE}};',
					'{{WRAPPER}} .jupiterx-listing-calendar__nav' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_days_style',
			[
				'label' => esc_html__( 'Days', 'jupiterx-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'day_min_height',
			[
				'label'      => esc_html__( 'Minimum height', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'default'    => [
					'unit' => 'px',
					'size' => 80,
				],
				'selectors'  => [
					'{{WRAPPER}} .jupiterx-listing-calendar__day' => 'height: {{SIZE}}{{UNIT}}; vertical-align: top;',
					'{{WRAPPER}} .jupiterx-listing-calendar' => 'width: 100%; table-layout: fixed; border-collapse: collapse;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'day_label_typography',
				'label'    => esc_html__( 'Date typography', 'jupiterx-core' ),
				'selector' => '{{WRAPPER}} .jupiterx-listing-calendar__date',
			]
		);

		$this->add_control(
			'day_label_color',
			[
				'label'     => esc_html__( 'Date color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-calendar__date' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'day_background',
			[
				'label'     => esc_html__( 'Background color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-calendar__day' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'day_has_items_background',
			[
				'label'     => esc_html__( 'Background with items', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-calendar__day.has-items' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'today_background',
			[
				'label'     => esc_html__( 'Today background color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-calendar__day.is-today' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'today_date_color',
			[
				'label'     => esc_html__( 'Today date color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-calendar__day.is-today .jupiterx-listing-calendar__date' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'other_month_opacity',
			[
				'label'     => esc_html__( 'Days of other months opacity', 'jupiterx-core' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [
						'min'  => 0,
						'max'  => 1,
						'step' => 0.05,
					],
				],
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-calendar__day.is-other-month' => 'opacity: {{SIZE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'day_border',
				'selector' => '{{WRAPPER}} .jupiterx-listing-calendar__day, {{WRAPPER}} .jupiterx-listing-calendar__weekday',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @return array<string, string>
	 */
	private function get_post_type_options() {
		$options = [];

		foreach ( get_post_types( [ 'public' => true ], 'objects' ) as $post_type ) {
			if ( in_array( $post_type->name, [ 'attachment', 'elementor_library' ], true ) ) {
				continue;
			}

			$options[ $post_type->name ] = $post_type->label;
		}

		return $options;
	}

	/**
	 * Month shown: from the URL, the setting, or now.
	 *
	 * @param array $settings Widget settings.
	 * @return int Timestamp of the first day of the month (UTC).
	 */
	protected function get_month( array $settings ) {
		$param = 'jxcal_' . $this->get_id();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only month navigation.
		$value = isset( $_GET[ $param ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) : '';

		if ( ! self::is_valid_month( $value ) ) {
			$value = self::is_valid_month( (string) $settings['start_month'] ) ? $settings['start_month'] : current_time( 'Y-m' );
		}

		$timestamp = strtotime( $value . '-01 00:00:00 UTC' );

		return false === $timestamp ? strtotime( current_time( 'Y-m' ) . '-01 00:00:00 UTC' ) : $timestamp;
	}

	/**
	 * Whether a YYYY-MM value is a month the calendar shows (months 01-12, years 1970-9999).
	 *
	 * @param string $value Month.
	 * @return bool
	 */
	public static function is_valid_month( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-(\d{2})$/', $value, $matches ) ) {
			return false;
		}

		$year  = (int) $matches[1];
		$month = (int) $matches[2];

		return $year >= 1970 && $year <= 9999 && $month >= 1 && $month <= 12;
	}

	/**
	 * Posts of the month grouped by day (Y-m-d).
	 *
	 * @param array $settings Widget settings.
	 * @param int   $from     First shown day (UTC timestamp).
	 * @param int   $to       Last shown day (UTC timestamp).
	 * @return array<string, int[]>
	 */
	protected function get_days( array $settings, $from, $to ) {
		$args = [
			'post_type'      => $settings['post_type'],
			'post_status'    => 'publish',
			'posts_per_page'   => self::MAX_POSTS, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- One month of a listing; capped.
			'no_found_rows'    => true,
			// Full posts: their post, meta and term caches are primed in one go for the Loop Items.
			'suppress_filters' => false,
			'orderby'          => [ 'date' => 'ASC' ],
		];

		$field = trim( (string) $settings['date_field'] );

		if ( 'post_date' === $settings['date_source'] || '' === $field ) {
			$args['date_query'] = [
				[
					'after'     => gmdate( 'Y-m-d', $from ),
					'before'    => gmdate( 'Y-m-d', $to ),
					'inclusive' => true,
				],
			];
		} else {
			$format             = $settings['stored_format'];
			$args['orderby']    = [
				'jxcal_date' => 'ASC',
				'date'       => 'ASC',
			];
			$args['meta_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery
				'jxcal_date' => [
					'key'     => $field,
					'value'   => [ $this->to_stored( $from, $format, false ), $this->to_stored( $to, $format, true ) ],
					'compare' => 'BETWEEN',
					'type'    => 'Y-m-d' === $format ? 'DATE' : 'NUMERIC',
				],
			];
		}

		$days = [];

		foreach ( get_posts( $args ) as $post ) {
			$day = $this->get_post_day( $post->ID, $settings );

			if ( $day ) {
				$days[ $day ][] = $post->ID;
			}
		}

		return $days;
	}

	/**
	 * @param int    $timestamp Day (UTC).
	 * @param string $format    Storage format.
	 * @param bool   $end       End of the day.
	 * @return string|int
	 */
	private function to_stored( $timestamp, $format, $end ) {
		if ( 'timestamp' === $format ) {
			return $end ? $timestamp + DAY_IN_SECONDS - 1 : $timestamp;
		}

		return gmdate( 'Y-m-d' === $format ? 'Y-m-d' : 'Ymd', $timestamp );
	}

	/**
	 * Day (Y-m-d) a post belongs to.
	 *
	 * @param int   $post_id  Post ID.
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private function get_post_day( $post_id, array $settings ) {
		$field = trim( (string) $settings['date_field'] );

		if ( 'post_date' === $settings['date_source'] || '' === $field ) {
			return get_the_date( 'Y-m-d', $post_id );
		}

		$value = trim( (string) get_post_meta( $post_id, $field, true ) );

		if ( preg_match( '/^\d{8}$/', $value ) ) {
			return substr( $value, 0, 4 ) . '-' . substr( $value, 4, 2 ) . '-' . substr( $value, 6, 2 );
		}

		$timestamp = is_numeric( $value ) ? (int) $value : strtotime( $value );

		return $timestamp ? gmdate( 'Y-m-d', $timestamp ) : '';
	}

	/**
	 * Week day names starting from the site's first day of the week.
	 *
	 * @param string $format full, short or initial.
	 * @return string[]
	 */
	private function get_week_days( $format ) {
		global $wp_locale;

		$start = (int) get_option( 'start_of_week', 1 );
		$names = [];

		for ( $index = 0; $index < 7; $index++ ) {
			$name = $wp_locale->get_weekday( ( $start + $index ) % 7 );

			if ( 'short' === $format ) {
				$name = $wp_locale->get_weekday_abbrev( $name );
			} elseif ( 'initial' === $format ) {
				$name = $wp_locale->get_weekday_initial( $name );
			}

			$names[] = $name;
		}

		return $names;
	}

	/**
	 * Link to another month.
	 *
	 * @param int $month First day of the month (UTC).
	 * @return string
	 */
	private function get_month_url( $month ) {
		return add_query_arg( 'jxcal_' . $this->get_id(), gmdate( 'Y-m', $month ) );
	}

	/**
	 * Previous or next month arrow; an empty placeholder outside the shown years.
	 *
	 * @param int    $month     First day of the month (UTC).
	 * @param string $direction prev or next.
	 * @param string $label     Accessible label.
	 * @param string $arrow     Arrow character entity.
	 */
	private function render_nav( $month, $direction, $label, $arrow ) {
		$class = 'jupiterx-listing-calendar__nav jupiterx-listing-calendar__nav--' . $direction;

		if ( ! self::is_valid_month( gmdate( 'Y-m', $month ) ) ) {
			echo '<span class="' . esc_attr( $class ) . ' is-disabled" aria-hidden="true"></span>';
			return;
		}

		printf(
			'<a class="%1$s" href="%2$s" rel="nofollow" aria-label="%3$s">%4$s</a>',
			esc_attr( $class ),
			esc_url( $this->get_month_url( $month ) ),
			esc_attr( $label ),
			$arrow // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed entity.
		);
	}

	/**
	 * Base styles, once per page: arrow color, today, and short day names and sideways scrolling on phones.
	 */
	private function print_base_styles() {
		static $printed = false;

		if ( $printed ) {
			return;
		}

		$printed    = true;
		$breakpoint = 767;

		if ( isset( \Elementor\Plugin::$instance->breakpoints ) ) {
			$mobile     = \Elementor\Plugin::$instance->breakpoints->get_breakpoints( 'mobile' );
			$breakpoint = $mobile ? (int) $mobile->get_value() : $breakpoint;
		}

		// Arrows take the month title's color, not the theme or kit link color (also on hover and focus;
		// specific enough to beat ".elementor-kit-N a:hover"). On phones the month scrolls sideways
		// instead of squeezing Loop Items into 45px cells.
		echo '<style>'
			. '.jupiterx-listing-calendar__caption a.jupiterx-listing-calendar__nav,'
			. '.jupiterx-listing-calendar__caption a.jupiterx-listing-calendar__nav:hover,'
			. '.jupiterx-listing-calendar__caption a.jupiterx-listing-calendar__nav:focus{color:inherit;}'
			. '.jupiterx-listing-calendar__day.is-today .jupiterx-listing-calendar__date{font-weight:700;text-decoration:underline;}'
			. '.jupiterx-listing-calendar__weekday-short{display:none;}'
			. '@media (max-width:' . (int) $breakpoint . 'px){'
			. '.jupiterx-listing-calendar__wrapper{overflow-x:auto;}'
			. '.jupiterx-listing-calendar{min-width:560px;}'
			. '.jupiterx-listing-calendar__weekday-full{display:none;}'
			. '.jupiterx-listing-calendar__weekday-short{display:inline;}'
			. '}</style>';
	}

	/**
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 */
	protected function render() {
		// Inside a Loop Item (its own or another loop's): skip, as nested Loop Grids do.
		if ( class_exists( Loop_Grid_Module::class ) && Loop_Grid_Module::should_suppress_nested_loop_widgets() ) {
			return;
		}

		$settings    = $this->get_settings_for_display();
		$template_id = is_array( $settings['loop_template_id'] ) ? absint( reset( $settings['loop_template_id'] ) ) : absint( $settings['loop_template_id'] );
		$month       = $this->get_month( $settings );
		$start       = (int) get_option( 'start_of_week', 1 );
		$offset      = ( (int) gmdate( 'w', $month ) - $start + 7 ) % 7;
		$first       = $month - $offset * DAY_IN_SECONDS;
		$last_day    = strtotime( gmdate( 'Y-m-t', $month ) . ' 00:00:00 UTC' );
		$weeks       = (int) ceil( ( $offset + (int) gmdate( 't', $month ) ) / 7 );
		$last        = $first + ( $weeks * 7 - 1 ) * DAY_IN_SECONDS;
		$days        = $this->get_days( $settings, $first, $last );
		$today       = current_time( 'Y-m-d' );
		$prev        = strtotime( gmdate( 'Y-m', $month - DAY_IN_SECONDS ) . '-01 00:00:00 UTC' );
		$next        = $last_day + DAY_IN_SECONDS;

		$this->print_base_styles();

		echo '<div class="jupiterx-listing-calendar__wrapper">';
		echo '<div class="jupiterx-listing-calendar__caption" style="display:flex;align-items:center;justify-content:space-between;gap:1em;">';
		$this->render_nav( $prev, 'prev', __( 'Previous month', 'jupiterx-core' ), '&lsaquo;' );
		echo '<div class="jupiterx-listing-calendar__title">' . esc_html( date_i18n( 'F Y', $month, true ) ) . '</div>';
		$this->render_nav( $next, 'next', __( 'Next month', 'jupiterx-core' ), '&rsaquo;' );
		echo '</div>';

		echo '<table class="jupiterx-listing-calendar"><thead><tr>';

		$short_names = 'full' === $settings['week_days_format'] ? $this->get_week_days( 'short' ) : [];

		foreach ( $this->get_week_days( $settings['week_days_format'] ) as $index => $name ) {
			echo '<th class="jupiterx-listing-calendar__weekday">';

			// Full names don't fit phones: the short name replaces them there.
			if ( $short_names ) {
				echo '<span class="jupiterx-listing-calendar__weekday-full">' . esc_html( $name ) . '</span>';
				echo '<span class="jupiterx-listing-calendar__weekday-short">' . esc_html( $short_names[ $index ] ) . '</span>';
			} else {
				echo esc_html( $name );
			}

			echo '</th>';
		}

		echo '</tr></thead><tbody>';

		for ( $index = 0; $index < $weeks * 7; $index++ ) {
			$day     = $first + $index * DAY_IN_SECONDS;
			$key     = gmdate( 'Y-m-d', $day );
			$items   = isset( $days[ $key ] ) ? $days[ $key ] : [];
			$classes = [ 'jupiterx-listing-calendar__day' ];

			if ( ! empty( $settings['hide_past_items'] ) && $key < $today ) {
				$items = [];
			}

			if ( gmdate( 'm', $day ) !== gmdate( 'm', $month ) ) {
				$classes[] = 'is-other-month';
			}

			if ( $key === $today ) {
				$classes[] = 'is-today';
			}

			if ( ! empty( $items ) ) {
				$classes[] = 'has-items';
			}

			if ( 0 === $index % 7 ) {
				echo '<tr>';
			}

			echo '<td class="' . esc_attr( implode( ' ', $classes ) ) . '">';
			echo '<div class="jupiterx-listing-calendar__date">' . esc_html( gmdate( 'j', $day ) ) . '</div>';

			if ( ! empty( $items ) && $template_id ) {
				$this->render_items( $items, $template_id );
			}

			echo '</td>';

			if ( 6 === $index % 7 ) {
				echo '</tr>';
			}
		}

		echo '</tbody></table></div>';
	}

	/**
	 * Render the Loop Item template for each post of a day.
	 *
	 * @param int[] $post_ids    Posts.
	 * @param int   $template_id Loop Item template.
	 */
	protected function render_items( array $post_ids, $template_id ) {
		global $wp_query, $post;

		if ( ! Utils::can_render_post( $template_id ) ) {
			return;
		}

		$frontend       = \Elementor\Plugin::$instance->frontend;
		$previous_post  = $post;
		$previous_query = isset( $wp_query->queried_object ) ? $wp_query->queried_object : null;

		echo '<div class="jupiterx-listing-calendar__items">';

		foreach ( $post_ids as $post_id ) {
			$post = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $post );

			$wp_query->queried_object    = $post;
			$wp_query->queried_object_id = $post_id;

			echo '<div class="jupiterx-listing-calendar__item jupiterx-loop-item jupiterx-loop-item-' . esc_attr( $post_id ) . '">';

			if ( class_exists( Loop_Grid_Module::class ) ) {
				Loop_Grid_Module::enter_embedded_loop_item_render();
			}

			try {
				echo $frontend->get_builder_content_for_display( $template_id, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} finally {
				if ( class_exists( Loop_Grid_Module::class ) ) {
					Loop_Grid_Module::leave_embedded_loop_item_render();
				}
			}

			echo '</div>';
		}

		echo '</div>';

		$post = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		if ( $post ) {
			setup_postdata( $post );
		}

		$wp_query->queried_object    = $previous_query;
		$wp_query->queried_object_id = isset( $previous_query->ID ) ? $previous_query->ID : 0;
	}
}
