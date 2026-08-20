<?php
/**
 * Reminder Processor - Core logic for sending due reminders
 */

class ReminderProcessor
{
    /**
     * Process all due pending reminders
     *
     * @return array{processed: int, results: array}
     */
    public static function processDueReminders(): array
    {
        $db = Database::getConnection();
        $processed = 0;
        $results = [];

        // Use the application's configured timezone instead of MySQL NOW().
        // Shared cPanel MySQL servers commonly run in UTC, while reminders are
        // entered in APP_TIMEZONE (Asia/Kuala_Lumpur).
        $stmt = $db->prepare(
            "SELECT id, title FROM reminders
             WHERE status = 'pending' AND scheduled_time <= :current_time
             ORDER BY scheduled_time ASC
             LIMIT 10"
        );
        $stmt->execute([':current_time' => date('Y-m-d H:i:s')]);
        $dueReminders = $stmt->fetchAll();

        foreach ($dueReminders as $reminder) {
            $reminderId = (int)$reminder['id'];
            $result = self::processReminder($db, $reminderId, $reminder['title']);
            $results[] = $result;
            if ($result['success']) {
                $processed++;
            }
        }

        return [
            'processed' => $processed,
            'results'   => $results,
            'time'      => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Process a single reminder
     */
    public static function processReminder(PDO $db, int $reminderId, string $title = ''): array
    {
        $msgStmt = $db->prepare(
            'SELECT message_text, sort_order FROM reminder_messages
             WHERE reminder_id = :id ORDER BY sort_order ASC'
        );
        $msgStmt->execute([':id' => $reminderId]);
        $messages = $msgStmt->fetchAll();

        $recStmt = $db->prepare(
            'SELECT chat_id FROM reminder_recipients WHERE reminder_id = :id'
        );
        $recStmt->execute([':id' => $reminderId]);
        $recipients = $recStmt->fetchAll();

        if (empty($messages) || empty($recipients)) {
            $db->prepare("UPDATE reminders SET status = 'failed' WHERE id = :id")
               ->execute([':id' => $reminderId]);
            return [
                'success'     => false,
                'reminder_id' => $reminderId,
                'title'       => $title,
                'error'       => 'No messages or recipients',
            ];
        }

        $sent = 0;
        $failed = 0;

        foreach ($recipients as $recipient) {
            $chatId = $recipient['chat_id'];

            foreach ($messages as $msg) {
                $messageText = $msg['message_text'];
                $apiResult = Telegram::sendTelegramMessage($chatId, $messageText);

                if ($apiResult['success']) {
                    logMessage($db, $reminderId, $chatId, $messageText, 'sent');
                    $sent++;
                } else {
                    logMessage($db, $reminderId, $chatId, $messageText, 'failed', $apiResult['error']);
                    $failed++;
                }

                if (MESSAGE_DELAY_SECONDS > 0) {
                    sleep(MESSAGE_DELAY_SECONDS);
                }
            }
        }

        updateReminderStatus($db, $reminderId);

        return [
            'success'     => true,
            'reminder_id' => $reminderId,
            'title'       => $title,
            'sent'        => $sent,
            'failed'      => $failed,
        ];
    }

    /**
     * Run with throttle (max once per 60 seconds) - for auto-trigger on page load
     */
    public static function processWithThrottle(int $seconds = 60): ?array
    {
        $lockFile = sys_get_temp_dir() . '/telegram_reminder_auto_cron.txt';

        if (file_exists($lockFile)) {
            $lastRun = (int)file_get_contents($lockFile);
            if (time() - $lastRun < $seconds) {
                return null;
            }
        }

        file_put_contents($lockFile, (string)time());
        return self::processDueReminders();
    }
}
