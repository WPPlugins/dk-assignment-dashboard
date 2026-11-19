<?php
/**
 * One-time upgrade of tasks stored by the pre-release version of this plugin.
 *
 * Earlier private builds stored tasks as the "mtztodo_task" post type with
 * "_mtz_*" meta keys. This moves those rows to the prefixed names once, then
 * records the schema version so it never runs again.
 *
 * @package DKAssignmentDashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data migration.
 */
class DKNM_ADB_Migrate {

	/**
	 * Legacy meta key => current meta key.
	 *
	 * @var array<string,string>
	 */
	const META_MAP = array(
		'_mtz_assigned_user'   => '_dknm_adb_assigned_user',
		'_mtz_due_date'        => '_dknm_adb_due_date',
		'_mtz_priority'        => '_dknm_adb_priority',
		'_mtz_related_post_id' => '_dknm_adb_related_post_id',
		'_mtz_description'     => '_dknm_adb_description',
		'_mtz_completed'       => '_dknm_adb_completed',
	);

	/**
	 * Hook registration.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'maybe_migrate' ) );
	}

	/**
	 * Run the migration once per site.
	 */
	public function maybe_migrate() {
		if ( get_option( 'dknm_adb_db_version' ) === DKNM_ADB_DB_VERSION ) {
			return;
		}

		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$legacy_ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'mtztodo_task' )
		);

		if ( ! empty( $legacy_ids ) ) {
			$ids = implode( ',', array_map( 'absint', $legacy_ids ) );

			foreach ( self::META_MAP as $old_key => $new_key ) {
				// $ids is a list of integers sanitized with absint() above.
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_key = %s WHERE meta_key = %s AND post_id IN ( {$ids} )", $new_key, $old_key ) );
			}

			$wpdb->query(
				$wpdb->prepare( "UPDATE {$wpdb->posts} SET post_type = %s WHERE post_type = %s", DKNM_ADB_CPT, 'mtztodo_task' )
			);

			foreach ( $legacy_ids as $legacy_id ) {
				clean_post_cache( (int) $legacy_id );
			}
		}
		// phpcs:enable

		update_option( 'dknm_adb_db_version', DKNM_ADB_DB_VERSION, false );
	}
}
