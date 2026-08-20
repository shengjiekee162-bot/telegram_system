<?php
/**
 * Helper Functions
 */

/**
 * Escape output for HTML (XSS protection)
 */
function e(?string $string): string
{
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a URL
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Get base URL path
 */
function baseUrl(string $path = ''): string
{
    $base = rtrim(APP_URL, '/');
    $path = ltrim($path, '/');
    return $path ? $base . '/' . $path : $base;
}

/**
 * Set flash message in session
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Validate Telegram chat_id (must be numeric)
 */
function isValidChatId(string $chatId): bool
{
    return (bool)preg_match('/^-?\d+$/', trim($chatId));
}

/**
 * Validate required POST fields
 */
function validateRequired(array $fields, array $data): array
{
    $errors = [];
    foreach ($fields as $field => $label) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            $errors[$field] = $label . ' is required.';
        }
    }
    return $errors;
}

/**
 * Sanitize string input
 */
function sanitize(string $input): string
{
    return trim(strip_tags($input));
}

/**
 * Format datetime for display
 */
function formatDateTime(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }
    return date('d M Y, h:i A', strtotime($datetime));
}

/**
 * Shorten UTF-8 text without requiring the optional mbstring extension.
 */
function truncateText(?string $text, int $length = 40, string $suffix = '...'): string
{
    $text = $text ?? '';
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $length, $suffix, 'UTF-8');
    }

    $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if ($characters === false) {
        return strlen($text) > $length ? substr($text, 0, $length) . $suffix : $text;
    }
    if (count($characters) <= $length) {
        return $text;
    }

    return implode('', array_slice($characters, 0, $length)) . $suffix;
}

/**
 * Get status badge HTML class
 */
function statusBadgeClass(string $status): string
{
    return match ($status) {
        'pending' => 'bg-warning text-dark',
        'sent'    => 'bg-success',
        'failed'  => 'bg-danger',
        'partial' => 'bg-info text-dark',
        default   => 'bg-secondary',
    };
}

/**
 * Get status label
 */
function statusLabel(string $status): string
{
    return match ($status) {
        'pending' => 'Pending',
        'sent'    => 'Sent',
        'failed'  => 'Failed',
        'partial' => 'Partially Sent',
        default   => ucfirst($status),
    };
}

/**
 * JSON response helper
 */
function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Check if request is AJAX
 */
function isAjax(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Generate random token
 */
function generateToken(int $length = 32): string
{
    return bin2hex(random_bytes($length));
}

/**
 * Log message delivery to database
 */
function logMessage(PDO $db, int $reminderId, string $chatId, string $messageText, string $status, ?string $errorMessage = null): void
{
    $stmt = $db->prepare(
        'INSERT INTO message_logs (reminder_id, chat_id, message_text, status, error_message, sent_time)
         VALUES (:reminder_id, :chat_id, :message_text, :status, :error_message, NOW())'
    );
    $stmt->execute([
        ':reminder_id'   => $reminderId,
        ':chat_id'       => $chatId,
        ':message_text'  => $messageText,
        ':status'        => $status,
        ':error_message' => $errorMessage,
    ]);
}

/**
 * Update reminder status based on log results
 */
function updateReminderStatus(PDO $db, int $reminderId): void
{
    $stmt = $db->prepare(
        'SELECT status, COUNT(*) as cnt FROM message_logs WHERE reminder_id = :id GROUP BY status'
    );
    $stmt->execute([':id' => $reminderId]);
    $counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $sent = (int)($counts['sent'] ?? 0);
    $failed = (int)($counts['failed'] ?? 0);

    if ($sent > 0 && $failed > 0) {
        $status = 'partial';
    } elseif ($failed > 0 && $sent === 0) {
        $status = 'failed';
    } elseif ($sent > 0) {
        $status = 'sent';
    } else {
        $status = 'failed';
    }

    $update = $db->prepare('UPDATE reminders SET status = :status WHERE id = :id');
    $update->execute([':status' => $status, ':id' => $reminderId]);
}
