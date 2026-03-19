<?php
$page_title = 'Projects & Tasks';
$active_nav = 'projects';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$db   = Database::getInstance();

// Projects (role-scoped)
$proj_where  = 'WHERE 1=1';
$proj_params = [];

if ($user['role_id'] === ROLE_STAFF) {
    $proj_where   .= ' AND p.owner_id = ?';
    $proj_params[] = $user['id'];
}

$proj_stmt = $db->prepare("
    SELECT p.*, cl.name AS client_name, u.name AS owner_name,
           (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status IN ('open','in_progress')) AS open_tasks,
           (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'overdue') AS overdue_tasks
    FROM projects p
    LEFT JOIN clients cl ON cl.id = p.client_id
    LEFT JOIN users u ON u.id = p.owner_id
    {$proj_where}
    ORDER BY p.status ASC, p.end_date ASC
");
$proj_stmt->execute($proj_params);
$projects = $proj_stmt->fetchAll();

// My tasks (role-scoped)
$task_where  = $user['role_id'] === ROLE_STAFF ? 'WHERE t.assigned_to = ?' : 'WHERE 1=1';
$task_params = $user['role_id'] === ROLE_STAFF ? [$user['id']] : [];

$task_stmt = $db->prepare("
    SELECT t.*, p.name AS project_name, u.name AS assignee, cl.name AS client_name
    FROM tasks t
    JOIN projects p ON p.id = t.project_id
    LEFT JOIN users u ON u.id = t.assigned_to
    LEFT JOIN clients cl ON cl.id = p.client_id
    {$task_where}
    AND t.status IN ('open','in_progress','overdue')
    ORDER BY FIELD(t.priority,'critical','high','medium','low'), t.due_date ASC
    LIMIT 20
");
$task_stmt->execute($task_params);
$tasks = $task_stmt->fetchAll();

$status_colors = ['active' => 'active', 'completed' => 'prospect', 'on_hold' => 'at_risk', 'overdue' => 'churned'];
$priority_colors = ['critical' => 'churned', 'high' => 'at_risk', 'medium' => 'prospect', 'low' => 'staff'];
?>

<div class="dashboard-grid">

    <!-- Projects -->
    <div>
        <div class="card">
            <div class="card-header">
                <span class="card-title">Projects</span>
                <span class="text-muted fs-sm"><?= count($projects) ?> total</span>
            </div>
            <?php if (empty($projects)): ?>
            <div class="card-body" style="text-align:center;color:var(--text-muted);">
                No projects yet. Connect <a href="/dashboard/pages/integrations.php">Zoho Projects</a> to sync.
            </div>
            <?php else: ?>
            <div style="padding:0.5rem 0;">
                <?php foreach ($projects as $p): ?>
                <div style="padding:1rem 1.5rem;border-bottom:1px solid var(--grey-100);">
                    <div class="d-flex align-center" style="justify-content:space-between;margin-bottom:.4rem">
                        <div>
                            <span class="fw-600"><?= htmlspecialchars($p['name']) ?></span>
                            <?php if ($p['client_name']): ?>
                            <span class="fs-sm text-muted"> &mdash; <?= htmlspecialchars($p['client_name']) ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="badge badge-<?= $status_colors[$p['status']] ?? 'staff' ?>"><?= ucfirst(str_replace('_',' ',$p['status'])) ?></span>
                    </div>
                    <!-- Progress bar -->
                    <div style="background:var(--grey-200);border-radius:999px;height:6px;margin-bottom:.5rem;">
                        <div style="width:<?= (int)$p['completion_percent'] ?>%;height:100%;border-radius:999px;background:var(--red);"></div>
                    </div>
                    <div class="d-flex align-center gap-3 fs-sm text-muted">
                        <span><?= (int)$p['completion_percent'] ?>% complete</span>
                        <?php if ($p['open_tasks']): ?><span class="text-navy fw-600"><?= $p['open_tasks'] ?> open tasks</span><?php endif; ?>
                        <?php if ($p['overdue_tasks']): ?><span class="text-red fw-600"><?= $p['overdue_tasks'] ?> overdue</span><?php endif; ?>
                        <?php if ($p['end_date']): ?><span>Due <?= date('d M', strtotime($p['end_date'])) ?></span><?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tasks -->
    <div>
        <div class="card">
            <div class="card-header">
                <span class="card-title"><?= $user['role_id'] === ROLE_STAFF ? 'My Tasks' : 'Open Tasks' ?></span>
                <span class="text-muted fs-sm"><?= count($tasks) ?> tasks</span>
            </div>
            <?php if (empty($tasks)): ?>
            <div class="card-body" style="text-align:center;color:var(--text-muted);">All clear — no open tasks.</div>
            <?php else: ?>
            <div style="padding:.5rem 0;">
                <?php foreach ($tasks as $t):
                    $overdue = $t['due_date'] && strtotime($t['due_date']) < time() && $t['status'] !== 'completed';
                ?>
                <div style="padding:.85rem 1.5rem;border-bottom:1px solid var(--grey-100);">
                    <div class="d-flex align-center" style="justify-content:space-between;">
                        <div style="flex:1;min-width:0;">
                            <div class="fw-600" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($t['name']) ?></div>
                            <div class="fs-sm text-muted"><?= htmlspecialchars($t['project_name']) ?><?= $t['client_name'] ? ' · ' . htmlspecialchars($t['client_name']) : '' ?></div>
                        </div>
                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:.3rem;flex-shrink:0;margin-left:.75rem;">
                            <span class="badge badge-<?= $priority_colors[$t['priority']] ?>"><?= ucfirst($t['priority']) ?></span>
                            <?php if ($t['due_date']): ?>
                            <span class="fs-sm <?= $overdue ? 'text-red fw-600' : 'text-muted' ?>">
                                <?= $overdue ? 'Overdue · ' : '' ?><?= date('d M', strtotime($t['due_date'])) ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
