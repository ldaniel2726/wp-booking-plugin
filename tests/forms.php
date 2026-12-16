<?php
require __DIR__ . '/bootstrap.php';
function esc_attr( $s ) { return htmlspecialchars( $s ); }
function esc_html( $s ) { return htmlspecialchars( $s ); }
function esc_url( $s ) { return $s; }
function admin_url( $path ) { return '/' . $path; }
function wp_unique_id( $prefix ) { static $i = 0; return $prefix . ++$i; }
function wp_create_nonce( $action ) { return 'sample'; }
function _e( $s ) { echo $s; }
$wpdb->db->exec( "ALTER TABLE wp_bp_services ADD name TEXT; UPDATE wp_bp_services SET name='Consultation'" );
ob_start();
include __DIR__ . '/../templates/booking-form.php';
include __DIR__ . '/../templates/booking-form.php';
$html = ob_get_clean();
preg_match_all( '/ id="([^"]+)"/', $html, $ids );
check( count( array_unique( $ids[1] ) ) === 14, 'two shortcodes have distinct fields' );
check( 2 === substr_count( $html, 'name="bp_booking_nonce"' ), 'each form includes its own nonce field' );
check( 2 === substr_count( $html, 'Consultation (60 perc)' ) && ! strpos( $html, '(0 perc)' ), 'show only bookable service durations' );
check( 2 === substr_count( $html, 'Europe/Budapest' ), 'site timezone included' );
