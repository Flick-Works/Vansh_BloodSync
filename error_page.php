<?php
function showBloodSyncError($message, $backUrl = 'index.html') {
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $safeBackUrl = htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8');
    http_response_code(400);
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Something went wrong — BloodSync</title>
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=13">
</head>
<body>
    <main class="error-page">
        <section class="error-card">
            <div class="error-card-icon">!</div>
            <span class="error-card-label">BLOODSYNC NOTICE</span>
            <h1>We could not complete that action</h1>
            <p>{$safeMessage}</p>
            <a class="btn btn-primary" href="{$safeBackUrl}">Back to dashboard</a>
        </section>
    </main>
</body>
</html>
HTML;
    exit;
}
?>
