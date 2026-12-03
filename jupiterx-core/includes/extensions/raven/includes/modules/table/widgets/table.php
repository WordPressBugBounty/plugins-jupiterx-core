<?php

namespace JupiterX_Core\Raven\Modules\Table\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Plugin as Elementor;
use Elementor\Repeater;
use JupiterX_Core\Raven\Base\Base_Widget;

/**
 * Table widget.
 *
 * Head, body and foot built from repeaters. Body rows are started by an item with
 * the `row` action and filled by the `cell` items after it.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Table extends Base_Widget {

	public function get_name() {
		return 'raven-table';
	}

	public function get_title() {
		return esc_html__( 'Table', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-table';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), [ 'table', 'data', 'rows', 'columns', 'grid' ] );
	}

	/**
	 * Font Awesome draws the sorting icons when Inline Font Icons is off (they are inline
	 * SVGs otherwise). The editor preview always loads it (sorting can be turned on
	 * there); the widget type has no settings to read.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		if ( Elementor::$instance->preview->is_preview_mode() ) {
			return [ 'elementor-icons-fa-solid' ];
		}

		if ( $this->is_type_instance() || 'yes' !== $this->get_settings( 'sorting_table' ) ) {
			return [];
		}

		return [ 'elementor-icons-fa-solid' ];
	}

	protected function register_controls() {
		$this->register_head_content_controls( 'head' );
		$this->register_body_content_controls();
		$this->register_head_content_controls( 'foot' );
		$this->register_settings_controls();
		$this->register_general_style_controls();
		$this->register_head_foot_style_controls();
		$this->register_head_style_controls( 'head' );
		$this->register_head_style_controls( 'foot' );
		$this->register_body_style_controls();
	}

	/**
	 * Responsive "On" options: Desktop plus every active Elementor breakpoint.
	 *
	 * @return array
	 */
	private function get_breakpoint_options() {
		$options = [];

		foreach ( Elementor::$instance->breakpoints->get_active_breakpoints() as $key => $breakpoint ) {
			$options[ $key ] = $breakpoint->get_label();
		}

		$options['desktop'] = esc_html__( 'Desktop', 'jupiterx-core' );

		return array_reverse( $options );
	}

	/**
	 * Icon or image controls shared by head, body and foot cells.
	 *
	 * @param Repeater $repeater  Repeater.
	 * @param array    $condition Extra condition.
	 */
	private function add_cell_media_controls( $repeater, $condition = [] ) {
		$repeater->add_control(
			'add_icon_or_image',
			[
				'label' => esc_html__( 'Add icon/image', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					'' => esc_html__( 'None', 'jupiterx-core' ),
					'icon' => esc_html__( 'Icon', 'jupiterx-core' ),
					'image' => esc_html__( 'Image', 'jupiterx-core' ),
				],
				'condition' => $condition,
			]
		);

		$repeater->add_control(
			'selected_cell_icon',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::ICONS,
				'label_block' => true,
				'fa4compatibility' => 'cell_icon',
				'condition' => array_merge( $condition, [ 'add_icon_or_image' => 'icon' ] ),
			]
		);

		$repeater->add_control(
			'cell_image',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'type' => Controls_Manager::MEDIA,
				'dynamic' => [ 'active' => true ],
				'condition' => array_merge( $condition, [ 'add_icon_or_image' => 'image' ] ),
			]
		);

		$repeater->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name' => 'cell_image_size',
				'default' => 'thumbnail',
				'condition' => array_merge( $condition, [ 'add_icon_or_image' => 'image' ] ),
			]
		);

		$repeater->add_control(
			'additional_elem_position',
			[
				'label' => esc_html__( 'Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => [
					'before' => esc_html__( 'Before', 'jupiterx-core' ),
					'after' => esc_html__( 'After', 'jupiterx-core' ),
				],
				'condition' => array_merge( $condition, [ 'add_icon_or_image!' => '' ] ),
			]
		);
	}

	/**
	 * Table Header / Table Footer content sections (same repeater fields).
	 *
	 * @param string $context `head` or `foot`.
	 */
	private function register_head_content_controls( $context ) {
		$is_head  = 'head' === $context;
		$prefix   = $is_head ? 'header' : 'footer';
		$selector = '{{WRAPPER}} {{CURRENT_ITEM}}.raven-table__' . $context . '-cell';

		$this->start_controls_section(
			'section_table_' . $prefix,
			[
				'label' => $is_head ? esc_html__( 'Table Header', 'jupiterx-core' ) : esc_html__( 'Table Footer', 'jupiterx-core' ),
			]
		);

		$repeater = new Repeater();

		$repeater->start_controls_tabs( $prefix . '_tabs' );

		$repeater->start_controls_tab(
			$prefix . '_tab_content',
			[ 'label' => esc_html__( 'Content', 'jupiterx-core' ) ]
		);

		$repeater->add_control(
			'cell_text',
			[
				'label' => esc_html__( 'Text', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_cell_media_controls( $repeater );

		$repeater->end_controls_tab();

		$repeater->start_controls_tab(
			$prefix . '_tab_advanced',
			[ 'label' => esc_html__( 'Advanced', 'jupiterx-core' ) ]
		);

		$repeater->add_control(
			'col_span',
			[
				'label' => esc_html__( 'Column Span', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1,
				'step' => 1,
			]
		);

		$repeater->add_responsive_control(
			'col_width',
			[
				'label' => esc_html__( 'Column Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'custom' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 1000,
					],
				],
				'selectors' => [
					$selector => 'width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$repeater->end_controls_tab();

		$repeater->start_controls_tab(
			$prefix . '_tab_style',
			[ 'label' => esc_html__( 'Style', 'jupiterx-core' ) ]
		);

		$repeater->add_control(
			'cell_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'color: {{VALUE}};',
				],
			]
		);

		$repeater->add_control(
			'cell_bg_color',
			[
				'label' => esc_html__( 'Background color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'background-color: {{VALUE}};',
				],
			]
		);

		$repeater->end_controls_tab();

		$repeater->end_controls_tabs();

		$args = [
			'type' => Controls_Manager::REPEATER,
			'fields' => $repeater->get_controls(),
			'title_field' => esc_html__( 'Column: ', 'jupiterx-core' ) . '{{ cell_text }}',
		];

		if ( $is_head ) {
			$args['default'] = $this->get_default_head();
		} else {
			$args['prevent_empty'] = false;
		}

		$this->add_control( 'table_' . $prefix, $args );

		$this->end_controls_section();
	}

	private function get_default_head() {
		return [
			[ 'cell_text' => esc_html__( 'Heading #1', 'jupiterx-core' ) ],
			[ 'cell_text' => esc_html__( 'Heading #2', 'jupiterx-core' ) ],
			[ 'cell_text' => esc_html__( 'Heading #3', 'jupiterx-core' ) ],
		];
	}

	private function get_default_body() {
		return [
			[ 'action' => 'row' ],
			[
				'action' => 'cell',
				'cell_text' => esc_html__( 'Simple content', 'jupiterx-core' ),
			],
			[
				'action' => 'cell',
				'cell_text' => esc_html__( 'Simple content', 'jupiterx-core' ),
			],
			[
				'action' => 'cell',
				'cell_text' => esc_html__( 'Simple content', 'jupiterx-core' ),
			],
		];
	}

	/**
	 * Table Body content section.
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_body_content_controls() {
		$cell = [ 'action' => 'cell' ];

		$this->start_controls_section(
			'section_table_body',
			[ 'label' => esc_html__( 'Table Body', 'jupiterx-core' ) ]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'action',
			[
				'label' => esc_html__( 'Action', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'cell',
				'options' => [
					'row' => esc_html__( 'Start New Row', 'jupiterx-core' ),
					'cell' => esc_html__( 'Add New Cell', 'jupiterx-core' ),
				],
			]
		);

		$repeater->add_control(
			'row_custom_style',
			[
				'label' => esc_html__( 'Add Custom Style', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'condition' => [ 'action' => 'row' ],
			]
		);

		$row_selector = '{{WRAPPER}} .raven-table__body-row{{CURRENT_ITEM}} .raven-table__body-cell';

		$repeater->add_control(
			'row_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$row_selector => 'color: {{VALUE}};',
				],
				'condition' => [
					'action' => 'row',
					'row_custom_style' => 'yes',
				],
			]
		);

		$repeater->add_control(
			'row_bg_color',
			[
				'label' => esc_html__( 'Background color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$row_selector => 'background-color: {{VALUE}};',
				],
				'condition' => [
					'action' => 'row',
					'row_custom_style' => 'yes',
				],
			]
		);

		$repeater->start_controls_tabs( 'body_tabs' );

		$repeater->start_controls_tab(
			'body_tab_content',
			[
				'label' => esc_html__( 'Content', 'jupiterx-core' ),
				'condition' => $cell,
			]
		);

		$repeater->add_control(
			'cell_text',
			[
				'label' => esc_html__( 'Text', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXTAREA,
				'dynamic' => [ 'active' => true ],
				'condition' => $cell,
			]
		);

		$repeater->add_control(
			'cell_link',
			[
				'label' => esc_html__( 'Link', 'jupiterx-core' ),
				'type' => Controls_Manager::URL,
				'dynamic' => [ 'active' => true ],
				'placeholder' => esc_html__( 'https://your-link.com', 'jupiterx-core' ),
				'condition' => $cell,
			]
		);

		$this->add_cell_media_controls( $repeater, $cell );

		$repeater->end_controls_tab();

		$repeater->start_controls_tab(
			'body_tab_advanced',
			[
				'label' => esc_html__( 'Advanced', 'jupiterx-core' ),
				'condition' => $cell,
			]
		);

		$repeater->add_control(
			'col_span',
			[
				'label' => esc_html__( 'Column Span', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1,
				'step' => 1,
				'condition' => $cell,
			]
		);

		$repeater->add_control(
			'row_span',
			[
				'label' => esc_html__( 'Row Span', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1,
				'step' => 1,
				'condition' => $cell,
			]
		);

		$repeater->add_control(
			'cell_is_th',
			[
				'label' => esc_html__( 'This cell is Table Heading?', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'condition' => $cell,
			]
		);

		$repeater->add_control(
			'cell_is_th_desc',
			[
				'raw' => esc_html__( 'For this cell are applied table heading cell style', 'jupiterx-core' ),
				'type' => Controls_Manager::RAW_HTML,
				'content_classes' => 'elementor-descriptor',
				'condition' => [
					'action' => 'cell',
					'cell_is_th' => 'yes',
				],
			]
		);

		$repeater->end_controls_tab();

		$repeater->start_controls_tab(
			'body_tab_style',
			[
				'label' => esc_html__( 'Style', 'jupiterx-core' ),
				'condition' => $cell,
			]
		);

		$cell_selector = '{{WRAPPER}} .raven-table__body-row .raven-table__cell{{CURRENT_ITEM}}';

		$repeater->add_control(
			'cell_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$cell_selector => 'color: {{VALUE}};',
				],
				'condition' => $cell,
			]
		);

		$repeater->add_control(
			'cell_bg_color',
			[
				'label' => esc_html__( 'Background color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$cell_selector => 'background-color: {{VALUE}};',
				],
				'condition' => $cell,
			]
		);

		$repeater->end_controls_tab();

		$repeater->end_controls_tabs();

		$this->add_control(
			'table_body',
			[
				'type' => Controls_Manager::REPEATER,
				'fields' => $repeater->get_controls(),
				'default' => $this->get_default_body(),
				'title_field' => '{{ action === "row" ? "' . esc_html__( 'Start Row:', 'jupiterx-core' ) . '" : "' . esc_html__( 'Cell:', 'jupiterx-core' ) . ' " + cell_text }}',
			]
		);

		$this->end_controls_section();
	}

	private function register_settings_controls() {
		$this->start_controls_section(
			'section_settings',
			[ 'label' => esc_html__( 'Settings', 'jupiterx-core' ) ]
		);

		$this->add_control(
			'sorting_table',
			[
				'label' => esc_html__( 'Sorting Table', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
				'description' => esc_html__( 'Sorting is turned off when a body cell has a Row Span above 1.', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'responsive_table',
			[
				'label' => esc_html__( 'Responsive Table', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->add_control(
			'responsive_table_desc',
			[
				'raw' => esc_html__( 'On the selected devices the table keeps each cell on one line and scrolls horizontally when it is wider than the screen.', 'jupiterx-core' ),
				'type' => Controls_Manager::RAW_HTML,
				'content_classes' => 'elementor-descriptor',
				'condition' => [ 'responsive_table' => 'yes' ],
			]
		);

		$this->add_control(
			'responsive_table_on',
			[
				'label' => esc_html__( 'Responsive On', 'jupiterx-core' ),
				'label_block' => true,
				'type' => Controls_Manager::SELECT2,
				'multiple' => true,
				'default' => [ 'mobile' ],
				'options' => $this->get_breakpoint_options(),
				'condition' => [ 'responsive_table' => 'yes' ],
			]
		);

		$this->add_control(
			'responsive_table_full_width',
			[
				'label' => esc_html__( 'Keep Full Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'default' => '',
				'description' => esc_html__( 'On the selected devices a table that fits keeps its full width instead of shrinking to its content.', 'jupiterx-core' ),
				'condition' => [ 'responsive_table' => 'yes' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * General style section.
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_general_style_controls() {
		$this->start_controls_section(
			'section_general_style',
			[
				'label' => esc_html__( 'General', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'table_width',
			[
				'label' => esc_html__( 'Table Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ '%', 'px', 'custom' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 1200,
					],
				],
				'default' => [ 'unit' => '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-table-wrapper' => 'max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'table_column_width',
			[
				'label' => esc_html__( 'Column Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'options' => [
					'auto' => esc_html__( 'Auto', 'jupiterx-core' ),
					'fixed' => esc_html__( 'Fixed (Equal width)', 'jupiterx-core' ),
				],
				'default' => 'auto',
				'selectors' => [
					'{{WRAPPER}} .raven-table' => 'table-layout: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'table_align',
			[
				'label' => esc_html__( 'Table Alignment', 'jupiterx-core' ),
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
					'left' => 'margin-left: 0; margin-right: auto;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right' => 'margin-left: auto; margin-right: 0;',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-table-wrapper' => '{{VALUE}}',
				],
			]
		);

		$cell       = ' .raven-table__cell';
		$round      = '{{WRAPPER}}.raven-table-round-yes';
		$first_body = $round . ' .raven-table__body:first-child .raven-table__body-row:first-child';
		$radius     = '{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}';

		$this->add_control(
			'table_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-table__head-row:first-child' . $cell . ':first-child' => $this->by_direction( 'border-top-left-radius: {{TOP}}{{UNIT}};', 'border-top-right-radius: {{RIGHT}}{{UNIT}};' ),
					'{{WRAPPER}} .raven-table__head-row:first-child' . $cell . ':last-child' => $this->by_direction( 'border-top-right-radius: {{RIGHT}}{{UNIT}};', 'border-top-left-radius: {{TOP}}{{UNIT}};' ),
					'{{WRAPPER}} .raven-table__body-row:last-child' . $cell . ':last-child' => $this->by_direction( 'border-bottom-right-radius: {{BOTTOM}}{{UNIT}};', 'border-bottom-left-radius: {{LEFT}}{{UNIT}};' ),
					'{{WRAPPER}} .raven-table__body-row:last-child' . $cell . ':first-child' => $this->by_direction( 'border-bottom-left-radius: {{LEFT}}{{UNIT}};', 'border-bottom-right-radius: {{BOTTOM}}{{UNIT}};' ),
					'{{WRAPPER}} .raven-table__foot-row:first-child' . $cell . ':first-child' => $this->by_direction( 'border-bottom-left-radius: {{LEFT}}{{UNIT}};', 'border-bottom-right-radius: {{BOTTOM}}{{UNIT}};' ),
					'{{WRAPPER}} .raven-table__foot-row:first-child' . $cell . ':last-child' => $this->by_direction( 'border-bottom-right-radius: {{BOTTOM}}{{UNIT}};', 'border-bottom-left-radius: {{LEFT}}{{UNIT}};' ),
					'{{WRAPPER}} .raven-table__body--no-border-radius .raven-table__body-row >' . $cell => 'border-radius: 0 !important;',
					// With Round Whole Table on: without a header the first body row has the top corners
					// (also with a footer, so it beats the rule above).
					$first_body . $cell . ':first-child' => $this->by_direction( 'border-top-left-radius: {{TOP}}{{UNIT}} !important;', 'border-top-right-radius: {{RIGHT}}{{UNIT}} !important;' ),
					$first_body . $cell . ':last-child' => $this->by_direction( 'border-top-right-radius: {{RIGHT}}{{UNIT}} !important;', 'border-top-left-radius: {{TOP}}{{UNIT}} !important;' ),
					// It also rounds the box shadow and clips the corners the corner cells don't round.
					// Last, since Elementor stops at the first rule with an empty value.
					$round . ' .raven-table-wrapper' => 'border-radius: ' . $radius . ';',
					$round . ' .raven-table' => 'clip-path: inset(0 round ' . $radius . ');',
				],
			]
		);

		$this->add_control(
			'table_round_whole',
			[
				'label' => esc_html__( 'Round Whole Table', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'The radius also rounds the box shadow, and the first body row when there is no header.', 'jupiterx-core' ),
				'prefix_class' => 'raven-table-round-',
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'table_box_shadow',
				'selector' => '{{WRAPPER}} .raven-table-wrapper',
				'exclude' => [ 'box_shadow_position' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * "Table Header and Footer" style section (padding, border, alignment, sorting icon).
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_head_foot_style_controls() {
		$head       = '{{WRAPPER}} .raven-table__head-cell';
		$foot       = '{{WRAPPER}} .raven-table__foot-cell';
		$head_first = '{{WRAPPER}} .raven-table__head-row:first-child .raven-table__head-cell';
		$foot_first = '{{WRAPPER}} .raven-table__foot-row:first-child .raven-table__foot-cell';

		$this->start_controls_section(
			'section_table_header_footer_style',
			[
				'label' => esc_html__( 'Table Header and Footer', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'table_head_cell_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					$head . ' .raven-table__cell-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					$foot . ' .raven-table__cell-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'table_head_cell_border',
				'fields_options' => [
					'border' => [
						'selectors' => [
							$head => 'border-style: {{VALUE}};',
							$foot => 'border-style: {{VALUE}};',
						],
					],
					'width' => [
						'selectors' => [
							$head => $this->by_direction( 'border-width: {{TOP}}{{UNIT}} 0 {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};', 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} 0;' ),
							$head_first . ':first-child' => $this->by_direction( 'border-width: {{TOP}}{{UNIT}} 0 {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};', 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} 0;' ),
							$head_first . ':last-child' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
							$foot => $this->by_direction( 'border-width: 0 0 {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};', 'border-width: 0 {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} 0;' ),
							$foot_first . ':first-child' => $this->by_direction( 'border-width: 0 0 {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};', 'border-width: 0 {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} 0;' ),
							$foot_first . ':last-child' => 'border-width: 0 {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
						],
					],
					'color' => [
						'selectors' => [
							$head => 'border-color: {{VALUE}};',
							$foot => 'border-color: {{VALUE}};',
						],
					],
				],
			]
		);

		$this->add_control(
			'table_head_hidden_border',
			[
				'label' => esc_html__( 'Hidden border for header and footer container', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'selectors' => [
					$head => 'border-top-width: 0;border-bottom-width: 0;',
					$head_first . ':first-child' => $this->by_direction( 'border-top-width: 0;border-bottom-width: 0;border-left-width: 0;', 'border-top-width: 0;border-bottom-width: 0;border-right-width: 0;' ),
					$head_first . ':last-child' => $this->by_direction( 'border-top-width: 0;border-bottom-width: 0;border-right-width: 0;', 'border-top-width: 0;border-bottom-width: 0;border-left-width: 0;' ),
					$foot => 'border-bottom-width: 0;',
					$foot_first . ':first-child' => $this->by_direction( 'border-bottom-width: 0;border-left-width: 0;', 'border-bottom-width: 0;border-right-width: 0;' ),
					$foot_first . ':last-child' => $this->by_direction( 'border-right-width: 0;border-bottom-width: 0;', 'border-left-width: 0;border-bottom-width: 0;' ),
				],
			]
		);

		$this->add_responsive_control(
			'table_head_cell_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_align_options(),
				'selectors_dictionary' => $this->get_align_dictionary(),
				'selectors' => [
					$head . ' .raven-table__cell-content' => '{{VALUE}}',
					$foot . ' .raven-table__cell-content' => '{{VALUE}}',
				],
			]
		);

		$this->add_responsive_control(
			'table_head_cell_vert_align',
			[
				'label' => esc_html__( 'Vertical Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_vertical_align_options(),
				'selectors' => [
					$head => 'vertical-align: {{VALUE}};',
					$foot => 'vertical-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'sorting_icon_style',
			[
				'label' => esc_html__( 'Sorting Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::POPOVER_TOGGLE,
				'separator' => 'before',
				'condition' => [ 'sorting_table' => 'yes' ],
			]
		);

		$this->start_popover();

		$this->add_responsive_control(
			'sorting_icon_size',
			[
				'label' => esc_html__( 'Font Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-table__sort-icon' => 'font-size: {{SIZE}}{{UNIT}};',
				],
				'condition' => [ 'sorting_icon_style' => 'yes' ],
			]
		);

		$this->add_control(
			'sorting_icon_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-table__sort-icon' => 'color: {{VALUE}};',
				],
				'condition' => [ 'sorting_icon_style' => 'yes' ],
			]
		);

		$this->end_popover();

		$this->end_controls_section();
	}

	/**
	 * Pick the LTR or RTL declaration, like JetElements does for its corner and border selectors.
	 *
	 * @param string $ltr Declaration for LTR sites.
	 * @param string $rtl Declaration for RTL sites.
	 *
	 * @return string
	 */
	private function by_direction( $ltr, $rtl ) {
		return is_rtl() ? $rtl : $ltr;
	}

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

	private function get_align_dictionary() {
		return [
			'left' => 'margin-left: 0; margin-right: auto; text-align: left;',
			'center' => 'margin-left: auto; margin-right: auto; text-align: center;',
			'right' => 'margin-left: auto; margin-right: 0; text-align: right;',
		];
	}

	private function get_vertical_align_options() {
		return [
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
		];
	}

	/**
	 * Table Header / Table Footer style sections (typography, colors, icon, image).
	 *
	 * @param string $context `head` or `foot`.
	 */
	private function register_head_style_controls( $context ) {
		$is_head  = 'head' === $context;
		$selector = '{{WRAPPER}} .raven-table__' . $context . '-cell';
		$prefix   = 'table_' . $context;

		$this->start_controls_section(
			$is_head ? 'section_table_header_style' : 'section_table_foot_style',
			[
				'label' => $is_head ? esc_html__( 'Table Header', 'jupiterx-core' ) : esc_html__( 'Table Footer', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => $prefix . '_typography',
				'selector' => $selector,
			]
		);

		$this->start_controls_tabs( $prefix . '_tabs' );

		$this->start_controls_tab(
			$prefix . '_normal_tab',
			[ 'label' => esc_html__( 'Normal', 'jupiterx-core' ) ]
		);

		$this->add_color_control( $prefix . '_cell_color', esc_html__( 'Color', 'jupiterx-core' ), $selector, 'color' );
		$this->add_color_control( $prefix . '_cell_bg_color', esc_html__( 'Background Color', 'jupiterx-core' ), $selector, 'background-color' );

		$this->end_controls_tab();

		$this->start_controls_tab(
			$prefix . '_hover_tab',
			[ 'label' => esc_html__( 'Hover', 'jupiterx-core' ) ]
		);

		$this->add_color_control( $prefix . '_cell_color_hover', esc_html__( 'Color', 'jupiterx-core' ), $selector . ':hover', 'color' );
		$this->add_color_control( $prefix . '_cell_bg_color_hover', esc_html__( 'Background Color', 'jupiterx-core' ), $selector . ':hover', 'background-color' );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_cell_media_style_controls( $context );

		$this->end_controls_section();
	}

	private function add_color_control( $name, $label, $selector, $property ) {
		$this->add_control(
			$name,
			[
				'label' => $label,
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => $property . ': {{VALUE}};',
				],
			]
		);
	}

	/**
	 * Icon and Image popovers of the Header, Footer and Body style sections.
	 *
	 * @param string $context `head`, `foot` or `body`.
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function add_cell_media_style_controls( $context ) {
		$prefix = 'table_' . $context . '_cell_';
		$cell   = '.raven-table__' . $context . '-cell ';
		$icon   = $cell . '.raven-table__cell-icon';
		$img    = $cell . '.raven-table__cell-img';

		$this->add_control(
			$prefix . 'icon_style',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::POPOVER_TOGGLE,
				'separator' => 'before',
			]
		);

		$this->start_popover();

		$this->add_responsive_control(
			$prefix . 'icon_size',
			[
				'label' => esc_html__( 'Font Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} ' . $icon => 'font-size: {{SIZE}}{{UNIT}};',
				],
				'condition' => [ $prefix . 'icon_style' => 'yes' ],
			]
		);

		$this->add_control(
			$prefix . 'icon_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} ' . $icon => 'color: {{VALUE}};',
				],
				'condition' => [ $prefix . 'icon_style' => 'yes' ],
			]
		);

		$this->add_control(
			$prefix . 'icon_gap',
			[
				'label' => esc_html__( 'Gap', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 50,
					],
				],
				'selectors' => $this->get_gap_selectors( $icon ),
				'condition' => [ $prefix . 'icon_style' => 'yes' ],
			]
		);

		$this->end_popover();

		$this->add_control(
			$prefix . 'img_style',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'type' => Controls_Manager::POPOVER_TOGGLE,
				'separator' => 'before',
			]
		);

		$this->start_popover();

		$this->add_responsive_control(
			$prefix . 'img_width',
			[
				'label' => esc_html__( 'Width', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 1000,
					],
				],
				'selectors' => [
					'{{WRAPPER}} ' . $img . ' img' => 'width: {{SIZE}}{{UNIT}};',
				],
				'condition' => [ $prefix . 'img_style' => 'yes' ],
			]
		);

		$this->add_control(
			$prefix . 'img_gap',
			[
				'label' => esc_html__( 'Gap', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 50,
					],
				],
				'selectors' => $this->get_gap_selectors( $img ),
				'condition' => [ $prefix . 'img_style' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			$prefix . 'img_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} ' . $img . ' img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => [ $prefix . 'img_style' => 'yes' ],
			]
		);

		$this->end_popover();
	}

	/**
	 * Gap between an icon/image and the cell text, on the side facing the text.
	 *
	 * @param string $element Element selector.
	 *
	 * @return array
	 */
	private function get_gap_selectors( $element ) {
		return [
			'body:not(.rtl) {{WRAPPER}} ' . $element . '--before:not(:only-child)' => 'margin-right: {{SIZE}}{{UNIT}};',
			'body.rtl {{WRAPPER}} ' . $element . '--before:not(:only-child)' => 'margin-left: {{SIZE}}{{UNIT}};',
			'body:not(.rtl) {{WRAPPER}} ' . $element . '--after:not(:only-child)' => 'margin-left: {{SIZE}}{{UNIT}};',
			'body.rtl {{WRAPPER}} ' . $element . '--after:not(:only-child)' => 'margin-right: {{SIZE}}{{UNIT}};',
		];
	}

	/**
	 * Table Body style section.
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_body_style_controls() {
		$cell      = '{{WRAPPER}} .raven-table__body-cell';
		$row_cell  = '{{WRAPPER}} .raven-table__body-row .raven-table__body-cell';
		$next      = '{{WRAPPER}} .raven-table__body-row + .raven-table__body-row .raven-table__body-cell';
		$first_row = '{{WRAPPER}}.raven-table-body-top-border-yes .raven-table__body-row:first-child .raven-table__body-cell';
		$row       = '{{WRAPPER}} .raven-table__body-row';
		$link      = '{{WRAPPER}} .raven-table__cell-link';
		$striped   = [ 'table_body_striped_row' => 'yes' ];

		$this->start_controls_section(
			'section_table_body_style',
			[
				'label' => esc_html__( 'Table Body', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'table_body_typography',
				'selector' => $cell,
			]
		);

		$this->start_controls_tabs( 'table_body_tabs' );

		$this->start_controls_tab(
			'table_body_normal_tab',
			[ 'label' => esc_html__( 'Normal', 'jupiterx-core' ) ]
		);

		$this->add_color_control( 'table_body_row_color', esc_html__( 'Row Color', 'jupiterx-core' ), $cell, 'color' );
		$this->add_color_control( 'table_body_row_bg_color', esc_html__( 'Row Background Color', 'jupiterx-core' ), $cell, 'background-color' );

		$this->add_control(
			'table_body_striped_row',
			[
				'label' => esc_html__( 'Striped rows', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
			]
		);

		$this->add_control(
			'table_body_even_row_color',
			[
				'label' => esc_html__( 'Even Row Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} tr:nth-child(even) .raven-table__body-cell' => 'color: {{VALUE}};',
				],
				'condition' => $striped,
			]
		);

		$this->add_control(
			'table_body_even_row_bg_color',
			[
				'label' => esc_html__( 'Even Row Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} tr:nth-child(even) .raven-table__body-cell' => 'background-color: {{VALUE}};',
				],
				'condition' => $striped,
			]
		);

		$this->add_color_control( 'table_body_link_color', esc_html__( 'Link Color', 'jupiterx-core' ), $link, 'color' );

		$this->end_controls_tab();

		$this->start_controls_tab(
			'table_body_hover_tab',
			[ 'label' => esc_html__( 'Hover', 'jupiterx-core' ) ]
		);

		$this->add_color_control( 'table_body_row_color_hover', esc_html__( 'Row Hover Color', 'jupiterx-core' ), $row . ':hover .raven-table__body-cell', 'color' );
		$this->add_color_control( 'table_body_row_bg_color_hover', esc_html__( 'Row Hover Background Color', 'jupiterx-core' ), $row . ':hover .raven-table__body-cell', 'background-color' );

		$this->add_control(
			'table_body_even_row_color_hover',
			[
				'label' => esc_html__( 'Even Row Hover Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$row . ':nth-child(even):hover .raven-table__body-cell' => 'color: {{VALUE}};',
				],
				'condition' => $striped,
			]
		);

		$this->add_control(
			'table_body_even_row_bg_color_hover',
			[
				'label' => esc_html__( 'Even Row Hover Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$row . ':nth-child(even):hover .raven-table__body-cell' => 'background-color: {{VALUE}};',
				],
				'condition' => $striped,
			]
		);

		$this->add_color_control( 'table_body_cell_color_hover', esc_html__( 'Cell Hover Color', 'jupiterx-core' ), $row . ':hover .raven-table__body-cell:hover', 'color' );
		$this->add_color_control( 'table_body_cell_bg_color_hover', esc_html__( 'Cell Hover Background Color', 'jupiterx-core' ), $row . ':hover .raven-table__body-cell:hover', 'background-color' );
		$this->add_color_control( 'table_body_link_color_hover', esc_html__( 'Link Hover Color', 'jupiterx-core' ), $link . ':hover', 'color' );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'table_body_cell_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors' => [
					$cell . ' .raven-table__cell-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator' => 'before',
			]
		);

		// Each cell draws its bottom and start side, the last cell of a row also its end side: no
		// doubled lines between cells. The first row draws its top only with Top Border on, so
		// existing tables (and JetElements ones) keep no line above the body.
		$side_width = $this->by_direction( 'border-width: 0 0 {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};', 'border-width: 0 {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} 0;' );
		$last_width = 'border-width: 0 {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};';
		$top_width  = $this->by_direction( 'border-width: {{TOP}}{{UNIT}} 0 {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};', 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} 0;' );
		$full_width = 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};';

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'table_body_cell_border',
				'fields_options' => [
					'border' => [
						'selectors' => [
							$cell => 'border-style: {{VALUE}};',
						],
					],
					'width' => [
						'selectors' => [
							// The variable lets Keep Row Lines redraw the lines between rows at each device's width.
							$cell => $side_width . '--raven-table-body-row-line: {{BOTTOM}}{{UNIT}};',
							$row_cell . ':first-child' => $side_width,
							$row_cell . ':last-child' => $last_width,
							$next => $side_width,
							$next . ':first-child' => $side_width,
							$next . ':last-child' => $last_width,
							// Last, since Elementor stops at the first rule with an empty value.
							$first_row => $top_width,
							$first_row . ':last-child' => $full_width,
						],
					],
					'color' => [
						'selectors' => [
							$cell => 'border-color: {{VALUE}};',
						],
					],
				],
			]
		);

		$this->add_control(
			'table_body_top_border',
			[
				'label' => esc_html__( 'Top Border', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'Draws the Top width above the first body row.', 'jupiterx-core' ),
				'prefix_class' => 'raven-table-body-top-border-',
				'condition' => [ 'table_body_cell_border_border!' => '' ],
			]
		);

		$hide_first = $this->by_direction( 'border-bottom-width: 0;border-left-width: 0;', 'border-bottom-width: 0;border-right-width: 0;' );
		$hide_last  = $this->by_direction( 'border-right-width: 0;border-bottom-width: 0;', 'border-left-width: 0;border-bottom-width: 0;' );

		$this->add_control(
			'table_body_hidden_border',
			[
				'label' => esc_html__( 'Hidden border for body container', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'selectors' => [
					$cell => 'border-bottom-width: 0;',
					$row_cell . ':first-child' => $hide_first,
					$row_cell . ':last-child' => $hide_last,
					$next => 'border-bottom-width: 0;',
					$next . ':first-child' => $hide_first,
					$next . ':last-child' => $hide_last,
					// With Top Border on: same weight as the first row's border widths above.
					$first_row => 'border-top-width: 0;border-bottom-width: 0;',
					$first_row . ':first-child' => 'border-top-width: 0;' . $hide_first,
					$first_row . ':last-child' => 'border-top-width: 0;' . $hide_last,
				],
			]
		);

		// Off (default) keeps the JetElements behaviour above: only the lines between columns stay.
		// `.raven-table` outranks the hidden-border rules above, including the Top Border ones.
		$row_line = '{{WRAPPER}}.raven-table-body-row-lines-yes .raven-table .raven-table__body-row:not(:last-child) .raven-table__body-cell';

		$this->add_control(
			'table_body_keep_row_lines',
			[
				'label' => esc_html__( 'Keep Row Lines', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'Hides only the outer border of the body and keeps the lines between rows.', 'jupiterx-core' ),
				'prefix_class' => 'raven-table-body-row-lines-',
				'condition' => [ 'table_body_hidden_border' => 'yes' ],
				'selectors' => [
					$row_line => 'border-bottom-width: var(--raven-table-body-row-line, 0);',
					$row_line . ':first-child' => 'border-bottom-width: var(--raven-table-body-row-line, 0);',
					$row_line . ':last-child' => 'border-bottom-width: var(--raven-table-body-row-line, 0);',
				],
			]
		);

		$this->add_responsive_control(
			'table_body_cell_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_align_options(),
				'selectors_dictionary' => $this->get_align_dictionary(),
				'selectors' => [
					$cell . ' .raven-table__cell-content' => '{{VALUE}}',
				],
			]
		);

		$this->add_responsive_control(
			'table_body_cell_vert_align',
			[
				'label' => esc_html__( 'Vertical Alignment', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => $this->get_vertical_align_options(),
				'selectors' => [
					$cell => 'vertical-align: {{VALUE}};',
				],
			]
		);

		$this->add_cell_media_style_controls( 'body' );

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$footer   = ! empty( $settings['table_footer'] ) ? $settings['table_footer'] : [];
		$sorting  = 'yes' === $settings['sorting_table'] && ! $this->has_row_span( (array) $settings['table_body'] );

		$this->add_render_attribute( 'wrapper', 'class', 'raven-table-wrapper' );

		if ( 'yes' === $settings['responsive_table'] && ! empty( $settings['responsive_table_on'] ) ) {
			foreach ( (array) $settings['responsive_table_on'] as $device ) {
				$this->add_render_attribute( 'wrapper', 'class', 'raven-table-responsive-' . $device );
			}

			if ( 'yes' === $settings['responsive_table_full_width'] ) {
				$this->add_render_attribute( 'wrapper', 'class', 'raven-table-responsive--full-width' );
			}
		}

		$this->add_render_attribute( 'table', 'class', 'raven-table' );

		if ( $sorting ) {
			$this->add_sorting_attributes();
		}

		$this->add_render_attribute( 'body', 'class', 'raven-table__body' );

		if ( ! empty( $footer ) ) {
			$this->add_render_attribute( 'body', 'class', 'raven-table__body--no-border-radius' );
		}

		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<table <?php $this->print_render_attribute_string( 'table' ); ?>>
				<?php if ( ! empty( $settings['table_header'] ) ) : ?>
				<thead class="raven-table__head"><?php $this->render_head_row( (array) $settings['table_header'], 'head', $sorting ); ?></thead>
				<?php endif; ?>
				<tbody <?php $this->print_render_attribute_string( 'body' ); ?>><?php $this->render_body_rows( (array) $settings['table_body'] ); ?></tbody>
				<?php if ( ! empty( $footer ) ) : ?>
				<tfoot class="raven-table__foot"><?php $this->render_head_row( $footer, 'foot', false ); ?></tfoot>
				<?php endif; ?>
			</table>
		</div>
		<?php
	}

	/**
	 * Sorting class, and how the script reads ambiguous dates and numbers on this site.
	 */
	private function add_sorting_attributes() {
		$this->add_render_attribute( 'table', 'class', 'raven-table--sorting' );

		// Reads ambiguous dates like 05/11/2026 the way the site writes dates.
		if ( $this->is_day_first_date_format() ) {
			$this->add_render_attribute( 'table', 'data-day-first', 'yes' );
		}

		// Reads whole numbers like 1.200 as 1200 where the site writes decimals with a comma.
		if ( $this->is_decimal_comma_locale() ) {
			$this->add_render_attribute( 'table', 'data-decimal-comma', 'yes' );
		}
	}

	/**
	 * Whether the site's date format puts the day before the month (`d/m/Y`, `j F Y`).
	 *
	 * @return bool
	 */
	private function is_day_first_date_format() {
		// Drop escaped characters, e.g. `\d\e` in `j \d\e F \d\e Y`.
		$format = preg_replace( '/\\\\./', '', (string) get_option( 'date_format' ) );
		$day    = strcspn( $format, 'dj' );
		$month  = strcspn( $format, 'mnFM' );

		return $day < strlen( $format ) && $day < $month;
	}

	/**
	 * Whether the site's locale writes decimals with a comma (`1.200,50`).
	 *
	 * @return bool
	 */
	private function is_decimal_comma_locale() {
		global $wp_locale;

		return isset( $wp_locale->number_format['decimal_point'] ) && ',' === $wp_locale->number_format['decimal_point'];
	}

	/**
	 * Sorting icon: the unsorted, ascending and descending arrows, of which CSS shows the one
	 * for the column's sort state. Rendered by Elementor, so it is an inline SVG when Inline
	 * Font Icons is active (Font Awesome's stylesheet isn't loaded then).
	 *
	 * @return string
	 */
	private function get_sort_icon() {
		$html = '';

		$icons = [
			'none' => 'sort',
			'up' => 'sort-up',
			'down' => 'sort-down',
		];

		foreach ( $icons as $state => $icon ) {
			ob_start();

			Icons_Manager::render_icon(
				[
					'value' => 'fas fa-' . $icon,
					'library' => 'fa-solid',
				],
				[
					'class' => 'raven-table__sort-icon-' . $state,
					'aria-hidden' => 'true',
				]
			);

			$html .= ob_get_clean();
		}

		return '<i class="raven-table__sort-icon" aria-hidden="true">' . $html . '</i>';
	}

	/**
	 * Whether a body cell spans rows. Sorting moves whole rows, which would break those.
	 *
	 * @param array $items Body repeater items.
	 *
	 * @return bool
	 */
	private function has_row_span( $items ) {
		foreach ( $items as $item ) {
			$is_row = isset( $item['action'] ) && 'row' === $item['action'];

			if ( ! $is_row && ! empty( $item['row_span'] ) && absint( $item['row_span'] ) > 1 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Header or footer row: one `th` per repeater item.
	 *
	 * @param array  $items   Repeater items.
	 * @param string $context `head` or `foot`.
	 * @param bool   $sorting Add the sorting icon.
	 */
	private function render_head_row( $items, $context, $sorting ) {
		$sort_icon = $sorting ? $this->get_sort_icon() : '';

		echo '<tr class="raven-table__' . esc_attr( $context ) . '-row">';

		foreach ( $items as $index => $item ) {
			$key = $this->add_cell_attributes( $item, $context . '-' . $index );

			$this->add_render_attribute( $key, 'class', 'raven-table__' . $context . '-cell' );
			$this->add_render_attribute( $key, 'scope', 'col' );

			printf(
				'<th %1$s><div class="raven-table__cell-inner">%2$s%3$s</div></th>',
				$this->get_render_attribute_string( $key ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				$this->get_cell_content( $item ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				$sort_icon // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			);
		}

		echo '</tr>';
	}

	/**
	 * Body rows: a `row` item starts a row, `cell` items fill it.
	 *
	 * Rows without any content are skipped (JetElements removes them with JS).
	 *
	 * @param array $items Repeater items.
	 */
	private function render_body_rows( $items ) {
		$rows = [];

		foreach ( $items as $index => $item ) {
			if ( isset( $item['action'] ) && 'row' === $item['action'] ) {
				$rows[] = [
					'id' => isset( $item['_id'] ) ? $item['_id'] : '',
					'cells' => [],
				];
				continue;
			}

			if ( empty( $rows ) ) {
				$rows[] = [
					'id' => '',
					'cells' => [],
				];
			}

			$cell = $this->get_body_cell( $item, $index );

			if ( null !== $cell ) {
				$rows[ count( $rows ) - 1 ]['cells'][] = $cell;
			}
		}

		foreach ( $rows as $row ) {
			if ( empty( array_filter( array_column( $row['cells'], 'filled' ) ) ) ) {
				continue;
			}

			$class = 'raven-table__body-row';

			if ( ! empty( $row['id'] ) ) {
				$class .= ' elementor-repeater-item-' . $row['id'];
			}

			echo '<tr class="' . esc_attr( $class ) . '">';
			echo implode( '', array_column( $row['cells'], 'html' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</tr>';
		}
	}

	/**
	 * Body cell markup.
	 *
	 * @param array $item  Repeater item.
	 * @param int   $index Item index.
	 *
	 * @return array `html` and `filled` (whether the cell shows text, an icon or an image).
	 */
	private function get_body_cell( $item, $index ) {
		$key   = $this->add_cell_attributes( $item, 'body-' . $index );
		$inner = 'cell-inner-body-' . $index;
		$tag   = ( isset( $item['cell_is_th'] ) && 'yes' === $item['cell_is_th'] ) ? 'th' : 'td';

		if ( 'th' === $tag ) {
			$this->add_render_attribute( $key, 'class', 'raven-table__head-cell' );
			$this->add_render_attribute( $key, 'scope', 'row' );
		} else {
			$this->add_render_attribute( $key, 'class', 'raven-table__body-cell' );
		}

		$inner_tag = 'div';

		$this->add_render_attribute( $inner, 'class', 'raven-table__cell-inner' );

		if ( ! empty( $item['cell_link']['url'] ) ) {
			$inner_tag = 'a';
			$this->add_render_attribute( $inner, 'class', 'raven-table__cell-link' );
			$this->add_link_attributes( $inner, $item['cell_link'] );
		}

		$content = $this->get_cell_content( $item, $filled );

		return [
			'filled' => $filled,
			'html' => sprintf(
				'<%1$s %2$s><%3$s %4$s>%5$s</%3$s></%1$s>',
				$tag,
				$this->get_render_attribute_string( $key ),
				$inner_tag,
				$this->get_render_attribute_string( $inner ),
				$content
			),
		];
	}

	/**
	 * Cell attributes shared by every context.
	 *
	 * @param array  $item Repeater item.
	 * @param string $key  Unique render attribute key suffix.
	 *
	 * @return string Render attribute key.
	 */
	private function add_cell_attributes( $item, $key ) {
		$key = 'cell-' . $key;

		$this->add_render_attribute( $key, 'class', [ 'raven-table__cell', 'elementor-repeater-item-' . ( isset( $item['_id'] ) ? $item['_id'] : '' ) ] );

		if ( ! empty( $item['col_span'] ) ) {
			$this->add_render_attribute( $key, 'colspan', absint( $item['col_span'] ) );
		}

		if ( ! empty( $item['row_span'] ) ) {
			$this->add_render_attribute( $key, 'rowspan', absint( $item['row_span'] ) );
		}

		return $key;
	}

	/**
	 * Cell content: optional icon or image, then the text.
	 *
	 * @param array $item   Repeater item.
	 * @param bool  $filled Set to whether the cell has any content.
	 *
	 * @return string
	 */
	private function get_cell_content( $item, &$filled = false ) {
		$type       = isset( $item['add_icon_or_image'] ) ? $item['add_icon_or_image'] : '';
		$position   = ( isset( $item['additional_elem_position'] ) && 'after' === $item['additional_elem_position'] ) ? 'after' : 'before';
		$additional = '';

		if ( 'icon' === $type ) {
			$icon = $this->get_cell_icon( $item );

			if ( ! empty( $icon ) ) {
				$additional = sprintf( '<span class="raven-table__cell-icon raven-table__cell-icon--%1$s">%2$s</span>', $position, $icon );
			}
		}

		if ( 'image' === $type && ! empty( $item['cell_image']['url'] ) ) {
			$additional = sprintf(
				'<div class="raven-table__cell-img raven-table__cell-img--%1$s">%2$s</div>',
				$position,
				Group_Control_Image_Size::get_attachment_image_html( $item, 'cell_image_size', 'cell_image' )
			);
		}

		$text      = isset( $item['cell_text'] ) ? (string) $item['cell_text'] : '';
		$text_html = '' !== $text ? '<div class="raven-table__cell-text">' . $this->parse_text_editor( $text ) . '</div>' : '';
		$filled    = '' !== $additional || '' !== $text;

		return '<div class="raven-table__cell-content">' . $additional . $text_html . '</div>';
	}

	/**
	 * Cell icon, falling back to the pre Elementor 2.6 `cell_icon` class.
	 *
	 * @param array $item Repeater item.
	 *
	 * @return string
	 */
	private function get_cell_icon( $item ) {
		$migrated = isset( $item['__fa4_migrated']['selected_cell_icon'] );
		$is_new   = empty( $item['cell_icon'] ) && Icons_Manager::is_migration_allowed();

		if ( ( $is_new || $migrated ) && ! empty( $item['selected_cell_icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $item['selected_cell_icon'], [ 'aria-hidden' => 'true' ] );

			return ob_get_clean();
		}

		if ( ! $is_new && ! $migrated && ! empty( $item['cell_icon'] ) ) {
			return sprintf( '<i class="%s" aria-hidden="true"></i>', esc_attr( $item['cell_icon'] ) );
		}

		return '';
	}
}
