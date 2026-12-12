<?php
/**
 * Integration tests for the optional Warehouse column of the assets CSV (phase 4.2).
 *
 * Covers decisions D3, D8, D9, D10, D11 and D12 of the 1.0.0 plan and the
 * three detail choices of phase 4.2: existing components follow the Kit with
 * a warning, a dry run reports the same result as a real run, warnings have
 * their own status and counter.
 *
 * The import and export helpers are private: they are invoked via reflection,
 * like in the other assets CSV tests.
 *
 * @package AssetLendingManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ALMGR_Assets_Csv_Warehouse_Integration_Test
 */
class ALMGR_Assets_Csv_Warehouse_Integration_Test extends WP_UnitTestCase {

	/**
	 * Tools manager under test.
	 *
	 * @var ALMGR_Tools_Manager
	 */
	private ALMGR_Tools_Manager $tools;

	/**
	 * Temp CSV files to delete after each test.
	 *
	 * @var string[]
	 */
	private array $temp_files = array();

	/**
	 * Whether CPT, taxonomies, roles and default terms are registered.
	 *
	 * @var bool
	 */
	private static bool $plugin_booted = false;

	/**
	 * Register CPT, taxonomies, roles and default terms once, outside any DB transaction.
	 *
	 * @return void
	 */
	public static function setUpBeforeClass(): void {
		parent::setUpBeforeClass();
		if ( self::$plugin_booted ) {
			return;
		}
		$settings = new ALMGR_Settings_Manager();
		( new ALMGR_Role_Manager() )->activate();
		$asset_manager = new ALMGR_Asset_Manager();
		$asset_manager->register_post_type();
		$asset_manager->register_taxonomies();
		ALMGR_Installer::create_default_terms();
		( new ALMGR_Loan_Manager( $settings ) )->activate();
		self::$plugin_booted = true;
	}

	/**
	 * Turn warehouse management on and add a second warehouse for every test.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->tools = new ALMGR_Tools_Manager();
		$this->set_warehouse_enabled( true );
		if ( ! term_exists( 'warehouse-b', ALMGR_ASSET_WAREHOUSE_TAXONOMY_SLUG ) ) {
			wp_insert_term( 'Warehouse B', ALMGR_ASSET_WAREHOUSE_TAXONOMY_SLUG, array( 'slug' => 'warehouse-b' ) );
		}
	}

	/**
	 * Delete the temp CSV files written during the test.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		foreach ( $this->temp_files as $path ) {
			if ( file_exists( $path ) ) {
				unlink( $path );
			}
		}
		$this->temp_files = array();
		parent::tearDown();
	}

	// ------------------------------------------------------------------
	// Helpers.
	// ------------------------------------------------------------------

	/**
	 * Turn warehouse management on or off.
	 *
	 * @param bool $enabled New value of warehouse.enabled.
	 * @return void
	 */
	private function set_warehouse_enabled( bool $enabled ): void {
		( new ALMGR_Settings_Manager() )->set( 'warehouse.enabled', $enabled );
	}

	/**
	 * 12-column header with the Warehouse column.
	 *
	 * @return string
	 */
	private function header(): string {
		return "Title;Structure;Type;State;Level;External_Code;Description;Manufacturer;Model;Wp_Status;Kit_Component_Titles;Warehouse\n";
	}

	/**
	 * Build a 12-column CSV row.
	 *
	 * @param string $title      Asset title.
	 * @param string $structure  component|kit.
	 * @param string $warehouse  Warehouse cell.
	 * @param string $components Kit_Component_Titles cell.
	 * @return string
	 */
	private function row( string $title, string $structure, string $warehouse, string $components = '' ): string {
		$type = 'kit' === $structure ? 'telescope' : 'refractor';
		return "{$title};{$structure};{$type};available;basic;;Description;Maker;Model;publish;{$components};{$warehouse}\n";
	}

	/**
	 * Run process_assets_csv_import() on a CSV string.
	 *
	 * @param string $csv      CSV content with header.
	 * @param string $run_mode 'live' or 'dry_run'.
	 * @return array Import report.
	 */
	private function run_import( string $csv, string $run_mode = 'live' ): array {
		$path               = sys_get_temp_dir() . '/almgr_assets_wh_test_' . uniqid( '', true ) . '.csv';
		$this->temp_files[] = $path;
		file_put_contents( $path, $csv );

		$method = new ReflectionMethod( ALMGR_Tools_Manager::class, 'process_assets_csv_import' );
		$method->setAccessible( true );
		return $method->invokeArgs( $this->tools, array( $path, basename( $path ), 'create_only', $run_mode ) );
	}

