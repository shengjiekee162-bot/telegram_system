<?php
/**
 * Telegram Bot API Integration
 */

class Telegram
{
    public static function getBotToken(): string
    {
        try {
            $stmt = Database::getConnection()->prepare(
                'SELECT setting_value FROM app_settings WHERE setting_key = :setting_key LIMIT 1'
            );
            $stmt->execute([':setting_key' => 'telegram_bot_token']);
            return trim((string)($stmt->fetchColumn() ?: ''));
        } catch (Throwable $e) {
            return '';
        }
    }

    public static function saveBotToken(string $token): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO app_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        $stmt->execute([
            ':setting_key' => 'telegram_bot_token',
            ':setting_value' => trim($token),
        ]);
    }

    /**
     * Generic Telegram Bot API request
     */
    public static function apiRequest(string $method, array $params = [], ?string $token = null): array
    {
        $token = trim($token ?? self::getBotToken());
        if ($token === '') {
            return [
                'success'  => false,
                'response' => null,
                'error'    => 'Telegram bot token is not configured',
            ];
        }

        $url = 'https://api.telegram.org/bot' . $token . '/' . $method;
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_OPTIONS    => defined('CURLSSLOPT_NATIVE_CA') ? CURLSSLOPT_NATIVE_CA : 0,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return ['success' => false, 'response' => null, 'error' => 'cURL error: ' . $curlError];
        }

        $decoded = json_decode($response, true);

        if ($httpCode === 200 && isset($decoded['ok']) && $decoded['ok'] === true) {
            return ['success' => true, 'response' => $decoded, 'error' => null];
        }

        $errorMsg = $decoded['description'] ?? 'Unknown Telegram API error (HTTP ' . $httpCode . ')';
        return ['success' => false, 'response' => $decoded, 'error' => $errorMsg];
    }

    /**
     * Fetch users who have messaged the bot via getUpdates
     *
     * @return array ['success' => bool, 'data' => array, 'error' => string|null]
     */
    public static function fetchBotChats(): array
    {
        $result = self::apiRequest('getUpdates', ['limit' => 100]);
        if (!$result['success']) {
            return $result;
        }

        $chats = [];
        foreach ($result['response']['result'] ?? [] as $update) {
            $msg = $update['message'] ?? $update['edited_message'] ?? null;
            if (!$msg || empty($msg['chat']['id'])) {
                continue;
            }

            $chat = $msg['chat'];
            $from = $msg['from'] ?? $chat;
            $chatId = (string)$chat['id'];

            $firstName = trim($from['first_name'] ?? '');
            $lastName = trim($from['last_name'] ?? '');
            $name = trim($firstName . ' ' . $lastName);

            if ($name === '') {
                $name = $from['username'] ?? $chat['title'] ?? ('User ' . $chatId);
            }

            $chats[$chatId] = [
                'chat_id'  => $chatId,
                'name'     => $name,
                'username' => $from['username'] ?? null,
                'type'     => $chat['type'] ?? 'private',
            ];
        }

        $list = array_values($chats);
        usort($list, fn($a, $b) => strcasecmp($a['name'], $b['name']));

        return ['success' => true, 'data' => $list, 'error' => null];
    }

    /**
     * Send a message via Telegram Bot API
     *
     * @param string $chatId Telegram chat ID
     * @param string $message Message text
     * @return array ['success' => bool, 'response' => mixed, 'error' => string|null]
     */
    public static function sendTelegramMessage(string $chatId, string $message): array
    {
        $token = self::getBotToken();
        if ($token === '') {
            return [
                'success'  => false,
                'response' => null,
                'error'    => 'Telegram bot token is not configured',
            ];
        }

        $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';
        $data = [
            'chat_id'    => $chatId,
            'text'       => $message,
            'parse_mode' => 'HTML',
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_OPTIONS    => defined('CURLSSLOPT_NATIVE_CA') ? CURLSSLOPT_NATIVE_CA : 0,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return [
                'success'  => false,
                'response' => null,
                'error'    => 'cURL error: ' . $curlError,
            ];
        }

        $decoded = json_decode($response, true);

        if ($httpCode === 200 && isset($decoded['ok']) && $decoded['ok'] === true) {
            return [
                'success'  => true,
                'response' => $decoded,
                'error'    => null,
            ];
        }

        $errorMsg = $decoded['description'] ?? 'Unknown Telegram API error (HTTP ' . $httpCode . ')';
        return [
            'success'  => false,
            'response' => $decoded,
            'error'    => $errorMsg,
        ];
    }
}
