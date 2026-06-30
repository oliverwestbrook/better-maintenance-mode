<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Public GET /v1/status endpoint: { "enabled": true|false }.
 */
class BMM_Rest {

    /** Hook REST init. */
    public function register() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /** Register the status route. */
    public function register_routes() {
        register_rest_route( BMM_SLUG . '/v1', '/status', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'status' ),
            'permission_callback' => '__return_true',
        ) );
    }

    /**
     * Current maintenance state, served no-store.
     *
     * @return WP_REST_Response
     */
    public function status() {
        $response = rest_ensure_response( array( 'enabled' => bmm_is_enabled() ) );
        $response->header( 'Cache-Control', 'no-store, max-age=0' );
        return $response;
    }
}
