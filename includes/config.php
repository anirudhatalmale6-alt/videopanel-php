<?php
/**
 * Site Configuration
 */

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Session settings
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');

// Site settings
define('SITE_NAME', 'VideoPanel');
define('SITE_TAGLINE', 'Premium Video Collection');
define('SITE_URL', 'http://localhost:8080'); // Change in production
define('BASE_PATH', dirname(__DIR__));

// Database configuration
// Set DB_DRIVER to 'mysql' or 'sqlite'
define('DB_DRIVER', 'sqlite');

// MySQL settings (used when DB_DRIVER = 'mysql')
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'videopanel');
define('DB_USER', 'videopanel');
define('DB_PASS', 'videopanel_secret');
define('DB_CHARSET', 'utf8mb4');

// SQLite settings (used when DB_DRIVER = 'sqlite')
define('DB_SQLITE_PATH', BASE_PATH . '/data/videopanel.db');

// Upload paths
define('UPLOAD_DIR', BASE_PATH . '/uploads');
define('UPLOAD_VIDEOS', UPLOAD_DIR . '/videos');
define('UPLOAD_THUMBNAILS', UPLOAD_DIR . '/thumbnails');
define('UPLOAD_STARS', UPLOAD_DIR . '/stars');
define('UPLOAD_SITES', UPLOAD_DIR . '/sites');

// Upload URL paths (relative to site root)
define('UPLOAD_VIDEOS_URL', '/uploads/videos');
define('UPLOAD_THUMBNAILS_URL', '/uploads/thumbnails');
define('UPLOAD_STARS_URL', '/uploads/stars');
define('UPLOAD_SITES_URL', '/uploads/sites');

// Pagination
define('VIDEOS_PER_PAGE', 12);
define('ADMIN_PER_PAGE', 20);

// Admin path
define('ADMIN_PATH', '/admin');
