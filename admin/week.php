<?php
defined( 'ABSPATH' ) || exit;
$week = sanitize_text_field( wp_unslash( $_GET['bp_week'] ?? '' ) );
$anchor = bp_parse_local_time( $week, 'Y-m-d' ) ?: $today;
$schedule = bp_week_schedule( $anchor );
?>
<h2>Heti naptár</h2>
<?php foreach ( array( 'Előző hét' => $anchor->modify( '-7 days' ), 'Mai hét' => $today, 'Következő hét' => $anchor->modify( '+7 days' ) ) as $label => $target ) : ?>
    <a class="button" href="<?php echo esc_url( add_query_arg( 'bp_week', $target->format( 'Y-m-d' ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
<?php endforeach; ?>
<table class="widefat striped">
    <?php foreach ( $schedule as $day => $items ) : ?>
    <tr>
        <th scope="row"><a href="<?php echo esc_url( add_query_arg( 'bp_date', $day, admin_url( 'admin.php?page=manage-bookings' ) ) ); ?>">
            <?php echo esc_html( $day . ' · ' . bp_weekdays()[ (int) bp_parse_local_time( $day, 'Y-m-d' )->format( 'N' ) - 1 ] ); ?>
        </a></th>
        <td>
            <?php if ( ! $items ) echo '—'; ?>
            <?php foreach ( $items as $item ) : ?>
                <div><?php echo esc_html( implode( ' · ', array( substr( $item->booking_time, 11, 5 ), $item->service, $item->user_name, bp_booking_labels()[ $item->status ] ) ) ); ?></div>
            <?php endforeach; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
