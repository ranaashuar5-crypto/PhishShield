<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_guest();

$errors = [];
$email = '';

if (is_post()) {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Enter a valid email address and password.';
    } else {
        try {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $errors[] = 'The email address or password is incorrect.';
                log_activity($user['id'] ?? null, 'login_failed', $email);
            } elseif ($user['status'] !== 'active') {
                $errors[] = 'This account is inactive. Contact an administrator.';
                log_activity((int) $user['id'], 'login_blocked', 'Inactive account');
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([(int) $user['id']]);
                log_activity((int) $user['id'], 'login_success', 'User signed in');
                redirect('dashboard.php');
            }
        } catch (Throwable) {
            $errors[] = 'The application is not configured yet. Run setup.php first.';
        }
    }
}

$pageTitle = 'Sign In';
$showSidebar = false;
require __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <section class="auth-panel">
        <div class="auth-card">
            <a class="auth-brand" href="index.php">
                <img src="assets/images/logo.svg" alt="PhishShield logo">
                <div><h1>PhishShield</h1><p>Secure access to your learning workspace</p></div>
            </a>
            <?php foreach ($errors as $error): ?><div class="alert alert-error"><span><?= e($error) ?></span></div><?php endforeach; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="form-group"><label class="required" for="email">Email address</label><input id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required></div>
                <div class="form-group"><label class="required" for="password">Password</label><div class="password-wrap"><input id="password" type="password" name="password" autocomplete="current-password" required><button type="button" class="btn btn-secondary" data-password-toggle="password">Show</button></div></div>
                <button class="btn btn-primary" type="submit">Sign In</button>
            </form>
            <p>New to PhishShield? <a href="register.php">Create an account</a>.</p>
            <p class="help-text"><a href="setup.php">Run initial setup</a></p>
        </div>
    </section>
    <section class="auth-side">
        <h2>Turn suspicious messages into safer decisions.</h2>
        <p>Review the risk, understand each warning sign and practise the right response.</p>
        <div class="auth-feature"><span>1</span><div><strong>Analyse</strong><br>Submit email text or a URL without permanently storing the full content.</div></div>
        <div class="auth-feature"><span>2</span><div><strong>Understand</strong><br>See highlighted risk signals and readable explanations.</div></div>
        <div class="auth-feature"><span>3</span><div><strong>Improve</strong><br>Complete short training modules and track progress.</div></div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
