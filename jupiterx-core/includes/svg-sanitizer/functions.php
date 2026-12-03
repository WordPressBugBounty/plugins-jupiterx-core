<?php
defined( 'ABSPATH' ) || die();
/**
 * SVG Sanitizer
 *
 * @package JupiterX_Core\SVG_Sanitizer
 * source: https://github.com/darylldoyle/svg-sanitizer
 */


/**
 * Sanitizes SVG content to remove potentially harmful elements and attributes.
 *
 * @param mixed $svg_content SVG content to sanitize.
 *
 * @return bool|string
 * @since 4.9.1
 */
function jupiterx_svg_sanitizer( $svg_content ) {
	jupiterx_core()->load_files( [ 'svg-sanitizer/vendors/autoload' ] );

	$sanitizer = new JupiterX_Core\enshrined\svgSanitize\Sanitizer();

	return $sanitizer->sanitize( $svg_content );
}

add_filter( 'wp_handle_upload_prefilter', 'jupiterx_sanitize_svg_upload' );
add_filter( 'wp_handle_sideload_prefilter', 'jupiterx_sanitize_svg_upload' );
/**
 * Sanitize SVG uploads of users who are not allowed to post unfiltered HTML.
 *
 * @param array $file Uploaded file data.
 *
 * @return array
 * @since 4.62.1
 */
function jupiterx_sanitize_svg_upload( $file ) {
	if ( empty( $file['name'] ) || empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
		return $file;
	}

	$extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

	if ( ! in_array( $extension, [ 'svg', 'svgz' ], true ) || current_user_can( 'unfiltered_html' ) ) {
		return $file;
	}

	$error = esc_html__( 'Sorry, this SVG file could not be sanitized.', 'jupiterx-core' );

	// Compressed SVGs can not be sanitized.
	if ( 'svgz' === $extension ) {
		$file['error'] = $error;

		return $file;
	}

	$content = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$clean   = false === $content ? false : jupiterx_svg_sanitizer( $content );

	if ( empty( $clean ) || false === file_put_contents( $file['tmp_name'], $clean ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		$file['error'] = $error;
	}

	return $file;
}
