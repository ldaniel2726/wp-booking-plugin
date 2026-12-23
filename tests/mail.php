<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../includes/email-notifications.php';
function esc_html( $text ) { return htmlspecialchars( $text ); }
function wp_mail( $to, $subject, $body, $headers ) {
    $GLOBALS['last_mail'] = array( $subject, $body );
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
function sanitize_textarea_field( $text ) { return trim( strip_tags( $text ) ); }
function wp_salt( $scheme ) { return 'sample'; }
function admin_url( $page ) { return 'https://example.org/' . $page; }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
require __DIR__ . '/../includes/cancel.php';
$options['bp_mail_templates'] = bp_clean_templates( array(
    'approved' => array( 'subject' => "Approved\r\nBcc: other", 'body' => "Hello {name}\n{time}" ),
    'rejected' => array( 'body' => ' ' ),
) );
$details['name'] = '<Guest>';
$details['id'] = 1;
send_user_acceptance_email( $details['email'], $details );
check( ! preg_match( '/[\r\n]/', $last_mail[0] ) && str_contains( $last_mail[1], 'Hello &lt;Guest&gt;' ), 'single-line subject and safe substitution' );
check( str_contains( $last_mail[1], 'bp_cancel' ) && str_contains( $last_mail[1], 'calendar.google.com' ), 'templates retain calendar and cancellation links' );
check( str_contains( bp_mail_copy( 'rejected', $details )[1], 'Sajnáljuk' ), 'blank template restores defaults' );
$id = book( 1, '09:00' );
$token = bp_ical_token( $id, $details['booking_time'], $details['email'] );
check( ! bp_ical_file( $id, $token ), 'pending appointment is private' );
bp_update_booking_status( $id, 'approved' );
check( ! bp_ical_file( $id, bp_cancel_token( $id, $details['booking_time'], $details['email'] ) ), 'tokens have separate scopes' );
$title = str_repeat( 'Á', 50 ) . ",;\nX-TEST:1";
$wpdb->db->prepare( 'UPDATE wp_bp_services SET name=?' )->execute( array( $title ) );
$file = bp_ical_file( $id, $token );
check( str_contains( $file, "DTSTART:20310106T080000Z\r\nDTEND:20310106T090000Z" ) && ! str_contains( $file, $details['email'] ), 'UTC appointment with no email' );
check( str_contains( $file, '\,\;\nX-TEST' ) && max( array_map( 'strlen', explode( "\r\n", $file ) ) ) <= 75 && preg_match( '//u', $file ), 'escape text and fold without splitting UTF-8' );
$now = new DateTimeImmutable( $details['booking_time'], wp_timezone() );
check( ! bp_ical_file( $id, $token ), 'calendar download expires at start' );
