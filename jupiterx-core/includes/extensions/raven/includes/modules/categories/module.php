<?php

namespace JupiterX_Core\Raven\Modules\Categories;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_base;

class Module extends Module_Base {

	const PRODUCT_CATEGORY_HOVER_IMAGE_META_KEY = 'jupiterx_product_category_hover_thumbnail_id';

	public function get_widgets() {
		return [ 'categories' ];
	}

	public function __construct() {
		parent::__construct();

		add_action( 'wp_ajax_raven_categories_editor', [ $this, 'handle_editor' ] );
	}

	public static function get_taxonomy( $post_type ) {
		$taxonomy_map = [
			'blog' => 'category',
			'portfolio' => 'portfolio_category',
			'product' => 'product_cat',
		];

		// Unknown sources fall back to blog categories instead of a null (all taxonomies) query.
		if ( ! is_string( $post_type ) || ! isset( $taxonomy_map[ $post_type ] ) ) {
			return $taxonomy_map['blog'];
		}

		return $taxonomy_map[ $post_type ];
	}

	public function handle_editor() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error();
		}

		$post_type = filter_input( INPUT_POST, 'post_type' );

		$args = [
			'taxonomy' => self::get_taxonomy( $post_type ),
		];

		wp_send_json_success( get_terms( $args ) );
	}

}
