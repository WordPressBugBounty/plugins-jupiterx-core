/* global acf */

/**
 * Jupiter X gallery and repeater fields for ACF free: add, remove and sort.
 *
 * @param {Function} $ jQuery.
 */
( function( $ ) {
	if ( ! window.acf ) {
		return;
	}

	const CLONE_KEY = 'jupiterx-clone',
		i18n = window.jupiterxAcfFieldTypes || {};

	// Gallery: pick images in the media library.
	$( document ).on( 'click', '.jupiterx-acf-gallery__add', function() {
		const $gallery = $( this ).closest( '.jupiterx-acf-gallery' ),
			$items = $gallery.find( '.jupiterx-acf-gallery__items' ),
			// The hidden input's name, not data-name: ACF renames only name/id/for attributes
			// when a repeater row is added, so data-name still holds "acfcloneindex" there.
			name = $gallery.children( 'input[type="hidden"]' ).first().attr( 'name' ) || $gallery.attr( 'data-name' ),
			max = parseInt( $gallery.data( 'max' ), 10 ) || 0,
			frame = wp.media( {
				title: i18n.selectImages || 'Select Images',
				multiple: 'add',
				library: { type: 'image' },
			} );

		frame.on( 'select', () => {
			frame.state().get( 'selection' ).each( ( attachment ) => {
				const data = attachment.toJSON(),
					thumb = data.sizes && data.sizes.thumbnail ? data.sizes.thumbnail.url : data.url;

				if ( ( max && $items.children().length >= max ) || $items.find( `input[value="${ data.id }"]` ).length ) {
					return;
				}

				const $item = $( '<li class="jupiterx-acf-gallery__item"><input type="hidden"><img alt=""><button type="button" class="jupiterx-acf-gallery__remove">&times;</button></li>' );

				$item.find( 'input' ).attr( 'name', name + '[]' ).val( data.id );
				$item.find( 'button' ).attr( 'aria-label', i18n.removeImage || 'Remove image' );
				$item.find( 'img' ).attr( 'src', thumb );
				$items.append( $item );
			} );

			$gallery.trigger( 'change' );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.jupiterx-acf-gallery__remove', function() {
		const $gallery = $( this ).closest( '.jupiterx-acf-gallery' );

		$( this ).closest( 'li' ).remove();
		$gallery.trigger( 'change' );
	} );

	// Repeater: the hidden clone row never submits; new rows are copies of it.
	const setup = ( $el ) => {
		$el.find( '.jupiterx-acf-gallery__items' ).sortable( {
			stop() {
				$( this ).closest( '.jupiterx-acf-gallery' ).trigger( 'change' );
			},
		} );

		$el.find( '.jupiterx-acf-repeater' ).addBack( '.jupiterx-acf-repeater' ).each( function() {
			const $repeater = $( this );

			acf.disable( $repeater.find( '> table > tbody > tr.acf-clone' ), CLONE_KEY );

			$repeater.find( '> table > tbody' ).sortable( {
				items: '> tr:not(.acf-clone)',
				handle: '.jupiterx-acf-repeater__handle',
				axis: 'y',
				stop() {
					$repeater.trigger( 'change' );
				},
			} );
		} );
	};

	acf.addAction( 'ready', () => setup( $( document.body ) ) );
	acf.addAction( 'append', setup );

	$( document ).on( 'click', '.jupiterx-acf-repeater__add', function() {
		const $repeater = $( this ).closest( '.jupiterx-acf-repeater' ),
			$clone = $repeater.find( '> table > tbody > tr.acf-clone' ),
			max = parseInt( $repeater.data( 'max' ), 10 ) || 0;

		if ( max && $repeater.find( '> table > tbody > tr:not(.acf-clone)' ).length >= max ) {
			return;
		}

		acf.duplicate( {
			target: $clone,
			search: 'acfcloneindex',
			replace: 'row-' + acf.uniqid(),
			append( $el, $el2 ) {
				$el2.removeClass( 'acf-clone' );
				acf.enable( $el2, CLONE_KEY );

				// Keep data-name in step with the renamed inputs.
				$el2.find( '.jupiterx-acf-gallery' ).each( function() {
					$( this ).attr( 'data-name', $( this ).children( 'input[type="hidden"]' ).first().attr( 'name' ) );
				} );
				$el.before( $el2 );
			},
		} );
	} );

	$( document ).on( 'click', '.jupiterx-acf-repeater__remove', function() {
		const $repeater = $( this ).closest( '.jupiterx-acf-repeater' ),
			min = parseInt( $repeater.data( 'min' ), 10 ) || 0;

		if ( min && $repeater.find( '> table > tbody > tr:not(.acf-clone)' ).length <= min ) {
			return;
		}

		$( this ).closest( 'tr' ).remove();
		$repeater.trigger( 'change' );
	} );
}( jQuery ) );
