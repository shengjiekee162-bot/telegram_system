<?php
/**
 * Authentication Functions
 */

/**
 * Start secure session
 */
function initSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $cookiePath = parse_url(APP_URL, PHP_URL_PATH) ?: '/';
        $cookiePath = rtrim($cookiePath, '/') . '/';
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path' => $cookiePath,
            'secure' => str_starts_with(APP_URL, 'https://'),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Strict');
        session_start();
    }
}

/**
 * Check if admin is logged in
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Require login - redirect if not authenticated
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('danger', 'Please login to continue.');
        redirect(baseUrl('admin/login.php'));
    }
}

/**
 * Get current admin ID
 */
function getAdminId(): ?int
{
    return $_SESSION['admin_id'] ?? null;
}

/**
 * Get current admin username
 */
function getAdminUsername(): ?string
{
    return $_SESSION['admin_username'] ?? null;
}

/**
 * Login admin
 */
function loginAdmin(int $adminId, string $username): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_username'] = $username;
    $_SESSION['login_time'] = time();
}

/**
 * Logout admin
 */
function logoutAdmin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Authenticate admin credentials
 */
function authenticateAdmin(PDO $db, string $username, string $password): ?array
{
    $stmt = $db->prepare('SELECT id, username, password FROM admins WHERE username = :username LIMIT 1');
    $stmt->execute([':username' => $username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        return $admin;
    }
    return null;
}

/**
 * Create password reset token
 */
function createResetToken(PDO $db, string $email): ?string
{
    $stmt = $db->prepare('SELECT id FROM admins WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $admin = $stmt->fetch();

    if (!$admin) {
        return null;
    }

    $token = generateToken();
    $expires = date('Y-m-d H:i:s', strtotime('+' . RESET_TOKEN_EXPIRY_HOURS . ' hours'));

    $update = $db->prepare(
        'UPDATE admins SET reset_token = :token, reset_expires = :expires WHERE id = :id'
    );
    $update->execute([
        ':token'   => hash('sha256', $token),
        ':expires' => $expires,
        ':id'      => $admin['id'],
    ]);

    return $token;
}

/**
 * Validate reset token
 */
function validateResetToken(PDO $db, string $token): ?array
{
    $hashedToken = hash('sha256', $token);
    $stmt = $db->prepare(
        'SELECT id, username FROM admins
         WHERE reset_token = :token AND reset_expires > NOW() LIMIT 1'
    );
    $stmt->execute([':token' => $hashedToken]);
    return $stmt->fetch() ?: null;
}

/**
 * Reset admin password
 */
function resetPassword(PDO $db, int $adminId, string $newPassword): bool
{
    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $db->prepare(
        'UPDATE admins SET password = :password, reset_token = NULL, reset_expires = NULL WHERE id = :id'
    );
    return $stmt->execute([':password' => $hashed, ':id' => $adminId]);
}
