<?php
require __DIR__ . '/bootstrap.php';
function add_action() {}
function add_settings_error() { ++$GLOBALS['errors']; }
require __DIR__ . '/../admin/settings-page.php';
$errors = 0;
$old = $options['booking_plugin_availability'];
$closed = bp_validate_week( array() );
check( ! $closed['Hétfő']['available'] && '09:00' === $closed['Hétfő']['start'], 'disabled days remember their hours' );
$bad = $old;
$bad['Hétfő']['end'] = '08:00';
check( $old === bp_validate_week( $bad ) && 1 === $errors, 'reject reversed opening hours' );
check( 0 === bp_validate_options( array( 'break_duration' => '0' ) )['break_duration'], 'zero break allowed' );
check( ! bp_validate_options( array( 'break_duration' => -5 ) ) && 2 === $errors, 'negative break refused' );
check( 48 === bp_notice_hours(), 'default notice retained' );
$options['booking_plugin_options'] = bp_validate_options( array( 'break_duration' => 0, 'notice_hours' => '0' ) );
$now = new DateTimeImmutable( "$date 09:01", wp_timezone() );
check( get_available_time_slots( 1, $date ) === array( '10:00', '11:00' ), 'zero notice never permits past times' );
$options['booking_plugin_options']['notice_hours'] = 1;
check( get_available_time_slots( 1, $date ) === array( '11:00' ), 'custom cutoff keeps the original grid' );
check( 1 === bp_validate_options( array( 'break_duration' => 0, 'notice_hours' => 721 ) )['notice_hours'], 'invalid notice preserves settings' );
$now = new DateTimeImmutable( '2031-01-01', wp_timezone() );
check( book( 1, '09:00' ), 'book before adding closure' );
$options['bp_closed_dates'] = bp_validate_closed_dates( "$date\r\n\n$date " );
check( array( $date ) === bp_validate_closed_dates( $options['bp_closed_dates'] ), 'deduplicate and accept repeated sanitization' );
check( ! book( 1, '10:00' ) && 1 === count( bp_get_bookings() ), 'closure blocks stale submissions and keeps past requests' );
check( array( $date ) === bp_validate_closed_dates( '2031-02-31' ), 'invalid dates preserve closures' );
$options['bp_closed_dates'] = bp_validate_closed_dates( '' );
check( book( 1, '10:00' ), 'clearing closures restores weekly hours' );
