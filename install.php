<?php
/**
 * Database Installer - Run once to create database & tables
 * Access: http://localhost/telegram/install.php
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/DatabaseSetup.php';

$installed = DatabaseSetup::isInstalled();
$message = '';
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
    if ($installed && !isset($_POST['force'])) {
        $message = 'Database is already installed. Check "Force reinstall" to run again.';
    } else {
        $success = DatabaseSetup::install();
        if ($success) {
            $installed = true;
            $message = 'Database installed successfully!';
        } else {
            $error = 'Installation failed. Please check MySQL settings in config/database.php.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Install - <?= htmlspecialchars(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; }
        .install-card { max-width: 520px; margin: 2rem auto; border-radius: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card install-card shadow">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <i class="bi bi-database-fill text-primary" style="font-size: 3rem;"></i>
                    <h3 class="mt-2">Database Auto Install</h3>
                    <p class="text-muted">No phpMyAdmin required — create database and tables in one click</p>
                </div>

                <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($message) ?>
                </div>
                <div class="bg-light rounded p-3 mb-3">
                    <p class="mb-1"><strong>Default admin account:</strong></p>
                    <p class="mb-0">Username: <code>admin</code></p>
                    <p class="mb-0">Password: <code>admin123</code></p>
                </div>
                <a href="<?= htmlspecialchars(rtrim(APP_URL, '/') . '/admin/login.php') ?>" class="btn btn-primary w-100">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Go to Login
                </a>
                <?php elseif ($installed): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-1"></i> Database is already installed and ready to use.
                </div>
                <a href="<?= htmlspecialchars(rtrim(APP_URL, '/') . '/admin/login.php') ?>" class="btn btn-primary w-100 mb-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Go to Login
                </a>
                <form method="POST">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="force" id="force" value="1">
                        <label class="form-check-label" for="force">Force reinstall (won't delete data, only creates missing tables)</label>
                    </div>
                    <button type="submit" name="install" value="1" class="btn btn-outline-secondary w-100">
                        Run Install Again
                    </button>
                </form>
                <?php else: ?>
                <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <div class="mb-3">
                    <p class="small text-muted mb-2">Will automatically create:</p>
                    <ul class="small">
                        <li>Database: <code><?= htmlspecialchars(DB_NAME) ?></code></li>
                        <li>Tables: admins, users, reminders, reminder_messages, reminder_recipients, message_logs</li>
                        <li>Default admin: admin / admin123</li>
                    </ul>
                </div>

                <div class="bg-light rounded p-3 mb-3 small">
                    <strong>Current MySQL config:</strong><br>
                    Host: <?= htmlspecialchars(DB_HOST) ?><br>
                    Database: <?= htmlspecialchars(DB_NAME) ?><br>
                    User: <?= htmlspecialchars(DB_USER) ?>
                </div>

                <form method="POST">
                    <button type="submit" name="install" value="1" class="btn btn-primary w-100 py-2">
                        <i class="bi bi-download me-1"></i> Install Database
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
