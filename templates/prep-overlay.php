<?php
// Standby overlay (hidden, injected on live pages while armed)
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="bmm-prep" aria-hidden="true">
    <div class="bmm-prep-card" role="status" aria-live="polite">
        <?php if ( ! empty( $test_mode ) ) : ?>
            <div class="bmm-testmode-flag">Test Mode</div>
        <?php endif; ?>
        <div class="bmm-spinner" aria-hidden="true">
            <span class="bmm-ring bmm-ring-1"></span>
            <span class="bmm-ring bmm-ring-2"></span>
            <span class="bmm-ring bmm-ring-3"></span>
            <span class="bmm-core"></span>
        </div>
        <h2 class="bmm-prep-message"><?php echo wp_kses_post( $message ); ?></h2>
        <?php if ( '' !== trim( (string) $description ) ) : ?>
            <p class="bmm-prep-desc"><?php echo wp_kses_post( $description ); ?></p>
        <?php endif; ?>
    </div>
</div>
