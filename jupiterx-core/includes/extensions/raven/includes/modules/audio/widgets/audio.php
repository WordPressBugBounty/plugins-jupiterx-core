<?php
/**
 * Audio Player widget.
 *
 * A MediaElement.js audio player (WordPress's bundled copy) for a self-hosted
 * or external file, with Google Drive, SoundCloud and Spotify links embedded
 * as iframes.
 *
 * @package JupiterX_Core\Raven
 */

namespace JupiterX_Core\Raven\Modules\Audio\Widgets;

use JupiterX_Core\Raven\Base\Base_Widget;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Modules\DynamicTags\Module as TagsModule;

defined( 'ABSPATH' ) || die();

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 */
class Audio extends Base_Widget {

	public function get_name() {
		return 'raven-audio';
	}

	public function get_title() {
		return esc_html__( 'Audio Player', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-audio';
	}

	public function get_keywords() {
		return [ 'audio', 'player', 'sound', 'music', 'podcast', 'mp3', 'raven', 'jupiter', 'jupiterx' ];
	}

	public function get_script_depends() {
		return [ 'mediaelement' ];
	}

	public function get_style_depends() {
		return [ 'mediaelement' ];
	}

	protected function register_controls() {
		$this->register_audio_controls();
		$this->register_general_style_controls();
		$this->register_play_pause_time_style_controls();
		$this->register_progress_style_controls();
		$this->register_volume_style_controls();
	}

	private function register_audio_controls() {
		$this->start_controls_section(
			'section_audio',
			[
				'label' => esc_html__( 'Audio', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'audio_source',
			[
				'label' => esc_html__( 'Audio Source', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'self',
				'options' => [
					'self' => esc_html__( 'Self Hosted', 'jupiterx-core' ),
					'external' => esc_html__( 'External', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'self_url',
			[
				'label' => esc_html__( 'File', 'jupiterx-core' ),
				'type' => Controls_Manager::MEDIA,
				'media_type' => 'audio',
				'condition' => [
					'audio_source' => 'self',
				],
				'dynamic' => [
					'active' => true,
					'categories' => [
						TagsModule::POST_META_CATEGORY,
						TagsModule::URL_CATEGORY,
						TagsModule::MEDIA_CATEGORY,
					],
				],
			]
		);

		$this->add_control(
			'external_url',
			[
				'label' => esc_html__( 'URL', 'jupiterx-core' ),
				'label_block' => true,
				'type' => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Enter your URL', 'jupiterx-core' ),
				'condition' => [
					'audio_source' => 'external',
				],
				'dynamic' => [
					'active' => true,
					'categories' => [
						TagsModule::POST_META_CATEGORY,
						TagsModule::URL_CATEGORY,
					],
				],
			]
		);

		$this->add_control(
			'audio_support_desc',
			[
				'type' => Controls_Manager::RAW_HTML,
				'raw' => esc_html__( 'Plays MP3 and other browser audio formats. Google Drive, SoundCloud and Spotify links are shown in their own embedded player; YouTube links play in this player.', 'jupiterx-core' ),
				'content_classes' => 'elementor-descriptor',
			]
		);

		$this->add_control(
			'audio_options_heading',
			[
				'label' => esc_html__( 'Audio Options', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label' => esc_html__( 'Autoplay', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'Most browsers only autoplay muted audio.', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'loop',
			[
				'label' => esc_html__( 'Loop', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
			]
		);

		$this->add_control(
			'muted',
			[
				'label' => esc_html__( 'Muted', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
			]
		);

		$this->add_control(
			'audio_controls_options_heading',
			[
				'label' => esc_html__( 'Controls Options', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'progress',
			[
				'label' => esc_html__( 'Progress Bar', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'current',
			[
				'label' => esc_html__( 'Current Time', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'duration',
			[
				'label' => esc_html__( 'Duration Time', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'volume',
			[
				'label' => esc_html__( 'Volume', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'hide_volume_on_touch_devices',
			[
				'label' => esc_html__( 'Hide Volume On Touch Devices', 'jupiterx-core' ),
				'description' => esc_html__( 'Hides the volume button and bar on phones and tablets, which set the volume with their own buttons. A muted player unmutes when the visitor presses Play.', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
				'condition' => [
					'volume' => 'yes',
				],
			]
		);

		$this->add_control(
			'volume_bar',
			[
				'label' => esc_html__( 'Volume Bar', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
				'condition' => [
					'volume' => 'yes',
				],
			]
		);

		$this->add_control(
			'volume_bar_layout',
			[
				'label' => esc_html__( 'Volume Bar Layout', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => [
					'horizontal' => esc_html__( 'Horizontal', 'jupiterx-core' ),
					'vertical' => esc_html__( 'Vertical', 'jupiterx-core' ),
				],
				'condition' => [
					'volume' => 'yes',
					'volume_bar' => 'yes',
				],
			]
		);

		$this->add_control(
			'start_volume',
			[
				'label' => esc_html__( 'Start Volume', 'jupiterx-core' ),
				'description' => esc_html__( 'Initial volume when the player starts, from 0 to 1. A visitor\'s own volume choice overrides it.', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ '%', 'custom' ],
				'range' => [
					'%' => [
						'min' => 0,
						'max' => 1,
						'step' => 0.1,
					],
				],
				'default' => [
					'unit' => '%',
					'size' => 0.8,
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_general_style_controls() {
		$this->start_controls_section(
			'section_general_style',
			[
				'label' => esc_html__( 'General', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'width',
			[
				'label' => esc_html__( 'Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'custom' ],
				'range' => [
					'px' => [
						'min' => 100,
						'max' => 1200,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-audio-wrapper' => 'max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => [
					'left' => [
						'title' => esc_html__( 'Start', 'jupiterx-core' ),
						'icon' => is_rtl() ? 'eicon-h-align-right' : 'eicon-h-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon' => 'eicon-h-align-center',
					],
					'right' => [
						'title' => esc_html__( 'End', 'jupiterx-core' ),
						'icon' => is_rtl() ? 'eicon-h-align-left' : 'eicon-h-align-right',
					],
				],
				// Start and End follow the writing direction.
				'selectors_dictionary' => [
					'left' => 'margin-inline-start: 0; margin-inline-end: auto;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right' => 'margin-inline-start: auto; margin-inline-end: 0;',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-audio-wrapper' => '{{VALUE}}',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_play_pause_time_style_controls() {
		$this->start_controls_section(
			'section_play_button_and_time_style',
			[
				'label' => esc_html__( 'Play-Pause Button and Time', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'play_pause_button_heading',
			[
				'label' => esc_html__( 'Play-Pause Button', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'play_pause_button_font_size',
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
					'{{WRAPPER}} .raven-audio .mejs-playpause-button > button:before' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'play_pause_button_style' );

		$this->start_controls_tab(
			'play_pause_button_normal_style',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'play_pause_button_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-playpause-button > button:before' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'play_pause_button_bg_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-playpause-button > button' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'play_pause_button_hover_style',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'play_pause_button_hover_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-playpause-button > button:hover:before' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'play_pause_button_hover_bg_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-playpause-button > button:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'play_pause_button_hover_border_color',
			[
				'label' => esc_html__( 'Border Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-playpause-button > button:hover' => 'border-color: {{VALUE}};',
				],
				'condition' => [
					'play_pause_button_border_border!' => '',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'play_pause_button_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-playpause-button > button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'play_pause_button_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-playpause-button' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'play_pause_button_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-playpause-button > button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'play_pause_button_border',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-playpause-button > button',
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'play_pause_button_box_shadow',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-playpause-button > button',
			]
		);

		$this->add_control(
			'time_heading',
			[
				'label' => esc_html__( 'Time', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'time_typography',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-time',
			]
		);

		$this->add_control(
			'time_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-time' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'current_time_margin',
			[
				'label' => esc_html__( 'Current Time Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-currenttime' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'duration_time_margin',
			[
				'label' => esc_html__( 'Duration Time Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-duration' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_progress_style_controls() {
		$this->start_controls_section(
			'section_progress_style',
			[
				'label' => esc_html__( 'Progress', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'progress' => 'yes',
				],
			]
		);

		$this->add_control(
			'total_progress_heading',
			[
				'label' => esc_html__( 'Total Progress Bar', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'total_progress_height',
			[
				'label' => esc_html__( 'Height', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-time-total' => 'height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'total_progress_background',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-time-total',
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'total_progress_border',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-time-total',
			]
		);

		$this->add_control(
			'total_progress_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-time-total' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'rail_progress_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-time-rail' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'current_progress_heading',
			[
				'label' => esc_html__( 'Current Progress Bar', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'current_progress_background',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-time-current',
			]
		);

		$this->add_control(
			'current_progress_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-time-current' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_volume_style_controls() {
		$this->start_controls_section(
			'section_volume_style',
			[
				'label' => esc_html__( 'Volume', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'volume' => 'yes',
				],
			]
		);

		$this->add_control(
			'volume_button_style_heading',
			[
				'label' => esc_html__( 'Volume Button', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'volume_button_font_size',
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
					'{{WRAPPER}} .raven-audio .mejs-volume-button > button:before' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'volume_button_style' );

		$this->start_controls_tab(
			'volume_button_normal_style',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'volume_button_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-button > button:before' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'volume_button_bg_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-button > button' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'volume_button_hover_style',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'volume_button_hover_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-button > button:hover:before' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'volume_button_hover_bg_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-button > button:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'volume_button_hover_border_color',
			[
				'label' => esc_html__( 'Border Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-button > button:hover' => 'border-color: {{VALUE}};',
				],
				'condition' => [
					'volume_button_border_border!' => '',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'volume_button_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-button > button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'volume_button_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-button' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'volume_button_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-button > button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'volume_button_border',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-volume-button > button',
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'volume_button_box_shadow',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-volume-button > button',
			]
		);

		$volume_bar_condition = [
			'volume_bar' => 'yes',
		];

		$horizontal_condition = [
			'volume_bar' => 'yes',
			'volume_bar_layout' => 'horizontal',
		];

		$vertical_condition = [
			'volume_bar' => 'yes',
			'volume_bar_layout' => 'vertical',
		];

		$this->add_control(
			'volume_slider_style_heading',
			[
				'label' => esc_html__( 'Volume Slider', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $volume_bar_condition,
			]
		);

		$this->add_control(
			'volume_slider_bg_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-slider' => 'background-color: {{VALUE}};',
				],
				'condition' => $vertical_condition,
			]
		);

		$this->add_responsive_control(
			'volume_slider_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-horizontal-volume-slider' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => $horizontal_condition,
			]
		);

		$this->add_control(
			'total_volume_bar_style_heading',
			[
				'label' => esc_html__( 'Total Volume Bar', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $volume_bar_condition,
			]
		);

		$this->add_control(
			'total_volume_hor_width',
			[
				'label' => esc_html__( 'Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-horizontal-volume-total' => 'width: {{SIZE}}{{UNIT}};',
				],
				'condition' => $horizontal_condition,
			]
		);

		$this->add_control(
			'total_volume_hor_height',
			[
				'label' => esc_html__( 'Height', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-horizontal-volume-total' => 'height: {{SIZE}}{{UNIT}};',
				],
				'condition' => $horizontal_condition,
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'total_volume_background',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-horizontal-volume-total, {{WRAPPER}} .raven-audio .mejs-volume-total',
				'condition' => $volume_bar_condition,
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'total_volume_border',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-horizontal-volume-total',
				'condition' => $horizontal_condition,
			]
		);

		$this->add_control(
			'total_volume_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-horizontal-volume-total' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => $horizontal_condition,
			]
		);

		$this->add_control(
			'current_volume_heading',
			[
				'label' => esc_html__( 'Current Volume Bar', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $volume_bar_condition,
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'current_volume_background',
				'selector' => '{{WRAPPER}} .raven-audio .mejs-horizontal-volume-current, {{WRAPPER}} .raven-audio .mejs-volume-current',
				'condition' => $volume_bar_condition,
			]
		);

		$this->add_control(
			'current_volume_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-horizontal-volume-current' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => $horizontal_condition,
			]
		);

		$this->add_control(
			'volume_handle_style_heading',
			[
				'label' => esc_html__( 'Volume Handle', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $vertical_condition,
			]
		);

		$this->add_control(
			'volume_handle_bg_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-audio .mejs-volume-handle' => 'background-color: {{VALUE}};',
				],
				'condition' => $vertical_condition,
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Resolves the audio URL from the source settings.
	 *
	 * A dynamic tag may return an attachment ID, or "ID, fallback URL".
	 *
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private function get_audio_url( $settings ) {
		if ( 'external' === $settings['audio_source'] ) {
			$audio_url = $settings['external_url'];
		} else {
			$audio_url = is_array( $settings['self_url'] ) ? $settings['self_url']['url'] : $settings['self_url'];
		}

		$audio_url = trim( (string) $audio_url );

		if ( is_numeric( $audio_url ) ) {
			return (string) wp_get_attachment_url( (int) $audio_url );
		}

		// Only "ID, fallback URL" is a pair; a plain URL may contain commas itself.
		$parts = array_map( 'trim', explode( ',', $audio_url, 2 ) );

		if ( 2 === count( $parts ) && ( '' === $parts[0] || is_numeric( $parts[0] ) ) ) {
			$url = '' === $parts[0] ? false : wp_get_attachment_url( (int) $parts[0] );

			return $url ? $url : $parts[1];
		}

		return $audio_url;
	}

	/**
	 * Returns the iframe URL for services MediaElement can't play.
	 *
	 * @param string $audio_url Audio URL.
	 * @return string Empty when the URL plays in the audio player.
	 */
	private function get_embed_url( $audio_url ) {
		// Match the host only, with or without a scheme.
		if ( preg_match( '#^(?:https?:)?(?://)?drive\.google\.com/(?:file/d/([^/?]+)|open\?(?:[^\#]*&)?id=([\w-]+))#i', $audio_url, $matches ) ) {
			$file_id = empty( $matches[1] ) ? $matches[2] : $matches[1];

			return sprintf( 'https://drive.google.com/file/d/%s/preview', rawurlencode( $file_id ) );
		}

		if ( preg_match( '#^(?:https?:)?(?://)?(?:[a-z0-9-]+\.)*soundcloud\.com(?:[/?\#:]|$)#i', $audio_url ) ) {
			return 'https://w.soundcloud.com/player/?url=' . rawurlencode( $audio_url );
		}

		if ( preg_match( '#^(?:https?:)?(?://)?open\.spotify\.com/(?:intl-[a-z-]+/)?(track|episode|album|playlist|show)/([A-Za-z0-9]+)#i', $audio_url, $matches ) ) {
			return sprintf( 'https://open.spotify.com/embed/%s/%s', strtolower( $matches[1] ), $matches[2] );
		}

		// Spotify URIs, e.g. spotify:track:4uLU6hMCjMI75M1A2tKUQC.
		if ( preg_match( '#^spotify:(track|episode|album|playlist|show):([A-Za-z0-9]+)$#i', $audio_url, $matches ) ) {
			return sprintf( 'https://open.spotify.com/embed/%s/%s', strtolower( $matches[1] ), $matches[2] );
		}

		return '';
	}

	/**
	 * Builds the player settings read by the frontend handler.
	 *
	 * @param array $settings Widget settings.
	 * @return array
	 */
	private function get_player_settings( $settings ) {
		$controls = [ 'playpause' ];

		foreach ( [ 'current', 'progress', 'duration', 'volume' ] as $control ) {
			if ( 'yes' === $settings[ $control ] ) {
				$controls[] = $control;
			}
		}

		$player_settings = [ 'controls' => $controls ];

		if ( ! empty( $settings['volume_bar_layout'] ) ) {
			$player_settings['audioVolume'] = $settings['volume_bar_layout'];
		}

		if ( isset( $settings['start_volume']['size'] ) && '' !== $settings['start_volume']['size'] ) {
			$player_settings['startVolume'] = min( 1, abs( (float) $settings['start_volume']['size'] ) );
		}

		if ( 'yes' === $settings['muted'] ) {
			$player_settings['muted'] = 'yes';
		}

		if ( 'yes' === $settings['volume_bar'] ) {
			$player_settings['hasVolumeBar'] = 'yes';
		}

		// Unset when the volume control is off; MediaElement's default is to hide.
		$player_settings['hideVolumeOnTouchDevices'] = ! isset( $settings['hide_volume_on_touch_devices'] ) || 'yes' === $settings['hide_volume_on_touch_devices'];

		return $player_settings;
	}

	protected function render() {
		$settings  = $this->get_settings_for_display();
		$audio_url = $this->get_audio_url( $settings );

		if ( empty( $audio_url ) ) {
			return;
		}

		// MediaElement plays YouTube links, not YouTube Music ones.
		if ( preg_match( '#music\.youtube\.com/watch\?v=([A-Za-z0-9_-]+)#i', $audio_url, $matches ) ) {
			$audio_url = 'https://www.youtube.com/watch?v=' . $matches[1];
		}

		$embed_url = $this->get_embed_url( $audio_url );

		$this->add_render_attribute( 'player-wrapper', 'class', 'raven-audio' );

		if ( 'yes' !== $settings['volume_bar'] ) {
			$this->add_render_attribute( 'player-wrapper', 'class', 'raven-audio--no-volume-bar' );
		}

		if ( empty( $embed_url ) ) {
			$this->add_render_attribute( 'player-wrapper', 'data-audio-settings', wp_json_encode( $this->get_player_settings( $settings ) ) );

			$this->add_render_attribute( 'player', [
				'class' => 'raven-audio-player',
				'preload' => 'none',
				'controls' => '',
				'src' => esc_url( $audio_url ),
				'width' => '100%',
			] );

			foreach ( [ 'loop', 'muted', 'autoplay' ] as $attribute ) {
				if ( 'yes' === $settings[ $attribute ] ) {
					$this->add_render_attribute( 'player', $attribute, '' );
				}
			}
		}
		?>
		<div class="raven-audio-wrapper">
			<div <?php $this->print_render_attribute_string( 'player-wrapper' ); ?>>
				<?php if ( empty( $embed_url ) ) : ?>
					<audio <?php $this->print_render_attribute_string( 'player' ); ?>></audio>
				<?php else : ?>
					<iframe class="raven-audio-iframe" src="<?php echo esc_url( $embed_url ); ?>" title="<?php echo esc_attr__( 'Audio player', 'jupiterx-core' ); ?>" width="100%" height="200" frameborder="0" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" allowfullscreen></iframe>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
