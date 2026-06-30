<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Serves the 503 maintenance page to non-admins while maintenance is on.
 */
class BMM_Frontend {

    /** Hook template_redirect. */
    public function register() {
        add_action( 'template_redirect', array( $this, 'maybe_render' ) );
    }

    /** Render the 503 page. Normal: non-admins. Test Mode: admins only. */
    public function maybe_render() {
        if ( ! bmm_is_enabled() ) return;

        $is_admin  = current_user_can( 'manage_options' );
        $test_mode = bmm_is_test_mode();
        // Normal: admins bypass. Test Mode: only admins see it, the public bypasses.
        if ( $test_mode ? ! $is_admin : $is_admin ) return;

        $settings = bmm_get_settings();

        http_response_code( 503 );
        header( 'Retry-After: 3600' );

        bmm_template( 'maintenance.php', array(
            'header_html'  => $settings['header_html'],
            'footer_html'  => $settings['footer_html'],
            'message'      => $settings['message'],
            'back_message' => $settings['back_message'],
            'status_url'   => rest_url( BMM_SLUG . '/v1/status' ),
            'test_mode'    => $test_mode,
        ) );
        exit;
    }
}
