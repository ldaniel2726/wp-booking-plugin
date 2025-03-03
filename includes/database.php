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


function bp_add_service( $name, $duration ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_services';

    $wpdb->insert( 
        $table_name, 
        array( 
            'name' => $name, 
            'duration' => $duration 
        ) 
    );

    return $wpdb->insert_id;
}

function bp_get_services() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_services';

    return $wpdb->get_results( "SELECT * FROM $table_name" );
}

function bp_delete_service( $id ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_services';

    return $wpdb->delete( $table_name, array( 'id' => $id ) );
}


function bp_create_booking( $service_id, $user_name, $user_email, $booking_time ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    $wpdb->insert( 
        $table_name, 
        array( 
            'service_id' => $service_id, 
            'user_name' => $user_name, 
            'user_email' => $user_email, 
            'booking_time' => $booking_time 
        ) 
    );

    return $wpdb->insert_id;
}

function bp_get_bookings() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    return $wpdb->get_results( "SELECT * FROM $table_name" );
}

function bp_update_booking_status( $id, $status ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bp_bookings';

    return $wpdb->update( 
        $table_name, 
        array( 'status' => $status ), 
        array( 'id' => $id ) 
    );
}

?>