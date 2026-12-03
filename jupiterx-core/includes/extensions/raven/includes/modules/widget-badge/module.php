<?php
namespace JupiterX_Core\Raven\Modules\Widget_Badge;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Widget_Base;
use JupiterX_Core\Raven\Base\Module_Base;

/**
 * Widget Badge: a text, icon or image pinned to one of nine points of any widget
 * (Advanced tab > Badge).
 *
 * Nothing is added to a widget until its badge is switched on, so existing
 * widgets render exactly as before.
 */
class Module extends Module_Base {

	const PREFIX = 'raven_widget_badge';

	public function __construct() {
		parent::__construct();

		add_action( 'elementor/element/common/_section_style/after_section_end', [ $this, 'register_controls' ] );

		add_filter( 'elementor/widget/render_content', [ $this, 'render_content' ], 10, 2 );

		// Widgets with a JS template render client-side in the editor.
		add_filter( 'elementor/widget/print_template', [ $this, 'print_template' ], 10, 2 );
	}

	public function get_name() {
		return 'widget-badge';
	}

	public static function get_positions() {
		return [
			'top-left' => esc_html__( 'Top Left', 'jupiterx-core' ),
			'top-center' => esc_html__( 'Top Center', 'jupiterx-core' ),
			'top-right' => esc_html__( 'Top Right', 'jupiterx-core' ),
			'middle-left' => esc_html__( 'Middle Left', 'jupiterx-core' ),
			'middle-center' => esc_html__( 'Middle Center', 'jupiterx-core' ),
			'middle-right' => esc_html__( 'Middle Right', 'jupiterx-core' ),
			'bottom-left' => esc_html__( 'Bottom Left', 'jupiterx-core' ),
			'bottom-center' => esc_html__( 'Bottom Center', 'jupiterx-core' ),
			'bottom-right' => esc_html__( 'Bottom Right', 'jupiterx-core' ),
		];
	}

	/**
	 * Selector of this widget's own badge, so a badged widget that holds other
	 * widgets (Nested Tabs, Accordion, Raven Tabs with templates...) doesn't style
	 * the badges of the widgets inside it. The badge is the first child of the
	 * widget container, or of the widget itself when it has no container
	 * (Elementor optimized markup).
	 */
	private static function get_selector( $suffix = '' ) {
		return '{{WRAPPER}} > .elementor-widget-container > .raven-badge' . $suffix . ', {{WRAPPER}} > .raven-badge' . $suffix;
	}

