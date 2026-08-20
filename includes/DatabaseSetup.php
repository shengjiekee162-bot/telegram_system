<?php
/**
 * Database Setup - Auto create database & tables via PHP code
 * No phpMyAdmin required
 */

class DatabaseSetup
{
    /**
     * Check if database is already installed
     */
    public static function isInstalled(): bool
    {
        try {
            if (!self::databaseExists()) {
                return false;
            }
            $pdo = self::connectToDatabase();
            $pdo->query('SELECT 1 FROM admins LIMIT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Ensure database is installed (auto-run on first access)
     */
    public static function ensureInstalled(): bool
    {
        if (self::isInstalled()) {
            self::ensureSupportingTables();
            return true;
        }
        return self::install();
    }

    private static function ensureSupportingTables(): void
    {
        $pdo = self::connectToDatabase();
        $statements = self::getTableStatements();
        $pdo->exec($statements[0]);
    }

    /**
     * Full installation: create DB, tables, default admin
     */
    public static function install(): bool
    {
        try {
            $pdo = self::connectToServer();

            $dbName = DB_NAME;
            $pdo->exec(
                "CREATE DATABASE IF NOT EXISTS `{$dbName}`
                 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );

            $pdo->exec("USE `{$dbName}`");

            foreach (self::getTableStatements() as $sql) {
                $pdo->exec($sql);
            }

            self::seedDefaultAdmin($pdo);

            return true;
        } catch (PDOException $e) {
            error_log('Database install failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Connect to MySQL server (without selecting database)
     */
    private static function connectToServer(): PDO
    {
        $dsn = 'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET;
        return new PDO($dsn, DB_USER, DB_PASS, self::pdoOptions());
    }

    /**
     * Connect to specific database
     */
    private static function connectToDatabase(): PDO
    {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        return new PDO($dsn, DB_USER, DB_PASS, self::pdoOptions());
    }

    private static function pdoOptions(): array
    {
        return [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
    }

    /**
     * Check if database exists
     */
    private static function databaseExists(): bool
    {
        try {
            $pdo = self::connectToServer();
            $stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :name');
            $stmt->execute([':name' => DB_NAME]);
            return (bool)$stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Insert default admin if not exists
     */
    private static function seedDefaultAdmin(PDO $pdo): void
    {
        $stmt = $pdo->query('SELECT COUNT(*) FROM admins');
        if ((int)$stmt->fetchColumn() > 0) {
            return;
        }

        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $insert = $pdo->prepare(
            'INSERT INTO admins (username, email, password) VALUES (:username, :email, :password)'
        );
        $insert->execute([
            ':username' => 'admin',
            ':email'    => 'admin@example.com',
            ':password' => $password,
        ]);
    }

    /**
     * All CREATE TABLE statements
     */
    private static function getTableStatements(): array
    {
        return [
            // Application settings (keeps secrets out of source files)
            "CREATE TABLE IF NOT EXISTS app_settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT NOT NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Admins table
            "CREATE TABLE IF NOT EXISTS admins (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(100) NOT NULL UNIQUE,
                email VARCHAR(255) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                reset_token VARCHAR(64) DEFAULT NULL,
                reset_expires DATETIME DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Telegram users (recipients)
            "CREATE TABLE IF NOT EXISTS users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                chat_id VARCHAR(50) NOT NULL UNIQUE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Reminders
            "CREATE TABLE IF NOT EXISTS reminders (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                scheduled_time DATETIME NOT NULL,
                status ENUM('pending', 'sent', 'failed', 'partial') DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_scheduled_status (scheduled_time, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Reminder messages
            "CREATE TABLE IF NOT EXISTS reminder_messages (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reminder_id INT UNSIGNED NOT NULL,
                message_text TEXT NOT NULL,
                sort_order INT UNSIGNED NOT NULL DEFAULT 1,
                FOREIGN KEY (reminder_id) REFERENCES reminders(id) ON DELETE CASCADE,
                INDEX idx_reminder_order (reminder_id, sort_order)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Reminder recipients
            "CREATE TABLE IF NOT EXISTS reminder_recipients (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reminder_id INT UNSIGNED NOT NULL,
                chat_id VARCHAR(50) NOT NULL,
                FOREIGN KEY (reminder_id) REFERENCES reminders(id) ON DELETE CASCADE,
                UNIQUE KEY uk_reminder_chat (reminder_id, chat_id),
                INDEX idx_chat_id (chat_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Message delivery logs
            "CREATE TABLE IF NOT EXISTS message_logs (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reminder_id INT UNSIGNED NOT NULL,
                chat_id VARCHAR(50) NOT NULL,
                message_text TEXT NOT NULL,
                status ENUM('sent', 'failed') NOT NULL,
                error_message TEXT DEFAULT NULL,
                sent_time DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (reminder_id) REFERENCES reminders(id) ON DELETE CASCADE,
                INDEX idx_reminder_id (reminder_id),
                INDEX idx_status (status),
                INDEX idx_sent_time (sent_time)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
    }
}
