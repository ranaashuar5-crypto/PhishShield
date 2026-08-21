<?php
$user = current_user();
$current = basename($_SERVER['PHP_SELF'] ?? '');
$isAdminArea = str_contains($_SERVER['PHP_SELF'] ?? '', '/admin/');
$prefix = $isAdminArea ? '../' : '';

function nav_active(array $files, string $current): string
{
    return in_array($current, $files, true) ? 'active' : '';
}
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e($prefix) ?>dashboard.php">
        <img src="<?= e($prefix) ?>assets/images/logo.svg" alt="PhishShield logo">
        <div>
            <strong>PhishShield</strong>
            <small>Detect. Explain. Learn.</small>
        </div>
    </a>

    <nav class="sidebar-nav" aria-label="Primary navigation">
        <p class="nav-section">Workspace</p>
        <a class="<?= nav_active(['dashboard.php'], $current) ?>" href="<?= e($prefix) ?>dashboard.php"><span class="nav-icon">D</span>Dashboard</a>
        <a class="<?= nav_active(['analyze_email.php'], $current) ?>" href="<?= e($prefix) ?>analyze_email.php"><span class="nav-icon">E</span>Check Email</a>
        <a class="<?= nav_active(['analyze_url.php'], $current) ?>" href="<?= e($prefix) ?>analyze_url.php"><span class="nav-icon">U</span>Check URL</a>
        <a class="<?= nav_active(['history.php', 'result.php'], $current) ?>" href="<?= e($prefix) ?>history.php"><span class="nav-icon">H</span>Analysis History</a>

        <p class="nav-section">Learning</p>
        <a class="<?= nav_active(['training.php', 'quiz.php'], $current) ?>" href="<?= e($prefix) ?>training.php"><span class="nav-icon">T</span>Training Centre</a>
        <a class="<?= nav_active(['progress.php'], $current) ?>" href="<?= e($prefix) ?>progress.php"><span class="nav-icon">P</span>My Progress</a>
        <a class="<?= nav_active(['profile.php'], $current) ?>" href="<?= e($prefix) ?>profile.php"><span class="nav-icon">M</span>My Profile</a>

        <?php if (($user['role'] ?? '') === 'admin'): ?>
            <p class="nav-section">Administration</p>
            <a class="<?= $isAdminArea && $current === 'dashboard.php' ? 'active' : '' ?>" href="<?= e($prefix) ?>admin/dashboard.php"><span class="nav-icon">A</span>Admin Dashboard</a>
            <a class="<?= nav_active(['users.php'], $current) ?>" href="<?= e($prefix) ?>admin/users.php"><span class="nav-icon">U</span>Manage Users</a>
            <a class="<?= nav_active(['analyses.php'], $current) ?>" href="<?= e($prefix) ?>admin/analyses.php"><span class="nav-icon">R</span>Analysis Records</a>
            <a class="<?= nav_active(['modules.php', 'module_form.php', 'questions.php', 'question_form.php'], $current) ?>" href="<?= e($prefix) ?>admin/modules.php"><span class="nav-icon">C</span>Training Content</a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= e($prefix) ?>logout.php"><span class="nav-icon">↪</span>Sign Out</a>
    </div>
</aside>
