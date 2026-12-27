<?php
/**
 * Integration tests for the sanitization of asset page markup.
 *
 * @package AssetLendingManager
 */

/**
 * Verifies that markup changed by lazy-load plugins survives the plugin sanitization.
 *
 * Assertions do not depend on attribute order or serialization, because
 * wp_kses() rewrites tags differently since WordPress 7.2.
 */
class ALMGR_Allowed_Html_Test extends WP_UnitTestCase {

	/**
	 * Lazy-load data attributes on images must be preserved.
	 *
	 * @return void
	 */
	public function test_lazy_loaded_image_attributes_are_preserved() {
		$html = '<img src="https://example.org/placeholder.gif" data-lazy-type="image" data-src="https://example.org/a.jpg" data-srcset="https://example.org/a.jpg 450w" class="lazy" alt="" />';

		$tags = new WP_HTML_Tag_Processor( wp_kses( $html, almgr_get_allowed_html() ) );

		$this->assertTrue( $tags->next_tag( 'img' ) );
		$this->assertSame( 'https://example.org/placeholder.gif', $tags->get_attribute( 'src' ) );
		$this->assertSame( 'image', $tags->get_attribute( 'data-lazy-type' ) );
		$this->assertSame( 'https://example.org/a.jpg', $tags->get_attribute( 'data-src' ) );
		$this->assertSame( 'https://example.org/a.jpg 450w', $tags->get_attribute( 'data-srcset' ) );
	}

	/**
	 * Event handlers on images must still be removed.
	 *
	 * @return void
	 */
	public function test_image_event_handlers_are_removed() {
		$html = '<img src="https://example.org/a.jpg" onerror="alert(1)" alt="" />';

		$this->assertStringNotContainsString( 'onerror', wp_kses( $html, almgr_get_allowed_html() ) );
	}

	/**
	 * A noscript fallback after an image must not cut the rest of the description.
	 *
	 * @return void
	 */
	public function test_description_is_complete_after_noscript_fallback() {
		$asset_id = self::factory()->post->create(
			array(
				'post_type'    => ALMGR_ASSET_CPT_SLUG,
				'post_status'  => 'publish',
				'post_name'    => 'noscript-asset',
				'post_content' => '<p>Text before.</p><img src="https://example.org/a.jpg" alt="" /><p>Text after.</p>',
			)
		);
		$this->assertIsInt( $asset_id );

		// Simulate a lazy-load plugin that appends a noscript fallback to each image.
		add_filter(
			'the_content',
			static function ( $content ) {
				return preg_replace( '/<img[^>]*>/', '$0<noscript>$0</noscript>', $content );
			},
			100
		);

		$output = wp_kses( do_shortcode( '[almgr_asset_view slug="noscript-asset"]' ), almgr_get_allowed_html() );

		$this->assertStringContainsString( 'Text before.', $output );
		$this->assertStringContainsString( 'Text after.', $output );
		$this->assertStringNotContainsString( '<noscript', $output );
		$this->assertSame( 1, substr_count( $output, 'https://example.org/a.jpg' ) );
	}
}
