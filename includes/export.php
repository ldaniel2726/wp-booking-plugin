<?php
defined( 'ABSPATH' ) || exit;

function bp_csv_cell( $value ) {
    $text = (string) $value;
    return preg_match( '/^(?:[\t\r\n]|[\s\p{Z}\p{Cf}]*[=+@\-＝＋＠－])/u', $text ) ? "'" . $text : $text;
}

function bp_write_csv( $stream, $status, $date ) {
    fwrite( $stream, "\xEF\xBB\xBF" );
    fputcsv( $stream, array( 'ID', 'Időpont', 'Állapot', 'Szolgáltatás', 'Név', 'Email', 'Telefon' ), ';', '"', '' );
    $page = 1;
    do {
        $result = bp_booking_page( $status, $date, $page );
        if ( $result['page'] !== $page ) break;
        foreach ( $result['bookings'] as $row ) {
            $cells = array( $row->id, $row->booking_time, bp_booking_labels()[ $row->status ] ?? $row->status,
                $row->service_name, $row->user_name, $row->user_email, $row->phone );
            fputcsv( $stream, array_map( 'bp_csv_cell', $cells ), ';', '"', '' );
        }
    } while ( ++$page <= $result['pages'] );
}

function bp_export_download() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Nincs jogosultság.' );
    check_admin_referer( 'bp_export' );
    nocache_headers();
    header( 'Content-Type: text/csv; charset=UTF-8' );
    header( 'Content-Disposition: attachment; filename="foglalasok.csv"' );
    $stream = fopen( 'php://output', 'w' );
    bp_write_csv( $stream, sanitize_key( $_POST['bp_status'] ?? '' ), sanitize_text_field( wp_unslash( $_POST['bp_date'] ?? '' ) ) );
    fclose( $stream );
    exit;
}
