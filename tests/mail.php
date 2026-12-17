<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../includes/email-notifications.php';
function esc_html( $text ) { return htmlspecialchars( $text ); }
function wp_mail( $to, $subject, $body, $headers ) {
    check( array( 'Content-Type: text/html; charset=UTF-8' ) === $headers, 'use the configured sender' );
    check( false !== strpos( $body, 'A &amp; B' ), 'include escaped service name' );
    return true;
}
$wpdb->db->exec( "ALTER TABLE wp_bp_services ADD name TEXT; UPDATE wp_bp_services SET name='A & B'" );
$options['admin_email'] = 'staff@example.org';
$details = array( 'name' => 'Guest', 'phone' => '12345', 'email' => 'test@example.org',
    'service_id' => 1, 'booking_time' => "$date 09:00:00" );
send_admin_notification( $details );
send_user_acceptance_email( $details['email'], $details );
send_user_decline_email( $details['email'], $details );
function esc_url( $url ) { return htmlspecialchars( $url ); }
parse_str( parse_url( bp_calendar_link( 1, "$date 09:00:00" ), PHP_URL_QUERY ), $winter );
parse_str( parse_url( bp_calendar_link( 2, '2031-07-01 09:00:00' ), PHP_URL_QUERY ), $summer );
check( '20310106T080000Z/20310106T090000Z' === $winter['dates'] && 'A & B' === $winter['text'], 'winter calendar time and title' );
check( '20310701T070000Z/20310701T073000Z' === $summer['dates'], 'summer offset and service length' );
check( '' === bp_calendar_link( 3, "$date 09:00:00" ), 'invalid duration has no calendar link' );
