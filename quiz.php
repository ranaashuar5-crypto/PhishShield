<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$moduleId = filter_input(INPUT_GET, 'module_id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'module_id', FILTER_VALIDATE_INT);
if (!$moduleId) {
    set_flash('error', 'Training module not found.');
    redirect('training.php');
}

$stmt = db()->prepare('SELECT * FROM training_modules WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([(int) $moduleId]);
$module = $stmt->fetch();
if (!$module) {
    http_response_code(404);
    exit('Training module not found.');
}

$stmt = db()->prepare('SELECT * FROM quiz_questions WHERE module_id = ? ORDER BY sort_order, id');
$stmt->execute([(int) $moduleId]);
$questions = $stmt->fetchAll();
$result = null;

if (is_post()) {
    verify_csrf();
    if (!$questions) {
        set_flash('error', 'This module has no quiz questions.');
        redirect('training.php');
    }

    $answers = $_POST['answers'] ?? [];
    $score = 0;
    $review = [];
    foreach ($questions as $question) {
        $selected = strtoupper((string) ($answers[$question['id']] ?? ''));
        $correct = strtoupper($question['correct_option']);
        $isCorrect = $selected === $correct;
        if ($isCorrect) {
            $score++;
        }
        $review[] = [
            'question' => $question['question'],
            'selected' => $selected ?: 'No answer',
            'correct' => $correct,
            'is_correct' => $isCorrect,
            'explanation' => $question['explanation'],
        ];
    }

    $total = count($questions);
    $percentage = round(($score / $total) * 100, 1);
    $userId = (int) current_user()['id'];

    db()->beginTransaction();
    try {
        $stmt = db()->prepare('INSERT INTO training_attempts (user_id, module_id, score, total_questions, percentage, answers, completed_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$userId, (int) $moduleId, $score, $total, $percentage, json_encode($answers)]);
        $stmt = db()->prepare(
            'INSERT INTO user_progress (user_id, module_id, best_score, attempts, completed, last_attempt_at)
             VALUES (?, ?, ?, 1, ?, NOW())
             ON DUPLICATE KEY UPDATE best_score = GREATEST(best_score, VALUES(best_score)), attempts = attempts + 1,
                                     completed = GREATEST(completed, VALUES(completed)), last_attempt_at = NOW()'
        );
        $stmt->execute([$userId, (int) $moduleId, $percentage, $percentage >= 70 ? 1 : 0]);
        db()->commit();
        log_activity($userId, 'training_completed', $module['title'] . ' - ' . $percentage . '%');
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }

    $result = ['score' => $score, 'total' => $total, 'percentage' => $percentage, 'review' => $review];
}

$pageTitle = $module['title'];
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <div class="card-header"><div><span class="badge badge-neutral"><?= e($module['difficulty']) ?></span><h2 style="margin-top:10px"><?= e($module['title']) ?></h2><p><?= e($module['description']) ?></p></div><a class="btn btn-outline" href="training.php">All Modules</a></div>
    <div class="callout"><strong>Estimated time:</strong> <?= (int) $module['estimated_minutes'] ?> minutes</div>
    <div style="margin-top:20px"><?= $module['content'] ?></div>
</section>

<?php if ($result): ?>
    <section class="card">
        <h2>Quiz Result</h2>
        <p><span class="badge <?= $result['percentage'] >= 70 ? 'badge-low' : 'badge-medium' ?>"><?= e((string) $result['percentage']) ?>%</span></p>
        <p>You answered <?= (int) $result['score'] ?> of <?= (int) $result['total'] ?> questions correctly. <?= $result['percentage'] >= 70 ? 'This module is marked complete.' : 'Review the explanations and try again to reach 70%.' ?></p>
        <?php foreach ($result['review'] as $index => $item): ?>
            <div class="question-block">
                <strong><?= $index + 1 ?>. <?= e($item['question']) ?></strong>
                <p>Your answer: <?= e($item['selected']) ?> · Correct answer: <?= e($item['correct']) ?></p>
                <p><span class="badge <?= $item['is_correct'] ? 'badge-low' : 'badge-high' ?>"><?= $item['is_correct'] ? 'Correct' : 'Incorrect' ?></span></p>
                <p><?= e($item['explanation']) ?></p>
            </div>
        <?php endforeach; ?>
        <div class="actions"><a class="btn btn-primary" href="quiz.php?module_id=<?= (int) $moduleId ?>">Retake Quiz</a><a class="btn btn-outline" href="progress.php">View Progress</a></div>
    </section>
<?php elseif ($questions): ?>
    <section class="card">
        <h2>Knowledge Check</h2>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="module_id" value="<?= (int) $moduleId ?>">
            <?php foreach ($questions as $index => $question): ?>
                <fieldset class="question-block">
                    <legend><strong><?= $index + 1 ?>. <?= e($question['question']) ?></strong></legend>
                    <?php foreach (['A', 'B', 'C', 'D'] as $option): $field = 'option_' . strtolower($option); ?>
                        <label class="option"><input type="radio" name="answers[<?= (int) $question['id'] ?>]" value="<?= $option ?>" required><span><strong><?= $option ?>.</strong> <?= e($question[$field]) ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <button class="btn btn-primary" type="submit">Submit Quiz</button>
        </form>
    </section>
<?php else: ?>
    <section class="card"><div class="empty-state">This lesson does not yet contain quiz questions.</div></section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
