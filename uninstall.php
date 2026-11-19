<?php
/**
 * Remove every piece of data this plugin stored.
 *
 * Runs only when the plugin is deleted from Plugins → Installed Plugins,
 * not on deactivate.
 *
 * @package DKAssignmentDashboard
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$dknm_adb_post_types = array( 'dknm_adb_task', 'mtztodo_task' );

$dknm_adb_ids = get_posts(
	array(
		'post_type'           => $dknm_adb_post_types,
		'post_status'         => 'any',
		'numberposts'         => -1,
		'fields'              => 'ids',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);

foreach ( $dknm_adb_ids as $dknm_adb_id ) {
	wp_delete_post( (int) $dknm_adb_id, true );
}

// Leftovers only: rows of this plugin's own post type and its own meta keys.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
foreach ( $dknm_adb_post_types as $dknm_adb_post_type ) {
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->posts} WHERE post_type = %s", $dknm_adb_post_type ) );
}

$dknm_adb_like_meta = $wpdb->esc_like( '_dknm_adb_' ) . '%';
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $dknm_adb_like_meta ) );
// phpcs:enable

delete_option( 'dknm_adb_db_version' );
