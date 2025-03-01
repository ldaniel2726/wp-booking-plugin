<!-- This file contains the HTML structure for the booking form that users will interact with. -->
<form id="booking-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <h2><?php _e('Időpontfoglalás', 'booking-plugin'); ?></h2>
    
    <label for="name"><?php _e('Név', 'booking-plugin'); ?>:</label>
    <input type="text" id="name" name="name" required>

    <label for="email"><?php _e('Email cím', 'booking-plugin'); ?>:</label>
    <input type="email" id="email" name="email" required>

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

    <label for="date"><?php _e('Dátum', 'booking-plugin'); ?>:</label>
    <input type="date" id="date" name="date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">

    <label for="time"><?php _e('Időpont', 'booking-plugin'); ?>:</label>
    <select id="time" name="time" required>
        <option value=""><?php _e('Először válasszon szolgáltatást és dátumot', 'booking-plugin'); ?></option>
    </select>

    <!-- Hidden field to indicate our booking submission action -->
    <input type="hidden" name="action" value="submit_booking">
    <input type="submit" value="<?php _e('Foglalás', 'booking-plugin'); ?>">
</form>