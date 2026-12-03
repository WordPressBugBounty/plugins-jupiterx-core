<?php
/**
 * Smart Tiles module.
 *
 * @package JupiterX_Core\Raven
 * @since 4.64.0
 */

namespace JupiterX_Core\Raven\Modules\Smart_Tiles;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_Base;

/**
 * Smart Tiles module: posts shown as image tiles in a mosaic layout.
 *
 * @since 4.64.0
 */
class Module extends Module_Base {

	/**
	 * Module widgets.
	 *
	 * @return array
	 */
	public function get_widgets() {
		return [ 'smart-tiles' ];
	}
}
