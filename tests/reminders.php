<?php
require __DIR__ . '/bootstrap.php';
function add_action() {}
require __DIR__ . '/../booking-plugin-reminders.php';

class ReminderDatabase extends TestDatabase {
    function update( $table, $data, $where ) {
        $conditions = implode( ' AND ', array_map( function ( $key ) { return "$key = ?"; }, array_keys( $where ) ) );
        $query = $this->db->prepare( "UPDATE $table SET reminder_sent = ? WHERE $conditions" );
        $query->execute( array_merge( array_values( $data ), array_values( $where ) ) );
        return $query->rowCount();
    }
}

function wp_mail( $to, $subject, $body ) {
    global $attempts;
    ++$attempts;
    booking_plugin_send_reminders(); // Another worker runs during delivery.
    return $attempts > 1;
}

$wpdb = new ReminderDatabase();
$attempts = 0;
$wpdb->db->exec( "ALTER TABLE wp_bp_bookings ADD reminder_sent INTEGER DEFAULT 0;
    INSERT INTO wp_bp_bookings (status, booking_time) VALUES
    ('approved','2031-01-01 09:00:00'), ('approved','2031-01-01 15:00:00'),
    ('pending','2031-01-01 16:00:00'), ('approved','2031-01-02 10:01:00')" );
booking_plugin_send_reminders();
check( 1 === $attempts, 'only upcoming approved visits inside 25 hours are claimed' );
booking_plugin_send_reminders();
booking_plugin_send_reminders();
check( 2 === $attempts, 'failed mail retries once and success stops subsequent sends' );
