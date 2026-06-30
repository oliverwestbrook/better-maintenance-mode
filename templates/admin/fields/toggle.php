<?php
// Toggle field (AJAX slider)
// TODO: i18n wrap On/Off/Enabled/Disabled fallbacks ('better-maintenance-mode')
if ( ! defined( 'ABSPATH' ) ) exit;

$forced = isset( $field['forced_on'] ) && is_callable( $field['forced_on'] )
    && call_user_func( $field['forced_on'] );
$locked = $forced && ( $field['forced_lock'] ?? true );

$is_on    = $forced || $field['value'] === '1';
$messages = ( isset( $field['messages'] ) && is_array( $field['messages'] ) )
    ? $field['messages']
    : array( 'on' => 'Enabled', 'off' => 'Disabled' );
$status_text = ( $forced && ! empty( $field['forced_message'] ) )
    ? $field['forced_message']
    : ( $is_on ? ( $messages['on'] ?? 'Enabled' ) : ( $messages['off'] ?? 'Disabled' ) );
?>
<div class="<?php echo esc_attr( bmm_field_classes( $field, 'bmm-field bmm-field--toggle' ) ); ?>">
    <div class="bmm-toggle-row bmm-field-line">
        <label class="bmm-switch">
            <input
                type="checkbox"
                class="bmm-toggle-input"
                id="<?php echo esc_attr( $field['name'] ); ?>"
                name="<?php echo esc_attr( $field['name'] ); ?>"
                value="1"
                data-bmm-id="<?php echo esc_attr( $field['id'] ); ?>"
                data-bmm-msg-on="<?php echo esc_attr( $messages['on'] ?? 'Enabled' ); ?>"
                data-bmm-msg-off="<?php echo esc_attr( $messages['off'] ?? 'Disabled' ); ?>"
                <?php if ( ! empty( $field['reveal_target'] ) ) : ?>data-bmm-reveal="<?php echo esc_attr( $field['reveal_target'] ); ?>"<?php endif; ?>
                <?php checked( $is_on ); ?>
                <?php disabled( $locked ); ?>
            >
            <span class="bmm-slider"></span>
        </label>
        <span class="bmm-toggle-label"><?php echo esc_html( $field['label'] ); ?></span>
        <span class="bmm-status-badge <?php echo $is_on ? 'bmm-status-on' : 'bmm-status-off'; ?>" data-bmm-badge>
            <?php echo $is_on ? 'On' : 'Off'; ?>
        </span>
        <span class="bmm-ajax-status <?php echo $is_on ? 'is-on' : 'is-off'; ?>" data-bmm-status role="status" aria-live="polite">
            <?php echo esc_html( $status_text ); ?>
        </span>
        <?php if ( ! empty( $field['collapse_control'] ) ) echo $field['collapse_control']; ?>
    </div>
    <?php if ( ! empty( $field['description'] ) ) : ?>
        <p class="bmm-field-desc"><?php echo esc_html( $field['description'] ); ?></p>
    <?php endif; ?>
</div>
