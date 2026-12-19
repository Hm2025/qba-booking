<?php
/**
 * Availability and date validation logic.
 *
 * @package QBA_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QBA_Availability {

	/**
	 * Validate and normalise a stay.
	 *
	 * @return array|WP_Error Array with keys room_type, check_in, check_out, nights.
	 */
	public static function validate_stay( $room_type, $check_in, $check_out ) {
		$rooms = QBA_DB::get_room_types();

		if ( ! isset( $rooms[ $room_type ] ) ) {
			return new WP_Error( 'qba_room', __( 'Please choose a valid room type.', 'qba-booking' ) );
		}

		$tz  = wp_timezone();
		$in  = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $check_in, $tz );
		$out = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $check_out, $tz );

		if ( ! $in || ! $out || $in->format( 'Y-m-d' ) !== $check_in || $out->format( 'Y-m-d' ) !== $check_out ) {
			return new WP_Error( 'qba_date', __( 'Please enter valid dates.', 'qba-booking' ) );
		}

		$today = new DateTimeImmutable( 'today', $tz );

		if ( $in < $today ) {
			return new WP_Error( 'qba_past', __( 'Check-in cannot be in the past.', 'qba-booking' ) );
		}
		if ( $out <= $in ) {
			return new WP_Error( 'qba_order', __( 'Check-out must be after check-in.', 'qba-booking' ) );
		}

		$nights     = (int) $in->diff( $out )->days;
		$max_nights = (int) apply_filters( 'qba_max_nights', 30 );

		if ( $nights > $max_nights ) {
			/* translators: %d: maximum number of nights. */
			return new WP_Error( 'qba_max', sprintf( __( 'The maximum stay is %d nights.', 'qba-booking' ), $max_nights ) );
		}

		return array(
			'room_type' => $room_type,
			'check_in'  => $check_in,
			'check_out' => $check_out,
			'nights'    => $nights,
		);
	}

	/**
	 * Number of active bookings that overlap the requested stay.
	 *
	 * Two stays overlap when: existing.check_in < new.check_out AND existing.check_out > new.check_in.
	 * Check-out day is free for the next guest, so back-to-back stays do not clash.
	 */
	public static function booked_count( $room_type, $check_in, $check_out ) {
		global $wpdb;
		$table        = QBA_DB::table();
		$placeholders = implode( ',', array_fill( 0, count( QBA_DB::ACTIVE_STATUSES ), '%s' ) );

		$args = array_merge(
			array( $room_type ),
			QBA_DB::ACTIVE_STATUSES,
			array( $check_out, $check_in )
		);

		$sql = "SELECT COUNT(*) FROM {$table}
			WHERE room_type = %s
			AND status IN ({$placeholders})
			AND check_in < %s
			AND check_out > %s";

		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
	}

	/**
	 * Units still free for the stay.
	 */
	public static function rooms_left( $room_type, $check_in, $check_out ) {
		$rooms    = QBA_DB::get_room_types();
		$capacity = isset( $rooms[ $room_type ] ) ? $rooms[ $room_type ] : 0;

		return max( 0, $capacity - self::booked_count( $room_type, $check_in, $check_out ) );
	}
}
