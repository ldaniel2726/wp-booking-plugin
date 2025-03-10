<?php
function send_admin_notification($booking_details) {
    $admin_email = get_option('admin_email');
    $subject = 'Új foglalás érkezett';
    
    $message  = '<h2>Új foglalás érkezett</h2>';
    $message .= '<p><strong>Név:</strong> ' . esc_html($booking_details['name']) . '</p>';
    $message .= '<p><strong>Email cím:</strong> ' . esc_html($booking_details['email']) . '</p>';
    $message .= '<p><strong>Telefonszám:</strong> ' . esc_html($booking_details['phone']) . '</p>';
    $message .= '<p><strong>Szolgáltatás azonosító:</strong> ' . intval($booking_details['service_id']) . '</p>';
    $message .= '<p><strong>Foglalás ideje:</strong> ' . esc_html($booking_details['booking_time']) . '</p>';

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: Lélekutazás <wordpress@lelekutazas.hu>',
    );
    wp_mail($admin_email, $subject, $message, $headers);
}

function send_user_acceptance_email($user_email, $booking_details) {
    $subject = 'Foglalásod jóváhagyása';
    
    $message  = '<h2>Kedves Ügyfelünk!</h2>';
    $message .= '<p>A foglalásod sikeresen jóváhagyásra került.</p>';
    $message .= '<p><strong>Foglalás ideje:</strong> ' . esc_html($booking_details['booking_time']) . '</p>';
    $message .= '<p>Köszönjük, hogy a mi szolgáltatásunkat választottad!</p>';
    
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: Lélekutazás <wordpress@lelekutazas.hu>',
    );
    wp_mail($user_email, $subject, $message, $headers);
}

function send_user_decline_email($user_email, $booking_details) {
    $subject = 'Foglalásod elutasítása';
    
    $message  = '<h2>Kedves Ügyfelünk!</h2>';
    $message .= '<p>Sajnáljuk, de a foglalásodat elutasítottuk.</p>';
    $message .= '<p>Kérjük, lépj velünk kapcsolatba további egyeztetés céljából.</p>';
    $message .= '<p><strong>Foglalás ideje:</strong> ' . esc_html($booking_details['booking_time']) . '</p>';
    $message .= '<p>Köszönjük a megértésed.</p>';
    
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: Lélekutazás <wordpress@lelekutazas.hu>',
    );
    wp_mail($user_email, $subject, $message, $headers);
}
?>
