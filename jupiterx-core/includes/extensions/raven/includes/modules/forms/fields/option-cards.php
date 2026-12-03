<?php
/**
 * Cards layout for checkbox and radio options.
 *
 * @package JupiterX_Core\Raven
 * @since 4.64.0
 */

namespace JupiterX_Core\Raven\Modules\Forms\Fields;

defined( 'ABSPATH' ) || die();

use Elementor\Utils as ElementorUtils;

/**
 * Option Cards.
 *
 * Renders checkbox and radio options as selectable cards. In the Cards layout an
 * option line may hold up to four parts: Label|value|Description|icon. The icon is
 * a Font Awesome or Elementor icon class (e.g. "fas fa-palette") or an emoji. Only
 * a part that looks like one of these is used as the icon; any other text is part of
 * the description. The List layout keeps reading options exactly as before.
 *
 * @since 4.64.0
 */
trait Option_Cards {

	/**
	 * Whether the field uses the Cards layout.
	 *
	 * @return bool
	 */
	public function is_cards_layout() {
		return isset( $this->field['option_layout'] ) && 'cards' === $this->field['option_layout'];
	}

	/**
	 * Split a Cards option line into its parts.
	 *
	 * Label and value are the first two parts, as in the List layout. The rest is the
	 * description and the icon. The icon is taken only from a part that is an icon class
	 * or an emoji, at the end (or, if swapped, at the start, before the description).
	 * Any other text stays in the description, pipes included, so words such as "build"
	 * are never shown as an icon.
	 *
	 * @param string $option Option line.
	 * @return array label, value, description, icon.
	 */
	public static function parse_card_option( $option ) {
		$parts = explode( '|', (string) $option );
		$label = trim( $parts[0] );
		$value = isset( $parts[1] ) ? trim( $parts[1] ) : '';
		$value = '' !== $value ? $value : $label;
		$rest  = array_slice( $parts, 2 );
		$icon  = '';

		if ( ! empty( $rest ) ) {
			$last  = trim( end( $rest ) );
			$first = trim( reset( $rest ) );

			if ( self::is_card_icon_class( $last ) || ( count( $rest ) > 1 && self::is_card_icon_text( $last ) ) ) {
				array_pop( $rest );
				$icon = $last;
			} elseif ( count( $rest ) > 1 && ( self::is_card_icon_class( $first ) || self::is_card_icon_text( $first ) ) ) {
				array_shift( $rest );
				$icon = $first;
			}
		}

		// Empty parts left at either end (e.g. "Label|value|description|") are not description text.
		return [ $label, $value, trim( implode( '|', $rest ), " \t\n\r\0\x0B|" ), $icon ];
	}

	/**
	 * Whether a part is a Font Awesome or Elementor icon class, e.g. "fas fa-desktop",
	 * "fa-solid fa-desktop" or "eicon-check". Plain words never match, and neither does a
	 * Font Awesome name without its style ("fa-bolt"), which shows no icon.
	 *
	 * @param string $text Part of an option line.
	 * @return bool
	 */
	public static function is_card_icon_class( $text ) {
		return (bool) preg_match( '/^(?:fa[a-z]?|fa-(?:solid|regular|brands))\s+fa-[a-z0-9-]+(?:\s+fa-[a-z0-9-]+)*$|^eicon-[a-z0-9-]+$/', (string) $text );
	}

	/**
	 * Whether a part is an emoji or a symbol such as "★" or "→": up to 16 symbol characters,
	 * with the joiners, skin tones and keycaps emoji use. Prices and other text ("€95",
	 * "$95", "01", "…") stay text.
	 *
	 * @param string $text Part of an option line.
	 * @return bool
	 */
	public static function is_card_icon_text( $text ) {
		$symbol = '(?:\p{So}|(?![\x00-\x7F])\p{Sm}|[0-9#*]\x{FE0F}?\x{20E3})';

		return (bool) preg_match( '/^(?=.{1,16}$)' . $symbol . '(?:' . $symbol . '|\p{Sk}|\p{Mn}|\p{Me}|\x{200D}|\x{FE0F})*$/u', (string) $text );
	}

	/**
	 * Accepted values of a Cards field, for server-side checks that read the option lines
	 * (hooked to jupiterx_core_form_field_option_values).
	 *
	 * @param string[] $values Values parsed from "Label|value" lines.
	 * @param array    $field  Field settings.
	 * @return string[]
	 */
	public static function filter_card_option_values( $values, $field ) {
		if (
			! is_array( $field ) ||
			empty( $field['option_layout'] ) ||
			'cards' !== $field['option_layout'] ||
			! in_array( isset( $field['type'] ) ? $field['type'] : '', [ 'checkbox', 'radio' ], true )
		) {
			return $values;
		}

		$lines = preg_split( '/\r\n|\r|\n/', isset( $field['field_options'] ) ? (string) $field['field_options'] : '', -1, PREG_SPLIT_NO_EMPTY );

		return array_map( function( $line ) {
			return self::parse_card_option( $line )[1];
		}, $lines );
	}

