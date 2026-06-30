<?php
// Activate field (AJAX button, arms the schedule)
// TODO: i18n wrap Activate/Deactivate/On/Off fallbacks ('better-maintenance-mode')
if ( ! defined( 'ABSPATH' ) ) exit;

$is_on    = $field['value'] === '1';
$messages = ( isset( $field['messages'] ) && is_array( $field['messages'] ) )
    ? $field['messages']
    : array( 'on' => 'On', 'off' => 'Off' );
$labels   = ( isset( $field['labels'] ) && is_array( $field['labels'] ) )
    ? $field['labels']
    : array( 'on' => 'Deactivate', 'off' => 'Activate' );

$btn_label   = $is_on ? ( $labels['on'] ?? 'Deactivate' ) : ( $labels['off'] ?? 'Activate' );
$status_text = $is_on ? ( $messages['on'] ?? 'On' ) : ( $messages['off'] ?? 'Off' );

$save_form = ! empty( $field['save_form'] );
?>
<div class="<?php echo esc_attr( bmm_field_classes( $field, 'bmm-field bmm-field--activate' ) ); ?>">
    <div class="bmm-activate-row">
        <button
            type="button"
            class="bmm-activate-btn<?php echo $is_on ? ' is-active' : ''; ?>"
            data-bmm-id="<?php echo esc_attr( $field['id'] ); ?>"
            data-bmm-msg-on="<?php echo esc_attr( $messages['on'] ?? 'On' ); ?>"
            data-bmm-msg-off="<?php echo esc_attr( $messages['off'] ?? 'Off' ); ?>"
            data-label-on="<?php echo esc_attr( $labels['on'] ?? 'Deactivate' ); ?>"
            data-label-off="<?php echo esc_attr( $labels['off'] ?? 'Activate' ); ?>"
            <?php if ( $save_form ) : ?>data-bmm-save-form="1"<?php endif; ?>
            aria-pressed="<?php echo $is_on ? 'true' : 'false'; ?>"
        >
            <span class="bmm-activate-label"><?php echo esc_html( $btn_label ); ?></span>
        </button>
        <span class="bmm-status-badge <?php echo $is_on ? 'bmm-status-on' : 'bmm-status-off'; ?>" data-bmm-badge>
            <?php echo $is_on ? 'On' : 'Off'; ?>
        </span>
        <span class="bmm-ajax-status <?php echo $is_on ? 'is-on' : 'is-off'; ?>" data-bmm-status role="status" aria-live="polite">
            <?php echo esc_html( $status_text ); ?>
        </span>
    </div>
    <?php if ( ! empty( $field['description'] ) ) : ?>
        <p class="bmm-field-desc"><?php echo esc_html( $field['description'] ); ?></p>
    <?php endif; ?>
</div>
