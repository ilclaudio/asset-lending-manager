const { test, expect } = require( '@playwright/test' );

test.describe( 'Asset search autocomplete', () => {
	test( 'clicking anywhere on a result opens the asset', async ( { page } ) => {
		// Use a word from a real asset title, so no data is hardcoded.
		await page.goto( '/asset/', { waitUntil: 'domcontentloaded' } );

		const titles = await page
			.locator( '.almgr-asset-list .almgr-asset-title' )
			.allTextContents();
		const searchTerm = titles.join( ' ' ).match( /[a-z]{4,}/i )?.[ 0 ];

		expect( searchTerm ).toBeTruthy();

		await page.locator( '#almgr-search-input' ).fill( searchTerm );

		const firstResult = page
			.locator( '#almgr_asset_autocomplete_dropdown .almgr-autocomplete-item' )
			.first();
		await expect( firstResult ).toBeVisible( { timeout: 15 * 1000 } );

		// Click the structure/type line: only the title used to be a link.
		await firstResult.locator( '.almgr-autocomplete-meta' ).click();

		await expect( page.locator( 'article.almgr-asset-view' ) ).toBeVisible( { timeout: 15 * 1000 } );
		await expect( page.locator( 'body' ) ).not.toContainText( 'There has been a critical error on this website.' );
	} );
} );
