<?php
/**
 * Configuration data of the plugin.
 *
 * @package AssetLendingManager
 */

defined( 'ABSPATH' ) || exit;

// Define constants.
define( 'ALMGR_VERSION', '0.3.5' );
define( 'ALMGR_PLUGIN_FILE', __FILE__ );
define( 'ALMGR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ALMGR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ALMGR_TEXT_DOMAIN', 'asset-lending-manager' );

// Main menu settings.
define( 'ALMGR_SLUG_MAIN_MENU', 'almgr' );

// Permissions.
define( 'ALMGR_VIEW_ASSETS', 'almgr_view_assets' );
define( 'ALMGR_VIEW_ASSET', 'almgr_view_asset' );
define( 'ALMGR_EDIT_ASSET', 'almgr_edit_asset' );

// Asset CPT.
define( 'ALMGR_ASSET_CPT_SLUG', 'almgr_asset' );
define( 'ALMGR_MAIN_MENU_ICON', 'dashicons-hammer' );
define( 'ALMGR_ASSET_ICON', 'dashicons-hammer' );

// Asset structures.
define( 'ALMGR_ASSET_KIT_SLUG', 'kit' );
define( 'ALMGR_ASSET_COMPONENT_SLUG', 'component' );

// Taxonomies.
define( 'ALMGR_ASSET_STRUCTURE_TAXONOMY_SLUG', 'almgr_structure' );
define( 'ALMGR_ASSET_TYPE_TAXONOMY_SLUG', 'almgr_type' );
define( 'ALMGR_ASSET_STATE_TAXONOMY_SLUG', 'almgr_state' );
define( 'ALMGR_ASSET_LEVEL_TAXONOMY_SLUG', 'almgr_level' );
define(
	'ALMGR_CUSTOM_TAXONOMIES',
	array(
		ALMGR_ASSET_STRUCTURE_TAXONOMY_SLUG,
		ALMGR_ASSET_TYPE_TAXONOMY_SLUG,
		ALMGR_ASSET_STATE_TAXONOMY_SLUG,
		ALMGR_ASSET_LEVEL_TAXONOMY_SLUG,
	)
);

// Roles and permissions.
if ( ! defined( 'ALMGR_MEMBER_ROLE' ) ) {
	define( 'ALMGR_MEMBER_ROLE', 'almgr_member' );
}
if ( ! defined( 'ALMGR_OPERATOR_ROLE' ) ) {
	define( 'ALMGR_OPERATOR_ROLE', 'almgr_operator' );
}

// Autocomplete.
if ( ! defined( 'ALMGR_AUTOCOMPLETE_MAX_RESULTS' ) ) {
	define( 'ALMGR_AUTOCOMPLETE_MAX_RESULTS', 5 );
}
if ( ! defined( 'ALMGR_AUTOCOMPLETE_DESC_LENGTH' ) ) {
	define( 'ALMGR_AUTOCOMPLETE_DESC_LENGTH', 20 );
}

// Asset list.
if ( ! defined( 'ALMGR_ASSET_LIST_PER_PAGE' ) ) {
	define( 'ALMGR_ASSET_LIST_PER_PAGE', 12 );
}

// QR print label.
define( 'ALMGR_QR_LABEL_TITLE_MAX_LENGTH', 30 );

// Asset identifier code.
// ALMGR_ASSET_CODE_PREFIX is the alphanumeric prefix used to build the human-readable asset code
// displayed in the frontend detail view (e.g. "ALMGR-00000045").
// ALMGR_ASSET_CODE_FORMAT is the sprintf format: %s = prefix, %08d = ID zero-padded to 8 digits.
if ( ! defined( 'ALMGR_ASSET_CODE_PREFIX' ) ) {
	define( 'ALMGR_ASSET_CODE_PREFIX', 'ALMGR' );
}
define( 'ALMGR_ASSET_CODE_FORMAT', '%s-%08d' );

// Email notifications — sender configuration.
// Set ALMGR_EMAIL_FROM_ADDRESS to a non-empty string to override the site admin email.
// Set ALMGR_EMAIL_SYSTEM_ADDRESS to receive operator-level copies on loan request submission.
define( 'ALMGR_EMAIL_FROM_NAME', '' ); // Falls back to get_bloginfo('name') if empty.
define( 'ALMGR_EMAIL_FROM_ADDRESS', '' ); // Falls back to get_bloginfo('admin_email') if empty.
define( 'ALMGR_EMAIL_SYSTEM_ADDRESS', '' ); // Operator notification address; disabled if empty.

// Email notifications — templates.
// Runtime placeholders are replaced before sending the email.
/**
 * Return the default email templates used by ALMGR notifications.
 *
 * @return array<string, array<string, string>>
 */
