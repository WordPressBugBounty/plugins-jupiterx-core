<?php
/**
 * View More hide rules.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\View_More\Classes;

defined( 'ABSPATH' ) || die();

/**
 * Builds the CSS that hides the sections of View More widgets, and cleans
 * and escapes the CSS IDs they list.
 *
 * @since NEXT
 */
class Hide_Css {

	/**
	 * Class added by the front-end script to a section once it is revealed.
	 */
	const REVEALED_CLASS = 'raven-view-more-revealed';

	/**
	 * Get the hide rules of every View More widget in a list of elements.
	 *
	 * @since NEXT
	 * @access public
	 * @static
	 *
	 * @param array $elements Elementor elements data.
	 *
	 * @return string
	 */
	public static function get_elements_hide_css( array $elements ) {
		$css = '';

		foreach ( $elements as $element ) {
			$element = wp_parse_args(
				(array) $element,
				[
					'widgetType' => '',
					'settings' => [],
					'elements' => [],
				]
			);

			if ( 'raven-view-more' === $element['widgetType'] ) {
				$css .= self::get_hide_css( (array) $element['settings'] );
			}

			$css .= self::get_elements_hide_css( (array) $element['elements'] );
		}

		return $css;
	}

	/**
	 * Get the CSS that hides the sections of one View More widget.
	 *
	 * The rule is skipped in the Elementor editor, where the sections stay
	 * visible for editing. It only applies where the sections can be
	 * revealed: inside `@media (scripting: enabled)`, so visitors without
	 * JavaScript see them, and only for the devices where the button is not
	 * hidden (Advanced > Responsive), using the site's active breakpoints.
	 *
	 * @since NEXT
	 * @access public
	 * @static
	 *
	 * @param array $settings Widget settings.
	 *
	 * @return string Empty when there is nothing to hide.
	 */
	public static function get_hide_css( array $settings ) {
		$selectors = [];

		foreach ( self::get_section_ids( isset( $settings['sections'] ) ? $settings['sections'] : [] ) as $section_id ) {
			$selectors[] = 'body:not(.elementor-editor-active) #' . self::escape_css_id( $section_id ) . ':not(.' . self::REVEALED_CLASS . ')';
		}

		if ( empty( $selectors ) ) {
			return '';
		}

		$rule = implode( ',', $selectors ) . '{display:none;}';
		$css  = '';

		foreach ( self::get_visible_media_conditions( $settings ) as $condition ) {
			$css .= '@media (scripting: enabled)' . $condition . '{' . $rule . '}';
		}

		return $css;
	}

	/**
	 * Get the width conditions of the devices where the widget is visible.
	 *
	 * Neighbouring visible devices are merged into one range. An empty
	 * string means every device.
	 *
	 * @since NEXT
	 * @access private
	 * @static
	 *
	 * @param array $settings Widget settings.
	 *
	 * @return array Media query conditions, for example ' and (max-width:767px)'.
	 */
	private static function get_visible_media_conditions( array $settings ) {
		$breakpoints = \Elementor\Plugin::$instance->breakpoints;
		$devices     = $breakpoints->get_active_devices_list();
		$ranges      = [];
		$open        = false;

		foreach ( $devices as $index => $device ) {
			if ( isset( $settings[ 'hide_' . $device ] ) && 'hidden-' . $device === $settings[ 'hide_' . $device ] ) {
				$open = false;
				continue;
			}

			$max = self::get_device_max_width( $device, $devices, $index );

			if ( $open ) {
				$ranges[ count( $ranges ) - 1 ]['max'] = $max;
				continue;
			}

			$ranges[] = [
				'min' => 0 === $index ? null : $breakpoints->get_device_min_breakpoint( $device ),
				'max' => $max,
			];
			$open     = true;
		}

		return array_map(
			function( $range ) {
				return ( null === $range['min'] ? '' : ' and (min-width:' . $range['min'] . 'px)' ) .
					( null === $range['max'] ? '' : ' and (max-width:' . $range['max'] . 'px)' );
			},
			$ranges
		);
	}

