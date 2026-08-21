<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/api_client.php';
require_login();

$errors = [];
$sender = trim((string) ($_POST['sender'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$body = trim((string) ($_POST['body'] ?? ''));

if (is_post()) {
    verify_csrf();

    if ($sender !== '' && mb_strlen($sender) > 190) {
        $errors[] = 'The sender address is too long.';
    }
    if (mb_strlen($subject) > 300) {
        $errors[] = 'The subject is too long.';
    }
    if (mb_strlen($body) < 15) {
        $errors[] = 'Paste enough email content for a meaningful analysis.';
    }
    if (mb_strlen($body) > 20000) {
        $errors[] = 'The email content must be 20,000 characters or fewer.';
    }

    if (!$errors) {
        try {
            $result = analyse_email_payload($sender, $subject, $body);
            $raw = "Sender: {$sender}\nSubject: {$subject}\n{$body}";
            $analysisId = save_analysis((int) current_user()['id'], 'email', $raw, $result);
            log_activity((int) current_user()['id'], 'email_analysis', 'Analysis #' . $analysisId);
            redirect('result.php?id=' . $analysisId);
        } catch (Throwable $e) {
            $errors[] = 'The analysis could not be saved. Please check the database connection.';
        }
    }
}

$pageTitle = 'Check Suspicious Email';
require __DIR__ . '/includes/header.php';
?>
<div class="analysis-layout">
    <section class="card">
        <div class="card-header">
            <h2>Email Analysis</h2>
            <select aria-label="Choose analysis type" data-analysis-switcher>
                <option value="analyze_email.php" selected>Email content</option>
                <option value="analyze_url.php">Website URL</option>
            </select>
        </div>
        <?php foreach ($errors as $error): ?><div class="alert alert-error"><span><?= e($error) ?></span></div><?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="form-row">
                <div class="form-group"><label for="sender">Sender email</label><input id="sender" type="text" name="sender" value="<?= e($sender) ?>" maxlength="190" placeholder="support@example.com"></div>
                <div class="form-group"><label for="subject">Subject</label><input id="subject" type="text" name="subject" value="<?= e($subject) ?>" maxlength="300" placeholder="Urgent account verification"></div>
            </div>
            <div class="form-group"><label class="required" for="body">Email content</label><textarea id="body" name="body" maxlength="20000" placeholder="Paste the suspicious email text here..." required><?= e($body) ?></textarea><p class="help-text">Remove information you do not want processed. The complete text is not stored in the analysis history.</p></div>
            <button class="btn btn-primary" type="submit">Analyse Email</button>
        </form>
    </section>
    <aside class="info-panel">
        <h3>What PhishShield checks</h3>
        <ul class="check-list">
            <li>Urgency, threats and credential requests</li>
            <li>Suspicious phrases and social-engineering pressure</li>
            <li>Embedded links and free-provider impersonation</li>
            <li>Risk score, warning evidence and safe actions</li>
        </ul>
        <p><strong>Privacy:</strong> only a short preview and irreversible content hash are saved. Full submitted text is not retained by PHP.</p>
        <p><strong>Limit:</strong> legitimate messages can look suspicious, and polished phishing can avoid obvious signals. Verify high-impact requests independently.</p>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
