<?php

namespace JupiterX_Core\Raven\Modules\Unfold\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Plugin;
use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Controls\Query as Control_Query;
use JupiterX_Core\Raven\Utils;

/**
 * Unfold widget: content folded to a set height (or word count) with a fade,
 * expanded and collapsed by a toggle button.
 */
class Unfold extends Base_Widget {

	/**
	 * Easing names (anime.js style, as used by JetTricks) mapped to CSS timing functions.
	 *
	 * @var array
	 */
	const EASINGS = [
		'linear'         => 'linear',
		'easeInSine'     => 'cubic-bezier(0.12, 0, 0.39, 0)',
		'easeOutSine'    => 'cubic-bezier(0.61, 1, 0.88, 1)',
		'easeInOutSine'  => 'cubic-bezier(0.37, 0, 0.63, 1)',
		'easeInQuad'     => 'cubic-bezier(0.11, 0, 0.5, 0)',
		'easeOutQuad'    => 'cubic-bezier(0.5, 1, 0.89, 1)',
		'easeInOutQuad'  => 'cubic-bezier(0.45, 0, 0.55, 1)',
		'easeInCubic'    => 'cubic-bezier(0.32, 0, 0.67, 0)',
		'easeOutCubic'   => 'cubic-bezier(0.33, 1, 0.68, 1)',
		'easeInOutCubic' => 'cubic-bezier(0.65, 0, 0.35, 1)',
		'easeInQuart'    => 'cubic-bezier(0.5, 0, 0.75, 0)',
		'easeOutQuart'   => 'cubic-bezier(0.25, 1, 0.5, 1)',
		'easeInOutQuart' => 'cubic-bezier(0.76, 0, 0.24, 1)',
		'easeInQuint'    => 'cubic-bezier(0.64, 0, 0.78, 0)',
		'easeOutQuint'   => 'cubic-bezier(0.22, 1, 0.36, 1)',
		'easeInOutQuint' => 'cubic-bezier(0.83, 0, 0.17, 1)',
		'easeInExpo'     => 'cubic-bezier(0.7, 0, 0.84, 0)',
		'easeOutExpo'    => 'cubic-bezier(0.16, 1, 0.3, 1)',
		'easeInOutExpo'  => 'cubic-bezier(0.87, 0, 0.13, 1)',
		'easeInCirc'     => 'cubic-bezier(0.55, 0, 1, 0.45)',
		'easeOutCirc'    => 'cubic-bezier(0, 0.55, 0.45, 1)',
		'easeInOutCirc'  => 'cubic-bezier(0.85, 0, 0.15, 1)',
		'easeInBack'     => 'cubic-bezier(0.36, 0, 0.66, -0.56)',
		'easeOutBack'    => 'cubic-bezier(0.34, 1.56, 0.64, 1)',
		'easeInOutBack'  => 'cubic-bezier(0.68, -0.6, 0.32, 1.6)',
	];

	/**
	 * IDs of the templates being rendered, to stop a template from rendering itself.
	 *
	 * @var array
	 */
	private static $rendering_templates = [];

	public function get_name() {
		return 'raven-unfold';
	}

