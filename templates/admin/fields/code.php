<?php
// Code field (raw HTML/CSS/JS)
if ( ! defined( 'ABSPATH' ) ) exit;
$rows = ! empty( $field['rows'] ) ? (int) $field['rows'] : 6;
?>
<div class="<?php echo esc_attr( bmm_field_classes( $field, 'bmm-field' ) ); ?>">
    <label for="<?php echo esc_attr( $field['name'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
    <textarea
        class="bmm-code bmm-field-input"
        id="<?php echo esc_attr( $field['name'] ); ?>"
        name="<?php echo esc_attr( $field['name'] ); ?>"
        rows="<?php echo esc_attr( $rows ); ?>"
        spellcheck="false"
        <?php if ( ! empty( $field['placeholder'] ) ) : ?>placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"<?php endif; ?>
    ><?php echo esc_textarea( $field['value'] ); ?></textarea>
    <?php if ( ! empty( $field['description'] ) ) : ?>
        <p class="bmm-field-desc"><?php echo esc_html( $field['description'] ); ?></p>
    <?php endif; ?>
</div>
