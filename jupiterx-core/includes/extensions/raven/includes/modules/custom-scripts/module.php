<?php

namespace JupiterX_Core\Raven\Modules\Custom_Scripts;

defined( 'ABSPATH' ) || die();

use JupiterX_Core\Raven\Base\Module_base;

class Module extends Module_Base {

	public function __construct() {
		parent::__construct();

		add_action( 'elementor/element/after_section_end', [ $this, 'register_controls' ], 15, 2 );
		add_action( 'elementor/css-file/post/parse', [ $this, 'page_custom_css' ] );
		add_action( 'wp_print_footer_scripts', [ $this, 'page_custom_js' ], 999 );
		add_filter( 'update_post_metadata', [ $this, 'guard_page_settings_meta' ], 10, 5 );
		add_filter( 'add_post_metadata', [ $this, 'guard_page_settings_meta' ], 10, 5 );
	}

	public function register_controls( \Elementor\Controls_Stack $controls_stack, $section_id ) {
		$allowed_post_types = [
			'wp-post',
			'wp-page',
		];

		if ( jupiterx_core()->check_default_settings() ) {
			$id = get_the_id();

			if ( empty( $id ) ) {
				return;
			}

			$document = \Elementor\Plugin::instance()->documents->get( $id );

			if ( ! is_object( $document ) ) {
				return;
			}

			$custom_css = $document->get_settings( 'raven_custom_css' );
			$custom_js  = $document->get_settings( 'raven_custom_js' );

			if ( empty( $custom_css ) && empty( $custom_js ) ) {
				unset( $allowed_post_types['wp-post'] );

				$allowed_post_types = apply_filters(
					'jupiterx_raven_custom_css_js_allowed_post_types',
					[
						'wp-page',
					]
				);
			}
		}

		if ( 'section_custom_css_pro' !== $section_id ) {
			return;
		}

		if ( ! in_array( $controls_stack->get_name(), $allowed_post_types, true ) ) {
			return;
		}

		$controls_stack->start_controls_section(
			'section_raven_custom_scripts',
			[
				'label' => __( 'Custom CSS/JS', 'jupiterx-core' ),
				'tab' => 'advanced',
			]
		);

		$controls_stack->add_control(
			'raven_custom_css',
			[
				'type' => 'code',
				'label' => __( 'Custom CSS', 'jupiterx-core' ),
				'language' => 'css',
				'render_type' => 'ui',
				'show_label' => true,
				'separator' => 'none',
			]
		);

		if ( current_user_can( 'unfiltered_html' ) ) {
			$controls_stack->add_control(
				'raven_custom_js',
				[
					'type' => 'code',
					'label' => __( 'Custom JS', 'jupiterx-core' ),
					'language' => 'javascript',
					'render_type' => 'none',
					'show_label' => true,
					'separator' => 'none',
				]
			);
		}

		$controls_stack->end_controls_section();
	}

	public function page_custom_css( $post_css ) {
		$document = \Elementor\Plugin::instance()->documents->get( $post_css->get_post_id() );

		if ( ! $document ) {
			return;
		}

		$custom_css = $document->get_settings( 'raven_custom_css' );

		$custom_css = ! empty( $custom_css ) ? trim( $custom_css ) : '';

		if ( empty( $custom_css ) ) {
			return;
		}

		// The CSS is printed inside a <style> tag, `<` is never needed in it and could close the tag.
		$custom_css = str_replace( '<', '', $custom_css );

		$custom_css = str_replace( 'selector', $document->get_css_wrapper_selector(), $custom_css );

		$post_css->get_stylesheet()->add_raw_css( $custom_css );
	}

