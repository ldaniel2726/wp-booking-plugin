<?php

function bp_booking_request( $input ) {
    foreach ( array( 'name', 'email', 'phone', 'service', 'date', 'time' ) as $key ) {
        if ( ! isset( $input[ $key ] ) || ! is_string( $input[ $key ] ) ) {
            return null;
        }
    }
    $name = trim( sanitize_text_field( $input['name'] ) );
    $email = trim( $input['email'] );
    $phone = trim( $input['phone'] );
    $service = filter_var( $input['service'], FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
    $when = $input['date'] . ' ' . $input['time'];
    if ( '' === $name || strlen( $name ) > 255 || ! is_email( $email ) || strlen( $email ) > 255
        || ! preg_match( '/^[+0-9(). -]{5,30}$/D', $phone ) || strlen( preg_replace( '/\D/', '', $phone ) ) < 5
        || ! $service || ! preg_match( '/^\d{4}-\d\d-\d\d \d\d:\d\d$/D', $when )
        || ! bp_parse_local_time( $when, 'Y-m-d H:i' ) ) {
        return null;
    }
    return array(
        'name' => $name, 'email' => $email, 'phone' => $phone,
        'service_id' => $service, 'booking_time' => $when . ':00',
    );
}
