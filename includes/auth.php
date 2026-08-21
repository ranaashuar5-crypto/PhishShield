<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function require_login(): void
{
    $user = current_user();
    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id']);
        set_flash('error', 'Please sign in to continue.');
        $prefix = str_contains($_SERVER['PHP_SELF'] ?? '', '/admin/') ? '../' : '';
        redirect($prefix . 'login.php');
    }
}

function require_admin(): void
{
    $user = current_user();
    if (!$user || $user['status'] !== 'active') {
        set_flash('error', 'Please sign in to continue.');
        redirect('../login.php');
    }
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Access denied.');
    }
}

function require_guest(): void
{
    if (current_user()) {
        redirect('dashboard.php');
    }
}
