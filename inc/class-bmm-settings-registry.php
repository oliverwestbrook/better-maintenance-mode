<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Reads the schema tree and handles option access, field metadata, saving and
 * per-type sanitising.
 */
class BMM_Settings_Registry {

    /** @var array Schema tree (nested). */
    protected $tree;

    /** @var array Flat id => config map. */
    protected $flat = array();

    public function __construct() {
        $this->tree = bmm_settings_schema();
        $this->flatten( $this->tree, $this->flat );
    }

    /**
     * Flatten the tree depth-first into id => config (children stripped).
     *
     * @param array $nodes Schema nodes.
     * @param array $out   Receives the flat map (by reference).
     */
    protected function flatten( array $nodes, array &$out ) {
        foreach ( $nodes as $id => $cfg ) {
            $children = isset( $cfg['children'] ) && is_array( $cfg['children'] ) ? $cfg['children'] : array();
            unset( $cfg['children'] );
            $out[ $id ] = $cfg;
            if ( $children ) {
                $this->flatten( $children, $out );
            }
        }
    }

    /**
     * @param string $id Field id.
     * @return array|null
     */
    public function config( $id ) {
        return $this->flat[ $id ] ?? null;
    }

    /**
     * @param string $id Field id.
     * @return bool
     */
    public function is_toggle( $id ) {
        return isset( $this->flat[ $id ] ) && ( $this->flat[ $id ]['type'] ?? '' ) === 'toggle';
    }

    /**
     * Types that live-save over AJAX and are skipped by the form Save.
     *
     * @param string $id Field id.
     * @return bool
     */
    public function is_ajax_field( $id ) {
        return isset( $this->flat[ $id ] )
            && in_array( $this->flat[ $id ]['type'] ?? '', array( 'toggle', 'activate' ), true );
    }

    /**
     * @param string $id Field id.
     * @return string Option name.
     */
    public function option_key( $id ) {
        return BMM_PREFIX . $id;
    }

    /**
     * @param string $id Field id.
     * @return mixed Stored value or the schema default.
     */
    public function get( $id ) {
        if ( ! isset( $this->flat[ $id ] ) ) return null;
        return get_option( $this->option_key( $id ), $this->flat[ $id ]['default'] ?? '' );
    }

    /** @return array id => value for every setting. */
    public function all() {
        $out = array();
        foreach ( array_keys( $this->flat ) as $id ) {
            $out[ $id ] = $this->get( $id );
        }
        return $out;
    }

    /**
     * Schema enriched with each node's id, name (option key) and value.
     *
     * @return array
     */
    public function render_tree() {
        return $this->enrich( $this->tree );
    }

    /**
     * @param array $nodes Schema nodes.
     * @return array Enriched nodes.
     */
    protected function enrich( array $nodes ) {
        $out = array();
        foreach ( $nodes as $id => $cfg ) {
            $children = isset( $cfg['children'] ) && is_array( $cfg['children'] ) ? $cfg['children'] : array();
            unset( $cfg['children'] );

            $cfg['id']    = $id;
            $cfg['name']  = $this->option_key( $id );
            $cfg['value'] = $this->get( $id );
            if ( $children ) {
                $cfg['children'] = $this->enrich( $children );
            }
            $out[ $id ] = $cfg;
        }
        return $out;
    }

    /**
     * Save one setting, sanitised by type (form and AJAX).
     *
     * @param string $id  Field id.
     * @param mixed  $raw Raw value.
     */
    public function set( $id, $raw ) {
        if ( ! isset( $this->flat[ $id ] ) ) return;
        update_option( $this->option_key( $id ), $this->sanitize( $this->flat[ $id ], $raw ) );
    }

    /**
     * Save every form-managed field from a POST array (AJAX fields skipped).
     *
     * @param array $post POST data.
     */
    public function save_from_post( array $post ) {
        foreach ( $this->flat as $id => $cfg ) {
            // Skip live-AJAX fields and UI-only types (e.g. "capture") that store nothing.
            if ( $this->is_ajax_field( $id ) || ( $cfg['type'] ?? '' ) === 'capture' ) continue;
            $this->set( $id, $post[ $this->option_key( $id ) ] ?? null );
        }
    }

    /**
     * Sanitise a raw value: an explicit "sanitize" key wins, else the type decides.
     *
     * @param array $cfg Field config.
     * @param mixed $raw Raw value.
     * @return mixed
     */
    protected function sanitize( array $cfg, $raw ) {
        if ( isset( $cfg['sanitize'] ) ) {
            $s = $cfg['sanitize'];
            if ( is_callable( $s ) ) return call_user_func( $s, $raw );
            switch ( $s ) {
                case 'kses': return wp_kses_post( wp_unslash( (string) $raw ) );
                case 'raw':  return bmm_safe_html( (string) $raw );
                case 'text': return sanitize_text_field( wp_unslash( (string) $raw ) );
                case 'none': return $raw;
            }
        }

        switch ( $cfg['type'] ?? 'text' ) {
            case 'toggle':
            case 'activate':
            case 'checkbox':
                return ( '1' === $raw || 1 === $raw || true === $raw ) ? '1' : '0';

            case 'code':
                return bmm_safe_html( (string) ( $raw ?? '' ) );

            case 'datetime':
                $raw = trim( wp_unslash( (string) ( $raw ?? '' ) ) );
                if ( '' === $raw ) return '';
                $dt = DateTime::createFromFormat( 'Y-m-d\TH:i', $raw, wp_timezone() );
                return $dt ? $dt->getTimestamp() : '';

            case 'textarea':
                return sanitize_textarea_field( wp_unslash( (string) ( $raw ?? '' ) ) );

            case 'select':
                $allowed = array_keys( $cfg['options'] ?? array() );
                return in_array( $raw, $allowed, true ) ? $raw : ( $cfg['default'] ?? '' );

            case 'multiselect':
                $allowed = array_keys( $cfg['options'] ?? array() );
                $vals    = is_array( $raw ) ? $raw : array();
                return array_values( array_intersect( $vals, $allowed ) );

            case 'text':
            default:
                return sanitize_text_field( wp_unslash( (string) ( $raw ?? '' ) ) );
        }
    }
}
