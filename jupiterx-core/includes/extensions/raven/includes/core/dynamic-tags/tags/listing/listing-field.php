<?php
/**
 * Listing Field dynamic tag (Jupiter X Listings).
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Core\Dynamic_Tags\Tags\Listing;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as Dynamic_Tags_Module;
use JupiterX_Core\Raven\Modules\Listing_Fields\Classes\Field_Value;

defined( 'ABSPATH' ) || die();

/**
 * Any custom field of the current post or term, with date, number and choice-label formatting.
 *
 * Prefix and suffix use the tag's Before and After settings.
 */
class Listing_Field extends Tag {

	public function get_name() {
		return 'jupiterx-listing-field';
	}

	public function get_title() {
		return esc_html__( 'Listing Field', 'jupiterx-core' );
	}

	public function get_group() {
		return 'listing';
	}

	public function get_categories() {
		return [
			Dynamic_Tags_Module::TEXT_CATEGORY,
			Dynamic_Tags_Module::NUMBER_CATEGORY,
			Dynamic_Tags_Module::URL_CATEGORY,
			Dynamic_Tags_Module::POST_META_CATEGORY,
		];
	}

	public function get_panel_template_setting_key() {
		return 'field';
	}

	public function is_settings_required() {
		return true;
	}

	protected function register_controls() {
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
				'label'       => esc_html__( 'Field of', 'jupiterx-core' ),
				'description' => esc_html__( 'Current term: the term of a Loop Grid item that lists terms, or of the term archive being viewed. Elsewhere there is no current term, so nothing is shown on the site. In the editor, a Loop Item template (and Current term without a term) previews the first post or term that has a value for this field.', 'jupiterx-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'post',
				'options'     => [
					'post' => esc_html__( 'Current post', 'jupiterx-core' ),
					'term' => esc_html__( 'Current term', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'format',
			[
				'label'   => esc_html__( 'Format', 'jupiterx-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => [
					'auto'   => esc_html__( 'Automatic', 'jupiterx-core' ),
					'text'   => esc_html__( 'Saved value', 'jupiterx-core' ),
					'labels' => esc_html__( 'Choice labels', 'jupiterx-core' ),
					'date'   => esc_html__( 'Date', 'jupiterx-core' ),
					'number' => esc_html__( 'Number', 'jupiterx-core' ),
					'posts'  => esc_html__( 'Related posts (titles)', 'jupiterx-core' ),
				],
			]
		);

		$this->add_control(
			'posts_linked',
			[
				'label'        => esc_html__( 'Link to the posts', 'jupiterx-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => [ 'format' => 'posts' ],
			]
		);

		$this->add_control(
			'posts_limit',
			[
				'label'       => esc_html__( 'Show at most', 'jupiterx-core' ),
				'description' => esc_html__( 'Leave empty to show all.', 'jupiterx-core' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'condition'   => [ 'format' => 'posts' ],
			]
		);

		$this->add_control(
			'date_format',
			[
				'label'       => esc_html__( 'Date format', 'jupiterx-core' ),
				'description' => esc_html__( 'PHP date format, for example F j, Y. Leave empty for the site setting.', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => [ 'format' => 'date' ],
			]
		);

		$this->add_control(
			'decimals',
			[
				'label'     => esc_html__( 'Decimals', 'jupiterx-core' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 0,
				'min'       => 0,
				'max'       => 6,
				'condition' => [ 'format' => 'number' ],
			]
		);

		$this->add_control(
			'decimal_separator',
			[
				'label'     => esc_html__( 'Decimal separator', 'jupiterx-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '.',
				'condition' => [ 'format' => 'number' ],
			]
		);

		$this->add_control(
			'thousands_separator',
			[
				'label'     => esc_html__( 'Thousands separator', 'jupiterx-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => ',',
				'condition' => [ 'format' => 'number' ],
			]
		);

		$this->add_control(
			'value_format',
			[
				'label'       => esc_html__( 'Text format', 'jupiterx-core' ),
				'description' => esc_html__( 'Optional. HTML around the value, with the placeholder %s (or %1$s) where the value goes. Nothing is shown when the field is empty. Don\'t add a link in a widget that is already a link, such as a Button.', 'jupiterx-core' ), // phpcs:ignore WordPress.WP.I18n.MixedOrderedPlaceholdersText, WordPress.WP.I18n.MissingTranslatorsComment -- Literal placeholders shown to the user.
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 3,
			]
		);

		$this->add_control(
			'delimiter',
			[
				'label'       => esc_html__( 'Separator for several values', 'jupiterx-core' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => ', ',
				'condition'   => [ 'format' => [ 'auto', 'text', 'labels', 'posts' ] ],
			]
		);
	}

	public function render() {
		$settings = $this->get_settings();
		$field    = isset( $settings['field'] ) ? trim( (string) $settings['field'] ) : '';

		if ( '' === $field ) {
			return;
		}

		$value = Field_Value::get_formatted( $field, $settings, Field_Value::get_context( $settings['source'], $field ) );

		if ( '' !== $value && ! empty( $settings['value_format'] ) ) {
			// One pass, so a "%s" inside the value is not replaced again.
			$value = strtr(
				$settings['value_format'],
				[
					'%1$s' => $value,
					'%s'   => $value,
				]
			);
		}

		echo wp_kses_post( $value );
	}
}
