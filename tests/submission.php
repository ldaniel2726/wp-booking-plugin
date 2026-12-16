<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../includes/submission.php';
function is_email( $address ) { return filter_var( $address, FILTER_VALIDATE_EMAIL ); }

$request = array( 'name' => " O'Neil ", 'email' => 'guest@example.org', 'phone' => '+36 (30) 123-4567',
    'service' => '1', 'date' => $date, 'time' => '10:00' );
$data = bp_booking_request( $request );
check( "O'Neil" === $data['name'] && $data['booking_time'] === "$date 10:00:00", 'valid contact and local time' );
foreach ( array( 'name' => ' ', 'email' => 'bad', 'phone' => '.....', 'service' => '1x', 'date' => '2031-02-31', 'time' => array() ) as $key => $value ) {
    check( ! bp_booking_request( array( $key => $value ) + $request ), 'reject invalid ' . $key );
}
