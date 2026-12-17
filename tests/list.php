<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../includes/booking-list.php';
$wpdb->db->exec( "ALTER TABLE wp_bp_services ADD name TEXT; UPDATE wp_bp_services SET name='Consultation'" );
for ( $i = 1; $i <= 26; ++$i ) {
    $wpdb->db->exec( "INSERT INTO wp_bp_bookings (service_id, booking_time, status) VALUES (1,'$date 09:00:00','approved')" );
}
$wpdb->db->exec( "INSERT INTO wp_bp_bookings (service_id, booking_time, status) VALUES
    (1,'$date 00:00:00','pending'), (1,'2031-01-07 00:00:00','pending')" );
$first = bp_booking_page( 'approved', $date, 1 );
$last = bp_booking_page( 'approved', $date, 99 );
check( count( $first['bookings'] ) === 25 && $last['page'] === 2, 'page size and upper bound' );
check( 26 === $last['bookings'][0]->id && 'Consultation' === $last['bookings'][0]->service_name, 'stable tie break and service name' );
check( 1 === count( bp_booking_page( 'pending', $date, 1 )['bookings'] ), 'combined filter excludes next midnight' );
check( 2 === count( bp_booking_page( 'pending', '', 1 )['bookings'] ), 'status across dates' );
$today = new DateTimeImmutable( "$date 15:00", wp_timezone() );
$totals = bp_booking_totals( $today );
check( 2 === (int) $totals->pending && 26 === (int) $totals->today, 'dashboard totals match all pages' );
check( 0 === (int) bp_booking_totals( $today->modify( '+1 day' ) )->today, 'approved total resets at local midnight' );
$wpdb->db->exec( "INSERT INTO wp_bp_bookings (service_id, booking_time, status) VALUES
    (1,'2031-01-13 00:00:00','approved'), (1,'2031-01-06 09:00:00','rejected')" );
$week = bp_week_schedule( $today->modify( '+6 days' ) );
check( 7 === count( $week ) && 27 === count( $week[$date] ) && ! isset( $week['2031-01-13'] ), 'weekly calendar shows active slots through Sunday' );
check( 0 === count( bp_week_schedule( $now )['2031-01-01'] ) && isset( bp_week_schedule( $now )['2030-12-30'] ), 'calendar crosses the year boundary' );
require __DIR__ . '/../includes/export.php';
$wpdb->db->exec( "UPDATE wp_bp_bookings SET user_name=' =1+1', phone='+36', user_email='a;b' WHERE id=1" );
$csv = fopen( 'php://temp', 'w+' );
bp_write_csv( $csv, 'approved', $date );
rewind( $csv );
$lines = array();
while ( false !== ( $line = fgetcsv( $csv, 0, ';', '"', '' ) ) ) $lines[] = $line;
check( 27 === count( $lines ) && '26' === $lines[26][0], 'export spans filtered pages' );
check( "' =1+1" === $lines[1][4] && "'+36" === $lines[1][6] && 'a;b' === $lines[1][5], 'escape formulas and round-trip separators' );
$wpdb->db->exec( "INSERT INTO wp_bp_bookings (service_id, booking_time, status) VALUES
    (2,'2031-02-01 00:00:00','approved'), (2,'2031-01-31 23:59:59','cancelled')" );
$report = bp_monthly_report( $today );
check( 2 === count( $report ) && 30 === (int) $report[0]->total && 1 === (int) $report[0]->rejected, 'report counts service totals' );
check( 1 === (int) $report[1]->cancelled && 0 === (int) $report[1]->approved, 'month boundary separates cancelled and approved bookings' );
