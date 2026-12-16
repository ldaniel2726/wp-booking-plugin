<?php

require_once __DIR__ . '/availability.php';

function create_booking( $data ) {
    $time = bp_parse_local_time( $data['booking_time'], 'Y-m-d H:i:s' );
    if ( ! $time || '00' !== $time->format( 's' ) ) {
        return false;
    }

    return bp_with_calendar_lock( function () use ( $data, $time ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'bp_bookings';
        $service_id = (int) $data['service_id'];
        $booking_time = $time->format( 'Y-m-d H:i:s' );
        $slots = get_available_time_slots( $service_id, $time->format( 'Y-m-d' ) );
        if ( ! in_array( $time->format( 'H:i' ), $slots, true ) ) {
            return false;
        }

        $result = $wpdb->insert(
            $table_name,
            array(
                'service_id'   => $service_id,
                'user_name'    => sanitize_text_field($data['name']),
                'user_email'   => sanitize_email($data['email']),
                'phone'        => sanitize_text_field($data['phone']),
                'booking_time' => $booking_time,
                'status'       => 'pending'
            )
        );

        if ( false === $result ) {
            error_log( 'Booking insertion error: ' . $wpdb->last_error );
            return false;
        }

        return $wpdb->insert_id;
    } );
}

function update_booking_status( $booking_id, $status ) {
    return bp_update_booking_status( $booking_id, $status );
}

function delete_booking($booking_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    $wpdb->delete($table_name, array('id' => intval($booking_id)));
}


function get_all_bookings() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    return $wpdb->get_results("SELECT * FROM $table_name");
}


function get_bookings_by_status($status) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name WHERE status = %s", $status));
}


function bp_get_booking($booking_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';
    return $wpdb->get_row( $wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $booking_id) );
}
?>