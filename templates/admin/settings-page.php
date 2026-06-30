<?php
// Settings page
// TODO: i18n wrap visible copy ('better-maintenance-mode')
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="wrap bmm-wrap">
    <?php bmm_template( 'admin/theme-init.php' ); ?>

    <div id="bmm-testbar" class="bmm-testbar" <?php echo bmm_is_test_mode() ? '' : 'hidden'; ?>>
        <span class="bmm-testbar-dot" aria-hidden="true"></span>
        <span><strong>Test Mode is on.</strong> Maintenance, standby and the schedule show to logged-in admins on the front end only &mdash; the public still sees the live site.</span>
    </div>

    <h1>Better Maintenance Mode</h1>

    <div class="bmm-theme-row">
        <button type="button" class="bmm-theme-switch" data-bmm-theme-toggle aria-pressed="false" aria-label="Toggle dark mode" title="Toggle dark mode">
            <span class="bmm-theme-ic bmm-theme-ic-sun" aria-hidden="true">&#9728;</span>
            <span class="bmm-theme-ic bmm-theme-ic-moon" aria-hidden="true">&#9789;</span>
            <span class="bmm-theme-knob" aria-hidden="true"></span>
        </button>
    </div>

    <p class="bmm-desc">Drop in your header and footer HTML, set a message, then toggle maintenance mode on or off. For a graceful shut-down, arm <strong>Prepare for downtime</strong> further down to ease visitors into the update before the site goes offline.</p>

    <div id="bmm-rest-warning" class="notice notice-warning" style="display:none;">
        <p>
            <strong>Heads up:</strong> the maintenance-status endpoint
            (<code><?php echo esc_html( rest_url( BMM_SLUG . '/v1/status' ) ); ?></code>)
            isn&rsquo;t reachable for logged-out visitors. The live auto-reload on the
            maintenance page and the &ldquo;Prepare for downtime&rdquo; standby overlay
            both rely on it, so they won&rsquo;t work until it&rsquo;s public.
            This is usually a security plugin or server rule that restricts the WordPress
            REST API to logged-in users &mdash; allow anonymous access to that route to fix it.
        </p>
        <p>
            <strong>Behind a proxy or CDN such as Cloudflare?</strong> If it has a
            challenge feature enabled (geo-location blocking, bot-fight mode, &ldquo;under
            attack&rdquo; mode, &hellip;) this can be a <em>false positive</em> &mdash; the
            check runs as an anonymous visitor without your login cookies, so the proxy may
            challenge it even though real visitors are unaffected.
            <a href="#" class="bmm-rest-learnmore" role="button">Learn more &amp; how to test</a>.
        </p>
    </div>

    <div id="bmm-rest-modal" class="bmm-modal" role="dialog" aria-modal="true" aria-labelledby="bmm-rest-modal-title" aria-hidden="true" hidden>
        <div class="bmm-modal-backdrop" data-bmm-modal-close></div>
        <div class="bmm-modal-dialog" role="document">
            <button type="button" class="bmm-modal-close" data-bmm-modal-close aria-label="Close">&times;</button>
            <h2 id="bmm-rest-modal-title">Proxy / CDN challenge &mdash; a likely false positive</h2>
            <p>
                If your site sits behind a proxy or CDN (such as <strong>Cloudflare</strong>)
                and you&rsquo;ve switched on any of its <strong>challenge features</strong>
                &mdash; geo-location blocking, bot-fight mode, &ldquo;I&rsquo;m under attack&rdquo;
                mode, and the like &mdash; the proxy may stop this status check with a
                &ldquo;prove you&rsquo;re a human&rdquo; screen. The check is made as an
                anonymous visitor (deliberately, with no login cookies), so the proxy can
                challenge it <em>even though your real visitors get through fine</em>.
            </p>
            <p><strong>To get a clean test</strong>, run the settings page from a VPN or
            connection in a region/network that doesn&rsquo;t trigger the challenge, then
            reload &mdash; the warning should disappear.</p>
            <p><strong>To confirm the challenge is the cause:</strong></p>
            <ol>
                <li>Open a <strong>private / incognito</strong> browser tab.</li>
                <li>Visit your site&rsquo;s front end.</li>
                <li>If you&rsquo;re shown a verification screen like the one below before the
                page loads, that&rsquo;s your proxy&rsquo;s challenge &mdash; and the reason
                for this warning.</li>
            </ol>
            <figure class="bmm-modal-figure">
                <img class="bmm-modal-figure-img"
                     src="<?php echo esc_url( BMM_URL . 'assets/images/cloudflare-challenge.png' ); ?>"
                     alt="Example of a Cloudflare human-verification challenge screen">
                <figcaption>Example of a proxy &ldquo;prove you&rsquo;re a human&rdquo; challenge screen.</figcaption>
            </figure>
            <p class="bmm-modal-foot">
                Either way, the maintenance 503 page itself is served by WordPress directly and
                is never affected by the proxy &mdash; only the live auto-reload and standby
                polling depend on this endpoint, and those work for any visitor your proxy lets
                through.
            </p>
        </div>
    </div>

    <?php if ( bmm_schedule_due() ) :
        $since = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), bmm_schedule_start() );
    ?>
        <div class="notice notice-warning bmm-schedule-active-notice">
            <p>
                <strong>The site is currently in maintenance from the schedule</strong>
                (started <?php echo esc_html( $since ); ?>). To bring it back up, switch
                <strong>Maintenance Mode</strong> off below (that also clears the
                schedule), or click <strong>Deactivate</strong> in the
                <strong>Scheduled start</strong> box.
            </p>
        </div>
    <?php endif; ?>

    <?php if ( bmm_schedule_pending() ) :
        $when = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), bmm_schedule_start() );
    ?>
        <div class="notice notice-error bmm-schedule-notice">
            <p>
                <strong>Schedule armed for <?php echo esc_html( $when ); ?>.</strong>
                To make sure it triggers on time, open a page of your site in a
                logged-out browser/tab and leave it there until the scheduled time.
                Maintenance fires from live page activity (no server cron), so a
                single open visitor page keeps it accurate &mdash; otherwise it
                only kicks in on the next visit after the start time.
            </p>
        </div>
    <?php endif; ?>

    <?php if ( $saved ) : ?>
        <div class="bmm-saved">&#10003; Settings saved.</div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'bmm_save_settings' ); ?>
        <input type="hidden" name="action" value="bmm_save">

        <?php bmm_render_fields( $fields ); ?>

        <div class="bmm-actions">
            <?php submit_button( 'Save Settings', 'primary', 'submit', false ); ?>
        </div>
    </form>

    <div id="bmm-blocker" class="bmm-blocker" aria-hidden="true">
        <div class="bmm-blocker-box" role="status" aria-live="polite">
            <span class="bmm-blocker-spinner" aria-hidden="true"></span>
            <span class="bmm-blocker-text">Saving…</span>
        </div>
    </div>
</div>
