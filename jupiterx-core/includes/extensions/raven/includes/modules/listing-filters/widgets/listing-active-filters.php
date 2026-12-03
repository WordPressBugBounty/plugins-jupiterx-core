<?php
/**
 * Active Filters widget: removable chips for the filters in use.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;

/**
 * Lists the active filters of a grid. The chips are built in the browser from each filter's state.
 */
class Listing_Active_Filters extends Base_Filter {

	public function get_name() {
		return 'raven-listing-active-filters';
	}

	public function get_title() {
		return esc_html__( 'Active Filters', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-listing-active-filters';
	}

	protected function get_filter_type() {
		return 'active';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_active',
			[ 'label' => esc_html__( 'Active Filters', 'jupiterx-core' ) ]
		);

		$this->register_label_controls();

		$this->add_control(
			'clear_text',
			[
				'label'       => esc_html__( '"Clear all" text', 'jupiterx-core' ),
				'description' => esc_html__( 'Leave empty to hide it.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Clear all', 'jupiterx-core' ),
			]
		);

		$this->register_target_controls( false );

		$this->end_controls_section();

		$this->register_label_style_controls();

		$this->start_controls_section(
			'section_chips_style',
			[
				'label' => esc_html__( 'Chips', 'jupiterx-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$selector = '{{WRAPPER}} .jupiterx-listing-filter__chip';

		$this->add_responsive_control(
			'chips_gap',
			[
				'label'      => esc_html__( 'Gap', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ '{{WRAPPER}} .jupiterx-listing-filter__chips' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'chips_typography',
				'selector' => $selector,
			]
		);

		$this->add_control(
			'chips_color',
			[
				'label'     => esc_html__( 'Text color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'chips_background',
			[
				'label'     => esc_html__( 'Background color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'chips_border',
				'selector' => $selector,
			]
		);

		$this->add_responsive_control(
			'chips_radius',
			[
				'label'      => esc_html__( 'Border radius', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors'  => [ $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_button_style_controls( 'clear', esc_html__( '"Clear all" button', 'jupiterx-core' ), [ 'clear_text!' => '' ] );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$editor = \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();

		$this->render_wrapper_start(
			[
				'clearText'  => (string) $settings['clear_text'],
				/* translators: %s: active filter, such as "City: Paris". */
				'removeText' => __( 'Remove %s', 'jupiterx-core' ),
			],
			[ $editor ? 'is-editor' : 'is-empty' ]
		);

		echo '<div class="jupiterx-listing-filter__chips" aria-live="polite">';

		// The chips are added by the front-end script: show where they go in the editor.
		if ( $editor ) {
			echo '<span class="jupiterx-listing-filter__placeholder">' . esc_html__( 'Active filters appear here.', 'jupiterx-core' ) . '</span>';

			// Preview of the "Clear all" button, so its style can be set in the editor.
			if ( '' !== (string) $settings['clear_text'] ) {
				echo '<button type="button" class="jupiterx-listing-filter__clear" tabindex="-1">' . esc_html( $settings['clear_text'] ) . '</button>';
			}
		}

		echo '</div>';

		$this->render_wrapper_end();
	}
}
