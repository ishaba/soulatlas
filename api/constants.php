<?php
/**
 * API Constants - Following DRY principles
 */

// Form validation constants
define('MESSAGE_MAX_LENGTH', 600);

// Base configuration
define('ASTRO_DEV_PORT', 4321);
define('API_DEV_PORT', 8085);
define('PRODUCTION_DOMAIN', 'your-domain.com'); // Update with your domain

// Computed URL constants (built from base config)
define('DEV_ASTRO_URL', 'http://localhost:' . ASTRO_DEV_PORT);
define('DEV_API_URL', 'http://localhost:' . API_DEV_PORT);
define('PRODUCTION_URL', 'https://' . PRODUCTION_DOMAIN);

// API endpoint constants
define('SUBMIT_FORM_ENDPOINT', '/api/submit-form.php');
?>

