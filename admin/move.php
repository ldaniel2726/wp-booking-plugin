<?php defined( 'ABSPATH' ) || exit; ?>
<details>
    <summary>Áthelyezés</summary>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="bp_move">
        <input type="hidden" name="id" value="<?php echo (int) $booking->id; ?>">
        <input type="hidden" name="original" value="<?php echo esc_attr( $booking->booking_time ); ?>">
        <?php wp_nonce_field( 'bp_move_' . $booking->id, '_wpnonce', false ); ?>
        <label>Új időpont (helyi idő) <input type="datetime-local" name="target" required></label>
        <button class="button">Áthelyezés és értesítés</button>
    </form>
</details>
