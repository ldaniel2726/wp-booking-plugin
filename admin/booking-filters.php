<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<form method="get" class="bp-filters">
    <input type="hidden" name="page" value="manage-bookings">
    <label>Állapot
        <select name="bp_status">
            <option value="">Minden állapot</option>
            <?php foreach ( $labels as $value => $label ) : ?>
                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Dátum <input type="date" name="bp_date" value="<?php echo esc_attr( $date ); ?>"></label>
    <button class="button button-primary">Szűrés</button>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=manage-bookings' ) ); ?>">Szűrők törlése</a>
</form>