	/**
	 * Get the largest width of a device, or null when it has none.
	 *
	 * @since NEXT
	 * @access private
	 * @static
	 *
	 * @param string $device  Device name.
	 * @param array  $devices Active devices, smallest first.
	 * @param int    $index   Position of the device in the list.
	 *
	 * @return int|null
	 */
	private static function get_device_max_width( $device, $devices, $index ) {
		$active = \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints();

		if ( 'desktop' === $device ) {
			// Desktop ends where the next device (widescreen) starts.
			return isset( $devices[ $index + 1 ], $active[ $devices[ $index + 1 ] ] ) ? $active[ $devices[ $index + 1 ] ]->get_value() - 1 : null;
		}

		return 'max' === $active[ $device ]->get_direction() ? $active[ $device ]->get_value() : null;
	}

	/**
	 * Get the clean, unique section IDs of the `sections` repeater.
	 *
	 * @since NEXT
	 * @access public
	 * @static
	 *
	 * @param array $sections Repeater items.
	 *
	 * @return array
	 */
	public static function get_section_ids( $sections ) {
		$ids = array_map(
			function( $section ) {
				return isset( $section['section_id'] ) ? self::sanitize_id( $section['section_id'] ) : '';
			},
			is_array( $sections ) ? $sections : []
		);

		return array_values( array_unique( array_filter( $ids, 'strlen' ) ) );
	}

	/**
	 * Clean a CSS ID typed by the user.
	 *
	 * Elementor prints the CSS ID trimmed and otherwise as typed, so any
	 * character (Unicode included) is kept. A leading `#` is dropped; an ID
	 * with whitespace inside can never match an element and is rejected.
	 *
	 * @since NEXT
	 * @access public
	 * @static
	 *
	 * @param string $section_id Raw ID typed by the user, with or without `#`.
	 *
	 * @return string Empty when the ID is not usable.
	 */
	public static function sanitize_id( $section_id ) {
		$section_id = ltrim( trim( (string) $section_id ), '#' );

		if ( '' === $section_id || ! preg_match( '/^\S+$/u', $section_id ) ) {
			return '';
		}

		return $section_id;
	}

	/**
	 * Escape an ID for a CSS selector, like the browser's `CSS.escape()`.
	 *
	 * @since NEXT
	 * @access public
	 * @static
	 *
	 * @param string $section_id Sanitized ID (UTF-8).
	 *
	 * @return string
	 */
	public static function escape_css_id( $section_id ) {
		$chars   = preg_split( '//u', $section_id, -1, PREG_SPLIT_NO_EMPTY );
		$escaped = '';

		foreach ( $chars as $index => $char ) {
			$escaped .= self::escape_css_char( $char, $index, $chars );
		}

		return $escaped;
	}

	/**
	 * Escape one character of a CSS identifier (CSSOM `serialize an identifier`).
	 *
	 * @since NEXT
	 * @access private
	 * @static
	 *
	 * @param string $char  The character.
	 * @param int    $index Its position.
	 * @param array  $chars All characters of the identifier.
	 *
	 * @return string
	 */
	private static function escape_css_char( $char, $index, array $chars ) {
		// Only ASCII needs escaping; any multibyte character counts as >= 0x80.
		$code = 1 === strlen( $char ) ? ord( $char ) : 0x80;

		if ( 0 === $code ) {
			return "\u{FFFD}";
		}

		if ( self::needs_code_point_escape( $code, $index, $chars ) ) {
			return '\\' . dechex( $code ) . ' ';
		}

		if ( 0 === $index && '-' === $char && 1 === count( $chars ) ) {
			return '\\-';
		}

		if ( $code >= 0x80 || preg_match( '/^[A-Za-z0-9_-]$/', $char ) ) {
			return $char;
		}

		return '\\' . $char;
	}

	/**
	 * Whether a character is written as a code point: control characters, and
	 * a digit at the start (or after a leading hyphen).
	 *
	 * @since NEXT
	 * @access private
	 * @static
	 *
	 * @param int   $code  Character code.
	 * @param int   $index Its position.
	 * @param array $chars All characters of the identifier.
	 *
	 * @return bool
	 */
	private static function needs_code_point_escape( $code, $index, array $chars ) {
		if ( ( $code >= 0x1 && $code <= 0x1F ) || 0x7F === $code ) {
			return true;
		}

		$is_digit = $code >= 0x30 && $code <= 0x39;

		return $is_digit && ( 0 === $index || ( 1 === $index && '-' === $chars[0] ) );
	}
}
