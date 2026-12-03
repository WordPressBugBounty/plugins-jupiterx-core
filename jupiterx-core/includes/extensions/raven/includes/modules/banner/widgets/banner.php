<?php

namespace JupiterX_Core\Raven\Modules\Banner\Widgets;

use JupiterX_Core\Raven\Base\Base_Widget;
use Elementor\Control_Media;
use Elementor\Group_Control_Image_Size;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Utils;

defined( 'ABSPATH' ) || die();

/**
 * Banner: an image with a title, a description, an overlay and a choice of
 * hover effects. The image ratio sets the banner height unless Height is set.
 */
class Banner extends Base_Widget {

	/**
	 * Hover effects and the decoration parts each one draws.
	 *
	 * Every entry maps a part selector (relative to the banner) to the CSS
	 * property the "Decoration Color" controls set on it.
	 *
	 * @var array
	 */
	const EFFECT_DECORATIONS = [
		'none'   => [],
		'lily'   => [],
		'sadie'  => [],
		'layla'  => [
			'.raven-banner__content::before' => 'border-color',
			'.raven-banner__content::after'  => 'border-color',
		],
		'oscar'  => [
			'.raven-banner__content::before' => 'border-color',
		],
		'marley' => [
			'.raven-banner__title::after' => 'background-color',
		],
		'ruby'   => [
			'.raven-banner__text' => 'border-color',
		],
		'roxy'   => [
			'.raven-banner__content::before' => 'border-color',
		],
		'bubba'  => [
			'.raven-banner__content::before' => 'border-color',
			'.raven-banner__content::after'  => 'border-color',
		],
		'romeo'  => [
			'.raven-banner__content::before' => 'background-color',
			'.raven-banner__content::after'  => 'background-color',
		],
		'sarah'  => [
			'.raven-banner__title::after' => 'background-color',
		],
		'chico'  => [
			'.raven-banner__content::before' => 'border-color',
		],
	];

	public function get_name() {
		return 'raven-banner';
	}

