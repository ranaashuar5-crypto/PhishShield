<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = (int) current_user()['id'];
$stmt = db()->prepare(
    'SELECT m.id, m.title, m.difficulty, m.estimated_minutes,
            COALESCE(p.best_score, 0) AS best_score, COALESCE(p.attempts, 0) AS attempts,
            COALESCE(p.completed, 0) AS completed, p.last_attempt_at
     FROM training_modules m
     LEFT JOIN user_progress p ON p.module_id = m.id AND p.user_id = ?
     WHERE m.is_active = 1 ORDER BY m.id'
);
$stmt->execute([$userId]);
$progress = $stmt->fetchAll();
$total = count($progress);
$completed = count(array_filter($progress, fn($row) => (int) $row['completed'] === 1));
$average = $total ? round(array_sum(array_map(fn($row) => (float) $row['best_score'], $progress)) / $total, 1) : 0;

$stmt = db()->prepare(
    'SELECT a.*, m.title FROM training_attempts a JOIN training_modules m ON m.id = a.module_id
     WHERE a.user_id = ? ORDER BY a.completed_at DESC LIMIT 10'
);
$stmt->execute([$userId]);
$attempts = $stmt->fetchAll();

$pageTitle = 'My Progress';
require __DIR__ . '/includes/header.php';
?>
<div class="grid grid-3">
    <section class="card stat-card"><span class="stat-label">Modules completed</span><strong class="stat-value"><?= $completed ?>/<?= $total ?></strong><span class="stat-note">A completed module requires 70%</span></section>
    <section class="card stat-card"><span class="stat-label">Average best score</span><strong class="stat-value"><?= e((string) $average) ?>%</strong><span class="stat-note">Across active modules</span></section>
    <section class="card stat-card"><span class="stat-label">Completion rate</span><strong class="stat-value"><?= $total ? round(($completed / $total) * 100) : 0 ?>%</strong><span class="stat-note">Training progress</span></section>
</div>

<section class="card">
    <div class="card-header"><h2>Module Progress</h2><a class="btn btn-primary btn-sm" href="training.php">Continue Training</a></div>
    <div class="table-wrap">
        <table><thead><tr><th>Module</th><th>Difficulty</th><th>Best score</th><th>Attempts</th><th>Status</th><th>Last attempt</th><th></th></tr></thead><tbody>
        <?php foreach ($progress as $item): ?>
            <tr>
                <td><?= e($item['title']) ?></td><td><?= e($item['difficulty']) ?></td><td><?= e((string) $item['best_score']) ?>%</td><td><?= (int) $item['attempts'] ?></td>
                <td><span class="badge <?= $item['completed'] ? 'badge-low' : 'badge-neutral' ?>"><?= $item['completed'] ? 'Completed' : 'In progress' ?></span></td>
                <td><?= e(format_date($item['last_attempt_at'])) ?></td><td><a class="btn btn-outline btn-sm" href="quiz.php?module_id=<?= (int) $item['id'] ?>">Open</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
</section>

<section class="card">
    <h2>Recent Quiz Attempts</h2>
    <?php if ($attempts): ?>
        <div class="table-wrap"><table><thead><tr><th>Module</th><th>Score</th><th>Result</th><th>Date</th></tr></thead><tbody>
        <?php foreach ($attempts as $attempt): ?>
            <tr><td><?= e($attempt['title']) ?></td><td><?= (int) $attempt['score'] ?>/<?= (int) $attempt['total_questions'] ?> (<?= e((string) $attempt['percentage']) ?>%)</td><td><span class="badge <?= (float) $attempt['percentage'] >= 70 ? 'badge-low' : 'badge-medium' ?>"><?= (float) $attempt['percentage'] >= 70 ? 'Pass' : 'Review' ?></span></td><td><?= e(format_date($attempt['completed_at'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php else: ?><div class="empty-state">No quiz attempts yet.</div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
