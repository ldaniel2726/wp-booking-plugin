<?php
require __DIR__ . '/bootstrap.php';
define( 'BOOKING_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'BOOKING_PLUGIN_URL', '/booking/' );
function add_action() {}
function add_menu_page() { return 'booking'; }
function add_submenu_page( $parent, $title, $menu, $cap, $slug ) { return $slug; }
function wp_enqueue_style( $name ) { $GLOBALS['assets'][] = $name; }
function wp_enqueue_script( $name ) { $GLOBALS['assets'][] = $name; }
require __DIR__ . '/../admin/admin-interface.php';
$admin = new BookingPluginAdmin();
$assets = array();
$admin->add_admin_menu();
$admin->enqueue_scripts( 'edit.php' );
check( ! $assets, 'other admin screens receive no booking assets' );
$admin->enqueue_scripts( 'manage-bookings' );
check( 2 === count( $assets ), 'plugin screens receive one script and one stylesheet' );
