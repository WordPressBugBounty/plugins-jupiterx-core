<?php

namespace JupiterX_Core\Raven\Core\Compatibility\Wpml\Modules;

defined( 'ABSPATH' ) || die();

/**
 * Listing Filter: labels of manually entered options (the values stay as stored).
 */
class Listing_Filter extends \WPML_Elementor_Module_With_Items {
	public function get_items_field() {
		return 'options';
	}

	public function get_fields() {
		return [ 'label' ];
	}

	protected function get_title( $field ) {
		return 'label' === $field ? esc_html__( 'Raven Listing Filter: Option label', 'jupiterx-core' ) : '';
	}

	protected function get_editor_type( $field ) {
		return 'label' === $field ? 'LINE' : '';
	}
}
