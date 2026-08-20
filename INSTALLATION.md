# Installation Guide

Step-by-step guide to install the Telegram Reminder Management System on XAMPP (local) or cPanel (shared hosting).

---

## Part 1: Local Installation (XAMPP)

### Step 1: Copy Project Files

1. Copy the entire `telegram` folder to `C:\xampp\htdocs\telegram`
2. Ensure Apache and MySQL are running in XAMPP Control Panel

### Step 2: Auto-create Database (No phpMyAdmin)

**Option A — Automatic (Recommended)**

1. Ensure MySQL credentials in `config/database.php` are correct
2. Visit: `http://localhost/telegram`
3. The system will automatically create the database and all tables

**Option B — Manual install page**

Visit: `http://localhost/telegram/install.php` and click **Install Database**

> You can still import `database/schema.sql` via phpMyAdmin if preferred (optional)

### Step 3: Configure Database

Edit `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'telegram_reminder');
define('DB_USER', 'root');
define('DB_PASS', '');  // Your MySQL password
```

### Step 4: Configure Application

Edit `config/app.php`:

```php
define('APP_URL', 'http://localhost/telegram');
define('CRON_SECRET', 'your_random_secret_key_here');  // Change this!
define('APP_TIMEZONE', 'Asia/Kuala_Lumpur');  // Your timezone
```

### Step 5: Configure Telegram Bot

Edit `config/telegram.php`:

```php
define('TELEGRAM_BOT_TOKEN', '123456789:ABCdefGHIjklMNOpqrsTUVwxyz');
```

See [TELEGRAM_SETUP.md](TELEGRAM_SETUP.md) for how to get a bot token.

### Step 6: Access the System

1. Open browser: `http://localhost/telegram`
2. Login with:
   - **Username:** admin
   - **Password:** admin123
3. Change your password immediately

### Step 7: Set Up Cron (Local Testing)

For local testing, run manually:

```bash
php cron/send_reminders.php secret=your_random_secret_key_here
```

Or set up Windows Task Scheduler to run every minute.

---

## Part 2: cPanel Shared Hosting Installation

### Step 1: Upload Files

1. Log in to cPanel
2. Open **File Manager**
3. Navigate to `public_html` (or your subdomain folder)
4. Upload the project as a ZIP and extract, or upload via FTP

Example path: `/home/username/public_html/telegram/`

### Step 2: Create MySQL Database

1. In cPanel, go to **MySQL Databases**
2. Create a new database: `username_telegram`
3. Create a MySQL user with a strong password
4. Add the user to the database with **ALL PRIVILEGES**
5. Note down: database name, username, password

### Step 3: Import Database Schema

1. Open **phpMyAdmin** in cPanel
2. Select your new database
3. Click **Import** → choose `database/schema.sql` → **Go**

### Step 4: Update Configuration Files

Edit via File Manager or FTP:

**config/database.php:**
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'username_telegram');
define('DB_USER', 'username_dbuser');
define('DB_PASS', 'your_db_password');
```

**config/app.php:**
```php
define('APP_URL', 'https://yourdomain.com/telegram');
define('CRON_SECRET', 'generate_a_long_random_string');
define('APP_TIMEZONE', 'Asia/Kuala_Lumpur');
```

**config/telegram.php:**
```php
define('TELEGRAM_BOT_TOKEN', 'your_bot_token_from_botfather');
```

### Step 5: Set File Permissions

Ensure these are writable if needed:
- No special permissions required for basic operation
- Cron lock file uses system temp directory

### Step 6: Set Up Cron Job

1. In cPanel, go to **Cron Jobs**
2. Add a new cron job:

**Option A — PHP CLI (recommended):**
```
* * * * * /usr/bin/php /home/username/public_html/telegram/cron/send_reminders.php secret=YOUR_CRON_SECRET
```

**Option B — wget/curl:**
```
* * * * * wget -q -O /dev/null "https://yourdomain.com/telegram/cron/send_reminders.php?secret=YOUR_CRON_SECRET"
```

Replace:
- `username` with your cPanel username
- `YOUR_CRON_SECRET` with the value from `config/app.php`

### Step 7: Verify Installation

1. Visit `https://yourdomain.com/telegram`
2. Login with admin / admin123
3. Add a Telegram user with a valid chat_id
4. Create a test reminder scheduled 2 minutes from now
5. Wait for cron to run and check message logs

---

## Part 3: Post-Installation Checklist

- [ ] Changed default admin password
- [ ] Updated admin email in database (for forgot password)
- [ ] Set unique CRON_SECRET
- [ ] Configured Telegram bot token
- [ ] Cron job running every 1 minute
- [ ] Added at least one Telegram user
- [ ] Tested a reminder send successfully
- [ ] Verified message logs appear correctly

---

## Troubleshooting

### "Database connection failed"
- Verify DB credentials in `config/database.php`
- Ensure MySQL service is running
- Check database name includes cPanel prefix (e.g., `username_dbname`)

### "Telegram bot token is not configured"
- Set `TELEGRAM_BOT_TOKEN` in `config/telegram.php`
- Token format: `123456789:ABCdefGHIjklMNOpqrsTUVwxyz`

### Reminders not sending
- Verify cron job is active (check cPanel Cron Jobs log)
- Run cron manually to test: `php cron/send_reminders.php secret=YOUR_SECRET`
- Ensure reminder status is `pending` and scheduled_time is in the past
- Check chat_id is correct and user has started the bot

### "Forbidden" when accessing cron URL
- Include `?secret=YOUR_CRON_SECRET` in the URL
- Secret must match `CRON_SECRET` in `config/app.php`

### Login not working
- Default: admin / admin123
- Reset via phpMyAdmin if needed (generate new hash with PHP `password_hash()`)

### 403 on config/includes folders
- This is intentional security (.htaccess blocks direct access)
- Access the app via `index.php` or `admin/login.php`

---

## Adding More Admins (Optional)

Run in phpMyAdmin or MySQL:

```sql
INSERT INTO admins (username, email, password) VALUES
('newadmin', 'newadmin@example.com', '$2y$10$...');
```

Generate password hash:
```bash
php -r "echo password_hash('YourPassword123', PASSWORD_DEFAULT);"
```

---

## Security Recommendations

1. Change default password immediately
2. Use a strong, unique CRON_SECRET
3. Keep bot token confidential — never commit to public repos
4. Use HTTPS in production
5. Restrict cron access via secret parameter only
6. Regularly review message logs for failed deliveries
