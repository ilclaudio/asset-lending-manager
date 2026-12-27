<?php
/**
 * Integration tests for the plain text content of outgoing emails.
 *
 * @package AssetLendingManager
 */

require_once __DIR__ . '/support/class-almgr-loan-integration-test-case.php';

/**
 * Verifies that emails do not contain HTML entities.
 */
class ALMGR_Email_Plain_Text_Integration_Test extends ALMGR_Loan_Integration_Test_Case {

	const EXPECTED_TITLE = "l\u{2019}Astronomia n62 \u{2013} Tubo & filtro";

	/**
	 * Asset used by the tests.
	 *
	 * @var int
	 */
	private $asset_id;

	/**
	 * Create the asset and reset the captured emails.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		update_option( 'blogname', "L'Associazione" );
		$this->asset_id = $this->create_asset( array( 'post_title' => "l'Astronomia n62 - Tubo & filtro" ) );
		reset_phpmailer_instance();
	}

	/**
	 * Force the next loan test class to boot again.
	 *
	 * WordPress deletes terms and other data after each class, while the shared
	 * test case prepares them only when the settings manager is not set.
	 *
	 * @return void
	 */
	public static function tearDownAfterClass(): void {
		self::$settings_manager = null;

		parent::tearDownAfterClass();
	}

	/**
	 * Loan notifications must contain the readable title and site name.
	 *
	 * @return void
	 */
	public function test_loan_request_notification_is_plain_text(): void {
		self::$settings_manager->set( 'notifications.enabled', true );
		$requester_id = $this->create_user_with_role( ALMGR_MEMBER_ROLE );

		$manager = new ALMGR_Notification_Manager( self::$settings_manager, self::$role_manager );
		$manager->send_loan_request_submitted_notification( $requester_id, 0, $this->asset_id, 'Message' );

		$this->assert_first_email_is_plain_text();
	}

	/**
	 * Contact messages must contain the readable title and site name.
	 *
	 * @return void
	 */
	public function test_contact_message_is_plain_text(): void {
		wp_set_current_user( $this->create_user_with_role( ALMGR_MEMBER_ROLE ) );
		$_POST    = array(
			'asset_id' => $this->asset_id,
			'message'  => 'Message',
			'nonce'    => wp_create_nonce( 'almgr_contact_nonce' ),
		);
		$_REQUEST = $_POST;

		$manager = new ALMGR_Contact_Manager( self::$settings_manager, self::$role_manager );
		ob_start();
		try {
			$manager->handle_send_contact_message();
		} catch ( ALMGR_Test_WP_Die_Exception $exception ) {
			unset( $exception );
		} finally {
			ob_end_clean();
		}

		$this->assert_first_email_is_plain_text();
	}

	/**
	 * Check title and sender name of the first captured email.
	 *
	 * @return void
	 */
	private function assert_first_email_is_plain_text(): void {
		$mailer = tests_retrieve_phpmailer_instance();

		$this->assertNotEmpty( $mailer->mock_sent, 'An email should be sent.' );
		$this->assertStringContainsString( self::EXPECTED_TITLE, $mailer->Subject );
		$this->assertStringContainsString( self::EXPECTED_TITLE, $mailer->Body );
		$this->assertSame( "L'Associazione", $mailer->FromName );
	}
}
