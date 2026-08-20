<?php
/**
 * Cron Job - Send Due Reminders
 *
 * cPanel (every 1 minute):
 * * * * * /usr/bin/php /path/to/telegram/cron/send_reminders.php secret=YOUR_CRON_SECRET
 *
 * Windows Task Scheduler:
 * php C:\xampp1\htdocs\telegram\cron\send_reminders.php secret=YOUR_CRON_SECRET
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/ReminderProcessor.php';

$secret = $_GET['secret'] ?? $_SERVER['argv'][1] ?? '';
$secret = str_replace('secret=', '', $secret);

if ($secret !== CRON_SECRET) {
    http_response_code(403);
    exit('Forbidden');
}

$lockFile = sys_get_temp_dir() . '/telegram_reminder_cron.lock';
$lockFp = fopen($lockFile, 'c');
if (!flock($lockFp, LOCK_EX | LOCK_NB)) {
    exit('Already running');
}

$result = ReminderProcessor::processDueReminders();

flock($lockFp, LOCK_UN);
fclose($lockFp);

header('Content-Type: application/json');
echo json_encode(array_merge(['success' => true], $result));
