<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Clears an armed schedule when maintenance or the master toggle flips off.
 */
class BMM_Schedule {

    /** Hook the toggle-saved action. */
    public function register() {
        add_action( 'bmm_toggle_saved', array( $this, 'on_toggle_saved' ), 10, 2 );
    }

    /**
     * Deactivate the schedule on a maintenance flip or master-toggle-off.
     *
     * @param string $id    Field id that was saved.
     * @param string $value Saved value ('1' or '0').
     */
    public function on_toggle_saved( $id, $value ) {
        $clears_schedule = ( 'enabled' === $id )
            || ( 'schedule_enabled' === $id && '0' === $value );

        if ( $clears_schedule && bmm_schedule_active() ) {
            bmm_settings()->set( 'schedule_active', '0' );
        }
    }
}
