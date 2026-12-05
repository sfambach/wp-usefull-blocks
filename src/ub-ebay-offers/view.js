/**
 * Hides listings that ended since the page was cached.
 */

document
	.querySelectorAll( '.ub-ebay-offers[data-ub-ebay-status]' )
	.forEach( ( box ) => {
		const items = box.querySelectorAll( '[data-ub-ebay-id]' );
		const ids = Array.from( items, ( item ) => item.dataset.ubEbayId );

		if ( ! ids.length ) {
			return;
		}

		const url = new URL( box.dataset.ubEbayStatus, window.location.href );
		url.searchParams.set( 'ids', ids.join( ',' ) );

		window
			.fetch( url.toString(), { credentials: 'same-origin' } )
			.then( ( response ) => ( response.ok ? response.json() : {} ) )
			.then( ( statuses ) => {
				items.forEach( ( item ) => {
					if ( 'ended' === statuses[ item.dataset.ubEbayId ] ) {
						item.hidden = true;
					}
				} );

				if (
					! box.querySelector( '[data-ub-ebay-id]:not([hidden])' )
				) {
					box.hidden = true;
				}
			} )
			.catch( () => {} );
	} );
