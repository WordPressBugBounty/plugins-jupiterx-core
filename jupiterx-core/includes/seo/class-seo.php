<?php
defined( 'ABSPATH' ) || die();

/**
 * SEO basics: meta description, Open Graph tags, a site-wide title pattern and
 * Organization / LocalBusiness JSON-LD, without a third-party SEO plugin.
 *
 * Everything is off until "SEO Basics" is turned on in Control Panel > Settings > SEO,
 * and it stays off while Yoast SEO, Rank Math, SEOPress, All in One SEO or another
 * full SEO plugin is active.
 *
 * @package JupiterX_Core\SEO
 * @since 4.64.0
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class JupiterX_Core_SEO {

	/**
	 * Post meta keys, also used as Elementor page setting names.
	 */
	const META_TITLE       = '_jupiterx_seo_title';
	const META_DESCRIPTION = '_jupiterx_seo_description';
	const META_IMAGE       = '_jupiterx_seo_og_image';

	/**
	 * Elementor page settings prefix.
	 */
	const ELEMENTOR_PREFIX = 'jupiterx_seo_';

	/**
	 * Schema.org types offered in the settings, keyed by type.
	 *
	 * @return array
	 */
	public static function get_schema_types() {
		return [
			'Organization' => __( 'Organization', 'jupiterx-core' ),
			'LocalBusiness' => __( 'Local business (general)', 'jupiterx-core' ),
			'Restaurant' => __( 'Restaurant', 'jupiterx-core' ),
			'CafeOrCoffeeShop' => __( 'Café or coffee shop', 'jupiterx-core' ),
			'Bakery' => __( 'Bakery', 'jupiterx-core' ),
			'BarOrPub' => __( 'Bar or pub', 'jupiterx-core' ),
			'Dentist' => __( 'Dentist', 'jupiterx-core' ),
			'MedicalClinic' => __( 'Medical clinic', 'jupiterx-core' ),
			'Physician' => __( 'Physician', 'jupiterx-core' ),
			'LegalService' => __( 'Legal service', 'jupiterx-core' ),
			'AccountingService' => __( 'Accounting service', 'jupiterx-core' ),
			'ProfessionalService' => __( 'Professional service', 'jupiterx-core' ),
			'RealEstateAgent' => __( 'Real estate agent', 'jupiterx-core' ),
			'BeautySalon' => __( 'Beauty salon', 'jupiterx-core' ),
			'HairSalon' => __( 'Hair salon', 'jupiterx-core' ),
			'DaySpa' => __( 'Day spa', 'jupiterx-core' ),
			'HealthClub' => __( 'Gym or health club', 'jupiterx-core' ),
			'Hotel' => __( 'Hotel', 'jupiterx-core' ),
			'AutoRepair' => __( 'Auto repair', 'jupiterx-core' ),
			'HomeAndConstructionBusiness' => __( 'Home and construction business', 'jupiterx-core' ),
			'Store' => __( 'Store', 'jupiterx-core' ),
		];
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', [ $this, 'setup' ], 20 );
	}

	/**
	 * Hook everything in once the theme options and post types are available.
	 */
	public function setup() {
		if ( ! self::is_enabled() ) {
			return;
		}

		$this->register_meta();
		add_post_type_support( 'page', 'excerpt' );
		add_filter( 'jetpack_enable_open_graph', '__return_false' );
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
		add_action( 'save_post', [ $this, 'save_meta_box' ], 10, 2 );
		add_action( 'elementor/documents/register_controls', [ $this, 'register_elementor_controls' ] );
		add_filter( 'elementor/document/save/data', [ $this, 'save_elementor_settings' ], 10, 2 );
		add_filter( 'pre_get_document_title', [ $this, 'filter_document_title' ], 20 );
		add_filter( 'document_title_separator', [ $this, 'filter_title_separator' ], 20 );
		add_action( 'wp_head', [ $this, 'print_head_tags' ], 1 );
	}

	/**
	 * The active plugin that already handles SEO, if any.
	 *
	 * @return string Plugin name, or an empty string.
	 */
	public static function get_conflicting_plugin() {
		$plugins = [
			'Yoast SEO' => defined( 'WPSEO_VERSION' ),
			'Rank Math' => defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ),
			'SEOPress' => defined( 'SEOPRESS_VERSION' ),
			'All in One SEO' => defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ),
			'The SEO Framework' => defined( 'THE_SEO_FRAMEWORK_VERSION' ),
			'Slim SEO' => defined( 'SLIM_SEO_VER' ),
			'Squirrly SEO' => defined( 'SQ_VERSION' ),
			'SmartCrawl' => defined( 'SMARTCRAWL_VERSION' ),
		];

		$found = '';

		foreach ( $plugins as $name => $active ) {
			if ( $active ) {
				$found = $name;
				break;
			}
		}

		/**
		 * Filters the SEO plugin that switches SEO basics off.
		 *
		 * @since 4.64.0
		 *
		 * @param string $found Plugin name, or an empty string when none is active.
		 */
		return (string) apply_filters( 'jupiterx_seo_conflicting_plugin', $found );
	}

	/**
	 * Clean a value saved from Control Panel > Settings > SEO.
	 *
	 * The settings handler stores the raw, slashed request value, so it is unslashed here before it is
	 * sanitized; otherwise every save would add backslashes ("Joe\'s Diner").
	 *
	 * @param string $name  Option name without the jupiterx_ prefix, e.g. seo_business_name.
	 * @param mixed  $value Submitted value.
	 * @return string
	 */
	public static function sanitize_option( $name, $value ) {
		$value = is_scalar( $value ) ? wp_unslash( (string) $value ) : '';

		if ( in_array( $name, [ 'seo_business_hours', 'seo_business_profiles' ], true ) ) {
			return self::sanitize_lines( $value );
		}

		if ( 'seo_default_image_id' === $name ) {
			return (string) absint( $value );
		}

		if ( 'seo_default_image_url' === $name ) {
			return esc_url_raw( $value );
		}

		return self::sanitize_line( $value );
	}

	/**
	 * One line of plain text, kept as typed: every output escapes it (esc_attr, esc_html, JSON-LD with
	 * JSON_HEX_TAG). sanitize_text_field() would drop "%ab"-like text and turn "<" into "&lt;".
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_line( $value ) {
		$value = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value, true ) : '';

		return trim( preg_replace( '/\s+/', ' ', $value ) );
	}

	/**
	 * Several lines of plain text, kept as typed; each line trimmed.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_lines( $value ) {
		$value = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value, true ) : '';

		return trim( implode( "\n", array_map( 'trim', preg_split( '/\r\n|\r|\n/', $value ) ) ) );
	}

	/**
	 * Whether SEO basics are on and no SEO plugin is active.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return jupiterx_core_is_seo_option_on( jupiterx_get_option( 'seo_basics', '' ) ) && '' === self::get_conflicting_plugin();
	}

	/**
	 * Public post types that get the SEO fields.
	 *
	 * @return array
	 */
	public static function get_post_types() {
		$post_types = array_filter( get_post_types( [ 'public' => true ] ), 'is_post_type_viewable' );

		// Internal or partial content that is never a page of its own.
		unset( $post_types['attachment'], $post_types['elementor_library'], $post_types['e-floating-buttons'], $post_types['jupiterx-popups'] );

		/**
		 * Filters the post types that get the SEO fields.
		 *
		 * @since 4.64.0
		 *
		 * @param array $post_types Post type names.
		 */
		return apply_filters( 'jupiterx_seo_post_types', array_values( $post_types ) );
	}

	/**
	 * Register the post meta, so it is saved by the block editor and the REST API too.
	 */
	public function register_meta() {
		$fields = [
			self::META_TITLE => [ 'string', [ __CLASS__, 'sanitize_line' ] ],
			self::META_DESCRIPTION => [ 'string', [ __CLASS__, 'sanitize_lines' ] ],
			self::META_IMAGE => [ 'integer', 'absint' ],
		];

		foreach ( self::get_post_types() as $post_type ) {
			foreach ( $fields as $key => $field ) {
				register_post_meta( $post_type, $key, [
					'type' => $field[0],
					'single' => true,
					'show_in_rest' => true,
					'sanitize_callback' => $field[1],
					'auth_callback' => [ $this, 'can_edit_meta' ],
				] );
			}
		}
	}

	/**
	 * Only users who can edit the post can change its SEO meta.
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
	 *
	 * @param bool   $allowed  Whether the user can edit the meta.
	 * @param string $meta_key Meta key.
	 * @param int    $post_id  Post ID.
	 * @return bool
	 */
	public function can_edit_meta( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Add the SEO meta box.
	 */
	public function add_meta_box() {
		add_meta_box(
			'jupiterx-seo',
			__( 'SEO', 'jupiterx-core' ),
			[ $this, 'render_meta_box' ],
			self::get_post_types(),
			'normal',
			'default'
		);
	}

	/**
	 * Print the SEO meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_meta_box( $post ) {
		$title       = get_post_meta( $post->ID, self::META_TITLE, true );
		$description = get_post_meta( $post->ID, self::META_DESCRIPTION, true );
		$image_id    = (int) get_post_meta( $post->ID, self::META_IMAGE, true );
		$image_url   = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';

		wp_enqueue_media();
		wp_nonce_field( 'jupiterx_seo_meta_box', 'jupiterx_seo_nonce' );
		?>
		<p>
			<label for="jupiterx-seo-field-title"><strong><?php esc_html_e( 'SEO title', 'jupiterx-core' ); ?></strong></label><br>
			<input type="text" class="widefat" id="jupiterx-seo-field-title" name="jupiterx_seo_title" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php echo esc_attr( $this->get_pattern_title( $post->post_title ) ); ?>">
			<span class="description"><?php esc_html_e( 'Leave empty to use the title pattern from Control Panel > Settings > SEO.', 'jupiterx-core' ); ?></span>
		</p>
		<p>
			<label for="jupiterx-seo-field-description"><strong><?php esc_html_e( 'Meta description', 'jupiterx-core' ); ?></strong></label><br>
			<textarea class="widefat" rows="3" id="jupiterx-seo-field-description" name="jupiterx_seo_description" placeholder="<?php echo esc_attr( has_excerpt( $post ) ? $post->post_excerpt : '' ); ?>"><?php echo esc_textarea( $description ); ?></textarea>
			<span class="description"><?php esc_html_e( 'About 150 characters. Leave empty to use the excerpt.', 'jupiterx-core' ); ?></span>
		</p>
		<div class="jupiterx-seo-image">
			<strong><?php esc_html_e( 'Social share image', 'jupiterx-core' ); ?></strong><br>
			<input type="hidden" name="jupiterx_seo_og_image" value="<?php echo esc_attr( $image_id ? $image_id : '' ); ?>">
			<img src="<?php echo esc_url( $image_url ); ?>" alt="" style="display:<?php echo $image_url ? 'block' : 'none'; ?>;max-width:240px;height:auto;margin:6px 0;">
			<button type="button" class="button jupiterx-seo-image-select"><?php esc_html_e( 'Select image', 'jupiterx-core' ); ?></button>
			<button type="button" class="button-link jupiterx-seo-image-remove" style="display:<?php echo $image_id ? 'inline-block' : 'none'; ?>;"><?php esc_html_e( 'Remove', 'jupiterx-core' ); ?></button>
			<p class="description"><?php esc_html_e( 'Shown when the page is shared. Leave empty to use the featured image. 1200 × 630 px works best.', 'jupiterx-core' ); ?></p>
		</div>
		<script>
		( function( $ ) {
			var $box = $( '#jupiterx-seo .jupiterx-seo-image' );
			$box.on( 'click', '.jupiterx-seo-image-select', function( event ) {
				event.preventDefault();
				var frame = wp.media( { multiple: false, library: { type: 'image' } } );
				frame.on( 'select', function() {
					var image = frame.state().get( 'selection' ).first().toJSON();
					var url = image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url;
					$box.find( 'input' ).val( image.id );
					$box.find( 'img' ).attr( 'src', url ).show();
					$box.find( '.jupiterx-seo-image-remove' ).show();
				} );
				frame.open();
			} );
			$box.on( 'click', '.jupiterx-seo-image-remove', function( event ) {
				event.preventDefault();
				$box.find( 'input' ).val( '' );
				$box.find( 'img' ).attr( 'src', '' ).hide();
				$( this ).hide();
			} );
		}( jQuery ) );
		</script>
		<?php
	}

	/**
	 * Save the SEO meta box.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public function save_meta_box( $post_id, $post ) {
		if (
			! isset( $_POST['jupiterx_seo_nonce'] ) ||
			! wp_verify_nonce( sanitize_key( $_POST['jupiterx_seo_nonce'] ), 'jupiterx_seo_meta_box' ) ||
			( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
			wp_is_post_revision( $post_id ) ||
			! current_user_can( 'edit_post', $post_id ) ||
			! in_array( $post->post_type, self::get_post_types(), true )
		) {
			return;
		}

		$values = [
			self::META_TITLE => isset( $_POST['jupiterx_seo_title'] ) ? self::sanitize_line( wp_unslash( $_POST['jupiterx_seo_title'] ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by sanitize_line().
			self::META_DESCRIPTION => isset( $_POST['jupiterx_seo_description'] ) ? self::sanitize_lines( wp_unslash( $_POST['jupiterx_seo_description'] ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by sanitize_lines().
			self::META_IMAGE => isset( $_POST['jupiterx_seo_og_image'] ) ? absint( $_POST['jupiterx_seo_og_image'] ) : 0,
		];

		$this->update_meta( $post_id, $values );
	}

	/**
	 * Save or delete the SEO meta of a post.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $values  Meta values keyed by meta key.
	 */
	private function update_meta( $post_id, $values ) {
		foreach ( $values as $key => $value ) {
			if ( empty( $value ) ) {
				delete_post_meta( $post_id, $key );
				continue;
			}

			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	}

	/**
	 * Add the SEO fields to Elementor's Page Settings, so they can be set without leaving the editor.
	 *
	 * The values live in post meta, shared with the WordPress meta box.
	 *
	 * @param \Elementor\Core\Base\Document $document Elementor document.
	 */
	public function register_elementor_controls( $document ) {
		if ( ! $document instanceof \Elementor\Core\DocumentTypes\PageBase ) {
			return;
		}

		$post_id = $document->get_main_id();

		if ( ! in_array( get_post_type( $post_id ), self::get_post_types(), true ) ) {
			return;
		}

		$image_id = (int) get_post_meta( $post_id, self::META_IMAGE, true );

		$document->start_controls_section(
			'jupiterx_seo_section',
			[
				'label' => __( 'SEO', 'jupiterx-core' ),
				'tab' => 'settings',
			]
		);

		$document->add_control(
			self::ELEMENTOR_PREFIX . 'title',
			[
				'label' => __( 'SEO Title', 'jupiterx-core' ),
				'type' => 'text',
				'label_block' => true,
				'default' => get_post_meta( $post_id, self::META_TITLE, true ),
				'placeholder' => $this->get_pattern_title( get_the_title( $post_id ) ),
			]
		);

		$document->add_control(
			self::ELEMENTOR_PREFIX . 'description',
			[
				'label' => __( 'Meta Description', 'jupiterx-core' ),
				'type' => 'textarea',
				'rows' => 3,
				'default' => get_post_meta( $post_id, self::META_DESCRIPTION, true ),
				'description' => __( 'About 150 characters. Leave empty to use the excerpt.', 'jupiterx-core' ),
			]
		);

		$document->add_control(
			self::ELEMENTOR_PREFIX . 'og_image',
			[
				'label' => __( 'Social Share Image', 'jupiterx-core' ),
				'type' => 'media',
				'default' => [
					'id' => $image_id ? $image_id : '',
					'url' => $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '',
				],
				'description' => __( 'Leave empty to use the featured image. 1200 × 630 px works best.', 'jupiterx-core' ),
			]
		);

		$document->end_controls_section();
	}

	/**
	 * Move the SEO page settings from Elementor's page settings into post meta.
	 *
	 * @param array                         $data     Document data being saved.
	 * @param \Elementor\Core\Base\Document $document Elementor document.
	 * @return array
	 */
	public function save_elementor_settings( $data, $document ) {
		if ( ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			return $data;
		}

		// Autosaves and drafts of a published post are revisions: the live SEO meta only changes on publish.
		$saved_post = $document->get_post();

		if ( ! $saved_post || wp_is_post_revision( $saved_post->ID ) || wp_is_post_autosave( $saved_post->ID ) ) {
			return $data;
		}

		$prefix = self::ELEMENTOR_PREFIX;
		$values = $this->get_changed_elementor_values( $data['settings'] );

		if ( empty( $values ) ) {
			return $data;
		}

		if ( current_user_can( 'edit_post', $saved_post->ID ) ) {
			$this->update_meta( $saved_post->ID, $values );
		}

		unset( $data['settings'][ $prefix . 'title' ], $data['settings'][ $prefix . 'description' ], $data['settings'][ $prefix . 'og_image' ] );

		return $data;
	}

	/**
	 * SEO meta values changed in Elementor's page settings.
	 *
	 * Elementor leaves out settings that still equal their default (the stored meta), so only keys that are
	 * present changed.
	 *
	 * @param array $settings Page settings being saved.
	 * @return array Meta values keyed by meta key.
	 */
	private function get_changed_elementor_values( $settings ) {
		$prefix = self::ELEMENTOR_PREFIX;
		$values = [];

		if ( array_key_exists( $prefix . 'title', $settings ) ) {
			$values[ self::META_TITLE ] = self::sanitize_line( $settings[ $prefix . 'title' ] );
		}

		if ( array_key_exists( $prefix . 'description', $settings ) ) {
			$values[ self::META_DESCRIPTION ] = self::sanitize_lines( $settings[ $prefix . 'description' ] );
		}

		if ( array_key_exists( $prefix . 'og_image', $settings ) ) {
			$values[ self::META_IMAGE ] = isset( $settings[ $prefix . 'og_image' ]['id'] ) ? absint( $settings[ $prefix . 'og_image' ]['id'] ) : 0;
		}

		return $values;
	}

	/**
	 * Title built from the site-wide pattern.
	 *
	 * Tokens: %title%, %site%, %tagline%, %sep%, %page%.
	 *
	 * @param string $title Page title.
	 * @return string
	 */
	public function get_pattern_title( $title ) {
		$pattern = trim( (string) jupiterx_get_option( 'seo_title_pattern', '' ) );

		if ( '' === $pattern ) {
			$pattern = '%title% %sep% %site%';
		}

		$page  = '';
		$paged = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

		if ( $paged > 1 && ! is_404() ) {
			/* translators: %d: page number. */
			$page = sprintf( __( 'Page %d', 'jupiterx-core' ), $paged );
		}

		$separator = trim( (string) jupiterx_get_option( 'seo_title_separator', '' ) );
		$separator = '' !== $separator ? $separator : '-';

		$values = [
			'%title%' => $title,
			'%site%' => get_bloginfo( 'name', 'display' ),
			'%tagline%' => get_bloginfo( 'description', 'display' ),
			'%page%' => $page,
		];

		// Tidy the pattern before the values go in, so only separators and spaces left by empty
		// tokens are touched ("a | | b" becomes "a | b") and titles keep their own text.
		$markers = [ '%sep%' => $separator ];
		$replace = [];

		foreach ( array_keys( $values ) as $index => $token ) {
			$markers[ $token ] = '';

			if ( '' !== trim( (string) $values[ $token ] ) ) {
				$markers[ $token ]             = "\x1A{$index}\x1A";
				$replace[ $markers[ $token ] ] = $values[ $token ];
			}
		}

		$sep_pattern = preg_quote( $separator, '/' );
		$result      = strtr( $pattern, $markers );
		$result      = preg_replace( '/\s*' . $sep_pattern . '(\s*' . $sep_pattern . ')+\s*/u', ' ' . $separator . ' ', $result );
		$result      = preg_replace( '/\s{2,}/', ' ', $result );
		$result      = preg_replace( '/^[\s\-–—|·•:]+|[\s\-–—|·•:]+$/u', '', $result );

		return strtr( (string) $result, $replace );
	}

	/**
	 * Use the per-page SEO title or the title pattern for the document title.
	 *
	 * @param string $title Title from earlier filters; empty means WordPress builds it.
	 * @return string
	 */
	public function filter_document_title( $title ) {
		if ( '' !== $title ) {
			return $title;
		}

		if ( is_singular() ) {
			$custom = get_post_meta( get_queried_object_id(), self::META_TITLE, true );

			if ( ! empty( $custom ) ) {
				return esc_html( $custom );
			}
		}

		if ( '' === trim( (string) jupiterx_get_option( 'seo_title_pattern', '' ) ) ) {
			return $title;
		}

		// The front page keeps WordPress' "Site name – Tagline" title.
		if ( is_front_page() ) {
			return $title;
		}

		return esc_html( $this->get_pattern_title( $this->get_context_title() ) );
	}

	/**
	 * Use the separator chosen in the settings.
	 *
	 * @param string $separator Title separator.
	 * @return string
	 */
	public function filter_title_separator( $separator ) {
		$custom = trim( (string) jupiterx_get_option( 'seo_title_separator', '' ) );

		return '' !== $custom ? $custom : $separator;
	}

	/**
	 * Plain title of the current view, without the site name.
	 *
	 * @return string
	 */
	private function get_context_title() {
		if ( is_singular() || ( is_home() && ! is_front_page() ) ) {
			return single_post_title( '', false );
		}

		if ( is_search() ) {
			/* translators: %s: search phrase. */
			return sprintf( __( 'Search results for “%s”', 'jupiterx-core' ), get_search_query() );
		}

		if ( is_404() ) {
			return __( 'Page not found', 'jupiterx-core' );
		}

		if ( is_archive() ) {
			return wp_strip_all_tags( get_the_archive_title() );
		}

		return get_bloginfo( 'name', 'display' );
	}

	/**
	 * Meta description of the current view.
	 *
	 * @return string
	 */
	public function get_description() {
		$description = '';

		if ( is_singular() ) {
			$post        = get_queried_object();
			$description = get_post_meta( $post->ID, self::META_DESCRIPTION, true );

			// A password-protected post's excerpt stays private.
			if ( empty( $description ) && has_excerpt( $post ) && ! post_password_required( $post ) ) {
				$description = $post->post_excerpt;
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$description = term_description();
		} elseif ( is_author() ) {
			$description = get_the_author_meta( 'description', get_queried_object_id() );
		}

		if ( empty( $description ) && is_front_page() ) {
			$description = get_bloginfo( 'description', 'display' );
		}

		$description = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( (string) $description ) ) ) );

		/**
		 * Filters the meta description SEO basics prints.
		 *
		 * @since 4.64.0
		 *
		 * @param string $description Meta description.
		 */
		return apply_filters( 'jupiterx_seo_description', $description );
	}

	/**
	 * Share image of the current view: page image, then featured image, then the site default.
	 *
	 * @return array|null [ url, width, height ] or null.
	 */
	public function get_image() {
		$image_id = 0;

		if ( is_singular() ) {
			$post_id  = get_queried_object_id();
			$image_id = (int) get_post_meta( $post_id, self::META_IMAGE, true );

			if ( ! $image_id ) {
				$image_id = (int) get_post_thumbnail_id( $post_id );
			}
		}

		if ( ! $image_id ) {
			$image_id = absint( jupiterx_get_option( 'seo_default_image_id', 0 ) );
		}

		if ( ! $image_id ) {
			return null;
		}

		$image = wp_get_attachment_image_src( $image_id, 'full' );

		return $image ? array_slice( $image, 0, 3 ) : null;
	}

	/**
	 * Print the meta description, Open Graph and Twitter tags and the JSON-LD.
	 *
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 */
	public function print_head_tags() {
		if ( is_feed() || is_robots() || is_trackback() ) {
			return;
		}

		$tags        = [];
		$description = $this->get_description();
		$image       = $this->get_image();
		$title       = $this->get_share_title();

		if ( '' !== $description ) {
			$tags[] = [ 'name', 'description', $description ];
		}

		$tags[] = [ 'property', 'og:locale', get_locale() ];
		$tags[] = [ 'property', 'og:type', is_singular( 'post' ) ? 'article' : 'website' ];
		$tags[] = [ 'property', 'og:title', $title ];

		if ( '' !== $description ) {
			$tags[] = [ 'property', 'og:description', $description ];
		}

		$tags[] = [ 'property', 'og:url', $this->get_current_url() ];
		$tags[] = [ 'property', 'og:site_name', get_bloginfo( 'name', 'display' ) ];

		if ( $image ) {
			$tags[] = [ 'property', 'og:image', $image[0] ];
			$tags[] = [ 'property', 'og:image:width', $image[1] ];
			$tags[] = [ 'property', 'og:image:height', $image[2] ];
		}

		$tags[] = [ 'name', 'twitter:card', $image ? 'summary_large_image' : 'summary' ];

		echo "\n<!-- Jupiter X SEO basics -->\n";

		foreach ( $tags as $tag ) {
			printf( '<meta %1$s="%2$s" content="%3$s" />' . "\n", esc_attr( $tag[0] ), esc_attr( $tag[1] ), esc_attr( $tag[2] ) );
		}

		$this->print_schema();
	}

	/**
	 * Title used for social sharing.
	 *
	 * @return string
	 */
	private function get_share_title() {
		if ( is_singular() ) {
			$custom = get_post_meta( get_queried_object_id(), self::META_TITLE, true );

			return ! empty( $custom ) ? $custom : wp_strip_all_tags( single_post_title( '', false ) );
		}

		if ( is_front_page() ) {
			return get_bloginfo( 'name', 'display' );
		}

		return $this->get_context_title();
	}

	/**
	 * URL of a paged listing (page 2 and up) or of search results; empty for other views.
	 *
	 * @return string
	 */
	private function get_listing_url() {
		$paged = (int) get_query_var( 'paged' );

		if ( is_search() ) {
			return $this->get_search_url( $paged );
		}

		if ( ! is_singular() && $paged > 1 ) {
			$url = get_pagenum_link( $paged, false );

			// Pretty permalinks carry the page in the path, so drop tracking parameters (?utm_…).
			return get_option( 'permalink_structure' ) ? strtok( $url, '?' ) : $url;
		}

		return '';
	}

	/**
	 * URL of a search results page, built from the search phrase, so it is the same for
	 * /search/x/page/2/ and /?s=x&paged=2 and carries no other parameters.
	 *
	 * @param int $paged Page number.
	 * @return string
	 */
	private function get_search_url( $paged ) {
		global $wp_rewrite;

		$url = get_search_link();

		if ( $paged < 2 ) {
			return $url;
		}

		if ( $wp_rewrite->using_permalinks() ) {
			return user_trailingslashit( trailingslashit( $url ) . $wp_rewrite->pagination_base . '/' . $paged, 'paged' );
		}

		return add_query_arg( 'paged', $paged, $url );
	}

	/**
	 * Canonical URL of the current view.
	 *
	 * @return string
	 */
	private function get_current_url() {
		$listing_url = $this->get_listing_url();

		if ( '' !== $listing_url ) {
			return $listing_url;
		}

		if ( is_singular() ) {
			$url = wp_get_canonical_url( get_queried_object_id() );

			if ( $url ) {
				return $url;
			}
		}

		if ( is_front_page() ) {
			return home_url( '/' );
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$link = get_term_link( get_queried_object() );

			return is_wp_error( $link ) ? home_url( '/' ) : $link;
		}

		global $wp;

		return home_url( user_trailingslashit( isset( $wp->request ) ? $wp->request : '' ) );
	}

	/**
	 * Organization / LocalBusiness data from the settings.
	 *
	 * @SuppressWarnings(PHPMD.NPathComplexity)
	 *
	 * @return array Empty when the schema is off.
	 */
	public function get_schema() {
		$type  = jupiterx_get_option( 'seo_schema_type', '' );
		$types = self::get_schema_types();

		if ( empty( $type ) || ! isset( $types[ $type ] ) ) {
			return [];
		}

		$option = function( $name ) {
			return trim( (string) jupiterx_get_option( 'seo_business_' . $name, '' ) );
		};

		$name   = $option( 'name' );
		$schema = [
			'@context' => 'https://schema.org',
			'@type' => $type,
			'@id' => home_url( '/#organization' ),
			'name' => '' !== $name ? $name : html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'url' => home_url( '/' ),
		];

		$logo_id = (int) get_theme_mod( 'custom_logo' );
		$logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
		$image   = $this->get_schema_image();

		if ( $logo ) {
			$schema['logo'] = $logo;
		}

		if ( 'Organization' !== $type && ( $image || $logo ) ) {
			$schema['image'] = $image ? $image : $logo;
		}

		$simple = [
			'telephone' => $option( 'phone' ),
			'email' => $option( 'email' ),
			'priceRange' => 'Organization' !== $type ? $option( 'price_range' ) : '',
		];

		$address = array_filter( [
			'@type' => 'PostalAddress',
			'streetAddress' => $option( 'street' ),
			'addressLocality' => $option( 'city' ),
			'addressRegion' => $option( 'region' ),
			'postalCode' => $option( 'postal_code' ),
			'addressCountry' => $option( 'country' ),
		] );

		if ( count( $address ) > 1 ) {
			$simple['address'] = $address;
		}

		$hours = 'Organization' !== $type ? $this->split_lines( $option( 'hours' ) ) : [];

		if ( ! empty( $hours ) ) {
			$simple['openingHours'] = $hours;
		}

		$profiles = array_values( array_filter( $this->split_lines( $option( 'profiles' ) ), function( $url ) {
			return false !== filter_var( $url, FILTER_VALIDATE_URL ) && preg_match( '#^https?://#i', $url ) && esc_url_raw( $url ) === $url;
		} ) );

		if ( ! empty( $profiles ) ) {
			$simple['sameAs'] = $profiles;
		}

		$schema = array_merge( $schema, array_filter( $simple ) );

		/**
		 * Filters the Organization / LocalBusiness JSON-LD.
		 *
		 * @since 4.64.0
		 *
		 * @param array $schema Schema data.
		 */
		return apply_filters( 'jupiterx_seo_schema', $schema );
	}

	/**
	 * Site default share image, used as the business photo.
	 *
	 * @return string
	 */
	private function get_schema_image() {
		$image_id = absint( jupiterx_get_option( 'seo_default_image_id', 0 ) );

		return $image_id ? (string) wp_get_attachment_image_url( $image_id, 'full' ) : '';
	}

	/**
	 * Non-empty trimmed lines of a text.
	 *
	 * @param string $text Text.
	 * @return array
	 */
	private function split_lines( $text ) {
		return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) ) ) );
	}

	/**
	 * Print the JSON-LD on the front page.
	 */
	private function print_schema() {
		if ( ! is_front_page() ) {
			return;
		}

		$schema = $this->get_schema();

		if ( empty( $schema ) ) {
			return;
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
	}
}

/**
 * Whether an SEO on/off option value means on.
 *
 * Control Panel switches save 'true' / 'false' strings or 1 / 0.
 *
 * @since 4.64.0
 *
 * @param mixed $value Option value.
 * @return bool
 */
function jupiterx_core_is_seo_option_on( $value ) {
	return in_array( $value, [ true, 1, '1', 'true', 'yes', 'on' ], true );
}

new JupiterX_Core_SEO();
