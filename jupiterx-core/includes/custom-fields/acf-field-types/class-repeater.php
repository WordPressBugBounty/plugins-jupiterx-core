<?php
/**
 * Repeater field type for ACF free.
 *
 * @package JupiterX_Core\Custom_Fields
 * @since NEXT
 */

defined( 'ABSPATH' ) || die();

/**
 * Rows of sub fields, stored like ACF Pro's Repeater: the row count in the field and each
 * sub field in {field}_{row}_{sub field}. Sites can switch to ACF Pro or Secure Custom Fields
 * without touching their data.
 *
 * Sub fields are defined in code or imported field groups; the field group screen of ACF
 * free has no sub field editor, so it shows a note instead.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 *
 * @SuppressWarnings(PHPMD.UnusedFormalParameter) ACF field type method signatures.
 */
class JupiterX_Core_ACF_Field_Repeater extends acf_field {

	public function initialize() {
		$this->name     = 'repeater';
		$this->label    = __( 'Repeater', 'jupiterx-core' );
		$this->category = 'layout';
		$this->defaults = [
			'sub_fields'   => [],
			'min'          => 0,
			'max'          => 0,
			'layout'       => 'table',
			'button_label' => '',
		];

		// Not hooked by acf_field itself: sub fields are stored as fields of their own.
		$this->add_field_filter( 'acf/prepare_field_for_export', [ $this, 'prepare_field_for_export' ] );
		$this->add_field_filter( 'acf/prepare_field_for_import', [ $this, 'prepare_field_for_import' ] );
	}

	public function input_admin_enqueue_scripts() {
		JupiterX_Core_ACF_Field_Types::enqueue_assets();
	}

	/**
	 * @param array $field Field.
	 * @return array
	 */
	public function load_field( $field ) {
		$sub_fields = acf_get_fields( $field );

		if ( $sub_fields ) {
			$field['sub_fields'] = $sub_fields;
		}

		// Sub fields defined in code arrive without their type's defaults.
		$field['sub_fields'] = array_map( 'acf_validate_field', (array) $field['sub_fields'] );

		return $field;
	}

	/**
	 * Sub fields with the row's storage names.
	 *
	 * @param array $field Field.
	 * @param int   $row   Row index.
	 * @return array[]
	 */
	private function get_row_fields( array $field, $row ) {
		$sub_fields = [];

		foreach ( (array) $field['sub_fields'] as $sub_field ) {
			$sub_field['_name'] = ! empty( $sub_field['_name'] ) ? $sub_field['_name'] : $sub_field['name'];
			$sub_field['name']  = $field['name'] . '_' . $row . '_' . $sub_field['_name'];
			$sub_fields[]       = $sub_field;
		}

		return $sub_fields;
	}

	/**
	 * Rows keyed by sub field key.
	 *
	 * @param mixed $value   Row count.
	 * @param int   $post_id Object ID.
	 * @param array $field   Field.
	 * @return array
	 */
	public function load_value( $value, $post_id, $field ) {
		$count = is_numeric( $value ) ? (int) $value : 0;
		$rows  = [];

		if ( empty( $field['sub_fields'] ) ) {
			return $rows;
		}

		for ( $row = 0; $row < $count; $row++ ) {
			foreach ( $this->get_row_fields( $field, $row ) as $sub_field ) {
				$rows[ $row ][ $sub_field['key'] ] = acf_get_value( $post_id, $sub_field );
			}
		}

		return $rows;
	}

	/**
	 * Row count saved in the field's own meta.
	 *
	 * ACF 6.4 added acf_get_metadata_by_field(); older versions read it by name.
	 *
	 * @param int|string $post_id Object ID.
	 * @param array      $field   Field.
	 * @return int
	 */
	private function get_stored_count( $post_id, array $field ) {
		$count = function_exists( 'acf_get_metadata_by_field' ) ?
			acf_get_metadata_by_field( $post_id, $field ) :
			acf_get_metadata( $post_id, $field['name'] );

		return (int) $count;
	}

