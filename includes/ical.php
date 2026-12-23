<?php
defined( 'ABSPATH' ) || exit;

function bp_ical_token( $id, $time, $email ) {
    global $wpdb;
    return hash_hmac( 'sha256', implode( '|', array( 'bp-ical', $wpdb->prefix, (int) $id, $time, $email ) ), wp_salt( 'auth' ) );
}

function bp_ical_link( $id, $time, $email ) {
    return add_query_arg( array( 'action' => 'bp_ical', 'id' => (int) $id,
        'token' => bp_ical_token( $id, $time, $email ) ), admin_url( 'admin-post.php' ) );
}

// RFC 5545 folds lines at 75 octets, including the continuation space.
function bp_ical_fold( $line ) {
    $result = '';
    $length = 0;
    foreach ( preg_split( '//u', $line, -1, PREG_SPLIT_NO_EMPTY ) as $char ) {
        if ( $length + strlen( $char ) > 75 ) {
            $result .= "\r\n ";
            $length = 1;
        }
        $result .= $char;
        $length += strlen( $char );
    }
    return $result;
}

function bp_ical_file( $id, $token ) {
    global $wpdb;
    $row = bp_get_booking( $id );
    if ( ! $row || 'approved' !== $row->status || ! is_string( $token )
        || ! hash_equals( bp_ical_token( $id, $row->booking_time, $row->user_email ), $token ) ) return '';
    $data = bp_event_data( $row->service_id, $row->booking_time );
    if ( ! $data ) return '';
    list( $name, $start, $end ) = $data;
    $now = current_datetime()->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Ymd\THis\Z' );
    if ( $start <= $now ) return '';
    $title = strtr( $name, array( '\\' => '\\\\', ',' => '\,', ';' => '\;', "\r\n" => '\n', "\r" => '\n', "\n" => '\n' ) );
    $uid = hash( 'sha256', admin_url( '/' ) . '|' . $wpdb->prefix . '|' . (int) $id );
    $lines = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Booking Plugin//Appointments//HU',
        'BEGIN:VEVENT', 'UID:' . $uid, 'DTSTAMP:' . $now, 'DTSTART:' . $start, 'DTEND:' . $end,
        'SUMMARY:' . $title, 'END:VEVENT', 'END:VCALENDAR' );
    return implode( "\r\n", array_map( 'bp_ical_fold', $lines ) ) . "\r\n";
}

function bp_ical_download() {
    nocache_headers();
    header( 'Referrer-Policy: no-referrer' );
    $file = bp_ical_file( absint( $_GET['id'] ?? 0 ), $_GET['token'] ?? '' );
    if ( ! $file ) wp_die( 'A naptárhivatkozás már nem érvényes.', '', array( 'response' => 404 ) );
    header( 'Content-Type: text/calendar; charset=UTF-8' );
    header( 'Content-Disposition: attachment; filename="booking.ics"' );
    echo $file;
    exit;
}
