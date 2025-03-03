<?php
// booking-functions.php

// Function to create a new booking
function create_booking($data) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    $result = $wpdb->insert(
        $table_name,
        array(
            'service_id'   => intval($data['service_id']),
            'user_name'    => sanitize_text_field($data['name']),
            'user_email'   => sanitize_email($data['email']),
            'phone'        => sanitize_text_field($data['phone']),
            'booking_time' => sanitize_text_field($data['booking_time']),
            'status'       => 'pending'
        )
    );

    if ( false === $result ) {
        error_log( 'Booking insertion error: ' . $wpdb->last_error );
        return false;
    }

    return $wpdb->insert_id;
}

// Function to update a booking status
function update_booking_status($booking_id, $status) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    $wpdb->update($table_name, array('status' => sanitize_text_field($status)), array('id' => intval($booking_id)));
}

// Function to delete a booking
function delete_booking($booking_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    $wpdb->delete($table_name, array('id' => intval($booking_id)));
}

// Function to get all bookings
function get_all_bookings() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    return $wpdb->get_results("SELECT * FROM $table_name");
}

// Function to get bookings by status
function get_bookings_by_status($status) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name WHERE status = %s", $status));
}

// Function to check available time slots
function check_available_slots($service_id, $date) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    $booked_slots = $wpdb->get_col($wpdb->prepare("SELECT booking_time FROM $table_name WHERE service_id = %d AND DATE(booking_time) = %s", $service_id, $date));

    return $booked_slots;
}

function get_available_time_slots($service_id = null, $date = null) {
    // If no date is provided, return an empty array
    if (!$date) {
        return array();
    }
    
    // Retrieve admin options
    $options = get_option('booking_plugin_options');
    $time_slots_config = isset($options['time_slots']) ? $options['time_slots'] : '';
    
    // Determine available hours for the day. Admin format: "Monday 09:00-17:00"
    $available_hours = array();
    if (!empty($time_slots_config)) {
        $rules = explode(',', $time_slots_config);
        foreach ($rules as $rule) {
            $rule = trim($rule);
            if (preg_match('/^(\w+)\s+(\d{1,2}:\d{2})-(\d{1,2}:\d{2})$/', $rule, $matches)) {
                $day = $matches[1];
                $available_hours[$day] = array(
                    'start' => $matches[2],
                    'end'   => $matches[3],
                );
            }
        }
    }
    // Fallback default hours if no configuration is provided
    if (empty($available_hours)) {
        $available_hours = array(
            'Monday'    => array('start' => '09:00', 'end' => '17:00'),
            'Tuesday'   => array('start' => '09:00', 'end' => '17:00'),
            'Wednesday' => array('start' => '09:00', 'end' => '17:00'),
            'Thursday'  => array('start' => '09:00', 'end' => '17:00'),
            'Friday'    => array('start' => '09:00', 'end' => '17:00'),
            'Saturday'  => array('start' => '10:00', 'end' => '15:00'),
            'Sunday'    => array('start' => '10:00', 'end' => '15:00'),
        );
    }
    
    // Determine the day name for the given date
    $day_of_week = date('l', strtotime($date));
    if (!isset($available_hours[$day_of_week])) {
        return array();
    }
    
    // Set the timezone using WordPress setting or fallback to UTC
    $timezone = new DateTimeZone( get_option('timezone_string') ?: 'UTC' );
    
    // Set the available start and end times for the day
    $start_available = new DateTime($date . ' ' . $available_hours[$day_of_week]['start'], $timezone);
    $end_available   = new DateTime($date . ' ' . $available_hours[$day_of_week]['end'], $timezone);
    
    // Get the service duration (in minutes). If no service provided, return candidate slots every 30 minutes.
    $service_duration = 30; // default duration if service is not provided
    if ($service_id) {
        $services = bp_get_services();
        foreach ($services as $s) {
            if ($s->id == $service_id) {
                $service_duration = intval($s->duration);
                break;
            }
        }
    }
    
    // Get the break duration (in minutes) from admin options, default to 0 if not set
    $break_duration = isset($options['break_duration']) ? intval($options['break_duration']) : 0;
    $block_minutes = $service_duration + $break_duration;
    
    // Loop from the available start time. Each appointment lasts for $service_duration 
    // and has a following break of $break_duration minutes.
    $slots = array();
    $current = clone $start_available;
    while (true) {
        // Calculate when the current appointment would end.
        $appointment_end = clone $current;
        $appointment_end->modify("+{$service_duration} minutes");
        
        // If the appointment end time is after available hours, break the loop.
        if ($appointment_end > $end_available) {
            break;
        }
        // Add the candidate slot (start time) to the list.
        $slots[] = $current->format('H:i');
        
        // Move current pointer by the total block time (duration + break)
        $current->modify("+{$block_minutes} minutes");
    }
    
    return $slots;
}

function bp_get_booking($booking_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';
    return $wpdb->get_row( $wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $booking_id) );
}
?>