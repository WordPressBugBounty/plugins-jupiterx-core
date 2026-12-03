<?php
/**
 * View More widget.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\View_More\Widgets;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Modules\View_More\Classes\Hide_Css;
use Elementor\Plugin as Elementor;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

/**
 * View More widget.
 *
 * A button that reveals sections or containers (listed by CSS ID) that are
 * hidden on the live page, one per click or all at once, then hides itself.
 *
 * @since NEXT
 */
class View_More extends Base_Widget {

	public function get_name() {
		return 'raven-view-more';
	}

	public function get_title() {
		return esc_html__( 'View More', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-view-more';
	}

	public function get_keywords() {
		return [ 'raven', 'jupiter', 'jupiterx', 'view more', 'load more', 'show more', 'read more', 'reveal', 'button' ];
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_button_style_controls();
		$this->register_icon_style_controls();
	}

	private function register_content_controls() {
		$this->start_controls_section(
			'section_content',
			[
				'label' => esc_html__( 'Content', 'jupiterx-core' ),
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'section_id',
			[
				'label' => esc_html__( 'Section CSS ID', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'placeholder' => 'my-section',
				'label_block' => true,
				'ai' => [
					'active' => false,
				],
			]
		);

		$this->add_control(
			'sections',
			[
				'label' => esc_html__( 'Sections to Reveal', 'jupiterx-core' ),
				'type' => Controls_Manager::REPEATER,
				'fields' => $repeater->get_controls(),
				'default' => [
					[
						'section_id' => '',
					],
				],
				'title_field' => '{{{ section_id }}}',
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'sections_description',
			[
				'type' => Controls_Manager::RAW_HTML,
				'raw' => esc_html__( 'Enter the CSS ID set in Advanced > CSS ID of each section or container. They are hidden on the live page until the button is clicked, and stay visible in the editor.', 'jupiterx-core' ),
				'content_classes' => 'elementor-descriptor',
			]
		);

		$this->add_control(
			'reveal_mode',
			[
				'label' => esc_html__( 'Reveal', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'one',
				'options' => [
					'one' => esc_html__( 'One section per click', 'jupiterx-core' ),
					'all' => esc_html__( 'All sections at once', 'jupiterx-core' ),
				],
				'separator' => 'before',
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'reveal_effect',
			[
				'label' => esc_html__( 'Reveal Effect', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'move-up',
				'options' => [
					'none' => esc_html__( 'None', 'jupiterx-core' ),
					'fade' => esc_html__( 'Fade', 'jupiterx-core' ),
					'zoom-in' => esc_html__( 'Zoom In', 'jupiterx-core' ),
					'zoom-out' => esc_html__( 'Zoom Out', 'jupiterx-core' ),
					'move-up' => esc_html__( 'Move Up', 'jupiterx-core' ),
					'fall-perspective' => esc_html__( 'Fall Perspective', 'jupiterx-core' ),
				],
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'reveal_duration',
			[
				'label' => esc_html__( 'Effect Duration (ms)', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'default' => 500,
				'min' => 0,
				'max' => 5000,
				'step' => 50,
				'condition' => [
					'reveal_effect!' => 'none',
				],
				'frontend_available' => true,
			]
		);

		$this->add_control(
			'button_text',
			[
				'label' => esc_html__( 'Button Text', 'jupiterx-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => esc_html__( 'View More', 'jupiterx-core' ),
				'separator' => 'before',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$this->add_control(
			'icon',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'type' => Controls_Manager::ICONS,
				'skin' => 'inline',
				'label_block' => false,
			]
		);

		$this->add_control(
			'icon_position',
			[
				'label' => esc_html__( 'Icon Position', 'jupiterx-core' ),
				'type' => Controls_Manager::CHOOSE,
				'default' => 'before',
				'toggle' => false,
				'options' => [
					'before' => [
						'title' => esc_html__( 'Before', 'jupiterx-core' ),
						'icon' => 'eicon-h-align-left',
					],
					'after' => [
						'title' => esc_html__( 'After', 'jupiterx-core' ),
						'icon' => 'eicon-h-align-right',
					],
				],
				'selectors_dictionary' => [
					'before' => 'row',
					'after' => 'row-reverse',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__button' => 'flex-direction: {{VALUE}};',
				],
				'condition' => [
					'icon[value]!' => '',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_button_style_controls() {
		$this->start_controls_section(
			'section_button_style',
			[
				'label' => esc_html__( 'Button', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'button_align',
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
					'justify' => [
						'title' => esc_html__( 'Justified', 'jupiterx-core' ),
						'icon' => 'eicon-text-align-justify',
					],
				],
				'selectors_dictionary' => [
					'left' => 'flex-start',
					'center' => 'center',
					'right' => 'flex-end',
					'justify' => 'stretch',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-view-more' => 'align-items: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'button_typography',
				'selector' => '{{WRAPPER}} .raven-view-more__label',
			]
		);

		$this->start_controls_tabs( 'button_style_tabs' );

		$this->start_controls_tab(
			'button_tab_normal',
			[
				'label' => esc_html__( 'Normal', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'button_text_color',
			[
				'label' => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__button' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_icon_color',
			[
				'label' => esc_html__( 'Icon Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__icon' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-view-more__icon svg' => 'fill: {{VALUE}};',
				],
				'condition' => [
					'icon[value]!' => '',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'button_background',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-view-more__button',
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'button_box_shadow',
				'selector' => '{{WRAPPER}} .raven-view-more__button',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_tab_hover',
			[
				'label' => esc_html__( 'Hover', 'jupiterx-core' ),
			]
		);

		$this->add_control(
			'button_text_color_hover',
			[
				'label' => esc_html__( 'Text Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__button:hover, {{WRAPPER}} .raven-view-more__button:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_icon_color_hover',
			[
				'label' => esc_html__( 'Icon Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__button:hover .raven-view-more__icon, {{WRAPPER}} .raven-view-more__button:focus-visible .raven-view-more__icon' => 'color: {{VALUE}};',
					'{{WRAPPER}} .raven-view-more__button:hover .raven-view-more__icon svg, {{WRAPPER}} .raven-view-more__button:focus-visible .raven-view-more__icon svg' => 'fill: {{VALUE}};',
				],
				'condition' => [
					'icon[value]!' => '',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'button_background_hover',
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .raven-view-more__button:hover, {{WRAPPER}} .raven-view-more__button:focus-visible',
			]
		);

		$this->add_control(
			'button_border_color_hover',
			[
				'label' => esc_html__( 'Border Color', 'jupiterx-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__button:hover, {{WRAPPER}} .raven-view-more__button:focus-visible' => 'border-color: {{VALUE}};',
				],
				'condition' => [
					'button_border_border!' => '',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'button_box_shadow_hover',
				'selector' => '{{WRAPPER}} .raven-view-more__button:hover, {{WRAPPER}} .raven-view-more__button:focus-visible',
			]
		);

		$this->add_control(
			'button_transition_duration',
			[
				'label' => esc_html__( 'Transition Duration (s)', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 3,
						'step' => 0.1,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__button, {{WRAPPER}} .raven-view-more__icon' => 'transition-duration: {{SIZE}}s;',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'button_border',
				'selector' => '{{WRAPPER}} .raven-view-more__button',
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'button_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem' ],
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_padding',
			[
				'label' => esc_html__( 'Padding', 'jupiterx-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem' ],
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_icon_style_controls() {
		$this->start_controls_section(
			'section_icon_style',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'icon[value]!' => '',
				],
			]
		);

		$this->add_responsive_control(
			'icon_size',
			[
				'label' => esc_html__( 'Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range' => [
					'px' => [
						'min' => 6,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__icon' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'icon_spacing',
			[
				'label' => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-view-more__button' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings    = $this->get_settings_for_display();
		$section_ids = Hide_Css::get_section_ids( $settings['sections'] );
		$is_editor   = Elementor::$instance->editor->is_edit_mode() || Elementor::$instance->preview->is_preview_mode();

		// Nothing to reveal: no button on the live page, a notice in the editor.
		if ( empty( $section_ids ) && ! $is_editor ) {
			return;
		}

		$text     = trim( (string) $settings['button_text'] );
		$has_icon = ! empty( $settings['icon']['value'] );

		$this->add_render_attribute(
			'button',
			[
				'type' => 'button',
				'class' => 'raven-view-more__button',
				'aria-expanded' => 'false',
			]
		);

		if ( ! empty( $section_ids ) ) {
			$this->add_render_attribute( 'button', 'aria-controls', implode( ' ', $section_ids ) );
		}

		// Without a text the button still needs a name: an icon-only button gets
		// an aria-label, an empty one shows the fallback text.
		if ( '' === $text && $has_icon ) {
			$this->add_render_attribute( 'button', 'aria-label', __( 'View more', 'jupiterx-core' ) );
		}

		if ( '' === $text && ! $has_icon ) {
			$text = __( 'View more', 'jupiterx-core' );
		}

		$this->add_render_attribute( 'button_text', 'class', 'raven-view-more__label' );
		$this->add_inline_editing_attributes( 'button_text', 'none' );
		?>
		<div class="raven-view-more">
			<?php if ( empty( $section_ids ) ) : ?>
				<div class="raven-view-more__notice"><?php echo esc_html( $this->get_no_sections_notice() ); ?></div>
			<?php endif; ?>
			<button <?php $this->print_render_attribute_string( 'button' ); ?>>
				<?php if ( $has_icon ) : ?>
					<span class="raven-view-more__icon" aria-hidden="true"><?php Icons_Manager::render_icon( $settings['icon'], [ 'aria-hidden' => 'true' ] ); ?></span>
				<?php endif; ?>
				<span <?php $this->print_render_attribute_string( 'button_text' ); ?>><?php echo esc_html( $text ); ?></span>
			</button>
		</div>
		<?php
	}

	private function get_no_sections_notice() {
		return __( 'Add the CSS ID of at least one section or container to reveal. Without it, the button is not shown on the live page.', 'jupiterx-core' );
	}

	protected function content_template() {
		?>
		<#
		var sectionIds = [];

		_.each( settings.sections, function( section ) {
			var sectionId = String( section.section_id || '' ).trim().replace( /^#+/, '' );

			if ( sectionId && ! /\s/.test( sectionId ) && -1 === sectionIds.indexOf( sectionId ) ) {
				sectionIds.push( sectionId );
			}
		} );

		var iconHTML = settings.icon && settings.icon.value ? elementor.helpers.renderIcon( view, settings.icon, { 'aria-hidden': true }, 'i', 'object' ) : false,
			hasIcon = !! ( iconHTML && iconHTML.rendered ),
			buttonText = String( settings.button_text || '' ).trim(),
			fallbackText = '<?php echo esc_js( __( 'View more', 'jupiterx-core' ) ); ?>';

		view.addRenderAttribute( 'button_text', 'class', 'raven-view-more__label' );
		view.addInlineEditingAttributes( 'button_text', 'none' );
		#>
		<div class="raven-view-more">
			<# if ( ! sectionIds.length ) { #>
				<div class="raven-view-more__notice"><?php echo esc_html( $this->get_no_sections_notice() ); ?></div>
			<# } #>
			<button type="button" class="raven-view-more__button" aria-expanded="false"<# if ( sectionIds.length ) { #> aria-controls="{{ sectionIds.join( ' ' ) }}"<# } #><# if ( ! buttonText && hasIcon ) { #> aria-label="{{ fallbackText }}"<# } #>>
				<# if ( hasIcon ) { #>
					<span class="raven-view-more__icon" aria-hidden="true">{{{ iconHTML.value }}}</span>
				<# } #>
				<span {{{ view.getRenderAttributeString( 'button_text' ) }}}>{{ buttonText || ( hasIcon ? '' : fallbackText ) }}</span>
			</button>
		</div>
		<?php
	}
}
