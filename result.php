<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'Analysis record not found.');
    redirect('history.php');
}

$user = current_user();
$sql = 'SELECT a.*, u.name AS user_name FROM analyses a JOIN users u ON u.id = a.user_id WHERE a.id = ?';
$params = [(int) $id];
if ($user['role'] !== 'admin') {
    $sql .= ' AND a.user_id = ?';
    $params[] = (int) $user['id'];
}
$stmt = db()->prepare($sql . ' LIMIT 1');
$stmt->execute($params);
$analysis = $stmt->fetch();

if (!$analysis) {
    http_response_code(404);
    exit('Analysis record not found.');
}

$elements = safe_json_decode($analysis['suspicious_elements']);
$recommendations = safe_json_decode($analysis['recommendations']);
$score = (float) $analysis['risk_score'];

$pageTitle = 'Analysis Result';
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <div class="card-header">
        <div><h2><?= e(ucfirst($analysis['analysis_type'])) ?> Risk Assessment</h2><p class="help-text">Created <?= e(format_date($analysis['created_at'])) ?> · Engine: <?= e($analysis['engine']) ?></p></div>
        <div class="actions"><a class="btn btn-outline" href="history.php">Back to History</a><a class="btn btn-primary" href="<?= $analysis['analysis_type'] === 'email' ? 'analyze_email.php' : 'analyze_url.php' ?>">New Analysis</a></div>
    </div>
    <div class="risk-summary">
        <div class="risk-meter" data-risk-score="<?= e((string) $score) ?>">
            <div class="risk-meter-value"><strong><?= e((string) $score) ?>%</strong><span><?= e(risk_label($score)) ?></span></div>
        </div>
        <div>
            <span class="badge badge-<?= e(risk_level($score)) ?>"><?= e($analysis['classification']) ?></span>
            <h3 style="margin-top:12px">Why this result was produced</h3>
            <p><?= e($analysis['explanation']) ?></p>
            <div class="callout"><strong>Analysed preview:</strong> <?= e($analysis['input_preview']) ?></div>
        </div>
    </div>
</section>

<div class="grid grid-2" style="margin-top:20px">
    <section class="card">
        <h2>Suspicious Elements</h2>
        <?php if ($elements): ?>
            <ul class="result-list"><?php foreach ($elements as $element): ?><li><?= e((string) $element) ?></li><?php endforeach; ?></ul>
        <?php else: ?><p>No specific elements were returned.</p><?php endif; ?>
    </section>
    <section class="card">
        <h2>Recommended Actions</h2>
        <?php if ($recommendations): ?>
            <ul class="result-list"><?php foreach ($recommendations as $recommendation): ?><li><?= e((string) $recommendation) ?></li><?php endforeach; ?></ul>
        <?php else: ?><p>Verify the request independently before taking action.</p><?php endif; ?>
    </section>
</div>

<section class="card">
    <h2>What to do next</h2>
    <?php if ($score >= 70): ?>
        <p>This item has a high risk score. Do not interact with it. Report it through the relevant official channel and verify the request separately.</p>
        <a class="btn btn-primary" href="training.php">Open Phishing Training</a>
    <?php elseif ($score >= 35): ?>
        <p>The item contains suspicious characteristics. Pause and confirm the sender, domain or request through a trusted channel.</p>
        <a class="btn btn-primary" href="training.php">Practise Verification Skills</a>
    <?php else: ?>
        <p>Few warning signals were detected, but automated analysis can miss well-designed attacks. Continue checking the context and requested action.</p>
        <a class="btn btn-outline" href="training.php">Review Safe Checking</a>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
