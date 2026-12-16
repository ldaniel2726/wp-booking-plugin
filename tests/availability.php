<?php
// Run with php tests/availability.php. No WordPress site or external DB required.
if ( PHP_SAPI !== 'cli' ) {
    exit;
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'DB_NAME', 'test' );
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/booking-functions.php';

function wp_timezone() { return new DateTimeZone( 'Europe/Budapest' ); }
function current_datetime() { return $GLOBALS['now']; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function sanitize_text_field( $value ) { return trim( $value ); }
function sanitize_email( $value ) { return trim( $value ); }

// Exercise the plugin SQL on SQLite. Simulate only the MySQL advisory lock.
class TestDatabase {
    public $prefix = 'wp_';
    public $last_error = '';
    public $insert_id;
    public $locked = false;
    public $db;

    function __construct() {
        $this->db = new PDO( 'sqlite::memory:' );
        $this->db->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
        $this->db->exec( 'CREATE TABLE wp_bp_services (id INTEGER PRIMARY KEY, duration INTEGER);
            INSERT INTO wp_bp_services VALUES (1,60), (2,30), (3,0);
            CREATE TABLE wp_bp_bookings (id INTEGER PRIMARY KEY, service_id INTEGER, booking_time TEXT,
                status TEXT, user_name TEXT, user_email TEXT, phone TEXT)' );
    }

    function prepare( $query, ...$args ) {
        return preg_replace_callback( '/%[ds]/', function ( $match ) use ( &$args ) {
            $value = array_shift( $args );
            return '%d' === $match[0] ? (int) $value : $this->db->quote( $value );
        }, $query );
    }

    function get_results( $query ) { return $this->db->query( $query )->fetchAll( PDO::FETCH_OBJ ); }
    function get_row( $query ) { return $this->db->query( $query )->fetchObject(); }

    function get_var( $query ) {
        if ( strpos( $query, 'SELECT GET_LOCK(' ) === 0 ) {
            if ( $this->locked ) return '0';
            $this->locked = true;
        } elseif ( strpos( $query, 'SELECT RELEASE_LOCK(' ) === 0 ) {
            $this->locked = false;
        } else {
            throw new Exception( $query );
        }
        return '1';
    }

    function insert( $table, $data ) {
        if ( ! $this->locked ) throw new Exception( 'Unserialized insert' );
        $keys = implode( ',', array_keys( $data ) );
        $params = implode( ',', array_fill( 0, count( $data ), '?' ) );
        $this->db->prepare( "INSERT INTO $table ($keys) VALUES ($params)" )->execute( array_values( $data ) );
        $this->insert_id = (int) $this->db->lastInsertId();
        return 1;
    }

    function update( $table, $data, $where ) {
        if ( ! $this->locked ) throw new Exception( 'Unserialized update' );
        return $this->db->prepare( "UPDATE $table SET status = ? WHERE id = ?" )
            ->execute( array( $data['status'], $where['id'] ) );
    }
}

function check( $ok, $label ) {
    if ( ! $ok ) throw new Exception( $label );
    echo "PASS $label\n";
}
function book( $id, $time ) {
    return bp_create_booking( $id, 'Test', 'test@example.org', "2031-01-06 $time:00" );
}

$wpdb = new TestDatabase();
$now = new DateTimeImmutable( '2031-01-01 09:00', wp_timezone() );
$date = '2031-01-06';
$options['booking_plugin_availability']['Hétfő'] = array( 'available' => 1, 'start' => '09:00', 'end' => '12:00' );
check( get_available_time_slots( 1, $date ) === array( '09:00', '10:00', '11:00' ), 'closing boundary' );
check( ! get_available_time_slots( 3, $date ) && ! get_available_time_slots( 42, $date ), 'invalid duration or service' );
check( ! get_available_time_slots( 1, '2031-02-31' ) && ! get_available_time_slots( 1, '2031-01-07' ), 'invalid date or closed weekday' );
check( ! book( 2, '09:15' ) && ! book( 1, '12:00' ), 'off-grid and out-of-hours submissions' );
$first = book( 1, '09:00' );
check( $first && get_available_time_slots( 2, $date ) === array( '10:00', '10:30', '11:00', '11:30' ), 'pending hour blocks both half-hours' );
check( ! book( 2, '09:30' ) && ! $wpdb->locked, 'stale form rejected and lock released' );
check( bp_update_booking_status( $first, 'approved' ) && ! book( 2, '09:00' ), 'approval excludes itself and blocks other services' );
check( bp_update_booking_status( $first, 'rejected' ) && book( 2, '09:30' ), 'rejection releases time' );
check( ! book( 1, '09:00' ), 'longer service cannot cover a later appointment' );
check( ! bp_update_booking_status( $first, 'approved' ) && bp_get_booking( $first )->status === 'rejected', 'no conflicting reapproval' );
check( book( 1, '10:00' ), 'adjacent booking allowed' );
$wpdb->db->exec( 'DELETE FROM wp_bp_bookings' );
$options['booking_plugin_options']['break_duration'] = 15;
check( book( 1, '09:00' ) && get_available_time_slots( 2, $date ) === array( '10:30', '11:15' ), 'break after existing appointment' );
$wpdb->db->exec( "UPDATE wp_bp_bookings SET booking_time='2031-01-06 09:30:00'" );
check( ! book( 2, '09:00' ), 'break before existing appointment' );
$wpdb->db->exec( 'DELETE FROM wp_bp_bookings' );
$options['booking_plugin_options']['break_duration'] = 0;
$now = new DateTimeImmutable( '2031-01-04 09:01', wp_timezone() );
check( get_available_time_slots( 1, $date ) === array( '10:00', '11:00' ), 'rolling cutoff keeps the original grid' );
$now = new DateTimeImmutable( '2031-01-04 09:00', wp_timezone() );
check( book( 2, '09:00' ), 'exactly 48 hours is accepted' );
$now = new DateTimeImmutable( '2031-01-05 09:00', wp_timezone() );
check( bp_update_booking_status( $wpdb->insert_id, 'approved' ), 'approval within the notice period' );
$now = new DateTimeImmutable( '2031-01-01 09:00', wp_timezone() );
$wpdb->db->exec( "UPDATE wp_bp_bookings SET booking_time='2031-01-05 23:00:00'" );
$options['booking_plugin_options']['break_duration'] = 600;
check( ! book( 2, '09:00' ), 'previous day break extends into opening hours' );
$options['booking_plugin_options']['break_duration'] = 0;
$wpdb->locked = true;
check( ! book( 2, '10:00' ) && $wpdb->locked, 'lock timeout cannot insert or release another writer' );
$wpdb->locked = false;
$wpdb->last_error = 'read failed';
check( ! book( 2, '10:00' ) && ! $wpdb->locked, 'calendar read failure blocks insertion' );
