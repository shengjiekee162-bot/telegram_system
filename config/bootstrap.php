<?php
/**
 * Bootstrap - Load all config and core files
 */

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/telegram.php';
require_once __DIR__ . '/../includes/DatabaseSetup.php';

// Auto-create database & tables on first access (no phpMyAdmin needed)
DatabaseSetup::ensureInstalled();

require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/Telegram.php';
