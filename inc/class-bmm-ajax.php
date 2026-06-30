<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Live-saves any toggle/activate field over AJAX (wp_ajax_bmm_toggle).
 */
class BMM_Ajax {

    /** Hook the AJAX action. */
    public function register() {
        add_action( 'wp_ajax_bmm_toggle', array( $this, 'handle_toggle' ) );
    }

    // TODO: i18n wrap response strings ('better-maintenance-mode')
    /** Handle a toggle/activate save. */
    public function handle_toggle() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'bmm_toggle', 'nonce' );

        $registry = bmm_settings();
        $id       = isset( $_POST['field'] ) ? sanitize_key( $_POST['field'] ) : '';

        if ( ! $registry->is_ajax_field( $id ) ) {
            wp_send_json_error( array( 'message' => 'Unknown toggle' ), 400 );
        }

        // Activate doubles as Save: persist the whole form first.
        if ( ! empty( $_POST['save_form'] ) ) {
            $registry->save_from_post( $_POST );
        }

        $enabled = ( isset( $_POST['enabled'] ) && $_POST['enabled'] === '1' ) ? '1' : '0';
        $registry->set( $id, $enabled );

        // Notify listeners (schedule deactivation).
        do_action( 'bmm_toggle_saved', $id, $enabled );

        $cfg      = $registry->config( $id );
        $messages = ( isset( $cfg['messages'] ) && is_array( $cfg['messages'] ) )
            ? $cfg['messages']
            : array( 'on' => 'Enabled', 'off' => 'Disabled' );

        wp_send_json_success( array(
            'enabled' => $enabled,
            'message' => $enabled === '1' ? ( $messages['on'] ?? 'Enabled' ) : ( $messages['off'] ?? 'Disabled' ),
        ) );
    }
}
