<?php
$page_title = 'Users';
$active_nav = 'users';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(ROLE_ADMIN);
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();

// Handle invite / add user (POST)
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $role_id  = (int)($_POST['role_id'] ?? 3);
    $dept_id  = (int)($_POST['department_id'] ?? 0) ?: null;
    $tmp_pass = bin2hex(random_bytes(8));

    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO users (name, email, password_hash, role_id, department_id)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $email, password_hash($tmp_pass, PASSWORD_BCRYPT), $role_id, $dept_id]);
            log_audit($db, 'user_created', 'users', (int)$db->lastInsertId(), "Created user: {$email}");
            $success = "User {$name} created. Temporary password: <code>{$tmp_pass}</code> (share securely)";
        } catch (PDOException $e) {
            $error = str_contains($e->getMessage(), 'Duplicate') ? 'Email already exists.' : 'Failed to create user.';
        }
    } else {
        $error = 'Name and valid email are required.';
    }
}

$users = $db->query("
    SELECT u.*, r.name AS role_name, d.name AS dept_name
    FROM users u
    JOIN roles r ON r.id = u.role_id
    LEFT JOIN departments d ON d.id = u.department_id
    ORDER BY u.role_id ASC, u.name ASC
")->fetchAll();

$departments = $db->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
?>

<div class="dashboard-grid">
    <!-- Users table -->
    <div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>Last Login</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-center gap-2">
                                <div class="user-avatar" style="width:30px;height:30px;font-size:.7rem;">
                                    <?= strtoupper(substr($u['name'], 0, 2)) ?>
                                </div>
                                <span class="fw-600"><?= htmlspecialchars($u['name']) ?></span>
                            </div>
                        </td>
                        <td class="text-muted"><?= htmlspecialchars($u['email']) ?></td>
                        <td><span class="badge badge-<?= strtolower($u['role_name']) ?>"><?= $u['role_name'] ?></span></td>
                        <td class="text-muted"><?= htmlspecialchars($u['dept_name'] ?? '—') ?></td>
                        <td class="fs-sm text-muted"><?= $u['last_login'] ? date('d M Y g:ia', strtotime($u['last_login'])) : 'Never' ?></td>
                        <td>
                            <span class="badge <?= $u['is_active'] ? 'badge-active' : 'badge-churned' ?>">
                                <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add user form -->
    <div>
        <div class="card">
            <div class="card-header"><span class="card-title">Add User</span></div>
            <div class="card-body">
                <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
                <?php if ($error):   ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" required placeholder="Jane Smith">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" required placeholder="jane@saltandfuessel.com.au">
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role_id">
                            <option value="3">Staff</option>
                            <option value="2">Manager</option>
                            <option value="1">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select name="department_id">
                            <option value="">— Select department —</option>
                            <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Create User</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
