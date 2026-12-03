<?php
/**
 * Arithmetic formulas for the Calculated form field.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Forms\Classes;

defined( 'ABSPATH' ) || die();

/**
 * Evaluates formulas such as `[field id="price"] * [field id="nights"] + 20`.
 *
 * Only numbers, + - * / ( ), commas and the functions min, max, round, ceil, floor and abs
 * are accepted; there is no eval(). The browser runs the same rules (form-calculated.js), and
 * both sides must give the same result for the same input:
 * - field values are read with to_number() (see there for the separators),
 * - rounding is half away from zero (round( -2.5 ) = -3) after trimming float noise to
 *   15 significant digits (round( 1.005, 2 ) = 1.01),
 * - a division by zero gives 0, and a result of 1e15 or more is invalid,
 * - Unicode spaces in the formula count as spaces,
 * - a calculated field used in another formula counts with its rounded value; a loop between
 *   calculated fields makes all of them empty.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Formula {

	/**
	 * Allowed functions.
	 */
	const FUNCTIONS = [ 'min', 'max', 'round', 'ceil', 'floor', 'abs' ];

	/**
	 * Field reference pattern.
	 */
	const FIELD_PATTERN = '/\[field[^\]]*id="([\w\-]+)"[^\]]*\]/';

	/**
	 * Highest number of decimals.
	 */
	const MAX_DECIMALS = 10;

	/**
	 * Results must stay below this (larger doubles are not exact integers any more).
	 */
	const MAX_RESULT = 1e15;

	/**
	 * Tokens of the formula being evaluated.
	 *
	 * @var array
	 */
	private $tokens = [];

	/**
	 * Position in $tokens.
	 *
	 * @var int
	 */
	private $position = 0;

	/**
	 * Values of the field references (@0, @1, ...).
	 *
	 * @var float[]
	 */
	private $values = [];

	/**
	 * Field IDs a formula refers to.
	 *
	 * @param string $formula Formula.
	 * @return string[]
	 */
	public static function get_field_ids( $formula ) {
		preg_match_all( self::FIELD_PATTERN, (string) $formula, $matches );

		return array_values( array_unique( $matches[1] ) );
	}

	/**
	 * Number in a field value. Arrays (checkboxes, multiple selects) are added up.
	 *
	 * - Arabic-Indic, Persian and full-width digits, the minus sign "−" and the Arabic and
	 *   full-width separators count as their ASCII forms.
	 * - Spaces are dropped ("1 250" is 1250), other symbols too ("$-5" is -5); letters end a
	 *   number and the first number wins ("3 nights" is 3, "1-2" is 1).
	 * - When both "." and "," appear, the last one is the decimal separator ("1,250.50" and
	 *   "1.250,50" are 1250.5). A single "," is a decimal separator ("12,5" is 12.5) unless it
	 *   groups thousands ("1,250" is 1250).
	 * - An exponent is read ("1e5" is 100000).
	 * - Anything else is 0.
	 *
	 * @param mixed $value Field value.
	 * @return float
	 */
	public static function to_number( $value ) {
		if ( is_array( $value ) ) {
			$total = 0.0;

			foreach ( $value as $item ) {
				$total += self::to_number( $item );
			}

			return $total;
		}

		$text = preg_replace( '/[^0-9A-Za-z.,+\-]/', '', strtr( (string) $value, self::get_character_map() ) );

		if ( ! preg_match( '/-?(?:[0-9][0-9.,]*|[.,][0-9][0-9.,]*)([eE][\-+]?[0-9]+)?/', $text, $matches ) ) {
			return 0.0;
		}

		$exponent = isset( $matches[1] ) ? $matches[1] : '';
		$number   = substr( $matches[0], 0, strlen( $matches[0] ) - strlen( $exponent ) );
		$dot      = strrpos( $number, '.' );
		$comma    = strrpos( $number, ',' );

		if ( false !== $dot && false !== $comma ) {
			$number = $comma > $dot ? str_replace( [ '.', ',' ], [ '', '.' ], $number ) : str_replace( ',', '', $number );
		} elseif ( false !== $comma ) {
			$is_decimal = 1 === substr_count( $number, ',' ) && ! preg_match( '/^-?[1-9][0-9]{0,2},[0-9]{3}$/', $number );
			$number     = $is_decimal ? str_replace( ',', '.', $number ) : str_replace( ',', '', $number );
		} elseif ( substr_count( $number, '.' ) > 1 ) {
			$number = str_replace( '.', '', $number );
		}

		if ( ! preg_match( '/^-?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)/', $number, $matches ) ) {
			return 0.0;
		}

		return (float) ( $matches[0] . $exponent );
	}

	/**
	 * Characters read as ASCII digits, signs and separators, and spaces that are dropped.
	 * The browser uses the same list.
	 *
	 * @return array<string, string>
	 */
	private static function get_character_map() {
		static $map = null;

		if ( null !== $map ) {
			return $map;
		}

		$map = [];

		foreach ( [ 0x0660, 0x06F0, 0xFF10 ] as $zero ) {
			for ( $digit = 0; $digit <= 9; $digit++ ) {
				$map[ self::utf8( $zero + $digit ) ] = (string) $digit;
			}
		}

		foreach ( [ 0x2212, 0xFE63, 0xFF0D ] as $minus ) {
			$map[ self::utf8( $minus ) ] = '-';
		}

		$map[ self::utf8( 0x066B ) ] = '.';
		$map[ self::utf8( 0xFF0E ) ] = '.';
		$map[ self::utf8( 0x066C ) ] = ',';
		$map[ self::utf8( 0xFF0C ) ] = ',';

		foreach ( self::get_unicode_spaces() as $space ) {
			$map[ self::utf8( $space ) ] = '';
		}

		return $map;
	}

	/**
	 * Unicode spaces (beyond ASCII) that JavaScript's \s matches.
	 *
	 * @return int[]
	 */
	private static function get_unicode_spaces() {
		return array_merge( [ 0x00A0, 0x1680 ], range( 0x2000, 0x200A ), [ 0x2028, 0x2029, 0x202F, 0x205F, 0x3000, 0xFEFF ] );
	}

	/**
	 * UTF-8 character of a code point.
	 *
	 * @param int $code Code point.
	 * @return string
	 */
	private static function utf8( $code ) {
		return html_entity_decode( '&#' . $code . ';', ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Formula with Unicode spaces (pasted from documents) turned into plain spaces.
	 *
	 * @param string $formula Formula.
	 * @return string
	 */
	private static function normalize_spaces( $formula ) {
		$spaces = [];

		foreach ( self::get_unicode_spaces() as $space ) {
			$spaces[ self::utf8( $space ) ] = ' ';
		}

		return strtr( (string) $formula, $spaces );
	}

	/**
	 * Round half away from zero, the same way as the browser.
	 *
	 * @param float $value    Number.
	 * @param int   $decimals Decimals (-10 to 10).
	 * @return float
	 */
	public static function round( $value, $decimals = 0 ) {
		$decimals = max( -self::MAX_DECIMALS, min( self::MAX_DECIMALS, (int) $decimals ) );
		$factor   = (float) ( '1' . str_repeat( '0', abs( $decimals ) ) );
		$scaled   = $decimals >= 0 ? abs( $value ) * $factor : abs( $value ) / $factor;

		if ( ! is_finite( $scaled ) ) {
			return $value;
		}

		// Drop float noise (1.005 * 100 = 100.49999999999999) before rounding; "e" is locale independent.
		$scaled  = (float) sprintf( '%.14e', $scaled );
		$rounded = floor( $scaled + 0.5 );
		$result  = $decimals >= 0 ? $rounded / $factor : $rounded * $factor;

		if ( 0.0 === $result ) {
			return 0.0;
		}

		return $value < 0 ? -$result : $result;
	}

	/**
	 * Text of a result with a fixed number of decimals ("1234.50"), the same as the browser.
	 *
	 * @param float $value    Number.
	 * @param int   $decimals Decimals (0 to 10).
	 * @return string
	 */
	public static function format( $value, $decimals ) {
		$decimals = max( 0, min( self::MAX_DECIMALS, (int) $decimals ) );

		// "F" is locale independent.
		return sprintf( '%.' . $decimals . 'F', self::round( $value, $decimals ) );
	}

	/**
	 * Evaluate a formula.
	 *
	 * @param string               $formula Formula with [field id="..."] references.
	 * @param array<string, mixed> $values  Field values by field ID (numbers or raw values).
	 * @return float|null Null when the formula is not valid.
	 */
	public static function evaluate( $formula, array $values ) {
		$numbers    = [];
		$expression = preg_replace_callback(
			self::FIELD_PATTERN,
			function ( $matches ) use ( $values, &$numbers ) {
				$value     = isset( $values[ $matches[1] ] ) ? $values[ $matches[1] ] : 0.0;
				$numbers[] = is_float( $value ) || is_int( $value ) ? (float) $value : self::to_number( $value );

				return '@' . ( count( $numbers ) - 1 );
			},
			self::normalize_spaces( $formula )
		);

		$parser = new self();

		return $parser->parse( $expression, $numbers );
	}

	/**
	 * Compute several calculated fields that may refer to each other.
	 *
	 * The values of the calculated fields themselves are never read from $values: each one is
	 * computed from its formula, after the calculated fields it refers to.
	 *
	 * @param array<string, array{formula: string, precision: int}> $calculated Calculated fields by ID.
	 * @param array<string, mixed>                                 $values     Values of the other fields by ID.
	 * @return array<string, string> Formatted results by ID; empty when invalid or in a loop.
	 */
	public static function compute_all( array $calculated, array $values ) {
		$results = [];
		$state   = [];

		foreach ( array_keys( $calculated ) as $id ) {
			self::compute_one( (string) $id, $calculated, $values, $results, $state );
		}

		$output = [];

		foreach ( $calculated as $id => $field ) {
			$output[ $id ] = null === $results[ $id ] ? '' : self::format( $results[ $id ], $field['precision'] );
		}

		return $output;
	}

	/**
	 * Compute one calculated field (depth first).
	 *
	 * @param string $id         Field ID.
	 * @param array  $calculated Calculated fields by ID.
	 * @param array  $values     Values of the other fields.
	 * @param array  $results    Rounded results by ID (filled in).
	 * @param array  $state      Visit state by ID (filled in).
	 * @return float|null
	 */
	private static function compute_one( $id, array $calculated, array $values, array &$results, array &$state ) {
		if ( isset( $state[ $id ] ) ) {
			// A field still being computed means a loop.
			return 'done' === $state[ $id ] ? $results[ $id ] : null;
		}

		$state[ $id ] = 'computing';
		$formula      = (string) $calculated[ $id ]['formula'];
		$inputs       = $values;
		$valid        = true;

		foreach ( self::get_field_ids( $formula ) as $ref ) {
			if ( ! isset( $calculated[ $ref ] ) ) {
				continue;
			}

			$inputs[ $ref ] = self::compute_one( $ref, $calculated, $values, $results, $state );
			$valid          = $valid && null !== $inputs[ $ref ];
		}

		$result = $valid ? self::evaluate( $formula, $inputs ) : null;

		$results[ $id ] = null === $result ? null : self::round( $result, max( 0, (int) $calculated[ $id ]['precision'] ) );
		$state[ $id ]   = 'done';

		return $results[ $id ];
	}

	/**
	 * Evaluate an expression with numbers and @N references.
	 *
	 * @param string $expression Expression.
	 * @param array  $values     Values of the @N references.
	 * @return float|null
	 */
	public function parse( $expression, array $values = [] ) {
		if ( ! preg_match_all( '/\s*([0-9]*\.?[0-9]+(?:[eE][\-+]?[0-9]+)?|@[0-9]+|[a-z]+|[+\-*\/(),])\s*/', $expression, $matches ) ) {
			return null;
		}

		// Anything the tokenizer skipped is not allowed.
		if ( implode( '', $matches[0] ) !== $expression ) {
			return null;
		}

		$this->tokens   = $matches[1];
		$this->position = 0;
		$this->values   = array_values( $values );

		$result = $this->parse_expression();

		// Results from 1e15 on lose precision and print differently in the browser: invalid on both sides.
		if ( null === $result || count( $this->tokens ) !== $this->position || ! is_finite( $result ) || abs( $result ) >= self::MAX_RESULT ) {
			return null;
		}

		return $result;
	}

	/**
	 * @return string|null Current token.
	 */
	private function peek() {
		return isset( $this->tokens[ $this->position ] ) ? $this->tokens[ $this->position ] : null;
	}

	/**
	 * @return float|null
	 */
	private function parse_expression() {
		$value = $this->parse_term();

		while ( null !== $value && in_array( $this->peek(), [ '+', '-' ], true ) ) {
			$operator = $this->tokens[ $this->position++ ];
			$right    = $this->parse_term();

			if ( null === $right ) {
				return null;
			}

			$value = '+' === $operator ? $value + $right : $value - $right;
		}

		return $value;
	}

	/**
	 * @return float|null
	 */
	private function parse_term() {
		$value = $this->parse_factor();

		while ( null !== $value && in_array( $this->peek(), [ '*', '/' ], true ) ) {
			$operator = $this->tokens[ $this->position++ ];
			$right    = $this->parse_factor();

			if ( null === $right ) {
				return null;
			}

			if ( '*' === $operator ) {
				$value *= $right;
			} else {
				$value = 0.0 === (float) $right ? 0.0 : $value / $right;
			}
		}

		return $value;
	}

	/**
	 * @return float|null
	 */
	private function parse_factor() {
		$token = $this->peek();

		if ( null === $token ) {
			return null;
		}

		if ( '-' === $token || '+' === $token ) {
			return $this->parse_sign( $token );
		}

		if ( '(' === $token ) {
			return $this->parse_group();
		}

		if ( '@' === $token[0] ) {
			++$this->position;
			$index = (int) substr( $token, 1 );

			return isset( $this->values[ $index ] ) ? (float) $this->values[ $index ] : null;
		}

		if ( is_numeric( $token ) ) {
			++$this->position;

			return (float) $token;
		}

		return in_array( $token, self::FUNCTIONS, true ) ? $this->parse_function( $token ) : null;
	}

	/**
	 * @param string $sign "+" or "-".
	 * @return float|null Value of a signed factor.
	 */
	private function parse_sign( $sign ) {
		++$this->position;
		$value = $this->parse_factor();

		if ( null === $value ) {
			return null;
		}

		return '-' === $sign ? -$value : $value;
	}

	/**
	 * @return float|null Value of an expression in parentheses.
	 */
	private function parse_group() {
		++$this->position;
		$value = $this->parse_expression();

		if ( ')' !== $this->peek() ) {
			return null;
		}

		++$this->position;

		return $value;
	}

	/**
	 * @param string $name Function name.
	 * @return float|null
	 */
	private function parse_function( $name ) {
		++$this->position;

		if ( '(' !== $this->peek() ) {
			return null;
		}

		++$this->position;

		$args = [ $this->parse_expression() ];

		while ( ',' === $this->peek() ) {
			++$this->position;
			$args[] = $this->parse_expression();
		}

		if ( ')' !== $this->peek() || in_array( null, $args, true ) ) {
			return null;
		}

		++$this->position;

		switch ( $name ) {
			case 'min':
				return (float) min( $args );
			case 'max':
				return (float) max( $args );
			case 'round':
				return self::round( $args[0], isset( $args[1] ) ? $args[1] : 0 );
			case 'ceil':
				return ceil( $args[0] );
			case 'floor':
				return floor( $args[0] );
		}

		return abs( $args[0] );
	}
}
