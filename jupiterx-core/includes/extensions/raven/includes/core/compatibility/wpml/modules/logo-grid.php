<?php

namespace JupiterX_Core\Raven\Core\Compatibility\Wpml\Modules;

defined( 'ABSPATH' ) || die();

class Logo_Grid extends \WPML_Elementor_Module_With_Items {
	public function get_items_field() {
		return 'logos';
	}

	public function get_fields() {
		return [
			'logo_name',
			'logo_link' => [ 'url' ],
		];
	}

	protected function get_title( $field ) {
		switch ( $field ) {
			case 'logo_name':
				return esc_html__( 'Raven Logo Grid: Logo Name', 'jupiterx-core' );

			case 'url':
				return esc_html__( 'Raven Logo Grid: Logo Link', 'jupiterx-core' );

			default:
				return '';
		}
	}

	protected function get_editor_type( $field ) {
		switch ( $field ) {
			case 'logo_name':
				return 'LINE';

			case 'url':
				return 'LINK';

			default:
				return '';
		}
	}
}
