<?php
namespace JupiterX_Core\Raven\Modules\Slider;

defined( 'ABSPATH' ) || die();

use Elementor\Plugin as Elementor;
use JupiterX_Core\Raven\Base\Module_base;
use JupiterX_Core\Raven\Utils as Raven_Utils;

class Module extends Module_Base {

	public function __construct() {
		parent::__construct();

		add_action( 'elementor/ajax/register_actions', [ $this, 'register_ajax_actions' ] );
	}

	public function get_widgets() {
		return [ 'slider' ];
	}

	public function register_ajax_actions( $ajax ) {
		$ajax->register_ajax_action( 'raven_slider_template', [ $this, 'get_template_html' ] );
	}

	/**
	 * Renders a saved template of a template slide for the editor preview.
	 *
	 * @param array $data Request data with the template `id`.
	 * @return array
	 */
	public function get_template_html( $data ) {
		$template_id = isset( $data['id'] ) ? absint( $data['id'] ) : 0;

		// Same rule as the front end: any template the editor's user may see.
		if ( ! $template_id || 'elementor_library' !== get_post_type( $template_id ) || ! current_user_can( 'edit_posts' ) || ! Raven_Utils::can_render_post( $template_id ) ) {
			throw new \Exception( 'Template not found.' );
		}

		return [
			'html' => Elementor::$instance->frontend->get_builder_content_for_display( $template_id, true ),
		];
	}
}
