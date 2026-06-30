<?php
// Datetime field (stored as a UTC epoch, edited in site tz)
// TODO: i18n wrap the timezone sentence ('better-maintenance-mode')
if ( ! defined( 'ABSPATH' ) ) exit;

$epoch = is_numeric( $field['value'] ) ? (int) $field['value'] : 0;
$local = $epoch ? wp_date( 'Y-m-d\TH:i', $epoch ) : '';

$tz_string = wp_timezone_string();
$tz_label  = ( '+00:00' === $tz_string )
    ? 'UTC'
    : ( preg_match( '/^[+-]/', $tz_string ) ? 'UTC' . $tz_string : $tz_string );

$now_label = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
?>
<div class="<?php echo esc_attr( bmm_field_classes( $field, 'bmm-field' ) ); ?>">
    <label for="<?php echo esc_attr( $field['name'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
    <input
        type="datetime-local"
        class="bmm-field-input"
        id="<?php echo esc_attr( $field['name'] ); ?>"
        name="<?php echo esc_attr( $field['name'] ); ?>"
        value="<?php echo esc_attr( $local ); ?>"
    >
    <p class="bmm-field-desc">The time set follows the WordPress timezone (currently <?php echo esc_html( $now_label . ' ' . $tz_label ); ?>).</p>
    <?php if ( ! empty( $field['description'] ) ) : ?>
        <p class="bmm-field-desc"><?php echo esc_html( $field['description'] ); ?></p>
    <?php endif; ?>
</div>