function almgr_get_email_templates() {
	return array(
		'subject' => array(
			'request_to_requester'        => __( '[ALM] Loan request submitted: {ASSET_TITLE}', 'asset-lending-manager' ),
			'request_to_owner'            => __( '[ALM] New loan request received: {ASSET_TITLE}', 'asset-lending-manager' ),
			'approved'                    => __( '[ALM] Loan request approved: {ASSET_TITLE}', 'asset-lending-manager' ),
			'rejected'                    => __( '[ALM] Loan request rejected: {ASSET_TITLE}', 'asset-lending-manager' ),
			'canceled'                    => __( '[ALM] Loan request canceled: {ASSET_TITLE}', 'asset-lending-manager' ),
			'direct_assign'               => __( '[ALM] Asset assigned to you: {ASSET_TITLE}', 'asset-lending-manager' ),
			'direct_assign_to_prev_owner' => __( '[ALM] Asset reassigned: {ASSET_TITLE}', 'asset-lending-manager' ),
			'force_return'                => __( '[ALM] Asset returned: {ASSET_TITLE}', 'asset-lending-manager' ),
			'contact_message'             => __( '[ALM] Message from {SENDER_NAME} about {ASSET_TITLE}', 'asset-lending-manager' ),
		),
		'body'    => array(
			'request_to_requester'        => __(
				"Hello {REQUESTER_NAME},\n\nYour loan request for \"{ASSET_TITLE}\" has been submitted and is pending approval.\n\nView asset: {ASSET_URL}\n\n-- ALM",
				'asset-lending-manager'
			),
			'request_to_owner'            => __(
				"Hello,\n\n{REQUESTER_NAME} has requested to borrow \"{ASSET_TITLE}\".\n\nMessage: {REQUEST_MESSAGE}\n\nView asset: {ASSET_URL}\n\n-- ALM",
				'asset-lending-manager'
			),
			'approved'                    => __(
				"Hello {REQUESTER_NAME},\n\nYour loan request for \"{ASSET_TITLE}\" has been approved.\n\nView asset: {ASSET_URL}\n\n-- ALM",
				'asset-lending-manager'
			),
			'rejected'                    => __(
				"Hello {REQUESTER_NAME},\n\nYour loan request for \"{ASSET_TITLE}\" has been rejected.\n\nReason: {REJECTION_MESSAGE}\n\nView asset: {ASSET_URL}\n\n-- ALM",
				'asset-lending-manager'
			),
			'canceled'                    => __(
				"Hello {REQUESTER_NAME},\n\nYour loan request for \"{ASSET_TITLE}\" has been automatically canceled because the asset was assigned to another user.\n\nView asset: {ASSET_URL}\n\n-- ALM",
				'asset-lending-manager'
			),
			'direct_assign'               => __(
				"Hello {ASSIGNEE_NAME},\n\nThe asset \"{ASSET_TITLE}\" has been assigned to you by {ACTOR_NAME}.\n\nReason: {REASON}\n\nView asset: {ASSET_URL}\n\n-- ALM",
				'asset-lending-manager'
			),
			'direct_assign_to_prev_owner' => __(
				"Hello {PREV_OWNER_NAME},\n\nThe asset \"{ASSET_TITLE}\" has been reassigned to {ASSIGNEE_NAME} by {ACTOR_NAME}.\n\nReason: {REASON}\n\nView asset: {ASSET_URL}\n\n-- ALM",
				'asset-lending-manager'
			),
			'force_return'                => __(
				"Hello {BORROWER_NAME},\n\nThe loan for \"{ASSET_TITLE}\" has been closed by the operator {ACTOR_NAME}.\n\nNotes: {NOTES}\n\nView asset: {ASSET_URL}\n\n-- ALM",
				'asset-lending-manager'
			),
			'contact_message'             => __(
				"{SENDER_NAME} sent you a message about the asset \"{ASSET_TITLE}\":\n\n{MESSAGE}\n\nView the asset: {ASSET_URL}",
				'asset-lending-manager'
			),
		),
	);
}

/**
 * Return the translatable labels for loan request statuses.
 *
 * Returns an array keyed by status slug with the corresponding translated label.
 * Defined as a function (not a constant) so that __() is called at render time,
 * after the plugin text domain has been loaded.
 *
 * @return array<string, string>
 */
function almgr_get_loan_status_labels() {
	return array(
		'pending'        => __( 'Pending', 'asset-lending-manager' ),
		'approved'       => __( 'Approved', 'asset-lending-manager' ),
		'rejected'       => __( 'Rejected', 'asset-lending-manager' ),
		'canceled'       => __( 'Canceled', 'asset-lending-manager' ),
		'direct_assign'  => __( 'Direct assignment', 'asset-lending-manager' ),
		'to_maintenance' => __( 'Set to maintenance', 'asset-lending-manager' ),
		'to_retired'     => __( 'Set to retired', 'asset-lending-manager' ),
		'to_available'   => __( 'Restored to available', 'asset-lending-manager' ),
	);
}

