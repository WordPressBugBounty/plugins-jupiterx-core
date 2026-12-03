<?php

namespace JupiterX_Core\Raven\Core\Compatibility\Wpml\Modules;

defined( 'ABSPATH' ) || die();

class Table_Footer extends \WPML_Elementor_Module_With_Items {
	public function get_items_field() {
		return 'table_footer';
	}

	public function get_fields() {
		return [ 'cell_text' ];
	}

	protected function get_title( $field ) {
		switch ( $field ) {
			case 'cell_text':
				return esc_html__( 'Raven Table: Footer Cell Text', 'jupiterx-core' );

			default:
				return '';
		}
	}

	protected function get_editor_type( $field ) {
		switch ( $field ) {
			case 'cell_text':
				return 'LINE';

			default:
				return '';
		}
	}
}
