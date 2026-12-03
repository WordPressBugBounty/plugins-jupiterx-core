<?php
/**
 * Image Sequence widget.
 *
 * @package JupiterX_Core\Raven
 * @since 4.65.0
 */

namespace JupiterX_Core\Raven\Modules\Image_Sequence\Widgets;

use Elementor\Control_Media;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Plugin as Elementor;
use JupiterX_Core\Raven\Base\Base_Widget;

defined( 'ABSPATH' ) || die();

/**
 * Image Sequence widget.
 *
 * One image cell that cuts through a short series of images on a timer, in a
 * loop, like an animated GIF. Frames are plain images swapped by the frontend
 * handler; nothing is encoded.
 *
 * @since 4.65.0
 *
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Image_Sequence extends Base_Widget {

	/**
	 * Most frames a sequence uses. Extra gallery images are ignored.
	 */
	const MAX_FRAMES = 30;

	/**
	 * Frame interval limits, in milliseconds.
	 */
	const MIN_INTERVAL     = 80;
	const MAX_INTERVAL     = 2000;
	const DEFAULT_INTERVAL = 250;

	/**
	 * Longest hold a single frame can have, in milliseconds.
	 */
	const MAX_HOLD = 10000;

	/**
	 * Below this interval the panel warns about fast flicker.
	 */
	const WARN_INTERVAL = 150;

	public function get_name() {
		return 'raven-image-sequence';
	}

	public function get_title() {
		return esc_html__( 'Image Sequence', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-image-sequence';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), [ 'image', 'sequence', 'loop', 'gif', 'flipbook', 'frames', 'animation', 'stop motion' ] );
	}

	protected function register_controls() {
		$this->register_section_frames();
		$this->register_section_playback();
		$this->register_section_caption();
		$this->register_section_box_style();
		$this->register_section_image_style();
		$this->register_section_caption_style();
		$this->register_section_toggle_style();
	}

	private function register_section_frames() {
		$this->start_controls_section(
			'section_frames',
			[
				'label' => esc_html__( 'Images', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'frames',
			[
				'label' => esc_html__( 'Frames', 'jupiterx-core' ),
				'type' => Controls_Manager::GALLERY,
				'default' => [],
				'show_label' => false,
				'dynamic' => [
					'active' => true,
				],
				'description' => sprintf(
					/* translators: %d: Maximum number of frames. */
					esc_html__( 'Add 2 to %d images, in play order. Each frame uses its Media Library alt text; the first frame\'s alt text names the widget for screen readers.', 'jupiterx-core' ),
					self::MAX_FRAMES
				),
			]
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name' => 'frames_size',
				'default' => 'large',
				'exclude' => [ 'custom' ],
			]
		);

		$this->add_control(
			'link',
			[
				'label' => esc_html__( 'Link', 'jupiterx-core' ),
				'type' => Controls_Manager::URL,
				'placeholder' => 'https://your-link.com',
				'dynamic' => [
					'active' => true,
				],
				'separator' => 'before',
				'condition' => [
					'play_on!' => 'click',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_playback() {
		$this->start_controls_section(
			'section_playback',
			[
				'label' => esc_html__( 'Playback', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'frame_interval',
			[
				'label' => esc_html__( 'Frame Interval (ms)', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => self::MIN_INTERVAL,
				'max' => self::MAX_INTERVAL,
				'step' => 10,
				'default' => self::DEFAULT_INTERVAL,
				'description' => sprintf(
					/* translators: 1: Minimum interval, 2: Maximum interval. */
					esc_html__( 'How long each frame stays on screen, %1$d to %2$d ms.', 'jupiterx-core' ),
					self::MIN_INTERVAL,
					self::MAX_INTERVAL
				),
			]
		);

		$this->add_control(
			'frame_interval_warning',
			[
				'type' => Controls_Manager::RAW_HTML,
				'raw' => sprintf(
					/* translators: %d: Interval in milliseconds. */
					esc_html__( 'Frames faster than %d ms flicker and can be uncomfortable, or unsafe for people with photosensitive conditions. Use a slower interval where you can, especially for large or high-contrast images.', 'jupiterx-core' ),
					self::WARN_INTERVAL
				),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				'conditions' => [
					'terms' => [
						[
							'name' => 'frame_interval',
							'operator' => '<',
							'value' => self::WARN_INTERVAL,
						],
					],
				],
			]
		);

		$this->add_control(
			'frame_holds',
			[
				'label' => esc_html__( 'Hold Frames', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'placeholder' => '1:800, 5:600',
				'label_block' => true,
				'ai' => [
					'active' => false,
				],
				'description' => esc_html__( 'Optional. Keep some frames on screen longer: the frame number, a colon, then milliseconds. Separate frames with commas.', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'order',
			[
				'label' => esc_html__( 'Order', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'forward',
				'options' => [
					'forward' => esc_html__( 'Forward', 'jupiterx-core' ),
					'pingpong' => esc_html__( 'Ping-Pong', 'jupiterx-core' ),
					'random' => esc_html__( 'Random', 'jupiterx-core' ),
				],
				'separator' => 'before',
			]
		);

		$this->add_control(
			'play_on',
			[
				'label' => esc_html__( 'Play', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'always',
				'options' => [
					'always' => esc_html__( 'Always (When in View)', 'jupiterx-core' ),
					'hover' => esc_html__( 'On Hover', 'jupiterx-core' ),
					'click' => esc_html__( 'On Click / Tap', 'jupiterx-core' ),
				],
				'description' => esc_html__( 'Playback pauses while the widget is out of view or the browser tab is hidden.', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'pause_button',
			[
				'label' => esc_html__( 'Pause Button', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
				'description' => esc_html__( 'Lets visitors stop the animation.', 'jupiterx-core' ),
				'condition' => [
					'play_on' => 'always',
				],
			]
		);

		$this->add_control(
			'poster_frame',
			[
				'label' => esc_html__( 'Poster Frame', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1,
				'max' => self::MAX_FRAMES,
				'step' => 1,
				'default' => 1,
				'separator' => 'before',
				'description' => esc_html__( 'The frame shown before playback starts, and the only frame shown to visitors who prefer reduced motion.', 'jupiterx-core' ),
			]
		);

		$this->end_controls_section();
	}

	private function register_section_caption() {
		$this->start_controls_section(
			'section_caption',
			[
				'label' => esc_html__( 'Caption', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'caption',
			[
				'label' => esc_html__( 'Caption', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$this->add_control(
			'caption_position',
			[
				'label' => esc_html__( 'Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'overlay-bottom',
				'options' => [
					'overlay-top' => esc_html__( 'Overlay Top', 'jupiterx-core' ),
					'overlay-middle' => esc_html__( 'Overlay Middle', 'jupiterx-core' ),
					'overlay-bottom' => esc_html__( 'Overlay Bottom', 'jupiterx-core' ),
					'below' => esc_html__( 'Below Image', 'jupiterx-core' ),
				],
				'condition' => [
					'caption!' => '',
				],
			]
		);

		$this->add_control(
			'caption_tag',
			[
				'label' => esc_html__( 'HTML Tag', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'div',
				'options' => [
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'h6' => 'H6',
					'p' => 'p',
					'div' => 'div',
					'span' => 'span',
				],
				'condition' => [
					'caption!' => '',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_box_style() {
		$this->start_controls_section(
			'section_box_style',
			[
				'label' => esc_html__( 'Box', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'ratio',
			[
				'label' => esc_html__( 'Aspect Ratio', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => '4/5',
				'options' => [
					'1/1' => '1:1',
					'4/5' => '4:5',
					'3/4' => '3:4',
					'16/9' => '16:9',
					'custom' => esc_html__( 'Custom', 'jupiterx-core' ),
					'height' => esc_html__( 'Fixed Height', 'jupiterx-core' ),
				],
				'selectors_dictionary' => [
					'custom' => 'var(--raven-image-sequence-ratio, 1)',
					'height' => 'auto',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__frames' => 'aspect-ratio: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'custom_ratio',
			[
				'label' => esc_html__( 'Custom Ratio', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 0.1,
				'max' => 10,
				'step' => 0.01,
				'default' => 1.5,
				'description' => esc_html__( 'Width divided by height, for example 1.5 for 3:2.', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__frames' => '--raven-image-sequence-ratio: {{VALUE}};',
				],
				'condition' => [
					'ratio' => 'custom',
				],
			]
		);

		$this->add_responsive_control(
			'height',
			[
				'label' => esc_html__( 'Height', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'vh', 'em', 'rem' ],
				'range' => [
					'px' => [
						'min' => 50,
						'max' => 1200,
					],
					'vh' => [
						'min' => 5,
						'max' => 100,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 400,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__frames' => 'height: {{SIZE}}{{UNIT}};',
				],
				'condition' => [
					'ratio' => 'height',
				],
			]
		);

		$this->add_responsive_control(
			'width',
			[
				'label' => esc_html__( 'Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ '%', 'px', 'vw' ],
				'range' => [
					'%' => [
						'min' => 5,
						'max' => 100,
					],
					'px' => [
						'min' => 50,
						'max' => 1600,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence' => 'width: {{SIZE}}{{UNIT}};',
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
						'title' => esc_html__( 'Left', 'jupiterx-core' ),
						'icon' => 'eicon-h-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon' => 'eicon-h-align-center',
					],
					'right' => [
						'title' => esc_html__( 'Right', 'jupiterx-core' ),
						'icon' => 'eicon-h-align-right',
					],
				],
				'selectors_dictionary' => [
					'left' => 'margin-inline: 0 auto;',
					'center' => 'margin-inline: auto;',
					'right' => 'margin-inline: auto 0;',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence' => '{{VALUE}}',
				],
			]
		);

		$this->add_control(
			'box_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'description' => esc_html__( 'Shows behind frames that do not fill the box, and while frames load.', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__media' => 'background-color: {{VALUE}};',
				],
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'box_border',
				'selector' => '{{WRAPPER}} .raven-image-sequence__media',
			]
		);

		$this->add_responsive_control(
			'box_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem' ],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'box_shadow',
				'selector' => '{{WRAPPER}} .raven-image-sequence__media',
			]
		);

		$this->end_controls_section();
	}

	private function register_section_image_style() {
		$this->start_controls_section(
			'section_image_style',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'object_fit',
			[
				'label' => esc_html__( 'Object Fit', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'cover',
				'options' => [
					'cover' => esc_html__( 'Cover', 'jupiterx-core' ),
					'contain' => esc_html__( 'Contain', 'jupiterx-core' ),
				],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__frame' => 'object-fit: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'object_position',
			[
				'label' => esc_html__( 'Object Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'center center',
				'options' => [
					'top left' => esc_html__( 'Top Left', 'jupiterx-core' ),
					'top center' => esc_html__( 'Top Center', 'jupiterx-core' ),
					'top right' => esc_html__( 'Top Right', 'jupiterx-core' ),
					'center left' => esc_html__( 'Center Left', 'jupiterx-core' ),
					'center center' => esc_html__( 'Center Center', 'jupiterx-core' ),
					'center right' => esc_html__( 'Center Right', 'jupiterx-core' ),
					'bottom left' => esc_html__( 'Bottom Left', 'jupiterx-core' ),
					'bottom center' => esc_html__( 'Bottom Center', 'jupiterx-core' ),
					'bottom right' => esc_html__( 'Bottom Right', 'jupiterx-core' ),
				],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__frame' => 'object-position: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			[
				'name' => 'frame_filters',
				'selector' => '{{WRAPPER}} .raven-image-sequence__frames',
			]
		);

		$this->end_controls_section();
	}

	private function register_section_caption_style() {
		$this->start_controls_section(
			'section_caption_style',
			[
				'label' => esc_html__( 'Caption', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'caption!' => '',
				],
			]
		);

		$this->add_responsive_control(
			'caption_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => [
					'left' => [
						'title' => esc_html__( 'Left', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-center',
					],
					'right' => [
						'title' => esc_html__( 'Right', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-right',
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__caption' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'caption_color',
			[
				'label' => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__caption' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'caption_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__caption' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'caption_typography',
				'selector' => '{{WRAPPER}} .raven-image-sequence__caption',
			]
		);

		$this->add_responsive_control(
			'caption_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__caption' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'caption_spacing',
			[
				'label' => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'description' => esc_html__( 'Gap between the image and a caption below it, or the caption\'s inset from the edge on an overlay.', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence' => '--raven-image-sequence-caption-spacing: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_toggle_style() {
		$this->start_controls_section(
			'section_toggle_style',
			[
				'label' => esc_html__( 'Pause Button', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'play_on' => 'always',
					'pause_button' => 'yes',
				],
			]
		);

		$this->add_control(
			'toggle_position',
			[
				'label' => esc_html__( 'Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'bottom-right',
				'options' => [
					'top-left' => esc_html__( 'Top Left', 'jupiterx-core' ),
					'top-right' => esc_html__( 'Top Right', 'jupiterx-core' ),
					'bottom-left' => esc_html__( 'Bottom Left', 'jupiterx-core' ),
					'bottom-right' => esc_html__( 'Bottom Right', 'jupiterx-core' ),
				],
			]
		);

		$this->add_responsive_control(
			'toggle_offset',
			[
				'label' => esc_html__( 'Offset', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__toggle' => '--raven-image-sequence-toggle-offset: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'toggle_size',
			[
				'label' => esc_html__( 'Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 24,
						'max' => 80,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__toggle' => '--raven-image-sequence-toggle-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'toggle_color',
			[
				'label' => esc_html__( 'Icon Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__toggle, {{WRAPPER}} .raven-image-sequence__toggle:hover, {{WRAPPER}} .raven-image-sequence__toggle:focus' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'toggle_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__toggle, {{WRAPPER}} .raven-image-sequence__toggle:hover, {{WRAPPER}} .raven-image-sequence__toggle:focus' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'toggle_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-image-sequence__toggle, {{WRAPPER}} .raven-image-sequence__toggle:hover, {{WRAPPER}} .raven-image-sequence__toggle:focus' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Frames to play: gallery images with a URL, at most MAX_FRAMES.
	 *
	 * @param array $settings Widget settings for display.
	 *
	 * @return array List of [ 'id' => int, 'url' => string ].
	 */
	private function get_frames( $settings ) {
		$frames = [];

		if ( empty( $settings['frames'] ) || ! is_array( $settings['frames'] ) ) {
			return $frames;
		}

		foreach ( $settings['frames'] as $frame ) {
			if ( ! is_array( $frame ) || ( empty( $frame['id'] ) && empty( $frame['url'] ) ) ) {
				continue;
			}

			$frames[] = [
				'id' => empty( $frame['id'] ) ? 0 : absint( $frame['id'] ),
				'url' => empty( $frame['url'] ) ? '' : $frame['url'],
			];

			if ( count( $frames ) >= self::MAX_FRAMES ) {
				break;
			}
		}

		return $frames;
	}

	/**
	 * Image attributes for one frame, with srcset for media library images.
	 *
	 * @param array  $frame Frame, from get_frames().
	 * @param string $size  Registered image size name.
	 *
	 * @return array Attributes: src, srcset, sizes, width, height, alt. Empty without a URL.
	 */
	private function get_frame_image( $frame, $size ) {
		$image = [
			'src' => $frame['url'],
			'srcset' => '',
			'sizes' => '',
			'width' => 0,
			'height' => 0,
			'alt' => '',
		];

		if ( $frame['id'] ) {
			$source = wp_get_attachment_image_src( $frame['id'], $size );

			if ( ! empty( $source[0] ) ) {
				$image['src']    = $source[0];
				$image['width']  = (int) $source[1];
				$image['height'] = (int) $source[2];
				$image['srcset'] = (string) wp_get_attachment_image_srcset( $frame['id'], $size );
				$image['sizes']  = (string) wp_get_attachment_image_sizes( $frame['id'], $size );
			}

			$image['alt'] = trim( Control_Media::get_image_alt( $frame ) );
		}

		if ( empty( $image['src'] ) ) {
			return [];
		}

		return $image;
	}

	/**
	 * Parse "frame:ms" pairs into a map of zero-based frame index to hold time.
	 *
	 * @param string $holds  Raw setting, e.g. "1:800, 5:600".
	 * @param int    $count  Number of frames.
	 *
	 * @return array
	 */
	private function parse_holds( $holds, $count ) {
		$parsed = [];

		if ( ! is_string( $holds ) || '' === trim( $holds ) ) {
			return $parsed;
		}

		foreach ( preg_split( '/[,;\s]+/', $holds, -1, PREG_SPLIT_NO_EMPTY ) as $pair ) {
			if ( ! preg_match( '/^(\d+):(\d+)$/', $pair, $matches ) ) {
				continue;
			}

			$frame = (int) $matches[1];

			if ( $frame < 1 || $frame > $count ) {
				continue;
			}

			$parsed[ $frame - 1 ] = min( self::MAX_HOLD, max( self::MIN_INTERVAL, (int) $matches[2] ) );
		}

		return $parsed;
	}

	/**
	 * Frame interval from the setting, kept within the allowed range.
	 *
	 * @param mixed $interval Raw setting.
	 *
	 * @return int
	 */
	private function get_interval( $interval ) {
		if ( ! is_numeric( $interval ) ) {
			return self::DEFAULT_INTERVAL;
		}

		return min( self::MAX_INTERVAL, max( self::MIN_INTERVAL, (int) $interval ) );
	}

	/**
	 * Accessible name: the first frame's alt text, else the caption.
	 *
	 * @param array  $images  Frame images, from get_frame_image().
	 * @param string $caption Caption text.
	 *
	 * @return string
	 */
	private function get_accessible_name( $images, $caption ) {
		if ( ! empty( $images[0]['alt'] ) ) {
			return $images[0]['alt'];
		}

		return trim( wp_strip_all_tags( (string) $caption ) );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$size     = empty( $settings['frames_size_size'] ) ? 'large' : $settings['frames_size_size'];
		$images   = [];

		foreach ( $this->get_frames( $settings ) as $frame ) {
			$image = $this->get_frame_image( $frame, $size );

			if ( ! empty( $image ) ) {
				$images[] = $image;
			}
		}

		if ( empty( $images ) ) {
			$this->render_placeholder();
			return;
		}

		$count    = count( $images );
		$play_on  = in_array( $settings['play_on'], [ 'always', 'hover', 'click' ], true ) ? $settings['play_on'] : 'always';
		$order    = in_array( $settings['order'], [ 'forward', 'pingpong', 'random' ], true ) ? $settings['order'] : 'forward';
		$poster   = min( $count, max( 1, absint( $settings['poster_frame'] ) ) ) - 1;
		$caption  = isset( $settings['caption'] ) ? trim( (string) $settings['caption'] ) : '';
		$position = in_array( $settings['caption_position'], [ 'overlay-top', 'overlay-middle', 'overlay-bottom', 'below' ], true ) ? $settings['caption_position'] : 'overlay-bottom';
		$name     = $this->get_accessible_name( $images, $caption );
		$has_link = 'click' !== $play_on && ! empty( $settings['link']['url'] );
		$animates = $count > 1;

		$this->add_render_attribute( 'wrapper', 'class', [
			'raven-image-sequence',
			'raven-image-sequence--play-' . $play_on,
		] );

		if ( '' !== $caption ) {
			$this->add_render_attribute( 'wrapper', 'class', 'raven-image-sequence--caption-' . $position );
		}

		if ( $animates ) {
			$this->add_render_attribute( 'wrapper', 'data-config', wp_json_encode( [
				'interval' => $this->get_interval( $settings['frame_interval'] ),
				'holds' => (object) $this->parse_holds( $settings['frame_holds'], $count ),
				'order' => $order,
				'play' => $play_on,
				'poster' => $poster,
			] ) );
		}

		$this->add_render_attribute( 'box', 'class', 'raven-image-sequence__box' );

		if ( $has_link ) {
			$this->add_link_attributes( 'box', $settings['link'] );

			if ( '' !== $name ) {
				$this->add_render_attribute( 'box', 'aria-label', $name );
			}
		}

		$this->add_render_attribute( 'frames', 'class', 'raven-image-sequence__frames' );

		if ( $has_link ) {
			// The link carries the name; the frames are its content.
			$this->add_render_attribute( 'frames', 'aria-hidden', 'true' );
		} elseif ( '' !== $name ) {
			$this->add_render_attribute( 'frames', [
				'role' => 'img',
				'aria-label' => $name,
			] );
		} else {
			// No alt text and no caption: decorative.
			$this->add_render_attribute( 'frames', 'aria-hidden', 'true' );
		}

		$box_tag = $has_link ? 'a' : 'div';
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<div class="raven-image-sequence__media">
				<<?php echo esc_html( $box_tag ); ?> <?php $this->print_render_attribute_string( 'box' ); ?>>
					<div <?php $this->print_render_attribute_string( 'frames' ); ?>>
						<?php
						foreach ( $images as $index => $image ) {
							$this->print_frame( $image, $index, $poster );
						}
						?>
					</div>
					<?php
					if ( '' !== $caption && 'below' !== $position ) {
						$this->print_caption( $settings, $caption );
					}
					?>
				</<?php echo esc_html( $box_tag ); ?>>
				<?php
				if ( $animates ) {
					$this->print_controls( $settings, $play_on );
				}
				?>
			</div>
			<?php
			if ( '' !== $caption && 'below' === $position ) {
				$this->print_caption( $settings, $caption );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Print one frame. The poster frame loads like a normal image; the others
	 * keep their sources in data attributes until the handler preloads them.
	 *
	 * @param array $image  Frame image, from get_frame_image().
	 * @param int   $index  Zero-based frame index.
	 * @param int   $poster Zero-based poster frame index.
	 */
	private function print_frame( $image, $index, $poster ) {
		$is_poster = $index === $poster;
		$prefix    = $is_poster ? '' : 'data-';
		$attrs     = [
			'class' => 'raven-image-sequence__frame' . ( $is_poster ? ' is-active' : '' ),
			$prefix . 'src' => $image['src'],
			'alt' => $image['alt'],
			'decoding' => 'async',
			'draggable' => 'false',
		];

		if ( '' !== $image['srcset'] ) {
			$attrs[ $prefix . 'srcset' ] = $image['srcset'];
		}

		if ( '' !== $image['sizes'] ) {
			$attrs[ $prefix . 'sizes' ] = $image['sizes'];
		}

		if ( $image['width'] && $image['height'] ) {
			$attrs['width']  = $image['width'];
			$attrs['height'] = $image['height'];
		}

		if ( $is_poster ) {
			$attrs['loading'] = 'lazy';
		}

		$html = '';

		foreach ( $attrs as $key => $value ) {
			$value = in_array( $key, [ 'src', 'data-src' ], true ) ? esc_url( $value ) : esc_attr( $value );
			$html .= sprintf( ' %1$s="%2$s"', esc_attr( $key ), $value );
		}

		echo '<img' . $html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each attribute is escaped above.
	}

	/**
	 * Print the caption.
	 *
	 * @param array  $settings Widget settings for display.
	 * @param string $caption  Caption text.
	 */
	private function print_caption( $settings, $caption ) {
		$tag = in_array( $settings['caption_tag'], [ 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ], true ) ? $settings['caption_tag'] : 'div';

		printf(
			'<%1$s class="raven-image-sequence__caption">%2$s</%1$s>',
			esc_html( $tag ),
			wp_kses_post( $caption )
		);
	}

	/**
	 * Print the pause button (Always mode) or the play trigger (Click mode).
	 * The handler sets their labels and pressed state.
	 *
	 * @param array  $settings Widget settings for display.
	 * @param string $play_on  Play mode.
	 */
	private function print_controls( $settings, $play_on ) {
		if ( 'click' === $play_on ) {
			printf(
				'<button type="button" class="raven-image-sequence__trigger" aria-pressed="false" aria-label="%s" hidden></button>',
				esc_attr__( 'Play animation', 'jupiterx-core' )
			);
			return;
		}

		if ( 'always' !== $play_on || 'yes' !== $settings['pause_button'] ) {
			return;
		}

		$position = in_array( $settings['toggle_position'], [ 'top-left', 'top-right', 'bottom-left', 'bottom-right' ], true ) ? $settings['toggle_position'] : 'bottom-right';
		?>
		<button type="button" class="raven-image-sequence__toggle raven-image-sequence__toggle--<?php echo esc_attr( $position ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'Pause animation', 'jupiterx-core' ); ?>" hidden>
			<svg class="raven-image-sequence__icon-pause" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
			<svg class="raven-image-sequence__icon-play" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5.5v13l10.5-6.5z"/></svg>
		</button>
		<?php
	}

	/**
	 * Editor-only hint while the gallery is empty.
	 */
	private function render_placeholder() {
		if ( ! Elementor::$instance->editor->is_edit_mode() ) {
			return;
		}

		printf(
			'<div class="raven-image-sequence raven-image-sequence--empty"><div class="raven-image-sequence__placeholder">%s</div></div>',
			esc_html__( 'Add 2 or more images to the gallery to build the sequence.', 'jupiterx-core' )
		);
	}
}
