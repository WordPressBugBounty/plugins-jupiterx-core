<?php
/**
 * Smart Listing module.
 *
 * @package JupiterX_Core\Raven
 * @since 4.64.0
 */

namespace JupiterX_Core\Raven\Modules\Smart_Listing;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_Base;
use JupiterX_Core\Raven\Modules\Smart_Listing\Classes\Render;
use JupiterX_Core\Raven\Utils;

/**
 * Smart Listing module: a featured post next to a list of posts, with
 * category filter links and paging arrows that load posts with AJAX.
 *
 * @since 4.64.0
 */
class Module extends Module_Base {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct();

		add_action( 'wp_ajax_raven_smart_listing_posts', [ $this, 'ajax_get_posts' ] );
		add_action( 'wp_ajax_nopriv_raven_smart_listing_posts', [ $this, 'ajax_get_posts' ] );
	}

	/**
	 * Module widgets.
	 *
	 * @return array
	 */
	public function get_widgets() {
		return [ 'smart-listing' ];
	}

	/**
	 * Renders one page of a Smart Listing widget for a filter term.
	 *
	 * Public read-only data: the widget settings come from the saved document,
	 * which must be viewable by the visitor.
	 */
	public function ajax_get_posts() {
		$post_id  = $this->get_posted_int( 'post_id' );
		$model_id = $this->get_posted_key( 'model_id' );
		$page     = min( max( 1, $this->get_posted_int( 'page' ) ), Render::MAX_PAGES );
		$term     = $this->get_posted_int( 'term' );
		$current  = $this->get_posted_int( 'current_id' );
		$lang     = $this->get_posted_key( 'lang' );

		$this->maybe_switch_wpml_language( $lang );

		$widget = $this->get_widget( $post_id, $model_id );

		if ( ! $widget ) {
			wp_send_json_error();
		}

		// The post the widget was rendered for (it differs from the document in templates) must be viewable.
		if ( $current > 0 && ! Utils::can_render_post( $current ) ) {
			$current = 0;
		}

		$render = new Render( $widget );

		$render->set_context( $current, $lang );

		ob_start();
		$state = $render->render_body( $page, $term );
		$html  = ob_get_clean();

		wp_send_json_success( [
			'html' => $html,
			'page' => $page,
			'has_prev' => $page > 1,
			'has_next' => $state['has_next'],
		] );
	}

	/**
	 * Posted non-negative integer.
	 *
	 * @param string $key Field name.
	 * @return int
	 */
	private function get_posted_int( $key ) {
		return isset( $_POST[ $key ] ) ? absint( $_POST[ $key ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Posted key (element ID, language code).
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private function get_posted_key( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Switches WPML to the language of the page that sent the request (as the Posts module does).
	 *
	 * @param string $lang Language code.
	 */
	private function maybe_switch_wpml_language( $lang ) {
		if ( empty( $lang ) || ! class_exists( 'SitePress' ) ) {
			return;
		}

		if ( ! apply_filters( 'wpml_language_is_active', null, $lang ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			return;
		}

		do_action( 'wpml_switch_language', $lang ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		$languages = apply_filters( 'wpml_active_languages', null, 'skip_missing=0' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		if ( ! empty( $languages[ $lang ]['default_locale'] ) ) {
			switch_to_locale( $languages[ $lang ]['default_locale'] );
		}
	}

	/**
	 * Smart Listing widget instance saved in a viewable document.
	 *
	 * @param int    $post_id  Document ID.
	 * @param string $model_id Element ID.
	 * @return \Elementor\Widget_Base|false
	 */
	private function get_widget( $post_id, $model_id ) {
		if ( empty( $post_id ) || empty( $model_id ) || ! Utils::can_render_post( $post_id ) ) {
			return false;
		}

		$elementor = \Elementor\Plugin::$instance;
		$document  = $elementor->documents->get( $post_id );

		if ( empty( $document ) ) {
			return false;
		}

		$element = Utils::find_element_recursive( (array) $document->get_elements_data(), $model_id );

		if ( empty( $element['widgetType'] ) || 'raven-smart-listing' !== $element['widgetType'] ) {
			return false;
		}

		return $elementor->elements_manager->create_element_instance( $element );
	}
}
