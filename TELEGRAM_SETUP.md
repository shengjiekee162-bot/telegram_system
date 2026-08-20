# Telegram Bot Setup Guide (BotFather)

This guide walks you through creating a Telegram bot and obtaining the credentials needed for the Reminder Management System.

---

## Step 1: Create a Bot with BotFather

1. Open Telegram and search for **@BotFather**
2. Start a chat and send: `/newbot`
3. BotFather will ask for a **display name** (e.g., "My Reminder Bot")
4. Then ask for a **username** — must end in `bot` (e.g., `my_reminder_bot`)
5. BotFather replies with your **Bot Token**:

```
Done! Congratulations on your new bot.
...
Use this token to access the HTTP API:
1234567890:ABCdefGHIjklMNOpqrsTUVwxyz123456789
```

6. Copy this token and paste it into `config/telegram.php`:

```php
define('TELEGRAM_BOT_TOKEN', '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz123456789');
```

---

## Step 2: Get Your Chat ID

Each recipient needs a **chat_id**. Users must start your bot first.

### Method A: Using getUpdates API (Easiest)

1. Ask the user to open Telegram and search for your bot username
2. User clicks **Start** or sends any message (e.g., "hello")
3. In your browser, visit:

```
https://api.telegram.org/bot<YOUR_BOT_TOKEN>/getUpdates
```

Replace `<YOUR_BOT_TOKEN>` with your actual token.

4. Look for the response JSON:

```json
{
  "ok": true,
  "result": [
    {
      "update_id": 123456789,
      "message": {
        "message_id": 1,
        "from": {
          "id": 987654321,
          "first_name": "John"
        },
        "chat": {
          "id": 987654321,
          "first_name": "John",
          "type": "private"
        },
        "text": "/start"
      }
    }
  ]
}
```

5. The **chat.id** value (`987654321`) is the chat_id to use in the system.

### Method B: Using @userinfobot

1. User forwards any message to **@userinfobot**
2. Bot replies with the user's ID
3. Use that numeric ID as chat_id

### Method C: Group Chat ID

For group reminders:

1. Add your bot to the group
2. Send a message in the group
3. Call getUpdates — group chat IDs are negative numbers (e.g., `-1001234567890`)

---

## Step 3: Add Users in the Admin Panel

1. Login to the Reminder Management System
2. Go to **Telegram Users** → **Add User**
3. Enter:
   - **Name:** Display name (e.g., "John Doe")
   - **Chat ID:** The numeric ID from Step 2
4. Save

Repeat for each recipient.

---

## Step 4: Test the Bot

### Quick API Test

Send a test message via browser or curl:

```bash
curl -X POST "https://api.telegram.org/bot<TOKEN>/sendMessage" \
  -d "chat_id=<CHAT_ID>" \
  -d "text=Hello from Reminder Bot!"
```

Expected response:

```json
{"ok": true, "result": { ... }}
```

### Test via the System

1. Create a reminder scheduled 1–2 minutes from now
2. Add one message: "Test reminder from system"
3. Select your test user as recipient
4. Save and wait for the cron job to run
5. Check **Message Logs** for delivery status

---

## Step 5: Bot Settings (Optional)

Use BotFather commands to customize your bot:

| Command | Description |
|---------|-------------|
| `/setdescription` | Set bot description shown in profile |
| `/setabouttext` | Set about text |
| `/setuserpic` | Upload bot profile picture |
| `/setcommands` | Set command menu |

Example commands to set:
```
start - Start receiving reminders
help - Get help information
```

---

## Important Notes

### Users Must Start the Bot

Telegram bots cannot message users who haven't initiated contact. Each recipient must:
1. Find your bot in Telegram
2. Click **Start** or send `/start`

If you get error `"Forbidden: bot can't initiate conversation with a user"`, the user hasn't started the bot yet.

### Rate Limits

Telegram limits bots to approximately:
- **30 messages per second** to different chats
- **1 message per second** to the same chat

The system uses a **2-second delay** between messages (configurable in `config/app.php` via `MESSAGE_DELAY_SECONDS`).

### Privacy Mode (Groups)

If using the bot in groups, you may need to disable privacy mode:

1. Message @BotFather: `/mybots`
2. Select your bot → **Bot Settings** → **Group Privacy** → **Turn off**

---

## Troubleshooting

| Error | Cause | Solution |
|-------|-------|----------|
| `Unauthorized` | Invalid bot token | Re-copy token from BotFather |
| `Bad Request: chat not found` | Wrong chat_id | Verify chat_id via getUpdates |
| `Forbidden: bot can't initiate...` | User hasn't started bot | User must click Start on the bot |
| `Too Many Requests` | Rate limit hit | Increase MESSAGE_DELAY_SECONDS |
| No messages in getUpdates | Bot hasn't received messages | User must message the bot first |

---

## Security

- **Never share** your bot token publicly
- If token is leaked, revoke it via BotFather: `/revoke`
- Store token only in `config/telegram.php` on the server
- Do not commit token to version control

---

## Quick Reference

| Item | Where to Find |
|------|---------------|
| Bot Token | @BotFather after `/newbot` |
| Chat ID | getUpdates API or @userinfobot |
| Bot Username | Ends with `bot` (e.g., `@my_reminder_bot`) |
| Config File | `config/telegram.php` |
