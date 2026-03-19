<?php
/**
 * Salt & Fuessel Dashboard — Shared Header / Sidebar
 * Requires: $page_title, $active_nav to be set before include
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_login();
$user = current_user();

$initials = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', $user['name']), 0, 2)));

$nav_items = [
    ['href' => '/dashboard/pages/dashboard.php',  'icon' => 'grid',       'label' => 'Overview',           'key' => 'dashboard'],
    ['href' => '/dashboard/pages/clients.php',     'icon' => 'users',      'label' => 'Clients',            'key' => 'clients'],
    ['href' => '/dashboard/pages/campaigns.php',   'icon' => 'bar-chart',  'label' => 'Campaigns',          'key' => 'campaigns'],
    ['href' => '/dashboard/pages/projects.php',    'icon' => 'check-sq',   'label' => 'Projects & Tasks',   'key' => 'projects'],
    ['href' => '/dashboard/pages/revenue.php',     'icon' => 'dollar',     'label' => 'Revenue & Billing',  'key' => 'revenue'],
];

if ($user['role_id'] <= ROLE_ADMIN) {
    $nav_items[] = ['href' => '/dashboard/pages/users.php',       'icon' => 'user-cog',  'label' => 'Users',          'key' => 'users'];
    $nav_items[] = ['href' => '/dashboard/pages/integrations.php','icon' => 'plug',      'label' => 'Integrations',   'key' => 'integrations'];
}

function nav_icon(string $name): string {
    $icons = [
        'grid'      => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
        'users'     => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'bar-chart' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
        'check-sq'  => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
        'dollar'    => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>',
        'user-cog'  => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'plug'      => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>',
        'logout'    => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
    ];
    return $icons[$name] ?? '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'Dashboard') ?> — Salt &amp; Fuessel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/dashboard/assets/css/style.css">
</head>
<body>

<div class="app-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <div class="logo-text">
                salt<span class="logo-ampersand">&amp;</span>fuessel
            </div>
            <div class="logo-sub">Dashboard</div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">Main</div>
            <?php foreach ($nav_items as $item): ?>
                <a href="<?= $item['href'] ?>"
                   class="nav-item <?= ($active_nav ?? '') === $item['key'] ? 'active' : '' ?>">
                    <span class="nav-icon"><?= nav_icon($item['icon']) ?></span>
                    <?= htmlspecialchars($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="user-avatar"><?= htmlspecialchars($initials) ?></div>
                <div class="user-info">
                    <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                    <div class="user-role"><?= htmlspecialchars($user['role_name']) ?></div>
                </div>
            </div>
            <a href="/dashboard/auth/logout.php" class="logout-link">
                <?= nav_icon('logout') ?> Sign out
            </a>
        </div>
    </aside>

    <!-- MAIN -->
    <div class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <h1><?= htmlspecialchars($page_title ?? 'Dashboard') ?></h1>
                <div class="breadcrumb">Salt &amp; Fuessel &rsaquo; <?= htmlspecialchars($page_title ?? 'Overview') ?></div>
            </div>
            <div class="topbar-right">
                <span class="text-muted fs-sm"><?= date('D, d M Y') ?></span>
                <span class="badge badge-<?= strtolower($user['role_name']) ?>"><?= htmlspecialchars($user['role_name']) ?></span>
            </div>
        </header>

        <main class="page-content">
