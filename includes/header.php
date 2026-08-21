<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? APP_NAME;
$showSidebar = $showSidebar ?? (current_user() !== null);
$basePrefix = $basePrefix ?? '';
$flashes = pull_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="PhishShield phishing detection and cybersecurity training platform">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= e($basePrefix) ?>assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e($basePrefix) ?>assets/css/style.css">
</head>
<body class="<?= $showSidebar ? 'app-body' : 'public-body' ?>">
<?php if ($showSidebar): ?>
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="app-shell">
        <header class="topbar">
            <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Toggle navigation">☰</button>
            <div>
                <h1><?= e($pageTitle) ?></h1>
                <p class="topbar-subtitle">Analyse threats, learn safely and track progress.</p>
            </div>
            <div class="topbar-user">
                <span><?= e(current_user()['name'] ?? '') ?></span>
                <span class="role-chip"><?= e(ucfirst(current_user()['role'] ?? 'user')) ?></span>
            </div>
        </header>
        <main class="main-content">
<?php else: ?>
    <main class="public-main">
<?php endif; ?>

<?php foreach ($flashes as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Close">×</button>
    </div>
<?php endforeach; ?>
