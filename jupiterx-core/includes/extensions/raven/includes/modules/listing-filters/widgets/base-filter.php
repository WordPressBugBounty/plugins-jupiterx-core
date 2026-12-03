<?php
/**
 * Base class for Listing Filters widgets.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Modules\Listing_Filters\Classes\Filters_Manager;
use JupiterX_Core\Raven\Modules\Listing_Filters\Module;

/**
 * Shared target, behavior and label controls, front-end config and asset dependencies.
 *
 * @SuppressWarnings(PHPMD.NumberOfChildren)
 */
abstract class Base_Filter extends Base_Widget {

	/**
	 * Front-end type: choices, range, search, sort, apply or active.
	 *
	 * @return string
	 */
	abstract protected function get_filter_type();

	public function get_script_depends() {
		return [ Module::SCRIPT_HANDLE ];
	}

	public function get_style_depends() {
		return [ Module::SCRIPT_HANDLE ];
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), [ 'listing', 'filter', 'loop', 'grid', 'search' ] );
	}

	/**
	 * Query clauses for a request value.
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
	 *
	 * @param string $value Value from the URL or the AJAX request.
	 * @return array{tax_query?: array, meta_query?: array, date_query?: array, args?: array}
	 */
	public function get_query_clauses( $value ) {
		return [];
	}

	/**
	 * Value of this filter in the current request.
	 *
	 * @return string
	 */
	protected function get_request_value() {
		return Filters_Manager::get_request_value( $this->get_id() );
	}

	/**
	 * Target grid and behavior controls.
	 *
	 * @param bool $with_apply_on Whether the filter can wait for the Apply button.
	 */
	protected function register_target_controls( $with_apply_on = true ) {
		$this->add_control(
			'target_grid',
			[
				'label'       => esc_html__( 'Loop Grid ID', 'jupiterx-core' ),
				'description' => esc_html__( 'Element ID or CSS ID (Advanced tab) of the Loop Grid to filter. Leave empty to use the first Loop Grid on the page.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'abc1234',
				'separator'   => 'before',
			]
		);

		if ( ! $with_apply_on ) {
			return;
		}

		$this->add_control(
			'apply_on',
			[
				'label'   => esc_html__( 'Apply', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'change',
				'options' => [
					'change' => esc_html__( 'When the value changes', 'jupiterx-core' ),
					'button' => esc_html__( 'With the Apply Filters button', 'jupiterx-core' ),
				],
			]
		);
	}

	/**
	 * Label controls.
	 */
	protected function register_label_controls() {
		$this->add_control(
			'label',
			[
				'label'       => esc_html__( 'Label', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
			]
		);
	}

	/**
	 * Label style section.
	 */
	protected function register_label_style_controls() {
		$this->start_controls_section(
			'section_label_style',
			[
				'label'     => esc_html__( 'Label', 'jupiterx-core' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [ 'label!' => '' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .jupiterx-listing-filter__label',
			]
		);

		$this->add_control(
			'label_color',
			[
				'label'     => esc_html__( 'Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__label' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'label_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ '{{WRAPPER}} .jupiterx-listing-filter__label' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style controls for an input-like box (select, text and number inputs).
	 *
	 * @param string $prefix    Control name prefix.
	 * @param string $label     Section label.
	 * @param string $selector  CSS selector inside the wrapper.
	 * @param array  $condition Section condition.
	 * @param bool   $with_size Whether to add width and height controls.
	 */
	protected function register_field_style_controls( $prefix, $label, $selector, array $condition = [], $with_size = false ) {
		$this->start_controls_section(
			'section_' . $prefix . '_style',
			[
				'label'     => $label,
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			]
		);

		$selector = '{{WRAPPER}} ' . $selector;

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => $prefix . '_typography',
				'selector' => $selector,
			]
		);

		$this->add_control(
			$prefix . '_color',
			[
				'label'     => esc_html__( 'Text color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			$prefix . '_background',
			[
				'label'     => esc_html__( 'Background color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => $prefix . '_border',
				'selector' => $selector,
			]
		);

		$this->add_responsive_control(
			$prefix . '_radius',
			[
				'label'      => esc_html__( 'Border radius', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors'  => [ $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			$prefix . '_padding',
			[
				'label'      => esc_html__( 'Padding', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		if ( $with_size ) {
			$this->add_responsive_control(
				$prefix . '_width',
				[
					'label'      => esc_html__( 'Width', 'jupiterx-core' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'px', '%', 'em' ],
					'range'      => [
						'px' => [
							'min' => 20,
							'max' => 500,
						],
					],
					'selectors'  => [ $selector => 'width: {{SIZE}}{{UNIT}};' ],
				]
			);

			$this->add_responsive_control(
				$prefix . '_height',
				[
					'label'      => esc_html__( 'Height', 'jupiterx-core' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'px', 'em' ],
					'range'      => [
						'px' => [
							'min' => 20,
							'max' => 100,
						],
					],
					'selectors'  => [ $selector => 'height: {{SIZE}}{{UNIT}};' ],
				]
			);
		}

		$this->end_controls_section();
	}

	/**
	 * Style section for checkbox and radio options.
	 *
	 * @param array  $condition         Section condition.
	 * @param string $direction_default Default direction; empty outputs no CSS until set.
	 */
	protected function register_options_style_controls( array $condition, $direction_default = 'column' ) {
		$this->start_controls_section(
			'section_options_style',
			[
				'label'     => esc_html__( 'Options', 'jupiterx-core' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			]
		);

		$directions = [
			'column' => esc_html__( 'Vertical', 'jupiterx-core' ),
			'row'    => esc_html__( 'Horizontal', 'jupiterx-core' ),
		];

		if ( '' === $direction_default ) {
			$directions = [ '' => esc_html__( 'Default', 'jupiterx-core' ) ] + $directions;
		}

		$this->add_responsive_control(
			'options_direction',
			[
				'label'     => esc_html__( 'Direction', 'jupiterx-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => $direction_default,
				'options'   => $directions,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__options' => 'flex-direction: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'options_gap',
			[
				'label'      => esc_html__( 'Gap', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ '{{WRAPPER}} .jupiterx-listing-filter__options' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'options_typography',
				'selector' => '{{WRAPPER}} .jupiterx-listing-filter__option',
			]
		);

		$this->add_control(
			'options_color',
			[
				'label'     => esc_html__( 'Text color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__option' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'options_accent',
			[
				'label'     => esc_html__( 'Checked color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__option input' => 'accent-color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'options_input_size',
			[
				'label'      => esc_html__( 'Box size', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 10,
						'max' => 40,
					],
				],
				'selectors'  => [ '{{WRAPPER}} .jupiterx-listing-filter__option input' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style section for a button: typography, normal and hover colors, border, radius and padding.
	 *
	 * @param string $button    Button key: control name prefix and `jupiterx-listing-filter__{key}` class.
	 * @param string $label     Section label.
	 * @param array  $condition Section condition.
	 */
	protected function register_button_style_controls( $button, $label, array $condition = [] ) {
		$this->start_controls_section(
			'section_' . $button . '_style',
			[
				'label'     => $label,
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			]
		);

		$selector = '{{WRAPPER}} .jupiterx-listing-filter__' . $button;

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => $button . '_typography',
				'selector' => $selector,
			]
		);

		$this->start_controls_tabs( $button . '_tabs' );

		foreach ( [
			'normal' => [ esc_html__( 'Normal', 'jupiterx-core' ), $selector ],
			'hover'  => [ esc_html__( 'Hover', 'jupiterx-core' ), $selector . ':hover' ],
		] as $state => $data ) {
			$this->start_controls_tab( $button . '_tab_' . $state, [ 'label' => $data[0] ] );

			$this->add_control(
				$button . '_' . $state . '_color',
				[
					'label'     => esc_html__( 'Text color', 'jupiterx-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $data[1] => 'color: {{VALUE}};' ],
				]
			);

			$this->add_control(
				$button . '_' . $state . '_background',
				[
					'label'     => esc_html__( 'Background color', 'jupiterx-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $data[1] => 'background-color: {{VALUE}};' ],
				]
			);

			$this->add_control(
				$button . '_' . $state . '_border_color',
				[
					'label'     => esc_html__( 'Border color', 'jupiterx-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $data[1] => 'border-color: {{VALUE}};' ],
				]
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => $button . '_border',
				'selector'  => $selector,
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			$button . '_radius',
			[
				'label'      => esc_html__( 'Border radius', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors'  => [ $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			$button . '_padding',
			[
				'label'      => esc_html__( 'Padding', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Settings the front-end script needs.
	 *
	 * @return array
	 */
	protected function get_filter_config() {
		$settings = $this->get_settings_for_display();

		return [
			'id'      => $this->get_id(),
			'type'    => $this->get_filter_type(),
			'target'  => Filters_Manager::normalize_target( isset( $settings['target_grid'] ) ? $settings['target_grid'] : '' ),
			'applyOn' => ! empty( $settings['apply_on'] ) ? $settings['apply_on'] : 'change',
			'label'   => isset( $settings['label'] ) ? wp_strip_all_tags( $settings['label'] ) : '',
		];
	}

	/**
	 * Open the filter wrapper.
	 *
	 * @param array $extra_config Extra front-end settings.
	 * @param array $classes      Extra classes.
	 */
	protected function render_wrapper_start( array $extra_config = [], array $classes = [] ) {
		$config = array_merge( $this->get_filter_config(), $extra_config );

		$this->add_render_attribute(
			'filter',
			[
				'class'          => array_merge( [ 'jupiterx-listing-filter', 'jupiterx-listing-filter--' . $this->get_filter_type() ], $classes ),
				'data-jx-filter' => wp_json_encode( $config ),
			]
		);

		echo '<div ' . $this->get_render_attribute_string( 'filter' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$label = $this->get_settings_for_display( 'label' );

		if ( ! empty( $label ) ) {
			echo '<div class="jupiterx-listing-filter__label" id="' . esc_attr( $this->get_label_id() ) . '">' . esc_html( $label ) . '</div>';
		}
	}

	/**
	 * ID of the label element.
	 *
	 * @return string
	 */
	protected function get_label_id() {
		return 'jupiterx-listing-filter-label-' . $this->get_id();
	}

	/**
	 * Role and accessible name of a group of options: the label, or the widget title without one.
	 *
	 * @param string $role ARIA role (group or radiogroup).
	 * @return string Escaped attributes with a leading space.
	 */
	protected function get_group_attributes( $role = 'group' ) {
		$label = $this->get_settings_for_display( 'label' );
		$name  = ! empty( $label )
			? ' aria-labelledby="' . esc_attr( $this->get_label_id() ) . '"'
			: ' aria-label="' . esc_attr( $this->get_title() ) . '"';

		return ' role="' . esc_attr( $role ) . '"' . $name;
	}

	/**
	 * Close the filter wrapper.
	 */
	protected function render_wrapper_end() {
		echo '</div>';
	}
}
