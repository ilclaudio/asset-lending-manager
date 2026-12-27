<?php
/**
 * Integration tests for the asset autocomplete endpoint.
 *
 * @package AssetLendingManager
 */

/**
 * Verifies the payload consumed by the autocomplete widget.
 */
class ALMGR_Autocomplete_Integration_Test extends WP_UnitTestCase {

	/**
	 * Suggestions must be plain text: the widget escapes them before rendering.
	 *
	 * @return void
	 */
	public function test_suggestions_do_not_contain_html_entities() {
		self::factory()->post->create(
			array(
				'post_type'    => ALMGR_ASSET_CPT_SLUG,
				'post_status'  => 'publish',
				'post_title'   => "l'Astronomia n62 - Gennaio",
				'post_content' => '<p>Tubo &amp; filtro</p>',
			)
		);

		$request = new WP_REST_Request( 'POST', '/almgr/v1/assets/autocomplete' );
		$request->set_param( 'term', 'Astronomia' );
		$data = rest_get_server()->dispatch( $request )->get_data();

		$this->assertCount( 1, $data );
		$this->assertSame( "l\u{2019}Astronomia n62 \u{2013} Gennaio", $data[0]['title'] );
		$this->assertSame( 'Tubo & filtro', $data[0]['description'] );
	}
}
