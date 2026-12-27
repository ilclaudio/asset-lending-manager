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

	/**
	 * The formatting of the description must reach the asset detail page.
	 *
	 * @return void
	 */
	public function test_description_formatting_reaches_the_page() {
		self::factory()->post->create(
			array(
				'post_type'    => ALMGR_ASSET_CPT_SLUG,
				'post_status'  => 'publish',
				'post_name'    => 'formatted-asset',
				'post_content' => '<p>One<br>Two <em>three</em></p><h3>Heading</h3><ol><li>Item</li></ol><blockquote>Quote</blockquote><script>alert(1)</script>',
			)
		);

		$output = wp_kses( do_shortcode( '[almgr_asset_view slug="formatted-asset"]' ), almgr_get_allowed_html() );

		$this->assertMatchesRegularExpression( '#One<br ?/?>\s*Two#', $output );
		$this->assertStringContainsString( '<em>three</em>', $output );
		$this->assertMatchesRegularExpression( '#<h3[^>]*>Heading</h3>#', $output );
		$this->assertMatchesRegularExpression( '#<ol[^>]*>\s*<li>Item</li>#', $output );
		$this->assertMatchesRegularExpression( '#<blockquote[^>]*>.*Quote#s', $output );
		$this->assertStringNotContainsString( '<script', $output );
	}

	/**
	 * The featured image must keep its lazy-load URL in the asset detail and list pages.
	 *
	 * @dataProvider provide_asset_page_shortcodes
	 *
	 * @param string $shortcode Shortcode rendered by the page template.
	 * @return void
	 */
	public function test_lazy_loaded_featured_image_reaches_the_page( $shortcode ) {
		$asset_id      = self::factory()->post->create(
			array(
				'post_type'   => ALMGR_ASSET_CPT_SLUG,
				'post_status' => 'publish',
				'post_name'   => 'lazy-asset',
			)
		);
		$attachment_id = self::factory()->attachment->create_object(
			'lazy-asset.jpg',
			$asset_id,
			array( 'post_mime_type' => 'image/jpeg' )
		);
		wp_update_attachment_metadata(
			$attachment_id,
			array(
				'width'  => 450,
				'height' => 253,
				'file'   => 'lazy-asset.jpg',
			)
		);
		set_post_thumbnail( $asset_id, $attachment_id );

		// Simulate a lazy-load plugin that moves the real URL to data-src.
		add_filter(
			'post_thumbnail_html',
			static function ( $html ) {
				return preg_replace( '/ src="([^"]+)"/', ' src="https://example.org/placeholder.gif" data-src="$1"', $html );
			}
		);

		$tags = new WP_HTML_Tag_Processor( wp_kses( do_shortcode( $shortcode ), almgr_get_allowed_html() ) );

		$this->assertTrue(
			$tags->next_tag(
				array(
					'tag_name'   => 'img',
					'class_name' => 'wp-post-image',
				)
			)
		);
		$this->assertSame( 'https://example.org/placeholder.gif', $tags->get_attribute( 'src' ) );
		$this->assertSame( wp_get_attachment_url( $attachment_id ), $tags->get_attribute( 'data-src' ) );
	}

	/**
	 * Shortcodes used by the asset detail and list templates.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function provide_asset_page_shortcodes() {
		return array(
			'detail' => array( '[almgr_asset_view slug="lazy-asset"]' ),
			'list'   => array( '[almgr_asset_list]' ),
		);
	}
}
