<?php
require __DIR__ . '/bootstrap.php';

$options['booking_plugin_availability']['Hétfő']['start'] = '08:00';
$now = new DateTimeImmutable( '2026-03-28 09:00', wp_timezone() );
check( get_available_time_slots( 1, '2026-03-30' ) === array( '10:00', '11:00' ), 'spring forward still requires 48 elapsed hours' );
check( ! bp_parse_local_time( '2026-03-29 02:30', 'Y-m-d H:i' ), 'missing spring hour is invalid' );
$now = new DateTimeImmutable( '2026-10-24 09:00', wp_timezone() );
check( count( get_available_time_slots( 1, '2026-10-26' ) ) === 4, 'fall back permits the earlier local start' );
