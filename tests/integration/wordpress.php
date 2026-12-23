<?php
// Only run on the fresh, disposable site created by the integration workflow.
defined( 'WP_CLI' ) && WP_CLI || exit;
if ( 'http://booking.test' !== home_url() || 'wordpress' !== DB_NAME || bp_get_services() ) {
    WP_CLI::error( 'Expected an empty test site.' );
}
$verify = static function ( $ok, $label ) {
    if ( ! $ok ) WP_CLI::error( $label );
    WP_CLI::success( $label );
};
$verify( wp_next_scheduled( 'booking_plugin_reminder_event' ), 'Cron scheduled' );
update_option( 'timezone_string', 'Europe/Budapest' );
update_option( 'booking_plugin_availability', array(
    'Hétfő' => array( 'available' => 1, 'start' => '09:00', 'end' => '12:00' ),
) );
$service = bp_add_service( 'Consultation', 60 );
$verify( $service && str_contains( do_shortcode( '[booking_form]' ), 'Consultation' ), 'Shortcode lists service' );
$date = current_datetime()->modify( 'next monday' )->modify( '+7 days' )->format( 'Y-m-d' );
$request = bp_booking_request( array(
    'name' => 'Test Guest', 'phone' => '12345678', 'email' => 'guest@example.org',
    'service' => (string) $service, 'date' => $date, 'time' => '09:00',
) );
$id = create_booking( $request );
$verify( $id && ! create_booking( $request ), 'Reject a stale slot' );
$verify( 1 === bp_update_booking_status( $id, 'approved' ), 'Approve the request' );
$sent = array();
add_filter( 'pre_wp_mail', static function ( $result, $mail ) use ( &$sent ) {
    $sent[] = $mail;
    return true;
}, 10, 2 );
send_user_acceptance_email( $request['email'], array( 'id' => $id ) + $request );
$verify( count( $sent ) === 1 && str_contains( $sent[0]['message'], 'bp_cancel' ), 'Confirmation includes a cancellation link' );
$download = bp_ical_token( $id, $request['booking_time'], $request['email'] );
$verify( str_contains( $sent[0]['message'], 'bp_ical' ) && str_contains( bp_ical_file( $id, $download ), 'BEGIN:VEVENT' ), 'Download the approved event' );
$old = bp_cancel_token( $id, $request['booking_time'], $request['email'] );
$row = bp_move_booking( $id, $request['booking_time'], $date . 'T10:00' );
$verify( $row && ! bp_cancel_booking( $id, $old ), 'Moving invalidates the first link' );
$verify( ! bp_ical_file( $id, $download ), 'Moving invalidates the calendar link' );
$token = bp_cancel_token( $id, $row->booking_time, $row->user_email );
$verify( bp_cancel_booking( $id, $token ) && ! bp_cancel_booking( $id, $token ), 'Allow a single cancellation' );
$verify( array( '09:00', '10:00', '11:00' ) === get_available_time_slots( $service, $date ), 'Release both times' );
$verify( 1 === (int) bp_monthly_report( bp_parse_local_time( $date, 'Y-m-d' ) )[0]->cancelled, 'Keep cancellation history' );
