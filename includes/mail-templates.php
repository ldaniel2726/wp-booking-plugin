<?php
defined( 'ABSPATH' ) || exit;

function bp_default_templates() {
    return array(
        'new' => array( 'subject' => 'Új foglalás érkezett', 'body' => 'Új foglalás érkezett' ),
        'approved' => array( 'subject' => 'Foglalásod jóváhagyása',
            'body' => "Kedves Ügyfelünk!\nA foglalásodat jóváhagytuk. Köszönjük, hogy minket választottál!" ),
        'rejected' => array( 'subject' => 'Foglalásod elutasítása',
            'body' => "Kedves Ügyfelünk!\nSajnáljuk, de a foglalásodat elutasítottuk. Kérjük, lépj velünk kapcsolatba további egyeztetés céljából." ),
    );
}

function bp_clean_templates( $input ) {
    $result = array();
    foreach ( bp_default_templates() as $key => $defaults ) {
        foreach ( $defaults as $field => $default ) {
            $value = $input[$key][$field] ?? '';
            if ( ! is_string( $value ) ) continue;
            $value = 'subject' === $field ? sanitize_text_field( str_replace( array( "\r", "\n" ), ' ', $value ) )
                : sanitize_textarea_field( $value );
            if ( '' !== trim( $value ) ) $result[$key][$field] = $value;
        }
    }
    return $result;
}

function bp_mail_copy( $key, $details ) {
    $template = ( get_option( 'bp_mail_templates', array() )[$key] ?? array() ) + bp_default_templates()[$key];
    $body = strtr( $template['body'], array( '{name}' => $details['name'] ?? '', '{time}' => $details['booking_time'] ) );
    return array( $template['subject'], '<p>' . nl2br( esc_html( $body ) ) . '</p>' );
}

function bp_template_fields( $args ) {
    $key = $args['key'];
    $defaults = bp_default_templates()[$key];
    $values = get_option( 'bp_mail_templates', array() )[$key] ?? array();
    $name = 'bp_mail_templates[' . $key . ']';
    ?>
    <label>Tárgy <input type="text" class="regular-text" name="<?php echo esc_attr( $name ); ?>[subject]"
        placeholder="<?php echo esc_attr( $defaults['subject'] ); ?>" value="<?php echo esc_attr( $values['subject'] ?? '' ); ?>"></label>
    <p><label>Üzenet<br>
        <textarea rows="4" class="large-text" name="<?php echo esc_attr( $name ); ?>[body]"
            placeholder="<?php echo esc_attr( $defaults['body'] ); ?>"><?php echo esc_textarea( $values['body'] ?? '' ); ?></textarea>
    </label></p>
    <p class="description">Használható mezők: {name}, {time}. Üresen hagyva az alapértelmezett szöveg érvényes.</p>
    <?php
}
