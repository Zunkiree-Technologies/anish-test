<?php
/**
 * Prime Tiles API Configuration
 *
 * IMPORTANT: Update these values for your cPanel hosting
 */

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Site Configuration
define('SITE_NAME', 'Prime Tiles');
define('SITE_URL', 'https://primetiles.com'); // Update with your domain
define('API_URL', SITE_URL . '/api');

// JWT Configuration
define('JWT_SECRET', 'your-super-secret-jwt-key-change-this-in-production-make-it-long-and-random');
define('JWT_EXPIRY', 86400 * 7); // 7 days in seconds
define('JWT_ALGORITHM', 'HS256');

// File Upload Configuration
define('UPLOAD_PATH', dirname(__DIR__, 2) . '/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('ALLOWED_DOC_TYPES', ['application/pdf', 'application/zip', 'application/x-zip-compressed']);

// CORS Configuration
define('CORS_ALLOWED_ORIGINS', [
    'http://localhost',
    'http://localhost:3000',
    'http://127.0.0.1',
    SITE_URL
]);

// Pagination
define('DEFAULT_PAGE_SIZE', 12);
define('MAX_PAGE_SIZE', 100);

// Image Sizes (for thumbnails)
define('THUMBNAIL_WIDTH', 400);
define('THUMBNAIL_HEIGHT', 400);

// Email Configuration (for contact form notifications)
define('ADMIN_EMAIL', 'admin@primetiles.com');
define('SMTP_HOST', ''); // Leave empty for PHP mail()
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
