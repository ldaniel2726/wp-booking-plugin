<?php
/**
 * Plugin Name: Booking Plugin
 * Description: A simple booking plugin for managing appointments and services.
 * Version: 1.3
 * Author: Lénárt Dániel
 * Text Domain: booking-plugin
 */


if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


define( 'BOOKING_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BOOKING_PLUGIN_URL', plugin_dir_url( __FILE__ ) );


load_plugin_textdomain( 
    'booking-plugin', 
    false, 
    dirname( plugin_basename( __FILE__ ) ) . '/languages' 
);


require_once BOOKING_PLUGIN_DIR . 'includes/database.php';
require_once BOOKING_PLUGIN_DIR . 'includes/booking-functions.php';
require_once BOOKING_PLUGIN_DIR . 'includes/email-notifications.php';
require_once BOOKING_PLUGIN_DIR . 'admin/admin-interface.php';
require_once BOOKING_PLUGIN_DIR . 'admin/settings-page.php';


register_activation_hook( __FILE__, 'bp_create_custom_tables' );


add_action( 'plugins_loaded', 'booking_plugin_init' );
function booking_plugin_init() {
    
    add_action( 'admin_enqueue_scripts', 'booking_plugin_enqueue_admin_scripts' );
}

function booking_plugin_enqueue_admin_scripts() {
    wp_enqueue_style( 'booking-plugin-admin-css', BOOKING_PLUGIN_URL . 'assets/css/admin.css' );
    wp_enqueue_script( 'booking-plugin-admin-js', BOOKING_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), null, true );
}


function booking_form_shortcode() {
    ob_start();
    include BOOKING_PLUGIN_DIR . 'templates/booking-form.php';
    return ob_get_clean();
}
add_shortcode( 'booking_form', 'booking_form_shortcode' );


function booking_plugin_get_available_time_slots() {
    $service = isset($_POST['service']) ? intval($_POST['service']) : 0;
    $date = isset($_POST['date']) ? sanitize_text_field($_POST['date']) : '';
    if ( ! $service || ! $date ) {
        wp_send_json_error( 'Invalid request' );
    }
    $slots = get_available_time_slots( $service, $date );
    wp_send_json_success( $slots );
}
add_action( 'wp_ajax_get_available_time_slots', 'booking_plugin_get_available_time_slots' );
add_action( 'wp_ajax_nopriv_get_available_time_slots', 'booking_plugin_get_available_time_slots' );


function booking_plugin_enqueue_frontend_scripts() {
    wp_enqueue_script(
        'booking-plugin-frontend-js',
        BOOKING_PLUGIN_URL . 'assets/js/booking-frontend.js',
        array( 'jquery' ),
        null,
        true
    );
    wp_localize_script(
        'booking-plugin-frontend-js',
        'booking_plugin_ajax_object',
        array( 'ajax_url' => admin_url( 'admin-ajax.php' ) )
    );
}
add_action( 'wp_enqueue_scripts', 'booking_plugin_enqueue_frontend_scripts' );

register_activation_hook( __FILE__, 'booking_plugin_activate' );
register_deactivation_hook( __FILE__, 'booking_plugin_deactivate' );

function booking_plugin_activate() {
    if ( ! wp_next_scheduled( 'booking_plugin_reminder_event' ) ) {
        wp_schedule_event( time(), 'hourly', 'booking_plugin_reminder_event' );
    }
    
    global $wpdb;
    $table = $wpdb->prefix . 'bp_bookings';
    $column = $wpdb->get_results("SHOW COLUMNS FROM $table LIKE 'reminder_sent'");
    if ( empty( $column ) ) {
        $wpdb->query("ALTER TABLE $table ADD reminder_sent TINYINT(1) NOT NULL DEFAULT 0");
    }
}

function booking_plugin_deactivate() {
    wp_clear_scheduled_hook( 'booking_plugin_reminder_event' );
}

add_action('admin_post_nopriv_submit_booking','handle_booking_submission');
add_action('admin_post_submit_booking','handle_booking_submission');
function handle_booking_submission() {
    if ( isset($_POST['name'], $_POST['email'], $_POST['phone'], $_POST['service'], $_POST['date'], $_POST['time']) ) {
        $name       = sanitize_text_field($_POST['name']);
        $email      = sanitize_email($_POST['email']);
        $phone      = sanitize_text_field($_POST['phone']);
        $service_id = intval($_POST['service']);
        $date       = sanitize_text_field($_POST['date']);
        $time       = sanitize_text_field($_POST['time']);
        
        $booking_time = $date . ' ' . $time . ':00';

        $booking_data = array(
            'name'         => $name,
            'email'        => $email,
            'phone'        => $phone,
            'service_id'   => $service_id,
            'booking_time' => $booking_time
        );

        $booking_id = create_booking($booking_data);
        if ( $booking_id ) {
            send_admin_notification($booking_data);
            wp_redirect( home_url('/booking-confirmation?booking_id=' . $booking_id) );
            exit;
        } else {
            wp_die( 'A foglalás sikertelen. Frissítsd az időpontokat, majd próbáld újra.', '', array( 'back_link' => true ) );
        }
    } else {
        wp_die('Invalid form submission.');
    }
}

require_once __DIR__ . '/booking-plugin-reminders.php';
?>