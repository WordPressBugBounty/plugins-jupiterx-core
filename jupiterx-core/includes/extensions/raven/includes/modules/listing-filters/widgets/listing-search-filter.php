<?php
/**
 * Search Filter widget: keyword search on a Loop Grid.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Searches titles and content, or one or more custom fields.
 */
class Listing_Search_Filter extends Base_Filter {

	public function get_name() {
		return 'raven-listing-search-filter';
	}

	public function get_title() {
		return esc_html__( 'Search Filter', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-listing-search-filter';
	}

	protected function get_filter_type() {
		return 'search';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_filter',
			[ 'label' => esc_html__( 'Filter', 'jupiterx-core' ) ]
		);

		$this->register_label_controls();

		$this->add_control(
			'search_in',
			[
				'label'   => esc_html__( 'Search in', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'keyword',
				'options' => [
					'keyword' => esc_html__( 'Title and content', 'jupiterx-core' ),
					'meta'    => esc_html__( 'Custom fields', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'meta_keys',
			[
				'label'       => esc_html__( 'Field names', 'jupiterx-core' ),
				'description' => esc_html__( 'ACF field names or meta keys, separated by commas.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => [ 'search_in' => 'meta' ],
			]
		);

		$this->add_control(
			'placeholder',
			[
				'label'   => esc_html__( 'Placeholder', 'jupiterx-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Search…', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'search_as_you_type',
			[
				'label'        => esc_html__( 'Search as you type', 'jupiterx-core' ),
				'description'  => esc_html__( 'Otherwise the search runs on Enter or with the button.', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => [ 'apply_on' => 'change' ],
			]
		);

		$this->add_control(
			'show_button',
			[
				'label'        => esc_html__( 'Search button', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => [ 'apply_on' => 'change' ],
			]
		);

		$this->add_control(
			'button_text',
			[
				'label'     => esc_html__( 'Button text', 'jupiterx-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Search', 'jupiterx-core' ),
				'condition' => [
					'apply_on'    => 'change',
					'show_button' => 'yes',
				],
			]
		);

		$this->register_target_controls();

		$this->end_controls_section();

		$this->register_label_style_controls();
		$this->register_field_style_controls( 'input', esc_html__( 'Input', 'jupiterx-core' ), '.jupiterx-listing-filter__input' );
		$this->register_submit_style_controls();
	}

	private function register_submit_style_controls() {
		$this->start_controls_section(
			'section_button_style',
			[
				'label'     => esc_html__( 'Button', 'jupiterx-core' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'apply_on'    => 'change',
					'show_button' => 'yes',
				],
			]
		);

		$selector = '{{WRAPPER}} .jupiterx-listing-filter__submit';

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'button_typography',
				'selector' => $selector,
			]
		);

		$this->add_control(
			'button_color',
			[
				'label'     => esc_html__( 'Text color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'button_background',
			[
				'label'     => esc_html__( 'Background color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'button_padding',
			[
				'label'      => esc_html__( 'Padding', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'button_radius',
			[
				'label'      => esc_html__( 'Border radius', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors'  => [ $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	public function get_query_clauses( $value ) {
		$settings = $this->get_settings();
		$value    = trim( (string) $value );

		if ( '' === $value ) {
			return [];
		}

		if ( 'meta' !== $settings['search_in'] ) {
			return [ 'args' => [ 's' => $value ] ];
		}

		$keys = array_filter( array_map( 'trim', explode( ',', (string) $settings['meta_keys'] ) ), 'strlen' );

		if ( empty( $keys ) ) {
			return [];
		}

		$group = [ 'relation' => 'OR' ];

		foreach ( $keys as $key ) {
			$group[] = [
				'key'     => $key,
				'value'   => $value,
				'compare' => 'LIKE',
			];
		}

		return [ 'meta_query' => [ $group ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$apply_on = ! empty( $settings['apply_on'] ) ? $settings['apply_on'] : 'change';
		$button   = 'change' === $apply_on && ! empty( $settings['show_button'] );

		$this->render_wrapper_start( [ 'live' => 'change' === $apply_on && ! empty( $settings['search_as_you_type'] ) ] );

		echo '<form class="jupiterx-listing-filter__search" role="search">';

		printf(
			'<input type="search" class="jupiterx-listing-filter__input" value="%1$s" placeholder="%2$s" aria-label="%3$s">',
			esc_attr( $this->get_request_value() ),
			esc_attr( $settings['placeholder'] ),
			esc_attr( ! empty( $settings['label'] ) ? wp_strip_all_tags( $settings['label'] ) : $settings['placeholder'] )
		);

		if ( $button ) {
			echo '<button type="submit" class="jupiterx-listing-filter__submit">' . esc_html( $settings['button_text'] ) . '</button>';
		}

		echo '</form>';

		$this->render_wrapper_end();
	}
}
