<?php
/**
 * Rating Filter widget: minimum star rating on a numeric field.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;

/**
 * A row of stars; picking N keeps items rated N or more (or exactly N).
 */
class Listing_Rating_Filter extends Base_Filter {

	public function get_name() {
		return 'raven-listing-rating-filter';
	}

	public function get_title() {
		return esc_html__( 'Rating Filter', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-listing-rating-filter';
	}

	protected function get_filter_type() {
		return 'rating';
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
				'description' => esc_html__( 'The ACF field name or meta key. For WooCommerce ratings use _wc_average_rating.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
			]
		);

		$this->add_control(
			'stars',
			[
				'label'   => esc_html__( 'Stars', 'jupiterx-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 5,
				'min'     => 1,
				'max'     => 10,
			]
		);

		$this->add_control(
			'compare',
			[
				'label'   => esc_html__( 'Show items rated', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '>=',
				'options' => [
					'>=' => esc_html__( 'At least the picked rating', 'jupiterx-core' ),
					'='  => esc_html__( 'Exactly the picked rating', 'jupiterx-core' ),
					'<=' => esc_html__( 'At most the picked rating', 'jupiterx-core' ),
				],
			]
		);

		$this->register_target_controls();

		$this->end_controls_section();

		$this->register_label_style_controls();

		$this->start_controls_section(
			'section_stars_style',
			[
				'label' => esc_html__( 'Stars', 'jupiterx-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'star_size',
			[
				'label'      => esc_html__( 'Size', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ '{{WRAPPER}} .jupiterx-listing-filter__star' => 'font-size: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'star_color',
			[
				'label'     => esc_html__( 'Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__stars' => '--jx-star-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'star_active_color',
			[
				'label'     => esc_html__( 'Selected color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__stars' => '--jx-star-active-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	public function get_query_clauses( $value ) {
		$settings = $this->get_settings();
		$key      = trim( (string) $settings['meta_key'] );
		$rating   = is_numeric( $value ) ? (float) $value : 0;

		// Ignore ratings the filter can't show (above its star count, such as 99 or 1e1).
		if ( '' === $key || $rating < 1 || $rating >= $this->get_star_count( $settings ) + 1 ) {
			return [];
		}

		$compare = in_array( $settings['compare'], [ '>=', '=', '<=' ], true ) ? $settings['compare'] : '>=';
		$stars   = floor( $rating );

		// Stars fill from the left, so an item rated 4.33 counts as a 4-star item:
		// exactly N is N to N.99, at most N is up to N.99, at least N is N or more.
		$clause = [
			'key'     => $key,
			'value'   => $stars,
			'compare' => '>=',
			'type'    => 'DECIMAL(10,2)',
		];

		if ( '=' === $compare ) {
			$clause['value']   = [ $stars, $stars + 0.99 ];
			$clause['compare'] = 'BETWEEN';
		} elseif ( '<=' === $compare ) {
			$clause['value']   = $stars + 0.99;
			$clause['compare'] = '<=';
		}

		return [ 'meta_query' => [ $clause ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * Number of stars shown (1 to 10).
	 *
	 * @param array $settings Widget settings.
	 * @return int
	 */
	private function get_star_count( array $settings ) {
		return max( 1, min( 10, absint( $settings['stars'] ) ) );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$stars    = $this->get_star_count( $settings );
		$current  = $this->get_request_value();
		$current  = is_numeric( $current ) && $current >= 1 && $current < $stars + 1 ? (int) $current : 0;

		$this->render_wrapper_start();

		echo '<div class="jupiterx-listing-filter__stars"' . $this->get_group_attributes( 'radiogroup' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_group_attributes().

		// Roving tabindex: the picked star (or the first one) is the group's tab stop; arrow keys move.
		$tab_stop = $current >= 1 && $current <= $stars ? $current : 1;

		for ( $star = 1; $star <= $stars; $star++ ) {
			printf(
				'<button type="button" class="jupiterx-listing-filter__star%1$s" data-value="%2$d" role="radio" aria-checked="%3$s" tabindex="%5$d" aria-label="%4$s">&#9733;</button>',
				$star <= $current ? ' is-active' : '',
				(int) $star,
				$star === $current ? 'true' : 'false',
				/* translators: %d: number of stars. */
				esc_attr( sprintf( _n( '%d star', '%d stars', $star, 'jupiterx-core' ), $star ) ),
				$star === $tab_stop ? 0 : -1
			);
		}

		echo '</div>';

		$this->render_wrapper_end();
	}
}