	public function register_controls( $element ) {
		$element->start_controls_section(
			'section_' . self::PREFIX,
			[
				'label' => esc_html__( 'Badge', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_ADVANCED,
			]
		);

		$element->add_control(
			self::PREFIX,
			[
				'label' => esc_html__( 'Badge', 'jupiterx-core' ),
				'description' => esc_html__( 'Pins a text, icon or image to a point of this widget.', 'jupiterx-core' ),
				'type' => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default' => '',
				'render_type' => 'template',
				'prefix_class' => 'raven-badge-widget-',
			]
		);

		$this->register_content_controls( $element );
		$this->register_position_controls( $element );
		$this->register_text_style_controls( $element );
		$this->register_icon_style_controls( $element );
		$this->register_image_style_controls( $element );

		$element->end_controls_section();
	}

	private function register_content_controls( $element ) {
		$condition = [ self::PREFIX => 'yes' ];

		$element->add_control(
			self::PREFIX . '_type',
			[
				'label' => esc_html__( 'Type', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => [
					'text' => esc_html__( 'Text', 'jupiterx-core' ),
					'icon' => esc_html__( 'Icon', 'jupiterx-core' ),
					'image' => esc_html__( 'Image', 'jupiterx-core' ),
				],
				'render_type' => 'template',
				'condition' => $condition,
			]
		);

		$element->add_control(
			self::PREFIX . '_text',
			[
				'label' => esc_html__( 'Text', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => esc_html__( 'Badge', 'jupiterx-core' ),
				'dynamic' => [ 'active' => true ],
				'render_type' => 'template',
				'condition' => $condition + [ self::PREFIX . '_type' => 'text' ],
			]
		);

		$element->add_control(
			self::PREFIX . '_icon',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::ICONS,
				'default' => [
					'value' => 'fas fa-star',
					'library' => 'fa-solid',
				],
				'render_type' => 'template',
				'condition' => $condition + [ self::PREFIX . '_type' => 'icon' ],
			]
		);

		$element->add_control(
			self::PREFIX . '_image',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'type' => Controls_Manager::MEDIA,
				'dynamic' => [ 'active' => true ],
				'render_type' => 'template',
				'condition' => $condition + [ self::PREFIX . '_type' => 'image' ],
			]
		);

		$element->add_control(
			self::PREFIX . '_link',
			[
				'label' => esc_html__( 'Link', 'jupiterx-core' ),
				'type' => Controls_Manager::URL,
				'dynamic' => [ 'active' => true ],
				'render_type' => 'template',
				'condition' => $condition,
			]
		);
	}

	private function register_position_controls( $element ) {
		$condition = [ self::PREFIX => 'yes' ];

		$element->add_control(
			self::PREFIX . '_position',
			[
				'label' => esc_html__( 'Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'top-center',
				'options' => self::get_positions(),
				'render_type' => 'template',
				'separator' => 'before',
				'condition' => $condition,
			]
		);

		$element->add_responsive_control(
			self::PREFIX . '_offset_x',
			[
				'label' => esc_html__( 'Horizontal Offset', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw' ],
				'range' => [
					'px' => [
						'min' => -500,
						'max' => 500,
					],
					'%' => [
						'min' => -100,
						'max' => 100,
					],
				],
				'selectors' => [
					self::get_selector() => '--raven-badge-offset-x: {{SIZE}}{{UNIT}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_responsive_control(
			self::PREFIX . '_offset_y',
			[
				'label' => esc_html__( 'Vertical Offset', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vh' ],
				'range' => [
					'px' => [
						'min' => -500,
						'max' => 500,
					],
					'%' => [
						'min' => -100,
						'max' => 100,
					],
				],
				'selectors' => [
					self::get_selector() => '--raven-badge-offset-y: {{SIZE}}{{UNIT}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_responsive_control(
			self::PREFIX . '_rotate',
			[
				'label' => esc_html__( 'Rotate', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'deg' ],
				'range' => [
					'deg' => [
						'min' => -180,
						'max' => 180,
					],
				],
				'selectors' => [
					self::get_selector() => '--raven-badge-rotate: {{SIZE}}deg;',
				],
				'condition' => $condition,
			]
		);

		$element->add_control(
			self::PREFIX . '_z_index',
			[
				'label' => esc_html__( 'Z-Index', 'jupiterx-core' ),
				'description' => esc_html__( 'Use 0 or less to place the badge behind the widget content.', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => -10,
				'max' => 999,
				'selectors' => [
					self::get_selector() => 'z-index: {{VALUE}};',
				],
				'condition' => $condition,
			]
		);
	}

	private function register_text_style_controls( $element ) {
		$condition = [
			self::PREFIX => 'yes',
			self::PREFIX . '_type' => 'text',
		];
		$selector  = self::get_selector( ' .raven-badge__text' );

		$element->add_control(
			self::PREFIX . '_text_heading',
			[
				'label' => esc_html__( 'Text', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $condition,
			]
		);

		$element->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => self::PREFIX . '_typography',
				'selector' => $selector,
				'condition' => $condition,
			]
		);

		$element->add_control(
			self::PREFIX . '_text_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'color: {{VALUE}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			[
				'name' => self::PREFIX . '_text_shadow',
				'selector' => $selector,
				'condition' => $condition,
			]
		);

		$element->add_control(
			self::PREFIX . '_text_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					self::get_selector( ' .raven-badge__text span' ) => 'background-color: {{VALUE}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_responsive_control(
			self::PREFIX . '_text_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					self::get_selector( ' .raven-badge__text span' ) => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_control(
			self::PREFIX . '_text_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					self::get_selector( ' .raven-badge__text span' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => $condition,
			]
		);
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_icon_style_controls( $element ) {
		$condition = [
			self::PREFIX => 'yes',
			self::PREFIX . '_type' => 'icon',
		];
		$selector  = self::get_selector( ' .raven-badge__icon-instance' );

		$element->add_control(
			self::PREFIX . '_icon_heading',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $condition,
			]
		);

		$element->add_responsive_control(
			self::PREFIX . '_icon_size',
			[
				'label' => esc_html__( 'Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range' => [
					'px' => [
						'min' => 6,
						'max' => 300,
					],
				],
				'selectors' => [
					$selector => 'font-size: {{SIZE}}{{UNIT}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_responsive_control(
			self::PREFIX . '_icon_box_size',
			[
				'label' => esc_html__( 'Box Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range' => [
					'px' => [
						'min' => 10,
						'max' => 400,
					],
				],
				'selectors' => [
					$selector => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_control(
			self::PREFIX . '_icon_color',
			[
				'label' => esc_html__( 'Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'color: {{VALUE}};',
					self::get_selector( ' .raven-badge__icon-instance svg' ) => 'fill: {{VALUE}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_control(
			self::PREFIX . '_icon_background',
			[
				'label' => esc_html__( 'Background Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					$selector => 'background-color: {{VALUE}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => self::PREFIX . '_icon_border',
				'selector' => $selector,
				'condition' => $condition,
			]
		);

		$element->add_control(
			self::PREFIX . '_icon_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					$selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => $condition,
			]
		);

		$element->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => self::PREFIX . '_icon_shadow',
				'selector' => $selector,
				'condition' => $condition,
			]
		);
	}

	private function register_image_style_controls( $element ) {
		$condition = [
			self::PREFIX => 'yes',
			self::PREFIX . '_type' => 'image',
		];

		$element->add_control(
			self::PREFIX . '_image_heading',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $condition,
			]
		);

		$sizes = [
			'width' => [
				'label' => esc_html__( 'Width', 'jupiterx-core' ),
				// A set width is kept as is; only the natural size is capped to the widget.
				'selectors' => [
					self::get_selector( ' .raven-badge__image' ) => 'width: {{SIZE}}{{UNIT}}; max-width: none;',
				],
			],
			'height' => [
				'label' => esc_html__( 'Height', 'jupiterx-core' ),
				// Set on the image itself: on the box, Elementor's img { height: auto } kept the
				// image at its own height and the taller or shorter box moved it off its anchor.
				// Alone it scales the image; with Width the image is cropped to fit (object-fit: cover).
				'selectors' => [
					self::get_selector( ' .raven-badge__image-instance' ) => 'height: {{SIZE}}{{UNIT}};',
				],
			],
		];

		foreach ( $sizes as $property => $size ) {
			$element->add_responsive_control(
				self::PREFIX . '_image_' . $property,
				[
					'label' => $size['label'],
					'type' => Controls_Manager::SLIDER,
					'size_units' => [ 'px', 'em', 'rem', 'vw' ],
					'range' => [
						'px' => [
							'min' => 10,
							'max' => 1000,
						],
					],
					'selectors' => $size['selectors'],
					'condition' => $condition,
				]
			);
		}

		$element->add_control(
			self::PREFIX . '_image_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors' => [
					self::get_selector( ' .raven-badge__image-instance' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => $condition,
			]
		);
	}

	private static function is_enabled( $settings ) {
		return ! empty( $settings[ self::PREFIX ] ) && 'yes' === $settings[ self::PREFIX ];
	}

	public function render_content( $content, $widget ) {
		if ( ! $widget instanceof Widget_Base ) {
			return $content;
		}

		$settings = $widget->get_settings_for_display();

		if ( ! self::is_enabled( $settings ) ) {
			return $content;
		}

		return self::get_badge_html( $settings ) . $content;
	}

	/**
	 * Badge markup for the front end and PHP-rendered widgets in the editor.
	 */
	public static function get_badge_html( array $settings ) {
		$settings += [
			self::PREFIX . '_type' => 'text',
			self::PREFIX . '_position' => 'top-center',
			self::PREFIX . '_text' => '',
			self::PREFIX . '_icon' => [],
			self::PREFIX . '_image' => [],
			self::PREFIX . '_link' => [],
		];

		$type  = $settings[ self::PREFIX . '_type' ];
		$inner = self::get_badge_content( $type, $settings );

		if ( '' === $inner ) {
			return '';
		}

		$link = $settings[ self::PREFIX . '_link' ];

		if ( ! empty( $link['url'] ) ) {
			$label = self::get_link_label( $type, $settings );

			$inner = sprintf(
				'<a class="raven-badge__link" href="%1$s"%2$s%3$s%4$s>%5$s</a>',
				esc_url( $link['url'] ),
				! empty( $link['is_external'] ) ? ' target="_blank"' : '',
				! empty( $link['nofollow'] ) ? ' rel="nofollow"' : '',
				'' === $label ? '' : ' aria-label="' . esc_attr( $label ) . '"',
				$inner
			);
		}

		$position = array_key_exists( $settings[ self::PREFIX . '_position' ], self::get_positions() ) ? $settings[ self::PREFIX . '_position' ] : 'top-center';

		return sprintf(
			'<div class="raven-badge raven-badge--%1$s"><div class="raven-badge__inner"><div class="raven-badge__%2$s">%3$s</div></div></div>',
			esc_attr( $position ),
			esc_attr( $type ),
			$inner
		);
	}

	private static function get_badge_content( $type, array $settings ) {
		if ( 'icon' === $type ) {
			$icon = $settings[ self::PREFIX . '_icon' ];

			if ( empty( $icon['value'] ) ) {
				return '';
			}

			return '<div class="raven-badge__icon-instance">' . Icons_Manager::try_get_icon_html( $icon, [ 'aria-hidden' => 'true' ] ) . '</div>';
		}

		if ( 'image' === $type ) {
			$image = $settings[ self::PREFIX . '_image' ];

			if ( empty( $image['url'] ) ) {
				return '';
			}

			return sprintf(
				'<img class="raven-badge__image-instance" src="%1$s" alt="%2$s">',
				esc_url( $image['url'] ),
				esc_attr( self::get_image_alt( $image ) )
			);
		}

		$text = $settings[ self::PREFIX . '_text' ];

		return '' === (string) $text ? '' : '<span>' . wp_kses_post( $text ) . '</span>';
	}

	/**
	 * Alt text of a library image, or the alt stored with an image inserted from a URL.
	 */
	private static function get_image_alt( $image ) {
		if ( empty( $image['id'] ) ) {
			return isset( $image['alt'] ) ? trim( wp_strip_all_tags( (string) $image['alt'] ) ) : '';
		}

		return (string) get_post_meta( $image['id'], '_wp_attachment_image_alt', true );
	}

	/**
	 * Accessible name of a linked icon or image badge, which has no text of its own.
	 * Text badges are named by their text.
	 */
	private static function get_link_label( $type, array $settings ) {
		if ( 'text' === $type ) {
			return '';
		}

		$alt = 'image' === $type ? self::get_image_alt( $settings[ self::PREFIX . '_image' ] ) : '';

		return '' !== $alt ? $alt : __( 'Badge link', 'jupiterx-core' );
	}

	/**
	 * Prepends the badge to the JS template of a widget in the editor.
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
	 */
	public function print_template( $template, $widget ) {
		if ( ! $template ) {
			return $template;
		}

		$prefix = self::PREFIX;

		ob_start();
		?>
		<# if ( 'yes' === settings.<?php echo esc_attr( $prefix ); ?> ) {
			var ravenBadgeType = settings.<?php echo esc_attr( $prefix ); ?>_type || 'text',
				ravenBadgeImage = settings.<?php echo esc_attr( $prefix ); ?>_image,
				// Alt text the media control stored when the image was picked.
				ravenBadgeAlt = 'image' === ravenBadgeType && ravenBadgeImage && ravenBadgeImage.alt ? ravenBadgeImage.alt : '',
				ravenBadgeContent = '';

			if ( 'icon' === ravenBadgeType && settings.<?php echo esc_attr( $prefix ); ?>_icon && settings.<?php echo esc_attr( $prefix ); ?>_icon.value ) {
				var ravenBadgeIcon = elementor.helpers.renderIcon( view, settings.<?php echo esc_attr( $prefix ); ?>_icon, { 'aria-hidden': true }, 'i', 'object' );

				// Icon sets rendered outside renderIcon (e.g. Elementor Pro Custom Icons) come back without a value.
				ravenBadgeContent = '<div class="raven-badge__icon-instance">' + ( ravenBadgeIcon && ravenBadgeIcon.rendered ? ravenBadgeIcon.value : '<i class="' + _.escape( settings.<?php echo esc_attr( $prefix ); ?>_icon.value ) + '" aria-hidden="true"></i>' ) + '</div>';
			} else if ( 'image' === ravenBadgeType && ravenBadgeImage && ravenBadgeImage.url ) {
				ravenBadgeContent = '<img class="raven-badge__image-instance" src="' + _.escape( ravenBadgeImage.url ) + '" alt="' + _.escape( ravenBadgeAlt ) + '">';
			} else if ( 'text' === ravenBadgeType && settings.<?php echo esc_attr( $prefix ); ?>_text ) {
				ravenBadgeContent = '<span>' + settings.<?php echo esc_attr( $prefix ); ?>_text + '</span>';
			}

			if ( ravenBadgeContent ) {
				if ( settings.<?php echo esc_attr( $prefix ); ?>_link && settings.<?php echo esc_attr( $prefix ); ?>_link.url ) {
					ravenBadgeContent = '<a class="raven-badge__link" href="' + _.escape( settings.<?php echo esc_attr( $prefix ); ?>_link.url ) + '"' + ( 'text' === ravenBadgeType ? '' : ' aria-label="' + ( ravenBadgeAlt ? _.escape( ravenBadgeAlt ) : '<?php echo esc_attr__( 'Badge link', 'jupiterx-core' ); ?>' ) + '"' ) + '>' + ravenBadgeContent + '</a>';
				}
				#>
				<div class="raven-badge raven-badge--{{ settings.<?php echo esc_attr( $prefix ); ?>_position || 'top-center' }}"><div class="raven-badge__inner"><div class="raven-badge__{{ ravenBadgeType }}">{{{ ravenBadgeContent }}}</div></div></div>
			<# }
		} #>
		<?php
		$badge_template = ob_get_clean();

		return $badge_template . $template;
	}
}