/**
 * Return the wp_kses() allowlist for plugin shortcode output.
 *
 * Covers all HTML tags and attributes produced by [almgr_asset_list] and
 * [almgr_asset_view]: forms, filter controls, tables, semantic elements,
 * data-* attributes used by frontend JS, and img tags from thumbnails.
 *
 * Starts from the tags WordPress allows in post content, so asset descriptions
 * keep their formatting, and adds what the plugin templates need.
 *
 * @return array<string, array<string, bool>>
 */
function almgr_get_allowed_html() {
	$plugin_html = array(
		// Semantic wrappers.
		'article'  => array(
			'class'         => true,
			'data-asset-id' => true,
		),
		'section'  => array(
			'class'      => true,
			'aria-label' => true,
		),
		'aside'    => array(
			'class'      => true,
			'aria-label' => true,
		),
		'header'   => array( 'class' => true ),
		// Headings.
		'h1'       => array( 'class' => true ),
		'h2'       => array( 'class' => true ),
		// Navigation and lists.
		'nav'      => array(
			'class'      => true,
			'aria-label' => true,
		),
		'ul'       => array( 'class' => true ),
		'li'       => array( 'class' => true ),
		// Description list.
		'dl'       => array( 'class' => true ),
		'dt'       => array( 'class' => true ),
		'dd'       => array( 'class' => true ),
		// Tables.
		'table'    => array( 'class' => true ),
		'caption'  => array( 'class' => true ),
		'thead'    => array( 'role' => true ),
		'tbody'    => array( 'role' => true ),
		'tr'       => array(
			'class'           => true,
			'role'            => true,
			'data-request-id' => true,
		),
		'th'       => array(
			'scope' => true,
			'role'  => true,
			'class' => true,
		),
		'td'       => array(
			'class'      => true,
			'role'       => true,
			'data-label' => true,
		),
		// Generic containers.
		'div'      => array(
			'id'              => true,
			'class'           => true,
			'role'            => true,
			'aria-live'       => true,
			'aria-label'      => true,
			'data-scan-url'   => true,
			'data-asset-code' => true,
			'style'           => true,
		),
		'span'     => array(
			'class'       => true,
			'role'        => true,
			'aria-hidden' => true,
			'aria-level'  => true,
		),
		'p'        => array( 'class' => true ),
		'strong'   => array(),
		// Links and media.
		'a'        => array(
			'href'   => true,
			'class'  => true,
			'target' => true,
			'rel'    => true,
		),
		'img'      => array(
			'src'           => true,
			'alt'           => true,
			'class'         => true,
			'width'         => true,
			'height'        => true,
			'loading'       => true,
			'decoding'      => true,
			'fetchpriority' => true,
			'srcset'        => true,
			'sizes'         => true,
			// Lazy-load plugins move the real URL to data-src/data-srcset or similar.
			'data-*'        => true,
		),
		// Fallback image added by lazy-load plugins: without the wrapper it would show twice.
		'noscript' => array(),
		// Collapsible sections.
		'details'  => array(
			'id'    => true,
			'class' => true,
			'open'  => true,
		),
		'summary'  => array( 'class' => true ),
		// Forms.
		'form'     => array(
			'id'     => true,
			'class'  => true,
			'method' => true,
		),
		'label'    => array(
			'for'   => true,
			'class' => true,
		),
		'input'    => array(
			'type'              => true,
			'id'                => true,
			'name'              => true,
			'value'             => true,
			'placeholder'       => true,
			'autocomplete'      => true,
			'class'             => true,
			'aria-label'        => true,
			'aria-autocomplete' => true,
			'aria-expanded'     => true,
			'aria-controls'     => true,
			'aria-describedby'  => true,
			'aria-required'     => true,
			'maxlength'         => true,
			'required'          => true,
			'checked'           => true,
			'style'             => true,
		),
		'select'   => array(
			'id'       => true,
			'name'     => true,
			'class'    => true,
			'form'     => true,
			'onchange' => true,
		),
		'option'   => array(
			'value'    => true,
			'selected' => true,
		),
		'textarea' => array(
			'id'               => true,
			'name'             => true,
			'rows'             => true,
			'maxlength'        => true,
			'placeholder'      => true,
			'class'            => true,
			'aria-describedby' => true,
			'aria-required'    => true,
			'required'         => true,
		),
		'button'   => array(
			'type'              => true,
			'class'             => true,
			'aria-label'        => true,
			'data-action'       => true,
			'data-request-id'   => true,
			'data-asset-id'     => true,
			'data-target-state' => true,
			'data-scan-dest'    => true,
			'style'             => true,
		),
	);

	$allowed_html = wp_kses_allowed_html( 'post' );
	foreach ( $plugin_html as $tag => $attributes ) {
		$allowed_html[ $tag ] = array_merge( $allowed_html[ $tag ] ?? array(), $attributes );
	}

	return $allowed_html;
}
