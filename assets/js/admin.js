/* Better Maintenance Mode — admin settings page */
// TODO: i18n route JS strings through wp.i18n.__ + wp_set_script_translations
( function() {
    'use strict';

    document.addEventListener( 'DOMContentLoaded', function() {
        if ( typeof BMM === 'undefined' ) return;

        document.querySelectorAll( '.bmm-ajax-status' ).forEach( function( el ) {
            el.classList.add( 'is-visible' );
        } );

        checkStatusEndpoint();
        restModal();
        themeToggle();
        hideBrokenFigure();
        captureInit();

        /** Auto-generate: fetch a URL and pre-fill the Header/Footer HTML fields (no save). */
        function captureInit() {
            var btn = document.querySelector( '.bmm-capture-btn' );
            if ( ! btn ) return;
            var statusEl = document.querySelector( '[data-bmm-capture-status]' );

            function setStatus( msg, isError ) {
                if ( ! statusEl ) return;
                statusEl.textContent = msg;
                statusEl.classList.toggle( 'is-error', !! isError );
            }

            btn.addEventListener( 'click', function() {
                var urlEl  = document.querySelector( '.bmm-capture-url' );
                var header = document.getElementById( 'bmm_header_html' );
                var footer = document.getElementById( 'bmm_footer_html' );
                var url    = urlEl ? urlEl.value.trim() : '';

                if ( ! url ) { setStatus( 'Enter a URL to capture from.', true ); return; }
                if ( ( header && header.value.trim() ) || ( footer && footer.value.trim() ) ) {
                    if ( ! window.confirm( 'This replaces the Header and Footer HTML below (not saved until you click Save Settings). Continue?' ) ) return;
                }

                var body = new URLSearchParams();
                body.set( 'action', 'bmm_capture' );
                body.set( 'nonce', BMM.captureNonce );
                body.set( 'url', url );
                document.querySelectorAll( '.bmm-capture-opt' ).forEach( function( cb ) {
                    body.set( cb.getAttribute( 'data-opt' ), cb.checked ? '1' : '0' );
                } );

                btn.disabled = true;
                setStatus( 'Capturing…' );

                fetch( BMM.ajaxurl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                } )
                    .then( function( res ) { return res.json(); } )
                    .then( function( res ) {
                        if ( res && res.success ) {
                            if ( header ) header.value = res.data.header || '';
                            if ( footer ) footer.value = res.data.footer || '';
                            setStatus( 'Captured. Review the fields below, then Save Settings.' );
                        } else {
                            setStatus( ( res && res.data && res.data.message ) || 'Capture failed.', true );
                        }
                    } )
                    .catch( function() { setStatus( 'Network error. Try again.', true ); } )
                    .finally( function() { btn.disabled = false; } );
            } );
        }

        /** Hide the example figure if its image fails to load. */
        function hideBrokenFigure() {
            document.querySelectorAll( '.bmm-modal-figure-img' ).forEach( function ( img ) {
                function hide() {
                    var fig = img.closest( '.bmm-modal-figure' );
                    if ( fig ) fig.style.display = 'none';
                }
                img.addEventListener( 'error', hide );
                if ( img.complete && img.naturalWidth === 0 ) hide();
            } );
        }

        /** Light/dark switch (the head script already applied the saved theme). */
        function themeToggle() {
            var wrap = document.querySelector( '.bmm-wrap' );
            var btn  = document.querySelector( '[data-bmm-theme-toggle]' );
            if ( ! wrap || ! btn ) return;

            var dark = wrap.classList.contains( 'bmm-theme-dark' );
            document.body.classList.toggle( 'bmm-admin-dark', dark );
            btn.setAttribute( 'aria-pressed', dark ? 'true' : 'false' );

            btn.addEventListener( 'click', function() {
                dark = wrap.classList.toggle( 'bmm-theme-dark' );
                document.body.classList.toggle( 'bmm-admin-dark', dark );
                btn.setAttribute( 'aria-pressed', dark ? 'true' : 'false' );
                try { localStorage.setItem( 'bmmAdminTheme', dark ? 'dark' : 'light' ); } catch ( e ) {}
            } );
        }

        /** Probe the public status endpoint as an anonymous visitor. */
        function checkStatusEndpoint() {
            var warning = document.getElementById( 'bmm-rest-warning' );
            if ( ! warning || ! BMM.statusUrl ) return;

            fetch( BMM.statusUrl, {
                credentials: 'omit',
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            } )
                .then( function( res ) {
                    if ( ! res.ok ) throw new Error( 'unreachable' );
                    return res.json();
                } )
                .then( function( data ) {
                    if ( ! data || typeof data.enabled === 'undefined' ) {
                        warning.style.display = 'block';
                    }
                } )
                .catch( function() {
                    warning.style.display = 'block';
                } );
        }

        /** Learn-more modal: open, close and focus handling. */
        function restModal() {
            var modal   = document.getElementById( 'bmm-rest-modal' );
            var openers = document.querySelectorAll( '.bmm-rest-learnmore' );
            if ( ! modal || ! openers.length ) return;

            var lastFocus = null;

            function open( e ) {
                if ( e ) e.preventDefault();
                lastFocus = document.activeElement;
                modal.hidden = false;
                modal.setAttribute( 'aria-hidden', 'false' );
                requestAnimationFrame( function() {
                    modal.classList.add( 'is-open' );
                } );
                var closeBtn = modal.querySelector( '.bmm-modal-close' );
                if ( closeBtn ) closeBtn.focus();
                document.addEventListener( 'keydown', onKey );
            }

            function close() {
                modal.classList.remove( 'is-open' );
                modal.setAttribute( 'aria-hidden', 'true' );
                document.removeEventListener( 'keydown', onKey );
                var done = function() {
                    modal.hidden = true;
                    modal.removeEventListener( 'transitionend', done );
                };
                modal.addEventListener( 'transitionend', done );
                setTimeout( done, 260 );
                if ( lastFocus && lastFocus.focus ) lastFocus.focus();
            }

            function onKey( e ) {
                if ( e.key === 'Escape' ) close();
            }

            openers.forEach( function( o ) { o.addEventListener( 'click', open ); } );
            modal.querySelectorAll( '[data-bmm-modal-close]' ).forEach( function( el ) {
                el.addEventListener( 'click', close );
            } );
        }

        // Toggles: live AJAX save
        document.querySelectorAll( '.bmm-toggle-input' ).forEach( function( toggle ) {
            toggle.addEventListener( 'change', function() {
                var row     = toggle.closest( '.bmm-toggle-row' );
                var badge   = row ? row.querySelector( '[data-bmm-badge]' ) : null;
                var status  = row ? row.querySelector( '[data-bmm-status]' ) : null;
                var id      = toggle.getAttribute( 'data-bmm-id' );
                var enabled = toggle.checked ? '1' : '0';

                applyReveal( toggle );
                toggle.disabled = true;

                bmmToggleRequest( id, enabled )
                    .then( function( res ) {
                        if ( res && res.success ) {
                            apply( badge, status, res.data.enabled === '1', res.data.message );

                            if ( id === 'enabled' ) {
                                syncActivateOff( 'schedule_active' );
                                if ( res.data.enabled === '0' ) syncToggleOff( 'prep_enabled' );
                            }

                            if ( id === 'schedule_enabled' && res.data.enabled === '0' ) {
                                var actBtn   = document.querySelector( '.bmm-activate-btn[data-bmm-id="schedule_active"]' );
                                var wasArmed = actBtn && actBtn.getAttribute( 'aria-pressed' ) === 'true';
                                syncActivateOff( 'schedule_active' );
                                if ( wasArmed ) { showBlocker(); reloadSoon(); }
                            }

                            if ( id === 'test_mode' ) {
                                var bar = document.getElementById( 'bmm-testbar' );
                                if ( bar ) bar.hidden = res.data.enabled !== '1';
                            }
                        } else {
                            revert( toggle, status, 'Could not update. Try again.' );
                        }
                    } )
                    .catch( function() {
                        revert( toggle, status, 'Network error. Try again.' );
                    } )
                    .finally( function() {
                        toggle.disabled = false;
                    } );
            } );
        } );

        // Activate button: save form, arm, reload
        document.querySelectorAll( '.bmm-activate-btn' ).forEach( function( btn ) {
            btn.addEventListener( 'click', function() {
                var row    = btn.closest( '.bmm-activate-row' );
                var badge  = row ? row.querySelector( '[data-bmm-badge]' ) : null;
                var status = row ? row.querySelector( '[data-bmm-status]' ) : null;
                var id     = btn.getAttribute( 'data-bmm-id' );
                var next   = btn.getAttribute( 'aria-pressed' ) === 'true' ? '0' : '1';
                var form   = btn.getAttribute( 'data-bmm-save-form' ) ? btn.closest( 'form' ) : null;

                btn.disabled = true;
                showBlocker( form ? 'Saving settings…' : null );

                bmmToggleRequest( id, next, form )
                    .then( function( res ) {
                        if ( res && res.success ) {
                            setActivateState( btn, badge, status, res.data.enabled === '1', res.data.message );
                            reloadSoon();
                        } else {
                            hideBlocker();
                            activateError( btn, status, 'Could not update. Try again.' );
                        }
                    } )
                    .catch( function() {
                        hideBlocker();
                        activateError( btn, status, 'Network error. Try again.' );
                    } );
            } );
        } );

        // Collapsible sections
        document.querySelectorAll( '.bmm-collapse-toggle' ).forEach( function( btn ) {
            btn.addEventListener( 'click', function() {
                var group = document.getElementById( btn.getAttribute( 'aria-controls' ) );
                if ( ! group ) return;

                var expanded = ! group.classList.toggle( 'is-collapsed' );
                btn.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
                markSection( group, expanded );

                var label = btn.querySelector( '.bmm-collapse-label' );
                if ( label ) {
                    label.textContent = expanded
                        ? btn.getAttribute( 'data-label-expanded' )
                        : btn.getAttribute( 'data-label-collapsed' );
                }
            } );
        } );

        /**
         * Reflect a saved state on a row's badge + status text.
         *
         * @param {HTMLElement} badge   Status badge element.
         * @param {HTMLElement} status  Status text element.
         * @param {boolean}     isOn    New state.
         * @param {string}      message Status message.
         */
        function apply( badge, status, isOn, message ) {
            if ( badge ) {
                badge.textContent = isOn ? 'On' : 'Off';
                badge.classList.toggle( 'bmm-status-on', isOn );
                badge.classList.toggle( 'bmm-status-off', ! isOn );
            }
            if ( status ) {
                status.textContent = message;
                status.classList.remove( 'is-error' );
                status.classList.toggle( 'is-on', isOn );
                status.classList.toggle( 'is-off', ! isOn );
                status.classList.add( 'is-visible' );
            }
        }

        /**
         * Force a toggle off in the UI (no request).
         *
         * @param {string} fieldId Toggle data-bmm-id.
         */
        function syncToggleOff( fieldId ) {
            var input = document.querySelector( '.bmm-toggle-input[data-bmm-id="' + fieldId + '"]' );
            if ( ! input || ! input.checked ) return;

            input.checked = false;
            applyReveal( input );
            var row    = input.closest( '.bmm-toggle-row' );
            var badge  = row ? row.querySelector( '[data-bmm-badge]' ) : null;
            var status = row ? row.querySelector( '[data-bmm-status]' ) : null;
            apply( badge, status, false, input.getAttribute( 'data-bmm-msg-off' ) || 'Off' );
        }

        /**
         * Undo a toggle and show an error.
         *
         * @param {HTMLElement} toggle  Toggle input.
         * @param {HTMLElement} status  Status text element.
         * @param {string}      message Error message.
         */
        function revert( toggle, status, message ) {
            toggle.checked = ! toggle.checked;
            applyReveal( toggle );
            if ( status ) {
                status.textContent = message;
                status.classList.remove( 'is-on', 'is-off' );
                status.classList.add( 'is-error', 'is-visible' );
            }
        }

        /**
         * Shared AJAX request for toggle + activate fields.
         *
         * @param {string}           id      Field id.
         * @param {string}           enabled '1' or '0'.
         * @param {HTMLFormElement=} form    Optional form to save alongside.
         * @return {Promise<Object>}
         */
        function bmmToggleRequest( id, enabled, form ) {
            var body = form ? new URLSearchParams( new FormData( form ) ) : new URLSearchParams();
            body.delete( 'action' );
            body.set( 'action', 'bmm_toggle' );
            body.set( 'nonce', BMM.nonce );
            body.set( 'field', id );
            body.set( 'enabled', enabled );
            if ( form ) body.set( 'save_form', '1' );

            return fetch( BMM.ajaxurl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            } ).then( function( res ) { return res.json(); } );
        }

        /**
         * Show/hide a toggle's reveal group.
         *
         * @param {HTMLElement} toggle Toggle input.
         */
        function applyReveal( toggle ) {
            var targetId = toggle.getAttribute( 'data-bmm-reveal' );
            if ( ! targetId ) return;
            var group = document.getElementById( targetId );
            if ( ! group ) return;
            group.classList.toggle( 'is-collapsed', ! toggle.checked );
            markSection( group, toggle.checked );
        }

        /**
         * Sync a section card's open state.
         *
         * @param {HTMLElement} group A field group.
         * @param {boolean}     open  Open state.
         */
        function markSection( group, open ) {
            var section = group.closest( '.bmm-section' );
            if ( section ) section.classList.toggle( 'is-open', !! open );
        }

        /**
         * Reflect an activate button's state.
         *
         * @param {HTMLElement} btn     Activate button.
         * @param {HTMLElement} badge   Status badge.
         * @param {HTMLElement} status  Status text.
         * @param {boolean}     isOn    New state.
         * @param {string}      message Status message.
         */
        function setActivateState( btn, badge, status, isOn, message ) {
            btn.setAttribute( 'aria-pressed', isOn ? 'true' : 'false' );
            btn.classList.toggle( 'is-active', isOn );
            var label = btn.querySelector( '.bmm-activate-label' );
            if ( label ) {
                label.textContent = isOn
                    ? ( btn.getAttribute( 'data-label-on' ) || 'Deactivate' )
                    : ( btn.getAttribute( 'data-label-off' ) || 'Activate' );
            }
            apply( badge, status, isOn, message );
        }

        /**
         * Force an activate button off in the UI (no request).
         *
         * @param {string} fieldId Activate data-bmm-id.
         */
        function syncActivateOff( fieldId ) {
            var btn = document.querySelector( '.bmm-activate-btn[data-bmm-id="' + fieldId + '"]' );
            if ( ! btn || btn.getAttribute( 'aria-pressed' ) !== 'true' ) return;
            var row    = btn.closest( '.bmm-activate-row' );
            var badge  = row ? row.querySelector( '[data-bmm-badge]' ) : null;
            var status = row ? row.querySelector( '[data-bmm-status]' ) : null;
            setActivateState( btn, badge, status, false, btn.getAttribute( 'data-bmm-msg-off' ) || 'Off' );
        }

        /**
         * Re-enable an activate button and show an error.
         *
         * @param {HTMLElement} btn     Activate button.
         * @param {HTMLElement} status  Status text.
         * @param {string}      message Error message.
         */
        function activateError( btn, status, message ) {
            btn.disabled = false;
            if ( status ) {
                status.textContent = message;
                status.classList.remove( 'is-on', 'is-off' );
                status.classList.add( 'is-error', 'is-visible' );
            }
        }

        /**
         * Show the saving overlay.
         *
         * @param {string=} text Optional override label.
         */
        function showBlocker( text ) {
            var blocker = document.getElementById( 'bmm-blocker' );
            if ( ! blocker ) return;
            if ( text ) {
                var label = blocker.querySelector( '.bmm-blocker-text' );
                if ( label ) label.textContent = text;
            }
            blocker.classList.add( 'is-active' );
            blocker.setAttribute( 'aria-hidden', 'false' );
        }

        /** Hide the saving overlay. */
        function hideBlocker() {
            var blocker = document.getElementById( 'bmm-blocker' );
            if ( ! blocker ) return;
            blocker.classList.remove( 'is-active' );
            blocker.setAttribute( 'aria-hidden', 'true' );
        }

        /** Reload shortly (lets the status text land first). */
        function reloadSoon() {
            setTimeout( function() { window.location.reload(); }, 600 );
        }
    } );
} )();
