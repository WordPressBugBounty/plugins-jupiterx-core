<?php
/**
 * Gallery and Repeater field types for ACF free (Jupiter X Listings).
 *
 * Registered only when no other plugin (ACF Pro, Secure Custom Fields) provides them.
 *
 * @package JupiterX_Core\Custom_Fields
 * @since NEXT
 */

defined( 'ABSPATH' ) || die();

/**
 * Registers the field types and their admin assets.
 */
class JupiterX_Core_ACF_Field_Types {

	/**
	 * Hook into ACF.
	 */
	public static function init() {
		// After ACF Pro and Secure Custom Fields have added their own types.
		add_action( 'acf/include_field_types', [ __CLASS__, 'register' ], 20 );
	}

	/**
	 * Register each type that is still missing.
	 */
	public static function register() {
		if ( ! function_exists( 'acf_register_field_type' ) || ! class_exists( 'acf_field' ) ) {
			return;
		}

		$types = [
			'gallery'  => 'JupiterX_Core_ACF_Field_Gallery',
			'repeater' => 'JupiterX_Core_ACF_Field_Repeater',
		];

		$registered = false;

		foreach ( $types as $type => $class ) {
			if ( acf_get_field_type( $type ) ) {
				continue;
			}

			require_once __DIR__ . '/class-' . $type . '.php';

			acf_register_field_type( $class );

			$registered = true;
		}

		if ( $registered ) {
			add_action( 'acf/field_group/admin_enqueue_scripts', [ __CLASS__, 'unmark_pro_types' ] );
		}
	}

	/**
	 * ACF free lists Gallery and Repeater as PRO only on the field group screen (type picker
	 * and select); drop the types registered here from that list so new fields can use them.
	 */
	public static function unmark_pro_types() {
		if ( ! function_exists( 'acf_get_pro_field_types' ) || ! function_exists( 'acf_localize_data' ) ) {
			return;
		}

		$pro_types = acf_get_pro_field_types();

		foreach ( array_keys( $pro_types ) as $type ) {
			$instance = acf_get_field_type( $type );

			if ( $instance && 0 === strpos( get_class( $instance ), 'JupiterX_Core_ACF_Field_' ) ) {
				unset( $pro_types[ $type ] );
			}
		}

		acf_localize_data( [ 'PROFieldTypes' => $pro_types ] );
	}

	/**
	 * Admin script and style, once per page.
	 */
	public static function enqueue_assets() {
		$url     = trailingslashit( jupiterx_core()->plugin_url() ) . 'includes/custom-fields/acf-field-types/assets/';
		$version = jupiterx_core()->version();

		wp_enqueue_media();
		wp_enqueue_script( 'jupiterx-acf-field-types', $url . 'field-types.js', [ 'jquery', 'jquery-ui-sortable', 'acf-input' ], $version, true );
		wp_localize_script(
			'jupiterx-acf-field-types',
			'jupiterxAcfFieldTypes',
			[
				'selectImages' => __( 'Select Images', 'jupiterx-core' ),
				'removeImage'  => __( 'Remove image', 'jupiterx-core' ),
			]
		);
		wp_enqueue_style( 'jupiterx-acf-field-types', $url . 'field-types.css', [], $version );
	}
}

JupiterX_Core_ACF_Field_Types::init();
