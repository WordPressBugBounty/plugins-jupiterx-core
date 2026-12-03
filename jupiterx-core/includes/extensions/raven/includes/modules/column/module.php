<?php
namespace JupiterX_Core\Raven\Modules\Column;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Plugin;
use JupiterX_Core\Raven\Base\Module_base;
use Elementor\Plugin as Elementor;

class Module extends Module_Base {

	public function __construct() {
		add_action( 'elementor/element/column/layout/before_section_end', [ $this, 'extend_settings' ], 10 );
		add_action( 'elementor/frontend/column/before_render', [ $this, 'before_render' ] );
		add_action( 'elementor/element/column/section_advanced/after_section_end', [ $this, 'register_sticky_controls' ] );
	}

	/**
	 * Sticky column: the column content stays in view while the rest of its
	 * row scrolls past, and stops at the end of the row. It is CSS position:
	 * sticky on the widget wrap, which also holds the column background,
	 * border and padding, so while sticky these shrink to the content and the
	 * column Vertical Align has no effect.
	 */
	public function register_sticky_controls( $element ) {
		// Top Spacing shows when Sticky is Yes on any active device.
		$sticky_terms = [
			[
				'name' => 'raven_column_sticky',
				'value' => 'yes',
			],
		];

		foreach ( array_keys( Plugin::$instance->breakpoints->get_active_breakpoints() ) as $device ) {
			$sticky_terms[] = [
				'name' => 'raven_column_sticky_' . $device,
				'value' => 'yes',
			];
		}

		$element->start_controls_section(
			'section_raven_column_sticky',
			[
				'label' => esc_html__( 'Sticky Column', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_ADVANCED,
			]
		);

		$element->add_responsive_control(
			'raven_column_sticky',
			[
				'label' => esc_html__( 'Sticky', 'jupiterx-core' ),
				'description' => esc_html__( 'Keeps the column content in view until the end of its row. Needs a taller column next to it. While sticky, the column background follows its content.', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'options' => [
					'' => esc_html__( 'Default', 'jupiterx-core' ),
					'yes' => esc_html__( 'Yes', 'jupiterx-core' ),
					'no' => esc_html__( 'No', 'jupiterx-core' ),
				],
				'selectors_dictionary' => [
					'yes' => 'position: sticky; top: calc( var( --raven-column-sticky-top, 0px ) + var( --raven-column-sticky-admin-bar, var( --wp-admin--admin-bar--height, 0px ) ) ); align-self: flex-start;',
					'no' => 'position: relative; top: auto; align-self: auto;',
				],
				'selectors' => [
					'{{WRAPPER}} > .elementor-widget-wrap' => '{{VALUE}}',
				],
				// Registers the per-device settings on the server too (Elementor otherwise creates them only in the
				// editor), so Top Spacing's per-device conditions find them instead of raising undefined key warnings.
				'frontend_available' => true,
			]
		);

		$element->add_responsive_control(
			'raven_column_sticky_top',
			[
				'label' => esc_html__( 'Top Spacing', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'vh' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 500,
					],
				],
				'selectors' => [
					'{{WRAPPER}} > .elementor-widget-wrap' => '--raven-column-sticky-top: {{SIZE}}{{UNIT}};',
				],
				'conditions' => [
					'relation' => 'or',
					'terms' => $sticky_terms,
				],
			]
		);

		$element->end_controls_section();
	}

	public function extend_settings( $element ) {
		$element->add_control(
			'raven_link',
			[
				'label' => __( 'Link', 'jupiterx-core' ),
				'type' => 'url',
				'dynamic' => [
					'active' => true,
					'categories' => [
						'url',
					],
				],
				'placeholder' => 'https://your-link.com',
				'render_type' => 'ui',
			]
		);

		$column_order_device_args = $this->get_column_order_device_args();

		// Empty by default, so columns without a value get no CSS.
		$element->add_responsive_control(
			'raven_column_order',
			[
				'label' => __( 'Column Order', 'jupiterx-core' ),
				'description' => __( 'Changes where this column appears in its row. Set it per device, for example to show an image column first on mobile.', 'jupiterx-core' ),
				'type' => 'number',
				'min' => -100,
				'max' => 100,
				'step' => 1,
				'selectors' => $column_order_device_args['desktop']['selectors'],
				'device_args' => $column_order_device_args,
			]
		);

		$element->add_control(
			'raven_display',
			[
				'label' => __( 'Display', 'jupiterx-core' ),
				'description' => __( 'This Raven option is deprecated. Set this to <strong>Block</strong> and use Elementor <strong>Custom Positioning</strong> feature.', 'jupiterx-core' ),
				'type' => 'select',
				'options' => [
					'' => __( 'Block', 'jupiterx-core' ),
					'flex' => __( 'Flex', 'jupiterx-core' ),
				],
			]
		);

		$element->add_control(
			'raven_flex_orientation',
			[
				'label' => __( 'Content Orientation', 'jupiterx-core' ),
				'type' => 'choose',
				'default' => 'horizontal',
				'options' => [
					'horizontal' => [
						'title' => __( 'Horizontal', 'jupiterx-core' ),
						'icon' => 'eicon-ellipsis-h',
					],
					'vertical' => [
						'title' => __( 'Vertical', 'jupiterx-core' ),
						'icon' => 'eicon-editor-list-ul',
					],
				],
				'label_block' => false,
				'prefix_class' => 'raven-column-flex-',
				'condition' => [ 'raven_display' => 'flex' ],
			]
		);

		$element->add_control(
			'raven_flex_align',
			[
				'label' => __( 'Content Align', 'jupiterx-core' ),
				'type' => 'select',
				'options' => [
					'' => __( 'Default', 'jupiterx-core' ),
					'start' => __( 'Left', 'jupiterx-core' ),
					'center' => __( 'Middle', 'jupiterx-core' ),
					'end' => __( 'Right', 'jupiterx-core' ),
					'space-between' => __( 'Space Between', 'jupiterx-core' ),
					'space-evenly' => __( 'Space Evenly', 'jupiterx-core' ),
					'space-around' => __( 'Space Around', 'jupiterx-core' ),
				],
				'prefix_class' => 'raven-column-flex-',
				'condition' => [
					'raven_display' => 'flex',
					'raven_flex_orientation' => 'horizontal',
				],
			]
		);

		$element->add_control(
			'raven_flex_vertical_align',
			[
				'label' => __( 'Content Align', 'jupiterx-core' ),
				'type' => 'select',
				'options' => [
					'' => __( 'Default', 'jupiterx-core' ),
					'start' => __( 'Top', 'jupiterx-core' ),
					'center' => __( 'Middle', 'jupiterx-core' ),
					'end' => __( 'Bottom', 'jupiterx-core' ),
					'space-between' => __( 'Space Between', 'jupiterx-core' ),
					'space-evenly' => __( 'Space Evenly', 'jupiterx-core' ),
					'space-around' => __( 'Space Around', 'jupiterx-core' ),
				],
				'prefix_class' => 'raven-column-flex-',
				'condition' => [
					'raven_display' => 'flex',
					'raven_flex_orientation' => 'vertical',
				],
			]
		);

		$element->update_control(
			'content_position',
			[
				'selectors' => [
					'.elementor-bc-flex-widget {{WRAPPER}}.elementor-column:not(.raven-column-flex-vertical) .elementor-widget-wrap' => 'align-items: {{VALUE}}',
					'{{WRAPPER}}.elementor-column.elementor-element[data-element_type="column"]:not(.raven-column-flex-vertical) > .elementor-widget-wrap.elementor-element-populated' => 'align-content: {{VALUE}}; align-items: {{VALUE}};',
					'{{WRAPPER}}.elementor-column.elementor-element[data-element_type="column"].raven-column-flex-vertical > .elementor-widget-wrap.elementor-element-populated' => 'justify-content: {{VALUE}};',

				],
			]
		);

		$element->update_control(
			'align',
			[
				'selectors' => [
					'{{WRAPPER}}.elementor-column > .elementor-widget-wrap' => 'justify-content: {{VALUE}}',
					'{{WRAPPER}}.elementor-column.raven-column-flex-vertical > .elementor-widget-wrap' => 'align-content: {{VALUE}}; align-items: {{VALUE}}; flex-wrap: wrap;',
				],
			]
		);
	}

	/**
	 * Column Order selectors per device, so a value doesn't override the section's Reverse Columns elsewhere.
	 *
	 * Reverse Columns sets `order` on the first ten columns of a reversed row, only inside that device's own width
	 * range. A plain responsive rule would carry a value down to smaller devices and, being more specific, break
	 * their reverse. So each value is written per device range: on its own device it applies to every row, as
	 * before; on the devices it only inherits to, it skips rows that are reversed there.
	 *
	 * @return array Control args per device, for `device_args`.
	 */
	private function get_column_order_device_args() {
		// calc() rounds a typed decimal (1.5) to the integer `order` needs; a bare decimal is invalid and ignored.
		$own         = '{{WRAPPER}}.elementor-column';
		$declaration = 'order: calc({{VALUE}});';
		$ranges      = [];
		$widescreen  = '';

		// Smallest device first. Each max-width device gets its exact range; the smallest has no lower bound.
		foreach ( Elementor::$instance->breakpoints->get_active_breakpoints() as $device => $breakpoint ) {
			if ( 'min' === $breakpoint->get_direction() ) {
				$widescreen = $device;
				continue;
			}

			$ranges[ $device ] = empty( $ranges ) ? "({$device})" : "({$device}+)({$device})";
		}

		// Same specificity as $own, so a smaller device's own value, written after it, still wins in its range.
		$not_reversed = function( $device ) use ( $own ) {
			return $own . ':where(:not(.elementor-reverse-' . $device . ' > .elementor-container > :nth-child(-n+10)))';
		};

		$device_args = [];
		$desktop     = [];
		$smaller     = [];

		foreach ( $ranges as $device => $range ) {
			$selectors = [ $range . $own => $declaration ];

			foreach ( $smaller as $smaller_device ) {
				$selectors[ $ranges[ $smaller_device ] . $not_reversed( $smaller_device ) ] = $declaration;
			}

			$device_args[ $device ] = [ 'selectors' => $selectors ];

			$desktop[ $range . $not_reversed( $device ) ] = $declaration;

			$smaller[] = $device;
		}

		if ( $widescreen ) {
			// The desktop range can't be capped below widescreen, so there the desktop value is kept less specific
			// than Elementor's reverse rules (and than the widescreen value).
			$desktop['(desktop+).elementor-element.elementor-column:where({{WRAPPER}})'] = $declaration;

			$device_args[ $widescreen ] = [ 'selectors' => [ "({$widescreen}+){$own}" => $declaration ] ];
		} else {
			$desktop[ '(desktop+)' . $own ] = $declaration;
		}

		$device_args['desktop'] = [ 'selectors' => $desktop ];

		return $device_args;
	}

	public function before_render( \Elementor\Element_Base $element ) {
		$link = $element->get_settings_for_display( 'raven_link' );

		if ( empty( $link['url'] ) ) {
			return;
		}

		$element->add_render_attribute( '_wrapper', [
			'class' => 'raven-column-link',
			'data-raven-link' => esc_url( $link['url'], array_merge( wp_allowed_protocols(), [ 'skype', 'viber' ] ) ),
			'data-raven-link-target' => empty( $link['is_external'] ) ? '_self' : '_blank',
		] );
	}

}
