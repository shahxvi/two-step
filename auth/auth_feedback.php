<?php
function render_auth_feedback(string $message, string $redirect): void
{
    $escapedMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $escapedRedirect = htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <base href="/two-step/">
        <title>Account notification</title>
        <script src="auth/auth_feedback.js" defer></script>
    </head>
    <body data-alert="<?= $escapedMessage ?>" data-redirect="<?= $escapedRedirect ?>"></body>
    </html>
    <?php
    exit;
}
