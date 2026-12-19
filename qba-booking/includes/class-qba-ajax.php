<?php
/**
 * AJAX endpoints: live availability check and booking submission.
 *
 * @package QBA_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QBA_Ajax {

	const NONCE_ACTION = 'qba_front';

	public static function init() {
		add_action( 'wp_ajax_qba_check', array( __CLASS__, 'check' ) );
		add_action( 'wp_ajax_nopriv_qba_check', array( __CLASS__, 'check' ) );
		add_action( 'wp_ajax_qba_submit', array( __CLASS__, 'submit' ) );
		add_action( 'wp_ajax_nopriv_qba_submit', array( __CLASS__, 'submit' ) );
	}

	/**
	 * Read a sanitised text field from POST.
	 */
	private static function field( $key ) {
		// Nonce is verified in the calling handler.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Live check: how many units are left for the chosen dates?
	 */
	public static function check() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$stay = QBA_Availability::validate_stay(
			self::field( 'room_type' ),
			self::field( 'check_in' ),
			self::field( 'check_out' )
		);

		if ( is_wp_error( $stay ) ) {
			wp_send_json_error( array( 'message' => $stay->get_error_message() ) );
		}

		$left = QBA_Availability::rooms_left( $stay['room_type'], $stay['check_in'], $stay['check_out'] );

		if ( $left < 1 ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, this room is fully booked for those dates.', 'qba-booking' ) ) );
		}

		wp_send_json_success(
			array(
				'rooms_left' => $left,
				'nights'     => $stay['nights'],
				/* translators: 1: nights, 2: rooms left. */
				'message'    => sprintf( __( 'Available for %1$d night(s). %2$d left.', 'qba-booking' ), $stay['nights'], $left ),
			)
		);
	}

	/**
	 * Create a booking.
	 *
	 * A MySQL advisory lock wraps the "check then insert" step so two guests
	 * cannot take the last room at the same moment.
	 */
	public static function submit() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		// Honeypot: real users never fill this hidden field.
		if ( '' !== self::field( 'qba_website' ) ) {
			wp_send_json_error( array( 'message' => __( 'Request rejected.', 'qba-booking' ) ) );
		}

		// Light per-IP rate limit: 5 submissions per 10 minutes.
		$ip_key = 'qba_rl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown' );
		$hits   = (int) get_transient( $ip_key );
		if ( $hits >= 5 ) {
			wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'qba-booking' ) ) );
		}
		set_transient( $ip_key, $hits + 1, 10 * MINUTE_IN_SECONDS );

		$stay = QBA_Availability::validate_stay(
			self::field( 'room_type' ),
			self::field( 'check_in' ),
			self::field( 'check_out' )
		);
		if ( is_wp_error( $stay ) ) {
			wp_send_json_error( array( 'message' => $stay->get_error_message() ) );
		}

		$name   = self::field( 'name' );
		$email  = sanitize_email( self::field( 'email' ) );
		$phone  = preg_replace( '/[^0-9+\-\s()]/', '', self::field( 'phone' ) );
		$guests = (int) self::field( 'guests' );
		$notes  = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $name || mb_strlen( $name ) > 150 ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your name.', 'qba-booking' ) ) );
		}
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'qba-booking' ) ) );
		}
		$max_guests = (int) apply_filters( 'qba_max_guests', 10 );
		if ( $guests < 1 || $guests > $max_guests ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid number of guests.', 'qba-booking' ) ) );
		}
		$notes = mb_substr( $notes, 0, 1000 );

		global $wpdb;
		$lock_name = 'qba_' . md5( $stay['room_type'] );
		$locked    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock_name ) );

		if ( 1 !== $locked ) {
			wp_send_json_error( array( 'message' => __( 'The system is busy. Please try again.', 'qba-booking' ) ) );
		}

		$booking_id = false;
		$left       = 0;

		try {
			$left = QBA_Availability::rooms_left( $stay['room_type'], $stay['check_in'], $stay['check_out'] );

			if ( $left >= 1 ) {
				$booking_id = QBA_DB::insert(
					array(
						'room_type' => $stay['room_type'],
						'check_in'  => $stay['check_in'],
						'check_out' => $stay['check_out'],
						'guests'    => $guests,
						'name'      => $name,
						'email'     => $email,
						'phone'     => $phone,
						'notes'     => $notes,
					)
				);
			}
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
		}

		if ( $left < 1 ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, someone just booked the last room for those dates.', 'qba-booking' ) ) );
		}
		if ( ! $booking_id ) {
			wp_send_json_error( array( 'message' => __( 'Could not save your booking. Please try again.', 'qba-booking' ) ) );
		}

		$booking = QBA_DB::get_booking( $booking_id );
		QBA_Mailer::booking_received( $booking );

		/**
		 * Fires after a booking is saved. Use it to connect CRMs, payments, etc.
		 *
		 * @param int   $booking_id New booking ID.
		 * @param array $booking    Booking row.
		 */
		do_action( 'qba_booking_created', $booking_id, $booking );

		wp_send_json_success(
			array(
				/* translators: %d: booking reference number. */
				'message' => sprintf( __( 'Thank you! Your booking request has been received. Reference #%d.', 'qba-booking' ), $booking_id ),
			)
		);
	}
}
