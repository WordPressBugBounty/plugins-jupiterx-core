<?php
/**
 * Smart Listing widget.
 *
 * @package JupiterX_Core\Raven
 * @since 4.64.0
 */

namespace JupiterX_Core\Raven\Modules\Smart_Listing\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Controls\Query as Control_Query;
use JupiterX_Core\Raven\Modules\Smart_Listing\Classes\Render;

/**
 * Smart Listing widget.
 *
 * A featured post (an image box with the text on it, or the image above the
 * text) next to or above a list of posts, with an optional heading that has
 * category filter links, and paging arrows. Filter links and arrows load the
 * posts with AJAX.
 *
 * @since 4.64.0
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 * @SuppressWarnings(PHPMD.TooManyMethods)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Smart_Listing extends Base_Widget {

	/**
	 * Title tags.
	 */
	const TAGS = [
		'h1' => 'H1',
		'h2' => 'H2',
		'h3' => 'H3',
		'h4' => 'H4',
		'h5' => 'H5',
		'h6' => 'H6',
		'div' => 'div',
		'span' => 'span',
		'p' => 'p',
	];

	public function get_name() {
		return 'raven-smart-listing';
	}

	public function get_title() {
		return esc_html__( 'Smart Listing', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-smart-listing';
	}

	public function get_keywords() {
		return [ 'raven', 'jupiter', 'jupiterx', 'posts', 'listing', 'blog', 'featured', 'filter' ];
	}

	protected function register_controls() {
		$this->register_heading_controls();
		$this->register_featured_controls();
		$this->register_posts_controls();
		$this->register_query_controls();
		$this->register_paging_controls();

		$this->register_heading_style_controls();
		$this->register_layout_style_controls();
		$this->register_featured_box_style_controls();
		$this->register_text_style_section( 'featured_title', esc_html__( 'Featured Title', 'jupiterx-core' ), '.raven-smart-listing__featured .raven-smart-listing__title', Global_Typography::TYPOGRAPHY_PRIMARY, true );
		// On a boxed featured post the box link covers the excerpt, so its hover styles follow the box hover.
		$this->register_text_style_section( 'featured_text', esc_html__( 'Featured Excerpt', 'jupiterx-core' ), '.raven-smart-listing__featured .raven-smart-listing__excerpt', Global_Typography::TYPOGRAPHY_TEXT, false, '.raven-smart-listing__featured--boxed:hover .raven-smart-listing__excerpt' );
		$this->register_meta_style_section( 'featured_meta', esc_html__( 'Featured Meta', 'jupiterx-core' ), '.raven-smart-listing__featured' );
		$this->register_terms_style_section( 'featured_terms', esc_html__( 'Featured Terms Badge', 'jupiterx-core' ), '.raven-smart-listing__featured', 'featured_show_terms' );
		$this->register_button_style_section( 'featured_button', esc_html__( 'Featured Read More', 'jupiterx-core' ), '.raven-smart-listing__featured', 'featured_read_more' );
		$this->register_post_box_style_controls();
		$this->register_text_style_section( 'post_title', esc_html__( 'Post Title', 'jupiterx-core' ), '.raven-smart-listing__post .raven-smart-listing__title', Global_Typography::TYPOGRAPHY_PRIMARY, true );
		$this->register_text_style_section( 'post_text', esc_html__( 'Post Excerpt', 'jupiterx-core' ), '.raven-smart-listing__post .raven-smart-listing__excerpt', Global_Typography::TYPOGRAPHY_TEXT );
		$this->register_meta_style_section( 'post_meta', esc_html__( 'Post Meta', 'jupiterx-core' ), '.raven-smart-listing__post' );
		$this->register_terms_style_section( 'post_terms', esc_html__( 'Post Terms Badge', 'jupiterx-core' ), '.raven-smart-listing__post', 'show_terms' );
		$this->register_button_style_section( 'post_button', esc_html__( 'Post Read More', 'jupiterx-core' ), '.raven-smart-listing__post', 'read_more' );
		$this->register_arrows_style_controls();
		$this->register_no_posts_style_controls();
	}

	private function register_heading_controls() {
		$this->start_controls_section(
			'section_heading',
			[
				'label' => esc_html__( 'Heading', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'title',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => '',
				'label_block' => true,
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$this->add_control(
			'title_tag',
			[
				'label' => esc_html__( 'Title HTML Tag', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => self::TAGS,
			]
		);

		$this->add_control(
			'title_link',
			[
				'label' => esc_html__( 'Title Link', 'jupiterx-core' ),
				'type' => Controls_Manager::URL,
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$this->add_control(
			'show_filter',
			[
				'label' => esc_html__( 'Filter Links', 'jupiterx-core' ),
				'description' => esc_html__( 'Links that switch the posts to one term.', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'filter_taxonomy',
			[
				'label' => esc_html__( 'Filter By', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'category',
				'options' => $this->get_taxonomy_options(),
				'description' => esc_html__( 'Use a taxonomy of the queried post type; otherwise no filter links are shown.', 'jupiterx-core' ),
				'condition' => [
					'show_filter' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_all',
			[
				'label' => esc_html__( 'All Link', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
				'condition' => [
					'show_filter' => 'yes',
				],
			]
		);

		$this->add_control(
			'all_label',
			[
				'label' => esc_html__( 'All Label', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => esc_html__( 'All', 'jupiterx-core' ),
				'condition' => [
					'show_filter' => 'yes',
					'show_all' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_featured_controls() {
		$this->start_controls_section(
			'section_featured',
			[
				'label' => esc_html__( 'Featured Post', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'featured_post',
			[
				'label' => esc_html__( 'Featured Post', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$featured = [ 'featured_post' => 'yes' ];

		$this->add_control(
			'featured_layout',
			[
				'label' => esc_html__( 'Layout', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'boxed',
				'options' => [
					'boxed' => esc_html__( 'Boxed (text on the image)', 'jupiterx-core' ),
					'simple' => esc_html__( 'Simple (image above the text)', 'jupiterx-core' ),
				],
				'condition' => $featured,
			]
		);

		$this->add_control(
			'featured_position',
			[
				'label' => esc_html__( 'Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'left',
				'options' => [
					'left' => esc_html__( 'Left', 'jupiterx-core' ),
					'right' => esc_html__( 'Right', 'jupiterx-core' ),
					'top' => esc_html__( 'Top', 'jupiterx-core' ),
				],
				'condition' => $featured,
			]
		);

		$this->add_responsive_control(
			'featured_width',
			[
				'label' => esc_html__( 'Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'range' => [
					'%' => [
						'min' => 10,
						'max' => 100,
					],
				],
				'default' => [
					'unit' => '%',
					'size' => 50,
				],
				'tablet_default' => [
					'unit' => '%',
					'size' => 100,
				],
				'mobile_default' => [
					'unit' => '%',
					'size' => 100,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__body' => '--raven-smart-listing-featured-width: {{SIZE}}%;',
				],
				'condition' => [
					'featured_post' => 'yes',
					'featured_position!' => 'top',
				],
			]
		);

		// Tablets and phones: the list goes under the featured post. A hidden control whose
		// tablet default prints the rules into the widget's own CSS, so Elementor writes them at
		// the site's (custom) breakpoints, in the editor too, with no separate stylesheet to refresh.
		$this->add_responsive_control(
			'stack_on_tablet',
			[
				'type' => Controls_Manager::HIDDEN,
				'default' => '',
				'tablet_default' => 'yes',
				'mobile_default' => '',
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__body--featured-left' => 'flex-wrap: wrap;',
					'{{WRAPPER}} .raven-smart-listing__body--featured-right' => 'flex-wrap: wrap;',
					'{{WRAPPER}} .raven-smart-listing__body .raven-smart-listing__posts' => 'flex-basis: 100%; max-width: 100%;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name' => 'featured_image',
				'default' => 'full',
				'exclude' => [ 'custom' ],
				'condition' => $featured,
			]
		);

		$this->add_control(
			'featured_title_tag',
			[
				'label' => esc_html__( 'Title HTML Tag', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => self::TAGS,
				'condition' => $featured,
			]
		);

		$this->register_post_parts_controls( 'featured_', $featured, 10 );

		$this->end_controls_section();
	}

	private function register_posts_controls() {
		$this->start_controls_section(
			'section_posts',
			[
				'label' => esc_html__( 'Posts List', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'posts_rows',
			[
				'label' => esc_html__( 'Rows', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1,
				'max' => 20,
				'default' => 3,
			]
		);

		$this->add_responsive_control(
			'posts_columns',
			[
				'label' => esc_html__( 'Columns', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => '1',
				'options' => [
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__posts' => '--raven-smart-listing-columns: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'posts_column_gap',
			[
				'label' => esc_html__( 'Columns Gap', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 20,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__posts' => '--raven-smart-listing-column-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'show_image',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => 'yes',
				'separator' => 'before',
			]
		);

		$image = [ 'show_image' => 'yes' ];

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name' => 'image',
				'default' => 'thumbnail',
				'exclude' => [ 'custom' ],
				'condition' => $image,
			]
		);

		$this->add_control(
			'image_position',
			[
				'label' => esc_html__( 'Image Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'left',
				'options' => [
					'left' => esc_html__( 'Left', 'jupiterx-core' ),
					'right' => esc_html__( 'Right', 'jupiterx-core' ),
					'top' => esc_html__( 'Top', 'jupiterx-core' ),
				],
				'condition' => $image,
			]
		);

		$this->add_responsive_control(
			'image_width',
			[
				'label' => esc_html__( 'Image Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ '%', 'px' ],
				'range' => [
					'%' => [
						'min' => 10,
						'max' => 90,
					],
					'px' => [
						'min' => 30,
						'max' => 500,
					],
				],
				'default' => [
					'unit' => '%',
					'size' => 30,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__posts' => '--raven-smart-listing-image-width: {{SIZE}}{{UNIT}};',
				],
				'condition' => [
					'show_image' => 'yes',
					'image_position!' => 'top',
				],
			]
		);

		$this->add_control(
			'post_title_tag',
			[
				'label' => esc_html__( 'Title HTML Tag', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'h4',
				'options' => self::TAGS,
				'separator' => 'before',
			]
		);

		$this->register_post_parts_controls( '', [], 10 );

		$this->end_controls_section();
	}

	/**
	 * Excerpt, meta, terms and read more controls of the featured post ('featured_') or of the list posts ('').
	 *
	 * @param string $prefix    Control prefix.
	 * @param array  $condition Base condition.
	 * @param int    $excerpt   Default excerpt length.
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_post_parts_controls( $prefix, $condition, $excerpt ) {
		$this->add_control(
			$prefix . 'excerpt_length',
			[
				'label' => esc_html__( 'Excerpt Length (words)', 'jupiterx-core' ),
				'description' => esc_html__( 'Set 0 to hide the excerpt.', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 0,
				'default' => $excerpt,
				'condition' => $condition,
			]
		);

		$this->add_control(
			$prefix . 'excerpt_ending',
			[
				'label' => esc_html__( 'Excerpt Ending', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => '...',
				'condition' => array_merge( $condition, [ $prefix . 'excerpt_length!' => [ 0, '0', '' ] ] ),
			]
		);

		$this->add_control(
			$prefix . 'meta_position',
			[
				'label' => esc_html__( 'Meta Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'after',
				'options' => [
					'before' => esc_html__( 'Before Title', 'jupiterx-core' ),
					'after' => esc_html__( 'After Title', 'jupiterx-core' ),
				],
				'separator' => 'before',
				'condition' => $condition,
			]
		);

		$switches = [
			'show_author' => [ esc_html__( 'Author', 'jupiterx-core' ), '' ],
			'show_date' => [ esc_html__( 'Date', 'jupiterx-core' ), 'yes' ],
			'show_comments' => [ esc_html__( 'Comments', 'jupiterx-core' ), '' ],
			'show_terms' => [ esc_html__( 'Terms Badge', 'jupiterx-core' ), '' ],
		];

		foreach ( $switches as $key => $switch ) {
			$this->add_control(
				$prefix . $key,
				[
					'label' => $switch[0],
					'type' => Controls_Manager::SWITCHER,
					'default' => $switch[1],
					'condition' => $condition,
				]
			);
		}

		$terms = array_merge( $condition, [ $prefix . 'show_terms' => 'yes' ] );

		$this->add_control(
			$prefix . 'terms_taxonomy',
			[
				'label' => esc_html__( 'Terms Taxonomy', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'category',
				'options' => $this->get_taxonomy_options(),
				'condition' => $terms,
			]
		);

		$this->add_control(
			$prefix . 'terms_count',
			[
				'label' => esc_html__( 'Number of Terms', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1,
				'max' => 10,
				'default' => 1,
				'condition' => $terms,
			]
		);

		$this->add_control(
			$prefix . 'read_more',
			[
				'label' => esc_html__( 'Read More', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
				'separator' => 'before',
				'condition' => $condition,
			]
		);

		$this->add_control(
			$prefix . 'read_more_text',
			[
				'label' => esc_html__( 'Read More Text', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => esc_html__( 'Read More', 'jupiterx-core' ),
				'condition' => array_merge( $condition, [ $prefix . 'read_more' => 'yes' ] ),
			]
		);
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

		$this->add_control(
			'no_posts_message',
			[
				'label' => esc_html__( 'No Posts Message', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => esc_html__( 'No posts found.', 'jupiterx-core' ),
				'label_block' => true,
				'separator' => 'before',
			]
		);

		$this->end_controls_section();
	}

	private function register_paging_controls() {
		$this->start_controls_section(
			'section_paging',
			[
				'label' => esc_html__( 'Paging', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'show_arrows',
			[
				'label' => esc_html__( 'Paging Arrows', 'jupiterx-core' ),
				'description' => esc_html__( 'Previous and next arrows that load the other pages of posts.', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->add_control(
			'scroll_top',
			[
				'label' => esc_html__( 'Scroll to Top on Paging', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
				'condition' => [
					'show_arrows' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_heading_style_controls() {
		$this->start_controls_section(
			'section_heading_style',
			[
				'label' => esc_html__( 'Heading', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'heading_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-smart-listing__heading',
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'heading_border',
				'selector' => '{{WRAPPER}} .raven-smart-listing__heading',
			]
		);

		$this->add_responsive_control(
			'heading_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__heading' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'heading_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__heading' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_title_heading',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'heading_title_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__heading-title, {{WRAPPER}} .raven-smart-listing__heading-title a' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'heading_title_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .raven-smart-listing__heading-title',
			]
		);

		$this->add_control(
			'filter_heading',
			[
				'label' => esc_html__( 'Filter Links', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'filter_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .raven-smart-listing__filter-link',
			]
		);

		$this->add_control(
			'filter_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__filter-link' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'filter_hover_color',
			[
				'label' => esc_html__( 'Hover Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__filter-link:hover' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'filter_active_color',
			[
				'label' => esc_html__( 'Active Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__filter-link.raven-smart-listing__filter-link--active' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'filter_item_margin',
			[
				'label' => esc_html__( 'Link Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__filter-link' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_layout_style_controls() {
		$this->start_controls_section(
			'section_layout_style',
			[
				'label' => esc_html__( 'Layout', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'posts_wrapper_margin',
			[
				'label' => esc_html__( 'Wrapper Margin', 'jupiterx-core' ),
				'description' => esc_html__( 'Margin around the featured post and the list. The default -10px sides balance the 10px gutters.', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'allowed_dimensions' => 'all',
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__body' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'posts_list_margin',
			[
				'label' => esc_html__( 'Posts List Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__posts' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'loading_opacity',
			[
				'label' => esc_html__( 'Loading Opacity', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 1,
						'step' => 0.05,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing--loading .raven-smart-listing__body' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_featured_box_style_controls() {
		$this->start_controls_section(
			'section_featured_style',
			[
				'label' => esc_html__( 'Featured Post', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'featured_post' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'featured_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-smart-listing__featured',
			]
		);

		$this->add_responsive_control(
			'featured_min_height',
			[
				'label' => esc_html__( 'Min Height', 'jupiterx-core' ),
				'description' => esc_html__( 'Boxed layout. Beside the list, the box also stretches to the list height.', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'vh' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 1000,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-smart-listing__featured--boxed' => 'min-height: {{SIZE}}{{UNIT}};',
				],
				'condition' => [
					'featured_layout' => 'boxed',
				],
			]
		);

		$dimensions = [
			'featured_padding' => [ esc_html__( 'Padding', 'jupiterx-core' ), 'padding', '.raven-smart-listing__featured' ],
			'featured_margin' => [ esc_html__( 'Margin', 'jupiterx-core' ), 'margin', '.raven-smart-listing__featured' ],
			'featured_border_radius' => [ esc_html__( 'Border Radius', 'jupiterx-core' ), 'border-radius', '.raven-smart-listing__featured' ],
			'featured_content_padding' => [ esc_html__( 'Content Padding', 'jupiterx-core' ), 'padding', '.raven-smart-listing__featured-content' ],
			'featured_content_margin' => [ esc_html__( 'Content Margin', 'jupiterx-core' ), 'margin', '.raven-smart-listing__featured-content' ],
			'featured_thumb_border_radius' => [ esc_html__( 'Image Border Radius', 'jupiterx-core' ), 'border-radius', '.raven-smart-listing__featured .raven-smart-listing__thumb, {{WRAPPER}} .raven-smart-listing__featured .raven-smart-listing__thumb-link' ],
		];

		foreach ( $dimensions as $key => $dimension ) {
			$this->add_responsive_control(
				$key,
				[
					'label' => $dimension[0],
					'type' => Controls_Manager::DIMENSIONS,
					'size_units' => [ 'px', 'em', '%' ],
					'selectors' => [
						'{{WRAPPER}} ' . $dimension[2] => $dimension[1] . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
				]
			);
		}

		$this->register_overlay_tabs(
			'featured_overlay',
			'{{WRAPPER}} .raven-smart-listing__featured--boxed:before, {{WRAPPER}} .raven-smart-listing__featured .raven-smart-listing__thumb-link:before',
			'{{WRAPPER}} .raven-smart-listing__featured--boxed:hover:before, {{WRAPPER}} .raven-smart-listing__featured .raven-smart-listing__thumb-link:hover:before'
		);

		$this->end_controls_section();
	}

	private function register_post_box_style_controls() {
		$this->start_controls_section(
			'section_post_style',
			[
				'label' => esc_html__( 'Post', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'post_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-smart-listing__post',
			]
		);

		$dimensions = [
			'post_padding' => [ esc_html__( 'Padding', 'jupiterx-core' ), 'padding', '.raven-smart-listing__post' ],
			'post_margin' => [ esc_html__( 'Margin', 'jupiterx-core' ), 'margin', '.raven-smart-listing__post' ],
			'post_border_radius' => [ esc_html__( 'Border Radius', 'jupiterx-core' ), 'border-radius', '.raven-smart-listing__post' ],
			'post_content_margin' => [ esc_html__( 'Content Margin', 'jupiterx-core' ), 'margin', '.raven-smart-listing__post-content' ],
			'post_thumb_border_radius' => [ esc_html__( 'Image Border Radius', 'jupiterx-core' ), 'border-radius', '.raven-smart-listing__post .raven-smart-listing__thumb-link' ],
		];

		foreach ( $dimensions as $key => $dimension ) {
			$this->add_responsive_control(
				$key,
				[
					'label' => $dimension[0],
					'type' => Controls_Manager::DIMENSIONS,
					'size_units' => [ 'px', 'em', '%' ],
					'selectors' => [
						'{{WRAPPER}} ' . $dimension[2] => $dimension[1] . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
				]
			);
		}

		$this->register_overlay_tabs(
			'post_overlay',
			'{{WRAPPER}} .raven-smart-listing__post .raven-smart-listing__thumb-link:before',
			'{{WRAPPER}} .raven-smart-listing__post .raven-smart-listing__thumb-link:hover:before'
		);

		$this->end_controls_section();
	}

	/**
	 * Normal and hover image overlay backgrounds.
	 *
	 * @param string $name           Control name.
	 * @param string $selector       Normal selector.
	 * @param string $hover_selector Hover selector.
	 */
	private function register_overlay_tabs( $name, $selector, $hover_selector ) {
		$this->add_control(
			$name . '_heading',
			[
				'label' => esc_html__( 'Image Overlay', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->start_controls_tabs( 'tabs_' . $name );

		$this->start_controls_tab(
			'tab_' . $name . '_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => $name,
				'types' => [ 'classic', 'gradient' ],
				'selector' => $selector,
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_' . $name . '_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => $name . '_hover',
				'types' => [ 'classic', 'gradient' ],
				'selector' => $hover_selector,
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();
	}

	/**
	 * A style section for a text part: color, hover color, typography, alignment, margin.
	 *
	 * @param string $prefix     Control prefix.
	 * @param string $label      Section label.
	 * @param string $selector   Element selector, without the wrapper.
	 * @param string $typography Global typography.
	 * @param bool   $is_link    Whether the text holds a link (title).
	 * @param string $box_hover  Extra hover selector, without the wrapper, for text that a box link covers.
	 *
	 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
	 */
	private function register_text_style_section( $prefix, $label, $selector, $typography, $is_link = false, $box_hover = '' ) {
		$wrapper  = '{{WRAPPER}} ' . $selector;
		$colored  = $is_link ? $wrapper . ', ' . $wrapper . ' a' : $wrapper;
		$hovered  = $is_link ? $wrapper . ':hover, ' . $wrapper . ':hover a' : $wrapper . ':hover';
		$hovered .= $box_hover ? ', {{WRAPPER}} ' . $box_hover : '';
		$sections = [
			'tab' => Controls_Manager::TAB_STYLE,
			'label' => $label,
		];

		if ( 0 === strpos( $prefix, 'featured' ) ) {
			$sections['condition'] = [ 'featured_post' => 'yes' ];
		}

		$this->start_controls_section( 'section_' . $prefix . '_style', $sections );

		$this->add_control(
			$prefix . '_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$colored => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			$prefix . '_hover_color',
			[
				'label' => esc_html__( 'Hover Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$hovered => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => $prefix . '_typography',
				'global' => [
					'default' => $typography,
				],
				'selector' => $colored,
			]
		);

		$this->add_control(
			$prefix . '_hover_decoration',
			[
				'label' => esc_html__( 'Hover Decoration', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					'' => esc_html__( 'Default', 'jupiterx-core' ),
					'none' => esc_html__( 'None', 'jupiterx-core' ),
					'underline' => esc_html__( 'Underline', 'jupiterx-core' ),
					'overline' => esc_html__( 'Overline', 'jupiterx-core' ),
					'line-through' => esc_html__( 'Line Through', 'jupiterx-core' ),
				],
				'selectors' => [
					$hovered => 'text-decoration: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			$prefix . '_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_align_options(),
				'selectors' => [
					$wrapper => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			$prefix . '_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					$wrapper => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * A style section for a meta line.
	 *
	 * @param string $prefix  Control prefix.
	 * @param string $label   Section label.
	 * @param string $context Featured or post selector.
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_meta_style_section( $prefix, $label, $context ) {
		$meta    = '{{WRAPPER}} ' . $context . ' .raven-smart-listing__meta';
		$section = [
			'tab' => Controls_Manager::TAB_STYLE,
			'label' => $label,
		];

		if ( 0 === strpos( $prefix, 'featured' ) ) {
			$section['condition'] = [ 'featured_post' => 'yes' ];
		}

		$this->start_controls_section( 'section_' . $prefix . '_style', $section );

		$this->add_control(
			$prefix . '_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'global' => [
					'default' => Global_Colors::COLOR_TEXT,
				],
				'selectors' => [
					$meta . '-item' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			$prefix . '_link_color',
			[
				'label' => esc_html__( 'Link Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$meta . ' a' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			$prefix . '_link_hover_color',
			[
				'label' => esc_html__( 'Link Hover Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$meta . ' a:hover' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => $prefix . '_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => $meta,
			]
		);

		$this->add_control(
			$prefix . '_divider',
			[
				'label' => esc_html__( 'Divider', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'selectors' => [
					$meta . '-item:not(:first-child):before' => 'content: "{{VALUE}}";',
				],
			]
		);

		$this->add_responsive_control(
			$prefix . '_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_align_options(),
				'selectors' => [
					$meta => 'text-align: {{VALUE}};',
				],
			]
		);

		foreach ( [ 'margin', 'padding' ] as $property ) {
			$this->add_responsive_control(
				$prefix . '_' . $property,
				[
					'label' => 'margin' === $property ? esc_html__( 'Margin', 'jupiterx-core' ) : esc_html__( 'Padding', 'jupiterx-core' ),
					'type' => Controls_Manager::DIMENSIONS,
					'size_units' => [ 'px', 'em', '%' ],
					'selectors' => [
						$meta => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
				]
			);
		}

		$this->end_controls_section();
	}

	/**
	 * A style section for a terms badge.
	 *
	 * @param string $prefix  Control prefix.
	 * @param string $label   Section label.
	 * @param string $context Featured or post selector.
	 * @param string $switch  Switch control that shows the badge.
	 */
	private function register_terms_style_section( $prefix, $label, $context, $switch ) {
		$this->register_badge_style_section( $prefix, $label, '{{WRAPPER}} ' . $context . ' .raven-smart-listing__term', [ $switch => 'yes' ] );
	}

	/**
	 * A style section for a read more button.
	 *
	 * @param string $prefix  Control prefix.
	 * @param string $label   Section label.
	 * @param string $context Featured or post selector.
	 * @param string $switch  Switch control that shows the button.
	 */
	private function register_button_style_section( $prefix, $label, $context, $switch ) {
		$this->register_badge_style_section( $prefix, $label, '{{WRAPPER}} ' . $context . ' .raven-smart-listing__more', [ $switch => 'yes' ], '{{WRAPPER}} ' . $context . ' .raven-smart-listing__more-wrap' );
	}

	/**
	 * Typography, colors, spacing and radius of a terms badge or a button.
	 *
	 * @param string $prefix    Control prefix.
	 * @param string $label     Section label.
	 * @param string $selector  Element selector.
	 * @param array  $condition Section condition.
	 * @param string $align     Selector of the alignment wrapper, if any.
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_badge_style_section( $prefix, $label, $selector, $condition, $align = '' ) {
		if ( 0 === strpos( $prefix, 'featured' ) ) {
			$condition['featured_post'] = 'yes';
		}

		$this->start_controls_section(
			'section_' . $prefix . '_style',
			[
				'label' => $label,
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => $prefix . '_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => $selector,
			]
		);

		$this->start_controls_tabs( 'tabs_' . $prefix );

		foreach ( $this->get_states() as $state => $state_label ) {
			$state_selector = $selector . ( $state ? ':hover' : '' );

			$this->start_controls_tab(
				'tab_' . $prefix . ( $state ? $state : '_normal' ),
				[
					'label' => $state_label,
				]
			);

			$this->add_control(
				$prefix . $state . '_color',
				[
					'label' => esc_html__( 'Color', 'jupiterx-core' ),
					'type' => Controls_Manager::COLOR,
					'selectors' => [
						$state_selector => 'color: {{VALUE}};',
					],
				]
			);

			$background = [
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$state_selector => 'background-color: {{VALUE}};',
				],
			];

			if ( ! $state ) {
				$background['global'] = [
					'default' => Global_Colors::COLOR_PRIMARY,
				];
			}

			$this->add_control( $prefix . $state . '_background_color', $background );

			$this->add_control(
				$prefix . $state . '_decoration',
				[
					'label' => esc_html__( 'Text Decoration', 'jupiterx-core' ),
					'type' => Controls_Manager::SELECT,
					'default' => '',
					'options' => [
						'' => esc_html__( 'Default', 'jupiterx-core' ),
						'none' => esc_html__( 'None', 'jupiterx-core' ),
						'underline' => esc_html__( 'Underline', 'jupiterx-core' ),
					],
					'selectors' => [
						$state_selector => 'text-decoration: {{VALUE}};',
					],
				]
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$dimensions = [
			'padding' => esc_html__( 'Padding', 'jupiterx-core' ),
			'margin' => esc_html__( 'Margin', 'jupiterx-core' ),
			'border-radius' => esc_html__( 'Border Radius', 'jupiterx-core' ),
		];

		foreach ( $dimensions as $property => $property_label ) {
			$this->add_responsive_control(
				$prefix . '_' . str_replace( '-', '_', $property ),
				[
					'label' => $property_label,
					'type' => Controls_Manager::DIMENSIONS,
					'size_units' => [ 'px', 'em', '%' ],
					'separator' => 'padding' === $property ? 'before' : '',
					'selectors' => [
						$selector => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
				]
			);
		}

		if ( $align ) {
			$this->add_responsive_control(
				$prefix . '_align',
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
						$align => 'justify-content: {{VALUE}};',
					],
				]
			);
		}

		$this->end_controls_section();
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_arrows_style_controls() {
		$this->start_controls_section(
			'section_arrows_style',
			[
				'label' => esc_html__( 'Paging Arrows', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_arrows' => 'yes',
				],
			]
		);

		$sliders = [
			'arrows_size' => [ esc_html__( 'Box Size', 'jupiterx-core' ), '.raven-smart-listing__arrow', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 16, 100 ],
			'arrows_icon_size' => [ esc_html__( 'Icon Size', 'jupiterx-core' ), '.raven-smart-listing__arrow svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 8, 60 ],
			'arrows_spacing' => [ esc_html__( 'Space Between', 'jupiterx-core' ), '.raven-smart-listing__arrows', 'gap: {{SIZE}}{{UNIT}};', 0, 50 ],
			'arrows_offset' => [ esc_html__( 'Top Spacing', 'jupiterx-core' ), '.raven-smart-listing__arrows', 'margin-top: {{SIZE}}{{UNIT}};', -200, 200 ],
		];

		foreach ( $sliders as $key => $slider ) {
			$this->add_responsive_control(
				$key,
				[
					'label' => $slider[0],
					'type' => Controls_Manager::SLIDER,
					'size_units' => [ 'px' ],
					'range' => [
						'px' => [
							'min' => $slider[3],
							'max' => $slider[4],
						],
					],
					'selectors' => [
						'{{WRAPPER}} ' . $slider[1] => $slider[2],
					],
				]
			);
		}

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
					'{{WRAPPER}} .raven-smart-listing__arrows' => 'justify-content: {{VALUE}};',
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
					'{{WRAPPER}} .raven-smart-listing__arrow' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_arrows' );

		foreach ( $this->get_states() as $state => $state_label ) {
			$selector = '{{WRAPPER}} .raven-smart-listing__arrow' . ( $state ? ':hover' : '' );

			$this->start_controls_tab(
				'tab_arrows' . ( $state ? $state : '_normal' ),
				[
					'label' => $state_label,
				]
			);

			$this->add_control(
				'arrows' . $state . '_color',
				[
					'label' => esc_html__( 'Color', 'jupiterx-core' ),
					'type' => Controls_Manager::COLOR,
					'selectors' => [
						$selector => 'color: {{VALUE}};',
					],
				]
			);

			$background = [
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'background-color: {{VALUE}};',
				],
			];

			if ( ! $state ) {
				$background['global'] = [
					'default' => Global_Colors::COLOR_PRIMARY,
				];
			}

			$this->add_control( 'arrows' . $state . '_background_color', $background );

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style of the message shown when the query finds no posts.
	 * Nothing is printed until a control is set.
	 */
	private function register_no_posts_style_controls() {
		$selector = '{{WRAPPER}} .raven-smart-listing__empty';

		$this->start_controls_section(
			'section_no_posts_style',
			[
				'label' => esc_html__( 'No Posts Message', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'no_posts_typography',
				'selector' => $selector,
			]
		);

		$this->add_control(
			'no_posts_color',
			[
				'label' => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'no_posts_background_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'no_posts_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_align_options(),
				'selectors' => [
					$selector => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'no_posts_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					$selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'no_posts_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					$selector => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Normal and hover tab states: control suffix => label.
	 *
	 * @return array
	 */
	private function get_states() {
		return [
			'' => esc_html__( 'Normal', 'jupiterx-core' ),
			'_hover' => esc_html__( 'Hover', 'jupiterx-core' ),
		];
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
	 * Public taxonomies.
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

	protected function render() {
		( new Render( $this ) )->render();
	}
}
