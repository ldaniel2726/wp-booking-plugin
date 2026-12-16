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