	public function page_custom_js() {
		if ( \Elementor\Plugin::instance()->editor->is_edit_mode() || \Elementor\Plugin::instance()->preview->is_preview_mode() ) {
			return;
		}

		$document = \Elementor\Plugin::instance()->documents->get( get_the_ID() );

		if ( ! $document ) {
			return;
		}

		$custom_js = $document->get_settings( 'raven_custom_js' );

		if ( empty( $custom_js ) || ! $this->is_custom_js_trusted( $document->get_main_id() ) ) {
			return;
		}

		echo "<script type='text/javascript'>{$custom_js}</script>"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Prevent users without `unfiltered_html` from changing the page custom JS.
	 *
	 * Runs on every write of the Elementor page settings meta (document save, `save_page_settings`
	 * AJAX, revisions, imports) and after Elementor's kses, so the stored value is kept unchanged.
	 * Also records who last changed the custom JS, see `is_custom_js_trusted()`.
	 *
	 * @param null|bool $check      Short-circuit value.
	 * @param int       $object_id  Post ID.
	 * @param string    $meta_key   Meta key.
	 * @param mixed     $meta_value Unslashed meta value.
	 * @param mixed     $extra      `$prev_value` for updates, `$unique` for adds.
	 *
	 * @return null|bool
	 */
	public function guard_page_settings_meta( $check, $object_id, $meta_key, $meta_value, $extra ) {
		if ( null !== $check || '_elementor_page_settings' !== $meta_key || ! is_array( $meta_value ) ) {
			return $check;
		}

		$parent_id    = wp_is_post_revision( $object_id );
		$old_settings = get_post_meta( $parent_id ? $parent_id : $object_id, '_elementor_page_settings', true );
		$old_settings = is_array( $old_settings ) ? $old_settings : [];

		if ( current_user_can( 'unfiltered_html' ) ) {
			$old_js = isset( $old_settings['raven_custom_js'] ) ? $old_settings['raven_custom_js'] : '';
			$new_js = isset( $meta_value['raven_custom_js'] ) ? $meta_value['raven_custom_js'] : '';

			if ( ! $parent_id && ! empty( $new_js ) && $new_js !== $old_js ) {
				update_post_meta( $object_id, '_jupiterx_custom_js_author', get_current_user_id() );
			}

			return $check;
		}

		$new_value = $meta_value;
		$changed   = false;

		foreach ( [ 'raven_custom_js' ] as $key ) {
			$old = isset( $old_settings[ $key ] ) ? $old_settings[ $key ] : null;
			$new = isset( $new_value[ $key ] ) ? $new_value[ $key ] : null;

			if ( $old === $new ) {
				continue;
			}

			$changed = true;

			unset( $new_value[ $key ] );

			if ( null !== $old ) {
				$new_value[ $key ] = $old;
			}
		}

		if ( ! $changed ) {
			return $check;
		}

		$is_add = 'add_post_metadata' === current_filter();

		// Elementor may run kses on this meta (`sanitize_callback`), put the stored raw values back after it.
		$sanitize_hook = 'sanitize_post_meta__elementor_page_settings';
		$subtype_hook  = $sanitize_hook . '_for_' . get_object_subtype( 'post', $object_id );
		$sanitize_hook = has_filter( $subtype_hook ) ? $subtype_hook : $sanitize_hook;

		$restore = function( $value ) use ( $new_value ) {
			if ( ! is_array( $value ) ) {
				return $value;
			}

			foreach ( [ 'raven_custom_js' ] as $key ) {
				unset( $value[ $key ] );

				if ( isset( $new_value[ $key ] ) ) {
					$value[ $key ] = $new_value[ $key ];
				}
			}

			return $value;
		};

		remove_filter( 'update_post_metadata', [ $this, 'guard_page_settings_meta' ], 10 );
		remove_filter( 'add_post_metadata', [ $this, 'guard_page_settings_meta' ], 10 );
		add_filter( $sanitize_hook, $restore, PHP_INT_MAX );

		if ( $is_add ) {
			$result = add_metadata( 'post', $object_id, $meta_key, wp_slash( $new_value ), $extra );
		} else {
			$result = update_metadata( 'post', $object_id, $meta_key, wp_slash( $new_value ), $extra );
		}

		remove_filter( $sanitize_hook, $restore, PHP_INT_MAX );
		add_filter( 'update_post_metadata', [ $this, 'guard_page_settings_meta' ], 10, 5 );
		add_filter( 'add_post_metadata', [ $this, 'guard_page_settings_meta' ], 10, 5 );

		return $is_add ? $result : (bool) $result;
	}

	/**
	 * Only print custom JS last changed by a user who can use unfiltered HTML.
	 *
	 * Falls back to the post author for JS saved before the author was recorded.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return boolean
	 */
	private function is_custom_js_trusted( $post_id ) {
		$post = get_post( $post_id );

		if ( empty( $post ) ) {
			return false;
		}

		$js_author = (int) get_post_meta( $post->ID, '_jupiterx_custom_js_author', true );

		if ( empty( $js_author ) ) {
			$js_author = (int) $post->post_author;
		}

		return ! empty( $js_author ) && user_can( $js_author, 'unfiltered_html' );
	}

}
