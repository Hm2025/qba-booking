<?php
/**
 * Database layer: custom table, installer and CRUD helpers.
 *
 * @package QBA_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QBA_DB {

	const DB_VERSION = '1.0';

	/** Statuses that block availability. */
	const ACTIVE_STATUSES = array( 'pending', 'confirmed' );

	/** All valid statuses. */
	const STATUSES = array( 'pending', 'confirmed', 'cancelled' );

	/**
	 * Full table name including the WordPress prefix.
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'qba_bookings';
	}

	/**
	 * Create or update the table and set default options.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			room_type varchar(100) NOT NULL,
			check_in date NOT NULL,
			check_out date NOT NULL,
			guests tinyint(3) unsigned NOT NULL DEFAULT 1,
			name varchar(150) NOT NULL,
			email varchar(190) NOT NULL,
			phone varchar(40) NOT NULL DEFAULT '',
			notes text NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY room_dates (room_type,check_in,check_out),
			KEY status (status)
		) {$charset};";

		dbDelta( $sql );

		if ( false === get_option( 'qba_room_types' ) ) {
			add_option( 'qba_room_types', "Standard Room|5\nDeluxe Room|3" );
		}
		if ( false === get_option( 'qba_admin_email' ) ) {
			add_option( 'qba_admin_email', get_option( 'admin_email' ) );
		}

		update_option( 'qba_db_version', self::DB_VERSION );
	}

	/**
	 * Run the installer again if the stored schema version is old.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'qba_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Room types from settings as name => capacity.
	 *
	 * @return array<string,int>
	 */
	public static function get_room_types() {
		$raw   = (string) get_option( 'qba_room_types', '' );
		$rooms = array();

		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			if ( '' === $parts[0] ) {
				continue;
			}
			$capacity            = isset( $parts[1] ) ? max( 1, (int) $parts[1] ) : 1;
			$rooms[ $parts[0] ] = $capacity;
		}

		return $rooms;
	}

	/**
	 * Insert a booking. Returns the new ID or false.
	 */
	public static function insert( array $data ) {
		global $wpdb;

		$ok = $wpdb->insert(
			self::table(),
			array(
				'room_type'  => $data['room_type'],
				'check_in'   => $data['check_in'],
				'check_out'  => $data['check_out'],
				'guests'     => (int) $data['guests'],
				'name'       => $data['name'],
				'email'      => $data['email'],
				'phone'      => $data['phone'],
				'notes'      => $data['notes'],
				'status'     => 'pending',
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $ok ? (int) $wpdb->insert_id : false;
	}

	public static function get_booking( $id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ),
			ARRAY_A
		);
	}

	/**
	 * Paginated list, optionally filtered by status.
	 */
	public static function get_bookings( $status = '', $per_page = 20, $offset = 0 ) {
		global $wpdb;
		$table = self::table();

		if ( $status ) {
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = %s ORDER BY created_at DESC LIMIT %d OFFSET %d",
					$status,
					$per_page,
					$offset
				),
				ARRAY_A
			);
		}

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			),
			ARRAY_A
		);
	}

	public static function count( $status = '' ) {
		global $wpdb;
		$table = self::table();

		if ( $status ) {
			return (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", $status )
			);
		}

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	public static function update_status( $id, $status ) {
		global $wpdb;

		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return false;
		}

		return false !== $wpdb->update(
			self::table(),
			array( 'status' => $status ),
			array( 'id' => (int) $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public static function delete( $id ) {
		global $wpdb;
		return false !== $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
	}
}
