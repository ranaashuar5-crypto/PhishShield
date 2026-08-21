<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$userId = (int) $user['id'];

$stats = ['total' => 0, 'high' => 0, 'average' => 0, 'completed' => 0];
$recent = [];
$recommended = null;

try {
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN risk_score >= 70 THEN 1 ELSE 0 END) AS high_count,
                COALESCE(AVG(risk_score), 0) AS average_score
         FROM analyses WHERE user_id = ?"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch() ?: [];
    $stats['total'] = (int) ($row['total'] ?? 0);
    $stats['high'] = (int) ($row['high_count'] ?? 0);
    $stats['average'] = round((float) ($row['average_score'] ?? 0), 1);

    $stmt = db()->prepare('SELECT COUNT(*) FROM user_progress WHERE user_id = ? AND completed = 1');
    $stmt->execute([$userId]);
    $stats['completed'] = (int) $stmt->fetchColumn();

    $stmt = db()->prepare('SELECT * FROM analyses WHERE user_id = ? ORDER BY created_at DESC LIMIT 6');
    $stmt->execute([$userId]);
    $recent = $stmt->fetchAll();

    $stmt = db()->prepare(
        'SELECT m.*, COALESCE(p.best_score, 0) AS best_score, COALESCE(p.completed, 0) AS completed
         FROM training_modules m
         LEFT JOIN user_progress p ON p.module_id = m.id AND p.user_id = ?
         WHERE m.is_active = 1
         ORDER BY p.completed ASC, m.difficulty ASC, m.id ASC LIMIT 1'
    );
    $stmt->execute([$userId]);
    $recommended = $stmt->fetch();
} catch (Throwable $e) {
    set_flash('error', 'Database tables are unavailable. Run setup.php first.');
}

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="grid grid-4">
    <section class="card stat-card"><span class="stat-label">Total analyses</span><strong class="stat-value"><?= $stats['total'] ?></strong><span class="stat-note">Email and URL checks</span></section>
    <section class="card stat-card"><span class="stat-label">High-risk findings</span><strong class="stat-value"><?= $stats['high'] ?></strong><span class="stat-note">Scores of 70 or above</span></section>
    <section class="card stat-card"><span class="stat-label">Average risk score</span><strong class="stat-value"><?= e((string) $stats['average']) ?>%</strong><span class="stat-note">Across your saved checks</span></section>
    <section class="card stat-card"><span class="stat-label">Modules completed</span><strong class="stat-value"><?= $stats['completed'] ?></strong><span class="stat-note">Quiz score of at least 70%</span></section>
</div>

<div class="grid grid-2" style="margin-top:20px">
    <section class="card">
        <div class="card-header"><h2>Quick Analysis</h2></div>
        <p>Choose the content you need to review. The full submission is processed for analysis but is not stored in your history.</p>
        <div class="grid grid-2">
            <div class="info-panel">
                <h3>Suspicious email</h3>
                <p>Check the sender, subject, wording and embedded links.</p>
                <a class="btn btn-primary" href="analyze_email.php">Analyse Email</a>
            </div>
            <div class="info-panel">
                <h3>Suspicious URL</h3>
                <p>Review domain structure, risky terms and address patterns.</p>
                <a class="btn btn-success" href="analyze_url.php">Analyse URL</a>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-header"><h2>Recommended Training</h2></div>
        <?php if ($recommended): ?>
            <span class="badge badge-neutral"><?= e($recommended['difficulty']) ?></span>
            <h3 style="margin-top:12px"><?= e($recommended['title']) ?></h3>
            <p><?= e($recommended['description']) ?></p>
            <p class="help-text"><?= (int) $recommended['estimated_minutes'] ?> minutes · Best score <?= e((string) $recommended['best_score']) ?>%</p>
            <a class="btn btn-primary" href="quiz.php?module_id=<?= (int) $recommended['id'] ?>">Open Module</a>
        <?php else: ?>
            <div class="empty-state">No active training module is available.</div>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <div class="card-header"><h2>Recent Analyses</h2><a class="btn btn-outline btn-sm" href="history.php">View All</a></div>
    <?php if ($recent): ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Type</th><th>Preview</th><th>Risk</th><th>Engine</th><th>Date</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recent as $item): ?>
                    <tr>
                        <td><?= e(ucfirst($item['analysis_type'])) ?></td>
                        <td><?= e($item['input_preview']) ?></td>
                        <td><span class="badge badge-<?= e(risk_level((float) $item['risk_score'])) ?>"><?= e((string) $item['risk_score']) ?>%</span></td>
                        <td><?= e($item['engine']) ?></td>
                        <td><?= e(format_date($item['created_at'])) ?></td>
                        <td><a class="btn btn-outline btn-sm" href="result.php?id=<?= (int) $item['id'] ?>">Details</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">No analyses yet. Start by checking an email or URL.</div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
