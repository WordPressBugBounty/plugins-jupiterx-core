<?php
/**
 * Field List widget (Jupiter X Listings).
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Fields\Widgets;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use JupiterX_Core\Raven\Base\Base_Widget;
use JupiterX_Core\Raven\Modules\Listing_Fields\Classes\Field_Value;

/**
 * Lists repeater rows or the values of a multi-value field, one item per row or value.
 *
 * Row text comes from a format with %sub_field% placeholders, e.g. "%day%: %hours%".
 */
class Field_List extends Base_Widget {

	public function get_name() {
		return 'raven-field-list';
	}

	public function get_title() {
		return esc_html__( 'Field List', 'jupiterx-core' );
	}

	public function get_icon() {
		return 'raven-element-icon raven-element-icon-price-list';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), [ 'listing', 'repeater', 'field', 'acf', 'list', 'checkbox' ] );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			[ 'label' => esc_html__( 'Field List', 'jupiterx-core' ) ]
		);

		$this->add_control(
			'field',
			[
				'label'       => esc_html__( 'Field name', 'jupiterx-core' ),
				'description' => esc_html__( 'The ACF field name or meta key.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
			]
		);

		$this->add_control(
			'source',
			[
				'label'   => esc_html__( 'Field of', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post',
				'options' => [
					'post' => esc_html__( 'Current post', 'jupiterx-core' ),
					'term' => esc_html__( 'Current term', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'list_type',
			[
				'label'   => esc_html__( 'Field holds', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'rows',
				'options' => [
					'rows'   => esc_html__( 'Repeater rows', 'jupiterx-core' ),
					'values' => esc_html__( 'Several values (checkbox, multi-select)', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'item_format',
			[
				'label'       => esc_html__( 'Item format', 'jupiterx-core' ),
				// translators: %sub_field_name%, %sub_field_name_url%, %label% and %value% are literal placeholders, not printf arguments.
				'description' => esc_html__( 'Repeater rows: %sub_field_name% for each sub-field, %sub_field_name_url% (the URL of an image or file). Several values: %label% or %value%. Basic HTML is allowed. Leave empty to show all sub-field values of a row, or the label of each value.', 'jupiterx-core' ), // phpcs:ignore WordPress.WP.I18n.UnorderedPlaceholdersText -- Literal placeholders shown to the user.
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => '',
				'rows'        => 3,
			]
		);

		$this->add_control(
			'show_labels',
			[
				'label'        => esc_html__( 'Use choice labels', 'jupiterx-core' ),
				'description'  => esc_html__( 'Show ACF choice labels instead of saved values, also for repeater sub-fields.', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			]
		);

		$this->add_control(
			'icon',
			[
				'label' => esc_html__( 'Icon', 'jupiterx-core' ),
				'type'  => Controls_Manager::ICONS,
			]
		);

		$this->add_control(
			'item_tag',
			[
				'label'   => esc_html__( 'HTML tag', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'ul',
				'options' => [
					'ul'  => esc_html__( 'List', 'jupiterx-core' ),
					'ol'  => esc_html__( 'Numbered list', 'jupiterx-core' ),
					'div' => 'div',
				],
			]
		);

		// Numbers for the numbered list as counters: the list is a flex box without list markers.
		// A separate style-only control, so the HTML tag setting stays available when rendering.
		$this->add_control(
			'numbered_list_style',
			[
				'type'      => Controls_Manager::HIDDEN,
				'default'   => 'counter',
				'selectors' => [
					'{{WRAPPER}} ol.jupiterx-field-list' => 'counter-reset: jupiterx-field-list;',
					'{{WRAPPER}} ol.jupiterx-field-list > .jupiterx-field-list__item' => 'counter-increment: jupiterx-field-list;',
					'{{WRAPPER}} ol.jupiterx-field-list > .jupiterx-field-list__item::before' => 'content: counter(jupiterx-field-list) ". "; margin-inline-end: 0.25em;',
				],
			]
		);

		$this->add_control(
			'delimiter',
			[
				'label'     => esc_html__( 'Separator', 'jupiterx-core' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => [ 'layout' => 'row' ],
			]
		);

		$this->add_control(
			'empty_text',
			[
				'label'       => esc_html__( 'Text when empty', 'jupiterx-core' ),
				'description' => esc_html__( 'Leave empty to show nothing.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
			]
		);

		$this->end_controls_section();

		$this->register_style_controls();
	}

	private function register_style_controls() {
		$this->start_controls_section(
			'section_list_style',
			[
				'label' => esc_html__( 'List', 'jupiterx-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'layout',
			[
				'label'     => esc_html__( 'Layout', 'jupiterx-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'column',
				'options'   => [
					'column' => esc_html__( 'Vertical', 'jupiterx-core' ),
					'row'    => esc_html__( 'Inline', 'jupiterx-core' ),
				],
				'selectors' => [
					'{{WRAPPER}} .jupiterx-field-list' => 'display: flex; flex-wrap: wrap; flex-direction: {{VALUE}}; margin: 0; padding: 0; list-style: none;',
				],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'      => esc_html__( 'Gap', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [ '{{WRAPPER}} .jupiterx-field-list' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'align',
			[
				'label'     => esc_html__( 'Alignment', 'jupiterx-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'flex-start' => [
						'title' => esc_html__( 'Start', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center'     => [
						'title' => esc_html__( 'Center', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-center',
					],
					'flex-end'   => [
						'title' => esc_html__( 'End', 'jupiterx-core' ),
						'icon'  => 'eicon-text-align-right',
					],
				],
				'selectors' => [ '{{WRAPPER}} .jupiterx-field-list' => 'align-items: {{VALUE}}; justify-content: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .jupiterx-field-list__item',
			]
		);

		$this->add_control(
			'text_color',
			[
				'label'     => esc_html__( 'Text color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .jupiterx-field-list__item' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'icon_heading',
			[
				'label'     => esc_html__( 'Icon', 'jupiterx-core' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label'     => esc_html__( 'Color', 'jupiterx-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .jupiterx-field-list__icon' => 'color: {{VALUE}};',
					'{{WRAPPER}} .jupiterx-field-list__icon svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Size', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'default'    => [
					'unit' => 'em',
					'size' => 1,
				],
				'selectors'  => [
					'{{WRAPPER}} .jupiterx-field-list__icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .jupiterx-field-list__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'icon_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'jupiterx-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'default'    => [
					'unit' => 'px',
					'size' => 8,
				],
				'selectors'  => [ '{{WRAPPER}} .jupiterx-field-list__icon' => 'margin-inline-end: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Text of each item. Items whose fields are all empty are left out.
	 *
	 * @param array $settings Widget settings.
	 * @return string[]
	 */
	protected function get_list_items( array $settings ) {
		$field   = trim( (string) $settings['field'] );
		$context = Field_Value::get_context( $settings['source'], $field );
		$format  = trim( (string) $settings['item_format'] );

		if ( '' === $field ) {
			return [];
		}

		if ( 'values' === $settings['list_type'] ) {
			return $this->get_value_items( $field, $context, $format, ! empty( $settings['show_labels'] ) );
		}

		$items      = [];
		$sub_fields = $this->get_sub_fields( $field, $context );

		foreach ( Field_Value::get_rows( $field, $context ) as $row ) {
			list( $replacements, $urls ) = $this->get_row_replacements( $row, $sub_fields, ! empty( $settings['show_labels'] ) );

			$item = $this->format_row( $format, $replacements, $urls );

			if ( null !== $item ) {
				$items[] = $item;
			}
		}

		return $items;
	}

	/**
	 * Items of a multi-value field.
	 *
	 * @param string $field       Field name.
	 * @param array  $context     Context.
	 * @param string $format      Item format.
	 * @param bool   $show_labels Use choice labels.
	 * @return string[]
	 */
	private function get_value_items( $field, array $context, $format, $show_labels ) {
		$values = Field_Value::to_list( Field_Value::get_raw( $field, $context ) );
		$labels = $show_labels ? Field_Value::to_labels( $values, Field_Value::get_acf_field( $field, $context ) ) : $values;
		$format = '' === $format ? '%label%' : $format;
		$items  = [];

		foreach ( $values as $index => $value ) {
			if ( '' === trim( $value ) ) {
				continue;
			}

			$items[] = strtr(
				$format,
				[
					'%value%' => esc_html( $value ),
					'%label%' => esc_html( $labels[ $index ] ),
				]
			);
		}

		return $items;
	}

	/**
	 * Placeholders of one repeater row.
	 *
	 * @param array $row         Values keyed by sub-field name.
	 * @param array $sub_fields  ACF sub-fields keyed by name.
	 * @param bool  $show_labels Use choice labels.
	 * @return array{0: array<string, string>, 1: array<string, string>} Values, and attachment URLs.
	 */
	private function get_row_replacements( array $row, array $sub_fields, $show_labels ) {
		$replacements = [];
		$urls         = [];

		foreach ( $row as $sub_field => $value ) {
			$object = isset( $sub_fields[ $sub_field ] ) ? $sub_fields[ $sub_field ] : null;
			$values = Field_Value::to_list( $value );

			if ( $show_labels ) {
				$values = Field_Value::to_labels( $values, $object );
			}

			$replacements[ '%' . $sub_field . '%' ] = esc_html( implode( ', ', $values ) );

			// Image, file and gallery sub-fields store attachment IDs; %name_url% gives their URLs.
			if ( ! empty( $object['type'] ) && in_array( $object['type'], [ 'image', 'file', 'gallery' ], true ) ) {
				$attachment_urls = array_filter( array_map( 'wp_get_attachment_url', array_map( 'absint', Field_Value::to_list( $value ) ) ) );

				$urls[ '%' . $sub_field . '_url%' ] = implode( ', ', array_map( 'esc_url', $attachment_urls ) );
			}
		}

		return [ $replacements, $urls ];
	}

	/**
	 * ACF sub-fields of a repeater, keyed by name.
	 *
	 * @param string $field   Field name.
	 * @param array  $context Context.
	 * @return array<string, array>
	 */
	private function get_sub_fields( $field, array $context ) {
		$acf_field  = Field_Value::get_acf_field( $field, $context );
		$sub_fields = [];

		if ( empty( $acf_field['sub_fields'] ) || ! is_array( $acf_field['sub_fields'] ) ) {
			return $sub_fields;
		}

		foreach ( $acf_field['sub_fields'] as $sub_field ) {
			if ( ! empty( $sub_field['name'] ) ) {
				$sub_fields[ $sub_field['name'] ] = $sub_field;
			}
		}

		return $sub_fields;
	}

	/**
	 * Text of one repeater row.
	 *
	 * A row is left out when every placeholder of the format is empty, so a format with only
	 * markup around the values (an image, a link) still shows.
	 *
	 * @param string $format       Item format; empty shows all sub-field values.
	 * @param array  $replacements Placeholder => escaped value.
	 * @param array  $extra        More placeholders for formats only (attachment URLs).
	 * @return string|null Null when the row has nothing to show.
	 */
	private function format_row( $format, array $replacements, array $extra = [] ) {
		$filled = array_filter( $replacements, 'strlen' );

		if ( '' === $format ) {
			return empty( $filled ) ? null : implode( ', ', $filled );
		}

		$replacements = array_merge( $replacements, $extra );
		$filled       = array_filter( $replacements, 'strlen' );

		preg_match_all( '/%[a-z0-9_\-]+%/i', $format, $matches );

		$used = array_intersect_key( $replacements, array_flip( $matches[0] ) );

		if ( ! empty( $used ) && empty( array_intersect_key( $filled, $used ) ) ) {
			return null;
		}

		$item = preg_replace( '/%[a-z0-9_\-]+%/i', '', strtr( $format, $replacements ) );

		if ( empty( $used ) && '' === trim( wp_strip_all_tags( $item ) ) ) {
			return null;
		}

		return $item;
	}

	/**
	 * Icon markup shown before each item.
	 *
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private function get_icon_html( array $settings ) {
		if ( empty( $settings['icon']['value'] ) ) {
			return '';
		}

		ob_start();
		Icons_Manager::render_icon( $settings['icon'], [ 'aria-hidden' => 'true' ] );

		return '<span class="jupiterx-field-list__icon">' . ob_get_clean() . '</span>';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = $this->get_list_items( $settings );

		if ( '' === trim( (string) $settings['field'] ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'Field List: enter a field name.', 'jupiterx-core' ) . '</div>';

			return;
		}

		if ( empty( $items ) ) {
			if ( ! empty( $settings['empty_text'] ) ) {
				echo '<div class="jupiterx-field-list__empty">' . esc_html( $settings['empty_text'] ) . '</div>';
			}

			return;
		}

		$tag       = in_array( $settings['item_tag'], [ 'ul', 'ol', 'div' ], true ) ? $settings['item_tag'] : 'ul';
		$item_tag  = 'div' === $tag ? 'div' : 'li';
		$delimiter = (string) $settings['delimiter'];
		$icon      = $this->get_icon_html( $settings );

		echo '<' . tag_escape( $tag ) . ' class="jupiterx-field-list">';

		$last = count( $items ) - 1;

		foreach ( array_values( $items ) as $index => $item ) {
			echo '<' . tag_escape( $item_tag ) . ' class="jupiterx-field-list__item">';
			echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup from Elementor.
			echo '<span class="jupiterx-field-list__text">' . wp_kses_post( $item ) . '</span>';

			if ( '' !== $delimiter && $index < $last ) {
				echo '<span class="jupiterx-field-list__delimiter">' . esc_html( $delimiter ) . '</span>';
			}

			echo '</' . tag_escape( $item_tag ) . '>';
		}

		echo '</' . tag_escape( $tag ) . '>';
	}
}
