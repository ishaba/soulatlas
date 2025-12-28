# Blog Project - Astro Blog with PHP API Backend

A modern blog website built with Astro.js and PHP API backend for image processing and contact form handling.

## Features

- **Astro.js Frontend**: Static site generation with excellent performance
- **Blog System**: Markdown-based blog with content collections
- **Image Processing API**: On-the-fly WebP conversion and resizing
- **Contact Forms**: Form submission with Telegram integration
- **Deployment**: Automated deployment script for both frontend and API

## Project Structure

```
blog-project/
├── api/                    # PHP API backend
│   ├── images.php         # Image processing endpoint
│   ├── submit-form.php    # Form submission handler
│   ├── config.php         # Configuration (Telegram, CORS)
│   ├── constants.php      # API constants
│   ├── image-config.php  # Image processing config
│   └── composer.json      # PHP dependencies
├── src/
│   ├── components/        # Astro components
│   ├── content/           # Blog content collections
│   ├── pages/             # File-based routing
│   └── lib/               # Utilities and constants
├── scripts/
│   ├── deploy.js          # Deployment script
│   └── deploy.env.example # Deployment config template
└── docs/                  # Documentation
```

## Getting Started

### Prerequisites

- Node.js (LTS version)
- pnpm (package manager)
- PHP 8.1+ with GD or Imagick extension
- Composer (for PHP dependencies)

### Installation

1. Install Node.js dependencies:

```bash
pnpm install
```

2. Install PHP dependencies:

```bash
cd api
composer install
```

3. Configure API:

   - Copy `api/config.php` and update with your Telegram bot token and chat IDs
   - Update `api/constants.php` with your domain

4. Configure deployment (optional):
   - Copy `scripts/deploy.env.example` to `scripts/deploy.env`
   - Update with your deployment credentials

## Development

### Frontend Development

```bash
pnpm dev
```

Starts the Astro dev server at `http://localhost:4321`

### API Development

```bash
pnpm run api:dev
```

Starts the PHP development server at `http://localhost:8085`

## Building

```bash
pnpm build
```

Builds the site to `dist/` directory.

## Deployment

### Deploy Everything

```bash
pnpm run deploy:all
```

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

## API Endpoints

### Image Processing

- **Endpoint**: `/api/images.php`
- **Methods**: GET, POST
- **Parameters**: `url`, `w`, `h`, `mode`, `q`, `bg`, `pos`

See [docs/README-images.md](docs/README-images.md) for detailed documentation.

### Form Submission

- **Endpoint**: `/api/submit-form.php`
- **Method**: POST
- **Content-Type**: application/json

See [docs/API-README.md](docs/API-README.md) for detailed documentation.

## Documentation

- [API Documentation](docs/API-README.md)
- [Image Processing API](docs/README-images.md)
- [Deployment Guide](docs/DEPLOYMENT.md)

## License

MIT
