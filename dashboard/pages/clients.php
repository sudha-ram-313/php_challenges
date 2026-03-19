<?php
$page_title = 'Clients';
$active_nav = 'clients';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$db   = Database::getInstance();

// Role-scoped query
$extra_join  = '';
$extra_where = 'WHERE 1=1';
$params = [];

if ($user['role_id'] === ROLE_MANAGER) {
    $extra_where .= ' AND c.assigned_manager_id = ?';
    $params[] = $user['id'];
} elseif ($user['role_id'] === ROLE_STAFF) {
    $extra_join   = 'JOIN client_staff cs ON cs.client_id = c.id AND cs.user_id = ?';
    $params[]     = $user['id'];
}

// Filter by status
$status_filter = $_GET['status'] ?? '';
if ($status_filter) {
    $extra_where .= ' AND c.status = ?';
    $params[] = $status_filter;
}

$stmt = $db->prepare("
    SELECT c.*, u.name AS manager_name
    FROM clients c
    {$extra_join}
    LEFT JOIN users u ON u.id = c.assigned_manager_id
    {$extra_where}
    ORDER BY c.name ASC
");
$stmt->execute($params);
$clients = $stmt->fetchAll();

// Summary counts
$counts_stmt = $db->prepare("SELECT status, COUNT(*) AS cnt FROM clients GROUP BY status");
$counts_stmt->execute();
$counts = array_column($counts_stmt->fetchAll(), 'cnt', 'status');
?>

<!-- Filters -->
<div class="d-flex align-center gap-2 mb-2" style="flex-wrap:wrap">
    <?php
    $statuses = ['' => 'All', 'active' => 'Active', 'at_risk' => 'At Risk', 'churned' => 'Churned', 'prospect' => 'Prospect'];
    foreach ($statuses as $val => $label):
        $active_f = $status_filter === $val ? 'btn-navy' : 'btn-outline';
    ?>
    <a href="?status=<?= urlencode($val) ?>" class="btn btn-sm <?= $active_f ?>">
        <?= $label ?>
        <?php if ($val && isset($counts[$val])): ?><span style="opacity:.7">(<?= $counts[$val] ?>)</span><?php endif; ?>
    </a>
    <?php endforeach; ?>

    <?php if (is_manager()): ?>
    <a href="/dashboard/pages/clients.php?action=add" class="btn btn-primary btn-sm" style="margin-left:auto">+ Add Client</a>
    <?php endif; ?>
</div>

<!-- Clients Table -->
<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Client Name</th>
                <th>Industry</th>
                <th>Manager</th>
                <th>Contract Value</th>
                <th>Health Score</th>
                <th>Status</th>
                <th>Renewal Date</th>
                <?php if (is_manager()): ?><th></th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($clients)): ?>
            <tr>
                <td colspan="8" style="text-align:center;color:var(--text-muted);padding:3rem;">
                    No clients found.
                    <?php if (is_manager()): ?><a href="?action=add">Add your first client</a>.<?php endif; ?>
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($clients as $c):
                $health = (int)$c['health_score'];
                $health_class = $health >= 70 ? '' : ($health >= 40 ? 'medium' : 'low');
                $renewal = $c['contract_end'] ? date('d M Y', strtotime($c['contract_end'])) : '—';
                $days_left = $c['contract_end'] ? (strtotime($c['contract_end']) - time()) / 86400 : null;
            ?>
            <tr>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($c['name']) ?></div>
                    <?php if ($c['contact_email']): ?>
                    <div class="fs-sm text-muted"><?= htmlspecialchars($c['contact_email']) ?></div>
                    <?php endif; ?>
                </td>
                <td class="text-muted"><?= htmlspecialchars($c['industry'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['manager_name'] ?? '—') ?></td>
                <td class="fw-600">$<?= number_format((float)$c['contract_value']) ?>/mo</td>
                <td>
                    <div class="d-flex align-center gap-2">
                        <div class="health-bar">
                            <div class="health-bar-fill <?= $health_class ?>" style="width:<?= $health ?>%"></div>
                        </div>
                        <span class="fs-sm"><?= $health ?>%</span>
                    </div>
                </td>
                <td><span class="badge badge-<?= $c['status'] ?>"><?= ucfirst(str_replace('_',' ',$c['status'])) ?></span></td>
                <td>
                    <span class="fs-sm <?= ($days_left !== null && $days_left < 30) ? 'text-red fw-600' : 'text-muted' ?>">
                        <?= $renewal ?>
                        <?php if ($days_left !== null && $days_left < 30 && $days_left > 0): ?>
                            <br><span style="font-size:.7rem"><?= round($days_left) ?> days left</span>
                        <?php endif; ?>
                    </span>
                </td>
                <?php if (is_manager()): ?>
                <td>
                    <a href="?action=edit&id=<?= $c['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
