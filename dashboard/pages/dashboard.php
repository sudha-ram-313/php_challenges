<?php
$page_title = 'Overview';
$active_nav = 'dashboard';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$db   = Database::getInstance();

// ---- Aggregate stats (role-scoped) ----
$where_client = '';
$params = [];

if ($user['role_id'] === ROLE_MANAGER) {
    $where_client = 'WHERE c.assigned_manager_id = ?';
    $params[]     = $user['id'];
} elseif ($user['role_id'] === ROLE_STAFF) {
    $where_client = 'JOIN client_staff cs ON cs.client_id = c.id AND cs.user_id = ?';
    $params[]     = $user['id'];
}

// Active clients
$stmt = $db->prepare("SELECT COUNT(*) FROM clients c {$where_client} AND c.status = 'active'");
// Fix WHERE vs JOIN for staff
if ($user['role_id'] === ROLE_STAFF) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM clients c JOIN client_staff cs ON cs.client_id = c.id WHERE cs.user_id = ? AND c.status = 'active'");
}
$stmt->execute($params);
$active_clients = $stmt->fetchColumn();

// MRR (current month)
$mrr_stmt = $db->prepare("
    SELECT COALESCE(SUM(rr.amount), 0)
    FROM revenue_records rr
    JOIN clients c ON c.id = rr.client_id
    WHERE rr.month = DATE_FORMAT(CURDATE(), '%Y-%m-01')
");
$mrr_stmt->execute();
$mrr = $mrr_stmt->fetchColumn();

// Open tasks (role-scoped)
if ($user['role_id'] === ROLE_STAFF) {
    $tasks_stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status IN ('open','in_progress')");
    $tasks_stmt->execute([$user['id']]);
} else {
    $tasks_stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE status IN ('open','in_progress')");
    $tasks_stmt->execute();
}
$open_tasks = $tasks_stmt->fetchColumn();

// Active campaigns
$camp_stmt = $db->prepare("SELECT COUNT(*) FROM campaigns WHERE status = 'active'");
$camp_stmt->execute();
$active_campaigns = $camp_stmt->fetchColumn();

// Recent clients
$recent_clients_stmt = $db->prepare("
    SELECT c.id, c.name, c.status, c.health_score, c.contract_value, u.name AS manager
    FROM clients c
    LEFT JOIN users u ON u.id = c.assigned_manager_id
    ORDER BY c.updated_at DESC
    LIMIT 6
");
$recent_clients_stmt->execute();
$recent_clients = $recent_clients_stmt->fetchAll();

// Integration statuses
$int_stmt = $db->prepare("SELECT service, is_connected, last_sync FROM integrations ORDER BY service");
$int_stmt->execute();
$integrations = $int_stmt->fetchAll(PDO::FETCH_KEY_PAIR | PDO::FETCH_UNIQUE);
// Re-fetch as full rows
$int_stmt->execute();
$integrations = $int_stmt->fetchAll();
?>

<!-- Stats Row -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Active Clients</div>
        <div class="stat-value"><?= (int)$active_clients ?></div>
        <div class="stat-change up">&#x25B2; Live accounts</div>
    </div>
    <div class="stat-card navy">
        <div class="stat-label">Monthly Revenue</div>
        <div class="stat-value">$<?= number_format((float)$mrr / 1000, 1) ?>k</div>
        <div class="stat-change">Current month</div>
    </div>
    <div class="stat-card success">
        <div class="stat-label">Open Tasks</div>
        <div class="stat-value"><?= (int)$open_tasks ?></div>
        <div class="stat-change">Across all projects</div>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Active Campaigns</div>
        <div class="stat-value"><?= (int)$active_campaigns ?></div>
        <div class="stat-change">Google &amp; Meta</div>
    </div>
</div>

<!-- Main grid -->
<div class="dashboard-grid">

    <!-- Revenue chart -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Revenue — Last 6 Months</span>
            <a href="/dashboard/pages/revenue.php" class="btn btn-ghost btn-sm">View all</a>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Integration status -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Integrations</span>
            <?php if (is_admin()): ?>
                <a href="/dashboard/pages/integrations.php" class="btn btn-ghost btn-sm">Manage</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="integration-list">
                <?php
                $int_display = [
                    'zoho_crm'         => ['label' => 'Zoho CRM',       'icon' => '🏢'],
                    'zoho_projects'    => ['label' => 'Zoho Projects',  'icon' => '✅'],
                    'google_ads'       => ['label' => 'Google Ads',     'icon' => '🔵'],
                    'google_analytics' => ['label' => 'Google Analytics','icon' => '📊'],
                    'meta'             => ['label' => 'Meta Ads',       'icon' => '📘'],
                ];
                foreach ($integrations as $int):
                    $svc  = $int['service'];
                    $info = $int_display[$svc] ?? ['label' => $svc, 'icon' => '🔌'];
                    $connected = (bool)$int['is_connected'];
                    $sync_time = $int['last_sync'] ? date('d M, g:ia', strtotime($int['last_sync'])) : 'Never synced';
                ?>
                <div class="integration-item">
                    <div class="integration-info">
                        <div class="integration-icon"><?= $info['icon'] ?></div>
                        <div>
                            <div class="integration-name"><?= $info['label'] ?></div>
                            <div class="integration-meta"><?= $sync_time ?></div>
                        </div>
                    </div>
                    <div class="d-flex align-center gap-2">
                        <span class="status-dot <?= $connected ? 'connected' : 'disconnected' ?>"></span>
                        <span class="fs-sm text-muted"><?= $connected ? 'Connected' : 'Not connected' ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent clients table -->
<div class="card mt-3">
    <div class="card-header">
        <span class="card-title">Recent Clients</span>
        <a href="/dashboard/pages/clients.php" class="btn btn-ghost btn-sm">View all</a>
    </div>
    <div class="table-wrapper" style="border:none;border-radius:0 0 12px 12px;">
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Manager</th>
                    <th>Contract Value</th>
                    <th>Health</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_clients)): ?>
                <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:2rem;">No clients yet. <a href="/dashboard/pages/clients.php">Add your first client.</a></td></tr>
                <?php else: ?>
                <?php foreach ($recent_clients as $client):
                    $health = (int)$client['health_score'];
                    $health_class = $health >= 70 ? '' : ($health >= 40 ? 'medium' : 'low');
                ?>
                <tr>
                    <td><a href="/dashboard/pages/clients.php?id=<?= $client['id'] ?>" class="fw-600"><?= htmlspecialchars($client['name']) ?></a></td>
                    <td class="text-muted"><?= htmlspecialchars($client['manager'] ?? '—') ?></td>
                    <td>$<?= number_format((float)$client['contract_value']) ?></td>
                    <td>
                        <div class="d-flex align-center gap-2">
                            <div class="health-bar">
                                <div class="health-bar-fill <?= $health_class ?>" style="width:<?= $health ?>%"></div>
                            </div>
                            <span class="fs-sm text-muted"><?= $health ?>%</span>
                        </div>
                    </td>
                    <td><span class="badge badge-<?= htmlspecialchars($client['status']) ?>"><?= htmlspecialchars($client['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Revenue chart data — replace with real data from backend
const revenueLabels = <?= json_encode(array_map(fn($i) => date('M Y', strtotime("-{$i} months")), range(5,0))) ?>;
const revenueData   = [0, 0, 0, 0, 0, <?= number_format((float)$mrr, 2, '.', '') ?>];

window.SF_CHARTS = window.SF_CHARTS || {};
window.SF_CHARTS.revenue = { labels: revenueLabels, data: revenueData };
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
