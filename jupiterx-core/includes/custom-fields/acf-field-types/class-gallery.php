<?php
/**
 * Gallery field type for ACF free.
 *
 * @package JupiterX_Core\Custom_Fields
 * @since NEXT
 */

defined( 'ABSPATH' ) || die();

/**
 * A list of images, stored like ACF Pro's Gallery (array of attachment IDs), so sites can
 * switch to ACF Pro or Secure Custom Fields without touching their data.
 *
 * @SuppressWarnings(PHPMD.UnusedFormalParameter) ACF field type method signatures.
 */
class JupiterX_Core_ACF_Field_Gallery extends acf_field {

	public function initialize() {
		$this->name     = 'gallery';
		$this->label    = __( 'Gallery', 'jupiterx-core' );
		$this->category = 'content';
		$this->defaults = [
			'return_format' => 'array',
			'preview_size'  => 'thumbnail',
			'min'           => 0,
			'max'           => 0,
		];
	}

	public function input_admin_enqueue_scripts() {
		JupiterX_Core_ACF_Field_Types::enqueue_assets();
	}

	/**
	 * @param array $field Field.
	 */
	public function render_field( $field ) {
		$ids = $this->get_attachment_ids( $field['value'] );

		printf(
			'<div class="jupiterx-acf-gallery" data-name="%1$s" data-max="%2$d">',
			esc_attr( $field['name'] ),
			(int) $field['max']
		);

		// An empty value keeps the field in the submitted data when every image is removed.
		echo '<input type="hidden" name="' . esc_attr( $field['name'] ) . '" value="">';
		echo '<ul class="jupiterx-acf-gallery__items">';

		foreach ( $ids as $id ) {
			$this->render_item( $field['name'], $id, $field['preview_size'] );
		}

		echo '</ul>';
		echo '<button type="button" class="button jupiterx-acf-gallery__add">' . esc_html__( 'Add images', 'jupiterx-core' ) . '</button>';
		echo '</div>';
	}

	/**
	 * One thumbnail with its hidden input.
	 *
	 * @param string $name Input name.
	 * @param int    $id   Attachment ID.
	 * @param string $size Preview size.
	 */
	private function render_item( $name, $id, $size ) {
		printf(
			'<li class="jupiterx-acf-gallery__item"><input type="hidden" name="%1$s[]" value="%2$d">%3$s<button type="button" class="jupiterx-acf-gallery__remove" aria-label="%4$s">&times;</button></li>',
			esc_attr( $name ),
			(int) $id,
			wp_get_attachment_image( $id, $size ),
			esc_attr__( 'Remove image', 'jupiterx-core' )
		);
	}

	/**
	 * @param array $field Field.
	 */
	public function render_field_settings( $field ) {
		acf_render_field_setting(
			$field,
			[
				'label'        => __( 'Return Format', 'jupiterx-core' ),
				'instructions' => '',
				'type'         => 'radio',
				'name'         => 'return_format',
				'layout'       => 'horizontal',
				'choices'      => [
					'array' => __( 'Image Array', 'jupiterx-core' ),
					'url'   => __( 'Image URL', 'jupiterx-core' ),
					'id'    => __( 'Image ID', 'jupiterx-core' ),
				],
			]
		);

		acf_render_field_setting(
			$field,
			[
				'label'   => __( 'Preview Size', 'jupiterx-core' ),
				'type'    => 'select',
				'name'    => 'preview_size',
				'choices' => acf_get_image_sizes(),
			]
		);

		acf_render_field_setting(
			$field,
			[
				'label' => __( 'Maximum Selection', 'jupiterx-core' ),
				'type'  => 'number',
				'name'  => 'max',
			]
		);
	}

	/**
	 * Attachment IDs from a stored or submitted value.
	 *
	 * @param mixed $value Value.
	 * @return int[]
	 */
	private function to_ids( $value ) {
		$value = maybe_unserialize( $value );

		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}

		return array_values( array_filter( array_map( 'absint', (array) $value ) ) );
	}

	/**
	 * IDs of attachments that still exist.
	 *
	 * @param mixed $value Value.
	 * @return int[]
	 */
	private function get_attachment_ids( $value ) {
		$ids = $this->to_ids( $value );

		if ( empty( $ids ) ) {
			return [];
		}

		_prime_post_caches( $ids, false, true );

		return array_values(
			array_filter(
				$ids,
				function ( $id ) {
					return 'attachment' === get_post_type( $id );
				}
			)
		);
	}

	/**
	 * @param bool|string $valid Whether the value is valid, or an error message.
	 * @param mixed       $value Submitted value.
	 * @param array       $field Field.
	 * @param string      $input Input name.
	 * @return bool|string
	 */
	public function validate_value( $valid, $value, $field, $input ) {
		$count = count( $this->to_ids( $value ) );

		if ( ! empty( $field['max'] ) && $count > (int) $field['max'] ) {
			/* translators: %d: maximum number of images. */
			return sprintf( __( 'Maximum selection reached (%d images)', 'jupiterx-core' ), (int) $field['max'] );
		}

		return $valid;
	}

	/**
	 * @param mixed $value   Submitted value.
	 * @param int   $post_id Object ID.
	 * @param array $field   Field.
	 * @return int[]|string
	 */
	public function update_value( $value, $post_id, $field ) {
		$ids = $this->to_ids( $value );

		if ( ! empty( $field['max'] ) ) {
			$ids = array_slice( $ids, 0, (int) $field['max'] );
		}

		return empty( $ids ) ? '' : array_map( 'strval', $ids );
	}

	/**
	 * @param mixed $value   Stored value.
	 * @param int   $post_id Object ID.
	 * @param array $field   Field.
	 * @return array|false
	 */
	public function format_value( $value, $post_id, $field ) {
		$ids = $this->get_attachment_ids( $value );

		if ( empty( $ids ) ) {
			return false;
		}

		$images = [];

		foreach ( $ids as $id ) {
			if ( 'id' === $field['return_format'] ) {
				$images[] = $id;
			} elseif ( 'url' === $field['return_format'] ) {
				$images[] = wp_get_attachment_url( $id );
			} else {
				$image = acf_get_attachment( $id );

				if ( $image ) {
					$images[] = $image;
				}
			}
		}

		return $images;
	}
}
