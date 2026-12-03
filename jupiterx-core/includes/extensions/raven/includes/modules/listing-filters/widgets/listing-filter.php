<?php
/**
 * Listing Filter widget: taxonomy or custom-field choices.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Filters\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use JupiterX_Core\Raven\Modules\Listing_Filters\Classes\Filters_Manager;

/**
 * Checkboxes, radio buttons, a select or buttons built from terms or field values.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Listing_Filter extends Base_Filter {

	/**
	 * Most options a custom-field filter reads from stored values.
	 */
	const MAX_DB_VALUES = 200;

	/**
	 * ACF choices by meta key, for this request.
	 *
	 * @var array<string, array<string, string>>
	 */
	private $acf_choices = [];

	public function get_name() {
		return 'raven-listing-filter';
	}

	public function get_title() {
		return esc_html__( 'Listing Filter', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-listing-filter';
	}

	protected function get_filter_type() {
		return 'choices';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_filter',
			[ 'label' => esc_html__( 'Filter', 'jupiterx-core' ) ]
		);

		$this->register_label_controls();

		$this->add_control(
			'source',
			[
				'label'   => esc_html__( 'Filter by', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'taxonomy',
				'options' => [
					'taxonomy' => esc_html__( 'Taxonomy', 'jupiterx-core' ),
					'meta'     => esc_html__( 'Custom field', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'taxonomy',
			[
				'label'     => esc_html__( 'Taxonomy', 'jupiterx-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'category',
				'options'   => $this->get_taxonomy_options(),
				'condition' => [ 'source' => 'taxonomy' ],
			]
		);

		$this->add_control(
			'meta_key',
			[
				'label'       => esc_html__( 'Field name', 'jupiterx-core' ),
				'description' => esc_html__( 'The ACF field name or meta key.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => [ 'source' => 'meta' ],
			]
		);

		$this->add_control(
			'ui',
			[
				'label'   => esc_html__( 'Show as', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'checkboxes',
				'options' => [
					'checkboxes' => esc_html__( 'Checkboxes', 'jupiterx-core' ),
					'radio'      => esc_html__( 'Radio buttons', 'jupiterx-core' ),
					'select'     => esc_html__( 'Dropdown', 'jupiterx-core' ),
					'buttons'    => esc_html__( 'Buttons', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'buttons_multiple',
			[
				'label'        => esc_html__( 'Allow several', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => [ 'ui' => 'buttons' ],
			]
		);

		$this->add_control(
			'logic',
			[
				'label'      => esc_html__( 'Show items that match', 'jupiterx-core' ),
				'type'       => Controls_Manager::SELECT,
				'default'    => 'any',
				'options'    => [
					'any' => esc_html__( 'Any selected value', 'jupiterx-core' ),
					'all' => esc_html__( 'All selected values', 'jupiterx-core' ),
				],
				'conditions' => $this->get_multiple_conditions(),
			]
		);

		$this->add_control(
			'meta_compare',
			[
				'label'       => esc_html__( 'Field stores', 'jupiterx-core' ),
				'description' => esc_html__( 'Use "Several values" for checkbox and multi-select fields.', 'jupiterx-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'equal',
				'options'     => [
					'equal'    => esc_html__( 'One value', 'jupiterx-core' ),
					'contains' => esc_html__( 'Several values', 'jupiterx-core' ),
					'like'     => esc_html__( 'Text containing the value', 'jupiterx-core' ),
				],
				'condition'   => [ 'source' => 'meta' ],
			]
		);

		$this->add_control(
			'options_source',
			[
				'label'     => esc_html__( 'Options', 'jupiterx-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'manual',
				'options'   => [
					'manual' => esc_html__( 'Enter manually', 'jupiterx-core' ),
					'field'  => esc_html__( 'From the ACF field choices', 'jupiterx-core' ),
					'values' => esc_html__( 'From saved values', 'jupiterx-core' ),
				],
				'condition' => [ 'source' => 'meta' ],
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'value',
			[
				'label' => esc_html__( 'Value', 'jupiterx-core' ),
				'type'  => Controls_Manager::TEXT,
			]
		);

		$repeater->add_control(
			'label',
			[
				'label' => esc_html__( 'Label', 'jupiterx-core' ),
				'type'  => Controls_Manager::TEXT,
			]
		);

		$this->add_control(
			'options',
			[
				'label'       => esc_html__( 'Options', 'jupiterx-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ label || value }}}',
				'default'     => [],
				'condition'   => [
					'source'         => 'meta',
					'options_source' => 'manual',
				],
			]
		);

		$this->add_control(
			'hide_empty',
			[
				'label'        => esc_html__( 'Hide empty terms', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => [ 'source' => 'taxonomy' ],
			]
		);

		$this->add_control(
			'show_hierarchy',
			[
				'label'        => esc_html__( 'Show hierarchy', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => [ 'source' => 'taxonomy' ],
			]
		);

		$this->add_control(
			'terms_orderby',
			[
				'label'     => esc_html__( 'Order terms by', 'jupiterx-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'name',
				'options'   => [
					'name'       => esc_html__( 'Name', 'jupiterx-core' ),
					'count'      => esc_html__( 'Count', 'jupiterx-core' ),
					'term_order' => esc_html__( 'Term order', 'jupiterx-core' ),
					'term_id'    => esc_html__( 'ID', 'jupiterx-core' ),
				],
				'condition' => [ 'source' => 'taxonomy' ],
			]
		);

		$this->add_control(
			'show_count',
			[
				'label'        => esc_html__( 'Show count', 'jupiterx-core' ),
				'description'  => esc_html__( 'Number of published items per term.', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => [ 'source' => 'taxonomy' ],
			]
		);

		$this->add_control(
			'all_label',
			[
				'label'       => esc_html__( '"All" option', 'jupiterx-core' ),
				'description' => esc_html__( 'Leave empty to hide it. For a dropdown this is the placeholder.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'All', 'jupiterx-core' ),
				'condition'   => [ 'ui!' => 'checkboxes' ],
			]
		);

		$this->register_target_controls();

		$this->end_controls_section();

		$this->register_label_style_controls();
		$this->register_options_style_controls( [ 'ui' => [ 'checkboxes', 'radio' ] ] );
		$this->register_field_style_controls( 'select', esc_html__( 'Dropdown', 'jupiterx-core' ), '.jupiterx-listing-filter__select', [ 'ui' => 'select' ] );
		$this->register_buttons_style_controls();
	}

	/**
	 * Conditions under which several values can be selected.
	 *
	 * @return array
	 */
	private function get_multiple_conditions() {
		return [
			'relation' => 'or',
			'terms'    => [
				[
					'name'  => 'ui',
					'value' => 'checkboxes',
				],
				[
					'relation' => 'and',
					'terms'    => [
						[
							'name'  => 'ui',
							'value' => 'buttons',
						],
						[
							'name'  => 'buttons_multiple',
							'value' => 'yes',
						],
					],
				],
			],
		];
	}

	private function register_buttons_style_controls() {
		$this->start_controls_section(
			'section_buttons_style',
			[
				'label'     => esc_html__( 'Buttons', 'jupiterx-core' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [ 'ui' => 'buttons' ],
			]
		);

		$selector = '{{WRAPPER}} .jupiterx-listing-filter__button';

		$this->add_responsive_control(
			'buttons_gap',
			[
				'label'      => esc_html__( 'Gap', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ '{{WRAPPER}} .jupiterx-listing-filter__buttons' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'buttons_typography',
				'selector' => $selector,
			]
		);

		$this->start_controls_tabs( 'buttons_tabs' );

		foreach ( [
			'normal' => [ esc_html__( 'Normal', 'jupiterx-core' ), $selector ],
			'active' => [ esc_html__( 'Active', 'jupiterx-core' ), $selector . '.is-active, ' . $selector . ':hover' ],
		] as $state => $data ) {
			$this->start_controls_tab( 'buttons_tab_' . $state, [ 'label' => $data[0] ] );

			$this->add_control(
				'buttons_' . $state . '_color',
				[
					'label'     => esc_html__( 'Text color', 'jupiterx-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $data[1] => 'color: {{VALUE}};' ],
				]
			);

			$this->add_control(
				'buttons_' . $state . '_background',
				[
					'label'     => esc_html__( 'Background color', 'jupiterx-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $data[1] => 'background-color: {{VALUE}};' ],
				]
			);

			$this->add_control(
				'buttons_' . $state . '_border_color',
				[
					'label'     => esc_html__( 'Border color', 'jupiterx-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $data[1] => 'border-color: {{VALUE}};' ],
				]
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => 'buttons_border',
				'selector'  => $selector,
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'buttons_radius',
			[
				'label'      => esc_html__( 'Border radius', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors'  => [ $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'buttons_padding',
			[
				'label'      => esc_html__( 'Padding', 'jupiterx-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @return array<string, string>
	 */
	private function get_taxonomy_options() {
		$options = [];

		foreach ( get_taxonomies( [ 'public' => true ], 'objects' ) as $taxonomy ) {
			$options[ $taxonomy->name ] = $taxonomy->label;
		}

		return $options;
	}

	/**
	 * Whether several values can be selected with the current settings.
	 *
	 * @param array $settings Widget settings.
	 * @return bool
	 */
	private function is_multiple( array $settings ) {
		$ui = ! empty( $settings['ui'] ) ? $settings['ui'] : 'checkboxes';

		return 'checkboxes' === $ui || ( 'buttons' === $ui && ! empty( $settings['buttons_multiple'] ) );
	}

	public function get_query_clauses( $value ) {
		$settings = $this->get_settings();
		$values   = $this->get_applied_values( $settings, $value );
		$all      = $this->is_multiple( $settings ) && ! empty( $settings['logic'] ) && 'all' === $settings['logic'];

		if ( empty( $values ) ) {
			return [];
		}

		if ( 'meta' === $settings['source'] ) {
			return $this->get_meta_clauses( $settings, $values, $all );
		}

		return [
			'tax_query' => [
				[
					'taxonomy' => $settings['taxonomy'],
					'field'    => 'term_id',
					'terms'    => array_map( 'intval', $values ),
					'operator' => $all ? 'AND' : 'IN',
				],
			],
		];
	}

	/**
	 * Request values this filter applies: only values it offers (terms of its taxonomy,
	 * configured or saved field values), then at most the value cap, in request order.
	 *
	 * The same values drive the query and the checked state, so the UI shows what applies.
	 *
	 * @param array  $settings Widget settings.
	 * @param string $value    Request value.
	 * @return string[]
	 */
	protected function get_applied_values( array $settings, $value ) {
		$values = array_values( array_unique( Filters_Manager::split_values( $value ) ) );
		$max    = $this->is_multiple( $settings ) ? Filters_Manager::get_max_values() : 1;

		if ( empty( $values ) ) {
			return [];
		}

		if ( 'meta' === $settings['source'] ) {
			$valid = wp_list_pluck( $this->get_meta_options( $settings ), 'value' );
		} else {
			$valid = $this->get_valid_term_ids( $settings, $values );
		}

		return array_slice( array_values( array_intersect( $values, $valid ) ), 0, $max );
	}

	/**
	 * IDs (as strings) among the requested values that are terms of the filter's taxonomy.
	 *
	 * @param array    $settings Widget settings.
	 * @param string[] $values   Requested values.
	 * @return string[]
	 */
	private function get_valid_term_ids( array $settings, array $values ) {
		$taxonomy = ! empty( $settings['taxonomy'] ) ? $settings['taxonomy'] : '';
		$term_ids = array_values( array_filter( array_map( 'absint', $values ) ) );

		if ( ! taxonomy_exists( $taxonomy ) || empty( $term_ids ) ) {
			return [];
		}

		$term_ids = get_terms(
			[
				'taxonomy'   => $taxonomy,
				'include'    => $term_ids,
				'hide_empty' => false,
				'fields'     => 'ids',
			]
		);

		return is_wp_error( $term_ids ) ? [] : array_map( 'strval', $term_ids );
	}

	/**
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 *
	 * @param array    $settings Widget settings.
	 * @param string[] $values   Selected values.
	 * @param bool     $all      Whether every value must match.
	 * @return array
	 */
	private function get_meta_clauses( array $settings, array $values, $all ) {
		$key = ! empty( $settings['meta_key'] ) ? trim( $settings['meta_key'] ) : '';

		if ( '' === $key ) {
			return [];
		}

		$compare = ! empty( $settings['meta_compare'] ) ? $settings['meta_compare'] : 'equal';

		if ( 'equal' === $compare && ! $all ) {
			return [
				'meta_query' => [ // phpcs:ignore WordPress.DB.SlowDBQuery
					[
						'key'     => $key,
						'value'   => count( $values ) > 1 ? $values : $values[0],
						'compare' => count( $values ) > 1 ? 'IN' : '=',
					],
				],
			];
		}

		$group = [ 'relation' => $all ? 'AND' : 'OR' ];

		foreach ( $values as $item ) {
			$group[] = [
				'key'     => $key,
				// Serialized arrays (ACF checkbox, multi-select) store each value in quotes.
				'value'   => 'contains' === $compare ? '"' . $item . '"' : $item,
				'compare' => 'equal' === $compare ? '=' : 'LIKE',
			];
		}

		return [ 'meta_query' => [ $group ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * Options to show: value, label, depth and count.
	 *
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 *
	 * @param array $settings Widget settings.
	 * @return array<int, array{value: string, label: string, depth: int, count: int|null}>
	 */
	protected function get_options( array $settings ) {
		if ( 'meta' === $settings['source'] ) {
			return $this->get_meta_options( $settings );
		}

		$taxonomy = ! empty( $settings['taxonomy'] ) ? $settings['taxonomy'] : '';

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return [];
		}

		$terms = get_terms(
			[
				'taxonomy'   => $taxonomy,
				'hide_empty' => ! empty( $settings['hide_empty'] ),
				'orderby'    => ! empty( $settings['terms_orderby'] ) ? $settings['terms_orderby'] : 'name',
				'order'      => 'count' === $settings['terms_orderby'] ? 'DESC' : 'ASC',
			]
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return [];
		}

		if ( ! empty( $settings['show_hierarchy'] ) && is_taxonomy_hierarchical( $taxonomy ) ) {
			$terms = $this->sort_terms_hierarchically( $terms );
		}

		$options = [];

		foreach ( $terms as $term ) {
			$options[] = [
				'value' => (string) $term->term_id,
				'label' => $term->name,
				'depth' => isset( $term->jx_depth ) ? (int) $term->jx_depth : 0,
				'count' => (int) $term->count,
			];
		}

		return $options;
	}

	/**
	 * Order terms parent-first and record their depth.
	 *
	 * @param \WP_Term[] $terms Terms.
	 * @return \WP_Term[]
	 */
	private function sort_terms_hierarchically( array $terms ) {
		$children = [];
		$ids      = wp_list_pluck( $terms, 'term_id' );

		foreach ( $terms as $term ) {
			$parent = in_array( $term->parent, $ids, true ) ? $term->parent : 0;

			$children[ $parent ][] = $term;
		}

		$sorted = [];
		$walk   = function ( $parent, $depth ) use ( &$walk, &$sorted, $children ) {
			if ( empty( $children[ $parent ] ) ) {
				return;
			}

			foreach ( $children[ $parent ] as $term ) {
				$term->jx_depth = $depth;
				$sorted[]       = $term;

				$walk( $term->term_id, $depth + 1 );
			}
		};

		$walk( 0, 0 );

		return $sorted;
	}

	/**
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 *
	 * @param array $settings Widget settings.
	 * @return array
	 */
	private function get_meta_options( array $settings ) {
		$source  = ! empty( $settings['options_source'] ) ? $settings['options_source'] : 'manual';
		$choices = [];

		if ( 'manual' === $source && ! empty( $settings['options'] ) ) {
			foreach ( $settings['options'] as $option ) {
				$value = isset( $option['value'] ) ? (string) $option['value'] : '';

				if ( '' !== $value ) {
					$choices[ $value ] = '' !== (string) $option['label'] ? $option['label'] : $value;
				}
			}
		}

		if ( 'field' === $source && ! empty( $settings['meta_key'] ) ) {
			$choices = $this->get_acf_choices( trim( $settings['meta_key'] ) );
		}

		if ( 'values' === $source && ! empty( $settings['meta_key'] ) ) {
			foreach ( $this->get_saved_values( $settings['meta_key'] ) as $value ) {
				$choices[ $value ] = $value;
			}
		}

		$options = [];

		foreach ( $choices as $value => $label ) {
			$options[] = [
				'value' => (string) $value,
				'label' => (string) $label,
				'depth' => 0,
				'count' => null,
			];
		}

		return $options;
	}

	/**
	 * Choices of the ACF field saved under a meta key.
	 *
	 * ACF finds a field by name in any field group and returns the first match, which can be
	 * a field without choices (such as a text field of another post type with the same name).
	 * It doesn't find a sub-field of a Group field, saved as "group_sub", by name at all.
	 * So try the field keys ACF saves next to the values ("_{meta key}") first, then the
	 * field ACF finds by name, then the other fields with that name.
	 *
	 * @param string $meta_key Meta key or ACF field name.
	 * @return array<string, string>
	 */
	private function get_acf_choices( $meta_key ) {
		if ( '' === $meta_key || ! function_exists( 'acf_get_field' ) ) {
			return [];
		}

		if ( isset( $this->acf_choices[ $meta_key ] ) ) {
			return $this->acf_choices[ $meta_key ];
		}

		$choices = [];

		foreach ( array_merge( $this->get_acf_field_keys( $meta_key ), [ $meta_key ] ) as $selector ) {
			$choices = $this->get_field_choices( acf_get_field( $selector ) );

			if ( ! empty( $choices ) ) {
				break;
			}
		}

		if ( empty( $choices ) && function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' ) ) {
			foreach ( acf_get_field_groups() as $group ) {
				foreach ( (array) acf_get_fields( $group ) as $field ) {
					if ( isset( $field['name'] ) && $meta_key === $field['name'] ) {
						$choices = $this->get_field_choices( $field );
					}

					if ( ! empty( $choices ) ) {
						break 2;
					}
				}
			}
		}

		$this->acf_choices[ $meta_key ] = $choices;

		return $choices;
	}

	/**
	 * ACF field keys saved next to the values of a meta key, most used first.
	 *
	 * @param string $meta_key Meta key.
	 * @return string[]
	 */
	private function get_acf_field_keys( $meta_key ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Field references for a filter; cached per request in get_acf_choices().
		return (array) $wpdb->get_col(
			$wpdb->prepare(
				"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s GROUP BY meta_value ORDER BY COUNT(*) DESC LIMIT 3",
				'_' . $meta_key,
				$wpdb->esc_like( 'field_' ) . '%'
			)
		);
	}

	/**
	 * Value => label choices of an ACF field, with select option groups flattened.
	 *
	 * @param array|false $field ACF field.
	 * @return array<string, string>
	 */
	private function get_field_choices( $field ) {
		if ( empty( $field['choices'] ) || ! is_array( $field['choices'] ) ) {
			return [];
		}

		$choices = [];

		foreach ( $field['choices'] as $value => $label ) {
			if ( is_array( $label ) ) {
				$choices += $label;
				continue;
			}

			$choices[ $value ] = $label;
		}

		return $choices;
	}

	/**
	 * Distinct saved values of a meta key on published posts.
	 *
	 * @param string $meta_key Meta key.
	 * @return string[]
	 */
	private function get_saved_values( $meta_key ) {
		global $wpdb;

		$cache_key = 'jx_listing_values_' . md5( $meta_key );
		$values    = wp_cache_get( $cache_key, 'jupiterx_listings' );

		if ( false === $values ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Distinct values for a filter; cached below.
			$values = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish' AND pm.meta_value <> '' LIMIT %d",
					$meta_key,
					self::MAX_DB_VALUES
				)
			);

			$values = array_values( array_filter( (array) $values, 'is_string' ) );
			$values = array_filter(
				$values,
				function ( $value ) {
					return ! is_serialized( $value );
				}
			);

			natcasesort( $values );
			$values = array_values( $values );

			wp_cache_set( $cache_key, $values, 'jupiterx_listings', HOUR_IN_SECONDS );
		}

		return $values;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$options  = $this->get_options( $settings );
		$ui       = ! empty( $settings['ui'] ) ? $settings['ui'] : 'checkboxes';
		$selected = $this->get_applied_values( $settings, $this->get_request_value() );

		if ( empty( $options ) && ! $this->is_editor_preview() ) {
			return;
		}

		$this->render_wrapper_start(
			[
				'ui'       => $ui,
				'multiple' => $this->is_multiple( $settings ),
			],
			[ 'jupiterx-listing-filter--' . $ui ]
		);

		$method = 'render_' . $ui;

		if ( method_exists( $this, $method ) ) {
			$this->$method( $settings, $options, $selected );
		}

		$this->render_wrapper_end();
	}

	/**
	 * @return bool
	 */
	private function is_editor_preview() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	/**
	 * Label with the optional count.
	 *
	 * @param array $settings Widget settings.
	 * @param array $option   Option.
	 * @return string
	 */
	private function get_option_label_html( array $settings, array $option ) {
		$html = '<span class="jupiterx-listing-filter__option-label">' . esc_html( $option['label'] ) . '</span>';

		if ( ! empty( $settings['show_count'] ) && null !== $option['count'] ) {
			$html .= ' <span class="jupiterx-listing-filter__count">(' . esc_html( number_format_i18n( $option['count'] ) ) . ')</span>';
		}

		return $html;
	}

	protected function render_checkboxes( array $settings, array $options, array $selected ) {
		$this->render_inputs( 'checkbox', $settings, $options, $selected );
	}

	protected function render_radio( array $settings, array $options, array $selected ) {
		if ( '' !== (string) $settings['all_label'] ) {
			array_unshift(
				$options,
				[
					'value' => '',
					'label' => $settings['all_label'],
					'depth' => 0,
					'count' => null,
				]
			);

			if ( empty( $selected ) ) {
				$selected = [ '' ];
			}
		}

		$this->render_inputs( 'radio', $settings, $options, $selected );
	}

	private function render_inputs( $type, array $settings, array $options, array $selected ) {
		$name = 'jxf-' . $this->get_id();

		echo '<ul class="jupiterx-listing-filter__options"' . $this->get_group_attributes( 'radio' === $type ? 'radiogroup' : 'group' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_group_attributes().

		foreach ( $options as $option ) {
			printf(
				'<li class="jupiterx-listing-filter__item" style="--jx-depth:%1$d"><label class="jupiterx-listing-filter__option"><input type="%2$s" name="%3$s" value="%4$s"%5$s> %6$s</label></li>',
				(int) $option['depth'],
				esc_attr( $type ),
				esc_attr( $name ),
				esc_attr( $option['value'] ),
				in_array( $option['value'], $selected, true ) ? ' checked' : '',
				$this->get_option_label_html( $settings, $option ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_option_label_html().
			);
		}

		echo '</ul>';
	}

	protected function render_select( array $settings, array $options, array $selected ) {
		$label = ! empty( $settings['label'] ) ? $settings['label'] : $this->get_title();

		echo '<select class="jupiterx-listing-filter__select" aria-label="' . esc_attr( wp_strip_all_tags( $label ) ) . '">';
		echo '<option value="">' . esc_html( $settings['all_label'] ) . '</option>';

		foreach ( $options as $option ) {
			$text = str_repeat( '— ', (int) $option['depth'] ) . $option['label'];

			if ( ! empty( $settings['show_count'] ) && null !== $option['count'] ) {
				$text .= ' (' . number_format_i18n( $option['count'] ) . ')';
			}

			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $option['value'] ),
				in_array( $option['value'], $selected, true ) ? ' selected' : '',
				esc_html( $text )
			);
		}

		echo '</select>';
	}

	protected function render_buttons( array $settings, array $options, array $selected ) {
		echo '<div class="jupiterx-listing-filter__buttons"' . $this->get_group_attributes() . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_group_attributes().

		if ( '' !== (string) $settings['all_label'] ) {
			printf(
				'<button type="button" class="jupiterx-listing-filter__button jupiterx-listing-filter__button--all%1$s" data-value="" aria-pressed="%2$s">%3$s</button>',
				empty( $selected ) ? ' is-active' : '',
				empty( $selected ) ? 'true' : 'false',
				esc_html( $settings['all_label'] )
			);
		}

		foreach ( $options as $option ) {
			$active = in_array( $option['value'], $selected, true );

			printf(
				'<button type="button" class="jupiterx-listing-filter__button%1$s" data-value="%2$s" aria-pressed="%3$s">%4$s</button>',
				$active ? ' is-active' : '',
				esc_attr( $option['value'] ),
				$active ? 'true' : 'false',
				$this->get_option_label_html( $settings, $option ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_option_label_html().
			);
		}

		echo '</div>';
	}
}