	public function get_title() {
		return esc_html__( 'Unfold', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-unfold';
	}

	public function get_keywords() {
		return [ 'unfold', 'read more', 'expand', 'collapse', 'show more', 'fold', 'toggle' ];
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_settings_controls();
		$this->register_button_controls();
		$this->register_content_style_controls();
		$this->register_separator_style_controls();
		$this->register_button_style_controls();
	}

	private function register_content_controls() {
		$this->start_controls_section(
			'section_content',
			[
				'label' => esc_html__( 'Content', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'content_type',
			[
				'label'   => esc_html__( 'Content Type', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'editor',
				'options' => [
					'editor'   => esc_html__( 'Editor', 'jupiterx-core' ),
					'template' => esc_html__( 'Saved Template', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'editor',
			[
				'label'     => esc_html__( 'Content', 'jupiterx-core' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => '<p>' . esc_html__( 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo. Sed non mauris vitae erat consequat auctor eu in elit. Class aptent taciti sociosqu ad litora torquent per conubia nostra, per inceptos himenaeos. Mauris in erat justo. Nullam ac urna eu felis dapibus condimentum sit amet a augue. Sed non neque elit. Sed ut imperdiet nisi. Proin condimentum fermentum nunc. Etiam pharetra, erat sed fermentum feugiat, velit mauris egestas quam, ut aliquam massa nisl quis neque. Suspendisse in orci enim.', 'jupiterx-core' ) . '</p>',
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'content_type' => 'editor',
				],
			]
		);

		$this->add_control(
			'template_id',
			[
				'label'       => esc_html__( 'Choose a Template', 'jupiterx-core' ),
				'type'        => 'raven_query',
				'options'     => [],
				'label_block' => true,
				'multiple'    => false,
				'query'       => [
					'source'         => Control_Query::QUERY_SOURCE_TEMPLATE,
					'template_types' => [
						'section',
						'container',
						'page',
					],
				],
				'default'     => false,
				'condition'   => [
					'content_type' => 'template',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_settings_controls() {
		$this->start_controls_section(
			'section_settings',
			[
				'label' => esc_html__( 'Fold Settings', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'height_control_type',
			[
				'label'   => esc_html__( 'Fold Height By', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'height',
				'options' => [
					'height'     => esc_html__( 'Height', 'jupiterx-core' ),
					'word_count' => esc_html__( 'Word Count', 'jupiterx-core' ),
				],
			]
		);

		$this->add_responsive_control(
			'mask_height',
			[
				'label'      => esc_html__( 'Fold Height', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 1000,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 50,
				],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold' => '--raven-unfold-fold-height: {{SIZE}}px;',
				],
				'condition'  => [
					'height_control_type' => 'height',
				],
			]
		);

		$this->add_responsive_control(
			'word_count',
			[
				'label'       => esc_html__( 'Word Count', 'jupiterx-core' ),
				'description' => esc_html__( 'The folded area shows this many words.', 'jupiterx-core' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'step'        => 1,
				'default'     => 20,
				'selectors'   => [
					'{{WRAPPER}} .raven-unfold' => '--raven-unfold-word-count: {{VALUE}};',
				],
				'condition'   => [
					'height_control_type' => 'word_count',
				],
			]
		);

		$this->add_control(
			'separator_type',
			[
				'label'     => esc_html__( 'Fade Type', 'jupiterx-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'gradient',
				'options'   => [
					'gradient'  => esc_html__( 'Gradient Mask', 'jupiterx-core' ),
					'separator' => esc_html__( 'Separator Overlay', 'jupiterx-core' ),
				],
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'gradient_height',
			[
				'label'      => esc_html__( 'Fade Height', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 500,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold' => '--raven-unfold-mask-height: {{SIZE}}px;',
				],
				'condition'  => [
					'separator_type' => 'gradient',
				],
			]
		);

		$easing_options = array_combine( array_keys( self::EASINGS ), array_keys( self::EASINGS ) );

		$this->add_control(
			'unfold_duration',
			[
				'label'      => esc_html__( 'Unfold Duration (ms)', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'ms' ],
				'range'      => [
					'ms' => [
						'min'  => 0,
						'max'  => 5000,
						'step' => 50,
					],
				],
				'default'    => [
					'unit' => 'ms',
					'size' => 500,
				],
				'separator'  => 'before',
			]
		);

		$this->add_control(
			'unfold_easing',
			[
				'label'   => esc_html__( 'Unfold Easing', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'easeOutBack',
				'options' => $easing_options,
			]
		);

		$this->add_control(
			'fold_duration',
			[
				'label'      => esc_html__( 'Fold Duration (ms)', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'ms' ],
				'range'      => [
					'ms' => [
						'min'  => 0,
						'max'  => 5000,
						'step' => 50,
					],
				],
				'default'    => [
					'unit' => 'ms',
					'size' => 300,
				],
			]
		);

		$this->add_control(
			'fold_easing',
			[
				'label'   => esc_html__( 'Fold Easing', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'easeOutSine',
				'options' => $easing_options,
			]
		);

		$this->add_control(
			'auto_hide',
			[
				'label'        => esc_html__( 'Fold Automatically', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			]
		);

		$this->add_control(
			'auto_hide_time',
			[
				'label'      => esc_html__( 'Fold After (s)', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 's' ],
				'range'      => [
					's' => [
						'min'  => 1,
						'max'  => 60,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 's',
					'size' => 5,
				],
				'condition'  => [
					'auto_hide' => 'yes',
				],
			]
		);

		$this->add_control(
			'hide_outside_click',
			[
				'label'        => esc_html__( 'Fold on Outside Click', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			]
		);

		$this->end_controls_section();
	}

	private function register_button_controls() {
		$this->start_controls_section(
			'section_button',
			[
				'label' => esc_html__( 'Button', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'button_unfold_text',
			[
				'label'   => esc_html__( 'Unfold Text', 'jupiterx-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Read More', 'jupiterx-core' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'button_unfold_icon',
			[
				'label'       => esc_html__( 'Unfold Icon', 'jupiterx-core' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			]
		);

		$this->add_control(
			'button_fold_text',
			[
				'label'     => esc_html__( 'Fold Text', 'jupiterx-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Read Less', 'jupiterx-core' ),
				'dynamic'   => [ 'active' => true ],
				'separator' => 'before',
			]
		);

		$this->add_control(
			'button_fold_icon',
			[
				'label'       => esc_html__( 'Fold Icon', 'jupiterx-core' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			]
		);

		$this->add_control(
			'button_icon_position',
			[
				'label'     => esc_html__( 'Icon Position', 'jupiterx-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'left',
				'options'   => [
					'left'  => esc_html__( 'Before', 'jupiterx-core' ),
					'right' => esc_html__( 'After', 'jupiterx-core' ),
				],
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'button_alignment',
			[
				'label'     => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'flex-start' => [
						'title' => esc_html__( 'Start', 'jupiterx-core' ),
						'icon'  => 'eicon-h-align-left',
					],
					'center'     => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon'  => 'eicon-h-align-center',
					],
					'flex-end'   => [
						'title' => esc_html__( 'End', 'jupiterx-core' ),
						'icon'  => 'eicon-h-align-right',
					],
					'stretch'    => [
						'title' => esc_html__( 'Stretch', 'jupiterx-core' ),
						'icon'  => 'eicon-h-align-stretch',
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-unfold__trigger' => 'align-items: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_content_style_controls() {
		$this->start_controls_section(
			'section_content_style',
			[
				'label' => esc_html__( 'Content', 'jupiterx-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'content_typography',
				'selector' => '{{WRAPPER}} .raven-unfold__content',
			]
		);

		$this->add_control(
			'content_color',
			[
				'label'     => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-unfold__content' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'content_align',
			[
				'label'     => esc_html__( 'Text Alignment', 'jupiterx-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'left'    => [
						'title' => esc_html__( 'Left', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center'  => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-center',
					],
					'right'   => [
						'title' => esc_html__( 'Right', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-right',
					],
					'justify' => [
						'title' => esc_html__( 'Justified', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-justify',
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-unfold__content' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'     => 'content_background',
				'types'    => [ 'classic', 'gradient' ],
				'exclude'  => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-unfold__content',
			]
		);

		$this->add_responsive_control(
			'content_padding',
			[
				'label'      => esc_html__( 'Padding', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'content_border',
				'selector' => '{{WRAPPER}} .raven-unfold__mask',
			]
		);

		$this->add_responsive_control(
			'content_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold__mask' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_separator_style_controls() {
		$this->start_controls_section(
			'section_separator_style',
			[
				'label'     => esc_html__( 'Separator', 'jupiterx-core' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'separator_type' => 'separator',
				],
			]
		);

		$this->add_responsive_control(
			'separator_height',
			[
				'label'      => esc_html__( 'Height', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 500,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold__separator' => 'height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'     => 'separator_background',
				'types'    => [ 'classic', 'gradient' ],
				'exclude'  => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-unfold__separator',
			]
		);

		$this->end_controls_section();
	}

	private function register_button_style_controls() {
		$this->start_controls_section(
			'section_button_style',
			[
				'label' => esc_html__( 'Button', 'jupiterx-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .raven-unfold__button',
			]
		);

		$this->add_responsive_control(
			'button_icon_size',
			[
				'label'      => esc_html__( 'Icon Size', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [
						'min' => 6,
						'max' => 100,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold__button-icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-unfold__button-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_icon_spacing',
			[
				'label'      => esc_html__( 'Icon Spacing', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold__button' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab(
			'tab_button_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'button_color',
			[
				'label'     => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-unfold__button' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-unfold__button svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_icon_color',
			[
				'label'     => esc_html__( 'Icon Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-unfold__button-icon' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-unfold__button-icon svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'     => 'button_background',
				'types'    => [ 'classic', 'gradient' ],
				'exclude'  => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-unfold__button',
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'button_box_shadow',
				'selector' => '{{WRAPPER}} .raven-unfold__button',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_button_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'button_hover_color',
			[
				'label'     => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-unfold__button:hover, {{WRAPPER}} .raven-unfold__button:focus-visible' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-unfold__button:hover svg, {{WRAPPER}} .raven-unfold__button:focus-visible svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_icon_color',
			[
				'label'     => esc_html__( 'Icon Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-unfold__button:hover .raven-unfold__button-icon, {{WRAPPER}} .raven-unfold__button:focus-visible .raven-unfold__button-icon' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-unfold__button:hover .raven-unfold__button-icon svg, {{WRAPPER}} .raven-unfold__button:focus-visible .raven-unfold__button-icon svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'     => 'button_hover_background',
				'types'    => [ 'classic', 'gradient' ],
				'exclude'  => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-unfold__button:hover, {{WRAPPER}} .raven-unfold__button:focus-visible',
			]
		);

		$this->add_control(
			'button_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-unfold__button:hover, {{WRAPPER}} .raven-unfold__button:focus-visible' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'button_hover_box_shadow',
				'selector' => '{{WRAPPER}} .raven-unfold__button:hover, {{WRAPPER}} .raven-unfold__button:focus-visible',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} .raven-unfold__button',
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold__button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_padding',
			[
				'label'      => esc_html__( 'Padding', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_margin',
			[
				'label'      => esc_html__( 'Margin', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .raven-unfold__trigger' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Resolve an easing name to a CSS timing function.
	 *
	 * @param string $name Easing name.
	 * @param string $fallback Fallback easing name.
	 *
	 * @return string
	 */
	private function get_css_easing( $name, $fallback ) {
		if ( isset( self::EASINGS[ $name ] ) ) {
			return self::EASINGS[ $name ];
		}

		return self::EASINGS[ $fallback ];
	}

	/**
	 * Read the size of a slider setting.
	 *
	 * @param mixed $value Slider value.
	 * @param float $fallback Fallback when empty.
	 *
	 * @return float
	 */
	private function get_slider_size( $value, $fallback ) {
		if ( is_array( $value ) && isset( $value['size'] ) && '' !== $value['size'] ) {
			return (float) $value['size'];
		}

		return (float) $fallback;
	}

	protected function render() {
		$settings  = $this->get_settings_for_display();
		$widget_id = $this->get_id();
		$mask_id   = 'raven-unfold-mask-' . $widget_id;
		$fade_type = 'separator' === $settings['separator_type'] ? 'separator' : 'gradient';

		$data_settings = [
			'heightType'       => 'word_count' === $settings['height_control_type'] ? 'word_count' : 'height',
			'unfoldDuration'   => $this->get_slider_size( $settings['unfold_duration'], 500 ),
			'foldDuration'     => $this->get_slider_size( $settings['fold_duration'], 300 ),
			'unfoldEasing'     => $this->get_css_easing( $settings['unfold_easing'], 'easeOutBack' ),
			'foldEasing'       => $this->get_css_easing( $settings['fold_easing'], 'easeOutSine' ),
			'autoHide'         => 'yes' === $settings['auto_hide'],
			'autoHideTime'     => $this->get_slider_size( $settings['auto_hide_time'], 5 ),
			'hideOutsideClick' => 'yes' === $settings['hide_outside_click'],
		];

		$this->add_render_attribute( 'wrapper', [
			'class'         => [ 'raven-unfold', 'raven-unfold--' . $fade_type ],
			'data-settings' => wp_json_encode( $data_settings ),
		] );

		$this->add_render_attribute( 'button', [
			'type'          => 'button',
			'class'         => [
				'raven-unfold__button',
				'raven-unfold__button--icon-' . ( 'right' === $settings['button_icon_position'] ? 'right' : 'left' ),
			],
			'aria-expanded' => 'false',
			'aria-controls' => $mask_id,
		] );
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<div class="raven-unfold__mask" id="<?php echo esc_attr( $mask_id ); ?>">
				<div class="raven-unfold__content">
					<div class="raven-unfold__content-inner">
						<?php $this->render_unfold_content( $settings ); ?>
					</div>
				</div>
				<div class="raven-unfold__separator"></div>
			</div>
			<div class="raven-unfold__trigger">
				<button <?php $this->print_render_attribute_string( 'button' ); ?>>
					<?php
					$this->render_button_state( $settings, 'unfold' );
					$this->render_button_state( $settings, 'fold' );
					?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the folded content.
	 *
	 * @param array $settings Widget settings.
	 */
	private function render_unfold_content( $settings ) {
		if ( 'template' !== $settings['content_type'] ) {
			// PHPCS - the method `parse_text_editor` is safe.
			echo $this->parse_text_editor( $settings['editor'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		$template_id = absint( apply_filters( 'wpml_object_id', (int) $settings['template_id'], 'elementor_library', true ) );

		// A template containing an Unfold of itself (directly or through another template) would recurse until PHP fatals.
		if ( empty( $template_id ) || isset( self::$rendering_templates[ $template_id ] ) || ! Utils::can_render_post( $template_id ) ) {
			return;
		}

		self::$rendering_templates[ $template_id ] = true;

		echo Plugin::instance()->frontend->get_builder_content_for_display( $template_id, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		unset( self::$rendering_templates[ $template_id ] );
	}

	/**
	 * Render the icon and text of one button state (unfold or fold).
	 *
	 * @param array  $settings Widget settings.
	 * @param string $state    Button state.
	 */
	private function render_button_state( $settings, $state ) {
		$icon = $settings[ 'button_' . $state . '_icon' ];
		$text = $settings[ 'button_' . $state . '_text' ];

		if ( ! empty( $icon['value'] ) ) {
			?>
			<span class="raven-unfold__button-icon raven-unfold__button-icon--<?php echo esc_attr( $state ); ?>"><?php Icons_Manager::render_icon( $icon, [ 'aria-hidden' => 'true' ] ); ?></span>
			<?php
		}

		if ( '' !== (string) $text ) {
			?>
			<span class="raven-unfold__button-text raven-unfold__button-text--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $text ); ?></span>
			<?php
			return;
		}

		// Icon-only button: keep an accessible name for screen readers.
		$label = 'fold' === $state ? esc_html__( 'Show less', 'jupiterx-core' ) : esc_html__( 'Show more', 'jupiterx-core' );
		?>
		<span class="elementor-screen-only raven-unfold__button-text--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $label ); ?></span>
		<?php
	}
}
