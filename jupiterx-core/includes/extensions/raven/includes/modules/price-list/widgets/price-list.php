<?php
namespace JupiterX_Core\Raven\Modules\Price_List\Widgets;

use Elementor\Group_Control_Image_Size;
use Elementor\Repeater;
use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Utils;

defined( 'ABSPATH' ) || die();

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Price_List extends Base_Widget {

	public function get_name() {
		return 'raven-price-list';
	}

	public function get_title() {
		return esc_html__( 'Price List', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-price-list';
	}

	protected function register_controls() {
		$this->register_section_content();
		$this->register_section_tags();
		$this->register_section_list();
		$this->register_section_image();
		$this->register_section_item();
		$this->register_section_tags_style();
		$this->register_section_legend_style();
	}

	private function register_section_content() {
		$this->start_controls_section(
			'section_content',
			[
				'label' => esc_html__( 'List', 'jupiterx-core' ),
			]
		);

		$repeater = new Repeater();

		/* Start repeater */
		$repeater->add_control(
			'item_price',
			[
				'label' => esc_html__( 'Price', 'jupiterx-core' ),
				'type' => 'text',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'item_price_prefix',
			[
				'label' => esc_html__( 'Price Prefix', 'jupiterx-core' ),
				'type' => 'text',
				'placeholder' => esc_html__( 'from', 'jupiterx-core' ),
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'item_title',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'type' => 'text',
				'dynamic' => [
					'active' => true,
				],
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'item_description',
			[
				'label' => esc_html__( 'Description', 'jupiterx-core' ),
				'type' => 'textarea',
				'dynamic' => [
					'active' => true,
				],
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'item_meta',
			[
				'label' => esc_html__( 'Duration / Meta', 'jupiterx-core' ),
				'type' => 'text',
				'placeholder' => esc_html__( '60 min', 'jupiterx-core' ),
				'dynamic' => [
					'active' => true,
				],
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'item_tags',
			[
				'label' => esc_html__( 'Tags', 'jupiterx-core' ),
				'type' => 'text',
				'placeholder' => esc_html__( 'V, GF, new', 'jupiterx-core' ),
				'description' => esc_html__( 'Separate tags with commas. A tag that matches a label in the Tags section uses that tag\'s colors and name.', 'jupiterx-core' ),
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'item_image',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'type' => 'media',
				'dynamic' => [
					'active' => true,
				],
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'item_link',
			[
				'label' => esc_html__( 'Link', 'jupiterx-core' ),
				'type' => 'url',
				'default' => [
					'url' => '#',
				],
				'dynamic' => [
					'active' => true,
				],
				'label_block' => true,
			]
		);
		/* End repeater */

		$this->add_control(
			'list_items',
			[
				'label' => esc_html__( 'List Items', 'jupiterx-core' ),
				'type' => 'repeater',
				'fields' => $repeater->get_controls(),
				'default' => [
					[
						'item_price' => esc_html__( '$20', 'jupiterx-core' ),
						'item_title' => esc_html__( 'First item on the list', 'jupiterx-core' ),
						'item_description' => esc_html__( 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor', 'jupiterx-core' ),
					],
					[
						'item_price' => esc_html__( '$9', 'jupiterx-core' ),
						'item_title' => esc_html__( 'Second item on the list', 'jupiterx-core' ),
						'item_description' => esc_html__( 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor', 'jupiterx-core' ),
					],
					[
						'item_price' => esc_html__( '$32', 'jupiterx-core' ),
						'item_title' => esc_html__( 'Third item on the list', 'jupiterx-core' ),
						'item_description' => esc_html__( 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor', 'jupiterx-core' ),
					],
				],
				'title_field' => '{{{ item_title }}}',
				'textarea_field' => '{{{ item_description }}}',
				'url_field' => '{{{ item_link }}}',
			]
		);

		$this->add_control(
			'meta_position',
			[
				'label' => esc_html__( 'Duration / Meta Position', 'jupiterx-core' ),
				'type' => 'select',
				'options' => [
					'price' => esc_html__( 'After Price', 'jupiterx-core' ),
					'below' => esc_html__( 'Below Title', 'jupiterx-core' ),
				],
				'default' => 'price',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'meta_separator',
			[
				'label' => esc_html__( 'Meta Separator', 'jupiterx-core' ),
				'type' => 'text',
				'default' => '·',
				'condition' => [
					'meta_position' => 'price',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_tags() {
		$this->start_controls_section(
			'section_tags',
			[
				'label' => esc_html__( 'Tags & Legend', 'jupiterx-core' ),
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'tag_label',
			[
				'label' => esc_html__( 'Label', 'jupiterx-core' ),
				'type' => 'text',
				'placeholder' => esc_html__( 'VG', 'jupiterx-core' ),
			]
		);

		$repeater->add_control(
			'tag_name',
			[
				'label' => esc_html__( 'Name', 'jupiterx-core' ),
				'type' => 'text',
				'placeholder' => esc_html__( 'Vegan', 'jupiterx-core' ),
				'description' => esc_html__( 'Shown in the legend and as the tag\'s tooltip.', 'jupiterx-core' ),
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'tag_text_color',
			[
				'label' => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} {{CURRENT_ITEM}}.raven-price-list-tag' => 'color: {{VALUE}};',
				],
			]
		);

		$repeater->add_control(
			'tag_background_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} {{CURRENT_ITEM}}.raven-price-list-tag' => 'background-color: {{VALUE}};',
				],
			]
		);

		$repeater->add_control(
			'tag_border_color',
			[
				'label' => esc_html__( 'Border Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} {{CURRENT_ITEM}}.raven-price-list-tag' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tag_types',
			[
				'label' => esc_html__( 'Tags', 'jupiterx-core' ),
				'type' => 'repeater',
				'fields' => $repeater->get_controls(),
				'default' => [
					[
						'tag_label' => esc_html__( 'V', 'jupiterx-core' ),
						'tag_name' => esc_html__( 'Vegetarian', 'jupiterx-core' ),
					],
					[
						'tag_label' => esc_html__( 'VG', 'jupiterx-core' ),
						'tag_name' => esc_html__( 'Vegan', 'jupiterx-core' ),
					],
					[
						'tag_label' => esc_html__( 'GF', 'jupiterx-core' ),
						'tag_name' => esc_html__( 'Gluten free', 'jupiterx-core' ),
					],
				],
				'title_field' => '{{{ tag_label }}} {{{ tag_name }}}',
			]
		);

		$this->add_control(
			'tags_position',
			[
				'label' => esc_html__( 'Tags Position', 'jupiterx-core' ),
				'type' => 'select',
				'options' => [
					'title' => esc_html__( 'After Title', 'jupiterx-core' ),
					'below' => esc_html__( 'Below Description', 'jupiterx-core' ),
				],
				'default' => 'title',
			]
		);

		$this->add_control(
			'show_legend',
			[
				'label' => esc_html__( 'Legend', 'jupiterx-core' ),
				'type' => 'switcher',
				'label_on' => esc_html__( 'Show', 'jupiterx-core' ),
				'label_off' => esc_html__( 'Hide', 'jupiterx-core' ),
				'description' => esc_html__( 'Lists every tag that has a name, under the list.', 'jupiterx-core' ),
				'separator' => 'before',
			]
		);

		$this->add_control(
			'legend_title',
			[
				'label' => esc_html__( 'Legend Title', 'jupiterx-core' ),
				'type' => 'text',
				'placeholder' => esc_html__( 'Dietary key:', 'jupiterx-core' ),
				'dynamic' => [
					'active' => true,
				],
				'condition' => [
					'show_legend' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_list() {
		$this->start_controls_section(
			'section_list',
			[
				'label' => esc_html__( 'List', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_control(
			'heading_title',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'type' => 'heading',
			]
		);

		$this->add_control(
			'title_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'global' => Utils::set_default_value( 'secondary' ),
				'selectors' => [
					'{{WRAPPER}} .raven-price-list .raven-price-list-item .raven-price-list-header' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'title_typography',
				'selector' => '{{WRAPPER}} .raven-price-list-title',
			]
		);

		$this->add_group_control(
			'text-stroke',
			[
				'name' => 'title_text_stroke',
				'selector' => '{{WRAPPER}} .raven-price-list-title',
			]
		);

		$this->add_control(
			'heading_price',
			[
				'label' => esc_html__( 'Price', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'price_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'global' => Utils::set_default_value( 'primary' ),
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-price' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'price_typography',
				'selector' => '{{WRAPPER}} .raven-price-list-price',
			]
		);

		$this->add_control(
			'heading_price_prefix',
			[
				'label' => esc_html__( 'Price Prefix', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'price_prefix_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-price-prefix' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'price_prefix_typography',
				'selector' => '{{WRAPPER}} .raven-price-list-price-prefix',
			]
		);

		$this->add_responsive_control(
			'price_prefix_spacing',
			[
				'label' => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'max' => 30,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-price-prefix' => 'margin-inline-end: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_meta',
			[
				'label' => esc_html__( 'Duration / Meta', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'meta_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-meta' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'meta_typography',
				'selector' => '{{WRAPPER}} .raven-price-list-meta',
			]
		);

		$this->add_responsive_control(
			'meta_spacing',
			[
				'label' => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'max' => 40,
					],
				],
				'description' => esc_html__( 'Space around the separator, between the price and the meta text (After Price), or below the meta line (Below Title).', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-meta-separator' => 'margin-inline: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-price-list-meta-separator--empty' => 'margin-inline: {{SIZE}}{{UNIT}} 0;',
					'{{WRAPPER}} .raven-price-list-meta-line' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_description',
			[
				'label' => esc_html__( 'Description', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'description_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'global' => Utils::set_default_value( 'text' ),
				'selectors' => [
					'{{WRAPPER}} .raven-price-list .raven-price-list-item p.raven-price-list-description' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'description_typography',
				'selector' => '{{WRAPPER}} .raven-price-list-description',
			]
		);

		$this->add_control(
			'heading_separator',
			[
				'label' => esc_html__( 'Separator', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'separator_style',
			[
				'label' => esc_html__( 'Style', 'jupiterx-core' ),
				'type' => 'select',
				'options' => [
					'solid' => esc_html__( 'Solid', 'jupiterx-core' ),
					'dotted' => esc_html__( 'Dotted', 'jupiterx-core' ),
					'dashed' => esc_html__( 'Dashed', 'jupiterx-core' ),
					'double' => esc_html__( 'Double', 'jupiterx-core' ),
					'none' => esc_html__( 'None', 'jupiterx-core' ),
				],
				'default' => 'dashed',
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-separator' => 'border-bottom-style: {{VALUE}}',
				],
				'frontend_available' => 'true',
			]
		);

		$this->add_control(
			'separator_weight',
			[
				'label' => esc_html__( 'Weight', 'jupiterx-core' ),
				'type' => 'slider',
				'default' => [
					'size' => 2,
				],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 10,
					],
				],
				'condition' => [
					'separator_style!' => 'none',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-separator' => 'border-bottom-width: {{SIZE}}{{UNIT}}',
				],
			]
		);

		$this->add_control(
			'separator_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'global' => Utils::set_default_value( 'text' ),
				'condition' => [
					'separator_style!' => 'none',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list .raven-price-list-item .raven-price-list-separator' => 'border-bottom-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'separator_spacing',
			[
				'label' => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'max' => 40,
					],
				],
				'condition' => [
					'separator_style!' => 'none',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-separator' => 'margin-left: {{SIZE}}{{UNIT}}; margin-right: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_image() {
		$this->start_controls_section(
			'section_image',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_group_control(
			'image-size',
			[
				'name' => 'image', // Actually its `image_size`.
				'default' => 'thumbnail',
			]
		);

		$this->add_responsive_control(
			'image_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'image_spacing',
			[
				'label' => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'max' => 50,
					],
				],
				'selectors' => [
					'body.rtl {{WRAPPER}} .raven-price-list-image' => 'padding-left: calc({{SIZE}}{{UNIT}}/2);',
					'body.rtl {{WRAPPER}} .raven-price-list-image + .raven-price-list-text' => 'padding-right: calc({{SIZE}}{{UNIT}}/2);',
					'body:not(.rtl) {{WRAPPER}} .raven-price-list-image' => 'padding-right: calc({{SIZE}}{{UNIT}}/2);',
					'body:not(.rtl) {{WRAPPER}} .raven-price-list-image + .raven-price-list-text' => 'padding-left: calc({{SIZE}}{{UNIT}}/2);',
				],
				'default' => [
					'size' => 20,
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_item() {
		$this->start_controls_section(
			'section_item',
			[
				'label' => esc_html__( 'Item', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_responsive_control(
			'item_rows_gap',
			[
				'label' => esc_html__( 'Rows Gap', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'max' => 50,
					],
					'em' => [
						'max' => 5,
						'step' => 0.1,
					],
				],
				'size_units' => [ 'px', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list li:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
				'default' => [
					'size' => 20,
				],
			]
		);

		$this->add_control(
			'items_vertical_align',
			[
				'label' => esc_html__( 'Vertical Align', 'jupiterx-core' ),
				'type' => 'choose',
				'options' => [
					'top' => [
						'title' => esc_html__( 'Top', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-top',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-middle',
					],
					'bottom' => [
						'title' => esc_html__( 'Bottom', 'jupiterx-core' ),
						'icon' => 'eicon-v-align-bottom',
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-item' => 'align-items: {{VALUE}};',
				],
				'selectors_dictionary' => [
					'top' => 'flex-start',
					'bottom' => 'flex-end',
				],
				'default' => 'top',
			]
		);

		$this->end_controls_section();
	}

	private function render_image( $item, $instance ) {
		$image_id   = $item['item_image']['id'];
		$image_size = $instance['image_size'];

		// WPML compatibility.
		$image_id = apply_filters( 'wpml_object_id', $image_id, 'attachment', true );

		if ( 'custom' === $image_size ) {
			$image_src = Group_Control_Image_Size::get_attachment_image_src( $image_id, 'image', $instance );
		} else {
			$image_src = wp_get_attachment_image_src( $image_id, $image_size );
			$image_src = $image_src[0];
		}

		return sprintf( '<img src="%s" alt="%s" />', esc_url( $image_src ), esc_attr( $item['item_title'] ) );
	}

	private function render_item_header( $item ) {
		$url     = $item['item_link']['url'];
		$item_id = $item['_id'];

		if ( $url ) {
			$unique_link_id = 'item-link-' . $item_id;

			$this->add_render_attribute( $unique_link_id, 'class', 'raven-price-list-item' );
			$this->add_link_attributes( $unique_link_id, $item['item_link'] );

			return '<li><a ' . $this->get_render_attribute_string( $unique_link_id ) . '>';
		}

		return '<li class="raven-price-list-item">';
	}

	private function render_item_footer( $item ) {
		if ( $item['item_link']['url'] ) {
			return '</a></li>';
		}
		return '</li>';
	}

	private function register_section_tags_style() {
		$this->start_controls_section(
			'section_tags_style',
			[
				'label' => esc_html__( 'Tags', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'tags_typography',
				'selector' => '{{WRAPPER}} .raven-price-list-tag',
			]
		);

		$this->add_control(
			'tags_color',
			[
				'label' => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type' => 'color',
				'description' => esc_html__( 'Used by tags that have no colors of their own.', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-tag' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tags_background_color',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-tag' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'border',
			[
				'name' => 'tags_border',
				'selector' => '{{WRAPPER}} .raven-price-list-tag',
			]
		);

		$this->add_responsive_control(
			'tags_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-tag' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'tags_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-tag' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'tags_gap',
			[
				'label' => esc_html__( 'Space Between', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'max' => 30,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-tags' => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-price-list-legend-item .raven-price-list-tag' => 'margin-inline-end: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'tags_spacing',
			[
				'label' => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'max' => 40,
					],
				],
				'description' => esc_html__( 'Space after the title (After Title) or above the tags (Below Description).', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-header .raven-price-list-tags' => 'margin-inline-start: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-price-list-text > .raven-price-list-tags' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_section_legend_style() {
		$this->start_controls_section(
			'section_legend_style',
			[
				'label' => esc_html__( 'Legend', 'jupiterx-core' ),
				'tab' => 'style',
				'condition' => [
					'show_legend' => 'yes',
				],
			]
		);

		$this->add_control(
			'legend_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-legend' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'legend_typography',
				'selector' => '{{WRAPPER}} .raven-price-list-legend',
			]
		);

		$this->add_responsive_control(
			'legend_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => 'choose',
				'options' => [
					'flex-start' => [
						'title' => esc_html__( 'Left', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-center',
					],
					'flex-end' => [
						'title' => esc_html__( 'Right', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-right',
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-legend' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'legend_spacing',
			[
				'label' => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'max' => 80,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-legend' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'legend_gap',
			[
				'label' => esc_html__( 'Space Between', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'max' => 60,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-price-list-legend' => 'column-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Index the Tags repeater by lower-case label.
	 *
	 * @param array $settings Widget settings.
	 * @return array
	 */
	private function get_tag_types( $settings ) {
		$types = [];

		if ( empty( $settings['tag_types'] ) || ! is_array( $settings['tag_types'] ) ) {
			return $types;
		}

		foreach ( $settings['tag_types'] as $type ) {
			$label = isset( $type['tag_label'] ) ? trim( $type['tag_label'] ) : '';

			if ( '' === $label ) {
				continue;
			}

			$key = strtolower( $label );

			if ( ! isset( $types[ $key ] ) ) {
				$types[ $key ] = $type;
			}
		}

		return $types;
	}

	private function render_tag( $label, $type = null, $in_legend = false ) {
		$class = 'raven-price-list-tag';
		$title = '';
		$style = '';

		if ( $type ) {
			$label = $type['tag_label'];
			$title = isset( $type['tag_name'] ) ? $type['tag_name'] : '';

			if ( ! empty( $type['_id'] ) ) {
				$class .= ' elementor-repeater-item-' . $type['_id'];
			} else {
				$style = $this->get_tag_inline_style( $type );
			}
		}

		// The name is read out instead of the short label; the tooltip sits on the hidden label so it is not
		// read a second time. The legend already prints the name beside the tag.
		$text = esc_html( $label );

		if ( $title && ! $in_legend ) {
			$text = '<span aria-hidden="true" title="' . esc_attr( $title ) . '">' . $text . '</span><span class="elementor-screen-only">' . esc_html( $title ) . '</span>';
		}

		return sprintf(
			'<span class="%1$s"%2$s>%3$s</span>',
			esc_attr( $class ),
			$style ? ' style="' . esc_attr( $style ) . '"' : '',
			$text
		);
	}

	/**
	 * Colours of a tag type that has no repeater _id (e.g. written by the template converter), whose
	 * Elementor CSS can't target it.
	 *
	 * @param array $type Tag type.
	 * @return string
	 */
	private function get_tag_inline_style( $type ) {
		$rules = [
			'color' => 'tag_text_color',
			'background-color' => 'tag_background_color',
			'border-color' => 'tag_border_color',
		];
		$style = '';

		foreach ( $rules as $property => $key ) {
			$color = $this->get_tag_color( $type, $key );

			if ( '' !== $color ) {
				$style .= $property . ':' . $color . ';';
			}
		}

		return $style;
	}

	/**
	 * A tag type's colour as CSS: a global colour (as var()), or a hex, rgb(a) or hsl(a) value.
	 *
	 * @param array  $type Tag type.
	 * @param string $key  Setting name.
	 * @return string Empty when unset or not a colour.
	 */
	private function get_tag_color( $type, $key ) {
		if ( ! empty( $type['__globals__'][ $key ] ) && preg_match( '/[?&]id=([a-z0-9_-]+)/i', $type['__globals__'][ $key ], $global ) ) {
			return 'var(--e-global-color-' . $global[1] . ')';
		}

		$color = isset( $type[ $key ] ) ? trim( (string) $type[ $key ] ) : '';

		if ( preg_match( '/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color ) || preg_match( '/^(rgb|hsl)a?\([0-9.,%\s\/deg]+\)$/i', $color ) ) {
			return $color;
		}

		return '';
	}

	private function render_item_tags( $item, $tag_types ) {
		if ( empty( $item['item_tags'] ) ) {
			return '';
		}

		$tags = array_filter( array_map( 'trim', explode( ',', $item['item_tags'] ) ), 'strlen' );

		if ( empty( $tags ) ) {
			return '';
		}

		$html = '';

		foreach ( $tags as $tag ) {
			$key   = strtolower( $tag );
			$html .= $this->render_tag( $tag, isset( $tag_types[ $key ] ) ? $tag_types[ $key ] : null );
		}

		return '<span class="raven-price-list-tags">' . $html . '</span>';
	}

	private function render_legend( $settings, $tag_types ) {
		if ( empty( $settings['show_legend'] ) || 'yes' !== $settings['show_legend'] ) {
			return '';
		}

		$entries = '';

		foreach ( $tag_types as $type ) {
			if ( empty( $type['tag_name'] ) ) {
				continue;
			}

			$entries .= sprintf(
				'<span class="raven-price-list-legend-item">%1$s<span class="raven-price-list-legend-name">%2$s</span></span>',
				$this->render_tag( $type['tag_label'], $type, true ),
				esc_html( $type['tag_name'] )
			);
		}

		if ( empty( $entries ) && empty( $settings['legend_title'] ) ) {
			return '';
		}

		$title = '';

		if ( ! empty( $settings['legend_title'] ) ) {
			$title = '<span class="raven-price-list-legend-title">' . wp_kses_post( $settings['legend_title'] ) . '</span>';
		}

		return '<div class="raven-price-list-legend">' . $title . $entries . '</div>';
	}

	private function render_meta( $item, $settings ) {
		// Always print the separator, even empty, so the Spacing control keeps the meta text apart from the price.
		$text      = isset( $settings['meta_separator'] ) ? trim( (string) $settings['meta_separator'] ) : '';
		$space     = '<span class="raven-price-list-space"> </span>';
		$separator = '<span class="raven-price-list-meta-separator">' . $space . esc_html( $text ) . $space . '</span>';

		if ( '' === $text ) {
			$separator = '<span class="raven-price-list-meta-separator raven-price-list-meta-separator--empty">' . $space . '</span>';
		}

		// A short meta ("15 min") stays on one line; longer text wraps.
		$meta = wp_kses_post( $item['item_meta'] );

		if ( mb_strlen( wp_strip_all_tags( $meta ) ) <= 12 ) {
			$meta = '<span class="raven-price-list-meta-text">' . $meta . '</span>';
		}

		return '<span class="raven-price-list-meta">' . $separator . $meta . '</span>';
	}

	private function render_price( $item, $settings, $context ) {
		$prefix = '';
		$meta   = '';

		$amount = wp_kses_post( $item['item_price'] );

		// The prefix stays on the price's line.
		if ( ! empty( $item['item_price_prefix'] ) ) {
			$prefix = '<span class="raven-price-list-price-prefix">' . wp_kses_post( $item['item_price_prefix'] ) . '</span><span class="raven-price-list-space"> </span>';
			// dir="auto" gives the group the direction of its own text, so the prefix's end margin always faces
			// the amount (an English prefix on an RTL page included).
			$amount = '<span class="raven-price-list-price-main" dir="auto">' . $prefix . $amount . '</span>';
		}

		if ( ! empty( $item['item_meta'] ) && ! $context['meta_below'] ) {
			$meta = $this->render_meta( $item, $settings );
		}

		return '<span class="raven-price-list-price">' . $amount . $meta . '</span>';
	}

	private function render_item_heading( $item, $title_key, $tags, $settings, $context ) {
		if ( empty( $item['item_title'] ) && empty( $item['item_price'] ) ) {
			return;
		}

		echo '<div class="raven-price-list-header">';

		if ( ! empty( $item['item_title'] ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor attribute string is safe.
			echo '<span ' . $this->get_render_attribute_string( $title_key ) . '>' . wp_kses_post( $item['item_title'] ) . '</span>';
		}

		if ( $tags && ! $context['tags_below'] ) {
			echo $tags; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_tag().
		}

		if ( isset( $settings['separator_style'] ) && 'none' !== $settings['separator_style'] ) {
			echo '<span class="raven-price-list-separator"></span>';
		}

		if ( ! empty( $item['item_price'] ) ) {
			echo $this->render_price( $item, $settings, $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_price().
		}

		echo '</div>';
	}

	private function render_item( $item, $index, $settings, $context ) {
		$title_key       = $this->get_repeater_setting_key( 'item_title', 'list_items', $index );
		$description_key = $this->get_repeater_setting_key( 'item_description', 'list_items', $index );
		$tags            = $this->render_item_tags( $item, $context['tag_types'] );

		$this->add_inline_editing_attributes( $title_key );
		$this->add_inline_editing_attributes( $description_key );
		$this->add_render_attribute( $title_key, 'class', 'raven-price-list-title' );
		$this->add_render_attribute( $description_key, 'class', 'raven-price-list-description' );

		echo $this->render_item_header( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from Elementor skin.

		if ( ! empty( $item['item_image']['url'] ) ) {
			echo '<div class="raven-price-list-image">' . $this->render_image( $item, $settings ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '<div class="raven-price-list-text">';

		$this->render_item_heading( $item, $title_key, $tags, $settings, $context );

		if ( ! empty( $item['item_meta'] ) && ( $context['meta_below'] || empty( $item['item_price'] ) ) ) {
			echo '<div class="raven-price-list-meta-line"><span class="raven-price-list-meta">' . wp_kses_post( $item['item_meta'] ) . '</span></div>';
		}

		if ( ! empty( $item['item_description'] ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor attribute string is safe.
			echo '<p ' . $this->get_render_attribute_string( $description_key ) . '>' . wp_kses_post( $item['item_description'] ) . '</p>';
		}

		$has_heading = ! empty( $item['item_title'] ) || ! empty( $item['item_price'] );

		if ( $tags && ( $context['tags_below'] || ! $has_heading ) ) {
			echo $tags; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_tag().
		}

		echo '</div>';
		echo $this->render_item_footer( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$context  = [
			'tag_types' => $this->get_tag_types( $settings ),
			'tags_below' => isset( $settings['tags_position'] ) && 'below' === $settings['tags_position'],
			'meta_below' => isset( $settings['meta_position'] ) && 'below' === $settings['meta_position'],
		];

		echo '<ul class="raven-price-list">';

		foreach ( $settings['list_items'] as $index => $item ) {
			if ( empty( $item['item_title'] ) && empty( $item['item_price'] ) && empty( $item['item_description'] ) ) {
				continue;
			}

			$this->render_item( $item, $index, $settings, $context );
		}

		echo '</ul>';
		echo $this->render_legend( $settings, $context['tag_types'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_legend().
	}
}
