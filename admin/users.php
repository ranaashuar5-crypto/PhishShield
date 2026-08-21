<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    if ($userId && $userId !== (int) current_user()['id'] && in_array($action, ['activate', 'deactivate'], true)) {
        $status = $action === 'activate' ? 'active' : 'inactive';
        db()->prepare('UPDATE users SET status=? WHERE id=?')->execute([$status, $userId]);
        log_activity((int) current_user()['id'], 'user_status_changed', "User {$userId}: {$status}");
        set_flash('success', 'User status updated.');
    }
    redirect('users.php');
}

$search = trim((string) ($_GET['q'] ?? ''));
$params = [];
$where = '';
if ($search !== '') {
    $where = 'WHERE name LIKE ? OR email LIKE ?';
    $params = ["%{$search}%", "%{$search}%"];
}
$stmt = db()->prepare("SELECT u.*, (SELECT COUNT(*) FROM analyses a WHERE a.user_id=u.id) AS analysis_count, (SELECT COUNT(*) FROM training_attempts t WHERE t.user_id=u.id) AS attempt_count FROM users u {$where} ORDER BY u.created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
$basePrefix = '../';
require __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <div class="card-header"><h2>User Accounts</h2><form method="get" class="actions"><input type="text" name="q" value="<?= e($search) ?>" placeholder="Search name or email"><button class="btn btn-primary btn-sm">Search</button><a class="btn btn-outline btn-sm" href="users.php">Reset</a></form></div>
    <div class="table-wrap"><table><thead><tr><th>User</th><th>Role</th><th>Status</th><th>Analyses</th><th>Quiz Attempts</th><th>Last Login</th><th>Joined</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($users as $row): ?><tr><td><strong><?= e($row['name']) ?></strong><br><span class="help-text"><?= e($row['email']) ?></span></td><td><?= e(ucfirst($row['role'])) ?></td><td><span class="badge <?= $row['status']==='active'?'badge-low':'badge-high' ?>"><?= e(ucfirst($row['status'])) ?></span></td><td><?= (int)$row['analysis_count'] ?></td><td><?= (int)$row['attempt_count'] ?></td><td><?= e(format_date($row['last_login'])) ?></td><td><?= e(format_date($row['created_at'])) ?></td><td>
    <?php if ((int)$row['id'] !== (int)current_user()['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="<?= $row['status']==='active'?'deactivate':'activate' ?>"><button class="btn btn-sm <?= $row['status']==='active'?'btn-danger':'btn-success' ?>" data-confirm="Change this account status?"><?= $row['status']==='active'?'Deactivate':'Activate' ?></button></form><?php else: ?><span class="help-text">Current user</span><?php endif; ?>
    </td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
