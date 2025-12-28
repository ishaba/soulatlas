# Contact Form API Setup

This PHP API handles form submissions from your Astro website and sends them to Telegram using a bot.

## Development Server

The API includes a built-in PHP development server for testing:

```bash
# From project root
pnpm run api:dev

# Or from api/ directory
cd api && php -S localhost:8085 index.php
```

The server will be available at `http://localhost:8085` and handles:

- `/api/submit-form.php` - API endpoint for form submissions
- `/api/index.php` - API dashboard/info

## Setup Instructions

### 1. Configure Telegram Bot

1. **Create a Telegram Bot:**

   - Message [@BotFather](https://t.me/BotFather) on Telegram
   - Send `/newbot` and follow the instructions
   - Save your bot token

2. **Get Chat ID:**
   - Add your bot to a group or start a private chat
   - Send a test message to the bot
   - Visit: `https://api.telegram.org/bot{YOUR_BOT_TOKEN}/getUpdates`
   - Find the `"chat":{"id": NUMBER}` in the response
   - For groups, the ID will be negative (e.g., `-1001234567890`)

### 2. Configure PHP Files

1. **Update `api/config.php`:**

   ```php
   // Replace with your actual bot token
   define('TELEGRAM_BOT_TOKEN', 'your_actual_bot_token_here');

   // Replace with your actual chat IDs
   define('CHAT_IDS', [
       'main' => '-1001234567890',  // Your main chat/group ID
       'backup' => '-1009876543210', // Optional backup chat
   ]);

   // Add your website domains
   define('ALLOWED_ORIGINS', [
       'https://your-domain.com',
       'https://www.your-domain.com',
       'http://localhost:4321', // Keep for development
   ]);
   ```

2. **Update `api/constants.php`:**
   ```php
   define('PRODUCTION_DOMAIN', 'your-domain.com');
   ```

### 3. Server Requirements

- **PHP 8.1+** with the following extensions:

  - `json`
  - `curl` or `file_get_contents` with URL support
  - `file` functions for logging

- **Directory Permissions:**
  ```bash
  chmod 755 api/
  chmod 644 api/*.php
  chmod 600 api/config.php  # Keep config secure
  mkdir -p api/logs api/cache/images api/cache/rate-limit
  chmod 755 api/logs api/cache
  ```

### 4. Install PHP Dependencies

```bash
cd api
composer install
```

## API Endpoint

### POST /api/submit-form.php

**Request Format:**

```json
{
  "name": "User Name",
  "contactMethod": "telegram|whatsapp|phone|email",
  "contactDetails": "Contact info",
  "message": "Message text",
  "program": "Optional topic",
  "pageUrl": "Source page URL",
  "utmTags": { "utm_source": "...", "utm_medium": "..." }
}
```

**Response Format:**

```json
{
  "status": "success|error",
  "message": "Response message",
  "messageId": 123,
  "errors": ["validation errors if any"]
}
```

## Features

- CORS protection with allowed origins whitelist
- Form validation (name, contact method, contact details, message)
- Contact method support: telegram, whatsapp, phone, email
- Telegram bot integration with HTML formatting
- Multiple chat ID support (main + backup)
- Development mode detection (skips Telegram if no bot token)
- Request/response logging
- UTM tag tracking
- Page URL tracking

## Testing

Test the API endpoint:

```bash
curl -X POST http://localhost:8085/api/submit-form.php \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "contactMethod": "telegram",
    "contactDetails": "@testuser",
    "message": "Test message from API"
  }'
```

## Logging

All requests and responses are logged to `api/logs/api-requests.log` in JSON format.

## Security

- Keep `api/config.php` secure (chmod 600)
- Don't commit sensitive data to version control
- Use `.gitignore` to exclude config files
- Monitor log files regularly
