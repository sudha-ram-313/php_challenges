<?php
$page_title = 'Integrations';
$active_nav = 'integrations';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(ROLE_ADMIN);
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();

$int_stmt = $db->query("SELECT * FROM integrations ORDER BY service");
$integrations = $int_stmt->fetchAll();

$int_info = [
    'zoho_crm'         => ['label' => 'Zoho CRM',         'icon' => '🏢', 'desc' => 'Sync clients, deals, and pipeline data', 'color' => '#E05C28'],
    'zoho_projects'    => ['label' => 'Zoho Projects',    'icon' => '✅', 'desc' => 'Sync projects, tasks, and time logs',     'color' => '#1B6AE4'],
    'google_ads'       => ['label' => 'Google Ads',       'icon' => '🔵', 'desc' => 'Sync campaign spend, clicks, conversions','color' => '#4285F4'],
    'google_analytics' => ['label' => 'Google Analytics', 'icon' => '📊', 'desc' => 'Sync website traffic and goal data',      'color' => '#F4B400'],
    'meta'             => ['label' => 'Meta Ads',         'icon' => '📘', 'desc' => 'Sync Facebook & Instagram ad performance','color' => '#1877F2'],
];

// OAuth connect URLs (stubs — filled in when credentials are set)
$oauth_urls = [
    'zoho_crm'      => ZOHO_CLIENT_ID ? ZOHO_ACCOUNTS_URL . '/oauth/v2/auth?scope=ZohoCRM.modules.ALL&client_id=' . ZOHO_CLIENT_ID . '&response_type=code&redirect_uri=' . urlencode(ZOHO_REDIRECT_URI) . '&access_type=offline' : '#',
    'zoho_projects' => ZOHO_CLIENT_ID ? ZOHO_ACCOUNTS_URL . '/oauth/v2/auth?scope=ZohoProjects.projects.ALL,ZohoProjects.tasks.ALL&client_id=' . ZOHO_CLIENT_ID . '&response_type=code&redirect_uri=' . urlencode(ZOHO_REDIRECT_URI) . '&access_type=offline' : '#',
    'google_ads'    => GOOGLE_CLIENT_ID ? 'https://accounts.google.com/o/oauth2/v2/auth?scope=https://www.googleapis.com/auth/adwords&client_id=' . GOOGLE_CLIENT_ID . '&response_type=code&redirect_uri=' . urlencode(GOOGLE_REDIRECT_URI) . '&access_type=offline&prompt=consent' : '#',
    'google_analytics' => GOOGLE_CLIENT_ID ? 'https://accounts.google.com/o/oauth2/v2/auth?scope=https://www.googleapis.com/auth/analytics.readonly&client_id=' . GOOGLE_CLIENT_ID . '&response_type=code&redirect_uri=' . urlencode(GOOGLE_REDIRECT_URI) . '&access_type=offline&prompt=consent' : '#',
    'meta'          => META_APP_ID ? 'https://www.facebook.com/v19.0/dialog/oauth?client_id=' . META_APP_ID . '&redirect_uri=' . urlencode(ZOHO_REDIRECT_URI) . '&scope=ads_read,ads_management&response_type=code' : '#',
];
?>

<div style="max-width:760px;">

    <?php if (!ZOHO_CLIENT_ID && !GOOGLE_CLIENT_ID): ?>
    <div class="alert alert-info">
        <strong>Setup required:</strong> Set your API credentials as environment variables to connect integrations.
        See <code>.env.example</code> for required variables.
    </div>
    <?php endif; ?>

    <div class="integration-list" style="gap:1rem;">
        <?php foreach ($integrations as $int):
            $svc  = $int['service'];
            $info = $int_info[$svc] ?? ['label' => $svc, 'icon' => '🔌', 'desc' => '', 'color' => '#888'];
            $connected = (bool)$int['is_connected'];
            $last_sync = $int['last_sync'] ? date('d M Y g:ia', strtotime($int['last_sync'])) : 'Never';
            $needs_creds = match(true) {
                str_starts_with($svc, 'zoho')   => !ZOHO_CLIENT_ID,
                str_starts_with($svc, 'google') => !GOOGLE_CLIENT_ID,
                $svc === 'meta'                  => !META_APP_ID,
                default                          => false,
            };
        ?>
        <div class="card" style="padding:1.25rem 1.5rem;">
            <div class="d-flex align-center" style="justify-content:space-between;gap:1rem;flex-wrap:wrap;">
                <div class="d-flex align-center gap-3">
                    <div class="integration-icon" style="background:<?= $info['color'] ?>22;font-size:1.4rem;">
                        <?= $info['icon'] ?>
                    </div>
                    <div>
                        <div class="fw-600" style="color:var(--navy)"><?= $info['label'] ?></div>
                        <div class="fs-sm text-muted"><?= $info['desc'] ?></div>
                        <div class="fs-sm <?= $connected ? 'text-success' : 'text-muted' ?>" style="margin-top:.2rem;">
                            <?= $connected ? "Connected &mdash; Last sync: {$last_sync}" : "Not connected" ?>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-center gap-2">
                    <?php if ($needs_creds): ?>
                        <span class="badge badge-at_risk">Credentials needed</span>
                    <?php elseif ($connected): ?>
                        <a href="/dashboard/api/sync.php?service=<?= $svc ?>" class="btn btn-outline btn-sm">Sync now</a>
                        <a href="/dashboard/api/disconnect.php?service=<?= $svc ?>" class="btn btn-ghost btn-sm text-red">Disconnect</a>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($oauth_urls[$svc] ?? '#') ?>" class="btn btn-primary btn-sm">Connect</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="card mt-3">
        <div class="card-header"><span class="card-title">Environment Variables</span></div>
        <div class="card-body">
            <p class="fs-sm text-muted mb-2">Set these in your server environment or <code>.env</code> file:</p>
            <pre style="background:var(--navy-deep);color:#A8D8A8;padding:1.25rem;border-radius:var(--radius);font-size:.8rem;overflow-x:auto;line-height:1.8;"># Database
DB_HOST=127.0.0.1
DB_NAME=sf_dashboard
DB_USER=root
DB_PASS=

# Zoho (CRM + Projects share same OAuth app)
ZOHO_CLIENT_ID=
ZOHO_CLIENT_SECRET=
ZOHO_REDIRECT_URI=https://yourdomain.com/dashboard/api/oauth_callback.php

# Google (Ads + Analytics share same OAuth app)
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://yourdomain.com/dashboard/api/oauth_callback.php
GOOGLE_DEVELOPER_TOKEN=

# Meta
META_APP_ID=
META_APP_SECRET=</pre>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
