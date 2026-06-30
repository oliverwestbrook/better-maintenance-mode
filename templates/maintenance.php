<?php
// 503 maintenance page (standalone HTML, no theme)
// TODO: i18n wrap <title> "Be right back" ('better-maintenance-mode')
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Be right back</title>
    <link rel="stylesheet" href="<?php echo esc_url( BMM_URL . 'assets/css/maintenance.css?ver=' . BMM_VERSION ); ?>">
</head>
<body>
    <?php if ( ! empty( $test_mode ) ) : ?>
        <div class="bmm-testmode-flag">Test Mode — this preview is only shown to logged-in admins. Visitors still see the live site.</div>
    <?php endif; ?>
    <?php echo $header_html; ?>

    <div class="bmm-stage">
        <div class="bmm-spinner" aria-hidden="true">
            <span class="bmm-ring bmm-ring-1"></span>
            <span class="bmm-ring bmm-ring-2"></span>
            <span class="bmm-ring bmm-ring-3"></span>
            <span class="bmm-core"></span>
        </div>

        <div class="bmm-check" aria-hidden="true">
            <svg viewBox="0 0 52 52" focusable="false">
                <path d="M14 27 l8 8 l16 -18" />
            </svg>
        </div>

        <div class="bmm-body">
            <div class="bmm-messages">
                <h1 class="bmm-msg bmm-msg-current"><?php echo wp_kses_post( $message ); ?></h1>
                <h1 class="bmm-msg bmm-msg-back"><?php echo wp_kses_post( $back_message ); ?></h1>
            </div>
        </div>
    </div>

    <?php echo $footer_html; ?>

    <script>window.BMM_STATUS = <?php echo wp_json_encode( array( 'url' => $status_url, 'interval' => 15000 ) ); ?>;</script>
    <script src="<?php echo esc_url( BMM_URL . 'assets/js/maintenance.js?ver=' . BMM_VERSION ); ?>"></script>
</body>
</html>
