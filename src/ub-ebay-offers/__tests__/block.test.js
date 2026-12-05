/**
 * Unit tests for the UB eBay Offers block.
 */

import metadata from '../block.json';
import { itemId, validItems } from '../items';

describe( 'ub-ebay-offers', () => {
	it( 'uses the ub- naming convention', () => {
		expect( metadata.name ).toBe( 'wp-usefull-blocks/ub-ebay-offers' );
		expect( metadata.render ).toBe( 'file:./render.php' );
		expect( metadata.attributes.items.type ).toBe( 'array' );
	} );

	it( 'reads the item number from listing URLs', () => {
		expect( itemId( 'https://www.ebay.de/itm/123456789012' ) ).toBe(
			'123456789012'
		);
		expect(
			itemId( 'https://www.ebay.de/itm/Atari-Platine/123456789012?x=1' )
		).toBe( '123456789012' );
		expect( itemId( 'https://example.com/itm/123456789012' ) ).toBe( '' );
		expect(
			validItems( [
				{ url: '' },
				{ url: 'https://ebay.de/itm/1234567890' },
			] )
		).toHaveLength( 1 );
	} );
} );
