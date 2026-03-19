<?php
// Can be included standalone OR via require from auth_check
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/../config/config.php';
}
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied — Salt &amp; Fuessel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/dashboard/assets/css/style.css">
</head>
<body class="login-page">
<div class="login-container" style="text-align:center;">
    <div class="login-card">
        <div style="font-size:3rem;margin-bottom:1rem;">🔒</div>
        <div class="login-logo"><span class="logo-salt">salt</span><span class="logo-ampersand"> &amp; </span><span class="logo-fuessel">fuessel</span></div>
        <h2 style="color:var(--navy);margin:1rem 0 .5rem;font-size:1.1rem;">Access Denied</h2>
        <p class="text-muted fs-sm" style="margin-bottom:1.5rem;">You don't have permission to view this page.</p>
        <a href="/dashboard/pages/dashboard.php" class="btn btn-primary btn-block">Back to Dashboard</a>
    </div>
</div>
</body>
</html>
