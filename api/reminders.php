<?php
/**
 * Reminders API - AJAX endpoints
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
    case 'get':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid reminder ID']);
        }

        $stmt = $db->prepare('SELECT * FROM reminders WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $reminder = $stmt->fetch();
        if (!$reminder) {
            jsonResponse(['success' => false, 'message' => 'Reminder not found'], 404);
        }

        $msgStmt = $db->prepare('SELECT * FROM reminder_messages WHERE reminder_id = :id ORDER BY sort_order ASC');
        $msgStmt->execute([':id' => $id]);
        $messages = $msgStmt->fetchAll();

        $recStmt = $db->prepare(
            'SELECT rr.chat_id, u.name FROM reminder_recipients rr
             LEFT JOIN users u ON rr.chat_id = u.chat_id WHERE rr.reminder_id = :id'
        );
        $recStmt->execute([':id' => $id]);
        $recipients = $recStmt->fetchAll();

        $logStmt = $db->prepare('SELECT * FROM message_logs WHERE reminder_id = :id ORDER BY sent_time ASC');
        $logStmt->execute([':id' => $id]);
        $logs = $logStmt->fetchAll();

        jsonResponse([
            'success' => true,
            'data'    => [
                'reminder'   => $reminder,
                'messages'   => $messages,
                'recipients' => $recipients,
                'logs'       => $logs,
            ],
        ]);
        break;

    case 'create':
    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $title = sanitize($_POST['title'] ?? '');
        $scheduledTime = sanitize($_POST['scheduled_time'] ?? '');
        $messages = $_POST['messages'] ?? [];
        $recipients = $_POST['recipients'] ?? [];

        if (!is_array($messages)) {
            $messages = [$messages];
        }
        if (!is_array($recipients)) {
            $recipients = [$recipients];
        }

        $errors = validateRequired(['title' => 'Title', 'scheduled_time' => 'Scheduled Time'], $_POST);
        $validMessages = array_values(array_filter(array_map('trim', $messages), fn($m) => $m !== ''));

        if (empty($validMessages)) {
            jsonResponse(['success' => false, 'message' => 'At least one message is required.']);
        }
        if (empty($recipients)) {
            jsonResponse(['success' => false, 'message' => 'Select at least one recipient.']);
        }
        if (!empty($errors)) {
            jsonResponse(['success' => false, 'message' => implode(' ', $errors)]);
        }

        if ($action === 'update') {
            if ($id <= 0) {
                jsonResponse(['success' => false, 'message' => 'Invalid reminder ID']);
            }
            $check = $db->prepare('SELECT status FROM reminders WHERE id = :id');
            $check->execute([':id' => $id]);
            $existing = $check->fetch();
            if (!$existing) {
                jsonResponse(['success' => false, 'message' => 'Reminder not found'], 404);
            }
            if ($existing['status'] !== 'pending') {
                jsonResponse(['success' => false, 'message' => 'Only pending reminders can be edited.']);
            }
        }

        try {
            $db->beginTransaction();

            if ($action === 'create') {
                $stmt = $db->prepare(
                    'INSERT INTO reminders (title, scheduled_time, status) VALUES (:title, :scheduled_time, :status)'
                );
                $stmt->execute([':title' => $title, ':scheduled_time' => $scheduledTime, ':status' => 'pending']);
                $reminderId = (int)$db->lastInsertId();
            } else {
                $reminderId = $id;
                $db->prepare('UPDATE reminders SET title = :title, scheduled_time = :scheduled_time WHERE id = :id')
                   ->execute([':title' => $title, ':scheduled_time' => $scheduledTime, ':id' => $reminderId]);
                $db->prepare('DELETE FROM reminder_messages WHERE reminder_id = :id')->execute([':id' => $reminderId]);
                $db->prepare('DELETE FROM reminder_recipients WHERE reminder_id = :id')->execute([':id' => $reminderId]);
            }

            $msgStmt = $db->prepare(
                'INSERT INTO reminder_messages (reminder_id, message_text, sort_order) VALUES (:reminder_id, :message_text, :sort_order)'
            );
            foreach ($validMessages as $i => $msg) {
                $msgStmt->execute([':reminder_id' => $reminderId, ':message_text' => $msg, ':sort_order' => $i + 1]);
            }

            $recStmt = $db->prepare('INSERT INTO reminder_recipients (reminder_id, chat_id) VALUES (:reminder_id, :chat_id)');
            foreach ($recipients as $chatId) {
                $recStmt->execute([':reminder_id' => $reminderId, ':chat_id' => sanitize($chatId)]);
            }

            $db->commit();
            jsonResponse([
                'success' => true,
                'message' => $action === 'create' ? 'Reminder created successfully.' : 'Reminder updated successfully.',
                'id'      => $reminderId,
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            jsonResponse(['success' => false, 'message' => 'Failed to save reminder.']);
        }
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid reminder ID']);
        }

        $stmt = $db->prepare('DELETE FROM reminders WHERE id = :id');
        $stmt->execute([':id' => $id]);
        jsonResponse(['success' => true, 'message' => 'Reminder deleted']);
        break;

    default:
        jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
}
