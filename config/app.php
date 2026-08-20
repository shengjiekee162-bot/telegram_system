<?php
/**
 * Application Configuration
 */

define('APP_NAME', 'Telegram Reminder Management System');

/**
 * Application URL
 *
 * Set APP_URL as a server environment variable when available. Otherwise the
 * web path is detected automatically, so /telegram_system never redirects to
 * another application installed on the same cPanel account.
 */
$configuredAppUrl = trim((string)getenv('APP_URL'));
if ($configuredAppUrl !== '') {
    define('APP_URL', rtrim($configuredAppUrl, '/'));
} elseif (PHP_SAPI !== 'cli' && !empty($_SERVER['HTTP_HOST'])) {
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
    $scheme = $isHttps ? 'https' : 'http';
    $scriptDirectory = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
    $sectionDirectories = ['admin', 'api', 'cron', 'logs', 'messages', 'reminders', 'users'];
    if (in_array(basename($scriptDirectory), $sectionDirectories, true)) {
        $scriptDirectory = str_replace('\\', '/', dirname($scriptDirectory));
    }
    $basePath = $scriptDirectory === '/' ? '' : rtrim($scriptDirectory, '/');
    define('APP_URL', $scheme . '://' . $_SERVER['HTTP_HOST'] . $basePath);
} else {
    define('APP_URL', 'http://localhost/telegram');
}
define('APP_TIMEZONE', 'Asia/Kuala_Lumpur');

// Session settings
define('SESSION_LIFETIME', 3600); // 1 hour
define('SESSION_NAME', 'telegram_system_session');

// Cron security - change this to a random secret string
define('CRON_SECRET', 'change_this_to_a_random_secret_key_12345');

// Message delay between Telegram sends (seconds) - prevents flood limit
define('MESSAGE_DELAY_SECONDS', 2);

// Password reset token expiry (hours)
define('RESET_TOKEN_EXPIRY_HOURS', 1);

date_default_timezone_set(APP_TIMEZONE);
