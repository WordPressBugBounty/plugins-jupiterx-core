<?php

namespace JupiterX_Core\Raven\Core\Compatibility\Wpml\Modules;

defined( 'ABSPATH' ) || die();

/**
 * WPML translation of the Video Cards items.
 *
 * @since 4.65.0
 */
class Video_Cards extends \WPML_Elementor_Module_With_Items {
	public function get_items_field() {
		return 'cards';
	}

	public function get_fields() {
		return [
			'video_url',
			'title',
			'description',
			'badge_label',
			'cta_text',
			'cta_link' => [ 'url' ],
		];
	}

	protected function get_title( $field ) {
		switch ( $field ) {
			case 'video_url':
				return esc_html__( 'Raven Video Cards: Video URL', 'jupiterx-core' );

			case 'title':
				return esc_html__( 'Raven Video Cards: Title', 'jupiterx-core' );

			case 'description':
				return esc_html__( 'Raven Video Cards: Description', 'jupiterx-core' );

			case 'badge_label':
				return esc_html__( 'Raven Video Cards: Badge text', 'jupiterx-core' );

			case 'cta_text':
				return esc_html__( 'Raven Video Cards: CTA text', 'jupiterx-core' );

			case 'url':
				return esc_html__( 'Raven Video Cards: CTA link', 'jupiterx-core' );

			default:
				return '';
		}
	}

	protected function get_editor_type( $field ) {
		switch ( $field ) {
			case 'description':
				return 'AREA';

			case 'url':
				return 'LINK';

			default:
				return 'LINE';
		}
	}
}
