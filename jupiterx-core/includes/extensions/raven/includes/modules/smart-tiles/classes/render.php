<?php
/**
 * Smart Tiles front-end output.
 *
 * @package JupiterX_Core\Raven
 * @since 4.64.0
 */

namespace JupiterX_Core\Raven\Modules\Smart_Tiles\Classes;

defined( 'ABSPATH' ) || die();

use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;
use JupiterX_Core\Raven\Modules\Smart_Tiles\Widgets\Smart_Tiles;
use Elementor\Utils as Elementor_Utils;
use JupiterX_Core\Raven\Utils;

/**
 * Builds the query and prints the Smart Tiles markup.
 *
 * @since 4.64.0
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class Render {

	/**
	 * Widget instance.
	 *
	 * @var Smart_Tiles
	 */
	private $widget;

	/**
	 * Widget settings for display.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Smart_Tiles $widget Widget instance.
	 */
	public function __construct( $widget ) {
		$this->widget   = $widget;
		$this->settings = self::with_defaults( $widget, $widget->get_settings_for_display() );
	}

	/**
	 * Fills in the widget defaults Elementor didn't store (it skips controls with selectors, and the
	 * front end doesn't load every control).
	 *
	 * @param Smart_Tiles $widget   Widget instance.
	 * @param array       $settings Settings.
	 * @return array
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
	 */
	private static function with_defaults( $widget, $settings ) {
		$icon = function( $value ) {
			return [
				'value' => $value,
				'library' => 'fa-solid',
			];
		};

		$defaults = [
			'layout' => '2-1-2',
			'rows' => '1',
			'image_size' => 'large',
			'title_tag' => 'h3',
			'title_length' => 0,
			'excerpt_length' => 0,
			'excerpt_ending' => '...',
			'excerpt_on_hover' => '',
			'meta_position' => 'before',
			'show_author' => '',
			'author_icon' => $icon( 'fas fa-user' ),
			'show_date' => 'yes',
			'date_icon' => $icon( 'fas fa-calendar-alt' ),
			'show_comments' => '',
			'comments_icon' => $icon( 'fas fa-comments' ),
			'show_terms' => '',
			'terms_taxonomy' => 'category',
			'terms_count' => 1,
			'slides' => 1,
			'show_arrows' => 'yes',
			'autoplay' => '',
			'autoplay_speed' => 5000,
			'query_post_type' => 'post',
			'query_offset' => 0,
			'query_excludes' => [],
			'query_orderby' => 'date',
			'query_order' => 'DESC',
		];

		return array_merge( $defaults, is_array( $settings ) ? $settings : [] );
	}

	/**
	 * Query arguments for all mosaics.
	 *
	 * @return array
	 */
	public function get_query_args() {
		// Raw settings: the display settings drop query fields whose editor conditions are not met.
		$settings = self::with_defaults( $this->widget, $this->widget->get_settings() );
		$slides   = max( 1, min( 10, (int) $settings['slides'] ) );

		$settings['query_posts_per_page'] = Smart_Tiles::get_tiles_per_mosaic( $settings ) * $slides;
		$settings['paged']                = 1;

		$offset = isset( $settings['query_offset'] ) ? max( 0, (int) $settings['query_offset'] ) : 0;

		unset( $settings['query_offset'] );

		$args = Utils::get_query_args( $settings );

		$args['paged']         = 1;
		$args['no_found_rows'] = true;

		if ( $offset > 0 ) {
			$args['offset'] = $offset;
		}

		return apply_filters( 'jupiterx_core_raven_smart_tiles_query_args', $args, $this->settings );
	}

	/**
	 * Prints the widget.
	 */
	public function render() {
		$query = new \WP_Query( $this->get_query_args() );

		if ( ! $query->have_posts() ) {
			$this->render_editor_placeholder();
			return;
		}

		$per_mosaic = Smart_Tiles::get_tiles_per_mosaic( $this->settings );
		$mosaics    = array_chunk( $query->posts, $per_mosaic );

		// A short last mosaic would leave empty cells: slide only full mosaics.
		if ( count( $mosaics ) > 1 && count( end( $mosaics ) ) < $per_mosaic ) {
			array_pop( $mosaics );
		}

		$is_slider = count( $mosaics ) > 1;

		$this->widget->add_render_attribute( 'wrapper', 'class', 'raven-smart-tiles' );

		if ( ! empty( $this->settings['excerpt_on_hover'] ) ) {
			$this->widget->add_render_attribute( 'wrapper', 'class', 'raven-smart-tiles--excerpt-on-hover' );
		}

		if ( $is_slider ) {
			$this->widget->add_render_attribute( 'wrapper', [
				'class' => 'raven-smart-tiles--slider',
				'data-autoplay' => 'yes' === $this->settings['autoplay'] ? absint( $this->settings['autoplay_speed'] ) : 0,
			] );
		}

		?>
		<div <?php echo $this->widget->get_render_attribute_string( 'wrapper' ); ?>>
			<div class="raven-smart-tiles__viewport">
				<div class="raven-smart-tiles__track">
					<?php
					foreach ( $mosaics as $index => $posts ) {
						$this->render_mosaic( $posts, $index );
					}
					?>
				</div>
			</div>
			<?php
			if ( $is_slider && 'yes' === $this->settings['show_arrows'] ) {
				$this->render_arrows();
			}
			?>
		</div>
		<?php

		wp_reset_postdata();
	}

	/**
	 * Prints one mosaic (one slide).
	 *
	 * @param \WP_Post[] $posts Posts of this mosaic.
	 * @param int        $index Mosaic index.
	 */
	private function render_mosaic( $posts, $index ) {
		$layout = $this->settings['layout'];
		$main   = isset( Smart_Tiles::MAIN_TILE[ $layout ] ) ? Smart_Tiles::MAIN_TILE[ $layout ] : 0;

		$grid_classes = [
			'raven-smart-tiles__grid',
			'raven-smart-tiles__grid--' . $layout,
		];

		if ( in_array( $layout, [ '2-x', '3-x', '4-x' ], true ) ) {
			$grid_classes[] = 'raven-smart-tiles__grid--rows-' . max( 1, min( 3, (int) $this->settings['rows'] ) );
		}

		?>
		<div class="raven-smart-tiles__slide<?php echo 0 === $index ? ' raven-smart-tiles__slide--active' : ''; ?>" <?php echo 0 === $index ? '' : 'aria-hidden="true" inert'; ?>>
			<div class="<?php echo esc_attr( implode( ' ', $grid_classes ) ); ?>">
				<?php
				foreach ( $posts as $position => $post ) {
					$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
					setup_postdata( $post );

					$this->render_tile( $main === $position + 1 );
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Prints one tile for the current post.
	 *
	 * @param bool $is_main Whether this is the big tile of the layout.
	 */
	private function render_tile( $is_main ) {
		$title = get_the_title();
		?>
		<div class="raven-smart-tiles__item<?php echo $is_main ? ' raven-smart-tiles__item--main' : ''; ?>">
			<div class="raven-smart-tiles__box<?php echo has_post_thumbnail() ? '' : ' raven-smart-tiles__box--no-image'; ?>">
				<?php
				$this->render_image();
				$this->render_terms();
				?>
				<div class="raven-smart-tiles__content">
					<?php
					if ( 'after' !== $this->settings['meta_position'] ) {
						$this->render_meta();
					}

					$this->render_title( $title );

					if ( 'after' === $this->settings['meta_position'] ) {
						$this->render_meta();
					}

					$this->render_excerpt();
					?>
				</div>
				<a href="<?php the_permalink(); ?>" class="raven-smart-tiles__link" aria-label="<?php echo esc_attr( wp_strip_all_tags( $title ) ); ?>"></a>
			</div>
		</div>
		<?php
	}

	/**
	 * Prints the featured image as the tile background.
	 */
	private function render_image() {
		$thumbnail_id = get_post_thumbnail_id();

		if ( empty( $thumbnail_id ) ) {
			return;
		}

		$src = Group_Control_Image_Size::get_attachment_image_src( $thumbnail_id, 'image', $this->settings );

		if ( empty( $src ) ) {
			return;
		}

		printf(
			'<img class="raven-smart-tiles__image" src="%1$s" alt="%2$s" loading="lazy" decoding="async">',
			esc_url( $src ),
			esc_attr( get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) )
		);
	}

	/**
	 * Prints the title.
	 *
	 * @param string $title Post title.
	 */
	private function render_title( $title ) {
		$tag    = Elementor_Utils::validate_html_tag( $this->settings['title_tag'] );
		$length = absint( $this->settings['title_length'] );

		if ( $length > 0 ) {
			$title = wp_trim_words( $title, $length, '...' );
		}

		printf(
			'<%1$s class="raven-smart-tiles__title">%2$s</%1$s>',
			esc_attr( $tag ),
			wp_kses_post( $title )
		);
	}

	/**
	 * Prints the meta line (author, date, comments).
	 */
	private function render_meta() {
		$items = [];

		if ( 'yes' === $this->settings['show_author'] && '' !== get_the_author() ) {
			$items['author'] = esc_html( get_the_author() );
		}

		if ( 'yes' === $this->settings['show_date'] ) {
			$items['date'] = sprintf(
				'<time datetime="%1$s">%2$s</time>',
				esc_attr( get_the_date( 'c' ) ),
				esc_html( get_the_date() )
			);
		}

		if ( 'yes' === $this->settings['show_comments'] ) {
			$items['comments'] = esc_html( get_comments_number() );
		}

		if ( empty( $items ) ) {
			return;
		}

		echo '<div class="raven-smart-tiles__meta">';

		foreach ( $items as $type => $content ) {
			echo '<span class="raven-smart-tiles__meta-item raven-smart-tiles__meta-item--' . esc_attr( $type ) . '">';

			$this->render_meta_icon( $type . '_icon' );

			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			echo '</span>';
		}

		echo '</div>';
	}

	/**
	 * Prints a meta item icon.
	 *
	 * @param string $key Icon control key.
	 */
	private function render_meta_icon( $key ) {
		if ( empty( $this->settings[ $key ]['value'] ) ) {
			return;
		}

		echo '<span class="raven-smart-tiles__meta-icon">';
		Icons_Manager::render_icon( $this->settings[ $key ], [ 'aria-hidden' => 'true' ] );
		echo '</span>';
	}

	/**
	 * Prints the terms badge.
	 */
	private function render_terms() {
		if ( 'yes' !== $this->settings['show_terms'] ) {
			return;
		}

		$taxonomy = $this->settings['terms_taxonomy'];
		$terms    = taxonomy_exists( $taxonomy ) ? get_the_terms( get_the_ID(), $taxonomy ) : [];

		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return;
		}

		$terms = array_slice( $terms, 0, max( 1, absint( $this->settings['terms_count'] ) ) );

		echo '<div class="raven-smart-tiles__terms">';

		foreach ( $terms as $term ) {
			$link = get_term_link( $term );

			printf(
				'<a href="%1$s" class="raven-smart-tiles__term raven-smart-tiles__term--%2$s">%3$s</a>',
				esc_url( is_wp_error( $link ) ? '' : $link ),
				esc_attr( $term->term_id ),
				esc_html( $term->name )
			);
		}

		echo '</div>';
	}

	/**
	 * Prints the excerpt.
	 */
	private function render_excerpt() {
		$length = absint( $this->settings['excerpt_length'] );

		if ( 0 === $length ) {
			return;
		}

		$text = has_excerpt() ? get_the_excerpt() : get_the_content();
		$text = wp_trim_words( strip_shortcodes( wp_strip_all_tags( $text ) ), $length, $this->settings['excerpt_ending'] );

		if ( '' === $text ) {
			return;
		}

		echo '<div class="raven-smart-tiles__excerpt">' . esc_html( $text ) . '</div>';
	}

	/**
	 * Prints a notice in the editor when the query has no posts (nothing is printed on the front end).
	 */
	private function render_editor_placeholder() {
		$elementor = \Elementor\Plugin::$instance;

		if ( ! $elementor->editor->is_edit_mode() && ! $elementor->preview->is_preview_mode() ) {
			return;
		}

		printf(
			'<div class="raven-smart-tiles__placeholder">%s</div>',
			esc_html__( 'Smart Tiles: no posts match the query. This notice shows only in the editor.', 'jupiterx-core' )
		);
	}

	/**
	 * Prints the slider arrows.
	 */
	private function render_arrows() {
		$path = 'M14.6 5.4l1.7 1.7-4.95 4.95 4.95 4.95-1.7 1.65-6.6-6.6z';
		?>
		<div class="raven-smart-tiles__arrows">
			<button type="button" class="raven-smart-tiles__arrow raven-smart-tiles__arrow--prev" aria-label="<?php esc_attr_e( 'Previous', 'jupiterx-core' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo esc_attr( $path ); ?>" fill="currentColor"/></svg>
			</button>
			<button type="button" class="raven-smart-tiles__arrow raven-smart-tiles__arrow--next" aria-label="<?php esc_attr_e( 'Next', 'jupiterx-core' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo esc_attr( $path ); ?>" fill="currentColor"/></svg>
			</button>
		</div>
		<?php
	}
}
