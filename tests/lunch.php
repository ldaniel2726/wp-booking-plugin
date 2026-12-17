<?php
require __DIR__ . '/bootstrap.php';
function add_action() {}
function add_settings_error() {}
require __DIR__ . '/../admin/settings-page.php';
$week = $options['booking_plugin_availability'];
$id = book( 1, '10:00' );
$input = $week;
$input['Hétfő']['lunch_start'] = '10:30';
check( $week === bp_validate_week( $input ), 'partial lunch refused' );
$input['Hétfő']['lunch_end'] = '13:00';
check( $week === bp_validate_week( $input ), 'lunch after hours refused' );
$input['Hétfő']['lunch_end'] = '11:00';
$options['booking_plugin_availability'] = bp_validate_week( $input );
check( ! bp_update_booking_status( $id, 'approved' ), 'approval cannot overlap lunch' );
bp_update_booking_status( $id, 'rejected' );
check( array( '09:00', '11:00' ) === get_available_time_slots( 1, $date ), 'no service crossing lunch' );
check( book( 2, '10:00' ) && ! book( 2, '10:30' ) && book( 2, '11:00' ), 'lunch endpoints are exclusive' );
