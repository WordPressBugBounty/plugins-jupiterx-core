<?php
/**
 * Calculated form field.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Forms\Fields;

use Elementor\Plugin as Elementor;
use JupiterX_Core\Raven\Modules\Forms\Classes\Formula;

defined( 'ABSPATH' ) || die();

/**
 * Shows a value computed from other fields (price × nights, a loan payment) and submits it.
 *
 * The browser updates it as the visitor types; on submit the server computes it again from
 * the submitted values, so emails and saved posts never carry a value typed by hand.
 */
class Calculated extends Field_Base {

	/**
	 * Script handle.
	 */
	const SCRIPT_HANDLE = 'jupiterx-core-raven-form-calculated';

	public function get_type() {
		return 'calculated';
	}

	public function update_controls( $widget ) {
		$control_data = Elementor::$instance->controls_manager->get_control_from_stack(
			$widget->get_unique_name(),
			'fields'
		);

		if ( is_wp_error( $control_data ) ) {
			return;
		}

		$condition = [
			'terms' => [
				[
					'name'     => 'type',
					'operator' => '===',
					'value'    => 'calculated',
				],
			],
		];

		$field_controls = [
			'calc_formula'   => [
				'name'        => 'calc_formula',
				'label'       => esc_html__( 'Formula', 'jupiterx-core' ),
				'description' => esc_html__( 'Use [field id="your_field_id"] for other fields, numbers, + - * / ( ) and min, max, round, ceil, floor, abs. Example: [field id="price"] * [field id="nights"]. Use only hidden fields (like a price) and values the visitor may choose (a number of nights, an option): visitors can change any other value.', 'jupiterx-core' ),
				'type'        => 'textarea',
				'rows'        => 2,
				'label_block' => true,
				'conditions'  => $condition,
			],
			'calc_precision' => [
				'name'       => 'calc_precision',
				'label'      => esc_html__( 'Decimals', 'jupiterx-core' ),
				'type'       => 'number',
				'default'    => 2,
				'min'        => 0,
				'max'        => 6,
				'conditions' => $condition,
			],
			'calc_prefix'    => [
				'name'       => 'calc_prefix',
				'label'      => esc_html__( 'Prefix', 'jupiterx-core' ),
				'type'       => 'text',
				'conditions' => $condition,
			],
			'calc_suffix'    => [
				'name'       => 'calc_suffix',
				'label'      => esc_html__( 'Suffix', 'jupiterx-core' ),
				'type'       => 'text',
				'conditions' => $condition,
			],
		];

		$control_data['fields'] = $this->inject_field_controls( $control_data['fields'], $field_controls );
		$widget->update_control( 'fields', $control_data );
	}

	public function render_content() {
		$field     = $this->field;
		$field_id  = $this->get_id();
		$precision = self::get_precision( $field );
		$initial   = Formula::format( 0, $precision );

		// The script itself is a dependency of the Form widget (see Form::get_script_depends()).
		$this->widget->add_render_attribute(
			'calculated-' . $field_id,
			[
				'class'          => 'raven-field-calculated',
				'data-formula'   => isset( $field['calc_formula'] ) ? $field['calc_formula'] : '',
				'data-precision' => $precision,
			]
		);

		$this->widget->add_render_attribute(
			'calculated-input-' . $field_id,
			array_merge(
				[
					'type'  => 'hidden',
					'name'  => 'fields[' . $field_id . ']',
					'id'    => 'form-field-' . $field_id,
					'value' => $initial,
				],
				$this->get_data_custom_id_attributes()
			)
		);
		?>
		<div <?php echo $this->widget->get_render_attribute_string( 'calculated-' . $field_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<span class="raven-field-calculated__prefix"><?php echo esc_html( isset( $field['calc_prefix'] ) ? $field['calc_prefix'] : '' ); ?></span><span class="raven-field-calculated__value" aria-live="polite"><?php echo esc_html( $initial ); ?></span><span class="raven-field-calculated__suffix"><?php echo esc_html( isset( $field['calc_suffix'] ) ? $field['calc_suffix'] : '' ); ?></span>
			<input <?php echo $this->widget->get_render_attribute_string( 'calculated-input-' . $field_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		</div>
		<?php
	}

	/**
	 * Decimals of a calculated field.
	 *
	 * @param array $field Field settings.
	 * @return int
	 */
	public static function get_precision( $field ) {
		$precision = isset( $field['calc_precision'] ) && '' !== $field['calc_precision'] ? absint( $field['calc_precision'] ) : 2;

		return min( Formula::MAX_DECIMALS, $precision );
	}

	/**
	 * Compute the value from the submitted fields; the submitted value itself is ignored.
	 *
	 * All calculated fields of the form are computed together in dependency order, so one that
	 * refers to another calculated field (placed before or after it) uses the server value.
	 *
	 * @param object $ajax_handler Ajax handler.
	 * @param array  $field        Field settings.
	 */
	public static function validate( $ajax_handler, $field ) {
		$form    = self::get_form_values( $ajax_handler );
		$results = Formula::compute_all( $form['calculated'], $form['values'] );
		$own_key = isset( $form['keys'][ $field['_id'] ] ) ? $form['keys'][ $field['_id'] ] : '';

		$ajax_handler->record['fields'][ $field['_id'] ] = isset( $results[ $own_key ] ) ? $results[ $own_key ] : '';
	}

	/**
	 * Formulas of the calculated fields and submitted values of the other fields, by custom ID.
	 *
	 * @param object $ajax_handler Ajax handler.
	 * @return array{calculated: array, values: array, keys: array}
	 */
	private static function get_form_values( $ajax_handler ) {
		$calculated = [];
		$values     = [];
		$keys       = [];

		foreach ( (array) $ajax_handler->form['settings']['fields'] as $form_field ) {
			$type      = empty( $form_field['type'] ) ? 'text' : $form_field['type'];
			$custom_id = isset( $form_field['field_custom_id'] ) ? (string) $form_field['field_custom_id'] : '';

			if ( 'calculated' === $type ) {
				// Fields without a custom ID can't be referenced; "#" never matches a reference.
				$key                        = '' === $custom_id ? '#' . $form_field['_id'] : $custom_id;
				$keys[ $form_field['_id'] ] = $key;
				$calculated[ $key ]         = [
					'formula'   => isset( $form_field['calc_formula'] ) ? (string) $form_field['calc_formula'] : '',
					'precision' => self::get_precision( $form_field ),
				];

				continue;
			}

			if ( '' === $custom_id || ! isset( $ajax_handler->record['fields'][ $form_field['_id'] ] ) ) {
				continue;
			}

			$value = wp_unslash( (string) $ajax_handler->record['fields'][ $form_field['_id'] ] );

			// Checkboxes and multiple selects were joined with ", "; the browser adds up each value.
			if ( 'checkbox' === $type || ( 'select' === $type && ! empty( $form_field['multiple_selection'] ) ) ) {
				$value = explode( ', ', $value );
			}

			$values[ $custom_id ] = $value;
		}

		return [
			'calculated' => $calculated,
			'values'     => $values,
			'keys'       => $keys,
		];
	}
}
