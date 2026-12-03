<?php
namespace JupiterX_Core\Raven\Modules\Video_Cards;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_base;

/**
 * Video Cards module.
 *
 * @since 4.65.0
 */
class Module extends Module_Base {

	public function get_widgets() {
		return [ 'video-cards' ];
	}
}
