<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../includes/move.php';
$wpdb->db->exec( 'ALTER TABLE wp_bp_bookings ADD reminder_sent INTEGER DEFAULT 1' );
$id = book( 1, '09:00' );
book( 1, '10:00' );
$original = "$date 09:00:00";
check( ! bp_move_booking( $id, $original, $date . 'T10:00' ), 'occupied move is refused' );
check( ! bp_move_booking( $id, $original, $date . 'T12:00' ), 'move respects closing time' );
$row = bp_move_booking( $id, $original, $date . 'T11:00' );
check( $row && 'pending' === $row->status && ! bp_get_booking( $id )->reminder_sent, 'move resets reminder and keeps status' );
check( ! bp_move_booking( $id, $original, $date . 'T09:00' ) && book( 1, '09:00' ), 'stale form rejected and original slot free' );
