<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * "Prepare for downtime" standby overlay shown on live pages while armed.
 */
class BMM_Prep {

    /** Hook enqueue, footer and the auto-disarm. */
    public function register() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
        add_action( 'wp_footer', array( $this, 'render_overlay' ) );
        add_action( 'update_option_' . BMM_PREFIX . 'enabled', array( $this, 'maybe_disarm' ), 10, 2 );
    }

    /**
     * Auto-disarm standby once maintenance is switched back off.
     *
     * @param mixed $old_value Previous option value.
     * @param mixed $value     New option value.
     */
    public function maybe_disarm( $old_value, $value ) {
        if ( '0' === (string) $value ) {
            bmm_settings()->set( 'prep_enabled', '0' );
        }
    }

    /**
     * Standby runs only while armed and maintenance is off. Normal: shown to
     * non-admins. Test Mode: shown to admins only.
     *
     * @return bool
     */
    protected function active() {
        $armed = bmm_settings()->get( 'prep_enabled' ) === '1' || bmm_schedule_pending();
        if ( ! $armed || bmm_is_enabled() ) return false;

        $is_admin = current_user_can( 'manage_options' );
        return bmm_is_test_mode() ? $is_admin : ! $is_admin;
    }

    /** Enqueue standby assets. */
    public function enqueue() {
        if ( ! $this->active() ) return;

        wp_enqueue_style( 'bmm-prep', BMM_URL . 'assets/css/prep.css', array(), BMM_VERSION );
        wp_enqueue_script( 'bmm-prep', BMM_URL . 'assets/js/prep.js', array(), BMM_VERSION, true );
        wp_localize_script( 'bmm-prep', 'BMM_PREP', array(
            'url'      => rest_url( BMM_SLUG . '/v1/status' ),
            'interval' => 8000,
            'delay'    => 5000,
        ) );
    }

    /** Render the hidden standby overlay. */
    public function render_overlay() {
        if ( ! $this->active() ) return;

        $s = bmm_get_settings();
        bmm_template( 'prep-overlay.php', array(
            'message'     => $s['prep_message'],
            'description' => $this->resolve_description( $s ),
            'test_mode'   => bmm_is_test_mode(),
        ) );
    }

    /**
     * Most specific standby note: cart/checkout, logged-in, then all visitors.
     *
     * @param array $s All settings (id => value).
     * @return string
     */
    protected function resolve_description( array $s ) {
        if ( bmm_woocommerce_active()
            && function_exists( 'is_cart' ) && function_exists( 'is_checkout' )
            && ( is_cart() || is_checkout() ) ) {
            return $s['prep_desc_woo'];
        }
        if ( is_user_logged_in() ) {
            return $s['prep_desc_logged_in'];
        }
        return $s['prep_desc_all'];
    }
}
