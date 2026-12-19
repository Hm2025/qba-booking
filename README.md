# QBA Booking & Availability

A lightweight WordPress booking plugin with a **live availability check**, a **custom database table**, an **AJAX booking form** and a simple **admin dashboard**. Built with PHP, MySQL, JavaScript and CSS, with no external dependencies.

Suited to hotels, guesthouses, apartments, studios or any business that books limited units by date.

## Screenshots

![Booking success](screenshots/booking-success.png)
![Fully booked](screenshots/fully-booked.png)
![Admin bookings](screenshots/admin-bookings.png)
![Settings](screenshots/settings.png)

## Features

- `[qba_booking_form]` shortcode with room, dates, guests and contact details
- Live availability check while the visitor picks dates (AJAX, no page reload)
- Custom table `{prefix}qba_bookings` created on activation with `dbDelta`
- Room types and unit counts managed in **Bookings > Settings** (`Deluxe Room|3`)
- **Double-booking protection:** availability is re-checked inside a MySQL advisory lock (`GET_LOCK`) immediately before the insert
- Admin dashboard: filter by status, confirm, cancel or delete bookings
- Email to the guest and the admin on a new request, and to the guest on confirm or cancel
- Translation ready (`qba-booking` text domain)
- Clean uninstall (drops the table and options)

## Installation

1. Download this repo as a ZIP, or zip the `qba-booking` folder.
2. In WordPress go to **Plugins > Add New > Upload Plugin** and upload it.
3. Activate the plugin.
4. Go to **Bookings > Settings** and set your room types and notification email.
5. Add `[qba_booking_form]` to any page. To preselect a room: `[qba_booking_form room="Deluxe Room"]`.

Requires WordPress 5.8+ and PHP 7.4+.

## How availability works

A stay overlaps an existing booking when:

```
existing.check_in < new.check_out  AND  existing.check_out > new.check_in
```

The check-out day is free, so back-to-back stays do not clash. Only `pending` and `confirmed` bookings count; cancelled ones free the room.

```
Rooms left = capacity of the room type - overlapping active bookings
```

On submit, the plugin takes a named MySQL lock for that room type, re-runs the availability query, inserts the booking if a unit is still free, then releases the lock. Two visitors cannot take the last room at the same time.

## Security

- Nonces on every AJAX request and every admin action
- `manage_options` capability checks on all admin screens and actions
- Inputs sanitised with WordPress helpers; every query uses `$wpdb->prepare()` or `$wpdb->insert()`
- All output escaped (`esc_html`, `esc_attr`, `esc_url`, `esc_textarea`)
- Honeypot field and a simple per-IP rate limit (5 requests per 10 minutes)
- Date validation: real dates, not in the past, check-out after check-in, maximum stay length

## Hooks

| Hook | Type | Purpose |
|------|------|---------|
| `qba_booking_created` | action | Runs after a booking is saved. Args: `$booking_id`, `$booking` (array). Use it for CRM, payment or webhook integrations. |
| `qba_max_nights` | filter | Maximum nights per stay (default `30`). |
| `qba_max_guests` | filter | Maximum guests per booking (default `10`). |

Example:

```php
add_action( 'qba_booking_created', function ( $id, $booking ) {
	wp_remote_post( 'https://example.com/webhook', array(
		'body' => wp_json_encode( $booking ),
	) );
}, 10, 2 );
```

## File structure

```
qba-booking/
├── qba-booking.php              Plugin header and bootstrap
├── uninstall.php                Cleanup on delete
├── includes/
│   ├── class-qba-db.php         Table, installer and CRUD
│   ├── class-qba-availability.php  Date validation and overlap query
│   ├── class-qba-ajax.php       Check and submit endpoints
│   ├── class-qba-shortcode.php  Form markup and assets
│   ├── class-qba-admin.php      Dashboard and settings
│   └── class-qba-mailer.php     Email notifications
└── assets/
    ├── js/booking.js
    └── css/booking.css
```

## Roadmap

- Payment gateway integration (WooCommerce or Paystack)
- Per-night pricing and total calculation
- Calendar view in the admin
- CSV export

## License

GPL-2.0-or-later. Author: Aruna Isah.