	/**
	 * Translate a card description. Same lookup as option labels, with its own filter, so a translation
	 * keyed by field and option index can tell a description from its title.
	 *
	 * @param string $description  Description from the option line.
	 * @param int    $option_index Option index.
	 * @return string
	 */
	protected function translate_card_description( $description, $option_index ) {
		$decoded    = wp_specialchars_decode( $description, ENT_QUOTES | ENT_HTML5 );
		$translated = __( $decoded, 'jupiterx-core' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- User-defined string from form field settings.

		/**
		 * Filters the translated description of an option card.
		 *
		 * @since 4.64.0
		 *
		 * @param string $translated   Translated description.
		 * @param string $decoded      Original description.
		 * @param string $field_id     Field ID.
		 * @param int    $option_index Option index.
		 * @param string $field_type   checkbox or radio.
		 */
		return apply_filters(
			'jupiterx_core_raven_form_field_option_description',
			$translated,
			$decoded,
			isset( $this->field['_id'] ) ? $this->field['_id'] : '',
			(int) $option_index,
			$this->get_type()
		);
	}

	/**
	 * One column on phones for forms with cards, unless Mobile columns are set. Added to the post CSS at the
	 * site's own mobile breakpoint; forms without cards get nothing
	 * (hooked to elementor/element/parse_css).
	 *
	 * @param \Elementor\Core\Files\CSS\Post $post_css Post CSS file.
	 * @param \Elementor\Element_Base          $element  Element.
	 */
	public static function add_mobile_column_default( $post_css, $element ) {
		if ( 'raven-form' !== $element->get_name() ) {
			return;
		}

		$settings = $element->get_settings();

		if ( ! empty( $settings['option_cards_columns_mobile'] ) || empty( $settings['fields'] ) || ! is_array( $settings['fields'] ) ) {
			return;
		}

		$has_cards = false;

		foreach ( $settings['fields'] as $field ) {
			if ( isset( $field['option_layout'] ) && 'cards' === $field['option_layout'] ) {
				$has_cards = true;
				break;
			}
		}

		if ( ! $has_cards ) {
			return;
		}

		$post_css->get_stylesheet()->add_rules(
			$post_css->get_element_unique_selector( $element ) . ' .raven-form .raven-field-subgroup.raven-field-cards',
			[ 'grid-template-columns' => 'repeat(1, minmax(0, 1fr))' ],
			[ 'max' => 'mobile' ]
		);
	}

	/**
	 * Markup of a card icon.
	 *
	 * @param string $icon Icon class or text.
	 * @return string
	 */
	protected function render_card_icon( $icon ) {
		if ( '' === $icon ) {
			return '';
		}

		if ( self::is_card_icon_class( $icon ) ) {
			$this->enqueue_card_icon_style( $icon );

			return '<span class="raven-field-card-icon" aria-hidden="true"><i class="' . esc_attr( $icon ) . '"></i></span>';
		}

		return '<span class="raven-field-card-icon" aria-hidden="true">' . esc_html( $icon ) . '</span>';
	}

	/**
	 * Load the icon font a card icon class needs.
	 *
	 * @param string $icon Icon class.
	 */
	private function enqueue_card_icon_style( $icon ) {
		if ( 0 === strpos( $icon, 'eicon' ) ) {
			wp_enqueue_style( 'elementor-icons' );
			return;
		}

		$style = 'elementor-icons-fa-solid';

		if ( preg_match( '/^(fab|fa-brands)\s/', $icon ) ) {
			$style = 'elementor-icons-fa-brands';
		} elseif ( preg_match( '/^(far|fa-regular)\s/', $icon ) ) {
			$style = 'elementor-icons-fa-regular';
		}

		wp_enqueue_style( $style );
	}

	/**
	 * Print the options as cards.
	 *
	 * @param array  $options    Option lines.
	 * @param string $input_type checkbox or radio.
	 */
	protected function render_option_cards( $options, $input_type ) {
		$id            = $this->get_id();
		$random_string = $this->generate_random_string();
		$group_label   = trim( wp_strip_all_tags( (string) $this->get_label() ) );
		$html          = '<div class="raven-field-subgroup raven-field-cards" role="group"' . ( '' !== $group_label ? ' aria-label="' . esc_attr( $group_label ) . '"' : '' ) . '>';

		foreach ( $options as $key => $option ) {
			list( $label, $value, $description, $icon ) = self::parse_card_option( $option );

			$element_id = $id . $key;
			$html_id    = 'form-field-' . $id . '-' . $key . '-' . $random_string;

			$this->widget->add_render_attribute(
				$element_id,
				array_merge(
					[
						'type' => $input_type,
						'value' => $value,
						'id' => $html_id,
						'name' => "fields[{$id}]" . ( count( $options ) > 1 ? '[]' : '' ),
					],
					$this->get_data_custom_id_attributes()
				)
			);

			if ( '' !== $description ) {
				// Named by the title alone, described by the description, so the description is read once.
				$this->widget->add_render_attribute( $element_id, 'aria-labelledby', $html_id . '-title' );
				$this->widget->add_render_attribute( $element_id, 'aria-describedby', $html_id . '-desc' );
			}

			$html .= '<span class="raven-field-option raven-field-option-' . esc_attr( $input_type ) . ' raven-field-option-card">';
			$html .= '<input ' . $this->widget->get_render_attribute_string( $element_id ) . ' class="raven-field">';
			$html .= '<label for="' . esc_attr( $html_id ) . '" class="raven-field-label raven-field-card">';
			$html .= '<span class="raven-field-card-indicator" aria-hidden="true"></span>';
			$html .= $this->render_card_icon( $icon );
			$html .= '<span class="raven-field-card-text"><span class="raven-field-card-title" id="' . esc_attr( $html_id . '-title' ) . '">' . wp_kses_post( $this->translate_field_option_label( $label, $key ) ) . '</span>';

			if ( '' !== $description ) {
				$html .= '<span class="raven-field-card-description" id="' . esc_attr( $html_id . '-desc' ) . '">' . wp_kses_post( $this->translate_card_description( $description, $key ) ) . '</span>';
			}

			$html .= '</span></label></span>';
		}

		$html .= '</div>';

		ElementorUtils::print_unescaped_internal_string( $html );
	}
}
