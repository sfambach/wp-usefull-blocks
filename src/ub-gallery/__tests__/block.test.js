/**
 * Unit tests for the UB Gallery block.
 */

import fs from 'fs';
import path from 'path';
import metadata from '../block.json';

describe( 'ub-gallery block metadata', () => {
	it( 'uses the ub- naming convention and media category', () => {
		expect( metadata.name ).toBe( 'wp-usefull-blocks/ub-gallery' );
		expect( metadata.textdomain ).toBe( 'wp-usefull-blocks' );
		expect( metadata.category ).toBe( 'media' );
		expect( metadata.apiVersion ).toBe( 3 );
	} );

	it( 'declares core-gallery-aligned settings attributes', () => {
		expect( metadata.render ).toBe( 'file:./render.php' );
		expect( metadata.viewScriptModule ).toBe( 'file:./view.js' );
		expect( metadata.supports.interactivity ).toBe( true );
		expect( metadata.attributes.images.type ).toBe( 'array' );
		expect( metadata.attributes.linkTo.default ).toBe( 'lightbox' );
		expect( metadata.attributes.sizeSlug.default ).toBe( 'large' );
		expect( metadata.attributes.imageCrop.default ).toBe( true );
		expect( metadata.attributes.randomOrder.default ).toBe( false );
		expect( metadata.supports.spacing ).toBeTruthy();
		expect( metadata.supports.anchor ).toBe( true );
	} );

	it( 'keeps old galleries as they were: arrows, "Open image" and caption line only when set', () => {
		expect( metadata.attributes.showOpenButton.default ).toBeUndefined();
		expect( metadata.attributes.showArrows.default ).toBeUndefined();
		expect( metadata.attributes.showFocusCaption.default ).toBe( false );
	} );

	it( 'offers the shared gallery to other plugins through a filter', () => {
		const helpers = fs.readFileSync(
			path.join( __dirname, '../../../includes/ub-gallery.php' ),
			'utf8'
		);

		expect( helpers ).toContain(
			"add_filter( 'wp_usefull_blocks_gallery_html'"
		);
	} );

	it( 'raises the block version with the side layout of 0.16.3 (asset ?ver= for caches)', () => {
		expect( metadata.version ).not.toBe( '0.3.0' );
	} );

	it( 'registers as a dynamic block (save returns null)', () => {
		const indexSource = fs.readFileSync(
			path.join( __dirname, '../index.js' ),
			'utf8'
		);

		expect( indexSource ).toContain( 'save: () => null' );
	} );
} );
