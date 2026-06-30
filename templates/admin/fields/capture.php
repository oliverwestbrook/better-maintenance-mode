<?php
// Capture field (auto-generate header/footer from a URL; prefills, does not save)
if ( ! defined( 'ABSPATH' ) ) exit;
$bmm_capture_url = home_url( '/' );
?>
<div class="bmm-field bmm-capture">
    <label for="bmm-capture-url"><?php echo esc_html( $field['label'] ); ?></label>
    <p class="bmm-field-desc">Fetch a page and pre-fill the Header and Footer HTML below from it (the site's stylesheets come along so it stays styled). Nothing saves until you review and click Save Settings, then flip on Test Mode to check it.</p>

    <input
        type="url"
        id="bmm-capture-url"
        class="bmm-field-input bmm-capture-url"
        value="<?php echo esc_attr( $bmm_capture_url ); ?>"
        placeholder="<?php echo esc_attr( $bmm_capture_url ); ?>"
    >

    <div class="bmm-capture-opts">
        <label><input type="checkbox" class="bmm-capture-opt" data-opt="strip_scripts" checked> Strip scripts</label>
        <label><input type="checkbox" class="bmm-capture-opt" data-opt="strip_menu" checked> Strip site menu</label>
        <label><input type="checkbox" class="bmm-capture-opt" data-opt="strip_search" checked> Strip search bars</label>
        <label><input type="checkbox" class="bmm-capture-opt" data-opt="keep_contact" checked> Keep phone / email / external links</label>
    </div>

    <div class="bmm-capture-actions">
        <button type="button" class="button bmm-capture-btn">Capture &amp; pre-fill</button>
        <span class="bmm-capture-status" data-bmm-capture-status role="status" aria-live="polite"></span>
    </div>
</div>
