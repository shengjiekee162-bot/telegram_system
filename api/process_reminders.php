<?php
/**
 * API - Process due reminders (auto-trigger from admin dashboard)
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/ReminderProcessor.php';
initSession();

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$result = ReminderProcessor::processDueReminders();
jsonResponse(array_merge(['success' => true], $result));
