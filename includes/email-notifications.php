<?php
// email-notifications.php

function send_admin_notification($booking_details) {
    $admin_email = get_option('admin_email');
    $subject = 'Új foglalás érkezett';
    $message = 'Új foglalás részletei: ' . print_r($booking_details, true);
    
    wp_mail($admin_email, $subject, $message);
}

function send_user_confirmation($user_email, $booking_details) {
    $subject = 'Foglalás megerősítése';
    $message = 'Kedves Felhasználó, a foglalása sikeresen rögzítve lett. Részletek: ' . print_r($booking_details, true);
    
    wp_mail($user_email, $subject, $message);
}
?>