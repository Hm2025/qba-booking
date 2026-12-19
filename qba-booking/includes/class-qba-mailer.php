<?php
/**
 * Plain-text email notifications.
 *
 * @package QBA_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QBA_Mailer {

	private static function summary( array $b ) {
		return sprintf(
			"%s: %s\n%s: %s\n%s: %s\n%s: %d\n%s: #%d",
			__( 'Room', 'qba-booking' ),
			$b['room_type'],
			__( 'Check-in', 'qba-booking' ),
			$b['check_in'],
			__( 'Check-out', 'qba-booking' ),
			$b['check_out'],
			__( 'Guests', 'qba-booking' ),
			(int) $b['guests'],
			__( 'Reference', 'qba-booking' ),
			(int) $b['id']
		);
	}

	/**
	 * Sent to the guest and the site admin after a new booking.
	 */
	public static function booking_received( array $b ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		/* translators: %s: site name. */
		$subject = sprintf( __( '[%s] We received your booking request', 'qba-booking' ), $site );
		$body    = sprintf( __( "Hi %s,\n\nThanks for your booking request. We will confirm it shortly.\n\n", 'qba-booking' ), $b['name'] ) . self::summary( $b );
		wp_mail( $b['email'], $subject, $body );

		$admin = get_option( 'qba_admin_email', get_option( 'admin_email' ) );
		/* translators: %s: site name. */
		$a_subject = sprintf( __( '[%s] New booking request', 'qba-booking' ), $site );
		$a_body    = self::summary( $b ) . "\n\n" . sprintf(
			"%s: %s\n%s: %s\n%s: %s\n%s: %s",
			__( 'Name', 'qba-booking' ),
			$b['name'],
			__( 'Email', 'qba-booking' ),
			$b['email'],
			__( 'Phone', 'qba-booking' ),
			$b['phone'],
			__( 'Notes', 'qba-booking' ),
			$b['notes']
		);
		wp_mail( $admin, $a_subject, $a_body );
	}

	/**
	 * Sent to the guest when the admin confirms or cancels.
	 */
	public static function status_changed( array $b ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		if ( 'confirmed' === $b['status'] ) {
			/* translators: %s: site name. */
			$subject = sprintf( __( '[%s] Your booking is confirmed', 'qba-booking' ), $site );
			$intro   = __( 'Good news, your booking is confirmed.', 'qba-booking' );
		} elseif ( 'cancelled' === $b['status'] ) {
			/* translators: %s: site name. */
			$subject = sprintf( __( '[%s] Your booking was cancelled', 'qba-booking' ), $site );
			$intro   = __( 'Your booking has been cancelled.', 'qba-booking' );
		} else {
			return;
		}

		wp_mail( $b['email'], $subject, sprintf( "Hi %s,\n\n%s\n\n", $b['name'], $intro ) . self::summary( $b ) );
	}
}
