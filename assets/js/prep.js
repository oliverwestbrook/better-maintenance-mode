/* Standby watcher — reveals the overlay and reloads when maintenance turns on. */
( function () {
    var cfg = window.BMM_PREP || {};
    if ( ! cfg.url ) return;

    var interval = parseInt( cfg.interval, 10 ) || 8000;
    var delay    = parseInt( cfg.delay, 10 ) || 4000;
    var stopped  = false;
    var timer;

    /** Reveal the overlay, lock scroll, then reload. */
    function trigger() {
        var overlay = document.querySelector( '.bmm-prep' );
        if ( overlay ) {
            overlay.classList.add( 'bmm-prep-active' );
            overlay.setAttribute( 'aria-hidden', 'false' );
            document.documentElement.classList.add( 'bmm-prep-lock' );
        }
        setTimeout( function () {
            window.location.reload();
        }, overlay ? delay : 0 );
    }

    /** Poll the status endpoint; trigger when maintenance turns on. */
    function check() {
        if ( stopped ) return;

        fetch( cfg.url, {
            cache: 'no-store',
            headers: { 'Accept': 'application/json' },
        } )
            .then( function ( res ) {
                return res.ok ? res.json() : null;
            } )
            .then( function ( data ) {
                if ( data && data.enabled === true ) {
                    stopped = true;
                    clearInterval( timer );
                    trigger();
                }
            } )
            .catch( function () {} );
    }

    timer = setInterval( check, interval );

    document.addEventListener( 'visibilitychange', function () {
        if ( ! document.hidden ) check();
    } );

    window.addEventListener( 'pagehide', function () {
        clearInterval( timer );
    } );
}() );
