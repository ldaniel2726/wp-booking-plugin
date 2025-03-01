<?php
// settings-page.php

// Ensure the file is not accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Function to display the settings page
function booking_plugin_settings_page() {
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Beállítások', 'booking-plugin' ); ?></h1>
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

// Function to register settings
function booking_plugin_register_settings() {
    register_setting( 'booking_plugin_options_group', 'booking_plugin_options' );

    add_settings_section(
        'booking_plugin_time_slots_section',
        __( 'Elérhető időpontok', 'booking-plugin' ),
        'booking_plugin_time_slots_section_callback',
        'booking_plugin'
    );

    add_settings_field(
        'booking_plugin_time_slots',
        __( 'Időpontok konfigurálása', 'booking-plugin' ),
        'booking_plugin_time_slots_callback',
        'booking_plugin',
        'booking_plugin_time_slots_section'
    );

    add_settings_field(
        'booking_plugin_break_duration',
        __( 'Szünet Hossza (perc)', 'booking-plugin' ),
        'booking_plugin_break_duration_callback',
        'booking_plugin',
        'booking_plugin_time_slots_section'
    );
}

// Callback function for the time slots section
function booking_plugin_time_slots_section_callback() {
    echo '<p>' . esc_html__( 'Itt tudod megadni az elérhető időpontokat és a foglalások közti szünet idejét.', 'booking-plugin' ) . '</p>';
}

// Callback function for the time slots field
function booking_plugin_time_slots_callback() {
    $options = get_option( 'booking_plugin_options' );
    $time_slots = isset($options['time_slots']) ? $options['time_slots'] : '';
    ?>
    <input type="text" name="booking_plugin_options[time_slots]" value="<?php echo esc_attr($time_slots); ?>" style="width:300px;">
    <p class="description"><?php esc_html_e( 'Példa: Monday 12:00-18:00, Friday 11:00-17:00', 'booking-plugin' ); ?></p>
    <?php
}

// Callback function for the break duration field
function booking_plugin_break_duration_callback() {
    $options = get_option( 'booking_plugin_options' );
    $break = isset($options['break_duration']) ? intval($options['break_duration']) : 0;
    ?>
    <input type="number" name="booking_plugin_options[break_duration]" value="<?php echo esc_attr($break); ?>" min="0" style="width:60px;">
    <p class="description"><?php esc_html_e( 'A szünet hossza percekben a foglalások között.', 'booking-plugin' ); ?></p>
    <?php
}

add_action( 'admin_init', 'booking_plugin_register_settings' );
?>