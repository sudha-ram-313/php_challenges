<?php
require_once __DIR__ . '/includes/auth_check.php';

start_session();

if (is_logged_in()) {
    header('Location: /dashboard/pages/dashboard.php');
} else {
    $logged_out = isset($_GET['logged_out']);
    header('Location: /dashboard/auth/login.php' . ($logged_out ? '?logged_out=1' : ''));
}
exit;
