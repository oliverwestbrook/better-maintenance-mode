Drop the proxy-challenge screenshot here as:

    cloudflare-challenge.png

It is shown in the "Learn more & how to test" modal on the
Tools → Maintenance Mode settings page (the REST-reachability warning).

If the file is absent the modal simply hides the figure (the <img> onerror
in templates/admin/settings-page.php removes it), so nothing breaks before
you upload it. A wide screenshot (~1000px) of the proxy's "verify you are
human" interstitial works best.
