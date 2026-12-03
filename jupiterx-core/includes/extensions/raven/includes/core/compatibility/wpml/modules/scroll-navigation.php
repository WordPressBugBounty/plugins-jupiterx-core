<?php

namespace JupiterX_Core\Raven\Core\Compatibility\Wpml\Modules;

defined( 'ABSPATH' ) || die();

class Scroll_Navigation extends \WPML_Elementor_Module_With_Items {
	public function get_items_field() {
		return 'item_list';
	}

	public function get_fields() {
		return [ 'item_label' ];
	}

	protected function get_title( $field ) {
		if ( 'item_label' === $field ) {
			return esc_html__( 'Raven Scroll Navigation: Label', 'jupiterx-core' );
		}

		return '';
	}

	protected function get_editor_type( $field ) {
		if ( 'item_label' === $field ) {
			return 'LINE';
		}

		return '';
	}
}
