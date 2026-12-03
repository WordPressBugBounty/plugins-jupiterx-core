<?php

namespace JupiterX_Core\Raven\Core\Compatibility\Wpml\Modules;

defined( 'ABSPATH' ) || die();

class Price_List_Tags extends \WPML_Elementor_Module_With_Items {
	public function get_items_field() {
		return 'tag_types';
	}

	public function get_fields() {
		return [
			'tag_label',
			'tag_name',
		];
	}

	protected function get_title( $field ) {
		switch ( $field ) {
			case 'tag_label':
				return esc_html__( 'Raven Price List: Tag Label', 'jupiterx-core' );

			case 'tag_name':
				return esc_html__( 'Raven Price List: Tag Name', 'jupiterx-core' );

			default:
				return '';
		}
	}

	protected function get_editor_type( $field ) {
		switch ( $field ) {
			case 'tag_label':
			case 'tag_name':
				return 'LINE';

			default:
				return '';
		}
	}
}
