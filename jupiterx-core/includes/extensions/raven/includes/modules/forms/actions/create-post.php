<?php
/**
 * Create Post form action.
 *
 * @package JupiterX_Core\Raven
 * @since NEXT
 */

namespace JupiterX_Core\Raven\Modules\Forms\Actions;

use Elementor\Repeater;
use JupiterX_Core\Raven\Modules\Forms\Classes\Submission_Guard;

defined( 'ABSPATH' ) || die();

/**
 * Creates a post from a submission ("submit a listing"): form fields go to the title, content,
 * excerpt, featured image, custom fields and taxonomy terms of a new post.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Create_Post extends Action_Base {

	/**
	 * Name of the honeypot input rendered in forms that create posts.
	 */
	const HONEYPOT = 'jupiterx_cp_hp';

	/**
	 * Default submission limit per visitor (IP address).
	 */
	const RATE_LIMIT = 5;

	/**
	 * Default period of the submission limit, in seconds.
	 */
	const RATE_PERIOD = 900;

	public function get_name() {
		return 'create_post';
	}

	public function get_title() {
		return esc_html__( 'Create Post', 'jupiterx-core' );
	}

	public function update_controls( $widget ) {
		$widget->start_controls_section(
			'section_create_post',
			[
				'label'     => esc_html__( 'Create Post', 'jupiterx-core' ),
				'condition' => [
					'actions' => 'create_post',
				],
			]
		);

		$widget->add_control(
			'create_post_type',
			[
				'label'   => esc_html__( 'Post type', 'jupiterx-core' ),
				'type'    => 'select',
				'default' => 'post',
				'options' => $this->get_post_type_options(),
			]
		);

		$widget->add_control(
			'create_post_status',
			[
				'label'   => esc_html__( 'Status', 'jupiterx-core' ),
				'type'    => 'select',
				'default' => 'pending',
				'options' => [
					'pending' => esc_html__( 'Pending review', 'jupiterx-core' ),
					'draft'   => esc_html__( 'Draft', 'jupiterx-core' ),
					'publish' => esc_html__( 'Published', 'jupiterx-core' ),
				],
			]
		);

		$widget->add_control(
			'create_post_publish_notice',
			[
				'type'            => 'raw_html',
				'raw'             => esc_html__( 'Published posts go live without review. Add a reCAPTCHA field to this form so bots can\'t publish spam; submissions are also limited per visitor.', 'jupiterx-core' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				'condition'       => [
					'create_post_status' => 'publish',
				],
			]
		);

		$widget->add_control(
			'create_post_logged_in',
			[
				'label'        => esc_html__( 'Only logged-in users', 'jupiterx-core' ),
				'type'         => 'switcher',
				'return_value' => 'yes',
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'field_id',
			[
				'label'       => esc_html__( 'Form field ID', 'jupiterx-core' ),
				'type'        => 'text',
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'target',
			[
				'label'   => esc_html__( 'Save to', 'jupiterx-core' ),
				'type'    => 'select',
				'default' => 'meta',
				'options' => [
					'post_title'     => esc_html__( 'Title', 'jupiterx-core' ),
					'post_content'   => esc_html__( 'Content', 'jupiterx-core' ),
					'post_excerpt'   => esc_html__( 'Excerpt', 'jupiterx-core' ),
					'featured_image' => esc_html__( 'Featured image (file upload field)', 'jupiterx-core' ),
					'meta'           => esc_html__( 'Custom field', 'jupiterx-core' ),
					'taxonomy'       => esc_html__( 'Taxonomy terms', 'jupiterx-core' ),
				],
			]
		);

		$repeater->add_control(
			'key',
			[
				'label'       => esc_html__( 'Field name or taxonomy', 'jupiterx-core' ),
				'description' => esc_html__( 'ACF field name, meta key, or taxonomy slug. Terms can be names or IDs, separated by commas; only existing terms are used, and for select, radio and checkbox fields only the terms in the field options.', 'jupiterx-core' ),
				'type'        => 'text',
				'label_block' => true,
				'condition'   => [
					'target' => [ 'meta', 'taxonomy' ],
				],
			]
		);

		$widget->add_control(
			'create_post_fields',
			[
				'label'       => esc_html__( 'Fields', 'jupiterx-core' ),
				'type'        => 'repeater',
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ field_id }}} → {{{ target }}} {{{ key }}}',
				'default'     => [],
			]
		);

		$widget->end_controls_section();
	}

	/**
	 * Public post types that can receive submissions.
	 *
	 * @return array<string, string>
	 */
	private function get_post_type_options() {
		$options = [];

		foreach ( get_post_types( [], 'objects' ) as $post_type ) {
			if ( self::is_allowed_post_type( $post_type ) ) {
				$options[ $post_type->name ] = $post_type->label;
			}
		}

		return $options;
	}

	/**
	 * Post types that can receive submissions: public ones with an admin screen, without
	 * attachments and Elementor / Jupiter X internal types.
	 *
	 * @param \WP_Post_Type|null $post_type Post type object.
	 * @return bool
	 */
	private static function is_allowed_post_type( $post_type ) {
		if ( ! $post_type || ! $post_type->public || ! $post_type->show_ui ) {
			return false;
		}

		return ! in_array( $post_type->name, [ 'attachment', 'elementor_library', 'jupiterx-popups', 'e-floating-buttons', 'e-landing-page' ], true );
	}

	/**
	 * Hidden field that bots fill in and people don't see. Only forms with this action render it.
	 */
	public static function render_honeypot() {
		?>
		<input type="text" name="<?php echo esc_attr( self::HONEYPOT ); ?>" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;" />
		<?php
	}

	/**
	 * Run the action. The Ajax handler runs it before the other actions of the form, so a
	 * failure stops the whole submission (no email, webhook or redirect).
	 *
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
	 *
	 * @param object $ajax_handler Ajax handler.
	 */
	public static function run( $ajax_handler ) {
		$settings  = $ajax_handler->form['settings'];
		$post_type = ! empty( $settings['create_post_type'] ) ? $settings['create_post_type'] : 'post';
		$status    = ! empty( $settings['create_post_status'] ) && in_array( $settings['create_post_status'], [ 'pending', 'draft', 'publish' ], true ) ? $settings['create_post_status'] : 'pending';

		// An earlier step (file upload) failed.
		if ( ! $ajax_handler->is_success ) {
			self::fail( $ajax_handler );
		}

		if ( ! empty( $settings['create_post_logged_in'] ) && ! is_user_logged_in() ) {
			self::fail( $ajax_handler, esc_html__( 'Please log in to submit.', 'jupiterx-core' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public form, like the rest of the submission.
		if ( ! empty( $_POST[ self::HONEYPOT ] ) ) {
			self::fail( $ajax_handler );
		}

		$post_type_object = get_post_type_object( $post_type );

		if ( ! self::is_allowed_post_type( $post_type_object ) ) {
			self::fail( $ajax_handler, '', esc_html__( 'Create Post Action: the post type does not exist.', 'jupiterx-core' ) );
		}

		$fields = self::get_fields_by_custom_id( $ajax_handler );
		$mapped = self::map_fields( $settings, $fields );
		$data   = array_merge(
			[
				'post_type'   => $post_type,
				'post_status' => $status,
				'post_author' => get_current_user_id(),
			],
			$mapped['data']
		);

		if ( empty( $data['post_title'] ) ) {
			/* translators: %s: Post type name. */
			$data['post_title'] = sprintf( esc_html__( 'New %s', 'jupiterx-core' ), $post_type_object->labels->singular_name );
		}

		// Reserve a slot of the visitor's submission limit before inserting.
		$slot = self::reserve_slot( $ajax_handler );

		if ( false === $slot ) {
			self::fail( $ajax_handler, esc_html__( 'Too many submissions. Please try again later.', 'jupiterx-core' ) );
		}

		// Values are unslashed; wp_insert_post() expects slashed data.
		$post_id = wp_insert_post( wp_slash( $data ), true );

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			self::release_slot( $slot );
			self::fail( $ajax_handler, '', 'Create Post Action: ' . ( is_wp_error( $post_id ) ? $post_id->get_error_message() : 'wp_insert_post() failed.' ) );
		}

		self::save_meta( $post_id, $mapped['meta'] );
		self::save_terms( $post_id, $post_type, $mapped['terms'] );

		if ( '' !== $mapped['image'] ) {
			self::set_featured_image( $post_id, $ajax_handler, $mapped['image'] );
		}

		// Later actions (redirect, email) can read the new post ID.
		$ajax_handler->record['created_post_id'] = $post_id;
	}

	/**
	 * Stop the submission with an error: no post and no other action. Files uploaded by this
	 * submission are removed.
	 *
	 * @param object $ajax_handler Ajax handler.
	 * @param string $message      Message for the visitor; the form's error message when empty.
	 * @param string $admin_error  Message for administrators.
	 */
	private static function fail( $ajax_handler, $message = '', $admin_error = '' ) {
		foreach ( (array) $ajax_handler->uploaded_files as $urls ) {
			foreach ( (array) $urls as $url ) {
				$file = self::get_uploaded_file_path( $url );

				if ( $file ) {
					wp_delete_file( $file );
				}
			}
		}

		if ( '' !== $admin_error ) {
			$ajax_handler->add_response( 'admin_errors', $admin_error );
		}

		// With field errors, send_response() adds the form's error message itself.
		if ( '' !== $message || empty( $ajax_handler->response['errors'] ) ) {
			$ajax_handler->add_response( 'message', '' !== $message ? $message : \JupiterX_Core\Raven\Modules\Forms\Module::$messages['error'] );
		}

		$ajax_handler
			->set_success( false )
			->send_response();
	}

	/**
	 * IP address of the visitor, for the submission limit.
	 *
	 * @return string
	 */
	private static function get_client_ip() {
		// REMOTE_ADDR by default: forwarded headers can be forged.
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/**
		 * Filters the visitor IP address used by the Create Post submission limit.
		 *
		 * Behind a proxy or CDN every visitor has the proxy's REMOTE_ADDR; return the header your
		 * proxy sets (for example CF-Connecting-IP), only when the proxy always sets it.
		 *
		 * @since NEXT
		 *
		 * @param string $ip REMOTE_ADDR.
		 */
		return (string) apply_filters( 'jupiterx_core_create_post_client_ip', $ip );
	}

	/**
	 * Submission limit as [ count, seconds ]; editors and administrators have none.
	 *
	 * @param object $ajax_handler Ajax handler.
	 * @return array{0: int, 1: int}|null
	 */
	private static function get_rate_limit( $ajax_handler ) {
		if ( current_user_can( 'edit_others_posts' ) ) {
			return null;
		}

		/**
		 * Filters how many posts one visitor (IP address) can create with Raven forms in a period.
		 *
		 * @since NEXT
		 *
		 * @param array $limit Number of posts and period in seconds. A count of 0 disables the limit.
		 * @param array $form  Form element data.
		 */
		$limit = apply_filters( 'jupiterx_core_create_post_rate_limit', [ self::RATE_LIMIT, self::RATE_PERIOD ], $ajax_handler->form );

		if ( ! is_array( $limit ) || count( $limit ) < 2 || (int) $limit[0] < 1 || (int) $limit[1] < 1 ) {
			return null;
		}

		return [ (int) $limit[0], (int) $limit[1] ];
	}

	/**
	 * Take one slot of the visitor's submission limit, atomically (parallel requests can't
	 * exceed it). Periods are fixed windows; each counter is an option row.
	 *
	 * @param object $ajax_handler Ajax handler.
	 * @return string|false Counter name ('' without a limit), or false when the limit is reached.
	 */
	private static function reserve_slot( $ajax_handler ) {
		global $wpdb;

		$limit = self::get_rate_limit( $ajax_handler );

		if ( null === $limit ) {
			return '';
		}

		// jupiterx_cp_rate_{period}_{window}_{ip hash}: names of past windows sort lower.
		$prefix = 'jupiterx_cp_rate_' . $limit[1] . '_';
		$window = $prefix . sprintf( '%010d', (int) floor( time() / $limit[1] ) );
		$name   = $window . '_' . md5( self::get_client_ip() );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Atomic counter; the options API can't increment.
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '0', 'no')", $name ) );

		$reserved = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s AND option_value + 0 < %d", $name, $limit[0] ) );

		// Counters of past windows.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name < %s", $wpdb->esc_like( $prefix ) . '%', $window ) );
		// phpcs:enable

		return 1 === (int) $reserved ? $name : false;
	}

	/**
	 * Give back a slot when the post could not be created.
	 *
	 * @param string $name Counter name from reserve_slot().
	 */
	private static function release_slot( $name ) {
		global $wpdb;

		if ( '' === $name ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Atomic counter.
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = option_value - 1 WHERE option_name = %s AND option_value + 0 > 0", $name ) );
	}

	/**
	 * Sort submitted values into post fields, custom fields, terms and the featured image.
	 *
	 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
	 *
	 * @param array $settings Form settings.
	 * @param array $fields   Fields by custom ID: value, form field ID and settings.
	 * @return array{data: array, meta: array, terms: array, image: string}
	 */
	private static function map_fields( array $settings, array $fields ) {
		$data  = [];
		$meta  = [];
		$terms = [];
		$image = '';

		foreach ( isset( $settings['create_post_fields'] ) ? (array) $settings['create_post_fields'] : [] as $row ) {
			$field_id = isset( $row['field_id'] ) ? trim( $row['field_id'] ) : '';

			if ( '' === $field_id || ! isset( $fields[ $field_id ] ) ) {
				continue;
			}

			$value  = $fields[ $field_id ]['value'];
			$target = isset( $row['target'] ) ? $row['target'] : 'meta';
			$key    = isset( $row['key'] ) ? trim( $row['key'] ) : '';

			if ( 'post_title' === $target ) {
				$data['post_title'] = sanitize_text_field( $value );
			} elseif ( 'post_content' === $target ) {
				$data['post_content'] = wp_kses_post( $value );
			} elseif ( 'post_excerpt' === $target ) {
				$data['post_excerpt'] = sanitize_textarea_field( $value );
			} elseif ( 'featured_image' === $target ) {
				// The form field ID: only files uploaded by this submission are used.
				$image = $fields[ $field_id ]['_id'];
			} elseif ( 'taxonomy' === $target && '' !== $key ) {
				$terms[ $key ][] = [
					'value'   => $value,
					'allowed' => self::get_option_values( $fields[ $field_id ]['settings'] ),
				];
			} elseif ( 'meta' === $target && '' !== $key && ! is_protected_meta( $key, 'post' ) ) {
				$meta[ $key ] = $value;
			}
		}

		return [
			'data'  => $data,
			'meta'  => $meta,
			'terms' => $terms,
			'image' => $image,
		];
	}

	/**
	 * Option values of a select, radio or checkbox field; null for other fields.
	 *
	 * @param array $field Form field settings.
	 * @return string[]|null
	 */
	private static function get_option_values( array $field ) {
		if ( empty( $field['type'] ) || ! in_array( $field['type'], [ 'select', 'radio', 'checkbox' ], true ) ) {
			return null;
		}

		return Submission_Guard::get_option_values( $field );
	}

	/**
	 * Submitted values keyed by the fields' custom IDs, unslashed (the record is the slashed $_POST).
	 *
	 * @param object $ajax_handler Ajax handler.
	 * @return array<string, array{value: string, _id: string, settings: array}>
	 */
	private static function get_fields_by_custom_id( $ajax_handler ) {
		$fields = [];

		foreach ( (array) $ajax_handler->form['settings']['fields'] as $field ) {
			if ( empty( $field['field_custom_id'] ) || ! isset( $ajax_handler->record['fields'][ $field['_id'] ] ) ) {
				continue;
			}

			$fields[ $field['field_custom_id'] ] = [
				'value'    => wp_unslash( (string) $ajax_handler->record['fields'][ $field['_id'] ] ),
				'_id'      => $field['_id'],
				'settings' => $field,
			];
		}

		return $fields;
	}

	/**
	 * Save custom fields through ACF when it knows the field (so checkboxes become arrays).
	 *
	 * @param int   $post_id Post ID.
	 * @param array $meta    Unslashed values by key.
	 */
	private static function save_meta( $post_id, array $meta ) {
		foreach ( $meta as $key => $value ) {
			$field = function_exists( 'acf_get_field' ) ? acf_get_field( $key ) : null;

			// Both update_field() and update_post_meta() unslash the value.
			if ( is_array( $field ) ) {
				$multiple = in_array( $field['type'], [ 'checkbox', 'gallery' ], true ) || ! empty( $field['multiple'] );

				update_field( $field['key'], wp_slash( $multiple ? array_map( 'sanitize_text_field', explode( ', ', $value ) ) : sanitize_textarea_field( $value ) ), $post_id );
				continue;
			}

			update_post_meta( $post_id, $key, wp_slash( sanitize_textarea_field( $value ) ) );
		}
	}

	/**
	 * Visitors can only pick existing terms of the configured taxonomies and, for select, radio
	 * and checkbox fields, only the terms in the field's options.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $post_type Post type.
	 * @param array  $terms     Lists of [ value: comma-separated names or IDs, allowed: option values|null ] by taxonomy.
	 */
	private static function save_terms( $post_id, $post_type, array $terms ) {
		foreach ( $terms as $taxonomy => $sources ) {
			if ( ! taxonomy_exists( $taxonomy ) || ! is_object_in_taxonomy( $post_type, $taxonomy ) ) {
				continue;
			}

			$ids = [];

			foreach ( $sources as $source ) {
				$ids = array_merge( $ids, self::get_term_ids( $taxonomy, $source['value'], $source['allowed'] ) );
			}

			wp_set_object_terms( $post_id, array_values( array_unique( $ids ) ), $taxonomy );
		}
	}

	/**
	 * IDs of the existing terms in a submitted value.
	 *
	 * @param string        $taxonomy Taxonomy.
	 * @param string        $value    Comma-separated term names or IDs (unslashed).
	 * @param string[]|null $allowed  Values the form field offers, or null for any term.
	 * @return int[]
	 */
	private static function get_term_ids( $taxonomy, $value, $allowed ) {
		$ids = [];

		foreach ( array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' ) as $item ) {
			if ( null !== $allowed && ! in_array( $item, $allowed, true ) ) {
				continue;
			}

			// get_term_by( 'name' ) expects a slashed name.
			$term = is_numeric( $item ) ? get_term( (int) $item, $taxonomy ) : get_term_by( 'name', wp_slash( $item ), $taxonomy );

			if ( $term && ! is_wp_error( $term ) ) {
				$ids[] = (int) $term->term_id;
			}
		}

		return $ids;
	}

	/**
	 * Folder of the form uploads, the same as the Ajax handler's.
	 *
	 * @return string
	 */
	private static function get_upload_dir() {
		$uploads = wp_get_upload_dir();

		/** This filter is documented in classes/ajax-handler.php */
		return apply_filters( 'jupiterx_forms_upload_path', $uploads['basedir'] . '/jupiterx/forms' );
	}

	/**
	 * Path of a file uploaded by the form, or '' when the URL is not a file in the forms folder.
	 *
	 * @param string $url File URL from the Ajax handler.
	 * @return string
	 */
	private static function get_uploaded_file_path( $url ) {
		$folder = realpath( self::get_upload_dir() );
		$name   = wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );

		if ( ! $folder || '' === $name ) {
			return '';
		}

		$file = realpath( $folder . DIRECTORY_SEPARATOR . $name );

		if ( ! $file || ! is_file( $file ) || 0 !== strpos( $file, trailingslashit( $folder ) ) ) {
			return '';
		}

		return $file;
	}

	/**
	 * Use the first image uploaded by this submission in a file field as the featured image.
	 *
	 * Only files the Ajax handler stored for this request count: a URL typed in the field
	 * (another upload, or a path outside the uploads) is ignored.
	 *
	 * @param int    $post_id      Post ID.
	 * @param object $ajax_handler Ajax handler.
	 * @param string $field_id     Form field ID (_id) of the file field.
	 */
	private static function set_featured_image( $post_id, $ajax_handler, $field_id ) {
		if ( empty( $ajax_handler->uploaded_files[ $field_id ] ) ) {
			return;
		}

		$urls = (array) $ajax_handler->uploaded_files[ $field_id ];
		$file = self::get_uploaded_file_path( reset( $urls ) );

		if ( '' === $file ) {
			return;
		}

		$type = wp_check_filetype_and_ext( $file, wp_basename( $file ) );

		if ( empty( $type['type'] ) || 0 !== strpos( $type['type'], 'image/' ) || 'image/svg+xml' === $type['type'] ) {
			return;
		}

		$attachment_id = wp_insert_attachment(
			[
				'post_mime_type' => $type['type'],
				'post_title'     => sanitize_file_name( pathinfo( $file, PATHINFO_FILENAME ) ),
				'post_status'    => 'inherit',
			],
			$file,
			$post_id
		);

		if ( ! $attachment_id || is_wp_error( $attachment_id ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';

		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $file ) );
		set_post_thumbnail( $post_id, $attachment_id );
	}
}
