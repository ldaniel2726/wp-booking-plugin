<?php
defined( 'ABSPATH' ) || exit;

function bp_cancel_token( $id, $time, $email ) {
    global $wpdb;
    return hash_hmac( 'sha256', implode( '|', array( 'bp-cancel', $wpdb->prefix, (int) $id, $time, $email ) ), wp_salt( 'auth' ) );
}

function bp_cancel_link( $id, $time, $email ) {
    return add_query_arg( array( 'action' => 'bp_cancel', 'id' => (int) $id,
        'token' => bp_cancel_token( $id, $time, $email ) ), admin_url( 'admin-post.php' ) );
}

function bp_can_cancel( $row, $token ) {
    if ( ! $row || 'approved' !== $row->status || ! is_string( $token ) ) return false;
    $start = bp_parse_local_time( $row->booking_time, 'Y-m-d H:i:s' );
    return $start && $start > current_datetime()
        && hash_equals( bp_cancel_token( $row->id, $row->booking_time, $row->user_email ), $token );
}

function bp_cancel_booking( $id, $token ) {
    return bp_with_calendar_lock( function () use ( $id, $token ) {
        global $wpdb;
        $row = bp_get_booking( $id );
        if ( ! bp_can_cancel( $row, $token ) ) return false;
        return 1 === $wpdb->update( $wpdb->prefix . 'bp_bookings', array( 'status' => 'cancelled' ),
            array( 'id' => $id, 'status' => 'approved', 'booking_time' => $row->booking_time ) );
    } );
}

function bp_cancel_handler() {
    nocache_headers();
    header( 'Referrer-Policy: no-referrer' );
    header( 'X-Robots-Tag: noindex, nofollow' );
    header( 'X-Frame-Options: DENY' );
    $post = 'POST' === $_SERVER['REQUEST_METHOD'];
    $input = $post ? $_POST : $_GET;
    $id = absint( $input['id'] ?? 0 );
    $token = $input['token'] ?? '';
    $error = 'A hivatkozás már nem érvényes.';
    $row = bp_get_booking( $id );
    if ( ! bp_can_cancel( $row, $token ) ) wp_die( $error );
    if ( $post ) {
        check_admin_referer( 'bp_cancel_' . $token );
        if ( ! bp_cancel_booking( $id, $token ) ) wp_die( $error );
        wp_mail( get_option( 'admin_email' ), 'Az ügyfél lemondta a foglalását', "#$id – $row->booking_time" );
        wp_die( 'A foglalást lemondtad.', 'Lemondás', array( 'response' => 200 ) );
    }
    ?>
    <!doctype html><html lang="hu"><meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Foglalás lemondása</title>
    <h1>Biztosan lemondod a foglalást?</h1>
    <p><?php echo esc_html( $row->booking_time ); ?></p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="bp_cancel">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
        <input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>">
        <?php wp_nonce_field( 'bp_cancel_' . $token, '_wpnonce', false ); ?>
        <button>Foglalás lemondása</button>
    </form></html>
    <?php
    exit;
}
