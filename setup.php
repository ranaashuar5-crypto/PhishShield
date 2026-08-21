<?php

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$lockFile = __DIR__ . '/storage/installed.lock';
$errors = [];
$success = false;

$defaults = [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'phishshield',
    'db_user' => 'root',
    'db_pass' => '',
    'ai_api_url' => 'http://127.0.0.1:8000',
    'admin_name' => 'PhishShield Administrator',
    'admin_email' => 'admin@phishshield.local',
];

if (is_file(__DIR__ . '/config/local.php')) {
    $local = require __DIR__ . '/config/local.php';
    foreach ($defaults as $key => $value) {
        if (isset($local[$key])) {
            $defaults[$key] = (string) $local[$key];
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $data = [];
    foreach ($defaults as $key => $value) {
        $data[$key] = trim((string) ($_POST[$key] ?? $value));
    }
    $adminPassword = (string) ($_POST['admin_password'] ?? '');
    $demoAccount = isset($_POST['create_demo']);

    if (!preg_match('/^[A-Za-z0-9_]+$/', $data['db_name'])) {
        $errors[] = 'The database name may contain only letters, numbers and underscores.';
    }
    if (!filter_var($data['admin_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid administrator email address.';
    }
    if (mb_strlen($data['admin_name']) < 2) {
        $errors[] = 'Enter the administrator name.';
    }
    if (strlen($adminPassword) < 10) {
        $errors[] = 'The administrator password must contain at least 10 characters.';
    }

    if (!$errors) {
        try {
            $serverDsn = "mysql:host={$data['db_host']};port={$data['db_port']};charset=utf8mb4";
            $server = new PDO($serverDsn, $data['db_user'], $data['db_pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $quotedDb = '`' . str_replace('`', '``', $data['db_name']) . '`';
            $server->exec("CREATE DATABASE IF NOT EXISTS {$quotedDb} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $server->exec("USE {$quotedDb}");

            $sql = file_get_contents(__DIR__ . '/database/phishshield.sql');
            if ($sql === false) {
                throw new RuntimeException('The database SQL file could not be read.');
            }
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
                $server->exec($statement);
            }

            $stmt = $server->prepare(
                "INSERT INTO users (name, email, password, role, status, created_at)
                 VALUES (?, ?, ?, 'admin', 'active', NOW())
                 ON DUPLICATE KEY UPDATE name = VALUES(name), password = VALUES(password), role = 'admin', status = 'active'"
            );
            $stmt->execute([$data['admin_name'], strtolower($data['admin_email']), password_hash($adminPassword, PASSWORD_DEFAULT)]);

            if ($demoAccount) {
                $stmt = $server->prepare(
                    "INSERT INTO users (name, email, password, role, status, created_at)
                     VALUES ('Demo Learner', 'demo@phishshield.local', ?, 'user', 'active', NOW())
                     ON DUPLICATE KEY UPDATE password = VALUES(password), status = 'active'"
                );
                $stmt->execute([password_hash('Demo@12345', PASSWORD_DEFAULT)]);
            }

            $localConfig = [
                'db_host' => $data['db_host'],
                'db_port' => $data['db_port'],
                'db_name' => $data['db_name'],
                'db_user' => $data['db_user'],
                'db_pass' => $data['db_pass'],
                'ai_api_url' => $data['ai_api_url'],
                'app_env' => 'development',
            ];
            $configText = "<?php\n\nreturn " . var_export($localConfig, true) . ";\n";
            if (file_put_contents(__DIR__ . '/config/local.php', $configText) === false) {
                throw new RuntimeException('Could not write config/local.php. Check folder permissions.');
            }
            file_put_contents($lockFile, 'Installed ' . date(DATE_ATOM));
            $success = true;
        } catch (Throwable $exception) {
            $errors[] = 'Setup failed: ' . $exception->getMessage();
        }
    }
}

$installed = is_file($lockFile) && !$success;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PhishShield Setup</title>
    <link rel="icon" href="assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="public-body">
<div class="setup-shell">
    <div class="setup-header">
        <img src="assets/images/logo.svg" alt="PhishShield logo">
        <h1>PhishShield Setup</h1>
        <p>Configure the MySQL database and create the first administrator.</p>
    </div>

    <?php if ($success): ?>
        <div class="card">
            <div class="alert alert-success"><span>Installation completed successfully.</span></div>
            <h2>Next steps</h2>
            <ol>
                <li>Open the AI-service folder and install the Python requirements.</li>
                <li>Run <code>python train_models.py</code>, then <code>python app.py</code>.</li>
                <li>Sign in using the administrator email and password you entered.</li>
            </ol>
            <?php if (isset($_POST['create_demo'])): ?>
                <p><strong>Demo learner:</strong> demo@phishshield.local / Demo@12345</p>
            <?php endif; ?>
            <div class="actions"><a class="btn btn-primary" href="login.php">Open PhishShield</a></div>
        </div>
    <?php elseif ($installed): ?>
        <div class="card">
            <div class="alert alert-info"><span>PhishShield is already installed.</span></div>
            <p>Delete <code>storage/installed.lock</code> only when you intentionally need to run setup again.</p>
            <div class="actions"><a class="btn btn-primary" href="login.php">Go to sign in</a></div>
        </div>
    <?php else: ?>
        <div class="card">
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-error"><span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span></div>
            <?php endforeach; ?>
            <form method="post" autocomplete="off">
                <h2>Database connection</h2>
                <div class="form-row">
                    <div class="form-group"><label>Database host</label><input type="text" name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? $defaults['db_host'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                    <div class="form-group"><label>Port</label><input type="text" name="db_port" value="<?= htmlspecialchars($_POST['db_port'] ?? $defaults['db_port'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Database name</label><input type="text" name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? $defaults['db_name'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                    <div class="form-group"><label>Database username</label><input type="text" name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? $defaults['db_user'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                </div>
                <div class="form-group"><label>Database password</label><input type="password" name="db_pass" value="<?= htmlspecialchars($_POST['db_pass'] ?? $defaults['db_pass'], ENT_QUOTES, 'UTF-8') ?>"></div>
                <div class="form-group"><label>Python AI API URL</label><input type="url" name="ai_api_url" value="<?= htmlspecialchars($_POST['ai_api_url'] ?? $defaults['ai_api_url'], ENT_QUOTES, 'UTF-8') ?>" required></div>

                <h2>Administrator account</h2>
                <div class="form-row">
                    <div class="form-group"><label>Administrator name</label><input type="text" name="admin_name" value="<?= htmlspecialchars($_POST['admin_name'] ?? $defaults['admin_name'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                    <div class="form-group"><label>Administrator email</label><input type="email" name="admin_email" value="<?= htmlspecialchars($_POST['admin_email'] ?? $defaults['admin_email'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                </div>
                <div class="form-group"><label>Administrator password</label><input type="password" name="admin_password" minlength="10" required><p class="help-text">Use at least 10 characters.</p></div>
                <div class="form-group"><label class="option"><input type="checkbox" name="create_demo" value="1" <?= isset($_POST['create_demo']) ? 'checked' : '' ?>> Create a demo learner account</label></div>
                <button class="btn btn-primary" type="submit">Install PhishShield</button>
            </form>
        </div>
    <?php endif; ?>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
