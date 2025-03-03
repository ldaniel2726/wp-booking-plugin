<?php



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

function get_available_time_slots($service_id = null, $date = null) {
    
    if (!$date) {
        return array();
    }
    
    
    $options = get_option('booking_plugin_options');
    $time_slots_config = isset($options['time_slots']) ? $options['time_slots'] : '';
    
    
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
    
    
    $day_of_week = date('l', strtotime($date));
    if (!isset($available_hours[$day_of_week])) {
        return array();
    }
    
    
    $timezone = new DateTimeZone( get_option('timezone_string') ?: 'UTC' );
    
    
    $start_available = new DateTime($date . ' ' . $available_hours[$day_of_week]['start'], $timezone);
    $end_available   = new DateTime($date . ' ' . $available_hours[$day_of_week]['end'], $timezone);
    
    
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
    
    return $slots;
}

function bp_get_booking($booking_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';
    return $wpdb->get_row( $wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $booking_id) );
}
?>