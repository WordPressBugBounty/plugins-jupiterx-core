<?php
namespace JupiterX_Core\Raven\Modules\Product_Reviews;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_base;

class Module extends Module_Base {

	public function __construct() {
		parent::__construct();

		add_action( 'wp_ajax_jupiterx_product_review_submitter', [ $this, 'submit' ] );
		add_action( 'wp_ajax_nopriv_jupiterx_product_review_submitter', [ $this, 'submit' ] );
	}

	public function get_widgets() {
		return [ 'product-reviews' ];
	}

	public static function is_active() {
		return function_exists( 'WC' );
	}

	public function submit() {
		check_ajax_referer( 'jupiterx-core-raven', 'nonce' );

		$score   = absint( filter_input( INPUT_POST, 'score', FILTER_SANITIZE_NUMBER_INT ) );
		$content = isset( $_POST['content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['content'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$post    = absint( filter_input( INPUT_POST, 'post_id', FILTER_SANITIZE_NUMBER_INT ) );
		$user    = wp_get_current_user();

		// Logged-in users review as themselves, like the core comment form.
		if ( $user->exists() ) {
			$name  = $user->display_name;
			$email = $user->user_email;
		}

		$rating_required = wc_review_ratings_enabled() && wc_review_ratings_required();

		if ( $score > 5 || ( 0 === $score && $rating_required ) || empty( $content ) || empty( $name ) || ! is_email( $email ) ) {
			wp_send_json_error();
		}

		// Same gates as the WooCommerce review form: published product, reviews enabled and open, verified owners.
		if (
			'product' !== get_post_type( $post ) ||
			'publish' !== get_post_status( $post ) ||
			post_password_required( $post ) ||
			( get_option( 'comment_registration' ) && ! is_user_logged_in() ) ||
			! wc_reviews_enabled() ||
			! comments_open( $post ) ||
			(
				'yes' === get_option( 'woocommerce_review_rating_verification_required' ) &&
				! wc_customer_bought_product( '', get_current_user_id(), $post )
			)
		) {
			wp_send_json_error();
		}

		$args = [
			'comment_post_ID'      => $post,
			'comment_type'         => 'review',
			'comment_content'      => $content,
			'comment_parent'       => 0,
			'user_id'              => get_current_user_id(),
			'comment_author'       => $name,
			'comment_author_email' => $email,
			'comment_author_url'   => '',
		];

		if ( $score > 0 ) {
			$args['comment_meta'] = [
				'rating' => $score,
			];
		}

		// wp_new_comment() applies moderation, blocklist, duplicate/flood checks and spam filters.
		$comment_id = wp_new_comment( wp_slash( $args ), true );

		if ( empty( $comment_id ) || is_wp_error( $comment_id ) ) {
			wp_send_json_error();
		}

		// Rating meta is added after core recounts, so refresh WooCommerce's rating data now.
		if ( method_exists( 'WC_Comments', 'clear_transients' ) ) {
			\WC_Comments::clear_transients( $post );
		}

		wp_send_json_success();
	}
}
