<?php
/**
 * Integration tests for the almgr_get_allowed_html() allowlist.
 *
 * @package AssetLendingManager
 */

/**
 * Verifies that lazy-loaded images survive the sanitization of classic-theme templates.
 */
class ALMGR_Allowed_Html_Test extends WP_UnitTestCase {

	/**
	 * Lazy-load data attributes and the noscript fallback must be preserved.
	 *
	 * @return void
	 */
	public function test_lazy_loaded_image_markup_is_preserved() {
		$html = '<img src="https://example.org/placeholder.gif" data-lazy-type="image" data-src="https://example.org/a.jpg" data-srcset="https://example.org/a.jpg 450w" class="lazy" alt="" />'
			. '<noscript><img src="https://example.org/a.jpg" alt="" /></noscript>';

		$this->assertSame( $html, wp_kses( $html, almgr_get_allowed_html() ) );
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
}
