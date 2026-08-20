<?php
/**
 * Users API - AJAX endpoints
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
    case 'list':
        $stmt = $db->query(
            'SELECT u.id, u.name, u.chat_id, u.created_at,
                    COUNT(DISTINCT rr.reminder_id) as reminder_count
             FROM users u
             LEFT JOIN reminder_recipients rr ON u.chat_id = rr.chat_id
             GROUP BY u.id ORDER BY u.name ASC'
        );
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    case 'get':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'User not found'], 404);
        }
        jsonResponse(['success' => true, 'data' => $user]);
        break;

    case 'create':
        $name = sanitize($_POST['name'] ?? '');
        $chatId = sanitize($_POST['chat_id'] ?? '');

        $errors = validateRequired(['name' => 'Name', 'chat_id' => 'Chat ID'], $_POST);
        if (!empty($errors)) {
            jsonResponse(['success' => false, 'message' => implode(' ', $errors)]);
        }
        if (!isValidChatId($chatId)) {
            jsonResponse(['success' => false, 'message' => 'Chat ID must be numeric (e.g. 1426862326), not a username.']);
        }

        $check = $db->prepare('SELECT id FROM users WHERE chat_id = :chat_id');
        $check->execute([':chat_id' => $chatId]);
        if ($check->fetch()) {
            jsonResponse(['success' => false, 'message' => 'This chat ID already exists.']);
        }

        $stmt = $db->prepare('INSERT INTO users (name, chat_id) VALUES (:name, :chat_id)');
        $stmt->execute([':name' => $name, ':chat_id' => $chatId]);
        jsonResponse(['success' => true, 'message' => 'User added successfully.', 'id' => (int)$db->lastInsertId()]);
        break;

    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $chatId = sanitize($_POST['chat_id'] ?? '');

        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid user ID']);
        }

        $errors = validateRequired(['name' => 'Name', 'chat_id' => 'Chat ID'], $_POST);
        if (!empty($errors)) {
            jsonResponse(['success' => false, 'message' => implode(' ', $errors)]);
        }
        if (!isValidChatId($chatId)) {
            jsonResponse(['success' => false, 'message' => 'Chat ID must be numeric (e.g. 1426862326), not a username.']);
        }

        $stmt = $db->prepare('SELECT chat_id FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'User not found'], 404);
        }

        $check = $db->prepare('SELECT id FROM users WHERE chat_id = :chat_id AND id != :id');
        $check->execute([':chat_id' => $chatId, ':id' => $id]);
        if ($check->fetch()) {
            jsonResponse(['success' => false, 'message' => 'This chat ID already exists.']);
        }

        $oldChatId = $user['chat_id'];
        $update = $db->prepare('UPDATE users SET name = :name, chat_id = :chat_id WHERE id = :id');
        $update->execute([':name' => $name, ':chat_id' => $chatId, ':id' => $id]);

        if ($oldChatId !== $chatId) {
            $sync = $db->prepare('UPDATE reminder_recipients SET chat_id = :new WHERE chat_id = :old');
            $sync->execute([':new' => $chatId, ':old' => $oldChatId]);
        }

        jsonResponse(['success' => true, 'message' => 'User updated successfully.']);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid user ID']);
        }

        $stmt = $db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        jsonResponse(['success' => true, 'message' => 'User deleted']);
        break;

    default:
        jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
}