	/**
	 * Maximum rows, and each row's sub fields with their own validation.
	 *
	 * @param bool|string $valid Whether the value is valid, or an error message.
	 * @param mixed       $value Submitted rows.
	 * @param array       $field Field.
	 * @param string      $input Input name.
	 * @return bool|string
	 */
	public function validate_value( $valid, $value, $field, $input ) {
		$rows = is_array( $value ) ? $value : [];

		unset( $rows['acfcloneindex'] );

		$rows = array_filter( $rows, 'is_array' );

		if ( ! empty( $field['min'] ) && count( $rows ) < (int) $field['min'] ) {
			/* translators: %d: minimum number of rows. */
			return sprintf( __( 'Minimum rows not reached (%d rows)', 'jupiterx-core' ), (int) $field['min'] );
		}

		if ( ! empty( $field['max'] ) && count( $rows ) > (int) $field['max'] ) {
			/* translators: %d: maximum number of rows. */
			return sprintf( __( 'Maximum rows reached (%d rows)', 'jupiterx-core' ), (int) $field['max'] );
		}

		foreach ( $rows as $index => $row ) {
			foreach ( (array) $field['sub_fields'] as $sub_field ) {
				$key = $sub_field['key'];

				acf_validate_value( isset( $row[ $key ] ) ? $row[ $key ] : '', $sub_field, "{$input}[{$index}][{$key}]" );
			}
		}

		return $valid;
	}

	/**
	 * Save rows and return the row count.
	 *
	 * @param mixed $value   Submitted rows.
	 * @param int   $post_id Object ID.
	 * @param array $field   Field.
	 * @return int
	 */
	public function update_value( $value, $post_id, $field ) {
		$old_count = $this->get_stored_count( $post_id, $field );

		if ( is_array( $value ) ) {
			unset( $value['acfcloneindex'] );
		}

		$rows = is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : [];

		if ( ! empty( $field['max'] ) ) {
			$rows = array_slice( $rows, 0, (int) $field['max'] );
		}

		foreach ( $rows as $index => $row ) {
			foreach ( $this->get_row_fields( $field, $index ) as $sub_field ) {
				$sub_value = null;

				if ( array_key_exists( $sub_field['key'], $row ) ) {
					$sub_value = $row[ $sub_field['key'] ];
				} elseif ( array_key_exists( $sub_field['_name'], $row ) ) {
					$sub_value = $row[ $sub_field['_name'] ];
				}

				acf_update_value( $sub_value, $post_id, $sub_field );
			}
		}

		for ( $index = count( $rows ); $index < $old_count; $index++ ) {
			foreach ( $this->get_row_fields( $field, $index ) as $sub_field ) {
				acf_delete_value( $post_id, $sub_field );
			}
		}

		return count( $rows );
	}

	/**
	 * Delete the rows with the field.
	 *
	 * @param int    $post_id  Object ID.
	 * @param string $meta_key Meta key.
	 * @param array  $field    Field.
	 */
	public function delete_value( $post_id, $meta_key, $field ) {
		$count = $this->get_stored_count( $post_id, $field );

		for ( $index = 0; $index < $count; $index++ ) {
			foreach ( $this->get_row_fields( $field, $index ) as $sub_field ) {
				acf_delete_value( $post_id, $sub_field );
			}
		}
	}

	/**
	 * Rows keyed by sub field name, each value formatted by its own field type.
	 *
	 * @param mixed $value   Rows.
	 * @param int   $post_id Object ID.
	 * @param array $field   Field.
	 * @return array|false
	 */
	public function format_value( $value, $post_id, $field ) {
		if ( empty( $value ) || ! is_array( $value ) ) {
			return false;
		}

		$rows = [];

		foreach ( $value as $index => $row ) {
			foreach ( $this->get_row_fields( $field, $index ) as $sub_field ) {
				$sub_value = isset( $row[ $sub_field['key'] ] ) ? $row[ $sub_field['key'] ] : null;

				$rows[ $index ][ $sub_field['_name'] ] = acf_format_value( $sub_value, $post_id, $sub_field );
			}
		}

		return $rows;
	}

	/**
	 * @param array $field Field.
	 */
	public function render_field( $field ) {
		$sub_fields = (array) $field['sub_fields'];
		$rows       = is_array( $field['value'] ) ? array_values( $field['value'] ) : [];
		$label      = ! empty( $field['button_label'] ) ? $field['button_label'] : __( 'Add Row', 'jupiterx-core' );

		if ( empty( $sub_fields ) ) {
			echo '<p>' . esc_html__( 'This repeater has no sub fields.', 'jupiterx-core' ) . '</p>';
			return;
		}

		// Like ACF Pro, start with the minimum number of rows.
		for ( $index = count( $rows ); $index < (int) $field['min']; $index++ ) {
			$rows[] = [];
		}

		printf( '<div class="jupiterx-acf-repeater" data-min="%d" data-max="%d">', (int) $field['min'], (int) $field['max'] );
		echo '<input type="hidden" name="' . esc_attr( $field['name'] ) . '" value="">';
		echo '<table class="acf-table jupiterx-acf-repeater__table"><thead><tr><th class="jupiterx-acf-repeater__handle-cell"></th>';

		foreach ( $sub_fields as $sub_field ) {
			echo '<th>' . esc_html( $sub_field['label'] ) . '</th>';
		}

		echo '<th class="jupiterx-acf-repeater__remove-cell"></th></tr></thead><tbody>';

		foreach ( $rows as $index => $row ) {
			$this->render_row( $field, 'row-' . $index, $row );
		}

		$this->render_row( $field, 'acfcloneindex', [], true );

		echo '</tbody></table>';
		echo '<button type="button" class="button jupiterx-acf-repeater__add">' . esc_html( $label ) . '</button>';
		echo '</div>';
	}

