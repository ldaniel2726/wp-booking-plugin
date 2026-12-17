<?php



if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


function booking_plugin_settings_page() {
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Beállítások', 'booking-plugin' ); ?></h1>
        <?php settings_errors(); ?>
        <form method="post" action="options.php">
            <?php
            settings_fields( 'booking_plugin_options_group' );
            do_settings_sections( 'booking_plugin' );
            submit_button();
            ?>
        </form>
    </div>
    <?php
}


function booking_plugin_register_settings() {
    register_setting( 'booking_plugin_options_group', 'booking_plugin_options', 'bp_validate_options' );

    add_settings_section(
        'booking_plugin_time_slots_section',
        __( 'Elérhető időpontok', 'booking-plugin' ),
        'booking_plugin_time_slots_section_callback',
        'booking_plugin'
    );

    register_setting( 'booking_plugin_options_group', 'bp_mail_templates', 'bp_clean_templates' );
    add_settings_section( 'bp_emails', 'Értesítések', '__return_false', 'booking_plugin' );
    foreach ( bp_default_templates() as $key => $defaults ) {
        add_settings_field( 'bp_mail_' . $key, $defaults['subject'], 'bp_template_fields',
            'booking_plugin', 'bp_emails', array( 'key' => $key ) );
    }
    register_setting( 'booking_plugin_options_group', 'bp_closed_dates', 'bp_validate_closed_dates' );
    add_settings_field( 'bp_closed_dates', 'Zárva tartási napok', function () {
        $dates = get_option( 'bp_closed_dates', array() );
        echo '<textarea name="bp_closed_dates" aria-label="Zárva tartási napok" rows="5" placeholder="2031-01-01">' . esc_textarea( implode( "\n", $dates ) ) . '</textarea>';
        echo '<p class="description">Soronként egy dátum (ÉÉÉÉ-HH-NN). A már rögzített foglalások megmaradnak.</p>';
    }, 'booking_plugin', 'booking_plugin_time_slots_section' );

    add_settings_field( 'bp_notice_hours', 'Minimális előfoglalási idő (óra)', function () {
        echo '<input type="number" aria-label="Előfoglalási idő órában" name="booking_plugin_options[notice_hours]" min="0" max="720" required value="' . esc_attr( bp_notice_hours() ) . '">';
    }, 'booking_plugin', 'booking_plugin_time_slots_section' );

    add_settings_field(
        'booking_plugin_break_duration',
        __( 'Szünet Hossza (perc)', 'booking-plugin' ),
        'booking_plugin_break_duration_callback',
        'booking_plugin',
        'booking_plugin_time_slots_section'
    );
}

function booking_plugin_register_weekly_availability_settings() {
    register_setting( 'booking_plugin_options_group', 'booking_plugin_availability', 'bp_validate_week' );

    add_settings_section(
        'booking_plugin_availability_section',
        __( 'Heti elérhetőség', 'booking-plugin' ),
        'booking_plugin_availability_section_callback',
        'booking_plugin'
    );

    $days = bp_weekdays();
    foreach ($days as $day) {
        add_settings_field(
            'booking_plugin_availability_' . strtolower($day),
            sprintf( __( '%s', 'booking-plugin' ), $day ),
            'booking_plugin_availability_field_callback',
            'booking_plugin',
            'booking_plugin_availability_section',
            array( 'day' => $day )
        );
    }
}

function booking_plugin_availability_section_callback() {
    echo '<p>' . esc_html__( 'Ha a jelölőnégyzet nincs bejelölve, a nap le van tiltva.', 'booking-plugin' ) . '</p>';
}

function booking_plugin_availability_field_callback($args) {
    $day = $args['day'];
    $options = get_option( 'booking_plugin_availability', array() );
    $available = isset($options[$day]['available']) ? $options[$day]['available'] : 0;
    $start = isset($options[$day]['start']) ? $options[$day]['start'] : '';
    $end = isset($options[$day]['end']) ? $options[$day]['end'] : '';
    ?>
    <label>
        <input type="checkbox" name="booking_plugin_availability[<?php echo esc_attr($day); ?>][available]" value="1" <?php checked(1, $available, true); ?>>
        <?php esc_html_e('Elérhető', 'booking-plugin'); ?>
    </label>
    <br>
    <label><?php esc_html_e('Nyitás:', 'booking-plugin'); ?>
        <input type="time" name="booking_plugin_availability[<?php echo esc_attr($day); ?>][start]" value="<?php echo esc_attr($start); ?>" placeholder="HH:MM" pattern="[0-9]{2}:[0-9]{2}">
    </label>
    <label><?php esc_html_e('Zárás:', 'booking-plugin'); ?>
        <input type="time" name="booking_plugin_availability[<?php echo esc_attr($day); ?>][end]" value="<?php echo esc_attr($end); ?>" placeholder="HH:MM" pattern="[0-9]{2}:[0-9]{2}">
    </label>
    <?php foreach ( array( 'lunch_start' => 'Ebédszünet kezdete', 'lunch_end' => 'Ebédszünet vége' ) as $key => $label ) : ?>
        <label><?php echo esc_html( $label ); ?>
            <input type="time" name="booking_plugin_availability[<?php echo esc_attr( $day ); ?>][<?php echo esc_attr( $key ); ?>]"
                value="<?php echo esc_attr( $options[$day][$key] ?? '' ); ?>">
        </label>
    <?php endforeach; ?>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            const checkbox = document.querySelector('input[name="booking_plugin_availability[<?php echo esc_js($day); ?>][available]"]');
            const startInput = document.querySelector('input[name="booking_plugin_availability[<?php echo esc_js($day); ?>][start]"]');
            const endInput = document.querySelector('input[name="booking_plugin_availability[<?php echo esc_js($day); ?>][end]"]');
            function toggleFields() {
                const disabled = !checkbox.checked;
                startInput.disabled = disabled;
                endInput.disabled = disabled;
            }
            checkbox.addEventListener('change', toggleFields);
            toggleFields();
        });
    </script>
    <?php
}