	public function get_title() {
		return esc_html__( 'Banner', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-banner';
	}

	public function get_keywords() {
		return [ 'raven', 'jupiter', 'jupiterx', 'banner', 'image', 'hover', 'overlay' ];
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_settings_controls();
		$this->register_general_style_controls();
		$this->register_title_style_controls();
		$this->register_description_style_controls();
	}

	/**
	 * Content section: image, title, description and link.
	 *
	 * @access private
	 */
	private function register_content_controls() {
		$this->start_controls_section(
			'section_content',
			[
				'label' => esc_html__( 'Content', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'image',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'type' => 'media',
				'dynamic' => [
					'active' => true,
				],
				'default' => [
					'url' => Utils::get_placeholder_image_src(),
				],
			]
		);

		$this->add_group_control(
			'image-size',
			[
				'name' => 'image',
				'default' => 'full',
				'separator' => 'none',
			]
		);

		$this->add_control(
			'title',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'type' => 'text',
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
				'type' => 'select',
				'default' => 'h5',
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
			'description',
			[
				'label' => esc_html__( 'Description', 'jupiterx-core' ),
				'type' => 'textarea',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$this->add_control(
			'link',
			[
				'label' => esc_html__( 'Link', 'jupiterx-core' ),
				'type' => 'url',
				'placeholder' => esc_html__( 'https://your-link.com', 'jupiterx-core' ),
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Settings section: hover effect.
	 *
	 * @access private
	 */
	private function register_settings_controls() {
		$this->start_controls_section(
			'section_settings',
			[
				'label' => esc_html__( 'Settings', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'hover_effect',
			[
				'label' => esc_html__( 'Hover Effect', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'lily',
				'options' => [
					'none' => esc_html__( 'None', 'jupiterx-core' ),
					'lily' => esc_html__( 'Lily', 'jupiterx-core' ),
					'sadie' => esc_html__( 'Sadie', 'jupiterx-core' ),
					'layla' => esc_html__( 'Layla', 'jupiterx-core' ),
					'oscar' => esc_html__( 'Oscar', 'jupiterx-core' ),
					'marley' => esc_html__( 'Marley', 'jupiterx-core' ),
					'ruby' => esc_html__( 'Ruby', 'jupiterx-core' ),
					'roxy' => esc_html__( 'Roxy', 'jupiterx-core' ),
					'bubba' => esc_html__( 'Bubba', 'jupiterx-core' ),
					'romeo' => esc_html__( 'Romeo', 'jupiterx-core' ),
					'sarah' => esc_html__( 'Sarah', 'jupiterx-core' ),
					'chico' => esc_html__( 'Chico', 'jupiterx-core' ),
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style > General: border, radius, shadow and overlay.
	 *
	 * @access private
	 */
	private function register_general_style_controls() {
		$this->start_controls_section(
			'section_style_general',
			[
				'label' => esc_html__( 'General', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_responsive_control(
			'banner_width',
			[
				'label' => esc_html__( 'Width', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 2000,
					],
					'%' => [
						'min' => 0,
						'max' => 100,
					],
					'vw' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-banner' => 'width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'banner_height',
			[
				'label' => esc_html__( 'Height', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px', 'em', 'rem', 'vh', 'custom' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 1000,
					],
					'vh' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'description' => esc_html__( 'Empty: the image ratio sets the height.', 'jupiterx-core' ),
				'selectors' => [
					'{{WRAPPER}} .raven-banner' => 'height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .raven-banner__img' => 'height: 100%;',
				],
			]
		);

		$this->add_responsive_control(
			'image_object_fit',
			[
				'label' => esc_html__( 'Object Fit', 'jupiterx-core' ),
				'type' => 'select',
				'description' => esc_html__( 'How the image fills a banner with a set height.', 'jupiterx-core' ),
				'options' => [
					'' => esc_html__( 'Default', 'jupiterx-core' ),
					'cover' => esc_html__( 'Cover', 'jupiterx-core' ),
					'contain' => esc_html__( 'Contain', 'jupiterx-core' ),
					'fill' => esc_html__( 'Fill', 'jupiterx-core' ),
				],
				'selectors' => [
					'{{WRAPPER}} .raven-banner__img' => 'object-fit: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'image_object_position',
			[
				'label' => esc_html__( 'Object Position', 'jupiterx-core' ),
				'type' => 'select',
				'options' => [
					'' => esc_html__( 'Default', 'jupiterx-core' ),
					'center center' => esc_html__( 'Center Center', 'jupiterx-core' ),
					'center left' => esc_html__( 'Center Left', 'jupiterx-core' ),
					'center right' => esc_html__( 'Center Right', 'jupiterx-core' ),
					'top center' => esc_html__( 'Top Center', 'jupiterx-core' ),
					'top left' => esc_html__( 'Top Left', 'jupiterx-core' ),
					'top right' => esc_html__( 'Top Right', 'jupiterx-core' ),
					'bottom center' => esc_html__( 'Bottom Center', 'jupiterx-core' ),
					'bottom left' => esc_html__( 'Bottom Left', 'jupiterx-core' ),
					'bottom right' => esc_html__( 'Bottom Right', 'jupiterx-core' ),
				],
				'selectors' => [
					'{{WRAPPER}} .raven-banner__img' => 'object-position: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'banner_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => 'choose',
				'description' => esc_html__( 'Places a banner narrower than its column.', 'jupiterx-core' ),
				'options' => $this->get_align_options(),
				'selectors_dictionary' => [
					'left' => 'margin-left: 0; margin-right: auto;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right' => 'margin-left: auto; margin-right: 0;',
				],
				// "figure" outweighs Elementor's figure { margin: 0 } reset for widgets.
				'selectors' => [
					'{{WRAPPER}} figure.raven-banner' => '{{VALUE}}',
				],
			]
		);

		$this->add_group_control(
			'border',
			[
				'name' => 'border',
				'selector' => '{{WRAPPER}} .raven-banner',
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-banner' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			'box-shadow',
			[
				'name' => 'box_shadow',
				'selector' => '{{WRAPPER}} .raven-banner',
			]
		);

		// One color for the lines and frames, in every state. The ID is the former Hover
		// tab's, so saved and converted values keep working.
		$this->add_control(
			'decoration_color_hover',
			[
				'label' => esc_html__( 'Decoration Color', 'jupiterx-core' ),
				'description' => esc_html__( 'Lines and frames drawn by the hover effect.', 'jupiterx-core' ),
				'type' => 'color',
				'separator' => 'before',
				'selectors' => $this->get_decoration_selectors( 'all' ),
			]
		);

		// Former Normal tab color (also JetElements' normal "Additional Elements Color" from the
		// converter). As before, it colors every state, and Decoration Color wins on hover. No
		// condition: a value from a Global color is empty here, and a hidden control prints no CSS.
		$this->add_control(
			'decoration_color',
			[
				'label' => esc_html__( 'Decoration Color Before Hover', 'jupiterx-core' ),
				'description' => esc_html__( 'Optional. Used before hover, and on hover too when Decoration Color is empty.', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => $this->get_decoration_selectors( 'normal' ),
			]
		);

		$this->add_control(
			'overlay_heading',
			[
				'label' => esc_html__( 'Overlay', 'jupiterx-core' ),
				'type' => 'heading',
				'separator' => 'before',
			]
		);

		$this->start_controls_tabs( 'overlay_tabs' );

		$this->start_controls_tab(
			'overlay_tab_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_group_control(
			'background',
			[
				'name' => 'overlay_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'fields_options' => $this->get_overlay_type_label(),
				'selector' => '{{WRAPPER}} .raven-banner__overlay',
			]
		);

		$this->add_control(
			'overlay_opacity',
			[
				'label' => esc_html__( 'Opacity', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 1,
						'step' => 0.01,
					],
				],
				'placeholder' => '0',
				'selectors' => [
					'{{WRAPPER}} .raven-banner__overlay' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'overlay_tab_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_group_control(
			'background',
			[
				'name' => 'overlay_background_hover',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'fields_options' => $this->get_overlay_type_label(),
				'selector' => '{{WRAPPER}} .raven-banner:hover .raven-banner__overlay, {{WRAPPER}} .raven-banner:focus-within .raven-banner__overlay',
			]
		);

		$this->add_control(
			'overlay_opacity_hover',
			[
				'label' => esc_html__( 'Opacity', 'jupiterx-core' ),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 1,
						'step' => 0.01,
					],
				],
				// A real default: the normal Opacity prints a stronger selector than the stylesheet's hover rule.
				'default' => [
					'unit' => 'px',
					'size' => 0.4,
				],
				'selectors' => [
					'{{WRAPPER}} .raven-banner:hover .raven-banner__overlay, {{WRAPPER}} .raven-banner:focus-within .raven-banner__overlay' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style > Title.
	 *
	 * @access private
	 */
	private function register_title_style_controls() {
		$this->start_controls_section(
			'section_style_title',
			[
				'label' => esc_html__( 'Title', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_responsive_control(
			'title_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => 'choose',
				'options' => $this->get_align_options(),
				'selectors' => [
					'{{WRAPPER}} .raven-banner__title' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'title_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-banner__title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'title_typography',
				'selector' => '{{WRAPPER}} .raven-banner__title',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
			]
		);

		$this->add_responsive_control(
			'title_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-banner__title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style > Description.
	 *
	 * @access private
	 */
	private function register_description_style_controls() {
		$this->start_controls_section(
			'section_style_description',
			[
				'label' => esc_html__( 'Description', 'jupiterx-core' ),
				'tab' => 'style',
			]
		);

		$this->add_responsive_control(
			'description_align',
			[
				'label' => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type' => 'choose',
				'options' => $this->get_align_options(),
				'selectors' => [
					'{{WRAPPER}} .raven-banner__text' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'description_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-banner__text' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'description_typography',
				'selector' => '{{WRAPPER}} .raven-banner__text',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
			]
		);

		$this->add_responsive_control(
			'description_margin',
			[
				'label' => esc_html__( 'Margin', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .raven-banner__text' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Left / center / right options for the alignment controls.
	 *
	 * @access private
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
	 * Label of the overlay Background group's type field.
	 *
	 * @access private
	 *
	 * @return array Background group `fields_options`.
	 */
	private function get_overlay_type_label() {
		return [
			'background' => [
				'label' => esc_html__( 'Overlay Type', 'jupiterx-core' ),
			],
		];
	}

	/**
	 * Build the selectors of a decoration color control.
	 *
	 * "normal" colors the decoration in every state, as the Normal color always did.
	 * "all" does the same and adds hover rules, which are more specific: it wins on hover,
	 * while "normal", printed after it, wins before hover when both are set. The hover
	 * state also applies while the banner link has keyboard focus.
	 *
	 * @access private
	 *
	 * @param string $state "all" or "normal".
	 *
	 * @return array
	 */
	private function get_decoration_selectors( $state ) {
		$selectors = [];

		foreach ( self::EFFECT_DECORATIONS as $effect => $parts ) {
			foreach ( $parts as $part => $property ) {
				$banner = '{{WRAPPER}} .raven-banner--effect-' . $effect;

				$selectors[ $banner . ' ' . $part ] = $property . ': {{VALUE}};';

				if ( 'all' === $state ) {
					$selectors[ $banner . ':hover ' . $part . ', ' . $banner . ':focus-within ' . $part ] = $property . ': {{VALUE}};';
				}
			}
		}

		return $selectors;
	}

	/**
	 * Image size for wp_get_attachment_image(), from the Image Resolution control.
	 *
	 * @access private
	 *
	 * @param array $settings Widget settings for display.
	 *
	 * @return string
	 */
	private function get_image_size( $settings ) {
		return empty( $settings['image_size'] ) ? 'full' : $settings['image_size'];
	}

	/**
	 * Media library attachment ID of the image, 0 for an image from a URL.
	 *
	 * @access private
	 *
	 * @param array $image Image setting, from get_image().
	 *
	 * @return int
	 */
	private function get_image_id( $image ) {
		if ( empty( $image['id'] ) ) {
			return 0;
		}

		// WPML compatibility.
		return absint( apply_filters( 'wpml_object_id', $image['id'], 'attachment', true ) );
	}

	/**
	 * A media library image cropped to the Custom image resolution.
	 *
	 * Elementor's own helper makes the cropped file, as Elementor's Image widget does.
	 * With a single dimension the other one follows the image ratio. Empty when
	 * Custom is not chosen, no width or height is set, or the file can't be made.
	 *
	 * @access private
	 *
	 * @param int   $image_id Attachment ID.
	 * @param array $settings Widget settings for display.
	 *
	 * @return array { src, width, height } or an empty array.
	 */
	private function get_custom_size_image( $image_id, $settings ) {
		if ( empty( $image_id ) || 'custom' !== $this->get_image_size( $settings ) ) {
			return [];
		}

		$dimension = isset( $settings['image_custom_dimension'] ) && is_array( $settings['image_custom_dimension'] ) ? $settings['image_custom_dimension'] : [];
		$width     = isset( $dimension['width'] ) ? absint( $dimension['width'] ) : 0;
		$height    = isset( $dimension['height'] ) ? absint( $dimension['height'] ) : 0;

		if ( ! $width && ! $height ) {
			return [];
		}

		if ( ! $width || ! $height ) {
			$meta = wp_get_attachment_metadata( $image_id );

			if ( empty( $meta['width'] ) || empty( $meta['height'] ) ) {
				return [];
			}

			// Truncated like Elementor's BFI_Thumb, so the numbers match the cropped file.
			$width  = $width ? $width : max( 1, (int) ( $height * $meta['width'] / $meta['height'] ) );
			$height = $height ? $height : max( 1, (int) ( $width * $meta['height'] / $meta['width'] ) );
		}

		$src = (string) Group_Control_Image_Size::get_attachment_image_src( $image_id, 'image', $settings );

		if ( '' === $src ) {
			return [];
		}

		return [
			'src' => $src,
			'width' => $width,
			'height' => $height,
		];
	}

	/**
	 * Whether the widget is rendered for the Elementor editor.
	 *
	 * @access private
	 *
	 * @return boolean
	 */
	private function is_editor() {
		$elementor = \Elementor\Plugin::$instance;

		return $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode();
	}

	/**
	 * The image setting, or an empty array when no image is chosen.
	 *
	 * The editor shows Elementor's placeholder instead, so the widget can be
	 * seen and selected; the front end renders the banner without an image.
	 *
	 * @access private
	 *
	 * @param array $settings Widget settings for display.
	 *
	 * @return array
	 */
	private function get_image( $settings ) {
		$image = $settings['image'];

		if ( is_array( $image ) && ( ! empty( $image['id'] ) || ! empty( $image['url'] ) ) ) {
			return $image;
		}

		return $this->is_editor() ? [ 'url' => Utils::get_placeholder_image_src() ] : [];
	}

	/**
	 * Print the image. The image keeps its natural ratio, so it sets the banner height
	 * unless the Height control is set.
	 *
	 * Media library images use core's markup (srcset, sizes, lazy loading),
	 * which core escapes; images from a URL are escaped here.
	 *
	 * @access private
	 *
	 * @param array $image    Image setting, from get_image().
	 * @param array $settings Widget settings for display.
	 * @param array $custom   Custom resolution image, from get_custom_size_image().
	 */
	private function print_image( $image, $settings, $custom ) {
		if ( ! empty( $custom ) ) {
			$this->print_image_tag( $custom['src'], Control_Media::get_image_alt( $image ), $custom['width'], $custom['height'] );
			return;
		}

		$image_id = $this->get_image_id( $image );

		if ( $image_id ) {
			$html = wp_get_attachment_image( $image_id, $this->get_image_size( $settings ), false, [
				'class' => 'raven-banner__img',
				'alt'   => Control_Media::get_image_alt( $image ),
			] );

			if ( ! empty( $html ) ) {
				echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core attachment markup, escaped by wp_get_attachment_image().
				return;
			}
		}

		if ( empty( $image['url'] ) ) {
			return;
		}

		$this->print_image_tag( $image['url'], Control_Media::get_image_alt( $image ) );
	}

	/**
	 * Print an image tag for a single image URL (no srcset).
	 *
	 * @access private
	 *
	 * @param string $src    Image URL.
	 * @param string $alt    Alternative text.
	 * @param int    $width  Optional. Image width in pixels.
	 * @param int    $height Optional. Image height in pixels.
	 */
	private function print_image_tag( $src, $alt, $width = 0, $height = 0 ) {
		$size = $width && $height ? sprintf( ' width="%1$d" height="%2$d"', $width, $height ) : '';

		printf(
			'<img class="raven-banner__img" src="%1$s" alt="%2$s"%3$s loading="lazy" decoding="async">',
			esc_url( $src ),
			esc_attr( $alt ),
			$size // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Integers formatted above.
		);
	}

	/**
	 * Accessible name of the banner link: the title, else the description, else the image alt.
	 *
	 * @access private
	 *
	 * @param array $settings Widget settings for display.
	 * @param array $image    Image setting, from get_image().
	 *
	 * @return string
	 */
	private function get_link_label( $settings, $image ) {
		foreach ( [ 'title', 'description' ] as $key ) {
			$text = trim( wp_strip_all_tags( (string) $settings[ $key ] ) );

			if ( '' !== $text ) {
				return $text;
			}
		}

		$alt = empty( $image ) ? '' : Control_Media::get_image_alt( $image );

		return '' !== $alt ? $alt : esc_html__( 'Banner link', 'jupiterx-core' );
	}

	/**
	 * Print the title and the description.
	 *
	 * @access private
	 *
	 * @param string $title     Title.
	 * @param string $text      Description.
	 * @param string $title_tag Title HTML tag.
	 */
	private function print_caption( $title, $text, $title_tag ) {
		if ( '' !== $title ) {
			$title_tag = Utils::validate_html_tag( $title_tag );

			printf(
				'<%1$s class="raven-banner__title">%2$s</%1$s>',
				esc_html( $title_tag ),
				wp_kses_post( $title )
			);
		}

		if ( '' !== $text ) {
			printf(
				'<div class="raven-banner__text">%s</div>',
				wp_kses_post( $text )
			);
		}
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$effect   = isset( self::EFFECT_DECORATIONS[ $settings['hover_effect'] ] ) ? $settings['hover_effect'] : 'none';
		$image    = $this->get_image( $settings );
		$title    = (string) $settings['title'];
		$text     = (string) $settings['description'];

		if ( empty( $image ) && '' === $title && '' === $text ) {
			return;
		}

		$this->add_render_attribute( 'banner', 'class', [
			'raven-banner',
			'raven-banner--effect-' . $effect,
		] );

		if ( empty( $image ) ) {
			$this->add_render_attribute( 'banner', 'class', 'raven-banner--no-image' );
		}

		// Custom image resolution: the banner takes the size and ratio of the cropped
		// image. The Width and Height controls override them.
		$custom = empty( $image ) ? [] : $this->get_custom_size_image( $this->get_image_id( $image ), $settings );

		if ( ! empty( $custom ) ) {
			$this->add_render_attribute( 'banner', [
				'class' => 'raven-banner--custom-size',
				'style' => sprintf( '--raven-banner-custom-width: %1$dpx; --raven-banner-custom-ratio: %1$d / %2$d;', $custom['width'], $custom['height'] ),
			] );
		}

		$has_link = ! empty( $settings['link']['url'] );

		if ( $has_link ) {
			$this->add_render_attribute( 'link', [
				'class' => 'raven-banner__link',
				'aria-label' => $this->get_link_label( $settings, $image ),
			] );
			$this->add_link_attributes( 'link', $settings['link'] );
		}
		?>
		<figure <?php $this->print_render_attribute_string( 'banner' ); ?>>
			<?php if ( $has_link ) : ?>
			<a <?php $this->print_render_attribute_string( 'link' ); ?>></a>
			<?php endif; ?>
			<div class="raven-banner__overlay"></div>
			<?php $this->print_image( $image, $settings, $custom ); ?>
			<figcaption class="raven-banner__content">
				<div class="raven-banner__content-wrap">
					<?php $this->print_caption( $title, $text, $settings['title_tag'] ); ?>
				</div>
			</figcaption>
		</figure>
		<?php
	}
}
