<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Plugin bootstrap. Singleton that wires up every feature component.
 */
final class BMM_Plugin {

    /** @var BMM_Plugin|null */
    private static $instance = null;

    /** @return BMM_Plugin */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    /** Register every component. */
    public function boot() {
        add_action( 'init', array( $this, 'load_textdomain' ) );

        ( new BMM_Settings() )->register();
        ( new BMM_Ajax() )->register();
        ( new BMM_Capture() )->register();
        ( new BMM_Rest() )->register();
        ( new BMM_Prep() )->register();
        ( new BMM_Schedule() )->register();
        ( new BMM_Frontend() )->register();
    }

    /** Load translations from /languages (text domain: better-maintenance-mode). */
    public function load_textdomain() {
        load_plugin_textdomain( 'better-maintenance-mode', false, dirname( plugin_basename( BMM_FILE ) ) . '/languages' );
    }
}
