<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = (int) current_user()['id'];
$stmt = db()->prepare(
    'SELECT m.*, COALESCE(p.best_score, 0) AS best_score, COALESCE(p.attempts, 0) AS attempts,
            COALESCE(p.completed, 0) AS completed,
            (SELECT COUNT(*) FROM quiz_questions q WHERE q.module_id = m.id) AS question_count
     FROM training_modules m
     LEFT JOIN user_progress p ON p.module_id = m.id AND p.user_id = ?
     WHERE m.is_active = 1
     ORDER BY FIELD(m.difficulty, "Beginner", "Intermediate", "Advanced"), m.id'
);
$stmt->execute([$userId]);
$modules = $stmt->fetchAll();

$pageTitle = 'Training Centre';
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <div class="card-header"><div><h2>Cybersecurity Training Modules</h2><p class="help-text">Read each lesson, complete the quiz and achieve at least 70% to mark the module complete.</p></div></div>
    <?php if ($modules): ?>
        <div class="grid grid-3">
            <?php foreach ($modules as $module): ?>
                <article class="card module-card">
                    <div class="module-meta">
                        <span class="badge badge-neutral"><?= e($module['difficulty']) ?></span>
                        <span class="badge badge-neutral"><?= (int) $module['estimated_minutes'] ?> min</span>
                        <span class="badge <?= $module['completed'] ? 'badge-low' : 'badge-neutral' ?>"><?= $module['completed'] ? 'Completed' : 'Not completed' ?></span>
                    </div>
                    <h3><?= e($module['title']) ?></h3>
                    <p><?= e($module['description']) ?></p>
                    <div class="progress-bar" title="Best score"><span style="width:<?= min(100, (float) $module['best_score']) ?>%"></span></div>
                    <p class="help-text">Best score: <?= e((string) $module['best_score']) ?>% · Attempts: <?= (int) $module['attempts'] ?> · Questions: <?= (int) $module['question_count'] ?></p>
                    <div class="module-actions"><a class="btn btn-primary" href="quiz.php?module_id=<?= (int) $module['id'] ?>"><?= $module['attempts'] ? 'Review and Retake' : 'Start Module' ?></a></div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">No training modules are currently active.</div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
