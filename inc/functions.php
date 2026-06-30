<?php
/* Helpers: settings access, template loading, field rendering, sanitising. */

if ( ! defined( 'ABSPATH' ) ) exit;

/** @return BMM_Settings_Registry Shared registry, built once. */
function bmm_settings() {
    static $registry = null;
    if ( null === $registry ) {
        $registry = new BMM_Settings_Registry();
    }
    return $registry;
}

/** @return array Every setting as id => value, defaults filled in. */
function bmm_get_settings() {
    return bmm_settings()->all();
}

/** @return bool Manual toggle on, or a schedule is due (no cron). */
function bmm_is_enabled() {
    return bmm_settings()->get( 'enabled' ) === '1' || bmm_schedule_due();
}

/** @return bool Test Mode on (maintenance output shows to admins, not the public). */
function bmm_is_test_mode() {
    return bmm_settings()->get( 'test_mode' ) === '1';
}

/* Schedule helpers. Entered in site tz, stored/compared as UTC. */

/** @return bool */
function bmm_schedule_active() {
    return bmm_settings()->get( 'schedule_active' ) === '1';
}

/** @return int Start time as a UTC epoch, or 0. */
function bmm_schedule_start() {
    $start = bmm_settings()->get( 'schedule_start' );
    return is_numeric( $start ) ? (int) $start : 0;
}

/** @return bool Schedule active and the start time has passed. */
function bmm_schedule_due() {
    $start = bmm_schedule_start();
    return bmm_schedule_active() && $start > 0 && time() >= $start;
}

/** @return bool Schedule active but the start time is still ahead. */
function bmm_schedule_pending() {
    $start = bmm_schedule_start();
    return bmm_schedule_active() && $start > 0 && time() < $start;
}

/**
 * Load a template from templates/, exposing $vars as locals.
 *
 * @param string $relative Template path under templates/.
 * @param array  $vars     Variables to extract.
 */
function bmm_template( $relative, array $vars = array() ) {
    $file = BMM_PATH . 'templates/' . ltrim( $relative, '/' );
    if ( ! file_exists( $file ) ) return;

    extract( $vars, EXTR_SKIP );
    include $file;
}

/**
 * Render a field tree, grouping consecutive top-level "inline" fields onto one row.
 *
 * @param array $fields Enriched field tree.
 */
function bmm_render_fields( array $fields ) {
    $runs = array();
    foreach ( $fields as $field ) {
        if ( ! bmm_field_visible( $field ) ) continue;
        if ( ( $field['position'] ?? 'block' ) === 'inline' && $runs ) {
            $runs[ count( $runs ) - 1 ][] = $field;
        } else {
            $runs[] = array( $field );
        }
    }

    foreach ( $runs as $run ) {
        if ( count( $run ) > 1 ) {
            echo '<div class="bmm-field-row">';
            foreach ( $run as $field ) {
                bmm_render_field_tree( $field );
            }
            echo '</div>';
        } else {
            bmm_render_field_tree( $run[0] );
        }
    }
}

// TODO: i18n wrap 'Config' fallback labels ('better-maintenance-mode')
/**
 * Render one field plus its children. Inline children share its row; block children
 * get an indented group. A collapsible/revealable parent renders as a ".bmm-section" card.
 *
 * @param array $field Enriched field config.
 */
