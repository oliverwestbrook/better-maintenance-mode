<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Admin menu, asset enqueue, form save and page render. Schema-driven
 * (inc/settings-schema.php).
 */
class BMM_Settings {

    /** Hook into admin. */
    public function register() {
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_post_bmm_save', array( $this, 'handle_save' ) );
    }

    /** Tools -> Maintenance Mode menu (also the i18n worked example). */
    public function add_menu() {
        add_management_page(
            __( 'Better Maintenance Mode', 'better-maintenance-mode' ),
            __( 'Maintenance Mode', 'better-maintenance-mode' ),
            'manage_options',
            BMM_SLUG,
            array( $this, 'render_page' )
        );
    }

    /**
     * Enqueue admin assets on this page only.
     *
     * @param string $hook Current admin page hook suffix.
     */
    public function enqueue_assets( $hook ) {
        if ( $hook !== 'tools_page_' . BMM_SLUG ) return;

        wp_enqueue_style( 'bmm-admin', BMM_URL . 'assets/css/admin.css', array(), BMM_VERSION );
        wp_enqueue_script( 'bmm-admin', BMM_URL . 'assets/js/admin.js', array(), BMM_VERSION, true );
        wp_localize_script( 'bmm-admin', 'BMM', array(
            'ajaxurl'      => admin_url( 'admin-ajax.php' ),
            'nonce'        => wp_create_nonce( 'bmm_toggle' ),
            'captureNonce' => wp_create_nonce( 'bmm_capture' ),
            'statusUrl'    => rest_url( BMM_SLUG . '/v1/status' ),
        ) );
    }

    /** Save form-managed settings, then redirect. */
    public function handle_save() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Unauthorized', 'better-maintenance-mode' ) );
        check_admin_referer( 'bmm_save_settings' );

        bmm_settings()->save_from_post( $_POST );

        wp_redirect( admin_url( 'tools.php?page=' . BMM_SLUG . '&saved=1' ) );
        exit;
    }

    /** Render the settings page. */
    public function render_page() {
        bmm_template( 'admin/settings-page.php', array(
            'fields' => bmm_settings()->render_tree(),
            'saved'  => isset( $_GET['saved'] ),
        ) );
    }
}
