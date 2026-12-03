<?php
namespace JupiterX_Core\Raven\Modules\Logo_Grid\Widgets;

use Elementor\Group_Control_Image_Size;
use Elementor\Repeater;
use Elementor\Utils as Elementor_Utils;
use JupiterX_Core\Raven\Base\Base_Widget;

defined( 'ABSPATH' ) || die();

/**
 * Static logo wall: a responsive grid of client or partner logos.
 *
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 */
class Logo_Grid extends Base_Widget {

	public function get_name() {
		return 'raven-logo-grid';
	}

	public function get_title() {
		return esc_html__( 'Logo Grid', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-logo-grid';
	}

	public function get_keywords() {
		return [ 'logo', 'grid', 'clients', 'partners', 'brands', 'sponsors' ];
	}

	protected function register_controls() {
		$this->register_section_logos();
		$this->register_section_grid_style();
		$this->register_section_logo_style();
	}

	private function register_section_logos() {
		$this->start_controls_section(
			'section_logos',
			[
				'label' => esc_html__( 'Logos', 'jupiterx-core' ),
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'logo_image',
			[
				'label' => esc_html__( 'Logo', 'jupiterx-core' ),
				'type' => 'media',
				'default' => [
					'url' => Elementor_Utils::get_placeholder_image_src(),
				],
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'logo_name',
			[
				'label' => esc_html__( 'Name', 'jupiterx-core' ),
				'type' => 'text',
				'description' => esc_html__( 'Used as the image alt text and the link label.', 'jupiterx-core' ),
				'dynamic' => [
					'active' => true,
				],
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'logo_link',
			[
				'label' => esc_html__( 'Link', 'jupiterx-core' ),
				'type' => 'url',
				'dynamic' => [
					'active' => true,
				],
				'label_block' => true,
			]
		);

		$default_logo = [
			'logo_image' => [
				'url' => Elementor_Utils::get_placeholder_image_src(),
			],
		];

		$this->add_control(
			'logos',
			[
				'label' => esc_html__( 'Logos', 'jupiterx-core' ),
				'type' => 'repeater',
				'fields' => $repeater->get_controls(),
				'default' => array_fill( 0, 8, $default_logo ),
				'title_field' => '{{{ logo_name || "' . esc_html__( 'Logo', 'jupiterx-core' ) . '" }}}',
			]
		);

		$this->add_group_control(
			'image-size',
			[
				'name' => 'thumbnail',
				'default' => 'full',
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label' => esc_html__( 'Columns', 'jupiterx-core' ),
				'type' => 'select',
				'options' => [
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
					'7' => '7',
					'8' => '8',
				],
				'default' => '4',
				'tablet_default' => '3',
				'mobile_default' => '2',
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-items' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				],
			]
		);

		$this->add_control(
			'cell_borders',
			[
				'label' => esc_html__( 'Cell Borders', 'jupiterx-core' ),
				'type' => 'select',
				'options' => [
					'none' => esc_html__( 'None', 'jupiterx-core' ),
					'inner' => esc_html__( 'Inner Lines', 'jupiterx-core' ),
					'all' => esc_html__( 'All Lines', 'jupiterx-core' ),
				],
				'default' => 'none',
				'description' => esc_html__( 'Neighbouring cells share one line. Inner Lines leaves out the outer frame.', 'jupiterx-core' ),
				'prefix_class' => 'raven-logo-grid-borders-',
			]
		);

		$this->end_controls_section();
	}

	private function register_section_grid_style() {
		$this->start_controls_section(
			'section_grid_style',
			[
				'label' => esc_html__( 'Grid', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_responsive_control(
			'column_gap',
			[
				'label' => esc_html__( 'Columns Gap', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px', 'em' ],
				'range' => [
					'px' => [
						'max' => 100,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 24,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-items' => 'column-gap: {{SIZE}}{{UNIT}};',
				],
				'condition' => [
					'cell_borders' => 'none',
				],
			]
		);

		$this->add_responsive_control(
			'row_gap',
			[
				'label' => esc_html__( 'Rows Gap', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px', 'em' ],
				'range' => [
					'px' => [
						'max' => 100,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 24,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-items' => 'row-gap: {{SIZE}}{{UNIT}};',
				],
				'condition' => [
					'cell_borders' => 'none',
				],
			]
		);

		$this->add_control(
			'border_width',
			[
				'label' => esc_html__( 'Border Width', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 10,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 1,
				],
				'selectors' => [
					'{{WRAPPER}}' => '--raven-logo-grid-border-width: {{SIZE}}{{UNIT}};',
				],
				'condition' => [
					'cell_borders!' => 'none',
				],
			]
		);

		$this->add_control(
			'border_color',
			[
				'label' => esc_html__( 'Border Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}}' => '--raven-logo-grid-border-color: {{VALUE}};',
				],
				'condition' => [
					'cell_borders!' => 'none',
				],
			]
		);

		$this->add_responsive_control(
			'cell_height',
			[
				'label' => esc_html__( 'Cell Height', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px', 'em', 'vh' ],
				'range' => [
					'px' => [
						'max' => 400,
					],
				],
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-item' => 'min-height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'cell_padding',
			[
				'label' => esc_html__( 'Cell Padding', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'cell_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => 'choose',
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
					'{{WRAPPER}} .raven-logo-grid-item, {{WRAPPER}} .raven-logo-grid-image' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_cell' );

		$this->start_controls_tab(
			'tab_cell_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'cell_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-item' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'cell_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => [
					'cell_borders' => 'none',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_cell_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'cell_background_hover',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-item:hover, {{WRAPPER}} .raven-logo-grid-item:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function register_section_logo_style() {
		$this->start_controls_section(
			'section_logo_style',
			[
				'label' => esc_html__( 'Logo', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_responsive_control(
			'logo_max_height',
			[
				'label' => esc_html__( 'Max Height', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px', 'em', 'vh' ],
				'range' => [
					'px' => [
						'min' => 10,
						'max' => 300,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 60,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-image img' => 'max-height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-logo-grid-image img[src*=".svg"]' => 'height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'logo_max_width',
			[
				'label' => esc_html__( 'Max Width', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ '%', 'px' ],
				'range' => [
					'%' => [
						'min' => 10,
						'max' => 100,
					],
					'px' => [
						'min' => 10,
						'max' => 400,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-image img' => 'max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'logo_transition',
			[
				'label' => esc_html__( 'Transition Duration', 'jupiterx-core' ) . ' (s)',
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 2,
						'step' => 0.1,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-image img, {{WRAPPER}} .raven-logo-grid-item' => 'transition-duration: {{SIZE}}s;',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_logo' );

		$this->start_controls_tab(
			'tab_logo_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'logo_grayscale',
			[
				'label' => esc_html__( 'Grayscale', 'jupiterx-core' ),
				'type' => 'switcher',
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-image img' => 'filter: grayscale(100%);',
				],
			]
		);

		$this->add_control(
			'logo_opacity',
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
					'{{WRAPPER}} .raven-logo-grid-image img' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_logo_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'logo_color_on_hover',
			[
				'label' => esc_html__( 'Full Color', 'jupiterx-core' ),
				'type' => 'switcher',
				'default' => 'yes',
				'description' => esc_html__( 'Turns grayscale logos back to color on hover.', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-item:hover .raven-logo-grid-image img, {{WRAPPER}} .raven-logo-grid-item:focus-visible .raven-logo-grid-image img' => 'filter: grayscale(0%);',
				],
				'condition' => [
					'logo_grayscale' => 'yes',
				],
			]
		);

		$this->add_control(
			'logo_opacity_hover',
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
					'{{WRAPPER}} .raven-logo-grid-item:hover .raven-logo-grid-image img, {{WRAPPER}} .raven-logo-grid-item:focus-visible .raven-logo-grid-image img' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->add_control(
			'logo_scale_hover',
			[
				'label' => esc_html__( 'Scale', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 0.8,
						'max' => 1.3,
						'step' => 0.01,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-logo-grid-item:hover .raven-logo-grid-image img, {{WRAPPER}} .raven-logo-grid-item:focus-visible .raven-logo-grid-image img' => 'transform: scale({{SIZE}});',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function get_logo_alt( $logo ) {
		$name = isset( $logo['logo_name'] ) ? trim( (string) $logo['logo_name'] ) : '';

		if ( '' !== $name ) {
			return $name;
		}

		if ( empty( $logo['logo_image']['id'] ) ) {
			return '';
		}

		return trim( wp_strip_all_tags( get_post_meta( $logo['logo_image']['id'], '_wp_attachment_image_alt', true ) ) );
	}

	/**
	 * Accessible name of a linked logo: its name or alt text, then the image title, then the link's host,
	 * then a readable image file name (not a hash), then the link itself.
	 *
	 * @param array $logo Repeater item.
	 * @return string
	 */
	private function get_link_label( $logo ) {
		$label = $this->get_logo_alt( $logo );

		if ( '' === $label && ! empty( $logo['logo_image']['id'] ) ) {
			$label = trim( wp_strip_all_tags( get_the_title( $logo['logo_image']['id'] ) ) );
		}

		if ( '' === $label ) {
			$label = (string) wp_parse_url( $logo['logo_link']['url'], PHP_URL_HOST );
		}

		if ( '' === $label && ! empty( $logo['logo_image']['url'] ) ) {
			$file = pathinfo( (string) wp_parse_url( $logo['logo_image']['url'], PHP_URL_PATH ), PATHINFO_FILENAME );

			// Hashed CDN names ("a8f3c9e1d2b4") say nothing.
			if ( ! preg_match( '/^[a-f0-9]{8,}$|^[0-9_-]+$/i', $file ) ) {
				$label = trim( str_replace( [ '-', '_' ], ' ', $file ) );
			}
		}

		if ( '' === $label ) {
			$label = trim( $logo['logo_link']['url'] );
		}

		return (string) $label;
	}

	private function render_logo_image( $logo, $settings ) {
		$alt       = $this->get_logo_alt( $logo );
		$image_url = '';
		$size      = isset( $settings['thumbnail_size'] ) ? $settings['thumbnail_size'] : 'full';

		if ( ! empty( $logo['logo_image']['id'] ) ) {
			// WPML compatibility.
			$image_id = apply_filters( 'wpml_object_id', $logo['logo_image']['id'], 'attachment', true );

			// The attachment was deleted: skip the cell rather than print a broken image.
			if ( ! get_post( $image_id ) ) {
				return '';
			}

			// A registered size gets WordPress' own markup: width, height, srcset and its lazy-loading rules.
			if ( 'custom' !== $size ) {
				$html = wp_get_attachment_image( $image_id, $size, false, [ 'alt' => $alt ] );

				if ( $html ) {
					return $html;
				}
			}

			$image_url = Group_Control_Image_Size::get_attachment_image_src( $image_id, 'thumbnail', $settings );
		}

		if ( empty( $image_url ) ) {
			$image_url = $logo['logo_image']['url'];
		}

		return sprintf(
			'<img src="%1$s" alt="%2$s" />',
			esc_url( $image_url ),
			esc_attr( $alt )
		);
	}

	private function render_logo( $logo, $settings ) {
		if ( empty( $logo['logo_image']['url'] ) ) {
			return;
		}

		$image = $this->render_logo_image( $logo, $settings );

		if ( '' === $image ) {
			return;
		}

		$logo_id  = ! empty( $logo['_id'] ) ? $logo['_id'] : '';
		$item_key = 'logo-' . ( $logo_id ? $logo_id : uniqid() );

		$this->add_render_attribute( $item_key, 'class', 'raven-logo-grid-item' );

		if ( $logo_id ) {
			$this->add_render_attribute( $item_key, 'class', 'elementor-repeater-item-' . $logo_id );
		}

		$tag = 'div';

		if ( ! empty( $logo['logo_link']['url'] ) ) {
			$tag = 'a';
			$this->add_link_attributes( $item_key, $logo['logo_link'] );

			$link_label = $this->get_link_label( $logo );

			if ( '' !== $link_label ) {
				$this->add_render_attribute( $item_key, 'aria-label', $link_label );
			}
		}

		printf(
			'<%1$s %2$s><span class="raven-logo-grid-image">%3$s</span></%1$s>',
			tag_escape( $tag ),
			$this->get_render_attribute_string( $item_key ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor attribute string is safe.
			$image // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_logo_image().
		);
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		if ( empty( $settings['logos'] ) ) {
			return;
		}

		echo '<div class="raven-logo-grid"><div class="raven-logo-grid-items">';

		foreach ( $settings['logos'] as $logo ) {
			$this->render_logo( $logo, $settings );
		}

		echo '</div></div>';
	}
}
