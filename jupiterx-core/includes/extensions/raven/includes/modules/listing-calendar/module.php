<?php
/**
 * Listing Calendar module (Jupiter X Listings).
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Listing_Calendar;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_Base;

/**
 * Registers the Listing Calendar widget: a month view of posts by a date field.
 */
class Module extends Module_Base {

	public function get_widgets() {
		return [ 'listing-calendar' ];
	}
}
