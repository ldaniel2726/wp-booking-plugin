<?php
function bp_booking_labels() {
    return array( 'pending' => 'Függőben', 'approved' => 'Jóváhagyva', 'rejected' => 'Elutasítva' );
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
