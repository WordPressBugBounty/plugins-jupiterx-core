<?php
/**
 * Add Template Library Module.
 *
 * @package JupiterX_Core\Raven
 * @since 1.0.0
 */

namespace JupiterX_Core\Raven\Core\Template;

use Elementor\TemplateLibrary;
use Elementor\Api;
use Elementor\Plugin as Elementor;

defined( 'ABSPATH' ) || die();

/**
 * Raven template library module.
 *
 * Raven template library module handler class is responsible for registering and fetching
 * Raven templates.
 *
 * @since 1.0.0
 */
class Module {

	/**
	 * Templates API URL.
	 *
	 * Holds the URL of the Templates API.
	 *
	 * @access private
	 * @static
	 *
	 * @var string API URL.
	 */
	private static $templates_url = 'https://blocks.jupiterx.com/wp-json/jupiterx/v1/templates/%s';

	/**
	 * Template Categories API URL.
	 *
	 * Holds the URL of the Template Categories API.
	 *
	 * @access private
	 * @static
	 *
	 * @var string API URL.
	 */
	private static $template_categories_url = 'https://blocks.jupiterx.com/wp-json/jupiterx/v1/template-categories';

	/**
	 * Template Categories transient key.
	 *
	 * Holds the name of Template Categories transient key.
	 *
	 * @access private
	 * @static
	 *
	 * @var string Transient key.
	 */
	private static $template_categories_transient_key = 'raven_template_categories';

	/**
	 * Host that serves the template images.
	 *
	 * @access private
	 * @static
	 *
	 * @var string Host name.
	 */
	private static $assets_host = 'blocks.jupiterx.com';

	/**
	 * Template image downloads that failed during the current import.
	 *
	 * @access private
	 * @static
	 *
	 * @var array Failed URL => error message.
	 */
	private static $failed_image_downloads = [];

	/**
	 * Template image URL of the HTTP request in progress.
	 *
	 * @access private
	 * @static
	 *
	 * @var string URL.
	 */
	private static $current_asset_url = '';

