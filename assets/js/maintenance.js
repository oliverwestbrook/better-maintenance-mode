/* Maintenance page poller — reloads when the status endpoint reports live. */
( function () {
    var cfg = window.BMM_STATUS || {};
    if ( ! cfg.url ) return;

    var interval = parseInt( cfg.interval, 10 ) || 15000;
    var stopped  = false;
    var BACK_DURATION = 1800;

    /** Play the back-online sequence, then reload. */
    function goBackOnline() {
        var stage = document.querySelector( '.bmm-stage' );
        if ( stage ) {
            stage.classList.add( 'bmm-back' );
        }
        setTimeout( function () {
            window.location.reload();
        }, stage ? BACK_DURATION : 0 );
    }

    /** Poll the status endpoint; reload when the site is live. */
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
                if ( data && data.enabled === false ) {
                    stopped = true;
                    clearInterval( timer );
                    goBackOnline();
                }
            } )
            .catch( function () {} );
    }

    var timer = setInterval( check, interval );

    document.addEventListener( 'visibilitychange', function () {
        if ( ! document.hidden ) check();
    } );

    window.addEventListener( 'pagehide', function () {
        clearInterval( timer );
    } );
}() );
