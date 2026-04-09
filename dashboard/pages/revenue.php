<?php
$page_title = 'Revenue & Billing';
$active_nav = 'revenue';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(ROLE_ADMIN, ROLE_MANAGER);
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();

// Monthly revenue for last 12 months
$monthly_stmt = $db->prepare("
    SELECT DATE_FORMAT(month, '%b %Y') AS label,
           DATE_FORMAT(month, '%Y-%m') AS period,
           SUM(amount) AS total,
           SUM(CASE WHEN paid = 1 THEN amount ELSE 0 END) AS paid,
           SUM(CASE WHEN paid = 0 THEN amount ELSE 0 END) AS unpaid
    FROM revenue_records
    WHERE month >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 11 MONTH), '%Y-%m-01')
    GROUP BY period
    ORDER BY period ASC
");
$monthly_stmt->execute();
$monthly = $monthly_stmt->fetchAll();

// Current month stats
$cur_stmt = $db->prepare("
    SELECT COALESCE(SUM(amount),0) AS mrr,
           COALESCE(SUM(CASE WHEN paid=1 THEN amount ELSE 0 END),0) AS collected,
           COALESCE(SUM(CASE WHEN paid=0 THEN amount ELSE 0 END),0) AS outstanding,
           COUNT(DISTINCT client_id) AS billing_clients
    FROM revenue_records
    WHERE month = DATE_FORMAT(CURDATE(), '%Y-%m-01')
");
$cur_stmt->execute();
$cur = $cur_stmt->fetch();

// Previous month for comparison
$prev_stmt = $db->prepare("
    SELECT COALESCE(SUM(amount),0) AS mrr
    FROM revenue_records
    WHERE month = DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01')
");
$prev_stmt->execute();
$prev_mrr = (float)$prev_stmt->fetchColumn();
$mrr_change = $prev_mrr > 0 ? round(((float)$cur['mrr'] - $prev_mrr) / $prev_mrr * 100, 1) : 0;

// Revenue by client (current month)
$client_stmt = $db->prepare("
    SELECT c.name, rr.amount, rr.type, rr.invoiced, rr.paid, rr.zoho_invoice_id
    FROM revenue_records rr
    JOIN clients c ON c.id = rr.client_id
    WHERE rr.month = DATE_FORMAT(CURDATE(), '%Y-%m-01')
    ORDER BY rr.amount DESC
");
$client_stmt->execute();
$client_revenue = $client_stmt->fetchAll();

// Chart data
$chart_labels = array_column($monthly, 'label');
$chart_data   = array_column($monthly, 'total');
$chart_paid   = array_column($monthly, 'paid');
?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">MRR — <?= date('F Y') ?></div>
        <div class="stat-value">$<?= number_format((float)$cur['mrr']) ?></div>
        <div class="stat-change <?= $mrr_change >= 0 ? 'up' : 'down' ?>">
            <?= $mrr_change >= 0 ? '&#x25B2;' : '&#x25BC;' ?> <?= abs($mrr_change) ?>% vs last month
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-label">Collected</div>
        <div class="stat-value">$<?= number_format((float)$cur['collected']) ?></div>
        <div class="stat-change">Paid invoices</div>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Outstanding</div>
        <div class="stat-value">$<?= number_format((float)$cur['outstanding']) ?></div>
        <div class="stat-change">Awaiting payment</div>
    </div>
    <div class="stat-card navy">
        <div class="stat-label">Billing Clients</div>
        <div class="stat-value"><?= (int)$cur['billing_clients'] ?></div>
        <div class="stat-change">Active this month</div>
    </div>
</div>

<!-- Chart + Table -->
<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <span class="card-title">Revenue — Last 12 Months</span>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height:300px;">
                <canvas id="revenueBarChart"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">Revenue by Type</span>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height:300px;">
                <canvas id="revTypePie"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Client billing table -->
<div class="card mt-3">
    <div class="card-header">
        <span class="card-title">Billing — <?= date('F Y') ?></span>
    </div>
    <div class="table-wrapper" style="border:none;border-radius:0 0 12px 12px;">
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Invoiced</th>
                    <th>Paid</th>
                    <th>Zoho Invoice</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($client_revenue)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:3rem;">No billing records for this month.</td></tr>
                <?php else: ?>
                <?php foreach ($client_revenue as $r): ?>
                <tr>
                    <td class="fw-600"><?= htmlspecialchars($r['name']) ?></td>
                    <td><span class="badge badge-prospect"><?= ucfirst($r['type']) ?></span></td>
                    <td class="fw-600">$<?= number_format((float)$r['amount']) ?></td>
                    <td><?= $r['invoiced'] ? '<span class="text-success fw-600">Yes</span>' : '<span class="text-muted">No</span>' ?></td>
                    <td><?= $r['paid'] ? '<span class="text-success fw-600">Paid</span>' : '<span class="text-red">Pending</span>' ?></td>
                    <td class="text-muted fs-sm"><?= htmlspecialchars($r['zoho_invoice_id'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
window.SF_CHARTS = window.SF_CHARTS || {};
window.SF_CHARTS.revenueBar = {
    labels: <?= json_encode($chart_labels) ?>,
    data:   <?= json_encode(array_map('floatval', $chart_data)) ?>,
    paid:   <?= json_encode(array_map('floatval', $chart_paid)) ?>
};
window.SF_CHARTS.revType = {
    labels: ['Retainer','Project','Ad Hoc'],
    data: [
        <?= (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM revenue_records WHERE type='retainer' AND month=DATE_FORMAT(CURDATE(),'%Y-%m-01')")->fetchColumn() ?>,
        <?= (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM revenue_records WHERE type='project' AND month=DATE_FORMAT(CURDATE(),'%Y-%m-01')")->fetchColumn() ?>,
        <?= (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM revenue_records WHERE type='adhoc' AND month=DATE_FORMAT(CURDATE(),'%Y-%m-01')")->fetchColumn() ?>
    ]
};
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