function bmm_render_field_tree( array $field ) {
    if ( ! bmm_field_visible( $field ) ) return;

    $children = ( isset( $field['children'] ) && is_array( $field['children'] ) ) ? $field['children'] : array();

    $inline = array();
    $block  = array();
    foreach ( $children as $child ) {
        if ( ( $child['position'] ?? 'block' ) === 'inline' ) {
            $inline[] = $child;
        } else {
            $block[] = $child;
        }
    }

    // Collapse
    $collapsible     = $block && array_key_exists( 'collapse', $field );
    $collapse_inline = false;
    $collapse_open   = false;
    $group_id        = '';
    $control_html    = '';

    if ( $collapsible ) {
        $collapse = is_string( $field['collapse'] ) ? trim( $field['collapse'] ) : '';
        if ( '' === $collapse ) {
            $label_collapsed = 'Config';
            $label_expanded  = 'Config';
        } else {
            $parts           = array_map( 'trim', explode( '/', $collapse ) );
            $label_collapsed = ( '' !== $parts[0] ) ? $parts[0] : 'Config';
            $label_expanded  = ( isset( $parts[1] ) && '' !== $parts[1] ) ? $parts[1] : $label_collapsed;
        }
        // Optional "collapse_open" (callable or truthy) starts the group expanded.
        $collapse_open = isset( $field['collapse_open'] )
            && ( is_callable( $field['collapse_open'] ) ? (bool) call_user_func( $field['collapse_open'] ) : (bool) $field['collapse_open'] );
        $collapse_inline = ( ( $field['collapse-pos'] ?? 'row' ) === 'inline' );
        $group_id        = 'bmm-collapse-' . sanitize_html_class( (string) $field['id'] );
        $control_html    = sprintf(
            '<button type="button" class="bmm-collapse-toggle" aria-expanded="%4$s" aria-controls="%1$s" data-label-collapsed="%2$s" data-label-expanded="%3$s"><span class="bmm-collapse-label">%5$s</span><span class="bmm-collapse-chevron" aria-hidden="true"></span></button>',
            esc_attr( $group_id ),
            esc_attr( $label_collapsed ),
            esc_attr( $label_expanded ),
            $collapse_open ? 'true' : 'false',
            esc_attr( $collapse_open ? $label_expanded : $label_collapsed )
        );

        if ( $collapse_inline ) {
            $field['collapse_control'] = $control_html;
        }
    }

    // Reveal
    $revealable = $block && ! empty( $field['reveal'] ) && ( $field['type'] ?? '' ) === 'toggle';
    $reveal_id  = '';
    $reveal_on  = false;
    if ( $revealable ) {
        $forced    = isset( $field['forced_on'] ) && is_callable( $field['forced_on'] )
            && call_user_func( $field['forced_on'] );
        $reveal_on = $forced || ( ( $field['value'] ?? '0' ) === '1' );
        $reveal_id = 'bmm-reveal-' . sanitize_html_class( (string) $field['id'] );
        $field['reveal_target'] = $reveal_id;
    }

    $sectioned    = $block && ( $collapsible || $revealable );
    $section_open = ( $revealable && $reveal_on ) || $collapse_open;

    if ( $sectioned ) {
        echo '<div class="bmm-section' . ( $section_open ? ' is-open' : '' ) . '">';
    }

    if ( $inline ) {
        echo '<div class="bmm-field-row">';
    }
    bmm_render_field( $field );
    foreach ( $inline as $child ) {
        bmm_render_field_tree( $child );
    }
    if ( $inline ) {
        echo '</div>';
    }

    if ( $block ) {
        $group_dom_id = $collapsible ? $group_id : ( $revealable ? $reveal_id : '' );
        $collapsed    = ( $collapsible && ! $collapse_open ) || ( $revealable && ! $reveal_on );

        $group_class = 'bmm-field-group' . ( $collapsed ? ' is-collapsed' : '' );
        $group_attr  = $group_dom_id ? ' id="' . esc_attr( $group_dom_id ) . '"' : '';

        if ( $collapsible && ! $collapse_inline ) {
            echo '<div class="bmm-collapsible">';
            echo $control_html;
        }

        echo '<div class="' . esc_attr( $group_class ) . '"' . $group_attr . '>';
        foreach ( $block as $child ) {
            bmm_render_field_tree( $child );
        }
        echo '</div>';

        if ( $collapsible && ! $collapse_inline ) {
            echo '</div>';
        }
    }

    if ( $sectioned ) {
        echo '</div>';
    }
}

/**
 * Optional schema "condition" gate (callable or truthy value).
 *
 * @param array $field Field config.
 * @return bool
 */
function bmm_field_visible( array $field ) {
    if ( ! isset( $field['condition'] ) ) return true;
    $c = $field['condition'];
    return is_callable( $c ) ? (bool) call_user_func( $c ) : (bool) $c;
}

/** @return bool WooCommerce present (also used as a schema condition). */
function bmm_woocommerce_active() {
    return class_exists( 'WooCommerce' );
}

/**
 * True when Header HTML, Footer HTML and the message are all still at defaults.
 * Used to start the maintenance config expanded as a first-run reminder.
 *
 * @return bool
 */
function bmm_maint_at_defaults() {
    $registry = bmm_settings();
    foreach ( array( 'header_html', 'footer_html', 'message' ) as $id ) {
        $cfg     = $registry->config( $id );
        $default = is_array( $cfg ) && isset( $cfg['default'] ) ? $cfg['default'] : '';
        if ( (string) $registry->get( $id ) !== (string) $default ) {
            return false;
        }
    }
    return true;
}

/**
 * Wrapper class string: base classes plus the optional per-setting "class".
 *
 * @param array        $field Field config.
 * @param string|array $base  Base class(es).
 * @return string
 */
function bmm_field_classes( array $field, $base = '' ) {
    $classes = is_array( $base ) ? $base : preg_split( '/\s+/', trim( (string) $base ) );

    $extra = isset( $field['class'] ) ? $field['class'] : array();
    if ( ! is_array( $extra ) ) {
        $extra = preg_split( '/\s+/', trim( (string) $extra ) );
    }

    $classes = array_merge( (array) $classes, (array) $extra );
    $classes = array_filter( array_map( 'sanitize_html_class', $classes ) );

    return implode( ' ', array_unique( $classes ) );
}

/**
 * Render a field via its per-type partial (text fallback).
 *
 * @param array $field Enriched field config.
 */
function bmm_render_field( array $field ) {
    $type = isset( $field['type'] ) ? sanitize_key( $field['type'] ) : 'text';

    $partial = 'admin/fields/' . $type . '.php';
    if ( ! file_exists( BMM_PATH . 'templates/' . $partial ) ) {
        $partial = 'admin/fields/text.php';
    }

    bmm_template( $partial, array( 'field' => $field ) );
}

/**
 * Header/footer HTML stored raw (only unslashed). manage_options only.
 *
 * @param string $input Raw input.
 * @return string
 */
function bmm_safe_html( $input ) {
    return wp_unslash( $input );
}
