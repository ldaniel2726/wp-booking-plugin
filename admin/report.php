<?php
defined( 'ABSPATH' ) || exit;
$month = sanitize_text_field( wp_unslash( $_GET['bp_month'] ?? '' ) );
$period = ( bp_parse_local_time( $month, 'Y-m' ) ?: $today )->modify( 'first day of this month' );
$report = bp_monthly_report( $period );
?>
<h2>Havi statisztika · <?php echo esc_html( $period->format( 'Y-m' ) ); ?></h2>
<p>A foglalás időpontja szerint, a jelenlegi állapottal.</p>
<?php foreach ( array( 'Előző hónap' => '-1 month', 'Következő hónap' => '+1 month' ) as $label => $offset ) : ?>
    <a class="button" href="<?php echo esc_url( add_query_arg( 'bp_month', $period->modify( $offset )->format( 'Y-m' ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
<?php endforeach; ?>
<?php if ( $report ) : ?>
<div style="overflow:auto">
<table class="widefat striped">
    <thead><tr><th>Szolgáltatás</th>
        <?php foreach ( bp_booking_labels() as $label ) : ?><th><?php echo esc_html( $label ); ?></th><?php endforeach; ?>
        <th>Összesen</th>
    </tr></thead>
    <tbody>
    <?php foreach ( $report as $line ) : ?>
        <tr><th scope="row"><?php echo esc_html( $line->name ?? '#' . $line->service_id ); ?></th>
        <?php foreach ( bp_booking_labels() as $key => $label ) : ?><td><?php echo (int) $line->$key; ?></td><?php endforeach; ?>
        <td><?php echo (int) $line->total; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else : ?>
    <p>Ebben a hónapban nincs foglalás.</p>
<?php endif; ?>
