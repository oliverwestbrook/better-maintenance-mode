<?php
// Select field
if ( ! defined( 'ABSPATH' ) ) exit;
$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
?>
<div class="<?php echo esc_attr( bmm_field_classes( $field, 'bmm-field' ) ); ?>">
    <label for="<?php echo esc_attr( $field['name'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
    <select
        id="<?php echo esc_attr( $field['name'] ); ?>"
        name="<?php echo esc_attr( $field['name'] ); ?>"
        class="bmm-select bmm-field-input"
    >
        <?php foreach ( $options as $val => $label ) : ?>
            <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $field['value'], $val ); ?>>
                <?php echo esc_html( $label ); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if ( ! empty( $field['description'] ) ) : ?>
        <p class="bmm-field-desc"><?php echo esc_html( $field['description'] ); ?></p>
    <?php endif; ?>
</div>