	/**
	 * Invoke a private Tools manager method.
	 *
	 * @param string $name Method name.
	 * @param array  $args Arguments.
	 * @return mixed
	 */
	private function call_private( string $name, array $args = array() ) {
		$method = new ReflectionMethod( ALMGR_Tools_Manager::class, $name );
		$method->setAccessible( true );
		return $method->invokeArgs( $this->tools, $args );
	}

	/**
	 * Return the ID of the asset with the given title, or 0.
	 *
	 * @param string $title Asset title.
	 * @return int
	 */
	private function asset_id( string $title ): int {
		$posts = get_posts(
			array(
				'post_type'      => ALMGR_ASSET_CPT_SLUG,
				'post_status'    => 'any',
				'title'          => $title,
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		return $posts ? (int) $posts[0] : 0;
	}

	/**
	 * Return the warehouse slug of an asset, '' when none.
	 *
	 * @param int $asset_id Asset ID.
	 * @return string
	 */
	private function warehouse_of( int $asset_id ): string {
		$term = ALMGR_Asset_Manager::get_asset_warehouse( $asset_id );
		return $term ? $term->slug : '';
	}

	/**
	 * Create an existing asset directly in the DB.
	 *
	 * @param string $title     Title.
	 * @param string $structure component|kit.
	 * @param string $warehouse Warehouse slug, '' for none.
	 * @param int[]  $components Component IDs for a Kit.
	 * @return int
	 */
	private function create_existing_asset( string $title, string $structure, string $warehouse = '', array $components = array() ): int {
		$id = self::factory()->post->create(
			array(
				'post_type'   => ALMGR_ASSET_CPT_SLUG,
				'post_status' => 'publish',
				'post_title'  => $title,
			)
		);
		wp_set_object_terms( $id, $structure, ALMGR_ASSET_STRUCTURE_TAXONOMY_SLUG );
		if ( '' !== $warehouse ) {
			ALMGR_Asset_Manager::set_asset_warehouse( $id, $warehouse );
		}
		if ( ! empty( $components ) ) {
			// ACF stores relationship IDs as strings: get_parent_kit_ids() relies on it.
			update_post_meta( $id, 'almgr_components', array_map( 'strval', $components ) );
		}
		return $id;
	}

	/**
	 * Return the log entries of a report with the given status.
	 *
	 * @param array  $report Import report.
	 * @param string $status Log status.
	 * @return array
	 */
	private function logs_with_status( array $report, string $status ): array {
		return array_values(
			array_filter(
				$report['logs'],
				static function ( $log ) use ( $status ) {
					return $status === $log['status'];
				}
			)
		);
	}

	// ------------------------------------------------------------------
	// Header and single rows (D3, D9, D11).
	// ------------------------------------------------------------------

	/**
	 * The old 11-column header is still accepted and leaves assets unassigned.
	 *
	 * @return void
	 */
	public function test_legacy_11_column_header_is_still_accepted(): void {
		$csv    = "Title;Structure;Type;State;Level;External_Code;Description;Manufacturer;Model;Wp_Status;Kit_Component_Titles\n" .
			"Legacy Scope;component;refractor;available;basic;;Description;Maker;Model;publish;\n";
		$report = $this->run_import( $csv );

		$this->assertSame( 1, $report['counts']['created'] );
		$this->assertSame( 0, $report['counts']['errors'] );
		$this->assertSame( '', $this->warehouse_of( $this->asset_id( 'Legacy Scope' ) ) );
	}

	/**
	 * The 12-column header assigns the warehouse; an empty cell leaves the asset unassigned (D9).
	 *
	 * @return void
	 */
	public function test_warehouse_column_assigns_slug_and_empty_cell_leaves_unassigned(): void {
		$report = $this->run_import(
			$this->header() .
			$this->row( 'Scope In B', 'component', 'warehouse-b' ) .
			$this->row( 'Scope Unassigned', 'component', '' )
		);

		$this->assertSame( 2, $report['counts']['created'] );
		$this->assertSame( 0, $report['counts']['warnings'] );
		$this->assertSame( 'warehouse-b', $this->warehouse_of( $this->asset_id( 'Scope In B' ) ) );
		$this->assertSame( '', $this->warehouse_of( $this->asset_id( 'Scope Unassigned' ) ) );
	}

	/**
	 * An unknown warehouse slug rejects the row (D3).
	 *
	 * @return void
	 */
	public function test_unknown_warehouse_slug_rejects_the_row(): void {
		$report = $this->run_import( $this->header() . $this->row( 'Scope Nowhere', 'component', 'no-such-warehouse' ) );

		$this->assertSame( 0, $report['counts']['created'] );
		$this->assertSame( 1, $report['counts']['errors'] );
		$this->assertSame( 0, $this->asset_id( 'Scope Nowhere' ) );
	}

	/**
	 * With warehouse management off, values are ignored with a warning, also invalid ones (D3, D11).
	 *
	 * @return void
	 */
	public function test_warehouse_values_are_ignored_with_warning_when_disabled(): void {
		$this->set_warehouse_enabled( false );

		$report = $this->run_import(
			$this->header() .
			$this->row( 'Scope Off', 'component', 'warehouse-b' ) .
			$this->row( 'Scope Off Invalid', 'component', 'no-such-warehouse' )
		);

		$this->assertSame( 2, $report['counts']['created'] );
		$this->assertSame( 0, $report['counts']['errors'] );
		$this->assertSame( 2, $report['counts']['warnings'] );
		$this->assertCount( 2, $this->logs_with_status( $report, 'warning' ) );
		$this->assertSame( '', $this->warehouse_of( $this->asset_id( 'Scope Off' ) ) );
	}

	/**
	 * A row with 11 cells in a 12-column file is rejected.
	 *
	 * @return void
	 */
	public function test_row_column_count_must_match_the_header(): void {
		$report = $this->run_import(
			$this->header() .
			"Short Row;component;refractor;available;basic;;Description;Maker;Model;publish;\n"
		);

		$this->assertSame( 0, $report['counts']['created'] );
		$this->assertSame( 1, $report['counts']['errors'] );
	}

	// ------------------------------------------------------------------
	// Kits (D10, D12, choice 1/3).
	// ------------------------------------------------------------------

	/**
	 * A Kit propagates its warehouse; a component row with another warehouse gets a warning, an empty one does not (D10, D12).
	 *
	 * @return void
	 */
	public function test_kit_warehouse_wins_over_its_components(): void {
		$report = $this->run_import(
			$this->header() .
			$this->row( 'Kit B', 'kit', 'warehouse-b', 'Lens Main|Lens Empty' ) .
			$this->row( 'Lens Main', 'component', 'main-warehouse' ) .
			$this->row( 'Lens Empty', 'component', '' )
		);

		$this->assertSame( 3, $report['counts']['created'] );
		$this->assertSame( 0, $report['counts']['errors'] );
		$this->assertSame( 'warehouse-b', $this->warehouse_of( $this->asset_id( 'Kit B' ) ) );
		$this->assertSame( 'warehouse-b', $this->warehouse_of( $this->asset_id( 'Lens Main' ) ) );
		$this->assertSame( 'warehouse-b', $this->warehouse_of( $this->asset_id( 'Lens Empty' ) ) );

		$warnings = $this->logs_with_status( $report, 'warning' );
		$this->assertCount( 1, $warnings, 'Only the component with its own warehouse is warned.' );
		$this->assertSame( 'Lens Main', $warnings[0]['title'] );
		$this->assertSame( 2, $warnings[0]['line'], 'The warning points at the Kit line.' );
	}

	/**
	 * A Kit without warehouse leaves the warehouse of its components untouched (D10).
	 *
	 * @return void
	 */
	public function test_kit_without_warehouse_does_not_touch_components(): void {
		$report = $this->run_import(
			$this->header() .
			$this->row( 'Lens Kept', 'component', 'main-warehouse' ) .
			$this->row( 'Kit None', 'kit', '', 'Lens Kept' )
		);

		$this->assertSame( 2, $report['counts']['created'] );
		$this->assertSame( 0, $report['counts']['warnings'] );
		$this->assertSame( 'main-warehouse', $this->warehouse_of( $this->asset_id( 'Lens Kept' ) ) );
		$this->assertSame( '', $this->warehouse_of( $this->asset_id( 'Kit None' ) ) );
	}

	/**
	 * Choice 1/3: an existing component follows the new Kit and the change is reported.
	 *
	 * @return void
	 */
	public function test_existing_component_follows_the_kit_with_a_warning(): void {
		$existing_main = $this->create_existing_asset( 'Old Eyepiece', 'component', 'main-warehouse' );
		$existing_none = $this->create_existing_asset( 'Old Filter', 'component' );

		$report = $this->run_import( $this->header() . $this->row( 'Kit New B', 'kit', 'warehouse-b', 'Old Eyepiece|Old Filter' ) );

		$this->assertSame( 1, $report['counts']['created'] );
		$this->assertSame( 2, $report['counts']['warnings'] );
		$this->assertSame( 'warehouse-b', $this->warehouse_of( $existing_main ) );
		$this->assertSame( 'warehouse-b', $this->warehouse_of( $existing_none ) );

		$titles = wp_list_pluck( $this->logs_with_status( $report, 'warning' ), 'title' );
		sort( $titles );
		$this->assertSame( array( 'Old Eyepiece', 'Old Filter' ), $titles );
	}

	/**
	 * A conflict with an existing Kit of another warehouse rejects the Kit row before any write (D10, D11).
	 *
	 * @return void
	 */
	public function test_conflict_with_existing_kit_rejects_the_row_atomically(): void {
		$shared = $this->create_existing_asset( 'Shared Mount', 'component', 'main-warehouse' );
		$other  = $this->create_existing_asset( 'Main Kit', 'kit', 'main-warehouse' );
		update_post_meta( $other, 'almgr_components', array( (string) $shared ) );
		$free = $this->create_existing_asset( 'Free Finder', 'component' );

		$report = $this->run_import( $this->header() . $this->row( 'Kit Conflict', 'kit', 'warehouse-b', 'Shared Mount|Free Finder' ) );

		$this->assertSame( 0, $report['counts']['created'] );
		$this->assertSame( 1, $report['counts']['errors'] );
		$this->assertSame( 0, $this->asset_id( 'Kit Conflict' ), 'The Kit is not created.' );
		$this->assertSame( 'main-warehouse', $this->warehouse_of( $shared ), 'The shared component is untouched.' );
		$this->assertSame( '', $this->warehouse_of( $free ), 'No other component is touched either.' );
		$this->assertStringContainsString( 'Main Kit', $report['errors'][0]['message'] );
	}

	/**
	 * Choice 2/3: two new Kits sharing a component with different warehouses give the same result in dry run and live.
	 *
	 * @return void
	 */
	public function test_conflict_between_kits_of_the_same_file_matches_in_dry_run_and_live(): void {
		$csv = $this->header() .
			$this->row( 'Shared Tripod', 'component', '' ) .
			$this->row( 'Kit Alpha', 'kit', 'main-warehouse', 'Shared Tripod' ) .
			$this->row( 'Kit Beta', 'kit', 'warehouse-b', 'Shared Tripod' );

		$dry  = $this->run_import( $csv, 'dry_run' );
		$this->assertSame( 0, $this->asset_id( 'Kit Alpha' ), 'A dry run writes nothing.' );
		$live = $this->run_import( $csv );

		foreach ( array( $dry, $live ) as $report ) {
			$this->assertSame( 2, $report['counts']['created'] );
			$this->assertSame( 1, $report['counts']['errors'] );
			$this->assertSame( 'Kit Beta', $report['errors'][0]['title'] );
		}
		$this->assertSame( $dry['counts'], $live['counts'], 'Dry run and live report the same counts.' );
		$this->assertSame( 'main-warehouse', $this->warehouse_of( $this->asset_id( 'Shared Tripod' ) ) );
		$this->assertSame( 0, $this->asset_id( 'Kit Beta' ) );
	}

	/**
	 * Choice 2/3: the warnings on existing components are the same in dry run and live.
	 *
	 * @return void
	 */
	public function test_dry_run_reports_the_same_warnings_as_live(): void {
		$this->create_existing_asset( 'Old Barlow', 'component', 'main-warehouse' );
		$csv = $this->header() .
			$this->row( 'Kit Dry B', 'kit', 'warehouse-b', 'Old Barlow' ) .
			$this->row( 'Kit Off', 'kit', 'no-such-warehouse', '' );

		$dry  = $this->run_import( $csv, 'dry_run' );
		$live = $this->run_import( $csv );

		$this->assertSame( $dry['counts'], $live['counts'] );
		$this->assertSame(
			wp_list_pluck( $this->logs_with_status( $dry, 'warning' ), 'message' ),
			wp_list_pluck( $this->logs_with_status( $live, 'warning' ), 'message' )
		);
	}

	/**
	 * The sample CSV shipped with the plugin imports without errors and the Kit propagates its warehouse.
	 *
	 * @return void
	 */
	public function test_shipped_sample_csv_imports_cleanly(): void {
		$sample = file_get_contents( ALMGR_PLUGIN_DIR . 'assets/examples/almgr-assets-import-example.csv' );

		$report = $this->run_import( $sample );

		$this->assertSame( 0, $report['counts']['errors'], wp_json_encode( $report['errors'] ) );
		$this->assertSame( 3, $report['counts']['created'] );
		$this->assertSame( 'main-warehouse', $this->warehouse_of( $this->asset_id( '10mm Eyepiece' ) ) );
	}

	// ------------------------------------------------------------------
	// Export (D8, D11) and round trip.
	// ------------------------------------------------------------------

	/**
	 * The export header has 12 columns, Warehouse last.
	 *
	 * @return void
	 */
	public function test_export_header_ends_with_warehouse(): void {
		$header = $this->call_private( 'get_assets_csv_header' );

		$this->assertCount( 12, $header );
		$this->assertSame( 'Warehouse', end( $header ) );
	}

	/**
	 * The export row carries the saved warehouse also while warehouse management is off (D8).
	 *
	 * @return void
	 */
	public function test_export_row_keeps_warehouse_when_disabled(): void {
		$id = $this->create_existing_asset( 'Exported Scope', 'component', 'warehouse-b' );
		wp_set_object_terms( $id, 'refractor', ALMGR_ASSET_TYPE_TAXONOMY_SLUG );
		$this->set_warehouse_enabled( false );

		$row = $this->call_private( 'get_assets_export_row', array( $id ) );

		$this->assertCount( 12, $row );
		$this->assertSame( 'warehouse-b', $row[11] );
	}

	/**
	 * An exported Kit with its components imports back with the same warehouses.
	 *
	 * @return void
	 */
	public function test_export_then_import_round_trip_keeps_warehouses(): void {
		$component = $this->create_existing_asset( 'RT Lens', 'component', 'warehouse-b' );
		$kit       = $this->create_existing_asset( 'RT Kit', 'kit', 'warehouse-b', array( $component ) );
		$loose     = $this->create_existing_asset( 'RT Loose', 'component' );
		foreach ( array( $component, $kit, $loose ) as $id ) {
			wp_set_object_terms( $id, $kit === $id ? 'telescope' : 'refractor', ALMGR_ASSET_TYPE_TAXONOMY_SLUG );
			wp_set_object_terms( $id, 'available', ALMGR_ASSET_STATE_TAXONOMY_SLUG );
			wp_set_object_terms( $id, 'basic', ALMGR_ASSET_LEVEL_TAXONOMY_SLUG );
			update_post_meta( $id, 'almgr_manufacturer', 'Maker' );
			update_post_meta( $id, 'almgr_model', 'Model' );
		}

		$lines = array( implode( ';', $this->call_private( 'get_assets_csv_header' ) ) );
		foreach ( array( $component, $kit, $loose ) as $id ) {
			$lines[] = implode( ';', $this->call_private( 'get_assets_export_row', array( $id ) ) );
		}
		foreach ( array( $component, $kit, $loose ) as $id ) {
			wp_delete_post( $id, true );
		}

		$report = $this->run_import( implode( "\n", $lines ) . "\n" );

		$this->assertSame( 0, $report['counts']['errors'], wp_json_encode( $report['errors'] ) );
		$this->assertSame( 3, $report['counts']['created'] );
		$this->assertSame( 'warehouse-b', $this->warehouse_of( $this->asset_id( 'RT Kit' ) ) );
		$this->assertSame( 'warehouse-b', $this->warehouse_of( $this->asset_id( 'RT Lens' ) ) );
		$this->assertSame( '', $this->warehouse_of( $this->asset_id( 'RT Loose' ) ) );
	}
}
