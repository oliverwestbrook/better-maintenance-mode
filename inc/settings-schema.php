<?php
/* Settings schema. The one place to add settings. */

if ( ! defined( 'ABSPATH' ) ) exit;

// TODO: i18n wrap labels/descriptions/messages ('better-maintenance-mode')
/**
 * Settings schema. Each id becomes the option name BMM_PREFIX . id.
 *
 * @return array
 */
function bmm_settings_schema() {
    return array(

        'test_mode' => array(
            'label'       => 'Test Mode',
            'type'        => 'toggle',
            'default'     => '0',
            'description' => 'Preview the maintenance page, standby and schedule as a logged-in admin without touching public visitors — while it is on, those features show to admins on the front end only and the public keeps seeing the live site. Turn it off when you are done. Heads up: if Maintenance Mode is left on when you turn Test Mode off, the public will then see it.',
            'messages'    => array(
                'on'  => 'Test Mode on — only logged-in admins see maintenance output.',
                'off' => 'Test Mode off.',
            ),
        ),

        'enabled' => array(
            'label'    => 'Maintenance Mode',
            'type'     => 'toggle',
            'default'  => '0',
            'messages' => array(
                'on'  => 'Maintenance Mode enabled!',
                'off' => 'Site Live!',
            ),
            'forced_on'      => 'bmm_schedule_due',
            'forced_lock'    => false,
            'forced_message' => 'Maintenance is live from the schedule.',
            'collapse'       => '',
            'collapse-pos'   => 'inline',
            // Start expanded on first run (no header/footer HTML, default message).
            'collapse_open'  => 'bmm_maint_at_defaults',
            'children'       => array(
                // Hidden for now — not rendered on the settings page. The handler,
                // partial and class stay in place; delete this condition to bring it back.
                'capture' => array(
                    'type'      => 'capture',
                    'label'     => 'Auto-generate from your site',
                    'condition' => false,
                ),

                'header_html' => array(
                    'label'       => 'Header HTML',
                    'type'        => 'code',
                    'default'     => '',
                    'rows'        => 6,
                    'description' => 'Raw HTML/CSS/JS injected at the top of the maintenance page. Note: if you change or update your theme, captured stylesheet links may go missing or stop matching the layout, so for theme changes prefer inline CSS or a custom CSS file.',
                ),

                'message' => array(
                    'label'    => 'Maintenance Mode Message',
                    'type'     => 'textarea',
                    'default'  => 'We\'ll be right back.',
                    'rows'     => 3,
                    'sanitize' => 'kses',
                ),

                'back_message' => array(
                    'label'       => 'Back-online message',
                    'type'        => 'text',
                    'default'     => 'We\'re back!',
                    'sanitize'    => 'kses',
                    'description' => 'Shown for a moment — with a success check — when the site comes back online, just before the visitor\'s page reloads.',
                ),

                'footer_html' => array(
                    'label'       => 'Footer HTML',
                    'type'        => 'code',
                    'default'     => '',
                    'rows'        => 6,
                    'description' => 'Raw HTML/CSS/JS injected at the bottom of the maintenance page. Note: if you change or update your theme, captured stylesheet links may go missing or stop matching the layout, so for theme changes prefer inline CSS or a custom CSS file.',
                ),
            ),
        ),

        'prep_enabled' => array(
            'label'       => 'Prepare for downtime',
            'type'        => 'toggle',
            'default'     => '0',
            'description' => 'When armed, live pages quietly watch for maintenance mode. The moment you switch it on, visitors get a reassuring standby overlay, then their page reloads into the maintenance screen. Arm this shortly before planned downtime.',
            'messages'    => array(
                'on'  => 'Standby armed — visitors will be eased into the update.',
                'off' => 'Standby off.',
            ),
            'forced_on'      => 'bmm_schedule_pending',
            'forced_message' => 'Auto-armed by the active schedule.',
            'collapse'       => '',
            'collapse-pos'   => 'inline',
            'children'       => array(
                'prep_message' => array(
                    'label'    => 'Standby message',
                    'type'     => 'text',
                    'default'  => "Standby — your session isn't lost, we're just updating!",
                    'sanitize' => 'kses',
                ),
                'prep_desc_all' => array(
                    'label'       => 'Note — all visitors',
                    'type'        => 'text',
                    'default'     => "You'll be returned to this page automatically after the update.",
                    'sanitize'    => 'kses',
                    'description' => 'Shown to visitors who are not logged in and not in cart/checkout.',
                ),
                'prep_desc_logged_in' => array(
                    'label'    => 'Note — logged-in visitors',
                    'type'     => 'text',
                    'default'  => "You'll be returned to this page after the update and may need to log in again.",
                    'sanitize' => 'kses',
                ),
                'prep_desc_woo' => array(
                    'label'       => 'Note — cart / checkout',
                    'type'        => 'text',
                    'default'     => "Don't worry — your cart will be here when the update is complete and you'll be returned to this page (you may need to log in again).",
                    'sanitize'    => 'kses',
                    'description' => 'Shown on the WooCommerce cart and checkout pages.',
                    'condition'   => 'bmm_woocommerce_active',
                ),
            ),
        ),

        'schedule_enabled' => array(
            'label'       => 'Scheduled start',
            'type'        => 'toggle',
            'default'     => '0',
            'description' => 'Schedule the site to drop into maintenance at a set time. Switch on to choose a start time and activate the schedule; switching off deactivates any armed schedule.',
            'messages'    => array(
                'on'  => 'Scheduling options open.',
                'off' => 'Scheduling off.',
            ),
            // Whenever a schedule is armed, force this open so its state is visible;
            // unlocked so the admin can switch it off (which deactivates the schedule).
            'forced_on'   => 'bmm_schedule_active',
            'forced_lock' => false,
            // The on/off slider reveals/hides the indented child group below.
            'reveal'      => true,
            'children'    => array(
                'schedule_start' => array(
                    'label'       => 'Start time',
                    'type'        => 'datetime',
                    'default'     => '',
                    'description' => 'When the site should go into maintenance. Start-only: it stays down until you deactivate the schedule. Activating auto-arms standby during the lead-up.',
                ),
                'schedule_active' => array(
                    'label'       => 'Activate schedule',
                    'type'        => 'activate',
                    'default'     => '0',
                    'messages'    => array(
                        'on'  => 'Schedule armed!',
                        'off' => 'Schedule off.',
                    ),
                    'labels'      => array(
                        'on'  => 'Deactivate',
                        'off' => 'Activate schedule',
                    ),
                    // Doubles as Save: the click persists the whole settings form
                    // first, so the admin never loses unsaved edits (the start time,
                    // or anything above) by hitting Activate before Save.
                    'save_form'   => true,
                    'description' => 'Arm the schedule for the time above. Manually switching Maintenance Mode on before then deactivates the schedule (the time is kept for re-use).',
                ),
            ),
        ),

        'keep_on_uninstall' => array(
            'label'       => 'Keep settings on uninstall',
            'type'        => 'checkbox',
            'default'     => '0',
            'description' => 'Leave saved settings in the database if you delete the plugin. Off by default, so uninstalling clears everything it stored.',
        ),
    );
}
