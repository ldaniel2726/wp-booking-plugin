<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../includes/cancel.php';
function wp_salt( $scheme ) { return 'local-test'; }
$id = book( 1, '09:00' );
$row = bp_get_booking( $id );
$token = bp_cancel_token( $id, $row->booking_time, $row->user_email );
check( ! bp_cancel_booking( $id, $token ), 'pending booking cannot be cancelled by link' );
bp_update_booking_status( $id, 'approved' );
check( ! bp_cancel_booking( $id, $token . '0' ) && ! bp_cancel_booking( $id, bp_cancel_token( $id, "$date 08:00:00", $row->user_email ) ), 'reject tampered and obsolete links' );
$before = $now;
$now = new DateTimeImmutable( $row->booking_time, wp_timezone() );
check( ! bp_cancel_booking( $id, $token ), 'token expires at the appointment' );
$now = $before;
check( bp_cancel_booking( $id, $token ) && ! bp_cancel_booking( $id, $token ), 'cancellation succeeds once' );
check( ! bp_update_booking_status( $id, 'approved' ) && book( 1, '09:00' ), 'cancelled record stays closed and frees slot' );