	/**
	 * Fetch templates from server.
	 *
	 * @since 1.0.0
	 * @access public
	 *
	 * @return array Templates.
	 */
	public static function get_templates() {
		$url = sprintf( self::$templates_url, '' );

		$response = wp_remote_get( $url, [
			'timeout' => 40,
		] );

		jupiterx_log(
			"[Jupiter X Elements > Templates] To show templates, the following data is the received response from '{$url}' API.",
			$response
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 !== $response_code ) {
			return new \WP_Error( 'response_code_error', sprintf( 'The request returned with a status code of %s.', $response_code ) );
		}

		$template_content = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $template_content['error'] ) ) {
			return new \WP_Error( 'response_error', $template_content['error'] );
		}

		if ( empty( $template_content ) ) {
			return new \WP_Error( 'template_data_error', 'An invalid data was returned.' );
		}

		if ( isset( $template_content['templates'] ) && is_array( $template_content['templates'] ) ) {
			return $template_content['templates'];
		}

		return $template_content;
	}

	/**
	 * Fetch template content from server.
	 *
	 * @since 1.0.0
	 * @access public
	 *
	 * @param array $template_id Template ID.
	 *
	 * @return array Template content.
	 */
	public static function get_template_content( $template_id ) {
		$url = sprintf( self::$templates_url, $template_id );

		$response = wp_remote_get( $url, [
			'timeout' => 60,
		] );

		jupiterx_log(
			"[Jupiter X Elements > Templates] To get template content, the following data is the received response from '{$url}' API.",
			$response
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 !== $response_code ) {
			return new \WP_Error( 'response_code_error', sprintf( 'The request returned with a status code of %s.', $response_code ) );
		}

		$template_content = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $template_content['error'] ) ) {
			return new \WP_Error( 'response_error', $template_content['error'] );
		}

		if ( empty( $template_content['content'] ) ) {
			return new \WP_Error( 'template_data_error', 'An invalid data was returned.' );
		}

		$template_content['content'] = self::use_https_asset_urls( json_decode( $template_content['content'], true ) );

		return $template_content;
	}

	/**
	 * Initialize Raven template library module.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function __construct() {

		// Add raven categories to the list.
		if ( defined( '\Elementor\Api::LIBRARY_OPTION_KEY' ) ) {
			// Sort before jet elements prepend its categories.
			add_filter( 'option_' . \Elementor\Api::LIBRARY_OPTION_KEY, [ $this, 'add_categories' ], 5 );
		}

		// Register Raven source.
		Elementor::instance()->templates_manager->register_source( __NAMESPACE__ . '\Source_Raven' );

		// Register proper AJAX actions for Raven templates.
		add_action( 'elementor/ajax/register_actions', array( $this, 'register_ajax_actions' ), 20 );

		add_action( 'set_transient_elementor_remote_info_api_data_' . ELEMENTOR_VERSION, [ $this, 'delete_transients' ] );

		add_filter( 'rest_pre_echo_response', [ $this, 'filter_template_categories' ], 10, 3 );

		add_action( 'admin_notices', [ $this, 'show_image_import_notice' ] );
	}

	/**
	 * Override registered Elementor native actions.
	 *
	 * @since 1.0.0
	 *
	 * @param array $ajax AJAX manager.
	 */
	public function register_ajax_actions( $ajax ) {
		// phpcs:disable
		if ( ! isset( $_REQUEST['actions'] ) ) {
			return;
		}

		$actions = json_decode( stripslashes( $_REQUEST['actions'] ), true );

		$data = false;

		foreach ( $actions as $action_data ) {
			if ( ! isset( $action_data['get_template_data'] ) ) {
				$data = $action_data;
			}
		}

		if ( ! $data ) {
			return;
		}

		if ( ! isset( $data['data'] ) ) {
			return;
		}

		$data = $data['data'];

		if ( empty( $data['template_id'] ) ) {
			return;
		}

		if ( false === strpos( $data['template_id'], 'raven_' ) ) {
			// Elementor's own templates (e.g. floating buttons) can also return page_settings as "".
			$ajax->register_ajax_action( 'get_template_data', array( __CLASS__, 'get_elementor_template_data' ) );
			return;
		}

		// Once found out that current request is for Raven then replace the native action.
		$ajax->register_ajax_action( 'get_template_data', array( $this, 'get_template_data' ) );
		// phpcs:enable
	}

	/**
	 * Get template data.
	 *
	 * @since 1.0.0
	 *
	 * @param array $args Request arguments.
	 *
	 * @return array Template data.
	 */
	public static function get_template_data( $args ) {
		$source = Elementor::instance()->templates_manager->get_source( 'raven' );

		$args['template_id'] = intval( str_replace( 'raven_', '', $args['template_id'] ) );

		self::$failed_image_downloads = [];

		add_filter( 'http_request_args', [ __CLASS__, 'filter_asset_request_args' ], 10, 2 );
		add_filter( 'pre_http_request', [ __CLASS__, 'track_short_circuited_request' ], PHP_INT_MAX );
		add_action( 'http_api_debug', [ __CLASS__, 'track_asset_request' ], 10, 5 );

		$data = $source->get_data( $args );

		remove_filter( 'http_request_args', [ __CLASS__, 'filter_asset_request_args' ], 10 );
		remove_filter( 'pre_http_request', [ __CLASS__, 'track_short_circuited_request' ], PHP_INT_MAX );
		remove_action( 'http_api_debug', [ __CLASS__, 'track_asset_request' ], 10 );
		self::$current_asset_url = '';

		if ( ! is_wp_error( $data ) ) {
			self::record_missing_images( $data, $args['template_id'] );
		}

		return self::normalize_page_settings( $data );
	}

	/**
	 * Get Elementor (non Jupiter X) template data, with page_settings safe for the editor.
	 *
	 * Runs the same checks as Elementor's Template Library Manager::handle_ajax_request().
	 *
	 * @param array $args Request arguments.
	 *
	 * @return array Template data.
	 * @throws \Exception When the user can't read templates or the template can't be loaded.
	 */
	public static function get_elementor_template_data( $args ) {
		if ( ! \Elementor\User::is_current_user_can_edit_post_type( TemplateLibrary\Source_Local::CPT ) ) {
			throw new \Exception( 'Access denied.' );
		}

		if ( ! empty( $args['editor_post_id'] ) ) {
			$editor_post_id = absint( $args['editor_post_id'] );

			if ( ! get_post( $editor_post_id ) ) {
				throw new \Exception( 'Post not found.' );
			}

			Elementor::instance()->db->switch_to_post( $editor_post_id );
		}

		$data = Elementor::instance()->templates_manager->get_template_data( $args );

		if ( is_wp_error( $data ) ) {
			throw new \Exception( esc_html( $data->get_error_message() ) );
		}

		return self::normalize_page_settings( $data );
	}

	/**
	 * Return page_settings as an object.
	 *
	 * The editor passes page_settings to a command that requires an object (it throws
	 * "settings invalid constructor type" for false/""/[]), e.g. on floating elements,
	 * which import the template settings automatically.
	 *
	 * @param mixed $data Template data.
	 *
	 * @return mixed
	 */
	private static function normalize_page_settings( $data ) {
		if ( is_array( $data ) && array_key_exists( 'page_settings', $data ) && ( empty( $data['page_settings'] ) || ! is_array( $data['page_settings'] ) ) ) {
			$data['page_settings'] = new \stdClass();
		}

		return $data;
	}

	/**
	 * Load template images over HTTPS.
	 *
	 * Template data references images as http://blocks.jupiterx.com/..., which only
	 * redirects to HTTPS. Requesting HTTPS directly avoids needing plain-HTTP egress
	 * and the redirect. Only our own host is rewritten.
	 *
	 * @since 4.62.1
	 * @access private
	 *
	 * @param mixed $content Template content.
	 *
	 * @return mixed Template content.
	 */
	private static function use_https_asset_urls( $content ) {
		if ( ! is_array( $content ) ) {
			return $content;
		}

		$prefix = 'http://' . self::$assets_host . '/';

		array_walk_recursive( $content, function( &$value ) use ( $prefix ) {
			if ( is_string( $value ) && 0 === stripos( $value, $prefix ) ) {
				$value = 'https://' . substr( $value, 7 );
			}
		} );

		return $content;
	}

	/**
	 * Whether a URL is a template image on our assets host.
	 *
	 * @since 4.62.1
	 * @access private
	 *
	 * @param string $url URL.
	 *
	 * @return bool
	 */
	private static function is_asset_url( $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );

		return is_string( $host ) &&
			self::$assets_host === strtolower( $host ) &&
			0 === strpos( $path, '/wp-content/uploads/' );
	}

	/**
	 * Give template image downloads more time than the 5s WordPress default.
	 *
	 * Only hooked while a template is being imported, and only for our assets host.
	 *
	 * @since 4.62.1
	 * @access public
	 *
	 * @param array  $args Request arguments.
	 * @param string $url  Request URL.
	 *
	 * @return array
	 */
	public static function filter_asset_request_args( $args, $url ) {
		self::$current_asset_url = self::is_asset_url( $url ) ? $url : '';

		if ( '' !== self::$current_asset_url && ( empty( $args['timeout'] ) || $args['timeout'] < 20 ) ) {
			$args['timeout'] = 20;
		}

		return $args;
	}

	/**
	 * Track template image requests answered by a `pre_http_request` filter
	 * (e.g. a plugin blocking external requests); WordPress skips `http_api_debug` for those.
	 *
	 * @since 4.62.1
	 * @access public
	 *
	 * @param false|array|\WP_Error $pre Short-circuit response, or false.
	 *
	 * @return false|array|\WP_Error Unchanged.
	 */
	public static function track_short_circuited_request( $pre ) {
		if ( false !== $pre && '' !== self::$current_asset_url ) {
			self::record_asset_response( $pre, self::$current_asset_url );
		}

		return $pre;
	}

	/**
	 * Remember template image downloads that failed, with the reason.
	 *
	 * @since 4.62.1
	 * @access public
	 *
	 * @param array|\WP_Error $response    Response or error.
	 * @param string          $context     Context.
	 * @param string          $class       HTTP transport class.
	 * @param array           $parsed_args Request arguments.
	 * @param string          $url         Request URL.
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
	 */
	public static function track_asset_request( $response, $context, $class, $parsed_args, $url ) {
		// WordPress passes an empty URL when it rejected the URL as unsafe.
		if ( 'response' !== $context || '' === self::$current_asset_url || ( ! empty( $url ) && ! self::is_asset_url( $url ) ) ) {
			return;
		}

		self::record_asset_response( $response, self::$current_asset_url );
	}

	/**
	 * Remember a template image download that failed, with the reason.
	 *
	 * @since 4.62.1
	 * @access private
	 *
	 * @param array|\WP_Error $response Response or error.
	 * @param string          $url      Requested URL.
	 */
	private static function record_asset_response( $response, $url ) {
		if ( is_wp_error( $response ) ) {
			self::$failed_image_downloads[ $url ] = $response->get_error_message();
			return;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 === $code ) {
			return;
		}

		$error = sprintf( 'HTTP %d', $code );

		// Cloudflare marks blocked/challenged requests with this header.
		$mitigated = wp_remote_retrieve_header( $response, 'cf-mitigated' );

		if ( ! empty( $mitigated ) && is_string( $mitigated ) ) {
			$error .= sprintf( ' (cf-mitigated: %s)', $mitigated );
		}

		self::$failed_image_downloads[ $url ] = $error;
	}

	/**
	 * Record images that Elementor replaced with its placeholder during the import.
	 *
	 * @since 4.62.1
	 * @access private
	 *
	 * @param array $data        Template data.
	 * @param int   $template_id Template ID.
	 */
	private static function record_missing_images( $data, $template_id ) {
		if ( empty( $data['content'] ) || ! is_array( $data['content'] ) ) {
			return;
		}

		$placeholder = \Elementor\Utils::get_placeholder_image_src();
		$missing     = 0;

		array_walk_recursive( $data['content'], function( $value, $key ) use ( $placeholder, &$missing ) {
			if ( 'url' === $key && $value === $placeholder ) {
				$missing++;
			}
		} );

		if ( 0 === $missing ) {
			return;
		}

		$notice = [
			'template_id' => (int) $template_id,
			'missing'     => $missing,
			'url'         => '',
			'error'       => '',
		];

		if ( ! empty( self::$failed_image_downloads ) ) {
			$notice['url']   = (string) key( self::$failed_image_downloads );
			$notice['error'] = (string) reset( self::$failed_image_downloads );
		}

		jupiterx_log(
			'[Jupiter X Elements > Templates] Some template images could not be imported and were replaced by a placeholder.',
			[ $notice, self::$failed_image_downloads ]
		);

		set_transient( self::get_image_notice_key(), $notice, DAY_IN_SECONDS );
	}

	/**
	 * Per-user transient key of the image import notice.
	 *
	 * @since 4.62.1
	 * @access private
	 *
	 * @return string
	 */
	private static function get_image_notice_key() {
		return 'jupiterx_template_images_failed_' . get_current_user_id();
	}

	/**
	 * Show (once) that images of the last inserted template could not be imported.
	 *
	 * @since 4.62.1
	 * @access public
	 */
	public function show_image_import_notice() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}

		$key    = self::get_image_notice_key();
		$notice = get_transient( $key );

		if ( empty( $notice ) || ! is_array( $notice ) ) {
			return;
		}

		delete_transient( $key );

		$message = sprintf(
			/* translators: %d: number of images */
			_n(
				'Jupiter X: %d image of the template you inserted could not be imported and was replaced by a placeholder.',
				'Jupiter X: %d images of the template you inserted could not be imported and were replaced by a placeholder.',
				(int) $notice['missing'],
				'jupiterx-core'
			),
			(int) $notice['missing']
		);

		if ( ! empty( $notice['url'] ) ) {
			$detail = sprintf(
				/* translators: 1: image URL, 2: error message, 3: host name */
				__( 'Downloading %1$s failed: %2$s. Your server must be able to download files from https://%3$s; ask your host to allow it, then insert the template again or replace the images manually.', 'jupiterx-core' ),
				'<code>' . esc_html( $notice['url'] ) . '</code>',
				esc_html( $notice['error'] ),
				esc_html( self::$assets_host )
			);
		} else {
			$detail = esc_html__( 'The images were downloaded but WordPress could not add them to the Media Library (for example, SVG uploads are disabled in Elementor, or the uploads folder is not writable).', 'jupiterx-core' );
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%1$s</p><p>%2$s</p></div>',
			esc_html( $message ),
			$detail // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
		);
	}

	/**
	 * Add new categories to list.
	 *
	 * @since 1.0.0
	 *
	 * @param array $data Template library data including categories and templates.
	 *
	 * @return array $data Modified library data.
	 */
	public function add_categories( $data ) {
		$categories = $this->get_categories();

		$data['types_data']['block']['categories'] = array_merge( $categories, $data['types_data']['block']['categories'] );

		sort( $data['types_data']['block']['categories'] );

		return $data;
	}

	/**
	 * Get categories from Artbees Library API.
	 *
	 * @since 1.4.0
	 * @access public
	 *
	 * @return array
	 */
	public function get_categories() {
		$categories = get_transient( self::$template_categories_transient_key );

		if ( ! empty( $categories ) ) {
			return $categories;
		}

		$response = wp_remote_get( self::$template_categories_url, array( 'timeout' => 60 ) );

		jupiterx_log(
			"[Jupiter X Elements > Templates] To show template categories, the following data is the received response from '" . self::$template_categories_url . "' API.",
			$response
		);

		if ( is_wp_error( $response ) ) {
			return [];
		}

		$response_code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 !== $response_code ) {
			return [];
		}

		$categories = json_decode( wp_remote_retrieve_body( $response ), true );

		set_transient( self::$template_categories_transient_key, $categories );

		return ! empty( $categories ) ? $categories : [];
	}

	/**
	 * Filter categories based on template source.
	 *
	 * @since 2.0.0
	 * @access public
	 *
	 * @param array           $result  Response data to send to the client.
	 * @param WP_REST_Server  $server  Server instance.
	 * @param WP_REST_Request $request Request used to generate the response.
	 *
	 * @return array $result Filtered Response data to send to the client.
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
	 */
	public function filter_template_categories( $result, $server, $request ) {
		if (
			'object' === gettype( $result ) ||
			empty( $result['config']['block']['categories'] )
		) {
			return $result;
		}

		$params = $request->get_query_params();

		if ( empty( $params['source'] ) || 'local' === $params['source'] ) {
			return $result;
		}

		$categories = $result['config']['block']['categories'];

		if ( 'remote' === $params['source'] ) {
			$filtered_categories = array_filter( $categories, function( $category ) {
				return strpos( $category, 'Jupiter X' ) === false;
			});
		}

		if ( 'raven' === $params['source'] ) {
			$filtered_categories = array_filter( $categories, function( $category ) {
				return strpos( $category, 'Jupiter X' ) !== false;
			});

			foreach ( $filtered_categories as $index => $category ) {
				$filtered_categories[ $index ] = str_replace( 'Jupiter X ', '', $category );
			}
		}

		$result['config']['block']['categories'] = array_values( $filtered_categories );

		return $result;
	}

	/**
	 * Delete template transients.
	 *
	 * @since 1.4.0
	 *
	 * @return void
	 */
	public function delete_transients() {
		delete_transient( self::$template_categories_transient_key );
	}
}
