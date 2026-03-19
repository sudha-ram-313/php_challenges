<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

start_session();

if (is_logged_in()) {
    try {
        log_audit(Database::getInstance(), 'logout');
    } catch (Exception $e) {
        // Silent — don't block logout
    }
}

$_SESSION = [];
session_destroy();

header('Location: /dashboard/index.php?logged_out=1');
exit;
