<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_guest();

$errors = [];
$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));

if (is_post()) {
    verify_csrf();
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Enter a name between 2 and 120 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 10 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Use at least 10 characters with uppercase, lowercase and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The passwords do not match.';
    }

    if (!$errors) {
        try {
            $check = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = 'An account already exists for this email address.';
            } else {
                $stmt = db()->prepare("INSERT INTO users (name, email, password, role, status, created_at) VALUES (?, ?, ?, 'user', 'active', NOW())");
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) db()->lastInsertId();
                log_activity($userId, 'account_created', 'Self-registration');
                set_flash('success', 'Your account was created. You can now sign in.');
                redirect('login.php');
            }
        } catch (Throwable) {
            $errors[] = 'The application is not configured yet. Run setup.php first.';
        }
    }
}

$pageTitle = 'Create Account';
$showSidebar = false;
require __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <section class="auth-panel">
        <div class="auth-card">
            <a class="auth-brand" href="index.php">
                <img src="assets/images/logo.svg" alt="PhishShield logo">
                <div><h1>Create account</h1><p>Start analysing and learning safely</p></div>
            </a>
            <?php foreach ($errors as $error): ?><div class="alert alert-error"><span><?= e($error) ?></span></div><?php endforeach; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="form-group"><label class="required" for="name">Full name</label><input id="name" type="text" name="name" value="<?= e($name) ?>" maxlength="120" autocomplete="name" required></div>
                <div class="form-group"><label class="required" for="email">Email address</label><input id="email" type="email" name="email" value="<?= e($email) ?>" maxlength="190" autocomplete="email" required></div>
                <div class="form-group"><label class="required" for="password">Password</label><div class="password-wrap"><input id="password" type="password" name="password" minlength="10" autocomplete="new-password" required><button type="button" class="btn btn-secondary" data-password-toggle="password">Show</button></div><p class="help-text">At least 10 characters with uppercase, lowercase and a number.</p></div>
                <div class="form-group"><label class="required" for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="10" autocomplete="new-password" required></div>
                <button class="btn btn-primary" type="submit">Create Account</button>
            </form>
            <p>Already registered? <a href="login.php">Sign in</a>.</p>
        </div>
    </section>
    <section class="auth-side">
        <h2>Practical phishing awareness, not technical noise.</h2>
        <p>PhishShield combines detection with short learning activities so users understand what to do next.</p>
        <div class="auth-feature"><span>✓</span><div>Clear risk levels and explanations</div></div>
        <div class="auth-feature"><span>✓</span><div>Privacy-conscious analysis history</div></div>
        <div class="auth-feature"><span>✓</span><div>Training progress and quiz scores</div></div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
