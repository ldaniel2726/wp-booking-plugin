<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function booking_plugin_send_reminders() {
    global $wpdb;
    $now = current_datetime();
    $table = $wpdb->prefix . 'bp_bookings';
    $rows = $wpdb->get_results( $wpdb->prepare(
        "SELECT id, user_email, booking_time FROM $table
         WHERE status = 'approved' AND reminder_sent = 0
         AND booking_time > %s AND booking_time <= %s ORDER BY booking_time, id",
        $now->format( 'Y-m-d H:i:s' ),
        $now->add( new DateInterval( 'PT25H' ) )->format( 'Y-m-d H:i:s' )
    ) );

    foreach ( (array) $rows as $booking ) {
        // A second cron worker may have selected the same rows.
        $claimed = $wpdb->update( $table, array( 'reminder_sent' => 1 ),
            array( 'id' => $booking->id, 'status' => 'approved', 'reminder_sent' => 0, 'booking_time' => $booking->booking_time ) );
        if ( 1 !== $claimed ) {
            continue;
        }
        $sent = false;
        try {
            $sent = send_booking_reminder_email( $booking->user_email, $booking );
        } finally {
            if ( ! $sent ) {
                $wpdb->update( $table, array( 'reminder_sent' => 0 ), array( 'id' => $booking->id, 'booking_time' => $booking->booking_time ) );
            }
        }
    }
}
add_action( 'booking_plugin_reminder_event', 'booking_plugin_send_reminders' );

if ( ! function_exists( 'send_booking_reminder_email' ) ) {
    function send_booking_reminder_email( $to, $booking ) {
        $message = "Kedves Ügyfelünk!\n\nHamarosan esedékes a foglalása.\n\nIdőpont: " . $booking->booking_time . "\n\nKöszönjük!";
        return wp_mail( $to, 'Emlékeztető: Közelgő foglalás', $message );
    }
}
