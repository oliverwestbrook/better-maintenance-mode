<?php
/**
 * Plugin Name: Better Maintenance Mode
 * Description: A minimal maintenance mode toggle. Set your header, footer, and message — then flip the switch.
 * Version: 1.2.7
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author: Oliver Westbrook
 * Author URI: https://wildwestbrooks.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: better-maintenance-mode
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Define constants from a name => value map, skipping any already set.
 *
 * @param array $constants Name => value pairs.
 */
function bmm_define_constants( array $constants ) {
    foreach ( $constants as $name => $value ) {
        if ( ! defined( $name ) ) {
            define( $name, $value );
        }
    }
}

bmm_define_constants( array(
    'BMM_VERSION' => '1.2.7',
    'BMM_FILE'    => __FILE__,
    'BMM_PATH'    => plugin_dir_path( __FILE__ ),
    'BMM_URL'     => plugin_dir_url( __FILE__ ),
    'BMM_SLUG'    => 'better-maintenance-mode',
    'BMM_PREFIX'  => 'bmm_',
) );

require_once BMM_PATH . 'inc/functions.php';
require_once BMM_PATH . 'inc/settings-schema.php';
require_once BMM_PATH . 'inc/class-bmm-settings-registry.php';
require_once BMM_PATH . 'inc/class-bmm-settings.php';
require_once BMM_PATH . 'inc/class-bmm-ajax.php';
require_once BMM_PATH . 'inc/class-bmm-capture.php';
require_once BMM_PATH . 'inc/class-bmm-rest.php';
require_once BMM_PATH . 'inc/class-bmm-prep.php';
require_once BMM_PATH . 'inc/class-bmm-schedule.php';
require_once BMM_PATH . 'inc/class-bmm-frontend.php';
require_once BMM_PATH . 'inc/class-bmm-plugin.php';

BMM_Plugin::instance()->boot();
