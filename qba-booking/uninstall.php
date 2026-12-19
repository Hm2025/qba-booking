<?php
/**
 * Runs when the plugin is deleted from the WordPress admin.
 * Removes the bookings table and plugin options.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Table name is built from the trusted prefix, not user input.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}qba_bookings" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

delete_option( 'qba_room_types' );
delete_option( 'qba_admin_email' );
delete_option( 'qba_db_version' );
