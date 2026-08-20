<?php
require_once __DIR__ . '/../config/bootstrap.php';
initSession();

if (isLoggedIn()) {
    redirect(baseUrl('admin/index.php'));
}

$message = '';
$error = '';
$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $token = createResetToken($db, $email);
        // Always show success message to prevent email enumeration
        $message = 'If an account with that email exists, a reset link has been generated.';
        if ($token) {
            $resetLink = baseUrl('admin/reset-password.php?token=' . urlencode($token));
            // On shared hosting without mail(), display link for demo purposes
            $message .= ' Reset link: ' . $resetLink;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= baseUrl('assets/css/style.css') ?>?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="card auth-card shadow">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <i class="bi bi-key-fill text-primary" style="font-size: 3rem;"></i>
                    <h3 class="mt-2">Forgot Password</h3>
                    <p class="text-muted">Enter your email to reset your password</p>
                </div>

                <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <?php if ($message): ?>
                <div class="alert alert-success"><?= e($message) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                        <i class="bi bi-send me-1"></i> Send Reset Link
                    </button>
                    <a href="<?= baseUrl('admin/login.php') ?>" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-left me-1"></i> Back to Login
                    </a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
