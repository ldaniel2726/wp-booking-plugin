<?php

function create_booking($data) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';
    
    $booking_time = sanitize_text_field($data['booking_time']);
    $service_id = intval($data['service_id']);
    
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE booking_time = %s AND service_id = %d",
        $booking_time,
        $service_id
    ));
    
    if ($existing > 0) {
        error_log('Booking creation failed: timeslot taken for ' . $booking_time);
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
}


function update_booking_status($booking_id, $status) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    $wpdb->update($table_name, array('status' => sanitize_text_field($status)), array('id' => intval($booking_id)));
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


function check_available_slots($service_id, $date) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    $booked_slots = $wpdb->get_col($wpdb->prepare("SELECT booking_time FROM $table_name WHERE service_id = %d AND DATE(booking_time) = %s", $service_id, $date));

    return $booked_slots;
}

function check_booked_slots($date) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';
    $booked_slots = $wpdb->get_col(
        $wpdb->prepare("SELECT booking_time FROM $table_name WHERE DATE(booking_time) = %s", $date)
    );
    return $booked_slots;
}

function get_available_time_slots($service_id = null, $date = null) {

    if (!$date) {
        return array();
    }

    $availability = get_option('booking_plugin_availability', array());
    
    $hungarian_days = array(
        'Monday'    => 'Hétfő',
        'Tuesday'   => 'Kedd',
        'Wednesday' => 'Szerda',
        'Thursday'  => 'Csütörtök',
        'Friday'    => 'Péntek',
        'Saturday'  => 'Szombat',
        'Sunday'    => 'Vasárnap'
    );
    $eng_day = date('l', strtotime($date));
    $day_of_week = isset($hungarian_days[$eng_day]) ? $hungarian_days[$eng_day] : $eng_day;

    if (
        empty($availability) ||
        !isset($availability[$day_of_week]) ||
        empty($availability[$day_of_week]['available'])
    ) {
        return array();
    }

    $start_time = $availability[$day_of_week]['start'];
    $end_time   = $availability[$day_of_week]['end'];

    $timezone = new DateTimeZone( get_option('timezone_string') ?: 'UTC' );

    $start_available = new DateTime($date . ' ' . $start_time, $timezone);
    $end_available   = new DateTime($date . ' ' . $end_time, $timezone);

    $min_booking = new DateTime('now', $timezone);
    $min_booking->modify('+48 hours');

    if ($start_available->format('Y-m-d') < $min_booking->format('Y-m-d')) {
        return array();
    }
    if ($start_available->format('Y-m-d') === $min_booking->format('Y-m-d') && $start_available < $min_booking) {
        $start_available = clone $min_booking;
    }

    $service_duration = 30;
    if ($service_id) {
        $services = bp_get_services();
        foreach ($services as $s) {
            if ($s->id == $service_id) {
                $service_duration = intval($s->duration);
                break;
            }
        }
    }

    $options = get_option('booking_plugin_options');
    $break_duration = isset($options['break_duration']) ? intval($options['break_duration']) : 0;
    $block_minutes = $service_duration + $break_duration;

    $slots = array();
    $current = clone $start_available;
    while (true) {
        $appointment_end = clone $current;
        $appointment_end->modify("+{$service_duration} minutes");

        if ($appointment_end > $end_available) {
            break;
        }

        $slots[] = $current->format('H:i');
        $current->modify("+{$block_minutes} minutes");
    }

    $booked_slots_raw = check_booked_slots($date);
    $booked_slots = array();
    if ($booked_slots_raw) {
        foreach ($booked_slots_raw as $booked_time) {
            $booked_slots[] = date('H:i', strtotime($booked_time));
        }
    }
    $available_slots = array_filter($slots, function($slot) use ($booked_slots) {
        return !in_array($slot, $booked_slots);
    });

    return array_values($available_slots);
}

function bp_get_booking($booking_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';
    return $wpdb->get_row( $wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $booking_id) );
}
?>