<?php
/**
 * WP Rocket compatibility.
 *
 * @package JupiterX_Core\Compatibility
 *
 * @since 4.65.0
 */

defined( 'ABSPATH' ) || die();

add_filter( 'rocket_rucss_safelist', 'jupiterx_core_rocket_rucss_safelist' );

/**
 * Keep header state classes when WP Rocket's Remove Unused CSS runs.
 *
 * These classes are added by the theme and Raven header JS after the page
 * loads, so they are missing from the HTML WP Rocket scans and their CSS
 * would be removed, breaking sticky / overlapped headers.
 *
 * @since 4.65.0
 *
 * @param array $safelist Selectors and CSS files to keep.
 *
 * @return array
 */
function jupiterx_core_rocket_rucss_safelist( $safelist ) {
	if ( ! is_array( $safelist ) ) {
		$safelist = [];
	}

	return array_merge( $safelist, [
		'.jupiterx-header-stick',
		'.jupiterx-header-sticked',
		'.jupiterx-header-fixed',
		'.jupiterx-header-custom',
		'.jupiterx-header-bottom',
		'.jupiterx-header-overlapped',
		'.jupiterx-header-overlapped-tablet',
		'.jupiterx-header-overlapped-mobile',
		'.jupiterx-header-placeholder',
	] );
}
