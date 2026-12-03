<?php
/**
 * Scroll Navigation widget.
 *
 * Fixed dots on the side of the viewport that link to page sections, track the
 * section in view and can switch one section per scroll.
 *
 * @package JupiterX_Core\Raven
 */

namespace JupiterX_Core\Raven\Modules\Scroll_Navigation\Widgets;

use JupiterX_Core\Raven\Base\Base_Widget;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;

defined( 'ABSPATH' ) || die();

/**
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)
 */
class Scroll_Navigation extends Base_Widget {

	public function get_name() {
		return 'raven-scroll-navigation';
	}

	public function get_title() {
		return esc_html__( 'Scroll Navigation', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-scroll-navigation';
	}

	public function get_keywords() {
		return [ 'raven', 'jupiter', 'jupiterx', 'scroll', 'navigation', 'dots', 'one page', 'anchor', 'section' ];
	}

	protected function register_controls() {
		$this->register_items_controls();
		$this->register_settings_controls();
		$this->register_general_style_controls();
		$this->register_hint_style_controls();
		$this->register_dots_style_controls();
	}

	private function register_items_controls() {
		$this->start_controls_section(
			'section_items_data',
			[
				'label' => esc_html__( 'Items', 'jupiterx-core' ),
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'item_hint_icon',
			[
				'label' => esc_html__( 'Hint Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::ICONS,
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'item_dot_icon',
			[
				'label' => esc_html__( 'Dot Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::ICONS,
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'item_label',
			[
				'label' => esc_html__( 'Label', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'dynamic' => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'item_section_id',
			[
				'label' => esc_html__( 'Section ID', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'description' => esc_html__( 'The CSS ID of the target section (Advanced > CSS ID), without #.', 'jupiterx-core' ),
			]
		);

		$repeater->add_control(
			'item_section_invert',
			[
				'label' => esc_html__( 'Invert Under This Section', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => esc_html__( 'Yes', 'jupiterx-core' ),
				'label_off' => esc_html__( 'No', 'jupiterx-core' ),
				'return_value' => 'yes',
				'description' => esc_html__( 'Use the Invert dot style while this section is active, e.g. over a dark section.', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'item_list',
			[
				'type' => Controls_Manager::REPEATER,
				'fields' => $repeater->get_controls(),
				'default' => [
					[
						'item_label' => esc_html__( 'Section 1', 'jupiterx-core' ),
						'item_section_id' => 'section_1',
					],
					[
						'item_label' => esc_html__( 'Section 2', 'jupiterx-core' ),
						'item_section_id' => 'section_2',
					],
					[
						'item_label' => esc_html__( 'Section 3', 'jupiterx-core' ),
						'item_section_id' => 'section_3',
					],
				],
				'title_field' => '{{{ item_label }}}',
			]
		);

		$this->end_controls_section();
	}

	private function register_settings_controls() {
		$this->start_controls_section(
			'section_settings',
			[
				'label' => esc_html__( 'Settings', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'position',
			[
				'label' => esc_html__( 'Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'right',
				'options' => [
					'left' => esc_html__( 'Left', 'jupiterx-core' ),
					'right' => esc_html__( 'Right', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'offset',
			[
				'label' => esc_html__( 'Scroll Offset (px)', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'default' => 0,
				'min' => 0,
				'description' => esc_html__( 'Stops this many pixels above the section, e.g. the height of a sticky header.', 'jupiterx-core' ),
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'scroll_threshold',
			[
				'label' => esc_html__( 'Swipe Threshold (px)', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'default' => 5,
				'min' => 0,
				'description' => esc_html__( 'How far a touch swipe must move before Section Switch changes the section.', 'jupiterx-core' ),
				'condition' => [
					'full_section_switch' => 'yes',
				],
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'full_section_switch',
			[
				'label' => esc_html__( 'Section Switch', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => esc_html__( 'Yes', 'jupiterx-core' ),
				'label_off' => esc_html__( 'No', 'jupiterx-core' ),
				'return_value' => 'yes',
				'description' => esc_html__( 'Each mouse wheel or swipe moves to the next or previous section. Not applied inside the editor.', 'jupiterx-core' ),
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'full_section_switch_on_mobile',
			[
				'label' => esc_html__( 'Use Section Switch On Touch Devices', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => esc_html__( 'Yes', 'jupiterx-core' ),
				'label_off' => esc_html__( 'No', 'jupiterx-core' ),
				'return_value' => 'yes',
				'default' => 'yes',
				'condition' => [
					'full_section_switch' => 'yes',
				],
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'section_id_visibility',
			[
				'label' => esc_html__( 'Hide The Section ID From URL', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => esc_html__( 'Yes', 'jupiterx-core' ),
				'label_off' => esc_html__( 'No', 'jupiterx-core' ),
				'return_value' => 'yes',
				'description' => esc_html__( 'When off, the address bar hash follows the active section.', 'jupiterx-core' ),
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'hint_heading',
			[
				'label' => esc_html__( 'Hint', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'hint_show_type',
			[
				'label' => esc_html__( 'Show Type', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'show-active-hint',
				'options' => [
					'show-active-hint' => esc_html__( 'Show Active Hint', 'jupiterx-core' ),
					'show-hint-on-hover' => esc_html__( 'Show Hint On Hover', 'jupiterx-core' ),
					'show-all-hints' => esc_html__( 'Always Show All Hints', 'jupiterx-core' ),
				],
			]
		);

		foreach ( $this->get_hint_devices() as $device => $label ) {
			$this->add_control(
				$device . '_hint_hide',
				[
					'label' => $label,
					'type' => Controls_Manager::SWITCHER,
					'label_on' => esc_html__( 'Hide', 'jupiterx-core' ),
					'label_off' => esc_html__( 'Show', 'jupiterx-core' ),
					'return_value' => 'yes',
				]
			);
		}

		$this->end_controls_section();
	}

	private function get_hint_devices() {
		return [
			'desktop' => esc_html__( 'Hide On Desktop', 'jupiterx-core' ),
			'tablet' => esc_html__( 'Hide On Tablet', 'jupiterx-core' ),
			'mobile' => esc_html__( 'Hide On Mobile', 'jupiterx-core' ),
		];
	}

	/**
	 * Shared Border Radius / Padding / Margin dimensions control.
	 *
	 * @param string $name     Control name.
	 * @param string $label    Control label.
	 * @param string $property CSS property.
	 * @param string $selector CSS selector.
	 * @param array  $extra    Extra control args.
	 */
	private function add_dimensions_control( $name, $label, $property, $selector, $extra = [] ) {
		$this->add_responsive_control(
			$name,
			array_merge(
				[
					'label' => $label,
					'type' => Controls_Manager::DIMENSIONS,
					'size_units' => [ 'px', '%', 'em', 'custom' ],
					'selectors' => [
						$selector => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
				],
				$extra
			)
		);
	}

	private function register_general_style_controls() {
		$selector = '{{WRAPPER}} .raven-scroll-navigation';

		$this->start_controls_section(
			'section_general_style',
			[
				'label' => esc_html__( 'General', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'instance_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => $selector,
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'instance_border',
				'selector' => $selector,
			]
		);

		$this->add_dimensions_control( 'instance_border_radius', esc_html__( 'Border Radius', 'jupiterx-core' ), 'border-radius', $selector );
		$this->add_dimensions_control( 'instance_padding', esc_html__( 'Padding', 'jupiterx-core' ), 'padding', $selector );
		$this->add_dimensions_control( 'instance_margin', esc_html__( 'Margin', 'jupiterx-core' ), 'margin', $selector );

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'instance_box_shadow',
				'selector' => $selector,
			]
		);

		$this->end_controls_section();
	}

	private function register_hint_style_controls() {
		$hint  = '{{WRAPPER}} .raven-scroll-navigation__item-hint';
		$icon  = '{{WRAPPER}} .raven-scroll-navigation__icon';
		$label = '{{WRAPPER}} .raven-scroll-navigation__label';

		$this->start_controls_section(
			'section_hint_style',
			[
				'label' => esc_html__( 'Hint', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'hint_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => $hint,
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'hint_border',
				'selector' => $hint,
			]
		);

		$this->add_dimensions_control( 'hint_border_radius', esc_html__( 'Border Radius', 'jupiterx-core' ), 'border-radius', $hint );
		$this->add_dimensions_control( 'hint_padding', esc_html__( 'Padding', 'jupiterx-core' ), 'padding', $hint );

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'hint_box_shadow',
				'selector' => $hint,
			]
		);

		$this->add_control(
			'hint_icon_style',
			[
				'label' => esc_html__( 'Hint Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'hint_icon_color',
			[
				'label' => esc_html__( 'Icon Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$icon => 'color: {{VALUE}}',
					$icon . ' svg' => 'fill: {{VALUE}}',
				],
			]
		);

		$this->add_responsive_control(
			'hint_icon_size',
			[
				'label' => esc_html__( 'Icon Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 100,
					],
				],
				'selectors' => [
					$icon => 'font-size: {{SIZE}}{{UNIT}}',
				],
			]
		);

		$this->add_dimensions_control( 'hint_icon_margin', esc_html__( 'Margin', 'jupiterx-core' ), 'margin', $icon );

		$this->add_control(
			'hint_label_style',
			[
				'label' => esc_html__( 'Hint Label', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'hint_label_color',
			[
				'label' => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$label => 'color: {{VALUE}}',
				],
			]
		);

		$this->add_dimensions_control( 'hint_label_margin', esc_html__( 'Margin', 'jupiterx-core' ), 'margin', $label );
		$this->add_dimensions_control( 'hint_label_padding', esc_html__( 'Padding', 'jupiterx-core' ), 'padding', $label );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'hint_label_typography',
				'selector' => $label,
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_PRIMARY,
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_dots_style_controls() {
		$this->start_controls_section(
			'section_dots_style',
			[
				'label' => esc_html__( 'Dots', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->start_controls_tabs( 'tabs_dots_style' );

		// Over an inverted section every dot has .is-invert, the active one too. The Active selector is one
		// level more specific, so its settings win over Invert and Hover whatever order the rules are printed in.
		$states = [
			'normal' => [ esc_html__( 'Normal', 'jupiterx-core' ), 'dots', '.raven-scroll-navigation__item ' ],
			'invert' => [ esc_html__( 'Invert', 'jupiterx-core' ), 'dots_invert', '.raven-scroll-navigation__item.is-invert ' ],
			'hover' => [ esc_html__( 'Hover', 'jupiterx-core' ), 'dots_hover', '.raven-scroll-navigation__item:hover ' ],
			'active' => [ esc_html__( 'Active', 'jupiterx-core' ), 'dots_active', '.raven-scroll-navigation__inner .raven-scroll-navigation__item.is-active ' ],
		];

		foreach ( $states as $state => $args ) {
			$this->start_controls_tab(
				'tab_dots_' . $state,
				[
					'label' => $args[0],
				]
			);

			$this->add_dot_state_controls(
				$args[1],
				'{{WRAPPER}} ' . $args[2] . '.raven-scroll-navigation__dot'
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_dimensions_control(
			'dots_padding',
			esc_html__( 'Dots Padding', 'jupiterx-core' ),
			'padding',
			'{{WRAPPER}} .raven-scroll-navigation__dot',
			[ 'separator' => 'before' ]
		);

		$this->add_dimensions_control(
			'item_margin',
			esc_html__( 'Dots Margin', 'jupiterx-core' ),
			'margin',
			'{{WRAPPER}} .raven-scroll-navigation__item'
		);

		$this->end_controls_section();
	}

	/**
	 * Dot box controls for one state (normal, invert, hover, active).
	 *
	 * @param string $prefix   Control name prefix.
	 * @param string $selector Dot selector for this state.
	 */
	private function add_dot_state_controls( $prefix, $selector ) {
		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => $prefix . '_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => $selector,
			]
		);

		$this->add_control(
			$prefix . '_icon_color',
			[
				'label' => esc_html__( 'Icon Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'color: {{VALUE}}',
					$selector . ' svg' => 'fill: {{VALUE}}',
				],
			]
		);

		$this->add_responsive_control(
			$prefix . '_icon_size',
			[
				'label' => esc_html__( 'Icon Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range' => [
					'px' => [
						'min' => 5,
						'max' => 500,
					],
				],
				'selectors' => [
					$selector => 'font-size: {{SIZE}}{{UNIT}}',
					$selector . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}',
				],
			]
		);

		$this->add_responsive_control(
			$prefix . '_size',
			[
				'label' => esc_html__( 'Box Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', '%', 'custom' ],
				'range' => [
					'px' => [
						'min' => 5,
						'max' => 500,
					],
				],
				'selectors' => [
					$selector => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => $prefix . '_border',
				'selector' => $selector,
			]
		);

		$this->add_dimensions_control( $prefix . '_border_radius', esc_html__( 'Border Radius', 'jupiterx-core' ), 'border-radius', $selector );

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => $prefix . '_box_shadow',
				'selector' => $selector,
			]
		);
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = ! empty( $settings['item_list'] ) && is_array( $settings['item_list'] ) ? $settings['item_list'] : [];
		$position = 'left' === $settings['position'] ? 'left' : 'right';
		$show     = in_array( $settings['hint_show_type'], [ 'show-hint-on-hover', 'show-all-hints' ], true ) ? $settings['hint_show_type'] : 'show-active-hint';

		$this->add_render_attribute(
			'wrapper',
			[
				'class' => [
					'raven-scroll-navigation',
					'raven-scroll-navigation--position-' . $position,
					'raven-scroll-navigation--' . $show,
				],
				'role' => 'navigation',
				'aria-label' => esc_html__( 'Page sections', 'jupiterx-core' ),
			]
		);

		?>
		<div <?php echo $this->get_render_attribute_string( 'wrapper' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<div class="raven-scroll-navigation__inner">
				<?php
				$hint_classes = $this->get_hint_classes( $settings );

				foreach ( $items as $index => $item ) {
					$this->render_item( $item, $index, $hint_classes );
				}
				?>
			</div>
		</div>
		<?php
	}

	private function get_hint_classes( $settings ) {
		$classes = [ 'raven-scroll-navigation__item-hint' ];
		$map     = [
			'desktop' => 'elementor-hidden-desktop',
			'tablet' => 'elementor-hidden-tablet',
			'mobile' => 'elementor-hidden-phone',
		];

		foreach ( $map as $device => $class ) {
			if ( ! empty( $settings[ $device . '_hint_hide' ] ) && 'yes' === $settings[ $device . '_hint_hide' ] ) {
				$classes[] = $class;
			}
		}

		return implode( ' ', $classes );
	}

	private function render_item( $item, $index, $hint_classes ) {
		$key       = 'item_' . $index;
		$label     = isset( $item['item_label'] ) ? (string) $item['item_label'] : '';
		$anchor    = isset( $item['item_section_id'] ) ? ltrim( trim( (string) $item['item_section_id'] ), '#' ) : '';
		$is_invert = ! empty( $item['item_section_invert'] ) && 'yes' === $item['item_section_invert'];

		$this->add_render_attribute(
			$key,
			[
				'class' => [ 'raven-scroll-navigation__item', 'elementor-repeater-item-' . ( isset( $item['_id'] ) ? $item['_id'] : $index ) ],
				'data-anchor' => $anchor,
				'data-invert' => $is_invert ? 'yes' : 'no',
				'role' => 'button',
				'tabindex' => '0',
			]
		);

		$name = wp_strip_all_tags( $label );

		if ( '' === trim( $name ) ) {
			/* translators: %d: Position of the section in the navigation. */
			$name = sprintf( esc_html__( 'Go to section %d', 'jupiterx-core' ), $index + 1 );
		}

		$this->add_render_attribute( $key, 'aria-label', $name );

		?>
		<div <?php echo $this->get_render_attribute_string( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<div class="raven-scroll-navigation__dot"><?php $this->render_icon( $item, 'item_dot_icon', 'raven-scroll-navigation__dot-icon' ); ?></div>
			<div class="<?php echo esc_attr( $hint_classes ); ?>">
				<?php
				$this->render_icon( $item, 'item_hint_icon', 'raven-scroll-navigation__icon' );

				if ( '' !== $label ) {
					echo '<span class="raven-scroll-navigation__label">' . wp_kses_post( $label ) . '</span>';
				}
				?>
			</div>
		</div>
		<?php
	}

	private function render_icon( $item, $name, $class ) {
		if ( empty( $item[ $name ]['value'] ) ) {
			return;
		}

		echo '<span class="' . esc_attr( $class ) . ' raven-scroll-navigation__icon-wrap">';
		Icons_Manager::render_icon( $item[ $name ], [ 'aria-hidden' => 'true' ] );
		echo '</span>';
	}
}
