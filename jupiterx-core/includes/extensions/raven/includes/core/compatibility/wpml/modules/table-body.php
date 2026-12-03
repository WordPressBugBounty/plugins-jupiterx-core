<?php

namespace JupiterX_Core\Raven\Core\Compatibility\Wpml\Modules;

defined( 'ABSPATH' ) || die();

class Table_Body extends \WPML_Elementor_Module_With_Items {
	public function get_items_field() {
		return 'table_body';
	}

	public function get_fields() {
		return [
			'cell_text',
			'cell_link' => [ 'url' ],
		];
	}

	protected function get_title( $field ) {
		switch ( $field ) {
			case 'cell_text':
				return esc_html__( 'Raven Table: Cell Text', 'jupiterx-core' );

			case 'url':
				return esc_html__( 'Raven Table: Cell Link', 'jupiterx-core' );

			default:
				return '';
		}
	}

	protected function get_editor_type( $field ) {
		switch ( $field ) {
			case 'cell_text':
				return 'AREA';

			case 'url':
				return 'LINK';

			default:
				return '';
		}
	}
}
