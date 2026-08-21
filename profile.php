<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'profile');

    if ($action === 'profile') {
        $name = trim((string) ($_POST['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Enter a name between 2 and 120 characters.';
        } else {
            db()->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$name, (int) $user['id']]);
            log_activity((int) $user['id'], 'profile_updated', 'Name updated');
            set_flash('success', 'Profile updated.');
            redirect('profile.php');
        }
    } elseif ($action === 'password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $stmt = db()->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([(int) $user['id']]);
        $hash = (string) $stmt->fetchColumn();
        if (!password_verify($currentPassword, $hash)) {
            $errors[] = 'The current password is incorrect.';
        }
        if (strlen($newPassword) < 10 || !preg_match('/[A-Z]/', $newPassword) || !preg_match('/[a-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
            $errors[] = 'The new password must contain at least 10 characters, uppercase, lowercase and a number.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'The new passwords do not match.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $user['id']]);
            log_activity((int) $user['id'], 'password_changed', 'User changed password');
            set_flash('success', 'Password changed successfully.');
            redirect('profile.php');
        }
    }
}

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>
<?php foreach ($errors as $error): ?><div class="alert alert-error"><span><?= e($error) ?></span></div><?php endforeach; ?>
<div class="grid grid-2">
    <section class="card">
        <h2>Account Details</h2>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="profile">
            <div class="form-group"><label class="required" for="name">Full name</label><input id="name" type="text" name="name" value="<?= e($user['name']) ?>" maxlength="120" required></div>
            <div class="form-group"><label>Email address</label><input type="email" value="<?= e($user['email']) ?>" disabled><p class="help-text">Email changes require administrator support in this prototype.</p></div>
            <div class="form-row"><div class="form-group"><label>Role</label><input type="text" value="<?= e(ucfirst($user['role'])) ?>" disabled></div><div class="form-group"><label>Member since</label><input type="text" value="<?= e(format_date($user['created_at'])) ?>" disabled></div></div>
            <button class="btn btn-primary" type="submit">Save Profile</button>
        </form>
    </section>

    <section class="card">
        <h2>Change Password</h2>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="password">
            <div class="form-group"><label class="required" for="current_password">Current password</label><input id="current_password" type="password" name="current_password" autocomplete="current-password" required></div>
            <div class="form-group"><label class="required" for="new_password">New password</label><input id="new_password" type="password" name="new_password" minlength="10" autocomplete="new-password" required></div>
            <div class="form-group"><label class="required" for="confirm_password">Confirm new password</label><input id="confirm_password" type="password" name="confirm_password" minlength="10" autocomplete="new-password" required></div>
            <button class="btn btn-primary" type="submit">Change Password</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
