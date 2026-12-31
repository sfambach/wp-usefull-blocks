/**
 * Front-end interactivity for the UB Gallery block.
 */

import { getContext, store } from '@wordpress/interactivity';

/**
 * Sync derived focus fields from the selected gallery image.
 *
 * @param {Object} context Interactivity context.
 */
function syncFocusFromSelection( context ) {
	const images = context.images || [];
	const index = Number( context.selectedIndex ) || 0;
	const image = images[ index ] || images[ 0 ] || {};

	context.focusUrl = image.url || '';
	context.focusSrcset = image.srcset || '';
	context.focusSizes = image.sizes || '';
	context.focusAlt = image.alt || '';
	context.focusFullUrl = image.fullUrl || image.url || '';
	context.focusCaption = image.caption || '';
	context.hasFocusCaption = Boolean( image.caption );
	context.focusLine = [ image.caption, image.credit ]
		.map( ( part ) => ( part || '' ).trim() )
		.filter( Boolean )
		.join( ' · ' );
	context.hasFocusLine = Boolean( context.focusLine );

	if ( 'attachment' === context.linkTo ) {
		context.focusHref =
			image.attachmentUrl || image.fullUrl || image.url || '';
	} else {
		context.focusHref = image.fullUrl || image.url || '';
	}
}

/**
 * Move the focus by one image, wrapping around at either end.
 *
 * @param {Object} context Interactivity context.
 * @param {number} by      -1 for the previous image, 1 for the next.
 */
function step( context, by ) {
	const count = ( context.images || [] ).length;

	if ( count < 2 ) {
		return;
	}

	context.selectedIndex =
		( ( ( ( Number( context.selectedIndex ) || 0 ) + by ) % count ) +
			count ) %
		count;
	syncFocusFromSelection( context );
}

store( 'wp-usefull-blocks/ub-gallery', {
	state: {
		get isThumbSelected() {
			const context = getContext();
			return (
				Number( context.selectedIndex ) === Number( context.thumbIndex )
			);
		},
	},
	actions: {
		selectImage() {
			const context = getContext();
			const thumbIndex = Number( context.thumbIndex );

			if ( Number.isNaN( thumbIndex ) ) {
				return;
			}

			context.selectedIndex = thumbIndex;
			syncFocusFromSelection( context );
		},
		showPrevious() {
			step( getContext(), -1 );
		},
		showNext() {
			step( getContext(), 1 );
		},
		openLightbox() {
			const context = getContext();

			if ( 'lightbox' !== context.linkTo ) {
				return;
			}

			context.lightboxOpen = true;
		},
		closeLightbox() {
			getContext().lightboxOpen = false;
		},
		stopPropagation( event ) {
			event.stopPropagation();
		},
		handleKeydown( event ) {
			if ( 'Escape' !== event.key ) {
				return;
			}

			const context = getContext();

			if ( context.lightboxOpen ) {
				context.lightboxOpen = false;
			}
		},
	},
} );
