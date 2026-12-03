<?php

namespace JupiterX_Core\Raven\Core\Compatibility\Wpml\Modules;

defined( 'ABSPATH' ) || die();

/**
 * Sort Filter: labels of the sort options.
 */
class Listing_Sort_Filter extends \WPML_Elementor_Module_With_Items {
	public function get_items_field() {
		return 'sort_options';
	}

	public function get_fields() {
		return [ 'title' ];
	}

	protected function get_title( $field ) {
		return 'title' === $field ? esc_html__( 'Raven Sort Filter: Option label', 'jupiterx-core' ) : '';
	}

	protected function get_editor_type( $field ) {
		return 'title' === $field ? 'LINE' : '';
	}
}
