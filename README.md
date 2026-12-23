# Booking Plugin for WordPress

A Hungarian appointment form and admin dashboard for a business with one shared calendar. Visitors choose a service and a time. Staff approve or reject requests and the plugin sends email notifications.

## Install version 1.6

Open the latest successful [main build](https://github.com/ldaniel2726/wp-booking-plugin/actions/workflows/tests.yml?query=branch%3Amain) while signed in to GitHub. Download the **booking-plugin-install** artifact and extract it once. Upload the inner **booking-plugin-1.6.zip** to WordPress. If the artifact has expired, [build the ZIP locally](#build-an-installable-zip).

[Previous release (1.3)](https://github.com/ldaniel2726/wp-booking-plugin/releases/download/v1.3/booking-plugin-1.3.zip)

## Screenshots

The plugin views below use fictional appointments and sample services. WordPress themes may change the styling.

<img src="docs/form.png" alt="Booking form with contact fields, service selection, date and time" width="370">

![Admin view of approved, pending and rejected appointments](docs/admin.png)

## Set up a site

1. Upload the plugin ZIP under **Plugins → Add New → Upload Plugin** and activate **Booking Plugin**. Use WordPress 5.3 or later with MySQL or MariaDB supporting named locks.
2. Set the site timezone in WordPress. Add services and their durations in minutes under **Szolgáltatások**.
3. In **Beállítások**, enable each working day, set its opening and closing times and choose a break between appointments. Set the minimum notice (0–720 hours, default 48). Enter one closure date per line, for example `2031-01-06`. Closures stop new requests and keep existing bookings.
4. Insert the `[booking_form]` shortcode on the booking page. Create a confirmation page at `/booking-confirmation/` for the post-submit redirect.
5. Configure site email and WP-Cron. The hourly reminder task picks up approved appointments within 25 hours, including requests approved late. If WordPress rejects a send, the next run can retry before the appointment. Acceptance by the mail system does not guarantee delivery.
6. Exclude the booking page from long-lived HTML caches so its submission nonce and earliest date stay current.

## Managing bookings

The dashboard links to pending requests and today's approved appointments in the site timezone. Filter by day and status under **Foglalások Kezelése**. Each page shows up to 25 records. Services referenced by bookings, including rejected ones, cannot be deleted. Deleting a booking permanently removes its record.

The weekly calendar shows active appointments. The monthly report groups bookings by service and current status. Administrators can export the entire filtered list as a CSV containing personal information. Keep downloads private.

Set optional lunch hours on each working day. Use **Áthelyezés** to move an upcoming appointment to a free slot in the site timezone. This resets its reminder and sends the new time to the customer.

Approval messages include a Google Calendar draft, an iCalendar (.ics) download for Apple Calendar or Outlook, and a personal cancellation link. The download works until the approved appointment starts. A downloaded file is a snapshot. After a change, download the new event and check the previous entry in your calendar. Anyone holding that link can confirm cancellation before the appointment. Moving the appointment replaces the link. A cancellation releases the slot, keeps the record and emails staff. A customer must make a fresh request to rebook.

Under **Beállítások → Értesítések**, edit the subject and introductory text for new requests, approvals and rejections. Use `{name}` and `{time}` in the body. Blank fields restore defaults. Booking facts and action links are appended separately.

## Availability rules

All services share one calendar. A pending or approved appointment occupies the full service duration plus the configured break. Rejected requests release their time. With no break, a booking from 09:00 to 10:00 permits a new start at 10:00. A 09:30 start would overlap.

The [slot generator](includes/availability.php) starts at opening time and advances by the selected service duration plus the break. Each service must finish by closing time. The default 48 hours are measured in elapsed time across daylight saving changes. Approving an existing request checks conflicts again without imposing another notice period.

The plugin stores services in `{prefix}bp_services` and appointments in `{prefix}bp_bookings`. Availability uses the current service durations and break setting. Review upcoming appointments before changing these settings. Each write that reserves a slot rechecks availability under a MySQL advisory lock shared by the site.

## Test locally

Run the regression suite with PHP CLI and PDO SQLite. CI runs PHP 8.2 and 8.4.

```sh
sh tests/run.sh
```

The tests cover availability, closures, settings, service history, forms, dashboard queries and email retries. They use an in-memory database, a fixed clock and stand-ins for WordPress and the advisory lock. To verify the complete flow on a test site, open the same slot in two tabs, book it in one and submit the stale form in the other. Only one request should be saved. Reject it, reserve the time again, then verify that the original request cannot be approved over the replacement.

## Build an installable ZIP

Run `./scripts/package.sh` from a Git checkout to package the committed version. Pass a tag or commit as the first argument to build a specific revision. The archive in `dist/` contains the plugin files under a single `booking-plugin/` directory.
### WordPress integration

The wordpress job creates a fresh WordPress install with MySQL 8.4 and WP-CLI. It activates the packaged plugin, exercises the appointment lifecycle with intercepted mail, and checks cron cleanup after deactivation. The fixture writes test data and is intended only for the disposable CI database.
