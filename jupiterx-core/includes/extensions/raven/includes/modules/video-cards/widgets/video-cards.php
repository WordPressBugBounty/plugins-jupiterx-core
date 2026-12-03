<?php
namespace JupiterX_Core\Raven\Modules\Video_Cards\Widgets;

use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Plugin as Elementor;
use Elementor\Repeater;
use JupiterX_Core\Raven\Base\Base_Widget;

defined( 'ABSPATH' ) || die();

/**
 * Video Cards widget.
 *
 * Cards that play a self-hosted, YouTube, Vimeo, or Instagram video in the
 * Advanced Video lightbox, laid out as a grid, carousel, or marquee.
 *
 * @since 4.65.0
 *
 * @SuppressWarnings(PHPMD)
 */
class Video_Cards extends Base_Widget {

	/**
	 * Sources a card can play.
	 */
	const SOURCES = [ 'hosted', 'youtube', 'vimeo', 'instagram' ];

	public function get_name() {
		return 'raven-video-cards';
	}

	public function get_title() {
		return esc_html__( 'Video Cards', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-video-cards';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), [ 'video', 'cards', 'youtube', 'vimeo', 'instagram', 'carousel', 'marquee', 'lightbox' ] );
	}

	public function get_script_depends() {
		return [ 'swiper' ];
	}

	public function get_style_depends() {
		return [ 'e-swiper', 'swiper' ];
	}

	protected function register_controls() {
		$this->register_section_cards();
		$this->register_section_layout();
		$this->register_section_elements();
		$this->register_section_preview();
		$this->register_section_carousel();
		$this->register_section_marquee();
		$this->register_section_card_style();
		$this->register_section_media_style();
		$this->register_section_content_style();
		$this->register_section_badge_style();
		$this->register_section_play_style();
		$this->register_section_cta_style();
		$this->register_section_navigation_style();
		$this->register_section_hover_style();
	}

	/**
	 * Nine placement options shared by the play button and the CTA.
	 *
	 * @return array
	 */
	private function get_position_options() {
		return [
			'top-left' => esc_html__( 'Top Left', 'jupiterx-core' ),
			'top-center' => esc_html__( 'Top Center', 'jupiterx-core' ),
			'top-right' => esc_html__( 'Top Right', 'jupiterx-core' ),
			'middle-left' => esc_html__( 'Middle Left', 'jupiterx-core' ),
			'middle-center' => esc_html__( 'Center', 'jupiterx-core' ),
			'middle-right' => esc_html__( 'Middle Right', 'jupiterx-core' ),
			'bottom-left' => esc_html__( 'Bottom Left', 'jupiterx-core' ),
			'bottom-center' => esc_html__( 'Bottom Center', 'jupiterx-core' ),
			'bottom-right' => esc_html__( 'Bottom Right', 'jupiterx-core' ),
		];
	}

	private function register_section_cards() {
		$this->start_controls_section(
			'section_cards',
			[
				'label' => esc_html__( 'Cards', 'jupiterx-core' ),
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'source',
			[
				'label' => esc_html__( 'Source', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'youtube',
				'options' => [
					'hosted' => esc_html__( 'Self Hosted', 'jupiterx-core' ),
					'youtube' => esc_html__( 'YouTube', 'jupiterx-core' ),
					'vimeo' => esc_html__( 'Vimeo', 'jupiterx-core' ),
					'instagram' => esc_html__( 'Instagram', 'jupiterx-core' ),
				],
			]
		);

		$repeater->add_control(
			'hosted_video',
			[
				'label' => esc_html__( 'Video', 'jupiterx-core' ),
				'type' => 'media',
				'media_types' => [ 'video' ],
				'condition' => [
					'source' => 'hosted',
				],
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'video_url',
			[
				'label' => esc_html__( 'Video URL', 'jupiterx-core' ),
				'type' => 'text',
				'input_type' => 'url',
				'placeholder' => 'https://',
				'label_block' => true,
				'description' => esc_html__( 'Paste a YouTube, Vimeo, or Instagram post/reel link.', 'jupiterx-core' ),
				'condition' => [
					'source!' => 'hosted',
				],
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'poster',
			[
				'label' => esc_html__( 'Custom Poster', 'jupiterx-core' ),
				'type' => 'media',
				'description' => esc_html__( 'Optional. Self-hosted videos show their first frame and YouTube/Vimeo show their thumbnail when no poster is set. Instagram has no thumbnail, so add a poster for Instagram cards.', 'jupiterx-core' ),
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'title',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'type' => 'text',
				'label_block' => true,
				'default' => esc_html__( 'Video title', 'jupiterx-core' ),
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'description',
			[
				'label' => esc_html__( 'Description', 'jupiterx-core' ),
				'type' => 'textarea',
				'rows' => 3,
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'icon',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'type' => 'icons',
				'skin' => 'inline',
				'label_block' => false,
			]
		);

		$repeater->add_control(
			'badge_label',
			[
				'label' => esc_html__( 'Badge Text', 'jupiterx-core' ),
				'type' => 'text',
				'placeholder' => esc_html__( 'Defaults to the platform name', 'jupiterx-core' ),
			]
		);

		$repeater->add_control(
			'cta_text',
			[
				'label' => esc_html__( 'CTA Text', 'jupiterx-core' ),
				'type' => 'text',
				'default' => esc_html__( 'Learn more', 'jupiterx-core' ),
				'separator' => 'before',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'cta_link',
			[
				'label' => esc_html__( 'CTA Link', 'jupiterx-core' ),
				'type' => 'url',
				'description' => esc_html__( 'Opens in a new tab.', 'jupiterx-core' ),
				'options' => [ 'url', 'nofollow' ],
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$this->add_control(
			'cards',
			[
				'type' => 'repeater',
				'fields' => $repeater->get_controls(),
				'title_field' => '{{{ title || source }}}',
				'default' => [
					[
						'source' => 'youtube',
						'video_url' => 'https://www.youtube.com/watch?v=XHOmBV4js_E',
						'title' => esc_html__( 'Video title #1', 'jupiterx-core' ),
						'description' => esc_html__( 'Add a short description for this video.', 'jupiterx-core' ),
					],
					[
						'source' => 'vimeo',
						'video_url' => 'https://vimeo.com/235215203',
						'title' => esc_html__( 'Video title #2', 'jupiterx-core' ),
						'description' => esc_html__( 'Add a short description for this video.', 'jupiterx-core' ),
					],
					[
						'source' => 'youtube',
						'video_url' => 'https://www.youtube.com/watch?v=XHOmBV4js_E',
						'title' => esc_html__( 'Video title #3', 'jupiterx-core' ),
						'description' => esc_html__( 'Add a short description for this video.', 'jupiterx-core' ),
					],
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_layout() {
		$this->start_controls_section(
			'section_layout',
			[
				'label' => esc_html__( 'Layout', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'layout',
			[
				'label' => esc_html__( 'Layout', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'grid',
				'options' => [
					'grid' => esc_html__( 'Grid', 'jupiterx-core' ),
					'carousel' => esc_html__( 'Carousel', 'jupiterx-core' ),
					'marquee' => esc_html__( 'Marquee', 'jupiterx-core' ),
				],
				'frontend_available' => true,
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label' => esc_html__( 'Columns', 'jupiterx-core' ),
				'type' => 'select',
				'default' => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options' => [
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				],
				'condition' => [
					'layout' => 'grid',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-columns: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'slides_per_view',
			[
				'label' => esc_html__( 'Slides Per View', 'jupiterx-core' ),
				'type' => 'select',
				'default' => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options' => [
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				],
				'condition' => [
					'layout' => 'carousel',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-slides: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'marquee_card_width',
			[
				'label' => esc_html__( 'Card Width', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px', 'vw' ],
				'range' => [
					'px' => [
						'min' => 120,
						'max' => 800,
					],
					'vw' => [
						'min' => 10,
						'max' => 100,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 320,
				],
				'condition' => [
					'layout' => 'marquee',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-card-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label' => esc_html__( 'Gap', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 24,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'media_ratio',
			[
				'label' => esc_html__( 'Media Aspect Ratio', 'jupiterx-core' ),
				'type' => 'select',
				'default' => '16 / 9',
				'options' => [
					'16 / 9' => '16:9',
					'21 / 9' => '21:9',
					'4 / 3' => '4:3',
					'3 / 2' => '3:2',
					'1 / 1' => '1:1',
					'4 / 5' => '4:5',
					'3 / 4' => '3:4',
					'9 / 16' => '9:16',
				],
				'description' => esc_html__( 'Sets the shape of the video area. Card width comes from the layout; card height is the video area plus any content below it.', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-ratio: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'content_position',
			[
				'label' => esc_html__( 'Content Position', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'overlay',
				'options' => [
					'overlay' => esc_html__( 'Over the Video', 'jupiterx-core' ),
					'below' => esc_html__( 'Below the Video', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'equal_height',
			[
				'label' => esc_html__( 'Equal Height', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
				'description' => esc_html__( 'Stretch cards in a row to the tallest card.', 'jupiterx-core' ),
				'condition' => [
					'content_position' => 'below',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_elements() {
		$this->start_controls_section(
			'section_elements',
			[
				'label' => esc_html__( 'Card Elements', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'show_title',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'title_tag',
			[
				'label' => esc_html__( 'Title HTML Tag', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'h3',
				'options' => [
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'h6' => 'H6',
					'div' => 'div',
					'p' => 'p',
				],
				'condition' => [
					'show_title' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_icon',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => '',
			]
		);

		$this->add_control(
			'show_description',
			[
				'label' => esc_html__( 'Description', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_badge',
			[
				'label' => esc_html__( 'Source Badge', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => '',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'badge_type',
			[
				'label' => esc_html__( 'Badge Type', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'text',
				'options' => [
					'text' => esc_html__( 'Text Label', 'jupiterx-core' ),
					'icon' => esc_html__( 'Platform Icon', 'jupiterx-core' ),
				],
				'condition' => [
					'show_badge' => 'yes',
				],
			]
		);

		$this->add_control(
			'badge_position',
			[
				'label' => esc_html__( 'Badge Position', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'top-left',
				'options' => [
					'top-left' => esc_html__( 'Top Left', 'jupiterx-core' ),
					'top-right' => esc_html__( 'Top Right', 'jupiterx-core' ),
					'bottom-left' => esc_html__( 'Bottom Left', 'jupiterx-core' ),
					'bottom-right' => esc_html__( 'Bottom Right', 'jupiterx-core' ),
				],
				'condition' => [
					'show_badge' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_play_button',
			[
				'label' => esc_html__( 'Play Button', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'play_icon',
			[
				'label' => esc_html__( 'Play Icon', 'jupiterx-core' ),
				'type' => 'icons',
				'default' => [
					'value' => 'fas fa-play',
					'library' => 'fa-solid',
				],
				'condition' => [
					'show_play_button' => 'yes',
				],
			]
		);

		$this->add_control(
			'play_position',
			[
				'label' => esc_html__( 'Play Button Position', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'middle-center',
				'options' => $this->get_position_options(),
				'condition' => [
					'show_play_button' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_cta',
			[
				'label' => esc_html__( 'CTA Button', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => '',
				'separator' => 'before',
				'description' => esc_html__( 'Shown on cards that have CTA text and a link.', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'cta_position',
			[
				'label' => esc_html__( 'CTA Position', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'content',
				'options' => array_merge(
					[ 'content' => esc_html__( 'After Description', 'jupiterx-core' ) ],
					$this->get_position_options()
				),
				'description' => esc_html__( 'Positions other than After Description place the CTA over the video.', 'jupiterx-core' ),
				'condition' => [
					'show_cta' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_preview() {
		$this->start_controls_section(
			'section_preview',
			[
				'label' => esc_html__( 'Video Preview', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'preview_mode',
			[
				'label' => esc_html__( 'Preview Mode', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'poster',
				'options' => [
					'poster' => esc_html__( 'Poster', 'jupiterx-core' ),
					'autoplay' => esc_html__( 'Muted Autoplay', 'jupiterx-core' ),
					'hover' => esc_html__( 'Play on Hover', 'jupiterx-core' ),
				],
				'description' => esc_html__( 'Muted Autoplay plays self-hosted, YouTube, and Vimeo videos. Play on Hover applies only to self-hosted videos. Instagram cards keep their poster until clicked.', 'jupiterx-core' ),
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'youtube_privacy',
			[
				'label' => esc_html__( 'YouTube Privacy Mode', 'jupiterx-core' ),
				'type' => 'switcher',
				'description' => esc_html__( 'Plays YouTube videos from youtube-nocookie.com.', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'lightbox_note',
			[
				'type' => 'raw_html',
				'raw' => esc_html__( 'Clicking a card opens its video in the Advanced Video lightbox. Whether a YouTube, Vimeo, or Instagram video starts on its own there depends on the provider and the visitor\'s browser.', 'jupiterx-core' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			]
		);

		$this->end_controls_section();
	}

	private function register_section_carousel() {
		$this->start_controls_section(
			'section_carousel',
			[
				'label' => esc_html__( 'Carousel', 'jupiterx-core' ),
				'condition' => [
					'layout' => 'carousel',
				],
			]
		);

		$this->add_control(
			'show_arrows',
			[
				'label' => esc_html__( 'Arrows', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'show_dots',
			[
				'label' => esc_html__( 'Dots', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'loop',
			[
				'label' => esc_html__( 'Loop', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'auto_advance',
			[
				'label' => esc_html__( 'Auto-advance', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => '',
				'description' => esc_html__( 'Moves to the next card automatically. This is separate from video preview playback.', 'jupiterx-core' ),
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'auto_advance_interval',
			[
				'label' => esc_html__( 'Auto-advance Interval (ms)', 'jupiterx-core' ),
				'type' => 'number',
				'min' => 1000,
				'step' => 500,
				'default' => 5000,
				'condition' => [
					'auto_advance' => 'yes',
				],
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'pause_on_hover',
			[
				'label' => esc_html__( 'Pause on Hover', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
				'condition' => [
					'auto_advance' => 'yes',
				],
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'transition_speed',
			[
				'label' => esc_html__( 'Slide Speed (ms)', 'jupiterx-core' ),
				'type' => 'number',
				'min' => 100,
				'step' => 100,
				'default' => 600,
				'frontend_available' => true,
			]
		);

		$this->end_controls_section();
	}

	private function register_section_marquee() {
		$this->start_controls_section(
			'section_marquee',
			[
				'label' => esc_html__( 'Marquee', 'jupiterx-core' ),
				'condition' => [
					'layout' => 'marquee',
				],
			]
		);

		$this->add_control(
			'marquee_direction',
			[
				'label' => esc_html__( 'Direction', 'jupiterx-core' ),
				'type' => 'choose',
				'default' => 'left',
				'toggle' => false,
				'options' => [
					'left' => [
						'title' => esc_html__( 'Left', 'jupiterx-core' ),
						'icon' => 'eicon-arrow-left',
					],
					'right' => [
						'title' => esc_html__( 'Right', 'jupiterx-core' ),
						'icon' => 'eicon-arrow-right',
					],
				],
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'marquee_speed',
			[
				'label' => esc_html__( 'Speed (px per second)', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 5,
						'max' => 300,
					],
				],
				'default' => [
					'size' => 40,
				],
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'marquee_pause_on_hover',
			[
				'label' => esc_html__( 'Pause on Hover', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
			]
		);

		$this->end_controls_section();
	}

	private function register_section_card_style() {
		$this->start_controls_section(
			'section_card_style',
			[
				'label' => esc_html__( 'Card', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_control(
			'card_background_color',
			[
				'label' => esc_html__( 'Content Background', 'jupiterx-core' ),
				'type' => 'color',
				'description' => esc_html__( 'Background behind content shown below the video.', 'jupiterx-core' ),
				'condition' => [
					'content_position' => 'below',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-card' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'card_border',
				'selector' => '{{WRAPPER}} .raven-video-cards-card::after',
			]
		);

		$this->add_responsive_control(
			'card_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'default' => [
					'top' => 8,
					'right' => 8,
					'bottom' => 8,
					'left' => 8,
					'unit' => 'px',
					'isLinked' => true,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_media_style() {
		$this->start_controls_section(
			'section_media_style',
			[
				'label' => esc_html__( 'Media Overlay', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'media_overlay',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-video-cards-overlay',
				'fields_options' => [
					'background' => [
						'default' => 'gradient',
					],
					'color' => [
						'default' => 'rgba(0, 0, 0, 0)',
					],
					'color_stop' => [
						'default' => [
							'unit' => '%',
							'size' => 35,
						],
					],
					'color_b' => [
						'default' => 'rgba(0, 0, 0, 0.7)',
					],
					'gradient_angle' => [
						'default' => [
							'unit' => 'deg',
							'size' => 180,
						],
					],
				],
			]
		);

		$this->start_controls_tabs( 'media_overlay_tabs' );

		$this->start_controls_tab(
			'media_overlay_tab_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'media_overlay_opacity',
			[
				'label' => esc_html__( 'Opacity', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 1,
						'step' => 0.05,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-overlay' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'media_overlay_tab_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'media_overlay_opacity_hover',
			[
				'label' => esc_html__( 'Opacity', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 1,
						'step' => 0.05,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-item:hover .raven-video-cards-overlay' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function register_section_content_style() {
		$this->start_controls_section(
			'section_content_style',
			[
				'label' => esc_html__( 'Content', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_responsive_control(
			'content_alignment',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => 'choose',
				'default' => 'left',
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
				'selectors_dictionary' => [
					'left' => 'text-align: left; align-items: flex-start;',
					'center' => 'text-align: center; align-items: center;',
					'right' => 'text-align: right; align-items: flex-end;',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-content' => '{{VALUE}}',
				],
			]
		);

		$this->add_responsive_control(
			'content_vertical_position',
			[
				'label' => esc_html__( 'Vertical Position', 'jupiterx-core' ),
				'type' => 'choose',
				'default' => 'bottom',
				'options' => [
					'top' => [
						'title' => esc_html__( 'Top', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-top',
					],
					'middle' => [
						'title' => esc_html__( 'Middle', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-middle',
					],
					'bottom' => [
						'title' => esc_html__( 'Bottom', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-bottom',
					],
				],
				'selectors_dictionary' => [
					'top' => 'flex-start',
					'middle' => 'center',
					'bottom' => 'flex-end',
				],
				'condition' => [
					'content_position' => 'overlay',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-content-overlay .raven-video-cards-content' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'content_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', 'em', '%' ],
				'description' => esc_html__( 'Space between the card edge and its content.', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'content_spacing',
			[
				'label' => esc_html__( 'Spacing Between Elements', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-content' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_icon_style',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
				'condition' => [
					'show_icon' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'icon_size',
			[
				'label' => esc_html__( 'Size', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 8,
						'max' => 100,
					],
				],
				'condition' => [
					'show_icon' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-icon' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'condition' => [
					'show_icon' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-icon' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-video-cards-icon svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'heading_title_style',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
				'condition' => [
					'show_title' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'title_typography',
				'selector' => '{{WRAPPER}} .raven-video-cards-title',
				'condition' => [
					'show_title' => 'yes',
				],
			]
		);

		$this->add_control(
			'title_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'condition' => [
					'show_title' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'heading_description_style',
			[
				'label' => esc_html__( 'Description', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
				'condition' => [
					'show_description' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'description_typography',
				'selector' => '{{WRAPPER}} .raven-video-cards-description',
				'condition' => [
					'show_description' => 'yes',
				],
			]
		);

		$this->add_control(
			'description_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'condition' => [
					'show_description' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-description' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_badge_style() {
		$this->start_controls_section(
			'section_badge_style',
			[
				'label' => esc_html__( 'Source Badge', 'jupiterx-core' ),
				'tab' => 'style',
				'condition' => [
					'show_badge' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'badge_typography',
				'selector' => '{{WRAPPER}} .raven-video-cards-badge',
				'condition' => [
					'badge_type' => 'text',
				],
			]
		);

		$this->add_responsive_control(
			'badge_icon_size',
			[
				'label' => esc_html__( 'Icon Size', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 8,
						'max' => 60,
					],
				],
				'condition' => [
					'badge_type' => 'icon',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-badge' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'badge_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-badge' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-video-cards-badge svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'badge_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-badge' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'badge_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'badge_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-badge' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'badge_offset',
			[
				'label' => esc_html__( 'Distance From Edge', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-badge' => '--raven-video-cards-offset: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_play_style() {
		$this->start_controls_section(
			'section_play_style',
			[
				'label' => esc_html__( 'Play Button', 'jupiterx-core' ),
				'tab' => 'style',
				'condition' => [
					'show_play_button' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'play_size',
			[
				'label' => esc_html__( 'Button Size', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 24,
						'max' => 160,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-play' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'play_icon_size',
			[
				'label' => esc_html__( 'Icon Size', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 8,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-play' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'play_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-play' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'play_offset',
			[
				'label' => esc_html__( 'Distance From Edge', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 80,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-play' => '--raven-video-cards-offset: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'play_tabs' );

		$this->start_controls_tab(
			'play_tab_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'play_color',
			[
				'label' => esc_html__( 'Icon Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-play' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-video-cards-play svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'play_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-play' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'play_tab_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'play_color_hover',
			[
				'label' => esc_html__( 'Icon Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-item:hover .raven-video-cards-play' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-video-cards-item:hover .raven-video-cards-play svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'play_background_hover',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-item:hover .raven-video-cards-play' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function register_section_cta_style() {
		$this->start_controls_section(
			'section_cta_style',
			[
				'label' => esc_html__( 'CTA Button', 'jupiterx-core' ),
				'tab' => 'style',
				'condition' => [
					'show_cta' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'cta_typography',
				'selector' => '{{WRAPPER}} .raven-video-cards-cta',
			]
		);

		$this->add_responsive_control(
			'cta_width',
			[
				'label' => esc_html__( 'Width', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px', '%' ],
				'range' => [
					'px' => [
						'min' => 40,
						'max' => 500,
					],
					'%' => [
						'min' => 10,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-cta' => 'width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'cta_height',
			[
				'label' => esc_html__( 'Height', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 20,
						'max' => 120,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-cta' => 'height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'cta_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-cta' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'cta_offset',
			[
				'label' => esc_html__( 'Distance From Edge', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 80,
					],
				],
				'condition' => [
					'cta_position!' => 'content',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-cta' => '--raven-video-cards-offset: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'cta_tabs' );

		$this->start_controls_tab(
			'cta_tab_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'cta_color',
			[
				'label' => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-cta' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'cta_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-cta' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'cta_tab_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'cta_color_hover',
			[
				'label' => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-cta:hover, {{WRAPPER}} .raven-video-cards-cta:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'cta_background_hover',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-cta:hover, {{WRAPPER}} .raven-video-cards-cta:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function register_section_navigation_style() {
		$this->start_controls_section(
			'section_navigation_style',
			[
				'label' => esc_html__( 'Carousel Navigation', 'jupiterx-core' ),
				'tab' => 'style',
				'condition' => [
					'layout' => 'carousel',
				],
			]
		);

		$this->add_control(
			'heading_arrows_style',
			[
				'label' => esc_html__( 'Arrows', 'jupiterx-core' ),
				'type' => 'heading',
				'condition' => [
					'show_arrows' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'arrow_size',
			[
				'label' => esc_html__( 'Size', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 20,
						'max' => 100,
					],
				],
				'condition' => [
					'show_arrows' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'arrow_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'condition' => [
					'show_arrows' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-arrow' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrow_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'condition' => [
					'show_arrows' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-arrow' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'heading_dots_style',
			[
				'label' => esc_html__( 'Dots', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
				'condition' => [
					'show_dots' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'dot_size',
			[
				'label' => esc_html__( 'Size', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 4,
						'max' => 24,
					],
				],
				'condition' => [
					'show_dots' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-dots' => '--raven-video-cards-dot-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'dot_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'condition' => [
					'show_dots' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-dots' => '--raven-video-cards-dot-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'dot_active_color',
			[
				'label' => esc_html__( 'Active Color', 'jupiterx-core' ),
				'type' => 'color',
				'condition' => [
					'show_dots' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards-dots' => '--raven-video-cards-dot-active-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_hover_style() {
		$this->start_controls_section(
			'section_hover_style',
			[
				'label' => esc_html__( 'Hover Effects', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_control(
			'hover_lift',
			[
				'label' => esc_html__( 'Lift', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'hover_lift_amount',
			[
				'label' => esc_html__( 'Lift Amount', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 40,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 6,
				],
				'condition' => [
					'hover_lift' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-lift: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'hover_zoom',
			[
				'label' => esc_html__( 'Media Zoom', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'hover_zoom_amount',
			[
				'label' => esc_html__( 'Zoom Amount', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 1.01,
						'max' => 1.5,
						'step' => 0.01,
					],
				],
				'default' => [
					'size' => 1.06,
				],
				'condition' => [
					'hover_zoom' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-zoom: {{SIZE}};',
				],
			]
		);

		$this->add_control(
			'hover_duration',
			[
				'label' => esc_html__( 'Lift & Zoom Duration (ms)', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 100,
						'max' => 1500,
						'step' => 50,
					],
				],
				'default' => [
					'size' => 400,
				],
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-duration: {{SIZE}}ms;',
				],
			]
		);

		$this->add_control(
			'hover_shadow',
			[
				'label' => esc_html__( 'Shadow', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'hover_shadow_color',
			[
				'label' => esc_html__( 'Shadow Color', 'jupiterx-core' ),
				'type' => 'color',
				'default' => 'rgba(0, 0, 0, 0.28)',
				'condition' => [
					'hover_shadow' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-shadow-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'hover_shadow_blur',
			[
				'label' => esc_html__( 'Shadow Size', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 4,
						'max' => 60,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 24,
				],
				'condition' => [
					'hover_shadow' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-video-cards' => '--raven-video-cards-shadow-blur: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$cards    = ! empty( $settings['cards'] ) && is_array( $settings['cards'] ) ? $settings['cards'] : [];

		if ( empty( $cards ) ) {
			return;
		}

		$layout = in_array( $settings['layout'], [ 'grid', 'carousel', 'marquee' ], true ) ? $settings['layout'] : 'grid';

		$classes = [
			'raven-video-cards',
			'raven-video-cards-layout-' . $layout,
			'raven-video-cards-content-' . ( 'below' === $settings['content_position'] ? 'below' : 'overlay' ),
		];

		$hover_effects = [
			'hover_lift' => 'lift',
			'hover_zoom' => 'zoom',
			'hover_shadow' => 'shadow',
		];

		foreach ( $hover_effects as $setting => $class ) {
			if ( 'yes' === $settings[ $setting ] ) {
				$classes[] = 'raven-video-cards-hover-' . $class;
			}
		}

		if ( 'below' === $settings['content_position'] && 'yes' === $settings['equal_height'] ) {
			$classes[] = 'raven-video-cards-equal-height';
		}

		if ( 'marquee' === $layout ) {
			$classes[] = 'raven-video-cards-marquee-' . ( 'right' === $settings['marquee_direction'] ? 'right' : 'left' );

			if ( 'yes' === $settings['marquee_pause_on_hover'] ) {
				$classes[] = 'raven-video-cards-marquee-pausable';
			}
		}

		$this->add_render_attribute( 'wrapper', 'class', $classes );
		?>
		<div <?php echo $this->get_render_attribute_string( 'wrapper' ); ?>>
			<?php
			switch ( $layout ) {
				case 'carousel':
					$this->render_carousel( $cards, $settings );
					break;

				case 'marquee':
					$this->render_marquee( $cards, $settings );
					break;

				default:
					$this->render_grid( $cards, $settings );
			}

			$this->render_lightbox();
			?>
		</div>
		<?php
	}

	private function render_grid( $cards, $settings ) {
		?>
		<div class="raven-video-cards-grid" role="list">
			<?php foreach ( $cards as $index => $card ) : ?>
				<div class="raven-video-cards-item" role="listitem">
					<?php $this->render_card( $card, $index, $settings ); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private function render_carousel( $cards, $settings ) {
		?>
		<div class="raven-video-cards-carousel">
			<div class="raven-video-cards-viewport swiper">
				<div class="swiper-wrapper">
					<?php foreach ( $cards as $index => $card ) : ?>
						<div class="raven-video-cards-item swiper-slide">
							<?php $this->render_card( $card, $index, $settings ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
			<?php if ( 'yes' === $settings['show_arrows'] ) : ?>
				<button type="button" class="raven-video-cards-arrow raven-video-cards-arrow-prev" aria-label="<?php esc_attr_e( 'Previous videos', 'jupiterx-core' ); ?>">
					<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M15.4 4.6 8 12l7.4 7.4 1.4-1.4-6-6 6-6z" fill="currentColor"/></svg>
				</button>
				<button type="button" class="raven-video-cards-arrow raven-video-cards-arrow-next" aria-label="<?php esc_attr_e( 'Next videos', 'jupiterx-core' ); ?>">
					<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M8.6 4.6 16 12l-7.4 7.4-1.4-1.4 6-6-6-6z" fill="currentColor"/></svg>
				</button>
			<?php endif; ?>
			<?php if ( 'yes' === $settings['show_dots'] ) : ?>
				<div class="raven-video-cards-dots"></div>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_marquee( $cards, $settings ) {
		?>
		<div class="raven-video-cards-viewport raven-video-cards-marquee">
			<div class="raven-video-cards-track">
				<div class="raven-video-cards-group" role="list">
					<?php foreach ( $cards as $index => $card ) : ?>
						<div class="raven-video-cards-item" role="listitem">
							<?php $this->render_card( $card, $index, $settings ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Lightbox markup, shared with the Advanced Video widget's lightbox.
	 */
	private function render_lightbox() {
		?>
		<div class="raven-modal raven-video-cards-lightbox" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Video player', 'jupiterx-core' ); ?>"
			data-fallback-text="<?php esc_attr_e( 'This post can\'t be shown here. It may be private, removed, or blocked by your browser.', 'jupiterx-core' ); ?>"
			data-fallback-link="<?php esc_attr_e( 'View on Instagram', 'jupiterx-core' ); ?>"
			data-unavailable-text="<?php esc_attr_e( 'This video is not available.', 'jupiterx-core' ); ?>">
			<button type="button" class="close" aria-label="<?php esc_attr_e( 'Close video', 'jupiterx-core' ); ?>">&times;</button>
			<div class="modal-content"></div>
		</div>
		<?php
	}

	private function render_card( $card, $index, $settings ) {
		$media     = $this->get_card_media( $card, $settings );
		$title     = isset( $card['title'] ) ? trim( (string) $card['title'] ) : '';
		$overlay   = 'below' !== $settings['content_position'];
		$cta       = $this->get_cta( $card, $settings );
		$cta_inner = $cta && 'content' === $settings['cta_position'];

		$card_key = 'card-' . $index;

		$this->add_render_attribute( $card_key, [
			'class' => [
				'raven-video-cards-card',
				'raven-video-cards-source-' . $media['source'],
				'elementor-repeater-item-' . ( isset( $card['_id'] ) ? $card['_id'] : $index ),
			],
		] );

		if ( $media['valid'] ) {
			$this->add_render_attribute( $card_key, [
				'data-source' => $media['source'],
				'data-src' => esc_url( $media['src'] ),
				'data-ratio' => $media['ratio'],
				'data-original' => esc_url( $media['original'] ),
			] );
		} else {
			$this->add_render_attribute( $card_key, 'class', 'raven-video-cards-unavailable' );
		}

		/* translators: %s: Video title. */
		$trigger_label = '' !== $title ? sprintf( __( 'Play video: %s', 'jupiterx-core' ), $title ) : sprintf(
			/* translators: %d: Card number. */
			__( 'Play video %d', 'jupiterx-core' ),
			$index + 1
		);
		?>
		<div <?php echo $this->get_render_attribute_string( $card_key ); ?>>
			<div class="raven-video-cards-media">
				<div class="raven-video-cards-media-inner">
					<?php $this->render_preview( $card, $media, $settings ); ?>
					<span class="raven-video-cards-overlay" aria-hidden="true"></span>
				</div>

				<?php if ( $media['valid'] ) : ?>
					<button type="button" class="raven-video-cards-trigger" aria-haspopup="dialog" aria-label="<?php echo esc_attr( $trigger_label ); ?>">
						<?php if ( 'yes' === $settings['show_play_button'] ) : ?>
							<span class="raven-video-cards-play raven-video-cards-position-<?php echo esc_attr( $this->sanitize_position( $settings['play_position'], 'middle-center' ) ); ?>" aria-hidden="true">
								<?php Icons_Manager::render_icon( $settings['play_icon'], [ 'aria-hidden' => 'true' ] ); ?>
							</span>
						<?php endif; ?>
					</button>
				<?php elseif ( Elementor::$instance->editor->is_edit_mode() ) : ?>
					<span class="raven-video-cards-notice"><?php echo esc_html( $media['notice'] ); ?></span>
				<?php endif; ?>

				<?php $this->render_badge( $card, $media, $settings ); ?>

				<?php
				if ( $cta && ! $cta_inner ) {
					$this->render_cta( $cta, 'raven-video-cards-position-' . $this->sanitize_position( $settings['cta_position'], 'bottom-right' ) );
				}

				if ( $overlay ) {
					$this->render_card_content( $card, $settings, $cta_inner ? $cta : null );
				}
				?>
			</div>

			<?php
			if ( ! $overlay ) {
				$this->render_card_content( $card, $settings, $cta_inner ? $cta : null );
			}
			?>
		</div>
		<?php
	}

	private function render_preview( $card, $media, $settings ) {
		$poster = $this->get_poster_html( $card );

		if ( 'hosted' === $media['source'] && $media['valid'] ) {
			$preview_mode = in_array( $settings['preview_mode'], [ 'poster', 'autoplay', 'hover' ], true ) ? $settings['preview_mode'] : 'poster';

			// A custom poster in poster mode needs no video element at all.
			if ( 'poster' === $preview_mode && $poster ) {
				echo $poster;
				return;
			}

			// The #t fragment makes browsers paint the first frame as the preview.
			printf(
				'<video class="raven-video-cards-preview" src="%1$s" muted playsinline preload="%2$s" %3$s aria-hidden="true" tabindex="-1" data-preview="%4$s"></video>',
				esc_url( $media['src'] . '#t=0.001' ),
				'autoplay' === $preview_mode ? 'auto' : 'metadata',
				'poster' === $preview_mode ? '' : 'loop',
				esc_attr( $preview_mode )
			);

			echo $poster;
			return;
		}

		// YouTube and Vimeo previews load when the card scrolls into view; the still stays on top until the video plays.
		if ( $media['valid'] && ! empty( $media['preview_src'] ) && 'autoplay' === $settings['preview_mode'] ) {
			printf(
				'<span class="raven-video-cards-embed-preview" data-src="%1$s" data-source="%2$s" style="--raven-video-cards-embed-ratio: %3$s;" aria-hidden="true"></span>',
				esc_url( $media['preview_src'] ),
				esc_attr( $media['source'] ),
				esc_attr( $media['ratio'] > 0 ? $media['ratio'] : round( 16 / 9, 4 ) )
			);
		}

		if ( $poster ) {
			echo $poster;
			return;
		}

		if ( ! empty( $media['thumbnail'] ) ) {
			printf(
				'<img class="raven-video-cards-poster" src="%s" alt="" loading="lazy" decoding="async">',
				esc_url( $media['thumbnail'] )
			);
			return;
		}

		?>
		<span class="raven-video-cards-placeholder" aria-hidden="true">
			<?php $this->render_source_icon( $media['source'] ); ?>
		</span>
		<?php
	}

	private function get_poster_html( $card ) {
		if ( empty( $card['poster']['url'] ) ) {
			return '';
		}

		$attributes = [
			'class' => 'raven-video-cards-poster',
			'alt' => '',
			'loading' => 'lazy',
			'decoding' => 'async',
		];

		if ( ! empty( $card['poster']['id'] ) ) {
			$poster_id = apply_filters( 'wpml_object_id', $card['poster']['id'], 'attachment', true );
			$html      = wp_get_attachment_image( $poster_id, 'large', false, $attributes );

			if ( $html ) {
				return $html;
			}
		}

		return sprintf(
			'<img class="raven-video-cards-poster" src="%s" alt="" loading="lazy" decoding="async">',
			esc_url( $card['poster']['url'] )
		);
	}

	private function render_badge( $card, $media, $settings ) {
		if ( 'yes' !== $settings['show_badge'] ) {
			return;
		}

		$label    = ! empty( $card['badge_label'] ) ? $card['badge_label'] : $media['label'];
		$position = in_array( $settings['badge_position'], [ 'top-left', 'top-right', 'bottom-left', 'bottom-right' ], true ) ? $settings['badge_position'] : 'top-left';
		$type     = 'icon' === $settings['badge_type'] ? 'icon' : 'text';
		?>
		<span class="raven-video-cards-badge raven-video-cards-badge-<?php echo esc_attr( $type ); ?> raven-video-cards-position-<?php echo esc_attr( $position ); ?>">
			<?php if ( 'icon' === $type ) : ?>
				<?php $this->render_source_icon( $media['source'] ); ?>
				<span class="elementor-screen-only"><?php echo esc_html( $label ); ?></span>
			<?php else : ?>
				<?php echo esc_html( $label ); ?>
			<?php endif; ?>
		</span>
		<?php
	}

	private function render_source_icon( $source ) {
		$icons = [
			'youtube' => [
				'value' => 'fab fa-youtube',
				'library' => 'fa-brands',
			],
			'vimeo' => [
				'value' => 'fab fa-vimeo-v',
				'library' => 'fa-brands',
			],
			'instagram' => [
				'value' => 'fab fa-instagram',
				'library' => 'fa-brands',
			],
			'hosted' => [
				'value' => 'fas fa-video',
				'library' => 'fa-solid',
			],
		];

		Icons_Manager::render_icon( isset( $icons[ $source ] ) ? $icons[ $source ] : $icons['hosted'], [ 'aria-hidden' => 'true' ] );
	}

	private function render_card_content( $card, $settings, $cta ) {
		$title       = isset( $card['title'] ) ? trim( (string) $card['title'] ) : '';
		$description = isset( $card['description'] ) ? trim( (string) $card['description'] ) : '';
		$show_icon   = 'yes' === $settings['show_icon'] && ! empty( $card['icon']['value'] );
		$show_title  = 'yes' === $settings['show_title'] && '' !== $title;
		$show_desc   = 'yes' === $settings['show_description'] && '' !== $description;

		if ( ! $show_icon && ! $show_title && ! $show_desc && ! $cta ) {
			return;
		}

		$title_tag = in_array( $settings['title_tag'], [ 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ], true ) ? $settings['title_tag'] : 'h3';
		?>
		<div class="raven-video-cards-content">
			<?php if ( $show_icon ) : ?>
				<span class="raven-video-cards-icon">
					<?php Icons_Manager::render_icon( $card['icon'], [ 'aria-hidden' => 'true' ] ); ?>
				</span>
			<?php endif; ?>

			<?php if ( $show_title ) : ?>
				<<?php echo esc_attr( $title_tag ); ?> class="raven-video-cards-title"><?php echo esc_html( $title ); ?></<?php echo esc_attr( $title_tag ); ?>>
			<?php endif; ?>

			<?php if ( $show_desc ) : ?>
				<div class="raven-video-cards-description"><?php echo wp_kses_post( nl2br( $description ) ); ?></div>
			<?php endif; ?>

			<?php
			if ( $cta ) {
				$this->render_cta( $cta, 'raven-video-cards-cta-inline' );
			}
			?>
		</div>
		<?php
	}

	private function get_cta( $card, $settings ) {
		if ( 'yes' !== $settings['show_cta'] || empty( $card['cta_text'] ) || empty( $card['cta_link']['url'] ) ) {
			return null;
		}

		$url = esc_url( $card['cta_link']['url'] );

		if ( empty( $url ) ) {
			return null;
		}

		$rel = [ 'noopener', 'noreferrer' ];

		if ( ! empty( $card['cta_link']['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}

		return [
			'url' => $url,
			'text' => $card['cta_text'],
			'rel' => implode( ' ', $rel ),
		];
	}

	private function render_cta( $cta, $class ) {
		printf(
			'<a class="raven-video-cards-cta %1$s" href="%2$s" target="_blank" rel="%3$s">%4$s</a>',
			esc_attr( $class ),
			esc_url( $cta['url'] ),
			esc_attr( $cta['rel'] ),
			esc_html( $cta['text'] )
		);
	}

	private function sanitize_position( $position, $fallback ) {
		return array_key_exists( $position, $this->get_position_options() ) ? $position : $fallback;
	}

	/**
	 * Resolve and validate a card's video.
	 *
	 * @param array $card     Repeater item.
	 * @param array $settings Widget settings.
	 *
	 * @return array {
	 *     @type string $source    One of self::SOURCES.
	 *     @type bool   $valid     Whether the card can be played.
	 *     @type string $src       Hosted file or embed URL loaded in the lightbox.
	 *     @type string $original  Public URL of the video or post.
	 *     @type string $thumbnail Provider thumbnail.
	 *     @type float  $ratio     Width / height for the lightbox.
	 *     @type string $label     Platform name.
	 *     @type string $notice    Editor-only reason when not valid.
	 * }
	 */
	private function get_card_media( $card, $settings ) {
		$source = in_array( $card['source'], self::SOURCES, true ) ? $card['source'] : 'youtube';
		$labels = [
			'hosted' => esc_html__( 'Video', 'jupiterx-core' ),
			'youtube' => 'YouTube',
			'vimeo' => 'Vimeo',
			'instagram' => 'Instagram',
		];

		$media = [
			'source' => $source,
			'valid' => false,
			'src' => '',
			'original' => '',
			'thumbnail' => '',
			'preview_src' => '',
			'ratio' => round( 16 / 9, 4 ),
			'label' => $labels[ $source ],
			'notice' => esc_html__( 'Add a video to this card.', 'jupiterx-core' ),
		];

		if ( 'hosted' === $source ) {
			return $this->get_hosted_media( $card, $media );
		}

		$url = isset( $card['video_url'] ) ? trim( (string) $card['video_url'] ) : '';

		if ( '' === $url ) {
			return $media;
		}

		$media['notice'] = sprintf(
			/* translators: %s: Platform name. */
			esc_html__( 'This is not a valid %s link.', 'jupiterx-core' ),
			$labels[ $source ]
		);

		$url = esc_url_raw( $url, [ 'http', 'https' ] );

		if ( empty( $url ) ) {
			return $media;
		}

		switch ( $source ) {
			case 'youtube':
				$video = $this->parse_youtube_url( $url );

				if ( ! $video ) {
					return $media;
				}

				$query = [
					'autoplay' => 1,
					'rel' => 0,
					'playsinline' => 1,
				];

				if ( $video['start'] ) {
					$query['start'] = $video['start'];
				}

				$host = 'yes' === $settings['youtube_privacy'] ? 'https://www.youtube-nocookie.com' : 'https://www.youtube.com';

				$media['src']         = add_query_arg( $query, $host . '/embed/' . $video['id'] );
				$media['preview_src'] = $this->get_youtube_preview_src( $host, $video );
				$media['original']    = 'https://www.youtube.com/watch?v=' . $video['id'];
				$media['thumbnail'] = 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg';
				$media['valid']     = true;

				if ( $video['short'] ) {
					$media['ratio']    = round( 9 / 16, 4 );
					$media['original'] = 'https://www.youtube.com/shorts/' . $video['id'];
				}

				return $media;

			case 'vimeo':
				$video = $this->parse_vimeo_url( $url );

				if ( ! $video ) {
					return $media;
				}

				$query = [
					'autoplay' => 1,
					'playsinline' => 1,
				];

				if ( $video['hash'] ) {
					$query['h'] = $video['hash'];
				}

				$details = $this->get_vimeo_details( $video['id'], $video['hash'] );

				$media['src']         = add_query_arg( $query, 'https://player.vimeo.com/video/' . $video['id'] );
				$media['preview_src'] = $this->get_vimeo_preview_src( $video );
				$media['original']    = 'https://vimeo.com/' . $video['id'] . ( $video['hash'] ? '/' . $video['hash'] : '' );
				$media['thumbnail'] = $details['thumbnail'];
				$media['valid']     = true;

				if ( $details['ratio'] ) {
					$media['ratio'] = $details['ratio'];
				}

				return $media;

			case 'instagram':
				$post = $this->parse_instagram_url( $url );

				if ( ! $post ) {
					return $media;
				}

				$media['original'] = 'https://www.instagram.com/' . $post['type'] . '/' . $post['code'] . '/';
				$media['src']      = $media['original'] . 'embed/';
				$media['ratio']    = 0;
				$media['valid']    = true;

				return $media;
		}

		return $media;
	}

	/**
	 * Embed URL for a YouTube card's muted autoplay preview: muted, looped,
	 * no controls, with the JS API on so the card can pause it off screen.
	 *
	 * @since 4.65.0
	 *
	 * @param string $host  YouTube host, with or without privacy mode.
	 * @param array  $video Parsed YouTube URL.
	 * @return string
	 */
	private function get_youtube_preview_src( $host, $video ) {
		$query = [
			'autoplay' => 1,
			'mute' => 1,
			'loop' => 1,
			'playlist' => $video['id'],
			'controls' => 0,
			'disablekb' => 1,
			'fs' => 0,
			'iv_load_policy' => 3,
			'playsinline' => 1,
			'rel' => 0,
			'enablejsapi' => 1,
		];

		if ( $video['start'] ) {
			$query['start'] = $video['start'];
		}

		return add_query_arg( $query, $host . '/embed/' . $video['id'] );
	}

	/**
	 * Embed URL for a Vimeo card's muted autoplay preview. Background mode
	 * plays muted and looped with no controls.
	 *
	 * @since 4.65.0
	 *
	 * @param array $video Parsed Vimeo URL.
	 * @return string
	 */
	private function get_vimeo_preview_src( $video ) {
		$query = [
			'background' => 1,
			'playsinline' => 1,
			'dnt' => 1,
		];

		if ( $video['hash'] ) {
			$query['h'] = $video['hash'];
		}

		return add_query_arg( $query, 'https://player.vimeo.com/video/' . $video['id'] );
	}

	private function get_hosted_media( $card, $media ) {
		$video = isset( $card['hosted_video'] ) && is_array( $card['hosted_video'] ) ? $card['hosted_video'] : [];
		$id    = ! empty( $video['id'] ) ? absint( apply_filters( 'wpml_object_id', $video['id'], 'attachment', true ) ) : 0;
		$url   = $id ? wp_get_attachment_url( $id ) : ( isset( $video['url'] ) ? $video['url'] : '' );
		$url   = $url ? esc_url_raw( $url, [ 'http', 'https' ] ) : '';

		if ( empty( $url ) ) {
			return $media;
		}

		$filetype = wp_check_filetype( (string) wp_parse_url( $url, PHP_URL_PATH ) );

		if ( empty( $filetype['type'] ) || 0 !== strpos( $filetype['type'], 'video/' ) ) {
			$media['notice'] = esc_html__( 'Choose a video file (MP4, WebM, or OGV).', 'jupiterx-core' );

			return $media;
		}

		$media['src']      = $url;
		$media['original'] = $url;
		$media['valid']    = true;

		if ( $id ) {
			$meta = wp_get_attachment_metadata( $id );

			if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
				$media['ratio'] = round( $meta['width'] / $meta['height'], 4 );
			}
		}

		return $media;
	}

	/**
	 * @param string $url Sanitized URL.
	 *
	 * @return array|false Video ID, start time in seconds, and whether it is a Short.
	 */
	private function parse_youtube_url( $url ) {
		$parts = wp_parse_url( $url );

		if ( empty( $parts['host'] ) ) {
			return false;
		}

		$host  = preg_replace( '/^(www\.|m\.|music\.)/', '', strtolower( $parts['host'] ) );
		$path  = isset( $parts['path'] ) ? $parts['path'] : '';
		$query = [];
		$id    = '';
		$short = false;

		if ( isset( $parts['query'] ) ) {
			wp_parse_str( $parts['query'], $query );
		}

		if ( 'youtu.be' === $host ) {
			$id = strtok( ltrim( $path, '/' ), '/' );
		} elseif ( in_array( $host, [ 'youtube.com', 'youtube-nocookie.com' ], true ) ) {
			if ( '/watch' === untrailingslashit( $path ) && isset( $query['v'] ) ) {
				$id = $query['v'];
			} elseif ( preg_match( '#^/(embed|shorts|live|v)/([^/?]+)#', $path, $matches ) ) {
				$id    = $matches[2];
				$short = 'shorts' === $matches[1];
			}
		}

		if ( ! is_string( $id ) || ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) {
			return false;
		}

		$start = 0;

		if ( isset( $query['t'] ) ) {
			$start = $this->parse_time( $query['t'] );
		} elseif ( isset( $query['start'] ) ) {
			$start = absint( $query['start'] );
		}

		return [
			'id' => $id,
			'start' => $start,
			'short' => $short,
		];
	}

	/**
	 * Convert YouTube times like "90", "90s" or "1m30s" to seconds.
	 */
	private function parse_time( $time ) {
		if ( ! is_string( $time ) ) {
			return 0;
		}

		if ( ctype_digit( $time ) ) {
			return absint( $time );
		}

		if ( ! preg_match( '/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $time, $matches ) ) {
			return 0;
		}

		$hours   = isset( $matches[1] ) ? absint( $matches[1] ) : 0;
		$minutes = isset( $matches[2] ) ? absint( $matches[2] ) : 0;
		$seconds = isset( $matches[3] ) ? absint( $matches[3] ) : 0;

		return $hours * 3600 + $minutes * 60 + $seconds;
	}

	/**
	 * @param string $url Sanitized URL.
	 *
	 * @return array|false Video ID and the private-link hash, if any.
	 */
	private function parse_vimeo_url( $url ) {
		$parts = wp_parse_url( $url );

		if ( empty( $parts['host'] ) ) {
			return false;
		}

		$host  = preg_replace( '/^www\./', '', strtolower( $parts['host'] ) );
		$path  = isset( $parts['path'] ) ? untrailingslashit( $parts['path'] ) : '';
		$query = [];
		$hash  = '';

		if ( isset( $parts['query'] ) ) {
			wp_parse_str( $parts['query'], $query );
		}

		if ( 'player.vimeo.com' === $host ) {
			if ( ! preg_match( '#^/video/(\d+)$#', $path, $matches ) ) {
				return false;
			}
		} elseif ( 'vimeo.com' === $host ) {
			if ( ! preg_match( '#/(\d+)(?:/([a-f0-9]+))?$#i', $path, $matches ) ) {
				return false;
			}

			if ( ! empty( $matches[2] ) ) {
				$hash = $matches[2];
			}
		} else {
			return false;
		}

		if ( isset( $query['h'] ) && is_string( $query['h'] ) && preg_match( '/^[a-f0-9]+$/i', $query['h'] ) ) {
			$hash = $query['h'];
		}

		return [
			'id' => $matches[1],
			'hash' => $hash,
		];
	}

	/**
	 * Thumbnail and shape of a Vimeo video from its oEmbed data, cached.
	 */
	private function get_vimeo_details( $id, $hash ) {
		$cache_key = 'raven_video_cards_vimeo_' . md5( $id . '/' . $hash );
		$details   = get_transient( $cache_key );

		if ( is_array( $details ) ) {
			return $details;
		}

		$details = [
			'thumbnail' => '',
			'ratio' => 0,
		];

		$video_url = 'https://vimeo.com/' . $id . ( $hash ? '/' . $hash : '' );
		$response  = wp_safe_remote_get(
			add_query_arg(
				[
					'url' => rawurlencode( $video_url ),
					'width' => 1280,
				],
				'https://vimeo.com/api/oembed.json'
			),
			[ 'timeout' => 3 ]
		);

		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( ! empty( $data['thumbnail_url'] ) ) {
				$details['thumbnail'] = esc_url_raw( $data['thumbnail_url'], [ 'https' ] );
			}

			if ( ! empty( $data['width'] ) && ! empty( $data['height'] ) ) {
				$details['ratio'] = round( $data['width'] / $data['height'], 4 );
			}
		}

		set_transient( $cache_key, $details, $details['thumbnail'] ? DAY_IN_SECONDS : 6 * HOUR_IN_SECONDS );

		return $details;
	}

	/**
	 * @param string $url Sanitized URL.
	 *
	 * @return array|false Post type (p, reel, tv) and shortcode.
	 */
	private function parse_instagram_url( $url ) {
		$parts = wp_parse_url( $url );

		if ( empty( $parts['host'] ) || ! in_array( strtolower( $parts['host'] ), [ 'instagram.com', 'www.instagram.com' ], true ) ) {
			return false;
		}

		$path = isset( $parts['path'] ) ? $parts['path'] : '';

		if ( ! preg_match( '#^/(?:[A-Za-z0-9_.]+/)?(p|reel|reels|tv)/([A-Za-z0-9_-]+)#', $path, $matches ) ) {
			return false;
		}

		return [
			'type' => 'reels' === $matches[1] ? 'reel' : $matches[1],
			'code' => $matches[2],
		];
	}
}
