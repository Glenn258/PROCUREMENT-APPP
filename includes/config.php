<?php
/**
 * Database Configuration
 * Sesuaikan dengan setting MySQL Anda
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'procurement_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Kosongkan jika tidak ada password (default Laragon)
define('DB_CHARSET', 'utf8mb4');

// Application settings
define('APP_NAME', 'Procurement App');
define('APP_URL', 'http://localhost/procurement-appp');

// File upload settings
define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Session settings
define('SESSION_LIFETIME', 3600); // 1 hour in seconds

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