	/**
	 * One row of sub field inputs.
	 *
	 * @param array  $field Field.
	 * @param string $index Row index used in input names.
	 * @param array  $row   Values keyed by sub field key.
	 * @param bool   $clone Whether this is the hidden template row.
	 */
	private function render_row( array $field, $index, array $row, $clone = false ) {
		printf( '<tr class="jupiterx-acf-repeater__row%s">', $clone ? ' acf-clone' : '' );
		echo '<td class="jupiterx-acf-repeater__handle" title="' . esc_attr__( 'Drag to reorder', 'jupiterx-core' ) . '">&#8801;</td>';

		foreach ( (array) $field['sub_fields'] as $sub_field ) {
			if ( array_key_exists( $sub_field['key'], $row ) ) {
				$sub_field['value'] = $row[ $sub_field['key'] ];
			} elseif ( isset( $sub_field['default_value'] ) ) {
				$sub_field['value'] = $sub_field['default_value'];
			}

			$sub_field['prefix'] = $field['name'] . '[' . $index . ']';

			acf_render_field_wrap( $sub_field, 'td' );
		}

		echo '<td class="jupiterx-acf-repeater__remove-cell"><button type="button" class="jupiterx-acf-repeater__remove" aria-label="' . esc_attr__( 'Remove row', 'jupiterx-core' ) . '">&times;</button></td>';
		echo '</tr>';
	}

	/**
	 * @param array $field Field.
	 */
	public function render_field_settings( $field ) {
		acf_render_field_setting(
			$field,
			[
				'label'   => __( 'Sub Fields', 'jupiterx-core' ),
				'type'    => 'message',
				'name'    => 'sub_fields_note',
				'message' => __( 'Sub fields come from code or an imported field group. Edit them with ACF Pro or Secure Custom Fields.', 'jupiterx-core' ),
			]
		);

		acf_render_field_setting(
			$field,
			[
				'label' => __( 'Minimum Rows', 'jupiterx-core' ),
				'type'  => 'number',
				'name'  => 'min',
			]
		);

		acf_render_field_setting(
			$field,
			[
				'label' => __( 'Maximum Rows', 'jupiterx-core' ),
				'type'  => 'number',
				'name'  => 'max',
			]
		);

		acf_render_field_setting(
			$field,
			[
				'label' => __( 'Button Label', 'jupiterx-core' ),
				'type'  => 'text',
				'name'  => 'button_label',
			]
		);
	}

	/**
	 * @param array $field Field.
	 * @return array
	 */
	public function duplicate_field( $field ) {
		$sub_fields = acf_extract_var( $field, 'sub_fields' );
		$field      = acf_update_field( $field );

		acf_duplicate_fields( $sub_fields, $field['ID'] );

		return $field;
	}

	/**
	 * @param array $field Field.
	 * @return array
	 */
	public function prepare_field_for_export( $field ) {
		if ( ! empty( $field['sub_fields'] ) ) {
			$field['sub_fields'] = acf_prepare_fields_for_export( $field['sub_fields'] );
		}

		return $field;
	}

	/**
	 * Sub fields become fields with this field as parent, as ACF Pro does.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public function prepare_field_for_import( $field ) {
		if ( empty( $field['sub_fields'] ) ) {
			return $field;
		}

		$sub_fields = acf_extract_var( $field, 'sub_fields' );

		foreach ( $sub_fields as $index => $sub_field ) {
			$sub_fields[ $index ]['parent']     = $field['key'];
			$sub_fields[ $index ]['menu_order'] = $index;
		}

		return array_merge( [ $field ], $sub_fields );
	}

	/**
	 * @param array $field Field.
	 */
	public function delete_field( $field ) {
		foreach ( (array) $field['sub_fields'] as $sub_field ) {
			acf_delete_field( $sub_field['ID'] );
		}
	}
}
