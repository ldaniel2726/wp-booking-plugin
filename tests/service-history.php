<?php
require __DIR__ . '/bootstrap.php';

$id = book( 1, '09:00' );
check( $id && ! bp_delete_service( 1 ), 'service with pending booking cannot be deleted' );
bp_update_booking_status( $id, 'rejected' );
check( ! bp_delete_service( 1 ) && bp_get_booking( $id ), 'rejected booking history is preserved' );
$wpdb->last_error = 'read failed';
check( ! bp_delete_service( 2 ), 'read error prevents deletion' );
$wpdb->last_error = '';
check( bp_delete_service( 2 ) && ! $wpdb->locked, 'unused service can be removed' );
