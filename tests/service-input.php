<?php
require __DIR__ . '/bootstrap.php';

foreach ( array( 0, -1, 1441, '60min', '2.5', array() ) as $bad ) {
    check( ! bp_add_service( 'Consultation', $bad ) && ! bp_edit_service( 1, 'Consultation', $bad ), 'invalid duration rejected' );
}
check( ! bp_valid_service( '  ', 15 ), 'blank service name' );
check( bp_valid_service( 'Consultation', '1' ) && bp_valid_service( 'Consultation', 1440 ), 'both duration boundaries accepted' );
check( ! bp_edit_service( 100, 'Missing', 15 ) && ! $wpdb->locked, 'missing service cannot report success' );
