<?php
require_once __DIR__ . '/mail-templates.php';
require_once __DIR__ . '/ical.php';
function bp_notification_service( $id ) {
    global $wpdb;
    $service = $wpdb->get_row( $wpdb->prepare(
        "SELECT name FROM {$wpdb->prefix}bp_services WHERE id = %d", $id
    ) );
    return '<p><strong>Szolgáltatás:</strong> ' . esc_html( $service ? $service->name : '#' . (int) $id ) . '</p>';
}

function send_admin_notification($booking_details) {
    $admin_email = get_option('admin_email');
    list( $subject, $message ) = bp_mail_copy( 'new', $booking_details );
    $message .= '<p><strong>Név:</strong> ' . esc_html($booking_details['name']) . '</p>';
    $message .= '<p><strong>Email cím:</strong> ' . esc_html($booking_details['email']) . '</p>';
    $message .= '<p><strong>Telefonszám:</strong> ' . esc_html($booking_details['phone']) . '</p>';
    $message .= bp_notification_service( $booking_details['service_id'] );
    $message .= '<p><strong>Foglalás ideje:</strong> ' . esc_html($booking_details['booking_time']) . '</p>';

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
    );
    return wp_mail($admin_email, $subject, $message, $headers);
}

function send_user_acceptance_email($user_email, $booking_details) {
    list( $subject, $message ) = bp_mail_copy( 'approved', $booking_details );
    $message .= bp_notification_service( $booking_details['service_id'] );
    $message .= '<p><strong>Foglalás ideje:</strong> ' . esc_html($booking_details['booking_time']) . '</p>';
    $calendar_url = bp_calendar_link( $booking_details['service_id'], $booking_details['booking_time'] );
    if ( $calendar_url ) {
        $message .= '<p><a href="' . esc_url( $calendar_url ) . '">Hozzáadás a Google Naptárhoz</a></p>';
    }
    if ( ! empty( $booking_details['id'] ) ) {
        $ics = bp_ical_link( $booking_details['id'], $booking_details['booking_time'], $user_email );
        $message .= '<p><a href="' . esc_url( $ics ) . '">Apple Calendar / Outlook (.ics)</a></p>';
        $url = bp_cancel_link( $booking_details['id'], $booking_details['booking_time'], $user_email );
        $message .= '<p><a href="' . esc_url( $url ) . '">Foglalás lemondása</a></p>';
    }

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
    );
    return wp_mail($user_email, $subject, $message, $headers);
}

function send_user_decline_email($user_email, $booking_details) {
    list( $subject, $message ) = bp_mail_copy( 'rejected', $booking_details );
    $message .= bp_notification_service( $booking_details['service_id'] );
    $message .= '<p><strong>Foglalás ideje:</strong> ' . esc_html($booking_details['booking_time']) . '</p>';

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
    );
    return wp_mail($user_email, $subject, $message, $headers);
}
function bp_event_data( $service_id, $time ) {
    global $wpdb;
    $service = $wpdb->get_row( $wpdb->prepare(
        "SELECT name, duration FROM {$wpdb->prefix}bp_services WHERE id = %d", $service_id
    ) );
    $local = bp_parse_local_time( $time, 'Y-m-d H:i:s' );
    if ( ! $local || ! $service || $service->duration < 1 || $service->duration > 1440 ) return '';
    $start = $local->setTimezone( new DateTimeZone( 'UTC' ) );
    $end = $start->add( new DateInterval( 'PT' . (int) $service->duration . 'M' ) );
    return array( $service->name, $start->format( 'Ymd\THis\Z' ), $end->format( 'Ymd\THis\Z' ) );
}

function bp_calendar_link( $service_id, $time ) {
    $data = bp_event_data( $service_id, $time );
    if ( ! $data ) return '';
    list( $name, $start, $end ) = $data;
    return 'https://calendar.google.com/calendar/render?' . http_build_query( array(
        'action' => 'TEMPLATE',
        'text' => $name,
        'dates' => $start . '/' . $end,
    ), '', '&', PHP_QUERY_RFC3986 );
}