add_action( 'admin_init', 'booking_plugin_register_weekly_availability_settings' );

function booking_plugin_time_slots_section_callback() {
    echo '<p>' . esc_html__( 'Itt tudod megadni az elérhető időpontokat és a foglalások közti szünet idejét.', 'booking-plugin' ) . '</p>';
}


function booking_plugin_break_duration_callback() {
    $options = get_option( 'booking_plugin_options' );
    $break = isset($options['break_duration']) ? intval($options['break_duration']) : 0;
    ?>
    <input type="number" name="booking_plugin_options[break_duration]" value="<?php echo esc_attr($break); ?>" min="0" max="1440" style="width:60px;">
    <p class="description"><?php esc_html_e( 'A szünet hossza percekben a foglalások között.', 'booking-plugin' ); ?></p>
    <?php
}

add_action( 'admin_init', 'booking_plugin_register_settings' );

function bp_validate_options( $input ) {
    $old = get_option( 'booking_plugin_options', array() );
    $break = filter_var( $input['break_duration'] ?? null, FILTER_VALIDATE_INT,
        array( 'options' => array( 'min_range' => 0, 'max_range' => 1440 ) ) );
    if ( false === $break ) {
        add_settings_error( 'booking_plugin_options', 'invalid_break', 'A szünet 0 és 1440 perc közötti egész szám legyen.' );
        return $old;
    }
    $hours = filter_var( $input['notice_hours'] ?? bp_notice_hours(), FILTER_VALIDATE_INT,
        array( 'options' => array( 'min_range' => 0, 'max_range' => 720 ) ) );
    if ( false === $hours ) {
        add_settings_error( 'booking_plugin_options', 'invalid_notice', 'Az előfoglalási idő 0 és 720 óra közötti egész szám legyen.' );
        return $old;
    }
    $old['notice_hours'] = $hours;
    $old['break_duration'] = $break;
    return $old;
}

function bp_validate_week( $input ) {
    $old = get_option( 'booking_plugin_availability', array() );
    $week = array();
    foreach ( bp_weekdays() as $day ) {
        $hours = $input[ $day ] ?? array();
        if ( empty( $hours['available'] ) ) {
            $week[ $day ] = array( 'available' => 0 ) + ( $old[ $day ] ?? array() );
            continue;
        }
        $start = $hours['start'] ?? '';
        $end = $hours['end'] ?? '';
        if ( ! is_string( $start ) || ! is_string( $end )
            || ! bp_parse_local_time( $start, 'H:i' ) || ! bp_parse_local_time( $end, 'H:i' ) || $start >= $end ) {
            add_settings_error( 'booking_plugin_availability', 'invalid_hours', $day . ' – A zárásnak a nyitás után kell lennie.' );
            return $old;
        }
        $week[ $day ] = array( 'available' => 1, 'start' => $start, 'end' => $end );
        $from = $hours['lunch_start'] ?? '';
        $to = $hours['lunch_end'] ?? '';
        if ( '' === $from && '' === $to ) continue;
        if ( ! is_string( $from ) || ! is_string( $to )
            || ! bp_parse_local_time( $from, 'H:i' ) || ! bp_parse_local_time( $to, 'H:i' )
            || $from < $start || $to > $end || $from >= $to ) {
            add_settings_error( 'booking_plugin_availability', 'invalid_lunch', $day . ' – Az ebédszünet mindkét határát nyitvatartási időben add meg.' );
            return $old;
        }
        $week[$day]['lunch_start'] = $from;
        $week[$day]['lunch_end'] = $to;
    }
    return $week;
}

function bp_validate_closed_dates( $input ) {
    // WordPress may call the sanitizer twice while creating an option.
    $lines = is_array( $input ) ? $input : preg_split( '/\\R/', (string) $input );
    $dates = array();
    foreach ( $lines as $line ) {
        $date = is_string( $line ) ? trim( $line ) : null;
        if ( '' === $date ) {
            continue;
        }
        if ( ! $date || ! bp_parse_local_time( $date, 'Y-m-d' ) ) {
            add_settings_error( 'bp_closed_dates', 'invalid_date', 'Érvénytelen zárva tartási nap. A korábbi lista megmaradt.' );
            return get_option( 'bp_closed_dates', array() );
        }
        $dates[] = $date;
    }
    sort( $dates );
    return array_values( array_unique( $dates ) );
}
