# Deployment Guide

This guide explains how to deploy the blog project to a production server.

## Prerequisites

- SSH access to your server
- rsync installed on your local machine
- PHP 8.1+ on the server
- Composer installed on the server (or upload vendor directory)

## Configuration

1. Copy the deployment config template:

```bash
cp scripts/deploy.env.example scripts/deploy.env
```

2. Edit `scripts/deploy.env` with your server details:

```
PROD_USER=your_username
PROD_HOST=your_host
PROD_PATH=/path/to/deployment
PROD_SSH_KEY=~/.ssh/your_key
PROD_WEBSITE_URL=your_domain.com
```

## Deployment Commands

### Deploy Everything

```bash
pnpm run deploy:all
```

Deploys both the frontend (PWA) and API.

### Deploy Frontend Only

```bash
pnpm run deploy:pwa
```

### Deploy API Only

```bash
pnpm run deploy:api
```

### Deploy API with Vendor Directory

```bash
pnpm run deploy:api:vendor
```

Use this if Composer is not available on the server.

## Server Setup

### 1. Install PHP Dependencies

If Composer is available on the server:

```bash
cd /path/to/deployment/api
composer install --no-dev --optimize-autoloader
```

Otherwise, use `deploy:api:vendor` to upload the vendor directory.

### 2. Set Permissions

```bash
chmod 755 /path/to/deployment/api
chmod 644 /path/to/deployment/api/*.php
chmod 600 /path/to/deployment/api/config.php
chmod -R 775 /path/to/deployment/api/cache
chmod -R 775 /path/to/deployment/api/logs
```

### 3. Configure API

Update `api/config.php` with your production settings:

- Telegram bot token
- Chat IDs
- Allowed origins

### 4. Web Server Configuration

Ensure your web server is configured to:

- Serve static files from the deployment directory
- Execute PHP files in the `/api/` directory
- Handle CORS headers properly

## Verification

After deployment, verify:

1. Frontend is accessible: `https://your-domain.com`
2. API dashboard: `https://your-domain.com/api/`
3. Form submission: Test the contact form
4. Image processing: Test image API endpoint

## Troubleshooting

### Permission Errors

Ensure directories have correct permissions:

- Directories: 755
- PHP files: 644
- Config file: 600
- Cache/Logs: 775

### API Not Working

- Check PHP version (8.1+)
- Verify GD or Imagick extension is installed
- Check error logs in `api/logs/`
- Verify Composer dependencies are installed

### CORS Errors

- Update `ALLOWED_ORIGINS` in `api/config.php`
- Ensure your domain is included in the list

## Maintenance

- Monitor log files regularly: `api/logs/api-requests.log` and `api/logs/image-processing.log`
- Clean up expired cache files periodically
- Update dependencies regularly
