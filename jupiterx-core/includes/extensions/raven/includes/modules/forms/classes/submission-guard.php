<?php
/**
 * Server-side limits for forms that create posts or calculate values.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Forms\Classes;

use Elementor\Plugin as Elementor;
use JupiterX_Core\Raven\Utils;

defined( 'ABSPATH' ) || die();

/**
 * The browser restricts some fields (a hidden price, the options of a select, the min/max of a
 * number), but a request can send anything. For forms with the Create Post action or a
 * Calculated field, whose values end up in posts and totals, the server applies the same limits
 * before validation:
 * - hidden fields get their configured value; the dynamic-tag values of a form (request
 *   parameter, loop item post) are accepted as submitted only together, when they match the
 *   one signature printed over all of them; otherwise the submission is rejected with a
 *   "reload the page" message (tampered, or a stale page),
 * - select, radio and checkbox fields keep only values from their options,
 * - numbers outside their min or max (0 included) are rejected with a field error.
 *
 * Other forms are not touched. The record keeps its usual slashed values.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Submission_Guard {

	/**
	 * Name of the input holding the signature of a form's dynamic hidden values.
	 */
	const SIGNATURE = 'jupiterx_form_sig';

	/**
	 * Whether the limits apply to a form.
	 *
	 * @param array $settings Form settings.
	 * @return bool
	 */
	public static function applies( $settings ) {
		if ( ! empty( $settings['actions'] ) && is_array( $settings['actions'] ) && in_array( 'create_post', $settings['actions'], true ) ) {
			return true;
		}

		foreach ( isset( $settings['fields'] ) ? (array) $settings['fields'] : [] as $field ) {
			if ( isset( $field['type'] ) && 'calculated' === $field['type'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the limits apply to the form a field is rendered in.
	 *
	 * @param object $widget Form widget.
	 * @return bool
	 */
	public static function applies_to_widget( $widget ) {
		return self::applies(
			[
				'actions' => $widget->get_settings( 'actions' ),
				'fields'  => $widget->get_settings( 'fields' ),
			]
		);
	}

	/**
	 * A hidden value as the browser submits it: the value attribute (esc_attr) decoded, with
	 * line breaks as \n.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function to_submitted_value( $value ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		$value = html_entity_decode( esc_attr( $value ), ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) );

		return str_replace( [ "\r\n", "\r" ], "\n", $value );
	}

	/**
	 * Signature of all dynamic hidden values of one form instance, so values printed in
	 * different forms (Loop Grid cards, a template shown on several pages) can't be mixed.
	 *
	 * @param int                  $post_id Post ID the form is submitted with.
	 * @param string               $form_id Form element ID.
	 * @param array<string,string> $values  Values as submitted (see to_submitted_value()) by field ID.
	 * @return string Empty when the values can't be encoded.
	 */
	public static function sign( $post_id, $form_id, array $values ) {
		ksort( $values, SORT_STRING );

		$pairs = [];

		foreach ( $values as $field_id => $value ) {
			$pairs[] = [ (string) $field_id, str_replace( [ "\r\n", "\r" ], "\n", (string) $value ) ];
		}

		$payload = wp_json_encode( [ (int) $post_id, (string) $form_id, $pairs ] );

		return false === $payload ? '' : hash_hmac( 'sha256', $payload, wp_salt( 'nonce' ) );
	}

	/**
	 * Field IDs of the hidden fields whose value comes from a dynamic tag.
	 *
	 * @param array $fields Field settings (saved or for display).
	 * @return string[]
	 */
	private static function get_dynamic_hidden_ids( $fields ) {
		$ids = [];

		foreach ( (array) $fields as $field ) {
			if ( isset( $field['type'], $field['_id'] ) && 'hidden' === $field['type'] && ! empty( $field['__dynamic__']['field_value'] ) ) {
				$ids[] = (string) $field['_id'];
			}
		}

		return $ids;
	}

	/**
	 * Hidden inputs printed at the top of forms with the limits: the Create Post honeypot and
	 * the signature of the dynamic hidden values. Other forms print nothing.
	 *
	 * @param object $widget   Form widget.
	 * @param array  $settings Form settings for display (dynamic tags resolved).
	 */
	public static function render_inputs( $widget, array $settings ) {
		if ( ! empty( $settings['actions'] ) && is_array( $settings['actions'] ) && in_array( 'create_post', $settings['actions'], true ) ) {
			\JupiterX_Core\Raven\Modules\Forms\Actions\Create_Post::render_honeypot();
		}

		self::render_signature( $widget, $settings );
	}

	/**
	 * Print the signature of the form's dynamic hidden values (forms with the limits only).
	 *
	 * @param object $widget   Form widget.
	 * @param array  $settings Form settings for display (dynamic tags resolved).
	 */
	private static function render_signature( $widget, array $settings ) {
		if ( ! self::applies( $settings ) ) {
			return;
		}

		$fields  = isset( $settings['fields'] ) ? (array) $settings['fields'] : [];
		$dynamic = self::get_dynamic_hidden_ids( $fields );
		$values  = [];

		foreach ( $fields as $field ) {
			if ( isset( $field['_id'] ) && in_array( (string) $field['_id'], $dynamic, true ) ) {
				$values[ $field['_id'] ] = self::to_submitted_value( isset( $field['field_value'] ) ? $field['field_value'] : '' );
			}
		}

		$signature = empty( $values ) ? '' : self::sign( Utils::get_current_post_id(), $widget->get_id(), $values );

		if ( '' === $signature ) {
			return;
		}
		?>
		<input type="hidden" name="<?php echo esc_attr( self::SIGNATURE ); ?>" value="<?php echo esc_attr( $signature ); ?>" />
		<?php
	}

	/**
	 * Apply the limits to the submitted values.
	 *
	 * @param object $ajax_handler Ajax handler.
	 * @param array  $element      Raw form element data (settings with dynamic tags).
	 */
	public static function enforce( $ajax_handler, array $element ) {
		$hidden  = null;
		$dynamic = self::get_dynamic_hidden_ids( isset( $element['settings']['fields'] ) ? $element['settings']['fields'] : [] );

		self::require_signature( $ajax_handler, $element, $dynamic );

		foreach ( (array) $ajax_handler->form['settings']['fields'] as $field ) {
			$type = empty( $field['type'] ) ? 'text' : $field['type'];
			$id   = $field['_id'];

			if ( 'hidden' === $type ) {
				// Signed dynamic values were kept by has_valid_signature().
				if ( in_array( (string) $id, $dynamic, true ) ) {
					continue;
				}

				if ( null === $hidden ) {
					$hidden = self::get_hidden_values( $element );
				}

				$ajax_handler->record['fields'][ $id ] = wp_slash( isset( $hidden[ $id ] ) ? $hidden[ $id ] : '' );
				continue;
			}

			if ( in_array( $type, [ 'select', 'radio', 'checkbox' ], true ) ) {
				self::limit_to_options( $ajax_handler, $field, $type );
				continue;
			}

			if ( 'number' === $type ) {
				self::validate_number_range( $ajax_handler, $field );
			}
		}
	}

	/**
	 * Reject the submission unless the form's dynamic hidden values come with their signature.
	 * The server can't rebuild the page or loop item they came from, so it doesn't guess.
	 *
	 * @param object   $ajax_handler Ajax handler.
	 * @param array    $element      Raw form element data.
	 * @param string[] $dynamic      Field IDs of the dynamic hidden fields.
	 */
	private static function require_signature( $ajax_handler, array $element, array $dynamic ) {
		if ( empty( $dynamic ) || self::has_valid_signature( $ajax_handler, $element, $dynamic ) ) {
			return;
		}

		$ajax_handler
			->add_response( 'message', __( 'Please reload the page and try again.', 'jupiterx-core' ) )
			->set_success( false )
			->send_response();
	}

	/**
	 * Configured values of the hidden fields, with dynamic tags resolved for the post the form
	 * was shown on.
	 *
	 * @param array $element Raw form element data.
	 * @return array<string, string> Values by form field ID.
	 */
	private static function get_hidden_values( array $element ) {
		$context = self::get_context_post_id();

		if ( $context ) {
			Elementor::$instance->db->switch_to_post( $context );
		}

		$instance = Elementor::$instance->elements_manager->create_element_instance( $element );
		$settings = $instance ? $instance->get_settings_for_display() : [];

		if ( $context ) {
			Elementor::$instance->db->restore_current_post();
		}

		$values = [];

		foreach ( isset( $settings['fields'] ) ? (array) $settings['fields'] : [] as $field ) {
			if ( isset( $field['_id'] ) ) {
				// As the browser would submit it: entities decoded ("Joe&#8217;s" is "Joe’s").
				$values[ $field['_id'] ] = self::to_submitted_value( isset( $field['field_value'] ) ? $field['field_value'] : '' );
			}
		}

		return $values;
	}

	/**
	 * Whether the form's dynamic hidden values were submitted together with their signature.
	 * Then they are all kept (normalized); otherwise none of them is.
	 *
	 * @param object   $ajax_handler Ajax handler.
	 * @param array    $element      Raw form element data.
	 * @param string[] $dynamic      Field IDs of the dynamic hidden fields.
	 * @return bool
	 */
	private static function has_valid_signature( $ajax_handler, array $element, array $dynamic ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Checked with the HMAC below.
		$signature = isset( $_POST[ self::SIGNATURE ] ) && is_string( $_POST[ self::SIGNATURE ] ) ? wp_unslash( $_POST[ self::SIGNATURE ] ) : '';
		$post_id   = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		// phpcs:enable

		$values = '' === $signature ? null : self::get_submitted_values( $ajax_handler, $dynamic );

		if ( null === $values ) {
			return false;
		}

		$expected = self::sign( $post_id, isset( $element['id'] ) ? $element['id'] : '', $values );

		if ( '' === $expected || ! hash_equals( $expected, $signature ) ) {
			return false;
		}

		foreach ( $values as $id => $value ) {
			$ajax_handler->record['fields'][ $id ] = wp_slash( $value );
		}

		return true;
	}

	/**
	 * Submitted values of some fields, unslashed and with line breaks as \n.
	 *
	 * @param object   $ajax_handler Ajax handler.
	 * @param string[] $ids          Form field IDs.
	 * @return array<string, string>|null Null when a value is not valid UTF-8 (never printed by the page).
	 */
	private static function get_submitted_values( $ajax_handler, array $ids ) {
		$values = [];

		foreach ( $ids as $id ) {
			$value = isset( $ajax_handler->record['fields'][ $id ] ) && is_string( $ajax_handler->record['fields'][ $id ] ) ? wp_unslash( $ajax_handler->record['fields'][ $id ] ) : '';

			if ( '' !== $value && '' === wp_check_invalid_utf8( $value ) ) {
				return null;
			}

			$values[ $id ] = str_replace( [ "\r\n", "\r" ], "\n", $value );
		}

		return $values;
	}

	/**
	 * Post the form was shown on: the submitted post, or for a form in a template or popup, the
	 * page it was shown on (from the referrer, when that page can be viewed).
	 *
	 * @return int
	 */
	private static function get_context_post_id() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Public form, like the rest of the submission.
		$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$referrer = isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : '';
		// phpcs:enable

		if ( ! $post_id || ! in_array( get_post_type( $post_id ), [ 'elementor_library', 'jupiterx-popups' ], true ) || '' === $referrer ) {
			return $post_id;
		}

		$shown_on = url_to_postid( $referrer );

		return $shown_on && Utils::can_render_post( $shown_on ) ? $shown_on : $post_id;
	}

	/**
	 * Option values of a select, radio or checkbox field, as rendered.
	 *
	 * @param array $field Field settings.
	 * @return string[]
	 */
	public static function get_option_values( array $field ) {
		$values  = [];
		$options = preg_split( '/\r\n|\r|\n/', isset( $field['field_options'] ) ? (string) $field['field_options'] : '', -1, PREG_SPLIT_NO_EMPTY );

		foreach ( $options as $option ) {
			$parts    = explode( '|', $option, 2 );
			$values[] = trim( isset( $parts[1] ) ? $parts[1] : $parts[0] );
		}

		/**
		 * Filters the values a select, radio or checkbox field accepts, for layouts that write
		 * their option lines differently (e.g. option cards: "Label|value|description|icon").
		 *
		 * @param string[] $values Values parsed from "Label|value" lines.
		 * @param array    $field  Field settings.
		 */
		$values = apply_filters( 'jupiterx_core_form_field_option_values', $values, $field );

		return array_values( array_map( 'strval', (array) $values ) );
	}

	/**
	 * Keep only option values; one value unless the field takes several.
	 *
	 * @param object $ajax_handler Ajax handler.
	 * @param array  $field        Field settings.
	 * @param string $type         Field type.
	 */
	private static function limit_to_options( $ajax_handler, array $field, $type ) {
		$id = $field['_id'];

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Compared with the options below.
		$submitted = isset( $_POST['fields'][ $id ] ) ? wp_unslash( $_POST['fields'][ $id ] ) : null;

		if ( null === $submitted ) {
			return;
		}

		$options  = self::get_option_values( $field );
		$multiple = 'checkbox' === $type || ( 'select' === $type && ! empty( $field['multiple_selection'] ) );
		$kept     = [];

		foreach ( (array) $submitted as $item ) {
			if ( is_string( $item ) && in_array( $item, $options, true ) && ! in_array( $item, $kept, true ) ) {
				$kept[] = $item;
			}
		}

		if ( ! $multiple ) {
			$kept = array_slice( $kept, 0, 1 );
		}

		$ajax_handler->record['fields'][ $id ] = wp_slash( implode( ', ', $kept ) );
	}

	/**
	 * Reject a number outside its min or max. Number::validate() does this too, but skips a
	 * bound of 0 and a value of 0 (it checks them with empty()).
	 *
	 * @param object $ajax_handler Ajax handler.
	 * @param array  $field        Field settings.
	 */
	private static function validate_number_range( $ajax_handler, array $field ) {
		$id    = $field['_id'];
		$value = isset( $ajax_handler->record['fields'][ $id ] ) && is_string( $ajax_handler->record['fields'][ $id ] ) ? trim( $ajax_handler->record['fields'][ $id ] ) : '';

		if ( '' === $value || ! is_numeric( $value ) ) {
			return;
		}

		$error = '';

		if ( isset( $field['min'] ) && is_numeric( $field['min'] ) && (float) $value < (float) $field['min'] ) {
			/* translators: %s: Min value */
			$error = sprintf( __( 'The value should be bigger than %s', 'jupiterx-core' ), $field['min'] );
		} elseif ( isset( $field['max'] ) && is_numeric( $field['max'] ) && (float) $value > (float) $field['max'] ) {
			/* translators: %s: Max value */
			$error = sprintf( __( 'The value should be smaller than %s', 'jupiterx-core' ), $field['max'] );
		}

		if ( '' !== $error ) {
			$ajax_handler
				->add_response( 'errors', $error, $id )
				->set_success( false );
		}
	}
}
