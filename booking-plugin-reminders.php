<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


function booking_plugin_send_reminders() {
    global $wpdb;
    $now = current_time( 'mysql' );

    $from = date( 'Y-m-d H:i:s', strtotime( '+23 hours', strtotime( $now ) ) );
    $to   = date( 'Y-m-d H:i:s', strtotime( '+25 hours', strtotime( $now ) ) );

    $query = $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}bp_bookings 
         WHERE status = %s
         AND reminder_sent = 0
         AND booking_time BETWEEN %s AND %s",
         'approved',
         $from,
         $to
    );
    $bookings = $wpdb->get_results( $query );

    if ( $bookings ) {
        foreach ( $bookings as $booking ) {
            
            send_booking_reminder_email( $booking->user_email, $booking );
            
            $wpdb->update(
                $wpdb->prefix . 'bp_bookings',
                [ 'reminder_sent' => 1 ],
                [ 'id' => $booking->id ]
            );
        }
    }
}
add_action( 'booking_plugin_reminder_event', 'booking_plugin_send_reminders' );


if ( ! function_exists( 'send_booking_reminder_email' ) ) {
    function send_booking_reminder_email( $to, $booking ) {
        $subject = 'Emlékeztető: Közelgő foglalás';
        $message = "Kedves Ügyfelünk,\n\nEz egy emlékeztető, hogy a foglalása hamarosan esedékes:\n\n" .
                   "Időpont: " . $booking->booking_time . "\n\nKöszönjük!";
                   
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Lélekutazás <wordpress@lelekutazas.hu>',
        );
        wp_mail( $to, $subject, $message, $headers );
    }
}
?>