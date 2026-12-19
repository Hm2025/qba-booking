<?php
/**
 * Admin dashboard: bookings list, status actions and settings.
 *
 * @package QBA_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QBA_Admin {

	const SLUG     = 'qba-bookings';
	const PER_PAGE = 20;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_qba_update_status', array( __CLASS__, 'handle_status' ) );
	}

	public static function menu() {
		add_menu_page(
			__( 'Bookings', 'qba-booking' ),
			__( 'Bookings', 'qba-booking' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render_bookings' ),
			'dashicons-calendar-alt',
			26
		);
		add_submenu_page( self::SLUG, __( 'All Bookings', 'qba-booking' ), __( 'All Bookings', 'qba-booking' ), 'manage_options', self::SLUG, array( __CLASS__, 'render_bookings' ) );
		add_submenu_page( self::SLUG, __( 'Settings', 'qba-booking' ), __( 'Settings', 'qba-booking' ), 'manage_options', 'qba-settings', array( __CLASS__, 'render_settings' ) );
	}

	/* ---------- Settings ---------- */

	public static function register_settings() {
		register_setting(
			'qba_settings',
			'qba_room_types',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_room_types' ),
			)
		);
		register_setting(
			'qba_settings',
			'qba_admin_email',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_email',
			)
		);
	}

	/**
	 * Keep only valid "Name|capacity" lines.
	 */
	public static function sanitize_room_types( $value ) {
		$out = array();

		foreach ( preg_split( '/\r\n|\r|\n/', (string) $value ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			$name  = sanitize_text_field( $parts[0] );
			if ( '' === $name ) {
				continue;
			}
			$capacity = isset( $parts[1] ) ? max( 1, absint( $parts[1] ) ) : 1;
			$out[]    = $name . '|' . $capacity;
		}

		return implode( "\n", $out );
	}

	public static function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Booking Settings', 'qba-booking' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'qba_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="qba_room_types"><?php esc_html_e( 'Room types', 'qba-booking' ); ?></label></th>
						<td>
							<textarea name="qba_room_types" id="qba_room_types" rows="6" class="large-text code"><?php echo esc_textarea( get_option( 'qba_room_types', '' ) ); ?></textarea>
							<p class="description"><?php esc_html_e( 'One per line in the format: Name|Number of units. Example: Deluxe Room|3', 'qba-booking' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qba_admin_email"><?php esc_html_e( 'Notification email', 'qba-booking' ); ?></label></th>
						<td><input type="email" name="qba_admin_email" id="qba_admin_email" class="regular-text" value="<?php echo esc_attr( get_option( 'qba_admin_email', get_option( 'admin_email' ) ) ); ?>"></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<p><?php esc_html_e( 'Add the form to any page with the shortcode:', 'qba-booking' ); ?> <code>[qba_booking_form]</code></p>
		</div>
		<?php
	}

	/* ---------- Bookings list ---------- */

	public static function render_bookings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Read-only filter values; no state is changed here.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$msg    = isset( $_GET['qba_msg'] ) ? sanitize_key( wp_unslash( $_GET['qba_msg'] ) ) : '';
		// phpcs:enable

		if ( ! in_array( $status, QBA_DB::STATUSES, true ) ) {
			$status = '';
		}

		$total = QBA_DB::count( $status );
		$rows  = QBA_DB::get_bookings( $status, self::PER_PAGE, ( $paged - 1 ) * self::PER_PAGE );
		$base  = admin_url( 'admin.php?page=' . self::SLUG );

		$notices = array(
			'confirmed' => __( 'Booking confirmed and guest notified.', 'qba-booking' ),
			'cancelled' => __( 'Booking cancelled and guest notified.', 'qba-booking' ),
			'deleted'   => __( 'Booking deleted.', 'qba-booking' ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Bookings', 'qba-booking' ); ?></h1>

			<?php if ( isset( $notices[ $msg ] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notices[ $msg ] ); ?></p></div>
			<?php endif; ?>

			<ul class="subsubsub">
				<li><a href="<?php echo esc_url( $base ); ?>" class="<?php echo '' === $status ? 'current' : ''; ?>"><?php esc_html_e( 'All', 'qba-booking' ); ?></a></li>
				<?php foreach ( QBA_DB::STATUSES as $s ) : ?>
					<li>| <a href="<?php echo esc_url( add_query_arg( 'status', $s, $base ) ); ?>" class="<?php echo $s === $status ? 'current' : ''; ?>"><?php echo esc_html( ucfirst( $s ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>

			<table class="wp-list-table widefat fixed striped" style="margin-top:12px">
				<thead>
					<tr>
						<th style="width:50px">#</th>
						<th><?php esc_html_e( 'Guest', 'qba-booking' ); ?></th>
						<th><?php esc_html_e( 'Room', 'qba-booking' ); ?></th>
						<th><?php esc_html_e( 'Stay', 'qba-booking' ); ?></th>
						<th style="width:60px"><?php esc_html_e( 'Guests', 'qba-booking' ); ?></th>
						<th style="width:90px"><?php esc_html_e( 'Status', 'qba-booking' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'qba-booking' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'No bookings yet.', 'qba-booking' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $r ) : ?>
					<tr>
						<td><?php echo esc_html( $r['id'] ); ?></td>
						<td>
							<strong><?php echo esc_html( $r['name'] ); ?></strong><br>
							<a href="mailto:<?php echo esc_attr( $r['email'] ); ?>"><?php echo esc_html( $r['email'] ); ?></a><br>
							<?php echo esc_html( $r['phone'] ); ?>
							<?php if ( $r['notes'] ) : ?>
								<br><em><?php echo esc_html( $r['notes'] ); ?></em>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $r['room_type'] ); ?></td>
						<td><?php echo esc_html( $r['check_in'] . ' → ' . $r['check_out'] ); ?></td>
						<td><?php echo esc_html( $r['guests'] ); ?></td>
						<td><?php echo esc_html( ucfirst( $r['status'] ) ); ?></td>
						<td>
							<?php if ( 'confirmed' !== $r['status'] ) : ?>
								<a href="<?php echo esc_url( self::action_url( $r['id'], 'confirmed' ) ); ?>"><?php esc_html_e( 'Confirm', 'qba-booking' ); ?></a> |
							<?php endif; ?>
							<?php if ( 'cancelled' !== $r['status'] ) : ?>
								<a href="<?php echo esc_url( self::action_url( $r['id'], 'cancelled' ) ); ?>"><?php esc_html_e( 'Cancel', 'qba-booking' ); ?></a> |
							<?php endif; ?>
							<a href="<?php echo esc_url( self::action_url( $r['id'], 'delete' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this booking permanently?', 'qba-booking' ) ); ?>');"><?php esc_html_e( 'Delete', 'qba-booking' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$pages = (int) ceil( $total / self::PER_PAGE );
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%', $status ? add_query_arg( 'status', $status, $base ) : $base ),
							'format'  => '',
							'current' => $paged,
							'total'   => $pages,
						)
					)
				);
				echo '</div></div>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * Nonce-protected URL for a status action.
	 */
	private static function action_url( $id, $do ) {
		$url = add_query_arg(
			array(
				'action'     => 'qba_update_status',
				'booking_id' => (int) $id,
				'do'         => $do,
			),
			admin_url( 'admin-post.php' )
		);

		return wp_nonce_url( $url, 'qba_status_' . (int) $id );
	}

	public static function handle_status() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'qba-booking' ), 403 );
		}

		$id = isset( $_GET['booking_id'] ) ? absint( $_GET['booking_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'qba_status_' . $id );

		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$booking = $id ? QBA_DB::get_booking( $id ) : null;

		if ( ! $booking ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
			exit;
		}

		if ( 'delete' === $do ) {
			QBA_DB::delete( $id );
			$msg = 'deleted';
		} elseif ( in_array( $do, array( 'confirmed', 'cancelled' ), true ) ) {
			QBA_DB::update_status( $id, $do );
			$booking['status'] = $do;
			QBA_Mailer::status_changed( $booking );
			$msg = $do;
		} else {
			$msg = '';
		}

		wp_safe_redirect( add_query_arg( 'qba_msg', $msg, admin_url( 'admin.php?page=' . self::SLUG ) ) );
		exit;
	}
}
