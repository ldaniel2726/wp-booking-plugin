<?php

// The plugin has one shared calendar. Serialize the final check and write,
// including approvals that could reclaim a previously rejected slot.
function bp_with_calendar_lock( $operation ) {
    global $wpdb;
    $name = 'booking_' . md5( DB_NAME . ':' . $wpdb->prefix );
    if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $name ) ) ) {
        return false;
    }
    try {
        return $operation();
    } finally {
        $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
    }
}

function bp_parse_local_time( $value, $format ) {
    $time = DateTimeImmutable::createFromFormat( '!' . $format, $value, wp_timezone() );
    return $time && $time->format( $format ) === $value ? $time : null;
}

// Collect occupied intervals once per request. Include neighboring days when
// service time or a break could reach across midnight.
function bp_calendar( $service_id, $day, $exclude_id = 0 ) {
    global $wpdb;
    $durations = array();
    $services = bp_get_services();
    if ( ! is_array( $services ) || $wpdb->last_error ) {
        return null;
    }
    foreach ( $services as $service ) {
        $durations[ $service->id ] = (int) $service->duration;
    }
    $duration = $durations[ $service_id ] ?? 0;
    $options = get_option( 'booking_plugin_options', array() );
    $break = (int) ( $options['break_duration'] ?? 0 );
    if ( $duration <= 0 || $duration > 1440 || $break < 0 || $break > 1440 ) {
        return null;
    }

    $start = $day->setTime( 0, 0 );
    $weekday = bp_weekdays()[ (int) $day->format( 'N' ) - 1 ];
    $hours = get_option( 'booking_plugin_availability', array() )[ $weekday ] ?? array();
    $lunch = null;
    if ( ! empty( $hours['available'] ) && ! empty( $hours['lunch_start'] ) ) {
        $prefix = $day->format( 'Y-m-d ' );
        $from = bp_parse_local_time( $prefix . $hours['lunch_start'], 'Y-m-d H:i' );
        $to = bp_parse_local_time( $prefix . ( $hours['lunch_end'] ?? '' ), 'Y-m-d H:i' );
        if ( ! $from || ! $to || $from >= $to ) return null;
        $lunch = array( $from, $to );
    }
    $padding = max( $durations ) + $break;
    $bookings = $wpdb->get_results( $wpdb->prepare(
        "SELECT id, service_id, booking_time FROM {$wpdb->prefix}bp_bookings
         WHERE status IN ('pending', 'approved') AND id <> %d
         AND booking_time >= %s AND booking_time < %s",
        $exclude_id,
        $start->modify( "-{$padding} minutes" )->format( 'Y-m-d H:i:s' ),
        $start->modify( '+1 day' )->modify( "+{$padding} minutes" )->format( 'Y-m-d H:i:s' )
    ) );
    if ( $wpdb->last_error || ! is_array( $bookings ) ) {
        return null;
    }

    $busy = array();
    foreach ( $bookings as $booking ) {
        $from = bp_parse_local_time( $booking->booking_time, 'Y-m-d H:i:s' );
        $minutes = $durations[ $booking->service_id ] ?? 0;
        if ( ! $from || $minutes <= 0 ) {
            return null;
        }
        $busy[] = array( $from, $from->add( new DateInterval( 'PT' . ( $minutes + $break ) . 'M' ) ) );
    }
    return array( 'lunch' => $lunch, 'duration' => $duration, 'step' => $duration + $break, 'busy' => $busy );
}

function bp_slot_is_free( $start, $calendar ) {
    if ( ! empty( $calendar['lunch'] ) ) {
        list( $from, $to ) = $calendar['lunch'];
        $finish = $start->add( new DateInterval( 'PT' . $calendar['duration'] . 'M' ) );
        if ( $start < $to && $finish > $from ) return false;
    }
    $until = $start->add( new DateInterval( 'PT' . $calendar['step'] . 'M' ) );
    foreach ( $calendar['busy'] as list( $from, $to ) ) {
        if ( $start < $to && $until > $from ) {
            return false;
        }
    }
    return true;
}

function bp_weekdays() {
    return array( 'Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek', 'Szombat', 'Vasárnap' );
}

function get_available_time_slots( $service_id = null, $date = null, $exclude_id = 0 ) {
    $day = bp_parse_local_time( (string) $date, 'Y-m-d' );
    if ( ! $day || ! $service_id || in_array( $date, get_option( 'bp_closed_dates', array() ), true ) ) {
        return array();
    }
    $days = bp_weekdays();
    $weekday = $days[ (int) $day->format( 'N' ) - 1 ];
    $hours = get_option( 'booking_plugin_availability', array() )[ $weekday ] ?? array();
    if ( empty( $hours['available'] ) || empty( $hours['start'] ) || empty( $hours['end'] ) ) {
        return array();
    }
    $start = bp_parse_local_time( $date . ' ' . $hours['start'], 'Y-m-d H:i' );
    $end = bp_parse_local_time( $date . ' ' . $hours['end'], 'Y-m-d H:i' );
    $earliest = bp_earliest_start();
    if ( ! $start || ! $end || $start >= $end || $end <= $earliest ) {
        return array();
    }
    $calendar = bp_calendar( $service_id, $day, $exclude_id );
    if ( ! $calendar ) {
        return array();
    }

    // Keep the grid anchored to opening time as the notice cutoff advances.
    $slots = array();
    $step = new DateInterval( 'PT' . $calendar['step'] . 'M' );
    $duration = new DateInterval( 'PT' . $calendar['duration'] . 'M' );
    for ( $slot = $start; $slot->add( $duration ) <= $end; $slot = $slot->add( $step ) ) {
        if ( $slot >= $earliest && bp_slot_is_free( $slot, $calendar ) ) {
            $slots[] = $slot->format( 'H:i' );
        }
    }
    return array_values( array_unique( $slots ) );
}

function bp_notice_hours() {
    $options = get_option( 'booking_plugin_options', array() );
    $hours = (int) ( $options['notice_hours'] ?? 48 );
    return $hours >= 0 && $hours <= 720 ? $hours : 48;
}

function bp_earliest_start() {
    return current_datetime()->add( new DateInterval( 'PT' . bp_notice_hours() . 'H' ) );
}
