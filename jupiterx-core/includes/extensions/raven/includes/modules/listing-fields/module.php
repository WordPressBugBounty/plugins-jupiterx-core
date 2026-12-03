<?php
/**
 * Listing Fields module (Jupiter X Listings).
 *
 * Shows custom field values that hold several items: repeater rows (specs, schedules,
 * speakers) and multi-value fields (amenities, features), each with an icon.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Fields;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_Base;

/**
 * Registers the Field List widget.
 */
class Module extends Module_Base {

	public function get_widgets() {
		return [ 'field-list' ];
	}
}
