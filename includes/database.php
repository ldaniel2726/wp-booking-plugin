<?php



if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


function bp_create_custom_tables() {
    global $wpdb;

    $charset_collate = $wpdb->get_charset_collate();

    
    $services_table = $wpdb->prefix . 'bp_services';
    $sql_services = "CREATE TABLE IF NOT EXISTS $services_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        duration int NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    
    $bookings_table = $wpdb->prefix . 'bp_bookings';
    $sql_bookings = "CREATE TABLE IF NOT EXISTS $bookings_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        service_id mediumint(9) NOT NULL,
        user_name varchar(255) NOT NULL,
        user_email varchar(255) NOT NULL,
        phone varchar(30) DEFAULT '',
        booking_time datetime NOT NULL,
        status varchar(20) DEFAULT 'pending',
        PRIMARY KEY  (id),
        FOREIGN KEY (service_id) REFERENCES $services_table(id) ON DELETE CASCADE
    ) $charset_collate;";

    
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );

    
    dbDelta( $sql_services );
    dbDelta( $sql_bookings );
}


function bp_valid_service( $name, $duration ) {
    return is_string( $name ) && '' !== trim( $name ) && strlen( $name ) <= 255
        && false !== filter_var( $duration, FILTER_VALIDATE_INT, array(
            'options' => array( 'min_range' => 1, 'max_range' => 1440 ),
        ) );
}

function bp_add_service( $name, $duration ) {
    global $wpdb;
    if ( ! bp_valid_service( $name, $duration ) ) {
        return false;
    }
    $result = $wpdb->insert( $wpdb->prefix . 'bp_services', array(
        'name' => $name, 'duration' => (int) $duration,
    ) );
    return $result ? $wpdb->insert_id : false;
}

function bp_edit_service( $id, $name, $duration ) {
    if ( ! bp_valid_service( $name, $duration ) ) {
        return false;
    }
    return bp_with_calendar_lock( function () use ( $id, $name, $duration ) {
        global $wpdb;
        $table = $wpdb->prefix . 'bp_services';
        if ( ! $wpdb->get_row( $wpdb->prepare( "SELECT id FROM $table WHERE id = %d", $id ) ) ) {
            return false;
        }
        return false !== $wpdb->update( $table,
            array( 'name' => $name, 'duration' => (int) $duration ), array( 'id' => $id )
        );
    } );
}

function bp_get_services() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_services';

    return $wpdb->get_results( "SELECT * FROM $table_name" );
}

function bp_service_has_bookings( $id ) {
    global $wpdb;
    $row = $wpdb->get_row( $wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}bp_bookings WHERE service_id = %d LIMIT 1", $id
    ) );
    return $wpdb->last_error || $row;
}

function bp_delete_service( $id ) {
    return bp_with_calendar_lock( function () use ( $id ) {
        global $wpdb;
        if ( bp_service_has_bookings( $id ) ) {
            return false;
        }
        return $wpdb->delete( $wpdb->prefix . 'bp_services', array( 'id' => $id ) );
    } );
}


function bp_create_booking( $service_id, $user_name, $user_email, $booking_time ) {
    return create_booking( array(
        'service_id'   => $service_id,
        'name'         => $user_name,
        'email'        => $user_email,
        'phone'        => '',
        'booking_time' => $booking_time,
    ) );
}

function bp_get_bookings() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    return $wpdb->get_results( "SELECT * FROM $table_name" );
}

function bp_update_booking_status( $id, $status ) {
    if ( ! in_array( $status, array( 'approved', 'rejected', 'pending' ), true ) ) {
        return false;
    }
    return bp_with_calendar_lock( function () use ( $id, $status ) {
        global $wpdb;
        $booking = bp_get_booking( $id );
        if ( ! $booking || 'cancelled' === $booking->status ) return false;
        if ( 'rejected' !== $status ) {
            // Existing bookings can be approved inside the notice period.
            $time = $booking ? bp_parse_local_time( $booking->booking_time, 'Y-m-d H:i:s' ) : null;
            $calendar = $time ? bp_calendar( $booking->service_id, $time, $id ) : null;
            if ( ! $calendar || ! bp_slot_is_free( $time, $calendar ) ) {
                return false;
            }
        }
        return $wpdb->update(
            $wpdb->prefix . 'bp_bookings',
            array( 'status' => $status ),
            array( 'id' => $id )
        );
    } );
}
