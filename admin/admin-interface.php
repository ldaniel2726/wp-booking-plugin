<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; 
}

require_once __DIR__ . '/../includes/booking-list.php';

require_once __DIR__ . '/../includes/export.php';
add_action( 'admin_post_bp_export', 'bp_export_download' );

require_once __DIR__ . '/../includes/move.php';
add_action( 'admin_post_bp_move', 'bp_move_handler' );

class BookingPluginAdmin {
    private $screens = array();

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );

        
        add_action( 'admin_post_update_booking_status', [ $this, 'handle_update_booking_status' ] );
        add_action( 'admin_post_delete_booking', [ $this, 'handle_delete_booking' ] );
        
        
        add_action( 'admin_post_add_service', [ $this, 'handle_add_service' ] );
        add_action( 'admin_post_edit_service', [ $this, 'handle_edit_service' ] );
        add_action( 'admin_post_delete_service', [ $this, 'handle_delete_service' ] );
    }

    public function add_admin_menu() {
        $this->screens[] = add_menu_page(
            'Foglalási Bővítmény',
            'Foglalási Bővítmény',
            'manage_options',
            'booking-plugin',
            [ $this, 'admin_dashboard' ],
            'dashicons-calendar-alt',
            6
        );

        $this->screens[] = add_submenu_page(
            'booking-plugin',
            'Foglalások Kezelése',
            'Foglalások Kezelése',
            'manage_options',
            'manage-bookings',
            [ $this, 'manage_bookings' ]
        );

        $this->screens[] = add_submenu_page(
            'booking-plugin',
            'Szolgáltatások Kezelése',
            'Szolgáltatások Kezelése',
            'manage_options',
            'manage-services',
            [ $this, 'manage_services' ]
        );

        $this->screens[] = add_submenu_page(
            'booking-plugin',
            'Foglalási Beállítások',
            'Foglalási Beállítások',
            'manage_options',
            'booking-plugin-settings',
            [ $this, 'booking_settings' ]
        );
    }

    public function enqueue_scripts( $hook ) {
        if ( ! in_array( $hook, $this->screens, true ) ) {
            return;
        }
        wp_enqueue_style( 'booking-plugin-admin-style', BOOKING_PLUGIN_URL . 'assets/css/admin.css',
            array(), filemtime( BOOKING_PLUGIN_DIR . 'assets/css/admin.css' ) );
        wp_enqueue_script( 'booking-plugin-admin-script', BOOKING_PLUGIN_URL . 'assets/js/admin.js',
            array(), filemtime( BOOKING_PLUGIN_DIR . 'assets/js/admin.js' ), true );
    }

    public function admin_dashboard() {
        echo '<div class="wrap bp-admin">';
        echo '<h1>Foglalási Bővítmény Vezérlőpult</h1>';
        $today = current_datetime();
        include __DIR__ . '/week.php';
        include __DIR__ . '/report.php';
        $totals = bp_booking_totals( $today );
        if ( $totals ) {
            $url = admin_url( 'admin.php?page=manage-bookings' );
            echo '<div class="bp-stats">';
            echo '<a href="' . esc_url( add_query_arg( 'bp_status', 'pending', $url ) ) . '"><strong>'
                . (int) $totals->pending . '</strong>Jóváhagyásra vár</a>';
            $approved = add_query_arg( array( 'bp_status' => 'approved', 'bp_date' => $today->format( 'Y-m-d' ) ), $url );
            echo '<a href="' . esc_url( $approved ) . '"><strong>'
                . (int) $totals->today . '</strong>Ma esedékes jóváhagyott foglalás</a>';
            echo '</div>';
        }
        echo '<ul>';
        echo '<li><a href="' . admin_url( 'admin.php?page=manage-bookings' ) . '">Foglalások Kezelése</a></li>';
        echo '<li><a href="' . admin_url( 'admin.php?page=manage-services' ) . '">Szolgáltatások Kezelése</a></li>';
        echo '<li><a href="' . admin_url( 'admin.php?page=booking-plugin-settings' ) . '">Foglalási Beállítások</a></li>';
        echo '</ul>';
        
        echo '<h2>Shortcode használata</h2>';
        echo '<p>A foglalási űrlap megjelenítéséhez helyezze el a következő shortcode-ot egy oldal vagy bejegyzés tartalmába:</p>';
        echo '<p><code>[booking_form]</code></p>';
        
        echo '</div>';
    }

    public function manage_bookings() {
        echo '<div class="wrap bp-admin">';
        echo '<h1>Foglalások Kezelése</h1>';

        $labels = bp_booking_labels();
        $status = sanitize_key( $_GET['bp_status'] ?? '' );
        $date = sanitize_text_field( wp_unslash( $_GET['bp_date'] ?? '' ) );
        $result = bp_booking_page( $status, $date, (int) ( $_GET['paged'] ?? 1 ) );
        $bookings = $result['bookings'];
        include __DIR__ . '/booking-filters.php';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        echo '<input type="hidden" name="action" value="bp_export">';
        echo '<input type="hidden" name="bp_date" value="' . esc_attr( $date ) . '">';
        echo '<input type="hidden" name="bp_status" value="' . esc_attr( $status ) . '">';
        wp_nonce_field( 'bp_export' );
        echo '<button class="button">Szűrt lista letöltése (CSV)</button></form>';

        if ( $bookings ) {
            echo '<table class="widefat striped bp-table">';
            echo '<tr>';
            echo '<th>ID</th>';
            echo '<th>Szolgáltatás</th>';
            echo '<th>Név</th>';
            echo '<th>Email</th>';
            echo '<th>Telefonszám</th>';
            echo '<th>Foglalás Ideje</th>';
            echo '<th>Állapot</th>';
            echo '<th>Műveletek</th>';
            echo '</tr>';
            foreach ( $bookings as $booking ) {
                echo '<tr>';
                echo '<td>' . esc_html( $booking->id ) . '</td>';
                echo '<td>' . esc_html( $booking->service_name ?? '#' . $booking->service_id ) . '</td>';
                echo '<td>' . esc_html( $booking->user_name ) . '</td>';
                echo '<td>' . esc_html( $booking->user_email ) . '</td>';
                echo '<td>' . esc_html( $booking->phone ) . '</td>';
                echo '<td>' . esc_html( $booking->booking_time ) . '</td>';
                echo '<td>' . esc_html( $labels[ $booking->status ] ?? $booking->status ) . '</td>';
                echo '<td>';
                if ( in_array( $booking->status, array( 'approved', 'pending' ), true ) ) {
                    include __DIR__ . '/move.php';
                }
                if ( ! in_array( $booking->status, array( 'approved', 'cancelled' ), true ) ) {
                    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline;">';
                    echo '<input type="hidden" name="action" value="update_booking_status">';
                    echo '<input type="hidden" name="booking_id" value="' . intval( $booking->id ) . '">';
                    echo '<input type="hidden" name="status" value="approved">';
                    wp_nonce_field( 'update_booking_status_nonce', 'update_booking_status_nonce_field' );
                    echo '<input type="submit" class="button" value="Jóváhagyás">';
                    echo '</form> ';
                }
                if ( ! in_array( $booking->status, array( 'rejected', 'cancelled' ), true ) ) {
                    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline;">';
                    echo '<input type="hidden" name="action" value="update_booking_status">';
                    echo '<input type="hidden" name="booking_id" value="' . intval( $booking->id ) . '">';
                    echo '<input type="hidden" name="status" value="rejected">';
                    wp_nonce_field( 'update_booking_status_nonce', 'update_booking_status_nonce_field' );
                    echo '<input type="submit" class="button" value="Elutasítás">';
                    echo '</form> ';
                }
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline;margin-left:5px;">';
                echo '<input type="hidden" name="action" value="delete_booking">';
                echo '<input type="hidden" name="booking_id" value="' . intval( $booking->id ) . '">';
                wp_nonce_field( 'delete_booking_nonce', 'delete_booking_nonce_field' );
                echo '<input type="submit" class="button" value="Törlés">';
                echo '</form>';
                echo '</td>';
                echo '</tr>';
            }
            echo '</table>';
            if ( $result['pages'] > 1 ) {
                $base = add_query_arg( array( 'page' => 'manage-bookings', 'bp_date' => $date,
                    'bp_status' => $status, 'paged' => 999999999 ), admin_url( 'admin.php' ) );
                echo wp_kses_post( paginate_links( array(
                    'base' => str_replace( '999999999', '%#%', $base ),
                    'current' => $result['page'], 'total' => $result['pages'],
                ) ) );
            }
        } else {
            echo '<p>Nincsenek foglalások.</p>';
        }
        echo '</div>';
    }

    public function manage_services() {
        echo '<div class="wrap bp-admin">';
        echo '<h1>Szolgáltatások Kezelése</h1>';

        if ( isset( $_GET['message'] ) ) {
            $message = sanitize_text_field( $_GET['message'] );
            if ( $message === 'service_added' ) {
                echo '<div class="notice notice-success inline">Új szolgáltatás sikeresen hozzáadva.</div>';
            } elseif ( $message === 'service_updated' ) {
                echo '<div class="notice notice-success inline">Szolgáltatás sikeresen frissítve.</div>';
            } elseif ( $message === 'service_deleted' ) {
                echo '<div class="notice notice-success inline">Szolgáltatás sikeresen törölve.</div>';
            }
        }

        echo '<div id="new-service-form" style="display:block; margin-top:20px;">';
        echo '<h2>Új Szolgáltatás Hozzáadása</h2>';
        echo '<form id="service-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        echo '<input type="hidden" name="action" value="add_service">';
        wp_nonce_field( 'add_service_nonce', 'add_service_nonce_field' );
        echo '<label>Szolgáltatás Neve:</label> ';
        echo '<input type="text" name="service_name" required><br><br>';
        echo '<label>Időtartam (perc):</label> ';
        echo '<input type="number" name="duration" min="1" max="1440" required><br><br>';
        echo '<input type="submit" value="Hozzáadás" class="button">';
        echo '</form>';
        echo '</div>';

        $services = bp_get_services();
        if ( $services ) {
            echo '<table class="widefat striped bp-table" style="margin-top:20px;">';
            echo '<tr>';
            echo '<th>ID</th>';
            echo '<th>Név</th>';
            echo '<th>Időtartam</th>';
            echo '<th>Műveletek</th>';
            echo '</tr>';
            foreach ( $services as $service ) {
                echo '<tr>';
                echo '<td>' . esc_html( $service->id ) . '</td>';
                echo '<td>';
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline;">';
                echo '<input type="hidden" name="action" value="edit_service">';
                echo '<input type="hidden" name="service_id" value="' . intval( $service->id ) . '">';
                wp_nonce_field( 'edit_service_nonce', 'edit_service_nonce_field' );
                echo '<input type="text" name="service_name" value="' . esc_attr( $service->name ) . '" required>';
                echo '<input type="number" name="duration" min="1" max="1440" value="' . esc_attr( $service->duration ) . '" required>';
                echo '<input type="submit" class="button" value="Frissítés">';
                echo '</form>';
                echo '</td>';
                echo '<td>' . esc_html( $service->duration ) . '</td>';
                echo '<td>';
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline;margin-left:5px;">';
                echo '<input type="hidden" name="action" value="delete_service">';
                echo '<input type="hidden" name="service_id" value="' . intval( $service->id ) . '">';
                wp_nonce_field( 'delete_service_nonce', 'delete_service_nonce_field' );
                echo '<input type="submit" class="button" value="Törlés">';
                echo '</form>';
                echo '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p>Nincsenek szolgáltatások.</p>';
        }
        echo '</div>';
    }

    public function booking_settings() {
        if ( function_exists( 'booking_plugin_settings_page' ) ) {
            booking_plugin_settings_page();
        } else {
            echo '<div class="wrap bp-admin"><p>Beállítási oldal nem érhető el.</p></div>';
        }
    }

    

    public function handle_update_booking_status() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Jogosulatlan felhasználó' );
        }
        if ( ! isset( $_POST['update_booking_status_nonce_field'] ) || ! wp_verify_nonce( $_POST['update_booking_status_nonce_field'], 'update_booking_status_nonce' ) ) {
            wp_die( 'Nonce ellenőrzés sikertelen' );
        }
        $booking_id = intval( $_POST['booking_id'] );
        $status = sanitize_text_field( $_POST['status'] );
    
        
        $changed = bp_update_booking_status( $booking_id, $status );
        if ( 0 === $changed ) {
            wp_safe_redirect( admin_url( 'admin.php?page=manage-bookings' ) );
            exit;
        }
        if ( false === $changed ) {
            wp_die( 'Nem sikerült módosítani a foglalást. Ellenőrizd az időpontütközéseket.' );
        }
    
        
        $booking = bp_get_booking( $booking_id );
        if ( ! $booking ) {
            wp_die( 'Foglalás nem található.' );
        }
        
        
        $booking_details = array(
            'id'           => $booking->id,
            'service_id'   => $booking->service_id,
            'booking_time' => $booking->booking_time,
            'name'         => $booking->user_name,
            'email'        => $booking->user_email,
        );
        
        
        if ( $status === 'approved' ) {
            send_user_acceptance_email( $booking->user_email, $booking_details );
        } elseif ( $status === 'rejected' ) {
            send_user_decline_email( $booking->user_email, $booking_details );
        }
    
        wp_redirect( admin_url( 'admin.php?page=manage-bookings' ) );
        exit;
    }

    public function handle_delete_booking() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Jogosulatlan felhasználó' );
        }
        if ( ! isset( $_POST['delete_booking_nonce_field'] ) || ! wp_verify_nonce( $_POST['delete_booking_nonce_field'], 'delete_booking_nonce' ) ) {
            wp_die( 'Nonce ellenőrzés sikertelen' );
        }
        $booking_id = intval( $_POST['booking_id'] );
        delete_booking( $booking_id );
        wp_redirect( admin_url( 'admin.php?page=manage-bookings' ) );
        exit;
    }

    public function handle_add_service() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Jogosulatlan felhasználó' );
        }
        if ( ! isset( $_POST['add_service_nonce_field'] ) || ! wp_verify_nonce( $_POST['add_service_nonce_field'], 'add_service_nonce' ) ) {
            wp_die( 'Nonce ellenőrzés sikertelen' );
        }
        $name = sanitize_text_field( wp_unslash( $_POST['service_name'] ?? '' ) );
        $duration = $_POST['duration'] ?? null;
        if ( bp_add_service( $name, $duration ) ) {
            wp_redirect( admin_url( 'admin.php?page=manage-services&message=service_added' ) );
            exit;
        } else {
            wp_die( 'Érvénytelen szolgáltatás adat.' );
        }
    }

    public function handle_edit_service() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Jogosulatlan felhasználó' );
        }
        if ( ! isset( $_POST['edit_service_nonce_field'] ) || ! wp_verify_nonce( $_POST['edit_service_nonce_field'], 'edit_service_nonce' ) ) {
            wp_die( 'Nonce ellenőrzés sikertelen' );
        }
        $service_id = intval( $_POST['service_id'] );
        $name = sanitize_text_field( wp_unslash( $_POST['service_name'] ?? '' ) );
        $duration = $_POST['duration'] ?? null;
        if ( $service_id && bp_edit_service( $service_id, $name, $duration ) ) {
            wp_redirect( admin_url( 'admin.php?page=manage-services&message=service_updated' ) );
            exit;
        } else {
            wp_die( 'Érvénytelen szolgáltatás adat.' );
        }
    }

    public function handle_delete_service() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Jogosulatlan felhasználó' );
        }
        if ( ! isset( $_POST['delete_service_nonce_field'] ) || ! wp_verify_nonce( $_POST['delete_service_nonce_field'], 'delete_service_nonce' ) ) {
            wp_die( 'Nonce ellenőrzés sikertelen' );
        }
        $service_id = intval( $_POST['service_id'] );
        if ( $service_id ) {
            if ( ! bp_delete_service( $service_id ) ) {
                wp_die( 'A szolgáltatás nem törölhető. Ellenőrizd a hozzá tartozó foglalásokat.', '', array( 'back_link' => true ) );
            }
            wp_redirect( admin_url( 'admin.php?page=manage-services&message=service_deleted' ) );
            exit;
        } else {
            wp_die( 'Érvénytelen szolgáltatás azonosító.' );
        }
    }
}

new BookingPluginAdmin();
?>