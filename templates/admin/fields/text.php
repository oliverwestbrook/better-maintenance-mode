<?php
// Text field
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="<?php echo esc_attr( bmm_field_classes( $field, 'bmm-field' ) ); ?>">
    <label for="<?php echo esc_attr( $field['name'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
    <input
        type="text"
        class="bmm-field-input"
        id="<?php echo esc_attr( $field['name'] ); ?>"
        name="<?php echo esc_attr( $field['name'] ); ?>"
        value="<?php echo esc_attr( $field['value'] ); ?>"
        <?php if ( ! empty( $field['placeholder'] ) ) : ?>placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"<?php endif; ?>
    >
    <?php if ( ! empty( $field['description'] ) ) : ?>
        <p class="bmm-field-desc"><?php echo esc_html( $field['description'] ); ?></p>
    <?php endif; ?>
</div>
