<?php
/**
 * [qba_booking_form] shortcode and front-end assets.
 *
 * @package QBA_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QBA_Shortcode {

	public static function init() {
		add_shortcode( 'qba_booking_form', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_style( 'qba-booking', QBA_URL . 'assets/css/booking.css', array(), QBA_VERSION );
		wp_register_script( 'qba-booking', QBA_URL . 'assets/js/booking.js', array(), QBA_VERSION, true );
	}

	/**
	 * Usage: [qba_booking_form] or [qba_booking_form room="Deluxe Room"]
	 */
	public static function render( $atts ) {
		$atts  = shortcode_atts( array( 'room' => '' ), $atts, 'qba_booking_form' );
		$rooms = QBA_DB::get_room_types();

		if ( empty( $rooms ) ) {
			return '<p>' . esc_html__( 'Booking is not available right now.', 'qba-booking' ) . '</p>';
		}

		wp_enqueue_style( 'qba-booking' );
		wp_enqueue_script( 'qba-booking' );

		// Settings travel on the form itself (data attributes), so the script
		// works even when a theme does not print wp_localize_script data.
		$config = array(
			'ajax-url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( QBA_Ajax::NONCE_ACTION ),
			'today'    => wp_date( 'Y-m-d' ),
			'checking' => __( 'Checking availability...', 'qba-booking' ),
			'sending'  => __( 'Sending...', 'qba-booking' ),
			'error'    => __( 'Something went wrong. Please try again.', 'qba-booking' ),
		);

		ob_start();
		?>
		<form class="qba-form" id="qba-form" method="post" action="#qba-form" novalidate
			<?php foreach ( $config as $key => $value ) : ?>
				data-<?php echo esc_attr( $key ); ?>="<?php echo esc_attr( $value ); ?>"
			<?php endforeach; ?>
		>
			<div class="qba-row">
				<label for="qba-room"><?php esc_html_e( 'Room type', 'qba-booking' ); ?></label>
				<select id="qba-room" name="room_type" required>
					<?php foreach ( $rooms as $name => $capacity ) : ?>
						<option value="<?php echo esc_attr( $name ); ?>" <?php selected( $atts['room'], $name ); ?>><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="qba-grid">
				<div class="qba-row">
					<label for="qba-in"><?php esc_html_e( 'Check-in', 'qba-booking' ); ?></label>
					<input type="date" id="qba-in" name="check_in" required>
				</div>
				<div class="qba-row">
					<label for="qba-out"><?php esc_html_e( 'Check-out', 'qba-booking' ); ?></label>
					<input type="date" id="qba-out" name="check_out" required>
				</div>
				<div class="qba-row">
					<label for="qba-guests"><?php esc_html_e( 'Guests', 'qba-booking' ); ?></label>
					<input type="number" id="qba-guests" name="guests" min="1" max="10" value="1" required>
				</div>
			</div>

			<p class="qba-availability" id="qba-availability" role="status" aria-live="polite"></p>

			<div class="qba-row">
				<label for="qba-name"><?php esc_html_e( 'Full name', 'qba-booking' ); ?></label>
				<input type="text" id="qba-name" name="name" maxlength="150" required autocomplete="name">
			</div>
			<div class="qba-grid qba-grid-2">
				<div class="qba-row">
					<label for="qba-email"><?php esc_html_e( 'Email', 'qba-booking' ); ?></label>
					<input type="email" id="qba-email" name="email" required autocomplete="email">
				</div>
				<div class="qba-row">
					<label for="qba-phone"><?php esc_html_e( 'Phone', 'qba-booking' ); ?></label>
					<input type="tel" id="qba-phone" name="phone" maxlength="40" autocomplete="tel">
				</div>
			</div>
			<div class="qba-row">
				<label for="qba-notes"><?php esc_html_e( 'Notes (optional)', 'qba-booking' ); ?></label>
				<textarea id="qba-notes" name="notes" rows="3" maxlength="1000"></textarea>
			</div>

			<div class="qba-hp" aria-hidden="true">
				<label for="qba-website">Website</label>
				<input type="text" id="qba-website" name="qba_website" tabindex="-1" autocomplete="off">
			</div>

			<button type="submit" class="qba-btn" id="qba-submit"><?php esc_html_e( 'Request booking', 'qba-booking' ); ?></button>
			<p class="qba-message" id="qba-message" role="status" aria-live="polite"></p>
		</form>
		<?php
		return ob_get_clean();
	}
}
