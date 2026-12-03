<?php
/**
 * Smart Tiles widget.
 *
 * @package JupiterX_Core\Raven
 * @since 4.64.0
 */

namespace JupiterX_Core\Raven\Modules\Smart_Tiles\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Controls\Query as Control_Query;
use JupiterX_Core\Raven\Modules\Smart_Tiles\Classes\Render;

/**
 * Smart Tiles widget.
 *
 * Shows posts as image tiles in a mosaic layout (one big tile and smaller ones,
 * or equal columns), with the title, meta, terms and excerpt over the image.
 * More than one mosaic turns the widget into a slider.
 *
 * @since 4.64.0
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class Smart_Tiles extends Base_Widget {

	/**
	 * Layouts with one big (main) tile, and the position of that tile.
	 */
	const MAIN_TILE = [
		'2-1-2' => 3,
		'1-1-2-h' => 1,
		'1-1-2-v' => 1,
		'1-2' => 1,
		'1-2-2' => 1,
	];

	/**
	 * Tiles in one mosaic of a fixed layout.
	 */
	const LAYOUT_TILES = [
		'2-1-2' => 5,
		'1-1-2-h' => 4,
		'1-1-2-v' => 4,
		'1-2' => 3,
		'1-2-2' => 5,
		'2-3-v' => 5,
	];

	public function get_name() {
		return 'raven-smart-tiles';
	}

	public function get_title() {
		return esc_html__( 'Smart Tiles', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-smart-tiles';
	}

	public function get_keywords() {
		return [ 'raven', 'jupiter', 'jupiterx', 'posts', 'tiles', 'mosaic', 'blog', 'grid' ];
	}

	protected function register_controls() {
		$this->register_layout_controls();
		$this->register_content_controls();
		$this->register_query_controls();
		$this->register_slider_controls();

		$this->register_box_style_controls();
		$this->register_overlay_style_controls();
		$this->register_title_style_controls();
		$this->register_main_title_style_controls();
		$this->register_meta_style_controls();
		$this->register_terms_style_controls();
		$this->register_excerpt_style_controls();
		$this->register_arrows_style_controls();
	}

	private function register_layout_controls() {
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
				'type' => Controls_Manager::SELECT,
				'default' => '2-1-2',
				'options' => [
					'2-1-2' => esc_html__( '2-1-2 (big tile in the middle)', 'jupiterx-core' ),
					'1-1-2-h' => esc_html__( '1-1-2 Horizontal', 'jupiterx-core' ),
					'1-1-2-v' => esc_html__( '1-1-2 Vertical', 'jupiterx-core' ),
					'1-2' => esc_html__( '1-2', 'jupiterx-core' ),
					'1-2-2' => esc_html__( '1-2-2', 'jupiterx-core' ),
					'2-3-v' => esc_html__( '2-3 Vertical', 'jupiterx-core' ),
					'2-x' => esc_html__( '2 Columns', 'jupiterx-core' ),
					'3-x' => esc_html__( '3 Columns', 'jupiterx-core' ),
					'4-x' => esc_html__( '4 Columns', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'rows',
			[
				'label' => esc_html__( 'Rows', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => '1',
				'options' => [
					'1' => '1',
					'2' => '2',
					'3' => '3',
				],
				'condition' => [
					'layout' => [ '2-x', '3-x', '4-x' ],
				],
			]
		);

		$this->add_responsive_control(
			'min_height',
			[
				'label' => esc_html__( 'Min Height', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'vh' ],
				'range' => [
					'px' => [
						'min' => 100,
						'max' => 2000,
					],
					'vh' => [
						'min' => 10,
						'max' => 200,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 300,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__grid' => 'min-height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'main_tile_width',
			[
				'label' => esc_html__( 'Main Tile Width', 'jupiterx-core' ),
				'description' => esc_html__( 'Width of the big tile. On tablets, three-column layouts use two equal columns.', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'range' => [
					'%' => [
						'min' => 10,
						'max' => 90,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__grid' => '--raven-smart-tiles-main-width: {{SIZE}}%;',
				],
				'condition' => [
					'layout' => array_keys( self::MAIN_TILE ),
				],
			]
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name' => 'image',
				'default' => 'large',
				'exclude' => [ 'custom' ],
			]
		);

		$this->register_responsive_layout_controls();

		$this->end_controls_section();
	}

	/**
	 * Tablet and phone grids.
	 *
	 * Hidden controls whose tablet/mobile defaults print the rules into the widget's
	 * own CSS, so Elementor writes them at the site's (custom) breakpoints, in the
	 * editor too, with no separate stylesheet to refresh. The phone rules use the
	 * same specificity as the tablet ones and come later, so they win on phones.
	 */
	private function register_responsive_layout_controls() {
		$grid = '{{WRAPPER}} .raven-smart-tiles__grid--';

		$this->add_responsive_control(
			'tablet_grid',
			[
				'type' => Controls_Manager::HIDDEN,
				'default' => '',
				'tablet_default' => 'yes',
				'mobile_default' => '',
				'selectors' => [
					$grid . '2-1-2' => 'grid-template-columns: 1fr 1fr; grid-template-rows: repeat(3, 1fr);',
					$grid . '2-1-2 > :nth-child(3)' => 'grid-column: 1 / 3; grid-row: 2;',
					$grid . '1-1-2-h' => 'grid-template-columns: 1fr 1fr; grid-template-rows: repeat(3, 1fr);',
					$grid . '1-1-2-h > :nth-child(1)' => 'grid-column: 1 / 3; grid-row: 1;',
					$grid . '1-1-2-h > :nth-child(2)' => 'grid-column: 1 / 3; grid-row: 2;',
					$grid . '1-1-2-v' => 'grid-template-columns: 1fr 1fr; grid-template-rows: repeat(3, 1fr);',
					$grid . '1-1-2-v > :nth-child(1)' => 'grid-column: 1 / 3; grid-row: 1;',
					$grid . '1-1-2-v > :nth-child(2)' => 'grid-column: 1; grid-row: 2 / 4;',
					$grid . '1-2-2' => 'grid-template-columns: 1fr 1fr; grid-template-rows: repeat(3, 1fr);',
					$grid . '1-2-2 > :nth-child(1)' => 'grid-column: 1 / 3; grid-row: 1;',
					$grid . '2-3-v' => 'grid-template-columns: 1fr 1fr; grid-template-rows: repeat(6, 1fr);',
					$grid . '2-3-v > :nth-child(1)' => 'grid-column: 1; grid-row: 1 / 4;',
					$grid . '2-3-v > :nth-child(2)' => 'grid-column: 1; grid-row: 4 / 7;',
					$grid . '2-3-v > :nth-child(3)' => 'grid-column: 2; grid-row: 1 / 3;',
					$grid . '2-3-v > :nth-child(4)' => 'grid-column: 2; grid-row: 3 / 5;',
					$grid . '2-3-v > :nth-child(5)' => 'grid-column: 2; grid-row: 5 / 7;',
					$grid . '4-x' => 'grid-template-columns: repeat(2, 1fr);',
					$grid . '4-x.raven-smart-tiles__grid--rows-1' => 'grid-template-rows: repeat(2, 1fr);',
					$grid . '4-x.raven-smart-tiles__grid--rows-2' => 'grid-template-rows: repeat(4, 1fr);',
					$grid . '4-x.raven-smart-tiles__grid--rows-3' => 'grid-template-rows: repeat(6, 1fr);',
				],
			]
		);

		// Phones: one tile per row.
		$this->add_responsive_control(
			'mobile_grid',
			[
				'type' => Controls_Manager::HIDDEN,
				'default' => '',
				'tablet_default' => '',
				'mobile_default' => 'yes',
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__grid.raven-smart-tiles__grid' => 'grid-template-columns: 1fr; grid-auto-rows: 1fr; grid-template-rows: none;',
					'{{WRAPPER}} .raven-smart-tiles__grid.raven-smart-tiles__grid > *' => 'grid-column: 1; grid-row: auto;',
				],
			]
		);
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_content_controls() {
		$this->start_controls_section(
			'section_content',
			[
				'label' => esc_html__( 'Content', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'title_tag',
			[
				'label' => esc_html__( 'Title HTML Tag', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'h3',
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
			'title_length',
			[
				'label' => esc_html__( 'Title Length (words)', 'jupiterx-core' ),
				'description' => esc_html__( 'Set 0 to show the full title.', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 0,
				'default' => 0,
			]
		);

		$this->add_control(
			'excerpt_length',
			[
				'label' => esc_html__( 'Excerpt Length (words)', 'jupiterx-core' ),
				'description' => esc_html__( 'Set 0 to hide the excerpt.', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 0,
				'default' => 0,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'excerpt_ending',
			[
				'label' => esc_html__( 'Excerpt Ending', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => '...',
				'condition' => [
					'excerpt_length!' => [ 0, '0', '' ],
				],
			]
		);

		$this->add_control(
			'excerpt_on_hover',
			[
				'label' => esc_html__( 'Show Excerpt on Hover', 'jupiterx-core' ),
				'description' => esc_html__( 'The main tile always shows its excerpt. Touch screens always show it.', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
				'condition' => [
					'excerpt_length!' => [ 0, '0', '' ],
				],
			]
		);

		$this->add_control(
			'meta_heading',
			[
				'label' => esc_html__( 'Meta', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'meta_position',
			[
				'label' => esc_html__( 'Meta Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => [
					'before' => esc_html__( 'Before Title', 'jupiterx-core' ),
					'after' => esc_html__( 'After Title', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'show_author',
			[
				'label' => esc_html__( 'Author', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->add_control(
			'author_icon',
			[
				'label' => esc_html__( 'Author Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::ICONS,
				'skin' => 'inline',
				'label_block' => false,
				'default' => [
					'value' => 'fas fa-user',
					'library' => 'fa-solid',
				],
				'condition' => [
					'show_author' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_date',
			[
				'label' => esc_html__( 'Date', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'date_icon',
			[
				'label' => esc_html__( 'Date Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::ICONS,
				'skin' => 'inline',
				'label_block' => false,
				'default' => [
					'value' => 'fas fa-calendar-alt',
					'library' => 'fa-solid',
				],
				'condition' => [
					'show_date' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_comments',
			[
				'label' => esc_html__( 'Comments', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->add_control(
			'comments_icon',
			[
				'label' => esc_html__( 'Comments Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::ICONS,
				'skin' => 'inline',
				'label_block' => false,
				'default' => [
					'value' => 'fas fa-comments',
					'library' => 'fa-solid',
				],
				'condition' => [
					'show_comments' => 'yes',
				],
			]
		);

		$this->add_control(
			'terms_heading',
			[
				'label' => esc_html__( 'Terms Badge', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'show_terms',
			[
				'label' => esc_html__( 'Show Terms', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->add_control(
			'terms_taxonomy',
			[
				'label' => esc_html__( 'Taxonomy', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'category',
				'options' => $this->get_taxonomy_options(),
				'condition' => [
					'show_terms' => 'yes',
				],
			]
		);

		$this->add_control(
			'terms_count',
			[
				'label' => esc_html__( 'Number of Terms', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1,
				'max' => 10,
				'default' => 1,
				'condition' => [
					'show_terms' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_query_controls() {
		$this->start_controls_section(
			'section_query',
			[
				'label' => esc_html__( 'Query', 'jupiterx-core' ),
			]
		);

		$this->add_group_control(
			'raven-posts',
			[
				'name' => 'query',
			]
		);

		$this->add_control(
			'query_orderby',
			[
				'label' => esc_html__( 'Order By', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => [
					'date' => esc_html__( 'Date', 'jupiterx-core' ),
					'title' => esc_html__( 'Title', 'jupiterx-core' ),
					'menu_order' => esc_html__( 'Menu Order', 'jupiterx-core' ),
					'comment_count' => esc_html__( 'Comments', 'jupiterx-core' ),
					'rand' => esc_html__( 'Random', 'jupiterx-core' ),
				],
				'separator' => 'before',
			]
		);

		$this->add_control(
			'query_order',
			[
				'label' => esc_html__( 'Order', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'DESC',
				'options' => [
					'ASC' => esc_html__( 'ASC', 'jupiterx-core' ),
					'DESC' => esc_html__( 'DESC', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'query_offset',
			[
				'label' => esc_html__( 'Offset', 'jupiterx-core' ),
				'description' => esc_html__( 'Number of posts to skip.', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'default' => 0,
				'min' => 0,
				'max' => 100,
			]
		);

		$this->add_control(
			'query_excludes',
			[
				'label' => esc_html__( 'Excludes', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT2,
				'multiple' => true,
				'label_block' => true,
				'default' => [],
				'options' => [
					'current_post' => esc_html__( 'Current Post', 'jupiterx-core' ),
					'manual_selection' => esc_html__( 'Manual Selection', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'query_excludes_ids',
			[
				'label' => esc_html__( 'Search & Select', 'jupiterx-core' ),
				'type' => 'raven_query',
				'options' => [],
				'label_block' => true,
				'multiple' => true,
				'condition' => [
					'query_excludes' => 'manual_selection',
				],
				'query' => [
					'source' => Control_Query::QUERY_SOURCE_POST,
					'control_query' => [
						'post_type' => 'query_post_type',
					],
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_slider_controls() {
		$this->start_controls_section(
			'section_slider',
			[
				'label' => esc_html__( 'Slider', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'slides',
			[
				'label' => esc_html__( 'Number of Mosaics', 'jupiterx-core' ),
				'description' => esc_html__( 'More than one mosaic shows them as a slider.', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1,
				'max' => 10,
				'default' => 1,
			]
		);

		$this->add_control(
			'show_arrows',
			[
				'label' => esc_html__( 'Arrows', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label' => esc_html__( 'Autoplay', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->add_control(
			'autoplay_speed',
			[
				'label' => esc_html__( 'Autoplay Speed (ms)', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1000,
				'step' => 500,
				'default' => 5000,
				'condition' => [
					'autoplay' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_box_style_controls() {
		$this->start_controls_section(
			'section_box_style',
			[
				'label' => esc_html__( 'Box', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label' => esc_html__( 'Gap', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 10,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__grid' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'box_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'content_vertical_align',
			[
				'label' => esc_html__( 'Content Vertical Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => [
					'flex-start' => [
						'title' => esc_html__( 'Top', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-top',
					],
					'center' => [
						'title' => esc_html__( 'Middle', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-middle',
					],
					'flex-end' => [
						'title' => esc_html__( 'Bottom', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-bottom',
					],
					'space-between' => [
						'title' => esc_html__( 'Space Between', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-stretch',
					],
				],
				'description' => esc_html__( 'Moves the terms badge and the content together. By default the badge stays on top and the content at the bottom.', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__box' => 'justify-content: {{VALUE}};',
					'{{WRAPPER}} .raven-smart-tiles__content' => 'margin-top: 0;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'box_border',
				'selector' => '{{WRAPPER}} .raven-smart-tiles__box',
			]
		);

		$this->add_responsive_control(
			'box_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__box' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'box_shadow',
				'selector' => '{{WRAPPER}} .raven-smart-tiles__box',
			]
		);

		$this->end_controls_section();
	}

	private function register_overlay_style_controls() {
		$this->start_controls_section(
			'section_overlay_style',
			[
				'label' => esc_html__( 'Overlay', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->start_controls_tabs( 'tabs_overlay' );

		$this->start_controls_tab(
			'tab_overlay_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'overlay',
				'types' => [ 'classic', 'gradient' ],
				'selector' => '{{WRAPPER}} .raven-smart-tiles__box:before',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_overlay_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'overlay_hover',
				'types' => [ 'classic', 'gradient' ],
				'selector' => '{{WRAPPER}} .raven-smart-tiles__box:hover:before',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function register_title_style_controls() {
		$this->start_controls_section(
			'section_title_style',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'title_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'title_hover_color',
			[
				'label' => esc_html__( 'Hover Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__box:hover .raven-smart-tiles__title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'title_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_PRIMARY,
				],
				'selector' => '{{WRAPPER}} .raven-smart-tiles__title',
			]
		);

		$this->add_responsive_control(
			'title_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_align_options(),
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__title' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'title_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_main_title_style_controls() {
		$this->start_controls_section(
			'section_main_title_style',
			[
				'label' => esc_html__( 'Main Tile Title', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'layout' => array_keys( self::MAIN_TILE ),
				],
			]
		);

		$this->add_control(
			'main_title_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__item--main .raven-smart-tiles__title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'main_title_hover_color',
			[
				'label' => esc_html__( 'Hover Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__item--main .raven-smart-tiles__box:hover .raven-smart-tiles__title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'main_title_typography',
				'selector' => '{{WRAPPER}} .raven-smart-tiles__item--main .raven-smart-tiles__title',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_meta_style_controls() {
		$this->start_controls_section(
			'section_meta_style',
			[
				'label' => esc_html__( 'Meta', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'meta_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__meta-item' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'meta_hover_color',
			[
				'label' => esc_html__( 'Hover Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__box:hover .raven-smart-tiles__meta-item' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'meta_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .raven-smart-tiles__meta',
			]
		);

		$this->add_responsive_control(
			'meta_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_align_options(),
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__meta' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'meta_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__meta' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'meta_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__meta' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'meta_icon_size',
			[
				'label' => esc_html__( 'Icon Size', 'jupiterx-core' ),
				'description' => esc_html__( 'Set 0 to hide the icons.', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__meta-icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-smart-tiles__meta-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'meta_icon_spacing',
			[
				'label' => esc_html__( 'Icon Spacing', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__meta-icon' => 'margin-inline-end: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'meta_divider',
			[
				'label' => esc_html__( 'Divider', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__meta-item:not(:first-child):before' => 'content: "{{VALUE}}";',
				],
			]
		);

		$this->add_responsive_control(
			'meta_divider_spacing',
			[
				'label' => esc_html__( 'Divider Spacing', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__meta-item:not(:first-child):before' => 'margin-left: {{SIZE}}{{UNIT}}; margin-right: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_terms_style_controls() {
		$this->start_controls_section(
			'section_terms_style',
			[
				'label' => esc_html__( 'Terms Badge', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_terms' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'terms_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .raven-smart-tiles__term',
			]
		);

		$this->start_controls_tabs( 'tabs_terms' );

		$this->start_controls_tab(
			'tab_terms_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'terms_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__term' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'terms_background_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'global' => [
					'default' => Global_Colors::COLOR_PRIMARY,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__term' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_terms_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'terms_hover_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__term:hover' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'terms_hover_background_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__term:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'terms_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__term' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'terms_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__term' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'terms_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__term' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'terms_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_align_options(),
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__terms' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_excerpt_style_controls() {
		$this->start_controls_section(
			'section_excerpt_style',
			[
				'label' => esc_html__( 'Excerpt', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'excerpt_length!' => [ 0, '0', '' ],
				],
			]
		);

		$this->add_control(
			'excerpt_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__excerpt' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'excerpt_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .raven-smart-tiles__excerpt',
			]
		);

		$this->add_responsive_control(
			'excerpt_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_align_options(),
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__excerpt' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'excerpt_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__excerpt' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_arrows_style_controls() {
		$this->start_controls_section(
			'section_arrows_style',
			[
				'label' => esc_html__( 'Arrows', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_arrows' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_size',
			[
				'label' => esc_html__( 'Box Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 16,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_icon_size',
			[
				'label' => esc_html__( 'Icon Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 8,
						'max' => 60,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrow svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_spacing',
			[
				'label' => esc_html__( 'Space Between', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrows' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_offset',
			[
				'label' => esc_html__( 'Top Spacing', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => -200,
						'max' => 200,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrows' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => [
					'flex-start' => [
						'title' => esc_html__( 'Left', 'jupiterx-core' ),
						'icon' => 'eicon-h-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon' => 'eicon-h-align-center',
					],
					'flex-end' => [
						'title' => esc_html__( 'Right', 'jupiterx-core' ),
						'icon' => 'eicon-h-align-right',
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrows' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrow' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_arrows' );

		$this->start_controls_tab(
			'tab_arrows_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'arrows_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrow' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrows_background_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'global' => [
					'default' => Global_Colors::COLOR_PRIMARY,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrow' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_arrows_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'arrows_hover_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrow:hover' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrows_hover_background_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-tiles__arrow:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Text alignment options for CHOOSE controls.
	 *
	 * @return array
	 */
	private function get_align_options() {
		return [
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
		];
	}

	/**
	 * Public taxonomies for the terms badge.
	 *
	 * @return array
	 */
	private function get_taxonomy_options() {
		$options    = [];
		$taxonomies = get_taxonomies( [ 'public' => true ], 'objects' );

		foreach ( $taxonomies as $taxonomy ) {
			if ( 'post_format' === $taxonomy->name ) {
				continue;
			}

			$options[ $taxonomy->name ] = $taxonomy->label;
		}

		return $options;
	}

	/**
	 * Number of tiles in one mosaic.
	 *
	 * @param array $settings Widget settings.
	 * @return int
	 */
	public static function get_tiles_per_mosaic( $settings ) {
		$layout = isset( $settings['layout'] ) ? $settings['layout'] : '2-1-2';

		if ( isset( self::LAYOUT_TILES[ $layout ] ) ) {
			return self::LAYOUT_TILES[ $layout ];
		}

		$columns = in_array( $layout, [ '2-x', '3-x', '4-x' ], true ) ? (int) $layout : 2;
		$rows    = isset( $settings['rows'] ) ? max( 1, min( 3, (int) $settings['rows'] ) ) : 1;

		return $columns * $rows;
	}

	protected function render() {
		( new Render( $this ) )->render();
	}
}
