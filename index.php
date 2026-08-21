<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('dashboard.php');
}

$pageTitle = 'AI Phishing Detection and Training';
$showSidebar = false;
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-copy">
        <p class="badge badge-neutral">AI-based phishing awareness platform</p>
        <h1>Check suspicious messages before they cost you.</h1>
        <p>PhishShield analyses email content and URLs, explains the warning signs in plain language, and turns each result into a practical cybersecurity lesson.</p>
        <div class="hero-pills">
            <span>Email analysis</span>
            <span>URL risk scoring</span>
            <span>Clear explanations</span>
            <span>Training quizzes</span>
            <span>Progress tracking</span>
        </div>
        <div class="actions">
            <a class="btn btn-primary" href="register.php">Create an account</a>
            <a class="btn btn-outline" href="login.php">Sign in</a>
        </div>
        <p class="help-text">Automated results support human judgement and should not be treated as a guarantee.</p>
    </div>
    <div class="hero-logo-card">
        <img src="assets/images/logo.svg" alt="PhishShield shield and email logo">
        <h2>Detect. Explain. Learn.</h2>
        <p>One platform for safer decisions and measurable phishing awareness.</p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
