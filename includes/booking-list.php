<?php
function bp_booking_labels() {
    return array( 'pending' => 'Függőben', 'approved' => 'Jóváhagyva', 'rejected' => 'Elutasítva', 'cancelled' => 'Ügyfél lemondta' );
}

function bp_booking_page( $status, $date, $page ) {
    global $wpdb;
    $table = $wpdb->prefix . 'bp_bookings';
    $conditions = array( '1=1' );
    $args = array();
    if ( isset( bp_booking_labels()[ $status ] ) ) {
        $conditions[] = 'b.status = %s';
        $args[] = $status;
    }
    $day = bp_parse_local_time( $date, 'Y-m-d' );
    if ( $day ) {
        $conditions[] = 'b.booking_time >= %s AND b.booking_time < %s';
        $args[] = $day->format( 'Y-m-d H:i:s' );
        $args[] = $day->modify( '+1 day' )->format( 'Y-m-d H:i:s' );
    }
    $where = implode( ' AND ', $conditions );
    $count = "SELECT COUNT(*) AS total FROM $table b WHERE $where";
    $row = $wpdb->get_row( $args ? $wpdb->prepare( $count, ...$args ) : $count );
    $pages = max( 1, (int) ceil( ( $row->total ?? 0 ) / 25 ) );
    $page = max( 1, min( $pages, (int) $page ) );
    $args[] = ( $page - 1 ) * 25;
    $bookings = $wpdb->get_results( $wpdb->prepare(
        "SELECT b.*, s.name AS service_name FROM $table b
         LEFT JOIN {$wpdb->prefix}bp_services s ON s.id = b.service_id
         WHERE $where ORDER BY b.booking_time ASC, b.id ASC LIMIT 25 OFFSET %d", ...$args
    ) );
    return compact( 'bookings', 'page', 'pages' );
}

function bp_booking_totals( $today ) {
    global $wpdb;
    return $wpdb->get_row( $wpdb->prepare(
        "SELECT COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending,
                COUNT(CASE WHEN status = 'approved' AND booking_time >= %s AND booking_time < %s THEN 1 END) AS today
         FROM {$wpdb->prefix}bp_bookings WHERE status IN ('pending', 'approved')",
        $today->format( 'Y-m-d 00:00:00' ), $today->modify( '+1 day' )->format( 'Y-m-d 00:00:00' )
    ) );
}
function bp_week_schedule( $day ) {
    global $wpdb;
    $start = $day->modify( 'monday this week' )->setTime( 0, 0 );
    $days = array();
    for ( $i = 0; $i < 7; ++$i ) {
        $days[ $start->modify( "+$i days" )->format( 'Y-m-d' ) ] = array();
    }
    $rows = $wpdb->get_results( $wpdb->prepare(
        "SELECT b.id, b.booking_time, b.status, b.user_name, s.name AS service
         FROM {$wpdb->prefix}bp_bookings b LEFT JOIN {$wpdb->prefix}bp_services s ON b.service_id = s.id
         WHERE b.booking_time >= %s AND b.booking_time < %s AND b.status IN ('pending','approved')
         ORDER BY b.booking_time, b.id",
        $start->format( 'Y-m-d H:i:s' ), $start->modify( '+7 days' )->format( 'Y-m-d H:i:s' )
    ) );
    foreach ( (array) $rows as $booking ) {
        $days[ substr( $booking->booking_time, 0, 10 ) ][] = $booking;
    }
    return $days;
}
function bp_monthly_report( $anchor ) {
    global $wpdb;
    $start = $anchor->modify( 'first day of this month' )->setTime( 0, 0 );
    return $wpdb->get_results( $wpdb->prepare(
        "SELECT b.service_id, s.name, COUNT(*) AS total,
            COUNT(CASE WHEN b.status = 'approved' THEN 1 END) AS approved,
            COUNT(CASE WHEN b.status = 'pending' THEN 1 END) AS pending,
            COUNT(CASE WHEN b.status = 'rejected' THEN 1 END) AS rejected,
            COUNT(CASE WHEN b.status = 'cancelled' THEN 1 END) AS cancelled
         FROM {$wpdb->prefix}bp_bookings b LEFT JOIN {$wpdb->prefix}bp_services s ON b.service_id = s.id
         WHERE b.booking_time >= %s AND b.booking_time < %s
         GROUP BY b.service_id, s.name ORDER BY total DESC, b.service_id",
        $start->format( 'Y-m-d H:i:s' ), $start->modify( '+1 month' )->format( 'Y-m-d H:i:s' )
    ) );
}
