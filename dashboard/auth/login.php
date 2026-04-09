<?php
/**
 * Salt & Fuessel Dashboard — Login Handler
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

start_session();

// Already logged in
if (is_logged_in()) {
    header('Location: /dashboard/pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        try {
            $db   = Database::getInstance();
            $stmt = $db->prepare("
                SELECT u.id, u.name, u.email, u.password_hash, u.is_active,
                       u.role_id, r.name AS role_name,
                       d.name AS department
                FROM users u
                JOIN roles r ON r.id = u.role_id
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE u.email = ?
                LIMIT 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && $user['is_active'] && password_verify($password, $user['password_hash'])) {
                // Regenerate session ID on login
                session_regenerate_id(true);

                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role_id']    = $user['role_id'];
                $_SESSION['role_name']  = $user['role_name'];
                $_SESSION['department'] = $user['department'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['last_activity'] = time();

                // Update last login
                $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                   ->execute([$user['id']]);

                log_audit($db, 'login');

                $redirect = $_POST['redirect'] ?? '/dashboard/pages/dashboard.php';
                // Prevent open redirect
                if (!str_starts_with($redirect, '/')) {
                    $redirect = '/dashboard/pages/dashboard.php';
                }
                header("Location: {$redirect}");
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            $error = 'A system error occurred. Please try again.';
            if (APP_ENV !== 'production') {
                $error .= ' ' . $e->getMessage();
            }
        }
    } else {
        $error = 'Please enter your email and password.';
    }
}

$redirect_param = htmlspecialchars($_GET['redirect'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Salt & Fuessel Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/dashboard/assets/css/style.css">
</head>
<body class="login-page">

<div class="login-container">
    <div class="login-card">
        <div class="login-logo">
            <span class="logo-salt">salt</span><span class="logo-ampersand"> &amp; </span><span class="logo-fuessel">fuessel</span>
        </div>
        <p class="login-subtitle">Company Dashboard</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/dashboard/auth/login.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="redirect" value="<?= $redirect_param ?>">

            <div class="form-group">
                <label for="email">Email address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    placeholder="you@saltandfuessel.com.au"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="••••••••"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign in</button>
        </form>
    </div>
</div>

</body>
</html>
