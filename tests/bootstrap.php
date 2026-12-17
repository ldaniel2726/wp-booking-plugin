<?php
// Shared SQLite calendar and fixed WordPress clock for CLI tests.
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

    function delete( $table, $where ) {
        if ( ! $this->locked ) throw new Exception( 'Unserialized delete' );
        $statement = $this->db->prepare( "DELETE FROM $table WHERE id = ?" );
        $statement->execute( array( $where['id'] ) );
        return $statement->rowCount();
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
        $sets = implode( ', ', array_map( fn( $key ) => "$key = ?", array_keys( $data ) ) );
        $query = $this->db->prepare( "UPDATE $table SET $sets WHERE id = ?" );
        $query->execute( array_merge( array_values( $data ), array( $where['id'] ) ) );
        return $query->rowCount();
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
