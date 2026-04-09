<?php
$page_title = 'Campaigns';
$active_nav = 'campaigns';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$db   = Database::getInstance();

$platform_filter = $_GET['platform'] ?? '';
$params = [];
$where  = 'WHERE 1=1';

if ($platform_filter) {
    $where   .= ' AND ca.platform = ?';
    $params[] = $platform_filter;
}

// Role-scope: staff only see their clients' campaigns
if ($user['role_id'] === ROLE_STAFF) {
    $where   .= ' AND ca.client_id IN (SELECT client_id FROM client_staff WHERE user_id = ?)';
    $params[] = $user['id'];
}

$stmt = $db->prepare("
    SELECT ca.*, cl.name AS client_name
    FROM campaigns ca
    JOIN clients cl ON cl.id = ca.client_id
    {$where}
    ORDER BY ca.spend DESC
");
$stmt->execute($params);
$campaigns = $stmt->fetchAll();

// Aggregate totals
$totals = ['spend' => 0, 'impressions' => 0, 'clicks' => 0, 'conversions' => 0, 'revenue' => 0];
foreach ($campaigns as $c) {
    $totals['spend']       += $c['spend'];
    $totals['impressions'] += $c['impressions'];
    $totals['clicks']      += $c['clicks'];
    $totals['conversions'] += $c['conversions'];
    $totals['revenue']     += $c['revenue'];
}
$overall_roas = $totals['spend'] > 0 ? round($totals['revenue'] / $totals['spend'], 2) : 0;
$overall_ctr  = $totals['impressions'] > 0 ? round($totals['clicks'] / $totals['impressions'] * 100, 2) : 0;
?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
    <div class="stat-card">
        <div class="stat-label">Total Spend</div>
        <div class="stat-value">$<?= number_format($totals['spend']) ?></div>
    </div>
    <div class="stat-card navy">
        <div class="stat-label">Total Revenue</div>
        <div class="stat-value">$<?= number_format($totals['revenue']) ?></div>
    </div>
    <div class="stat-card success">
        <div class="stat-label">ROAS</div>
        <div class="stat-value"><?= $overall_roas ?>x</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Impressions</div>
        <div class="stat-value"><?= number_format($totals['impressions']) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Clicks / CTR</div>
        <div class="stat-value"><?= number_format($totals['clicks']) ?></div>
        <div class="stat-change"><?= $overall_ctr ?>% CTR</div>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Conversions</div>
        <div class="stat-value"><?= number_format($totals['conversions']) ?></div>
    </div>
</div>

<!-- Platform filter -->
<div class="d-flex align-center gap-2 mb-2" style="flex-wrap:wrap">
    <?php
    $platforms = ['' => 'All Platforms', 'google_ads' => 'Google Ads', 'meta' => 'Meta Ads', 'google_analytics' => 'Analytics'];
    foreach ($platforms as $val => $label):
        $active_f = $platform_filter === $val ? 'btn-navy' : 'btn-outline';
    ?>
    <a href="?platform=<?= urlencode($val) ?>" class="btn btn-sm <?= $active_f ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<!-- Campaigns table -->
<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Campaign</th>
                <th>Client</th>
                <th>Platform</th>
                <th>Budget</th>
                <th>Spend</th>
                <th>Impressions</th>
                <th>Clicks</th>
                <th>Conversions</th>
                <th>ROAS</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($campaigns)): ?>
            <tr>
                <td colspan="10" style="text-align:center;color:var(--text-muted);padding:3rem;">
                    No campaigns yet. Connect Google Ads or Meta in <a href="/dashboard/pages/integrations.php">Integrations</a> to sync data.
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($campaigns as $c):
                $platform_labels = ['google_ads' => '🔵 Google Ads', 'meta' => '📘 Meta', 'google_analytics' => '📊 Analytics'];
                $roas_class = $c['roas'] >= 3 ? 'text-success' : ($c['roas'] >= 1 ? '' : 'text-red');
            ?>
            <tr>
                <td class="fw-600"><?= htmlspecialchars($c['campaign_name']) ?></td>
                <td class="text-muted"><?= htmlspecialchars($c['client_name']) ?></td>
                <td><?= $platform_labels[$c['platform']] ?? $c['platform'] ?></td>
                <td>$<?= number_format((float)$c['budget']) ?></td>
                <td>$<?= number_format((float)$c['spend']) ?></td>
                <td><?= number_format($c['impressions']) ?></td>
                <td><?= number_format($c['clicks']) ?></td>
                <td><?= number_format($c['conversions']) ?></td>
                <td class="fw-600 <?= $roas_class ?>"><?= number_format((float)$c['roas'], 2) ?>x</td>
                <td><span class="badge badge-<?= $c['status'] === 'active' ? 'active' : 'churned' ?>"><?= ucfirst($c['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
