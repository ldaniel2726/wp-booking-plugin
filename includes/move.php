<?php
defined( 'ABSPATH' ) || exit;

function bp_move_booking( $id, $original, $target ) {
    $time = bp_parse_local_time( $target, 'Y-m-d\TH:i' );
    if ( ! $time ) return false;
    return bp_with_calendar_lock( function () use ( $id, $original, $time ) {
        global $wpdb;
        $row = bp_get_booking( $id );
        $new = $time->format( 'Y-m-d H:i:s' );
        if ( ! $row || $original !== $row->booking_time || $new === $original
            || $original <= current_datetime()->format( 'Y-m-d H:i:s' )
            || ! in_array( $row->status, array( 'pending', 'approved' ), true ) ) return false;
        $slots = get_available_time_slots( $row->service_id, $time->format( 'Y-m-d' ), $id );
        if ( ! in_array( $time->format( 'H:i' ), $slots, true ) ) return false;
        $changed = $wpdb->update( $wpdb->prefix . 'bp_bookings',
            array( 'booking_time' => $new, 'reminder_sent' => 0 ), array( 'id' => $id, 'booking_time' => $original ) );
        if ( 1 !== $changed ) return false;
        $row->booking_time = $new;
        return $row;
    } );
}

function bp_move_handler() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Nincs jogosultság.' );
    $id = absint( $_POST['id'] ?? 0 );
    check_admin_referer( 'bp_move_' . $id );
    $original = sanitize_text_field( wp_unslash( $_POST['original'] ?? '' ) );
    $row = bp_move_booking( $id, $original, sanitize_text_field( wp_unslash( $_POST['target'] ?? '' ) ) );
    if ( ! $row ) wp_die( 'A foglalás megváltozott, vagy az új időpont nem elérhető.' );
    $message = "Korábbi időpont: $original\nÚj időpont: $row->booking_time\nÁllapot: " . bp_booking_labels()[ $row->status ];
    if ( 'approved' === $row->status ) {
        $calendar_url = bp_calendar_link( $row->service_id, $row->booking_time );
        if ( $calendar_url ) $message .= "\nGoogle Naptár: " . $calendar_url;
        $message .= "\nApple Calendar / Outlook (.ics): " . bp_ical_link( $id, $row->booking_time, $row->user_email );
        $message .= "\nLemondás: " . bp_cancel_link( $id, $row->booking_time, $row->user_email );
    }
    if ( ! wp_mail( $row->user_email, 'Foglalásod időpontja módosult', $message ) ) {
        wp_die( 'Az áthelyezés sikerült. Az értesítés nem ment el, kérjük, értesítsd az ügyfelet.' );
    }
    wp_safe_redirect( admin_url( 'admin.php?page=manage-bookings' ) );
    exit;
}
