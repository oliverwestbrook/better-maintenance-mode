=== Better Maintenance Mode ===
Contributors: oliverwestbrook
Tags: maintenance mode, maintenance, coming soon, 503, scheduled maintenance
Requires at least: 5.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.2.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A minimal maintenance mode toggle with custom header and footer HTML, scheduled starts, and a standby mode that eases live visitors into downtime.

== Description ==

Better Maintenance Mode does one thing well. It puts your site into a clean 503 "be right back" state for logged-out visitors while you work, and it stays out of the way the rest of the time. Administrators always see the live site, so you can keep working while everyone else sees the maintenance page.

Flip one toggle and visitors get a standalone 503 page with your own header HTML, message, and footer HTML. It sends the correct status code, so search engines treat the downtime as temporary. There is no bloated page builder and no pile of templates to wade through, you set three fields and switch it on.

= Key features =

* One-click maintenance toggle. It saves instantly over AJAX, so there is no separate save step. Knob right and green means maintenance is on, knob left and grey means the site is live.
* Custom header and footer HTML, so you can drop in your own branding, CSS, or scripts above and below the message. These are set by administrators only.
* Custom messages, a maintenance message plus a short "back online" message that shows for a moment, with a success check, just before a visitor's page reloads.
* A correct 503 response, sent with a Retry-After header so the downtime is treated as temporary rather than as a broken site.
* Live auto-reload for visitors. The maintenance page quietly polls a lightweight status endpoint, and the moment you switch the site back to live it plays a brief back online animation and reloads the visitor onto the real site, with no manual refresh.
* Scheduled start with no cron. Pick a date and time and arm the schedule, and the site drops into maintenance at that moment. The state is computed on each request, so it does not rely on WP-Cron firing on a quiet site.
* Prepare for downtime, a standby mode. Arm standby shortly before planned downtime and live, logged-out visitors get a reassuring "we're just updating" overlay the instant maintenance switches on, then their page reloads into the maintenance screen, so nobody gets cut off mid-session. Standby disarms itself once maintenance is switched back off.
* A WooCommerce aware standby note. When WooCommerce is active, cart and checkout visitors see a tailored "your cart will be here" reassurance.
* A REST reachability check. The settings page tells you if the public status endpoint is blocked, for example by a security plugin or a Cloudflare challenge, since the auto-reload and standby features depend on it. It also explains how to fix it or rule out a false positive.
* A light and dark admin UI. The settings screen has a sun and moon switch, and the preference is per browser and stored locally, so there are no extra database options.

= How the standby mid-prep handoff works =

Standby mode is built for the awkward window between "I'm about to take the site down" and "the site is now down." While standby is armed and the site is still live, logged-out visitors load a hidden overlay that polls the status endpoint every few seconds. The moment maintenance actually switches on, whether you flip the toggle by hand or a schedule fires, the overlay reveals itself, reassures the visitor with a cart, checkout, or login specific note where relevant, waits a few seconds, then reloads them onto the proper maintenance page. A visitor who lands mid-prep, before maintenance is fully active, is caught and eased across the transition instead of being dropped onto a hard 503 with no warning. Administrators are never shown the overlay.

== Installation ==

1. Upload the `better-maintenance-mode` folder to `/wp-content/plugins/`, or install the plugin ZIP through Plugins, Add New, Upload Plugin.
2. Activate the plugin through the Plugins menu in WordPress.
3. Go to Tools, Maintenance Mode.
4. Optionally set your header HTML, maintenance message, back online message, and footer HTML, then click Save Settings.
5. Switch Maintenance Mode on when you're ready. Logged-out visitors now see your maintenance page, while you and any administrator still see the live site.
6. Switch it off to bring the site back. Open visitor pages reload themselves onto the live site automatically.

== Frequently Asked Questions ==

= Will I get locked out of my own site? =

No. Anyone who can manage options (administrators) always sees the live site, never the maintenance page. The maintenance screen is only served to logged-out visitors and non-admin users.

= Does it send the correct HTTP status code? =

Yes. The maintenance page is served with 503 Service Unavailable and a Retry-After header, which tells search engines the downtime is temporary, so your rankings are not affected.

= Do visitors have to refresh the page when the site comes back? =

No. The maintenance page polls a small public status endpoint and reloads visitors automatically once you switch the site back to live, after a short back online animation.

= What is the "Prepare for downtime" standby mode? =

It is for graceful planned downtime. Arm standby shortly before you take the site down. Logged-out visitors who are already browsing get a reassuring overlay the instant maintenance switches on, then their page reloads into the maintenance screen, instead of being cut off abruptly mid-action. It turns itself off automatically once maintenance ends.

= The auto-reload or standby overlay is not working. Why? =

Both features rely on a public REST endpoint (`/wp-json/.../v1/status`) being reachable by logged-out visitors. A security plugin that restricts the REST API to logged-in users, or a Cloudflare or CDN challenge, can block it. The settings page detects this and shows a notice that explains how to allow anonymous access to that one route, plus how to rule out a false positive.

= Can I schedule maintenance to start at a specific time? =

Yes. Turn on Scheduled start, pick a date and time in your site's timezone, and arm the schedule. The site drops into maintenance at that time. It does not use WP-Cron, the state is computed on each request, so leaving a logged-out page open during the lead up guarantees an open tab flips exactly on time.

= Can I put custom HTML, CSS, or JavaScript on the maintenance page? =

Yes. The header and footer HTML fields accept raw markup so you can fully brand the page. These fields are editable by administrators only.

= Does it require WooCommerce? =

No. WooCommerce is optional. If it is active, standby mode shows a cart and checkout specific reassurance to shoppers, otherwise the feature works the same for any site.

= Does it leave data behind when I delete it? =

No, not by default. Deleting the plugin removes its saved settings. If you would rather keep them, turn on "Keep settings on uninstall" on the settings page before you delete.

== Screenshots ==

1. The settings screen, with the maintenance toggle, header and footer HTML, and message fields.
2. The front-end 503 maintenance page with the animated spinner.
3. Scheduled start, pick a time and arm the schedule.
4. Prepare for downtime (standby) settings with the contextual visitor notes.
5. The standby overlay shown to a live visitor as the site goes into maintenance.
6. Light and dark admin themes.

== Changelog ==

= 1.2.7 =
* Maintenance toggle, custom header and footer HTML, and messages.
* Correct 503 and Retry-After response on the front end.
* Live auto-reload for visitors when the site returns.
* Scheduled, cron-free maintenance start.
* Prepare for downtime standby mode with contextual visitor notes and WooCommerce cart and checkout awareness.
* REST reachability notice with Cloudflare and CDN challenge guidance.
* Keep settings on uninstall option (off by default, so uninstalling clears stored data).
* Light and dark admin theme.

== Upgrade Notice ==

= 1.2.7 =
Current release. Includes scheduled starts, standby (prepare for downtime) mode, and the live visitor auto-reload.
