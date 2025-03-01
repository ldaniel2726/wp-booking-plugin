<?php
// booking-functions.php

// Function to create a new booking
function create_booking($data) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    $wpdb->insert($table_name, array(
        'name' => sanitize_text_field($data['name']),
        'email' => sanitize_email($data['email']),
        'service_id' => intval($data['service_id']),
        'booking_time' => sanitize_text_field($data['booking_time']),
        'status' => 'pending'
    ));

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
    // Get admin defined available hours from options
    $options = get_option('booking_plugin_options');
    $time_slots_config = isset($options['time_slots']) ? $options['time_slots'] : '';
    $available_hours = array();

    if (!empty($time_slots_config)) {
        // Expecting format like "Monday 12:00-18:00, Friday 11:00-17:00"
        $rules = explode(',', $time_slots_config);
        foreach ($rules as $rule) {
            $rule = trim($rule);
            if (preg_match('/^(\w+)\s+(\d{1,2}:\d{2})-(\d{1,2}:\d{2})$/', $rule, $matches)) {
                $day = $matches[1]; // e.g. Monday
                $available_hours[$day] = array(
                    'start' => $matches[2],
                    'end'   => $matches[3],
                );
            }
        }
    } else {
        // Fallback: default available hours for every day
        $available_hours = array(
            'Monday'    => array('start' => '12:00', 'end' => '13:00'),
            'Tuesday'   => array('start' => '12:00', 'end' => '13:00'),
            'Wednesday' => array('start' => '12:00', 'end' => '13:00'),
            'Thursday'  => array('start' => '12:00', 'end' => '13:00'),
            'Friday'    => array('start' => '12:00', 'end' => '13:00'),
            'Saturday'  => array('start' => '12:00', 'end' => '13:00'),
            'Sunday'    => array('start' => '12:00', 'end' => '13:00'),
        );
    }

    // If no date provided, return an empty array
    if (!$date) {
        return array();
    }

    // Determine day of the week (e.g. "Monday")
    $day_of_week = date('l', strtotime($date));
    if (!isset($available_hours[$day_of_week])) {
        return array();
    }

    $start_time = $available_hours[$day_of_week]['start'];
    $end_time   = $available_hours[$day_of_week]['end'];

    $start = new DateTime($date . ' ' . $start_time);
    $end   = new DateTime($date . ' ' . $end_time);

    // Generate half‑hour time slots between start and end
    $slots = array();
    while ($start < $end) {
        $slots[] = $start->format('H:i');
        $start->modify('+30 minutes');
    }

    // If a service is provided, filter out slots that conflict with previous bookings and breaks.
    if ($service_id) {
        // Retrieve all bookings for the given service and date
        global $wpdb;
        $table_name = $wpdb->prefix . 'bp_bookings';
        $bookings = $wpdb->get_results($wpdb->prepare("SELECT booking_time FROM $table_name WHERE service_id = %d AND DATE(booking_time) = %s", $service_id, $date));

        // Get the service duration from the services table
        $service_duration = 0;
        $services = bp_get_services();
        foreach ($services as $s) {
            if ($s->id == $service_id) {
                $service_duration = intval($s->duration);
                break;
            }
        }

        // Get break duration from settings (in minutes)
        $break_duration = isset($options['break_duration']) ? intval($options['break_duration']) : 0;
        $block_minutes = $service_duration + $break_duration;

        // Filter out candidate slots that conflict with a booked appointment plus break
        foreach ($slots as $key => $slot) {
            $candidate = new DateTime($date . ' ' . $slot);
            foreach ($bookings as $b) {
                $bookingStart = new DateTime($b->booking_time);
                $blockedEnd = clone $bookingStart;
                $blockedEnd->modify("+{$block_minutes} minutes");
                if ($candidate >= $bookingStart && $candidate < $blockedEnd) {
                    unset($slots[$key]);
                    break;
                }
            }
        }
        // Reset array keys
        $slots = array_values($slots);
    }

    return $slots;
}
?>