<?php
/**
 * Autocomplete manager for ALMGR assets.
 *
 * Handles REST API endpoint for frontend autocomplete search.
 *
 * @package AssetLendingManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The class that registers and manages the Autcomplete feature.
 */
class ALMGR_Autocomplete_Manager {

	/**
	 * Settings manager instance.
	 *
	 * @var ALMGR_Settings_Manager
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param ALMGR_Settings_Manager $settings Plugin settings instance.
	 */
	public function __construct( ALMGR_Settings_Manager $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		// Register the REST route.
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		// Enqueue scripts and styles.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue autocomplete scripts.
	 *
	 * Loads assets only on ALMGR pages (archive, single, or shortcode pages)
	 * to avoid unnecessary JS/CSS on unrelated frontend pages.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->is_almgr_page() ) {
			return;
		}
		if ( ! $this->can_current_user_access_assets_autocomplete() ) {
			return;
		}

			wp_enqueue_script(
				'almgr-asset-autocomplete',
				ALMGR_PLUGIN_URL . 'assets/js/almgr-asset-autocomplete.js',
				array(),
				ALMGR_VERSION,
				true
			);
			wp_enqueue_style(
				'almgr-asset-autocomplete',
				ALMGR_PLUGIN_URL . 'assets/css/almgr-asset-autocomplete.css',
				array(),
				ALMGR_VERSION
			);
		wp_localize_script(
			'almgr-asset-autocomplete',
			'almgrAutocomplete',
			array(
				'restUrl'   => esc_url( rest_url( 'almgr/v1/assets/autocomplete' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'minChars'  => (int) $this->settings->get( 'autocomplete.min_chars', 3 ),
				'widgets'   => $this->get_asset_autocomplete_widgets(),
			)
		);
	}

	/**
	 * Register REST API routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'almgr/v1',
			'/assets/autocomplete',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_autocomplete' ),
				'permission_callback' => array( $this, 'can_access_assets_autocomplete_endpoint' ),
				'args'                => array(
					'term' => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => array( $this, 'validate_autocomplete_term' ),
					),
				),
			)
		);

		register_rest_route(
			'almgr/v1',
			'/users/autocomplete',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_users_autocomplete' ),
				'permission_callback' => function () {
					return is_user_logged_in() && current_user_can( ALMGR_EDIT_ASSET );
				},
				'args'                => array(
					'term' => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => array( $this, 'validate_autocomplete_term' ),
					),
				),
			)
		);
	}

	/**
	 * Validates autocomplete search term against configured minimum length.
	 *
	 * @param mixed $param Term parameter received by REST API.
	 * @return bool
	 */
	public function validate_autocomplete_term( $param ) {
		if ( ! is_string( $param ) ) {
			return false;
		}

		$term      = trim( $param );
		$min_chars = (int) $this->settings->get( 'autocomplete.min_chars', 3 );

		return strlen( $term ) >= $min_chars;
	}

	/**
	 * Checks whether unauthenticated access is allowed for the assets autocomplete endpoint.
	 *
	 * @return bool
	 */
	private function is_public_assets_endpoint_enabled() {
		return (bool) $this->settings->get( 'autocomplete.public_assets_endpoint_enabled', true );
	}

	/**
	 * Checks whether the current user can access the assets autocomplete endpoint.
	 *
	 * @return bool
	 */
	private function can_current_user_access_assets_autocomplete() {
		if ( $this->is_public_assets_endpoint_enabled() ) {
			return true;
		}

		return is_user_logged_in() && current_user_can( ALMGR_VIEW_ASSETS );
	}

	/**
	 * REST permission callback for assets autocomplete endpoint.
	 *
	 * @return true|WP_Error
	 */
	public function can_access_assets_autocomplete_endpoint() {
		if ( $this->can_current_user_access_assets_autocomplete() ) {
			return true;
		}

		return new WP_Error(
			'almgr_assets_autocomplete_forbidden',
			__( 'You do not have permission to access asset autocomplete.', 'asset-lending-manager' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Check whether the current page is an ALMGR page.
	 *
	 * Returns true for asset archive, single asset, and pages containing
	 * the almgr_asset_list or almgr_asset_view shortcodes.
	 *
	 * @return bool
	 */
	private function is_almgr_page() {
		if ( is_post_type_archive( ALMGR_ASSET_CPT_SLUG ) || is_singular( ALMGR_ASSET_CPT_SLUG ) ) {
			return true;
		}

		global $post;
		if ( $post && ( has_shortcode( $post->post_content, 'almgr_asset_list' ) || has_shortcode( $post->post_content, 'almgr_asset_view' ) || has_shortcode( $post->post_content, 'almgr_asset_history' ) ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Get asset autocomplete widget configurations for the current page.
	 *
	 * @return array<int, array<string, string|int>>
	 */
	private function get_asset_autocomplete_widgets() {
		$widgets = array(
			array(
				'mode'       => 'navigate',
				'inputId'    => 'almgr-search-input',
				'dropdownId' => 'almgr_asset_autocomplete_dropdown',
			),
		);

		if ( ! $this->is_asset_history_page() ) {
			return $widgets;
		}

		$selected_asset_id = 0;
		$selected_title    = '';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only frontend filter used to prefill the autocomplete widget.
		if ( isset( $_GET['almgr_asset_id'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only frontend filter used to prefill the autocomplete widget.
			$selected_asset_id = absint( wp_unslash( $_GET['almgr_asset_id'] ) );
		}

		if ( $selected_asset_id > 0 ) {
			$selected_post = get_post( $selected_asset_id );
			if ( $selected_post instanceof WP_Post && ALMGR_ASSET_CPT_SLUG === $selected_post->post_type ) {
				$selected_title = ALMGR_Asset_Manager::get_plain_title( $selected_post );
			} else {
				$selected_asset_id = 0;
			}
		}

		$widgets[] = array(
			'mode'          => 'select',
			'inputId'       => 'almgr-history-asset-input',
			'hiddenId'      => 'almgr-history-asset-id',
			'dropdownId'    => 'almgr_history_asset_autocomplete_dropdown',
			'selectedId'    => $selected_asset_id,
			'selectedTitle' => $selected_title,
		);

		return $widgets;
	}

	/**
	 * Check whether the current page contains the asset history shortcode.
	 *
	 * @return bool
	 */
	private function is_asset_history_page() {
		global $post;

		return $post && has_shortcode( $post->post_content, 'almgr_asset_history' );
	}

	/**
	 * Decode HTML entities, because the widget receives plain text and escapes it itself.
	 *
	 * @param string $text Text that may contain HTML entities.
	 * @return string
	 */
	private function to_plain_text( $text ) {
		return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Handle autocomplete request via POST.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function handle_autocomplete( WP_REST_Request $request ) {
		// Read search term.
		$term = $request->get_param( 'term' ) ?? '';
		$term = $term ? trim( wp_unslash( $term ) ) : '';
		// Require minimum characters (from settings).
		$min_chars = (int) $this->settings->get( 'autocomplete.min_chars', 3 );
		if ( strlen( $term ) < $min_chars ) {
			return rest_ensure_response( array() );
		}

		// Query assets.
		$query_args = array(
			'post_type'      => ALMGR_ASSET_CPT_SLUG,
			'post_status'    => 'publish',
			's'              => $term,
			'posts_per_page' => (int) $this->settings->get( 'autocomplete.max_results', ALMGR_AUTOCOMPLETE_MAX_RESULTS ),
		);
		$query      = new WP_Query( $query_args );
		$results    = array();
		if ( $query->have_posts() ) {
			foreach ( $query->posts as $post ) {
				$wrapper = ALMGR_Asset_Manager::get_asset_wrapper( $post->ID );
				if ( ! $wrapper ) {
					continue;
				}
				$results[] = array(
					'id'          => $post->ID,
					'title'       => $this->to_plain_text( $wrapper->title ),
					'description' => $this->to_plain_text( wp_trim_words( wp_strip_all_tags( $post->post_content ), (int) $this->settings->get( 'autocomplete.description_length', ALMGR_AUTOCOMPLETE_DESC_LENGTH ), '...' ) ),
					'structure'   => ! empty( $wrapper->almgr_structure ) ? $this->to_plain_text( implode( ', ', $wrapper->almgr_structure ) ) : '',
					'type'        => ! empty( $wrapper->almgr_type ) ? $this->to_plain_text( implode( ', ', $wrapper->almgr_type ) ) : '',
					'permalink'   => $wrapper->permalink,
				);
			}
		}
		wp_reset_postdata();
		return rest_ensure_response( $results );
	}

	/**
	 * Handle user autocomplete request via POST.
	 *
	 * Returns ALMGR users (members and operators) matching the search term.
	 * Protected endpoint: requires operator capability.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function handle_users_autocomplete( WP_REST_Request $request ) {
		$term = $request->get_param( 'term' ) ?? '';
		$term = trim( wp_unslash( (string) $term ) );

		$min_chars = (int) $this->settings->get( 'autocomplete.min_chars', 3 );
		if ( strlen( $term ) < $min_chars ) {
			return rest_ensure_response( array() );
		}

		$users = get_users(
			array(
				'role__in' => array( ALMGR_MEMBER_ROLE, ALMGR_OPERATOR_ROLE ),
				'search'   => '*' . $term . '*',
				'number'   => (int) $this->settings->get( 'autocomplete.max_results', ALMGR_AUTOCOMPLETE_MAX_RESULTS ),
				'orderby'  => 'display_name',
				'order'    => 'ASC',
			)
		);

		$results = array();
		foreach ( $users as $user ) {
			$user_roles = (array) $user->roles;
			$role_label = in_array( ALMGR_OPERATOR_ROLE, $user_roles, true )
				? __( 'Operator', 'asset-lending-manager' )
				: __( 'Member', 'asset-lending-manager' );

			$results[] = array(
				'id'           => $user->ID,
				'display_name' => $user->display_name,
				'role'         => $role_label,
			);
		}

		return rest_ensure_response( $results );
	}
}
