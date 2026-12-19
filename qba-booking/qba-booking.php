<?php
/**
 * Plugin Name:       QBA Booking & Availability
 * Plugin URI:        https://github.com/Hm2025/qba-booking
 * Description:       A lightweight booking plugin with a live availability check, a custom database table, an AJAX booking form and a simple admin dashboard.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Aruna Isah
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       qba-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QBA_VERSION', '1.0.0' );
define( 'QBA_FILE', __FILE__ );
define( 'QBA_DIR', plugin_dir_path( __FILE__ ) );
define( 'QBA_URL', plugin_dir_url( __FILE__ ) );

require_once QBA_DIR . 'includes/class-qba-db.php';
require_once QBA_DIR . 'includes/class-qba-availability.php';
require_once QBA_DIR . 'includes/class-qba-mailer.php';
require_once QBA_DIR . 'includes/class-qba-ajax.php';
require_once QBA_DIR . 'includes/class-qba-shortcode.php';
require_once QBA_DIR . 'includes/class-qba-admin.php';

register_activation_hook( QBA_FILE, array( 'QBA_DB', 'install' ) );

/**
 * Boot the plugin.
 */
function qba_booking_init() {
	QBA_DB::maybe_upgrade();
	QBA_Shortcode::init();
	QBA_Ajax::init();

	if ( is_admin() ) {
		QBA_Admin::init();
	}
}
add_action( 'plugins_loaded', 'qba_booking_init' );
