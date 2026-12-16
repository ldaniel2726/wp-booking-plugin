<style type="text/css">
    .booking-form {
        max-width: 500px;
        margin: 40px auto;
        background: #f9f9f9;
        padding: 25px 30px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        border-radius: 8px;
        border: 1px solid rgb(96, 97, 74);
        font-family: "Arial", sans-serif;
    }
    .booking-form h2 {
        text-align: center;
        margin-bottom: 20px;
        font-weight: bold;
        color: #4a4a4a;
    }
    .booking-field {
        margin-bottom: 20px;
    }
    .booking-field label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
        font-size: 14px;
        color: #333;
    }

    .booking-field input[type="tel"],
    .booking-field input[type="text"],
    .booking-field input[type="email"] {
        width: 100% !important;
    }

    .booking-field input[type="tel"],
    .booking-field input[type="text"],
    .booking-field input[type="email"],
    .booking-field input[type="date"],
    .booking-field select {
        width: 100%;
        padding: 12px;
        border: 1px solid #bfbfbf;
        border-radius: 5px;
        font-size: 14px;
        box-sizing: border-box;
        background-color: #fff;
    }
    
    .booking-field input[type="tel"]:focus,
    .booking-field input[type="text"]:focus,
    .booking-field input[type="email"]:focus,
    .booking-field input[type="date"]:focus,
    .booking-field select:focus {
        border-color: #6c9e78;
        outline: 2px solid #456849;
        outline-offset: 2px;
    }
    
    .booking-field select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 4 5"><path fill="%236c9e78" d="M2 0L0 2h4z"/></svg>'); /* Custom arrow icon */
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 10px;
    }
    
    .booking-field select:hover {
        cursor: pointer;
    }

    .booking-field input[type="submit"] {
        width: 100%;
        padding: 12px;
        border: none;
        background-color: rgb(96, 97, 74);
        color: #fff;
        font-size: 16px;
        font-weight: bold;
        border-radius: 5px;
        cursor: pointer;
        transition: background-color 0.3s ease, transform 0.2s ease;
    }
    .booking-form [data-slot-status] { color: #304933; line-height: 1.5; }
    .booking-form input[type="submit"]:disabled { opacity: 0.6; cursor: not-allowed; }
    .booking-form select { padding-right: 28px; }
    .booking-field input[type="submit"]:enabled:hover {
        background-color: #557a5b;
        transform: scale(1.02);
    }
</style>

<?php $form_id = wp_unique_id( 'bp-form-' ); ?>
<form id="<?php echo esc_attr( $form_id ); ?>" data-bp-form class="booking-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <h2><?php _e('Időpontfoglalás', 'booking-plugin'); ?></h2>
    
    <div class="booking-field">
        <label for="<?php echo esc_attr( $form_id ); ?>-name"><?php _e('Név', 'booking-plugin'); ?>:</label>
        <input type="text" id="<?php echo esc_attr( $form_id ); ?>-name" name="name" autocomplete="name" maxlength="255" required>
    </div>
    
    <div class="booking-field">
        <label for="<?php echo esc_attr( $form_id ); ?>-email"><?php _e('Email cím', 'booking-plugin'); ?>:</label>
        <input type="email" id="<?php echo esc_attr( $form_id ); ?>-email" name="email" autocomplete="email" maxlength="255" required>
    </div>

    <div class="booking-field">
        <label for="<?php echo esc_attr( $form_id ); ?>-phone"><?php _e('Telefonszám', 'booking-plugin'); ?>:</label>
        <input type="tel" id="<?php echo esc_attr( $form_id ); ?>-phone" name="phone" autocomplete="tel" maxlength="30" required>
    </div>
    
    <div class="booking-field">
        <label for="<?php echo esc_attr( $form_id ); ?>-service"><?php _e('Szolgáltatás', 'booking-plugin'); ?>:</label>
        <select id="<?php echo esc_attr( $form_id ); ?>-service" name="service" required>
            <option value=""><?php _e('Válasszon szolgáltatást', 'booking-plugin'); ?></option>
            <?php
            $services = bp_get_services();
            foreach ($services as $service) {
                if ( $service->duration < 1 || $service->duration > 1440 ) {
                    continue;
                }
                echo '<option value="' . esc_attr($service->id) . '">' . esc_html($service->name) . ' (' . (int) $service->duration . ' perc)</option>';
            }
            ?>
        </select>
    </div>
    
    <div class="booking-field">
        <label for="<?php echo esc_attr( $form_id ); ?>-date"><?php _e('Dátum', 'booking-plugin'); ?>:</label>
        <input type="date" id="<?php echo esc_attr( $form_id ); ?>-date" name="date" required min="<?php echo esc_attr( bp_earliest_start()->format( 'Y-m-d' ) ); ?>">
    </div>
    
    <div class="booking-field">
        <label for="<?php echo esc_attr( $form_id ); ?>-time"><?php _e('Időpont', 'booking-plugin'); ?>:</label>
        <select id="<?php echo esc_attr( $form_id ); ?>-time" name="time" required disabled>
            <option value=""><?php _e('Először válasszon szolgáltatást és dátumot', 'booking-plugin'); ?></option>
        </select>
    </div>
    
    <small>Időzóna: <?php echo esc_html( wp_timezone()->getName() ); ?></small>
    <p role="status" data-slot-status></p>
    <button type="button" data-retry hidden>Újrapróbálkozás</button>
    <input type="hidden" name="bp_booking_nonce" value="<?php echo esc_attr( wp_create_nonce( 'bp_submit_booking' ) ); ?>">
    <input type="hidden" name="action" value="submit_booking">
    
    <div class="booking-field">
        <input type="submit" disabled value="<?php _e('Foglalás', 'booking-plugin'); ?>">
    </div>
</form>
