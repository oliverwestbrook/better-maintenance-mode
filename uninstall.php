<?php
/* Uninstall cleanup. Runs only on plugin delete (WP defines WP_UNINSTALL_PLUGIN). */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Prefix + option ids (keep in sync with inc/settings-schema.php).
$bmm_prefix     = 'bmm_';
$bmm_option_ids = array(
    'enabled',
    'message',
    'back_message',
    'header_html',
    'footer_html',
    'prep_enabled',
    'prep_message',
    'prep_desc_all',
    'prep_desc_logged_in',
    'prep_desc_woo',
    'schedule_enabled',
    'schedule_start',
    'schedule_active',
    'keep_on_uninstall',
);

/**
 * Delete every option unless "Keep settings on uninstall" is on.
 *
 * @param string   $bmm_prefix     Option prefix.
 * @param string[] $bmm_option_ids Option ids to remove.
 */
$bmm_cleanup = static function () use ( $bmm_prefix, $bmm_option_ids ) {
    if ( '1' === (string) get_option( $bmm_prefix . 'keep_on_uninstall' ) ) {
        return;
    }
    foreach ( $bmm_option_ids as $id ) {
        delete_option( $bmm_prefix . $id );
    }
};

if ( is_multisite() ) {
    foreach ( get_sites( array( 'fields' => 'ids' ) ) as $blog_id ) {
        switch_to_blog( $blog_id );
        $bmm_cleanup();
        restore_current_blog();
    }
} else {
    $bmm_cleanup();
}
