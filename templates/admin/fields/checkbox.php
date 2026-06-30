<?php
// Checkbox field
if ( ! defined( 'ABSPATH' ) ) exit;
$is_on = $field['value'] === '1';
?>
<div class="<?php echo esc_attr( bmm_field_classes( $field, 'bmm-field bmm-field--checkbox' ) ); ?>">
    <label class="bmm-checkbox">
        <input type="hidden" name="<?php echo esc_attr( $field['name'] ); ?>" value="0">
        <input
            type="checkbox"
            id="<?php echo esc_attr( $field['name'] ); ?>"
            name="<?php echo esc_attr( $field['name'] ); ?>"
            value="1"
            <?php checked( $is_on ); ?>
        >
        <span class="bmm-checkbox-label"><?php echo esc_html( $field['label'] ); ?></span>
    </label>
    <?php if ( ! empty( $field['description'] ) ) : ?>
        <p class="bmm-field-desc"><?php echo esc_html( $field['description'] ); ?></p>
    <?php endif; ?>
</div>
