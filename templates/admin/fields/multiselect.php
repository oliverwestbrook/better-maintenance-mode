<?php
// Multiselect field
if ( ! defined( 'ABSPATH' ) ) exit;
$options  = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
$selected = is_array( $field['value'] ) ? $field['value'] : array();
?>
<div class="<?php echo esc_attr( bmm_field_classes( $field, 'bmm-field' ) ); ?>">
    <label for="<?php echo esc_attr( $field['name'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
    <select
        id="<?php echo esc_attr( $field['name'] ); ?>"
        name="<?php echo esc_attr( $field['name'] ); ?>[]"
        class="bmm-select bmm-multiselect bmm-field-input"
        multiple
        size="<?php echo esc_attr( min( max( count( $options ), 3 ), 8 ) ); ?>"
    >
        <?php foreach ( $options as $val => $label ) : ?>
            <option value="<?php echo esc_attr( $val ); ?>" <?php echo in_array( (string) $val, array_map( 'strval', $selected ), true ) ? 'selected' : ''; ?>>
                <?php echo esc_html( $label ); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if ( ! empty( $field['description'] ) ) : ?>
        <p class="bmm-field-desc"><?php echo esc_html( $field['description'] ); ?></p>
    <?php endif; ?>
</div>
