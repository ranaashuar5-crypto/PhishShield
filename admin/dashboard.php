<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$stats = [
    'users' => (int) db()->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
    'analyses' => (int) db()->query('SELECT COUNT(*) FROM analyses')->fetchColumn(),
    'high' => (int) db()->query('SELECT COUNT(*) FROM analyses WHERE risk_score >= 70')->fetchColumn(),
    'attempts' => (int) db()->query('SELECT COUNT(*) FROM training_attempts')->fetchColumn(),
];
$recentUsers = db()->query('SELECT id, name, email, status, created_at FROM users ORDER BY created_at DESC LIMIT 5')->fetchAll();
$recentAnalyses = db()->query('SELECT a.*, u.name FROM analyses a JOIN users u ON u.id=a.user_id ORDER BY a.created_at DESC LIMIT 6')->fetchAll();

$pageTitle = 'Admin Dashboard';
$basePrefix = '../';
require __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-4">
    <section class="card stat-card"><span class="stat-label">Learners</span><strong class="stat-value"><?= $stats['users'] ?></strong><span class="stat-note">Registered user accounts</span></section>
    <section class="card stat-card"><span class="stat-label">Analyses</span><strong class="stat-value"><?= $stats['analyses'] ?></strong><span class="stat-note">Email and URL records</span></section>
    <section class="card stat-card"><span class="stat-label">High-risk results</span><strong class="stat-value"><?= $stats['high'] ?></strong><span class="stat-note">Risk score at least 70%</span></section>
    <section class="card stat-card"><span class="stat-label">Quiz attempts</span><strong class="stat-value"><?= $stats['attempts'] ?></strong><span class="stat-note">Training engagement</span></section>
</div>
<div class="grid grid-2" style="margin-top:20px">
    <section class="card"><div class="card-header"><h2>Recent Users</h2><a class="btn btn-outline btn-sm" href="users.php">Manage</a></div><div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Joined</th></tr></thead><tbody><?php foreach ($recentUsers as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= e($row['email']) ?></td><td><span class="badge <?= $row['status']==='active'?'badge-low':'badge-high' ?>"><?= e(ucfirst($row['status'])) ?></span></td><td><?= e(format_date($row['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <section class="card"><div class="card-header"><h2>Recent Analyses</h2><a class="btn btn-outline btn-sm" href="analyses.php">View All</a></div><div class="table-wrap"><table><thead><tr><th>User</th><th>Type</th><th>Risk</th><th>Date</th></tr></thead><tbody><?php foreach ($recentAnalyses as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= e(ucfirst($row['analysis_type'])) ?></td><td><span class="badge badge-<?= e(risk_level((float)$row['risk_score'])) ?>"><?= e((string)$row['risk_score']) ?>%</span></td><td><?= e(format_date($row['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
</div>
<section class="card"><div class="card-header"><h2>Administration Shortcuts</h2></div><div class="actions"><a class="btn btn-primary" href="users.php">Manage Users</a><a class="btn btn-outline" href="analyses.php">Review Analyses</a><a class="btn btn-success" href="modules.php">Manage Training Content</a></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
