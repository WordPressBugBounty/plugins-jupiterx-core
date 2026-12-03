<?php

namespace JupiterX_Core\Raven\Modules\Content_Switch\Widgets;

use Elementor\Plugin;
use Elementor\Utils;
use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Controls\Query as Control_Query;

defined('ABSPATH') || die();

class Content_Switch extends Base_Widget
{

	public function get_name()
	{
		return 'raven-content-switch';
	}

	public function get_title()
	{
		return esc_html__('Content Switch', 'jupiterx-core');
	}

	public function get_icon()
	{
		return 'raven-element-icon raven-element-icon-content-switch';
	}

	protected function register_controls()
	{
		$this->content_controls();
		$this->style_controls();
	}

	private function content_controls()
	{
		$this->start_controls_section(
			'section_content',
			[
				'label' => esc_html__('Switcher', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'default_state',
			[
				'label' => esc_html__('Default state', 'jupiterx-core'),
				'type' => 'select',
				'default' => 'primary',
				'options' => [
					'primary' => esc_html__('Primary', 'jupiterx-core'),
					'secondary' => esc_html__('Secondary', 'jupiterx-core'),
				],
			]
		);

		// h4 by default, as the labels always were, so existing switches keep their markup.
		$this->add_control(
			'label_html_tag',
			[
				'label' => esc_html__( 'Label HTML Tag', 'jupiterx-core' ),
				'type' => 'select',
				'default' => 'h4',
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

		$this->end_controls_section();

		$this->start_controls_section(
			'primary_section_content',
			[
				'label' => esc_html__('Primary', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'primary_section_label',
			[
				'label' => esc_html__('Label', 'jupiterx-core'),
				'type' => 'text',
				'default' => esc_html__('Annual', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'primary_content_type',
			[
				'label' => esc_html__('Content Type', 'jupiterx-core'),
				'type' => 'select',
				'default' => 'content',
				'options' => [
					'content' => esc_html__('Content', 'jupiterx-core'),
					'template' => esc_html__('Saved Template', 'jupiterx-core'),
				],
			]
		);

		$this->add_control(
			'primary_text_content',
			[
				'label' => esc_html__('Content', 'jupiterx-core'),
				'type' => 'wysiwyg',
				'default' => esc_html__('Primary Text Content', 'jupiterx-core'),
				'label_block' => true,
				'dynamic' => ['active' => true],
				'condition' => [
					'primary_content_type' => 'content',
				],
			]
		);

		$this->add_control(
			'primary_content_alignments',
			[
				'label' => esc_html__('Alignment', 'jupiterx-core'),
				'type' => 'choose',
				'default' => 'left',
				'options' => [
					'left' => [
						'title' => esc_html__('Left', 'jupiterx-core'),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => esc_html__('Center', 'jupiterx-core'),
						'icon' => 'eicon-text-align-center',
					],
					'right' => [
						'title' => esc_html__('Right', 'jupiterx-core'),
						'icon' => 'eicon-text-align-right',
					],
					'justify' => [
						'title' => esc_html__('Justify', 'jupiterx-core'),
						'icon' => 'eicon-text-align-justify',
					],
				],
				'condition' => [
					'primary_content_type' => 'content',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-monthly-text' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'template_id_primary',
			[
				'label' => esc_html__('Choose a template', 'jupiterx-core'),
				'type' => 'raven_query',
				'options' => [],
				'label_block' => true,
				'multiple' => false,
				'query' => [
					'source' => Control_Query::QUERY_SOURCE_TEMPLATE,
					'template_types' => [
						'section',
					],
				],
				'default' => false,
				'condition' => [
					'primary_content_type' => 'template',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'secondary_section_content',
			[
				'label' => esc_html__('Secondary', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'secondary_section_label',
			[
				'label' => esc_html__('Label', 'jupiterx-core'),
				'type' => 'text',
				'default' => esc_html__('Monthly', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'secondary_content_type',
			[
				'label' => esc_html__('Content Type', 'jupiterx-core'),
				'type' => 'select',
				'default' => 'content',
				'options' => [
					'content' => esc_html__('Content', 'jupiterx-core'),
					'template' => esc_html__('Saved Template', 'jupiterx-core'),
				],
			]
		);

		$this->add_control(
			'secondary_text_content',
			[
				'label' => esc_html__('Content', 'jupiterx-core'),
				'type' => 'wysiwyg',
				'default' => esc_html__('Secondary Text Content', 'jupiterx-core'),
				'label_block' => true,
				'dynamic' => ['active' => true],
				'condition' => [
					'secondary_content_type' => 'content',
				],
			]
		);

		$this->add_control(
			'secondary_content_alignments',
			[
				'label' => esc_html__('Alignment', 'jupiterx-core'),
				'type' => 'choose',
				'default' => 'left',
				'options' => [
					'left' => [
						'title' => esc_html__('Left', 'jupiterx-core'),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => esc_html__('Center', 'jupiterx-core'),
						'icon' => 'eicon-text-align-center',
					],
					'right' => [
						'title' => esc_html__('Right', 'jupiterx-core'),
						'icon' => 'eicon-text-align-right',
					],
					'justify' => [
						'title' => esc_html__('Justify', 'jupiterx-core'),
						'icon' => 'eicon-text-align-justify',
					],
				],
				'condition' => [
					'secondary_content_type' => 'content',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-yearly-text' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'template_id_secondary',
			[
				'label' => esc_html__('Choose a template', 'jupiterx-core'),
				'type' => 'raven_query',
				'options' => [],
				'label_block' => true,
				'multiple' => false,
				'query' => [
					'source' => Control_Query::QUERY_SOURCE_TEMPLATE,
					'template_types' => [
						'section',
					],
				],
				'default' => false,
				'condition' => [
					'secondary_content_type' => 'template',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'display_options_section',
			[
				'label' => esc_html__('Display Options', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'display_options_animation',
			[
				'label' => esc_html__('Animation', 'jupiterx-core'),
				'type' => 'select',
				'options' => [
					'none' => esc_html__('None', 'jupiterx-core'),
					'opacity' => esc_html__('Fade', 'jupiterx-core'),
					'fade' => esc_html__('Slide', 'jupiterx-core'),
				],
				'default' => 'opacity',
			]
		);

		$this->add_control(
			'display_options_animation_direction',
			[
				'label' => esc_html__('Direction', 'jupiterx-core'),
				'type' => 'choose',
				'options' => [
					'top' => [
						'title' => esc_html__('Top', 'jupiterx-core'),
						'icon' => 'eicon-arrow-down',
					],
					'left' => [
						'title' => esc_html__('Right', 'jupiterx-core'),
						'icon' => 'eicon-arrow-left',
					],
					'bottom' => [
						'title' => esc_html__('Bottom', 'jupiterx-core'),
						'icon' => 'eicon-arrow-up',
					],
					'right' => [
						'title' => esc_html__('Left', 'jupiterx-core'),
						'icon' => 'eicon-arrow-right',
					],
				],
				'default' => 'top',
				'condition' => [
					'display_options_animation' => 'fade',
				],
			]
		);

		$this->end_controls_section();
	}

	private function style_controls()
	{
		$this->start_controls_section(
			'switch_styles',
			[
				'label' => esc_html__('Switch', 'jupiterx-core'),
				'tab' => 'style',
			]
		);

		$this->add_responsive_control(
			'switch_alignments',
			[
				'label' => esc_html__('Alignment', 'jupiterx-core'),
				'type' => 'choose',
				'options' => [
					'start' => [
						'title' => esc_html__('Left', 'jupiterx-core'),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => esc_html__('Center', 'jupiterx-core'),
						'icon' => 'eicon-text-align-center',
					],
					'end' => [
						'title' => esc_html__('Right', 'jupiterx-core'),
						'icon' => 'eicon-text-align-right',
					],
				],
				'default' => 'center',
				'selectors' => [
					'{{WRAPPER}} .raven-content-toggle-switcher' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'switch_button_type',
			[
				'label' => esc_html__('Switch Style', 'jupiterx-core'),
				'type' => 'select',
				'options' => [
					'rounded' => esc_html__('Rounded', 'jupiterx-core'),
					'rectangle' => esc_html__('Rectangle', 'jupiterx-core'),
					'pill' => esc_html__( 'Pill', 'jupiterx-core' ),
				],
				'default' => 'rounded',
				'selector' => '{{WRAPPER}} .button raven-content-switch-button',
			]
		);

		$this->add_control(
			'switch_button_size',
			[
				'label' => esc_html__('Switch Size', 'jupiterx-core'),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 50,
						'max' => 200,
					],
				],
				'default' => [
					'size' => 66,
				],
				'condition' => [
					'switch_button_type!' => 'pill',
				],
				'selectors' => [
					'{{WRAPPER}} .raven-content-toggle-switcher' => '--raven-content-switch-knob-translate: calc(-{{SIZE}}{{UNIT}}/2);',
					'body.rtl {{WRAPPER}} .raven-content-toggle-switcher' => '--raven-content-switch-knob-translate: calc({{SIZE}}{{UNIT}}/2);',
					'{{WRAPPER}} .raven-content-switch-label' => 'width: {{SIZE}}{{UNIT}} !important;height: calc({{SIZE}}{{UNIT}}/2) !important;',
					'{{WRAPPER}} .raven-content-switch-input:checked + .raven-content-switch-input-control:before' => 'transform: translateX(var(--raven-content-switch-knob-translate)) !important;width: calc({{SIZE}}{{UNIT}}/2 - 8px) !important;height: calc({{SIZE}}{{UNIT}}/2 - 8px) !important;',
					'{{WRAPPER}} .raven-content-switch-input-control:before' => 'width: calc({{SIZE}}{{UNIT}}/2 - 8px) !important;height: calc({{SIZE}}{{UNIT}}/2 - 8px) !important;',
				],
			]
		);

		$this->pill_controls();

		$this->start_controls_tabs('switch_button_tabs');

		$this->start_controls_tab(
			'switch_button_primary',
			[
				'label' => esc_html__('Primary', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'switch_primary_controller_color',
			[
				'label' => esc_html__('Controller Color', 'jupiterx-core'),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-button.primary .raven-content-switch-input-control:before' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'switch_primary_background_color',
			[
				'label' => esc_html__('Background Color', 'jupiterx-core'),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}}  .raven-content-switch-button.primary .raven-content-switch-input-control' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'switch_button_secondary',
			[
				'label' => esc_html__('Secondary', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'switch_secondary_controller_color',
			[
				'label' => esc_html__('Controller Color', 'jupiterx-core'),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-button.secondary .raven-content-switch-input-control:before' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'switch_secondary_background_color',
			[
				'label' => esc_html__('Background Color', 'jupiterx-core'),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-button.secondary .raven-content-switch-input-control' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		$this->start_controls_section(
			'switch_label_styles',
			[
				'label' => esc_html__('Labels', 'jupiterx-core'),
				'tab' => 'style',
			]
		);

		$this->start_controls_tabs('switch_label_tabs');

		$this->start_controls_tab(
			'switch_label_primary_tab',
			[
				'label' => esc_html__('Primary', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'switch_label_primary_text_color',
			[
				'label' => esc_html__('Text Color', 'jupiterx-core'),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-primary-label h4, {{WRAPPER}} .raven-content-switch-primary-label > *' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'switch_label_primary_selected_text_color',
			[
				'label' => esc_html__('Selected Text Color', 'jupiterx-core'),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-primary-label.selected h4, {{WRAPPER}} .raven-content-switch-primary-label.selected > *' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'switch_label_primary_typography',
				'scheme' => '2',
				'selector' => '{{WRAPPER}} .raven-content-switch-primary-label h4, {{WRAPPER}} .raven-content-switch-primary-label > *',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'switch_label_secondary_tab',
			[
				'label' => esc_html__('Secondary', 'jupiterx-core'),
			]
		);

		$this->add_control(
			'switch_label_secondary_text_color',
			[
				'label' => esc_html__('Text Color', 'jupiterx-core'),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-secondary-label h4, {{WRAPPER}} .raven-content-switch-secondary-label > *' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'switch_label_secondary_selected_text_color',
			[
				'label' => esc_html__('Selected Text Color', 'jupiterx-core'),
				'type' => 'color',
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-secondary-label.selected h4, {{WRAPPER}} .raven-content-switch-secondary-label.selected > *' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			'typography',
			[
				'name' => 'switch_label_secondary_typography',
				'scheme' => '2',
				'selector' => '{{WRAPPER}} .raven-content-switch-secondary-label h4, {{WRAPPER}} .raven-content-switch-secondary-label > *',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		$this->start_controls_section(
			'switch_spacing_styles',
			[
				'label' => esc_html__('Spacing', 'jupiterx-core'),
				'tab' => 'style',
			]
		);

		$this->add_control(
			'switch_horizontal_spacing',
			[
				'label' => esc_html__('Horizontal Spacing', 'jupiterx-core'),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 200,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-content-switch-button' => 'margin: 0 {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'switch_vertical_spacing',
			[
				'label' => esc_html__('Vertical Spacing', 'jupiterx-core'),
				'type' => 'slider',
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .raven-content-toggle-switcher' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Pill style controls: the switch with both labels inside it.
	 *
	 * Shown only for the Pill switch style, so they add no CSS to other switches.
	 *
	 * @since 4.64.0
	 * @access private
	 */
	private function pill_controls() {
		$condition = [ 'switch_button_type' => 'pill' ];
		$selector  = '{{WRAPPER}} .raven-content-switch-button.pill';

		$this->add_responsive_control(
			'switch_pill_width',
			[
				'label' => esc_html__( 'Width', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px', '%' ],
				'range' => [
					'px' => [
						'min' => 50,
						'max' => 600,
					],
					'%' => [
						'min' => 10,
						'max' => 100,
					],
				],
				'condition' => $condition,
				'selectors' => [
					$selector => 'width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'switch_pill_height',
			[
				'label' => esc_html__( 'Height', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 20,
						'max' => 150,
					],
				],
				'condition' => $condition,
				'selectors' => [
					$selector => 'min-height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			'border',
			[
				'name' => 'switch_pill_border',
				'condition' => $condition,
				'selector' => $selector,
			]
		);

		$this->add_responsive_control(
			'switch_pill_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'jupiterx-core' ),
				'type' => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'condition' => $condition,
				'selectors' => [
					$selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'switch_pill_highlight_offset',
			[
				'label' => esc_html__( 'Highlight Offset', 'jupiterx-core' ),
				'type' => 'slider',
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 20,
					],
				],
				'condition' => $condition,
				'selectors' => [
					$selector => '--raven-content-switch-pill-offset: {{SIZE}}{{UNIT}};',
				],
			]
		);
	}

	protected function render()
	{
		$settings = $this->get_settings_for_display();

		$this->add_render_attribute('wrapper', 'class', 'jupiterx-content-switch-wrapper');

		$animation = '';

		if ('opacity' === $settings['display_options_animation']) {
			$animation = 'opacity';
		}

		if ('fade' === $settings['display_options_animation']) {
			$animation = 'fade-' . $settings['display_options_animation_direction'];
		}

		$default_state = $settings['default_state'];

		$this->add_inline_editing_attributes('primary_section_label', 'basic');

		$this->add_inline_editing_attributes('secondary_section_label', 'basic');

		$this->add_inline_editing_attributes('primary_text_content', 'advanced');

		$this->add_inline_editing_attributes('secondary_text_content', 'advanced');

		$this->add_render_attribute('primary_text_content', 'class', 'raven-content-switch-monthly-text');

		$this->add_render_attribute('secondary_text_content', 'class', 'raven-content-switch-yearly-text');

?>
		<div class="raven-content-switch-container" data-default_state="<?php echo esc_attr($default_state); ?>">
			<?php $this->get_switcher_html($settings); ?>
			<div class="raven-content-switch-list <?php echo esc_attr($animation); ?>">
				<ul class="raven-content-switch-two-content">
					<li data-type="raven-content-switch-monthly"
						class="raven-content-switch-monthly raven-content-switch-is-<?php echo 'primary' === $default_state ? 'visible' : 'hidden'; ?>">
						<?php if ('content' === $settings['primary_content_type']) : ?>

							<div <?php echo wp_kses_post($this->get_render_attribute_string('primary_text_content')); ?>>
								<?php $this->print_text_editor($settings['primary_text_content']); ?>
							</div>

						<?php elseif ('template' === $settings['primary_content_type']) :
							$primary_template = $settings['template_id_primary']; ?>

							<div class="raven-content-switch-first-content-item-wrapper">
								<?php $this->get_template_content($primary_template); ?>
							</div>

						<?php endif; ?>
					</li>

					<li data-type="raven-content-switch-yearly"
						class="raven-content-switch-yearly raven-content-switch-is-<?php echo 'secondary' === $default_state ? 'visible' : 'hidden'; ?>">
						<?php if ('content' === $settings['secondary_content_type']) : ?>

							<div <?php echo wp_kses_post($this->get_render_attribute_string('secondary_text_content')); ?>>
								<?php $this->print_text_editor($settings['secondary_text_content']); ?>
							</div>

						<?php elseif ('template' === $settings['secondary_content_type']) :
							$second_template = $settings['template_id_secondary']; ?>

							<div class="raven-content-switch-second-content-item-wrapper">
								<?php $this->get_template_content($second_template); ?>
							</div>

						<?php endif; ?>
					</li>
				</ul>
			</div>
		</div>
	<?php
	}

	private function get_switcher_html($settings)
	{
		$default_state        = $settings['default_state'];
		$primary_is_default   = 'primary' === $default_state ? 'selected' : '';
		$secondary_is_default = 'secondary' === $default_state ? 'selected' : '';
		$input_active_normal  = 'primary' === $default_state ? 'raven-content-switch-input-active' : 'raven-content-switch-input-normal';
		$switch_button_type   = $settings['switch_button_type'];
		$label_tag            = Utils::validate_html_tag( $settings['label_html_tag'] );

		$this->add_render_attribute('raven_content_switch_input', 'class', 'raven-content-switch-input elementor-clickable');
		$this->add_render_attribute('raven_content_switch_input', 'class', $input_active_normal);
		$this->add_render_attribute('raven_content_switch_button', 'class', $switch_button_type);
		$this->add_render_attribute('raven_content_switch_button', 'class', 'raven-content-switch-button');
		$this->add_render_attribute('raven_content_switch_button', 'class', $default_state);

		if ( 'pill' === $switch_button_type ) {
			$this->render_pill( $settings, $primary_is_default, $secondary_is_default );
			return;
		}
	?>
		<div class="raven-content-toggle-switcher">
			<div class="raven-content-switch-primary-label <?php echo esc_attr($primary_is_default); ?>">
				<<?php echo esc_attr( $label_tag ); ?>>
					<?php echo esc_html( __( $settings['primary_section_label'], 'jupiterx-core' ) ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- String from widget setting. ?>
				</<?php echo esc_attr( $label_tag ); ?>>
			</div>
			<div <?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor attribute string is safe.
					echo $this->get_render_attribute_string('raven_content_switch_button');
					?>>
				<label class="raven-content-switch-label">
					<input type="checkbox" <?php
													// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor attribute string is safe.
													echo $this->get_render_attribute_string('raven_content_switch_input');
													?>>
					<span class="raven-content-switch-input-control elementor-clickable"></span>
				</label>
			</div>
			<div class="raven-content-switch-secondary-label <?php echo esc_attr($secondary_is_default); ?>">
				<<?php echo esc_attr( $label_tag ); ?>>
					<?php echo esc_html( __( $settings['secondary_section_label'], 'jupiterx-core' ) ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- String from widget setting. ?>
				</<?php echo esc_attr( $label_tag ); ?>>
			</div>
		</div>
<?php
	}

	/**
	 * Renders the Pill switch: both labels inside it, over a sliding highlight.
	 *
	 * The checkbox covers the whole switch, so a click or the keyboard toggles it
	 * and the Content Switch script handles it like the default switch. Checked
	 * means the primary side, so it is printed checked for that side to keep the
	 * highlight still on load. Screen readers get a switch named after the
	 * primary label, on while that side shows; the visible labels repeat it, so
	 * they are hidden from them.
	 *
	 * @since 4.64.0
	 * @access private
	 *
	 * @param array  $settings             Widget settings.
	 * @param string $primary_is_default   `selected` when the primary side shows first.
	 * @param string $secondary_is_default `selected` when the secondary side shows first.
	 */
	private function render_pill( $settings, $primary_is_default, $secondary_is_default ) {
		// Labels go through __() like the default switch, so translations apply to both. An empty
		// label stays empty (__( '' ) can return the translation file's header).
		$primary_label   = '' === (string) $settings['primary_section_label'] ? '' : __( $settings['primary_section_label'], 'jupiterx-core' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- String from widget setting.
		$secondary_label = '' === (string) $settings['secondary_section_label'] ? '' : __( $settings['secondary_section_label'], 'jupiterx-core' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- String from widget setting.
		$label_tag       = Utils::validate_html_tag( $settings['label_html_tag'] );

		// Named by both labels ("Monthly / Yearly"), so an empty first label still leaves a name and
		// the second option is read out too. Checked (on) means the first label.
		$name = implode( ' / ', array_filter( [ trim( $primary_label ), trim( $secondary_label ) ], 'strlen' ) );

		$this->add_render_attribute( 'raven_content_switch_input', [
			'role' => 'switch',
			'aria-label' => '' !== $name ? $name : esc_html__( 'Content switch', 'jupiterx-core' ),
		] );

		if ( $primary_is_default ) {
			$this->add_render_attribute( 'raven_content_switch_input', 'checked', 'checked' );
		}
		?>
		<div class="raven-content-toggle-switcher">
			<div <?php echo $this->get_render_attribute_string( 'raven_content_switch_button' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<input type="checkbox" <?php echo $this->get_render_attribute_string( 'raven_content_switch_input' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<span class="raven-content-switch-input-control elementor-clickable"></span>
				<div class="raven-content-switch-primary-label <?php echo esc_attr( $primary_is_default ); ?>" aria-hidden="true">
					<<?php echo esc_attr( $label_tag ); ?>><?php echo esc_html( $primary_label ); ?></<?php echo esc_attr( $label_tag ); ?>>
				</div>
				<div class="raven-content-switch-secondary-label <?php echo esc_attr( $secondary_is_default ); ?>" aria-hidden="true">
					<<?php echo esc_attr( $label_tag ); ?>><?php echo esc_html( $secondary_label ); ?></<?php echo esc_attr( $label_tag ); ?>>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get template content from frontend of elementor.
	 *
	 * @param $id
	 *
	 * @return void
	 */
	public function get_template_content($id)
	{
		$frontend = Plugin::instance()->frontend;

		if ( ! \JupiterX_Core\Raven\Utils::can_render_post( (int) $id ) ) {
			return;
		}

		echo $frontend->get_builder_content_for_display((int) $id, true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
