<!-- This file contains the HTML structure for the booking form that users will interact with. -->
<style type="text/css">
    .booking-form {
        max-width: 500px;
        margin: 40px auto;
        background: #fff;
        padding: 20px 30px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        border-radius: 5px;
        font-family: "Helvetica Neue",Helvetica,Arial,sans-serif;
    }
    .booking-form h2 {
        text-align: center;
        margin-bottom: 20px;
        font-weight: normal;
        color: #333;
    }
    .booking-field {
        margin-bottom: 15px;
    }
    .booking-field label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
        font-size: 14px;
        color: #555;
    }
    .booking-field input[type="text"],
    .booking-field input[type="email"],
    .booking-field input[type="date"],
    .booking-field select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 3px;
        font-size: 14px;
        box-sizing: border-box;
    }
    .booking-field input[type="submit"] {
        width: 100%;
        padding: 10px;
        border: none;
        background: #0073aa;
        color: #fff;
        font-size: 16px;
        border-radius: 3px;
        cursor: pointer;
        transition: background 0.3s ease;
    }
    .booking-field input[type="submit"]:hover {
        background: #005177;
    }
</style>

<form id="booking-form" class="booking-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <h2><?php _e('Időpontfoglalás', 'booking-plugin'); ?></h2>
    
    <div class="booking-field">
        <label for="name"><?php _e('Név', 'booking-plugin'); ?>:</label>
        <input type="text" id="name" name="name" required>
    </div>
    
    <div class="booking-field">
        <label for="email"><?php _e('Email cím', 'booking-plugin'); ?>:</label>
        <input type="email" id="email" name="email" required>
    </div>
    
    <div class="booking-field">
        <label for="service"><?php _e('Szolgáltatás', 'booking-plugin'); ?>:</label>
        <select id="service" name="service" required>
            <option value=""><?php _e('Válasszon szolgáltatást', 'booking-plugin'); ?></option>
            <?php
            // Fetch services from the database and populate the dropdown
            $services = bp_get_services(); // Assume this function fetches services
            foreach ($services as $service) {
                echo '<option value="' . esc_attr($service->id) . '">' . esc_html($service->name) . '</option>';
            }
            ?>
        </select>
    </div>
    
    <div class="booking-field">
        <label for="date"><?php _e('Dátum', 'booking-plugin'); ?>:</label>
        <input type="date" id="date" name="date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
    </div>
    
    <div class="booking-field">
        <label for="time"><?php _e('Időpont', 'booking-plugin'); ?>:</label>
        <select id="time" name="time" required>
            <option value=""><?php _e('Először válasszon szolgáltatást és dátumot', 'booking-plugin'); ?></option>
        </select>
    </div>
    
    <!-- Hidden field to indicate our booking submission action -->
    <input type="hidden" name="action" value="submit_booking">
    
    <div class="booking-field">
        <input type="submit" value="<?php _e('Foglalás', 'booking-plugin'); ?>">
    </div>
</form>