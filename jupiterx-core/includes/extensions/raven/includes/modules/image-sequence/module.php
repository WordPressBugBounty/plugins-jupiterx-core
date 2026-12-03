<?php
/**
 * Image Sequence module.
 *
 * @package JupiterX_Core\Raven
 * @since 4.65.0
 */

namespace JupiterX_Core\Raven\Modules\Image_Sequence;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_base;

class Module extends Module_Base {

	public function get_widgets() {
		return [ 'image-sequence' ];
	}
}
