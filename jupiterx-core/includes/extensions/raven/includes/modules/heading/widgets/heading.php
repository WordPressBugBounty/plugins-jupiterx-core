<?php
namespace JupiterX_Core\Raven\Modules\Heading\Widgets;

use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Utils;
use JupiterX_Core\Raven\Modules\Heading\Module;
use Elementor\Utils as ElementorUtils;

defined( 'ABSPATH' ) || die();

class Heading extends Base_Widget {


	public function get_name() {
		return 'raven-heading';
	}

	public function get_title() {
		return __( 'Heading', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-heading';
	}

	protected function register_controls() {
		$this->register_section_content();
		$this->register_section_settings();
		$this->register_section_heading();
		$this->register_section_first_part();
		$this->register_section_second_part();
		$this->register_section_ornaments();
	}

	private function register_section_content() {
		$this->start_controls_section(
			'section_content',
			[
				'label' => __( 'Content', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'title',
			[
				'label' => __( 'Title', 'jupiterx-core' ),
				'type' => 'textarea',
				'placeholder' => __( 'Enter your title', 'jupiterx-core' ),
				'default' => __( 'Add your text heading here', 'jupiterx-core' ),
				'dynamic' => [
					'active' => true,
				],
			]
		);

		// Two-tone heading. Empty by default, so existing headings render as before.
		$this->add_control(
			'title_second',
			[
				'label' => __( 'Second Part', 'jupiterx-core' ),
				'description' => __( 'Optional. Shown after the title with its own style, for two-tone headings.', 'jupiterx-core' ),
				'type' => 'textarea',
				'rows' => 2,
				'placeholder' => __( 'Enter the second part', 'jupiterx-core' ),
				'default' => '',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$this->add_control(
			'link',
			[
				'label' => __( 'Link', 'jupiterx-core' ),
				'type' => 'url',
				'placeholder' => __( 'Enter your web address', 'jupiterx-core' ),
				'default' => [
					'url' => '',
				],
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_settings() {
		$this->start_controls_section(
			'section_settings',
			[
				'label' => __( 'Settings', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'html_tag',
			[
				'label' => __( 'HTML Tag', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'h2',
				'options' => [
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'h6' => 'H6',
					'div' => 'div',
					'span' => 'span',
					'p' => 'p',
				],
			]
		);

		$this->add_control(
			'title_parts_layout',
			[
				'label' => __( 'Parts Layout', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'inline',
				'options' => [
					'inline' => __( 'Inline', 'jupiterx-core' ),
					'block' => __( 'Stacked', 'jupiterx-core' ),
				],
				'selectors' => [
					'{{WRAPPER}} .raven-heading-title, {{WRAPPER}} .raven-heading-title-inner, {{WRAPPER}} .raven-heading-title-second' => 'display: {{VALUE}};',
				],
				// The render reads it (and Space Between Parts depends on it), so Elementor must not drop it as a style-only control on the frontend.
				'render_type' => 'template',
				'condition' => [
					'title_second!' => '',
				],
			]
		);

		$this->add_control(
			'title_parts_space',
			[
				'label' => __( 'Space Between Parts', 'jupiterx-core' ),
				'type' => 'switcher',
				'label_off' => __( 'No', 'jupiterx-core' ),
				'label_on' => __( 'Yes', 'jupiterx-core' ),
				'default' => 'yes',
				'condition' => [
					'title_second!' => '',
					'title_parts_layout' => 'inline',
				],
			]
		);

		$this->add_control(
			'show_ornaments',
			[
				'label' => __( 'Ornaments', 'jupiterx-core' ),
				'type' => 'switcher',
				'label_off' => __( 'Hide', 'jupiterx-core' ),
				'label_on' => __( 'Show', 'jupiterx-core' ),
				'default' => 'no',
			]
		);

		$this->end_controls_section();
	}

	private function register_section_heading() {
		$this->start_controls_section(
			'section_heading',
			[
				'label' => __( 'Heading', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_group_control(
			'raven-text-background',
			[
				'name' => 'title_color',
				'fields_options' => [
					'background' => [
						'label' => __( 'Color Type', 'jupiterx-core' ),
						'default' => Module::get_default_value(),
					],
				],
				'selector' => '{{WRAPPER}} .raven-heading-title, {{WRAPPER}} .raven-heading-title-inner',
			]
		);

		/**
		 * Use HIDDEN control to hack style.
		 */
		$this->add_control(
			'title_color_styles',
			[
				'type' => 'hidden',
				'default' => 'styles',
				'selectors' => [
					'{{WRAPPER}} .raven-heading-title' => '-webkit-background-clip: text; background-clip: text; color: transparent;',
				],
				'condition' => [
					'title_color_background' => 'gradient',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'title_typography',
				'scheme' => '1',
				'selector' => '{{WRAPPER}} .raven-heading, {{WRAPPER}} .raven-heading a',
			]
		);

		$this->add_group_control(
			'text-shadow',
			[
				'name' => 'title_text_shadow_gradient',
				'selector' => '{{WRAPPER}} .raven-heading-title-inner::after',
				'condition' => [
					'title_color_background' => 'gradient',
				],
			]
		);

		$this->add_group_control(
			'text-shadow',
			[
				'name' => 'title_text_shadow',
				'selector' => '{{WRAPPER}} .raven-heading',
				'condition' => [
					'title_color_background' => 'solid',
				],
			]
		);

		$this->add_responsive_control(
			'title_align',
			[
				'label' => __( 'Alignment', 'jupiterx-core' ),
				'type' => 'choose',
				'default' => Utils::get_direction( 'left' ),
				'prefix_class' => 'elementor%s-align-',
				'options' => [
					'left' => [
						'title' => __( 'Left', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => __( 'Center', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-center',
					],
					'right' => [
						'title' => __( 'Right', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-right',
					],
					'justify' => [
						'title' => __( 'Justify', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-justify',
					],
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_first_part() {
		$this->start_controls_section(
			'section_first_part',
			[
				'label' => __( 'First Part', 'jupiterx-core' ),
				'tab' => 'style',
				'condition' => [
					'title_second!' => '',
				],
			]
		);

		$this->add_group_control(
			'background',
			[
				'name' => 'first_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-heading-has-second .raven-heading-title',
			]
		);

		$this->add_responsive_control(
			'first_padding',
			[
				'label' => __( 'Padding', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-heading-has-second .raven-heading-title' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'first_margin',
			[
				'label' => __( 'Margin', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-heading-has-second .raven-heading-title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			'border',
			[
				'name' => 'first_border',
				'selector' => '{{WRAPPER}} .raven-heading-has-second .raven-heading-title',
			]
		);

		$this->add_responsive_control(
			'first_border_radius',
			[
				'label' => __( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-heading-has-second .raven-heading-title' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_second_part() {
		$this->start_controls_section(
			'section_second_part',
			[
				'label' => __( 'Second Part', 'jupiterx-core' ),
				'tab' => 'style',
				'condition' => [
					'title_second!' => '',
				],
			]
		);

		$this->add_control(
			'second_color',
			[
				'label' => __( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-heading-title-second' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'second_typography',
				'selector' => '{{WRAPPER}} .raven-heading .raven-heading-title-second',
			]
		);

		$this->add_group_control(
			'text-shadow',
			[
				'name' => 'second_text_shadow',
				'selector' => '{{WRAPPER}} .raven-heading-title-second',
			]
		);

		$this->add_group_control(
			'background',
			[
				'name' => 'second_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-heading-title-second',
			]
		);

		$this->add_responsive_control(
			'second_padding',
			[
				'label' => __( 'Padding', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-heading-title-second' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'second_margin',
			[
				'label' => __( 'Margin', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', 'em', '%' ],
				'allowed_dimensions' => 'all',
				'selectors' => [
					'{{WRAPPER}} .raven-heading-title-second' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			'border',
			[
				'name' => 'second_border',
				'selector' => '{{WRAPPER}} .raven-heading-title-second',
			]
		);

		$this->add_responsive_control(
			'second_border_radius',
			[
				'label' => __( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-heading-title-second' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_ornaments() {
		$this->start_controls_section(
			'section_ornaments',
			[
				'label' => __( 'Ornaments', 'jupiterx-core' ),
				'tab' => 'style',
				'condition' => [
					'show_ornaments' => 'yes',
				],
			]
		);

		$this->add_control(
			'ornament_type',
			[
				'label' => __( 'Ornament Style', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'rovi-single',
				'options' => [
					'rovi-single' => __( 'Rovi Single', 'jupiterx-core' ),
					'rovi-double' => __( 'Rovi Double', 'jupiterx-core' ),
					'norman-single' => __( 'Norman Single', 'jupiterx-core' ),
					'norman-double' => __( 'Norman Double', 'jupiterx-core' ),
					'norman-short-single' => __( 'Norman Short Single', 'jupiterx-core' ),
					'norman-short-double' => __( 'Norman Short Double', 'jupiterx-core' ),
					'lemo-single' => __( 'Lemo Single', 'jupiterx-core' ),
					'lemo-double' => __( 'Lemo Double', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'ornament_thickness',
			[
				'label' => __( 'Thickness', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'default' => [ '30px' ],
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 8,
					],
				],
				// @codingStandardsIgnoreStart
				'selectors' => [
					'{{WRAPPER}} .raven-heading-lemo-double .raven-heading-title:before' => 'width: 100%; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading-lemo-double .raven-heading-title:after' => 'width: 100%; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading:before' => 'border-width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading:after' => 'border-width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading-title' => 'border-width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading-title' => 'border-width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading-title:before' => 'width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading-title:after' => 'width: {{SIZE}}{{UNIT}};',
					// Two-tone headings: the ornament is on the parts wrapper.
					'{{WRAPPER}} .raven-heading-parts' => 'border-width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading-parts:before' => 'width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading-parts:after' => 'width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading-lemo-double .raven-heading-parts:before' => 'width: 100%; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-heading-lemo-double .raven-heading-parts:after' => 'width: 100%; height: {{SIZE}}{{UNIT}};',
				],
				// @codingStandardsIgnoreEnd
			]
		);

		$this->add_control(
			'ornament_color',
			[
				'label' => __( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				// @codingStandardsIgnoreStart
				'selectors' => [
					'{{WRAPPER}} .raven-heading:before' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .raven-heading:after' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .raven-heading-title' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .raven-heading-title' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .raven-heading-title:before' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .raven-heading-title:after' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .raven-heading-parts' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .raven-heading-parts:before' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .raven-heading-parts:after' => 'background-color: {{VALUE}};',
				],
				// @codingStandardsIgnoreEnd
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		if ( empty( $settings['title'] ) ) {
			return;
		}

		$raven_animated_gradient = '';

		if ( array_key_exists( 'raven_animated_gradient_enable', $settings ) && 'yes' === $settings['raven_animated_gradient_enable'] ) {
			$raven_animated_gradient = 'raven-animated-gradient';

			$color_list = $settings['raven_animated_gradient_color_list'];
			$speed      = '';
			$direction  = '';

			if ( array_key_exists( 'raven_animated_gradient_direction', $settings ) ) {
				$direction = $settings['raven_animated_gradient_direction'];
			}

			if ( array_key_exists( 'raven_animated_gradient_speed', $settings ) ) {
				$speed = $settings['raven_animated_gradient_speed']['size'] . 's';
			}

			$animated_gradient_attributes = Utils::get_animated_gradient_attributes( $direction, $color_list );

			$data_background_size = $animated_gradient_attributes['data_background_size'];
			$data_animation_name  = $animated_gradient_attributes['data_animation_name'];
			$angle                = $animated_gradient_attributes['angle'];

			$color = [];
			$count = count( $color_list );

			for ( $i = 0; $i < $count; $i++ ) {
				$color[ $i ] = $color_list[ $i ]['raven_animated_gradient_color'];
			}

			array_push( $color, $color_list[0]['raven_animated_gradient_color'] );

			if ( ! empty( $color_list[1] ) ) {
				array_push( $color, $color_list[1]['raven_animated_gradient_color'] );
			}

			$color   = implode( ',', $color );
			$element = 'title';

			if ( isset( $settings['title_color_background'] ) && 'gradient' === $settings['title_color_background'] ) {
				$element = 'title-inner';
			}

			$this->add_render_attribute( $element, 'data-color', $color );
			$this->add_render_attribute( $element, 'data-angle', $angle );
			$this->add_render_attribute( $element, 'data-speed', $speed );
			$this->add_render_attribute( $element, 'data-animation-name', $data_animation_name );
			$this->add_render_attribute( $element, 'data-background-size', $data_background_size );
		}

		$this->add_render_attribute( 'heading', 'class', 'raven-heading raven-heading-' . $settings['html_tag'] );

		$this->add_render_attribute( 'title', 'class', 'raven-heading-title ' . $raven_animated_gradient );

		if ( 'yes' === $settings['show_ornaments'] ) {
			$this->add_render_attribute( 'heading', 'class', 'raven-heading-' . $settings['ornament_type'] );
		}

		$title_html = $this->get_title_part( $settings['title'] );

		if ( isset( $settings['title_color_background'] ) && 'gradient' === $settings['title_color_background'] ) {
			$this->add_render_attribute( 'title-inner', 'class', 'raven-heading-title-inner elementor-inline-editing ' . $raven_animated_gradient );

			$this->add_render_attribute( 'title-inner', 'data-text', esc_html( $settings['title'] ) );

			$this->add_render_attribute( 'title-inner', 'data-elementor-setting-key', 'title' );

			$title_html = '<span ' . $this->get_render_attribute_string( 'title-inner' ) . '>' . $title_html . '</span>';
		} else {
			$this->add_inline_editing_attributes( 'title' );
		}

		$title_html = '<span ' . $this->get_render_attribute_string( 'title' ) . '>' . $title_html . '</span>';

		if ( ! empty( $settings['title_second'] ) ) {
			$this->add_render_attribute( 'heading', 'class', 'raven-heading-has-second' );
			$this->add_render_attribute( 'title_second', 'class', 'raven-heading-title-second' );
			$this->add_inline_editing_attributes( 'title_second', 'none' );

			// Animated Gradient covers the whole heading, so the second part gets it
			// too, unless it has its own colour, background or text shadow.
			if ( ! empty( $raven_animated_gradient ) && ! $this->is_second_part_styled( $settings ) ) {
				$this->add_render_attribute( 'title_second', 'class', $raven_animated_gradient );
			}

			$parts_layout = isset( $settings['title_parts_layout'] ) ? $settings['title_parts_layout'] : 'inline';
			$parts_space  = isset( $settings['title_parts_space'] ) ? $settings['title_parts_space'] : 'yes';

			if ( 'inline' === $parts_layout && 'yes' === $parts_space ) {
				$title_html .= ' ';
			}

			$title_html .= '<span ' . $this->get_render_attribute_string( 'title_second' ) . '>' . $this->get_title_part( $settings['title_second'] ) . '</span>';

			// One wrapper for both parts, so ornaments wrap the whole heading.
			$title_html = '<span class="raven-heading-parts">' . $title_html . '</span>';
		}

		if ( ! empty( $settings['link']['url'] ) ) {
			$this->add_render_attribute( 'url', 'href', esc_url( $settings['link']['url'], array_merge( wp_allowed_protocols(), [ 'skype', 'viber' ] ) ) );

			$this->render_link_properties( $this, $settings['link'], 'url' );

			$title_html = sprintf(
				'<a %1$s>%2$s</a>',
				$this->get_render_attribute_string( 'url' ),
				$title_html
			);
		}

		$heading_html = sprintf(
			'<%1$s %2$s>%3$s</%1$s>',
			ElementorUtils::validate_html_tag( $settings['html_tag'] ),
			$this->get_render_attribute_string( 'heading' ),
			$title_html
		);
		?>
		<div class="raven-widget-wrapper"><?php ElementorUtils::print_unescaped_internal_string( $heading_html ); ?></div>
		<?php
	}

	/**
	 * Whether the Second Part has its own colour, background or text shadow,
	 * which Animated Gradient would cover.
	 *
	 * @param array $settings Widget settings.
	 * @return bool
	 */
	private function is_second_part_styled( $settings ) {
		$globals    = isset( $settings['__globals__'] ) && is_array( $settings['__globals__'] ) ? $settings['__globals__'] : [];
		$background = isset( $settings['second_background_background'] ) ? $settings['second_background_background'] : '';

		if ( ! empty( $settings['second_color'] ) || ! empty( $globals['second_color'] ) ) {
			return true;
		}

		if ( 'gradient' === $background || ( 'classic' === $background && ( ! empty( $settings['second_background_color'] ) || ! empty( $globals['second_background_color'] ) ) ) ) {
			return true;
		}

		return isset( $settings['second_text_shadow_text_shadow_type'] ) && 'yes' === $settings['second_text_shadow_text_shadow_type'];
	}

	/**
	 * A title part as saved. Elementor runs wp_kses_post on saved data for users without
	 * unfiltered_html since 2.6.0; on older versions the title is sanitized here instead.
	 *
	 * @param string $value Title part.
	 * @return string
	 */
	private function get_title_part( $value ) {
		if ( version_compare( ELEMENTOR_VERSION, '2.6.0', '<' ) ) {
			return wp_kses_post( $value );
		}

		return $value;
	}

	protected function content_template() {
		?>
		<#
		raven_animated_gradient = '';

		if ( 'yes' === settings.raven_animated_gradient_enable ) {
			raven_animated_gradient = 'raven-animated-gradient';

			color_list = settings.raven_animated_gradient_color_list;
			angle = '';
			speed = '';

			if ( settings.raven_animated_gradient_direction ) {
				direction = settings.raven_animated_gradient_direction;
			}

			if ( settings.raven_animated_gradient_speed ) {
				speed = settings.raven_animated_gradient_speed.size + 's';
			}

			background_size_color_count = ( color_list.length + 1 ) * 100;

			if ( 'left' === direction ) {
				background = background_size_color_count + '%' + ' 100%';
				animation  = 'AnimatedGradientBgLeft';
				angle      = '90deg';
			} else if ( 'right' == direction ) {
				background = background_size_color_count + '%' + ' 100%';
				animation  = 'AnimatedGradientBgRight';
				angle      = '90deg';
			} else if ( 'up' == direction ) {
				background = '100% ' + background_size_color_count + '%';
				animation  = 'AnimatedGradientBgUp';
				angle      = '0deg';
			} else if ( 'down' == direction ) {
				background = '100% ' + background_size_color_count + '%';
				animation  = 'AnimatedGradientBgDown';
				angle      = '0deg';
			}

			var color = [];
			var i = 0;
			_.each(color_list , function(color_list){
					color[i] = color_list.raven_animated_gradient_color;
					i = i+1;
			});

			color.push( color_list[0].raven_animated_gradient_color, color_list[1].raven_animated_gradient_color );

			color   = color.join();
			element = 'title';

			if ( 'gradient' === settings.title_color_background ) {
				element = 'title-inner';
			}

			view.addRenderAttribute( element, 'data-color', color );
			view.addRenderAttribute( element, 'data-angle', angle );
			view.addRenderAttribute( element, 'data-speed', speed );
			view.addRenderAttribute( element, 'data-animation-name', animation );
			view.addRenderAttribute( element, 'data-background-size', background );
		}

		view.addRenderAttribute( 'heading', 'class', 'raven-heading raven-heading-' + settings.html_tag );

		view.addRenderAttribute( 'title', 'class', 'raven-heading-title ' + raven_animated_gradient );

		if ( 'yes' === settings.show_ornaments ) {
			view.addRenderAttribute( 'heading', 'class', 'raven-heading-' + settings.ornament_type );
		}

		var title_html = settings.title;

		if ( 'gradient' === settings.title_color_background ) {
			view.addRenderAttribute( 'title-inner', 'class', 'raven-heading-title-inner elementor-inline-editing ' + raven_animated_gradient );

			view.addRenderAttribute( 'title-inner', 'data-text', settings.title );

			view.addRenderAttribute( 'title-inner', 'data-elementor-setting-key', 'title' );

			title_html = '<span ' + view.getRenderAttributeString( 'title-inner' ) + '>' + title_html + '</span>';
		} else {
			view.addInlineEditingAttributes( 'title' );
		}

		title_html = '<span ' + view.getRenderAttributeString( 'title' ) + '>' + title_html + '</span>';

		if ( settings.title_second ) {
			view.addRenderAttribute( 'heading', 'class', 'raven-heading-has-second' );
			view.addRenderAttribute( 'title_second', 'class', 'raven-heading-title-second' );
			view.addInlineEditingAttributes( 'title_second', 'none' );

			var ravenGlobals = settings.__globals__ || {},
				ravenSecondStyled = !! ( settings.second_color || ravenGlobals.second_color ) ||
					'gradient' === settings.second_background_background ||
					( 'classic' === settings.second_background_background && !! ( settings.second_background_color || ravenGlobals.second_background_color ) ) ||
					'yes' === settings.second_text_shadow_text_shadow_type;

			if ( raven_animated_gradient && ! ravenSecondStyled ) {
				view.addRenderAttribute( 'title_second', 'class', raven_animated_gradient );
			}

			if ( 'block' !== settings.title_parts_layout && 'no' !== settings.title_parts_space && '' !== settings.title_parts_space ) {
				title_html += ' ';
			}

			title_html += '<span ' + view.getRenderAttributeString( 'title_second' ) + '>' + settings.title_second + '</span>';

			title_html = '<span class="raven-heading-parts">' + title_html + '</span>';
		}

		if ( '' !== settings.link.url ) {
			var link_url = elementor.helpers.sanitizeUrl ? elementor.helpers.sanitizeUrl( settings.link.url ) : settings.link.url;

			title_html = '<a href="' + _.escape( link_url ) + '">' + title_html + '</a>';
		}

		var html_tag = _.contains( [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ], settings.html_tag ) ? settings.html_tag : 'h2';

		var heading_html = '<div class="raven-widget-wrap">' +
			'<' + html_tag  + ' ' + view.getRenderAttributeString( 'heading' ) + '>' +
			title_html +
			'</' + html_tag + '>' +
			'</div>';

		print( heading_html );
		#>
		<?php
	}
}
