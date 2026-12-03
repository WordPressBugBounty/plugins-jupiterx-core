<?php
/**
 * Sort Filter widget: lets visitors change a Loop Grid's order.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * A dropdown or radio list of sort options defined in the editor.
 */
class Listing_Sort_Filter extends Base_Filter {

	public function get_name() {
		return 'raven-listing-sort-filter';
	}

	public function get_title() {
		return esc_html__( 'Sort Filter', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-listing-sort-filter';
	}

	protected function get_filter_type() {
		return 'sort';
	}

	/**
	 * Allowed orderby values.
	 *
	 * @return array<string, string>
	 */
	private function get_orderby_options() {
		return [
			'date'           => esc_html__( 'Date', 'jupiterx-core' ),
			'title'          => esc_html__( 'Title', 'jupiterx-core' ),
			'menu_order'     => esc_html__( 'Menu order', 'jupiterx-core' ),
			'modified'       => esc_html__( 'Last modified', 'jupiterx-core' ),
			'comment_count'  => esc_html__( 'Comment count', 'jupiterx-core' ),
			'rand'           => esc_html__( 'Random', 'jupiterx-core' ),
			'meta_value'     => esc_html__( 'Custom field (alphabetical)', 'jupiterx-core' ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value_num' => esc_html__( 'Custom field (numeric)', 'jupiterx-core' ),
		];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_filter',
			[ 'label' => esc_html__( 'Filter', 'jupiterx-core' ) ]
		);

		$this->register_label_controls();

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			[
				'label' => esc_html__( 'Label', 'jupiterx-core' ),
				'type'  => Controls_Manager::TEXT,
			]
		);

		$repeater->add_control(
			'orderby',
			[
				'label'   => esc_html__( 'Order by', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => $this->get_orderby_options(),
			]
		);

		$repeater->add_control(
			'meta_key',
			[
				'label'     => esc_html__( 'Field name', 'jupiterx-core' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => [ 'orderby' => [ 'meta_value', 'meta_value_num' ] ],
			]
		);

		$repeater->add_control(
			'order',
			[
				'label'     => esc_html__( 'Order', 'jupiterx-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'DESC',
				'options'   => [
					'ASC'  => esc_html__( 'Ascending', 'jupiterx-core' ),
					'DESC' => esc_html__( 'Descending', 'jupiterx-core' ),
				],
				'condition' => [ 'orderby!' => 'rand' ],
			]
		);

		$this->add_control(
			'sort_options',
			[
				'label'       => esc_html__( 'Sort options', 'jupiterx-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [
					[
						'title'   => esc_html__( 'Newest', 'jupiterx-core' ),
						'orderby' => 'date',
						'order'   => 'DESC',
					],
					[
						'title'   => esc_html__( 'Title A–Z', 'jupiterx-core' ),
						'orderby' => 'title',
						'order'   => 'ASC',
					],
				],
			]
		);

		$this->add_control(
			'ui',
			[
				'label'   => esc_html__( 'Show as', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'select',
				'options' => [
					'select' => esc_html__( 'Dropdown', 'jupiterx-core' ),
					'radio'  => esc_html__( 'Radio buttons', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'placeholder',
			[
				'label'       => esc_html__( 'Placeholder', 'jupiterx-core' ),
				'description' => esc_html__( 'First dropdown entry, keeps the grid\'s own order.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Sort by', 'jupiterx-core' ),
				'condition'   => [ 'ui' => 'select' ],
			]
		);

		$this->register_target_controls();

		$this->end_controls_section();

		$this->register_label_style_controls();
		$this->register_field_style_controls( 'select', esc_html__( 'Dropdown', 'jupiterx-core' ), '.jupiterx-listing-filter__select', [ 'ui' => 'select' ] );
		$this->register_options_style_controls( [ 'ui' => 'radio' ], '' );
	}

	public function get_query_clauses( $value ) {
		$options = $this->get_settings( 'sort_options' );
		$index   = is_numeric( $value ) ? (int) $value : -1;

		if ( ! is_array( $options ) || ! isset( $options[ $index ] ) ) {
			return [];
		}

		$option  = $options[ $index ];
		$orderby = isset( $option['orderby'] ) && array_key_exists( $option['orderby'], $this->get_orderby_options() ) ? $option['orderby'] : 'date';
		$args    = [
			'orderby' => $orderby,
			'order'   => isset( $option['order'] ) && 'ASC' === $option['order'] ? 'ASC' : 'DESC',
		];

		if ( in_array( $orderby, [ 'meta_value', 'meta_value_num' ], true ) ) {
			if ( empty( $option['meta_key'] ) ) {
				return [];
			}

			$args['meta_key'] = trim( $option['meta_key'] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		}

		return [ 'args' => $args ];
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$options  = is_array( $settings['sort_options'] ) ? $settings['sort_options'] : [];
		$current  = $this->get_request_value();
		$ui       = ! empty( $settings['ui'] ) ? $settings['ui'] : 'select';

		if ( empty( $options ) ) {
			return;
		}

		$this->render_wrapper_start( [ 'ui' => $ui ], [ 'jupiterx-listing-filter--' . $ui ] );

		if ( 'radio' === $ui ) {
			echo '<ul class="jupiterx-listing-filter__options"' . $this->get_group_attributes( 'radiogroup' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_group_attributes().

			foreach ( $options as $index => $option ) {
				printf(
					'<li class="jupiterx-listing-filter__item"><label class="jupiterx-listing-filter__option"><input type="radio" name="%1$s" value="%2$d"%3$s> <span class="jupiterx-listing-filter__option-label">%4$s</span></label></li>',
					esc_attr( 'jxf-' . $this->get_id() ),
					(int) $index,
					(string) $index === $current ? ' checked' : '',
					esc_html( $option['title'] )
				);
			}

			echo '</ul>';
		} else {
			echo '<select class="jupiterx-listing-filter__select" aria-label="' . esc_attr( ! empty( $settings['label'] ) ? wp_strip_all_tags( $settings['label'] ) : $settings['placeholder'] ) . '">';

			if ( '' !== (string) $settings['placeholder'] ) {
				echo '<option value="">' . esc_html( $settings['placeholder'] ) . '</option>';
			}

			foreach ( $options as $index => $option ) {
				printf(
					'<option value="%1$d"%2$s>%3$s</option>',
					(int) $index,
					(string) $index === $current ? ' selected' : '',
					esc_html( $option['title'] )
				);
			}

			echo '</select>';
		}

		$this->render_wrapper_end();
	}
}
