<?php
// Pre-paint theme init (must stay inline inside .bmm-wrap to avoid a theme flash)
if ( ! defined( 'ABSPATH' ) ) exit;

$bmm_theme_js = <<<'JS'
( function ( s ) {
    try {
        var t = localStorage.getItem( 'bmmAdminTheme' );
        if ( ! t ) t = matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light';
        if ( t === 'dark' ) {
            if ( s && s.parentElement ) s.parentElement.classList.add( 'bmm-theme-dark' );
            if ( document.body ) document.body.classList.add( 'bmm-admin-dark' );
        }
    } catch ( e ) {}
} )( document.currentScript );
JS;

if ( function_exists( 'wp_print_inline_script_tag' ) ) {
    wp_print_inline_script_tag( $bmm_theme_js );
} else {
    echo '<script>' . $bmm_theme_js . '</script>'; // phpcs:ignore -- static first-party JS
}
