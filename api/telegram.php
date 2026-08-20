<?php
/**
 * Telegram API - fetch chat IDs from bot
 */
require_once __DIR__ . '/../config/bootstrap.php';
initSession();

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

$action = $_POST['action'] ?? '';
$db = Database::getConnection();

switch ($action) {
    case 'token_status':
        $configured = Telegram::getBotToken() !== '';
        $botUsername = null;
        if ($configured) {
            $me = Telegram::apiRequest('getMe');
            if ($me['success']) {
                $botUsername = '@' . ($me['response']['result']['username'] ?? '');
            }
        }
        jsonResponse([
            'success' => true,
            'configured' => $configured,
            'bot' => $botUsername,
        ]);
        break;

    case 'save_token':
        $token = trim((string)($_POST['token'] ?? ''));
        if (!preg_match('/^\d+:[A-Za-z0-9_-]{20,}$/', $token)) {
            jsonResponse(['success' => false, 'message' => 'Invalid Telegram Bot Token format.']);
        }

        $test = Telegram::apiRequest('getMe', [], $token);
        if (!$test['success']) {
            jsonResponse(['success' => false, 'message' => $test['error'] ?? 'Token test failed.']);
        }

        Telegram::saveBotToken($token);
        $username = $test['response']['result']['username'] ?? '';
        jsonResponse([
            'success' => true,
            'message' => 'Bot Token saved and verified.',
            'bot' => $username !== '' ? '@' . $username : null,
        ]);
        break;

    case 'fetch_chats':
        $result = Telegram::fetchBotChats();
        if (!$result['success']) {
            jsonResponse(['success' => false, 'message' => $result['error'] ?? 'Failed to fetch from Telegram']);
        }

        $existing = $db->query('SELECT chat_id FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $existingSet = array_flip($existing);

        $chats = array_map(function ($chat) use ($existingSet) {
            $chat['imported'] = isset($existingSet[$chat['chat_id']]);
            return $chat;
        }, $result['data']);

        $botUsername = null;
        $me = Telegram::apiRequest('getMe');
        if ($me['success'] && !empty($me['response']['result']['username'])) {
            $botUsername = '@' . $me['response']['result']['username'];
        }

        jsonResponse([
            'success' => true,
            'data'    => $chats,
            'bot'     => $botUsername,
        ]);
        break;

    case 'import_chat':
        $chatId = sanitize($_POST['chat_id'] ?? '');
        $name = sanitize($_POST['name'] ?? '');

        if (!isValidChatId($chatId)) {
            jsonResponse(['success' => false, 'message' => 'Invalid chat ID']);
        }
        if ($name === '') {
            jsonResponse(['success' => false, 'message' => 'Name is required']);
        }

        $check = $db->prepare('SELECT id FROM users WHERE chat_id = :chat_id');
        $check->execute([':chat_id' => $chatId]);
        if ($check->fetch()) {
            jsonResponse(['success' => false, 'message' => 'This user is already added']);
        }

        $stmt = $db->prepare('INSERT INTO users (name, chat_id) VALUES (:name, :chat_id)');
        $stmt->execute([':name' => $name, ':chat_id' => $chatId]);

        jsonResponse([
            'success' => true,
            'message' => 'User imported successfully',
            'id'      => (int)$db->lastInsertId(),
        ]);
        break;

    default:
        jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
}
