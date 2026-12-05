/**
 * Helpers for the eBay offer list.
 */

/**
 * The eBay item number of a listing URL ('' when none).
 *
 * @param {string} url Listing URL, e.g. https://www.ebay.de/itm/123456789012.
 * @return {string} Item number.
 */
export function itemId( url ) {
	const match = /ebay\.[a-z.]+\/itm\/(?:[^/?#]+\/)?(\d{9,15})/i.exec(
		String( url || '' )
	);
	return match ? match[ 1 ] : '';
}

/**
 * Items with a usable eBay URL.
 *
 * @param {Array} items Block items.
 * @return {Array} Valid items.
 */
export function validItems( items ) {
	return ( items || [] ).filter( ( item ) => '' !== itemId( item?.url ) );
}
