# Booking Plugin for WordPress

A Hungarian appointment form and admin dashboard for a business with one shared calendar. Visitors choose a service and a time. Staff approve or reject requests and the plugin sends email notifications.

[Download the installable ZIP](https://github.com/ldaniel2726/wp-booking-plugin/releases/latest/download/booking-plugin-1.3.zip)

## Screenshots

The plugin views below use fictional appointments and sample services. WordPress themes may change the styling.

<img src="docs/form.png" alt="Booking form with contact fields, service selection, date and time" width="370">

![Admin view of approved, pending and rejected appointments](docs/admin.png)

## Set up a site

1. Upload the release ZIP under **Plugins → Add New → Upload Plugin** and activate **Booking Plugin**. Use WordPress 5.3 or later with MySQL or MariaDB supporting named locks.
2. Set the site timezone in WordPress. Add services and their durations in minutes under **Szolgáltatások**.
3. In **Beállítások**, enable each working day, set its opening and closing times and choose a break between appointments.
4. Insert the `[booking_form]` shortcode on the booking page. Create a confirmation page at `/booking-confirmation/` for the post-submit redirect.
5. Configure site email and WP-Cron for notifications and reminders.

## Availability rules

All services share one calendar. A pending or approved appointment occupies the full service duration plus the configured break. Rejected requests release their time. With no break, a booking from 09:00 to 10:00 permits a new start at 10:00. A 09:30 start would overlap.

The [slot generator](includes/availability.php) starts at opening time and advances by the selected service duration plus the break. Each service must finish by closing time. New bookings require 48 hours of notice in the site timezone. Approving an existing request checks conflicts again without imposing another notice period.

The plugin stores services in `{prefix}bp_services` and appointments in `{prefix}bp_bookings`. Availability uses the current service durations and break setting. Review upcoming appointments before changing these settings. Each write that reserves a slot rechecks availability under a MySQL advisory lock shared by the site.

## Test locally

Run the regression suite with PHP CLI and PDO SQLite.

```sh
php tests/availability.php
```

The tests use an in-memory database, a fixed clock and stand-ins for WordPress and the advisory lock. To verify the complete flow on a test site, open the same slot in two tabs, book it in one and submit the stale form in the other. Only one request should be saved. Reject it, reserve the time again, then verify that the original request cannot be approved over the replacement.

## Build an installable ZIP

Run `./scripts/package.sh` from a Git checkout to package the committed version. Pass a tag or commit as the first argument to build a specific revision. The archive in `dist/` contains the plugin files under a single `booking-plugin/` directory.
