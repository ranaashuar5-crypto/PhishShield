<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/api_client.php';
require_login();

$errors = [];
$url = trim((string) ($_POST['url'] ?? ''));

if (is_post()) {
    verify_csrf();

    if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $url)) {
        $errors[] = 'Enter a complete URL beginning with http:// or https://.';
    }
    if (mb_strlen($url) > 2048) {
        $errors[] = 'The URL is too long.';
    }

    if (!$errors) {
        try {
            $result = analyse_url_payload($url);
            $analysisId = save_analysis((int) current_user()['id'], 'url', $url, $result);
            log_activity((int) current_user()['id'], 'url_analysis', 'Analysis #' . $analysisId);
            redirect('result.php?id=' . $analysisId);
        } catch (Throwable) {
            $errors[] = 'The analysis could not be saved. Please check the database connection.';
        }
    }
}

$pageTitle = 'Check Suspicious URL';
require __DIR__ . '/includes/header.php';
?>
<div class="analysis-layout">
    <section class="card">
        <div class="card-header">
            <h2>URL Analysis</h2>
            <select aria-label="Choose analysis type" data-analysis-switcher>
                <option value="analyze_email.php">Email content</option>
                <option value="analyze_url.php" selected>Website URL</option>
            </select>
        </div>
        <?php foreach ($errors as $error): ?><div class="alert alert-error"><span><?= e($error) ?></span></div><?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="form-group"><label class="required" for="url">Website address</label><input id="url" type="url" name="url" value="<?= e($url) ?>" maxlength="2048" placeholder="https://example.com/login" required><p class="help-text">Do not open the suspicious link. Copy its address and paste it here.</p></div>
            <button class="btn btn-primary" type="submit">Analyse URL</button>
        </form>
    </section>
    <aside class="info-panel">
        <h3>URL risk signals</h3>
        <ul class="check-list">
            <li>IP-address hosts and unusual URL length</li>
            <li>Misleading separators, subdomains and encoded text</li>
            <li>Login, verification and account-pressure terms</li>
            <li>Look-alike, shortened and suspicious-domain patterns</li>
        </ul>
        <p>HTTPS encrypts a connection but does not prove that the operator is trustworthy.</p>
        <p>For important accounts, open a trusted bookmark or type the official address manually.</p>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
