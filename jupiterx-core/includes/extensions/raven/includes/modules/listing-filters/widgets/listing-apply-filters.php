<?php
/**
 * Apply Filters widget: Apply and Reset buttons for Listing Filters.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;

/**
 * Applies filters set to wait for the button, and resets every filter of the grid.
 */
class Listing_Apply_Filters extends Base_Filter {

	public function get_name() {
		return 'raven-listing-apply-filters';
	}

	public function get_title() {
		return esc_html__( 'Apply Filters', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-listing-apply-filters';
	}

	protected function get_filter_type() {
		return 'apply';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_buttons',
			[ 'label' => esc_html__( 'Buttons', 'jupiterx-core' ) ]
		);

		$this->add_control(
			'show_apply',
			[
				'label'        => esc_html__( 'Apply button', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'apply_text',
			[
				'label'     => esc_html__( 'Apply text', 'jupiterx-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Apply filters', 'jupiterx-core' ),
				'condition' => [ 'show_apply' => 'yes' ],
			]
		);

		$this->add_control(
			'show_reset',
			[
				'label'        => esc_html__( 'Reset button', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'reset_text',
			[
				'label'     => esc_html__( 'Reset text', 'jupiterx-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Reset', 'jupiterx-core' ),
				'condition' => [ 'show_reset' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'align',
			[
				'label'     => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'flex-start' => [
						'title' => esc_html__( 'Left', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center'     => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-center',
					],
					'flex-end'   => [
						'title' => esc_html__( 'Right', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-right',
					],
					'stretch'    => [
						'title' => esc_html__( 'Justified', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-justify',
					],
				],
				'selectors' => [ '{{WRAPPER}} .jupiterx-listing-filter__actions' => 'justify-content: {{VALUE}};' ],
				'selectors_dictionary' => [
					'stretch' => 'stretch; --jx-action-grow: 1',
				],
			]
		);

		$this->register_target_controls( false );

		$this->end_controls_section();

		foreach ( [
			'apply' => esc_html__( 'Apply button', 'jupiterx-core' ),
			'reset' => esc_html__( 'Reset button', 'jupiterx-core' ),
		] as $button => $label ) {
			$this->register_button_style_controls( $button, $label, [ 'show_' . $button => 'yes' ] );
		}
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		if ( empty( $settings['show_apply'] ) && empty( $settings['show_reset'] ) ) {
			return;
		}

		$this->render_wrapper_start();

		echo '<div class="jupiterx-listing-filter__actions">';

		if ( ! empty( $settings['show_apply'] ) ) {
			echo '<button type="button" class="jupiterx-listing-filter__apply">' . esc_html( $settings['apply_text'] ) . '</button>';
		}

		if ( ! empty( $settings['show_reset'] ) ) {
			echo '<button type="button" class="jupiterx-listing-filter__reset">' . esc_html( $settings['reset_text'] ) . '</button>';
		}

		echo '</div>';

		$this->render_wrapper_end();
	}
}
