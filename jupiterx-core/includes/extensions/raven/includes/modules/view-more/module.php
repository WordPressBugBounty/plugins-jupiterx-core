<?php
/**
 * View More module.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\View_More;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_base;
use JupiterX_Core\Raven\Modules\View_More\Classes\Hide_Css;

/**
 * View More module.
 *
 * Registers the View More widget and hides the sections it reveals before
 * the page is painted, so they never flash visible while scripts load.
 *
 * @since NEXT
 */
class Module extends Module_Base {

	/**
	 * Hide rules of the documents being rendered, keyed by post ID.
	 *
	 * @var array
	 */
	private static $inline_css = [];

	/**
	 * Module constructor.
	 *
	 * @since NEXT
	 * @access public
	 */
	public function __construct() {
		parent::__construct();

		add_action( 'elementor/element/parse_css', [ $this, 'add_hidden_sections_css' ], 10, 2 );
		add_filter( 'elementor/frontend/builder_content_data', [ $this, 'collect_inline_css' ], 10, 2 );
		add_filter( 'elementor/frontend/the_content', [ $this, 'print_inline_css' ] );
	}

	/**
	 * Get widgets.
	 *
	 * @since NEXT
	 * @access public
	 *
	 * @return array
	 */
	public function get_widgets() {
		return [ 'view-more' ];
	}

	/**
	 * Hide the sections of a View More widget in the post CSS file.
	 *
	 * The rule lives in the post CSS (printed in the page head), so the
	 * sections are hidden before the first paint. It is skipped in the
	 * Elementor editor, where the sections stay visible for editing.
	 *
	 * It only applies where the sections can be revealed: inside
	 * `@media (scripting: enabled)`, so visitors without JavaScript see them,
	 * and only for the devices where the button is not hidden (Advanced >
	 * Responsive), using the site's active breakpoints.
	 *
	 * @since NEXT
	 * @access public
	 *
	 * @param \Elementor\Core\Files\CSS\Post $post_css The post CSS file.
	 * @param \Elementor\Element_Base        $element  The element.
	 */
	public function add_hidden_sections_css( $post_css, $element ) {
		if ( 'raven-view-more' !== $element->get_name() ) {
			return;
		}

		$css = Hide_Css::get_hide_css( $element->get_settings() );

		if ( '' !== $css ) {
			$post_css->get_stylesheet()->add_raw_css( $css );
		}
	}

	/**
	 * Remember the hide rules of the View More widgets of a document.
	 *
	 * Fired by `elementor/frontend/builder_content_data` before the document
	 * renders. The data is returned unchanged.
	 *
	 * @since NEXT
	 * @access public
	 *
	 * @param array $data    Document elements.
	 * @param int   $post_id Document post ID.
	 *
	 * @return array
	 */
	public function collect_inline_css( $data, $post_id ) {
		$css = is_array( $data ) ? Hide_Css::get_elements_hide_css( $data ) : '';

		if ( '' !== $css ) {
			self::$inline_css[ (int) $post_id ] = $css;
		}

		return $data;
	}

	/**
	 * Print the hide rules of a document right before its markup.
	 *
	 * The post CSS of a template rendered inside the page (shortcode, a
	 * widget's template, a popup, a Jupiter X layout) loads after the markup,
	 * so this inline copy keeps the sections hidden from the first paint.
	 * Documents without a View More widget are returned unchanged.
	 *
	 * @since NEXT
	 * @access public
	 *
	 * @param string $content Rendered document.
	 *
	 * @return string
	 */
	public function print_inline_css( $content ) {
		if ( empty( self::$inline_css ) ) {
			return $content;
		}

		$document = \Elementor\Plugin::$instance->documents->get_current();
		$post_id  = $document ? (int) $document->get_main_id() : 0;

		if ( empty( self::$inline_css[ $post_id ] ) ) {
			return $content;
		}

		$css = self::$inline_css[ $post_id ];

		unset( self::$inline_css[ $post_id ] );

		return '<style class="raven-view-more-css">' . $css . '</style>' . $content;
	}
}
