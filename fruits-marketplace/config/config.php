<?php
// Error Reporting
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', ROOT_PATH . '/logs/php_errors.log');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'fruits_marketplace');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATION', 'utf8mb4_unicode_ci');

// Application Configuration
define('BASE_URL', 'http://localhost/fruits-marketplace');
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('APP_NAME', 'FreshFruits Market');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development'); // development, staging, production

// Security Configuration
define('PASSWORD_MIN_LENGTH', 12);
define('PASSWORD_MAX_LENGTH', 128);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 600); 
define('SESSION_TIMEOUT', 1800);
define('SESSION_REGENERATE_TIME', 300); 
define('PASSWORD_EXPIRY_DAYS', 90);
define('PASSWORD_HISTORY_COUNT', 5);
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hour
define('ENCRYPTION_METHOD', 'AES-256-CBC');
define('ENCRYPTION_KEY', 'your-32-char-encryption-key-here-change-me'); // Change this!
define('ENCRYPTION_IV', 'your-16-char-iv-here'); // Change this!

// File Upload Configuration
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg',
    'image/jpg',
    'image/png',
    'image/gif',
    'image/webp'
]);
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');
define('MAX_IMAGE_WIDTH', 1200);
define('MAX_IMAGE_HEIGHT', 1200);
define('IMAGE_QUALITY', 80);

// Email Configuration (for future use)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-password');
define('SMTP_FROM', 'noreply@freshfruits.com');
define('SMTP_FROM_NAME', 'FreshFruits Market');

// Rate Limiting Configuration
define('RATE_LIMIT_REQUESTS', 100); // requests per hour
define('RATE_LIMIT_TIME', 3600); // 1 hour

// Logging Configuration
define('LOG_PATH', ROOT_PATH . '/logs/');
define('LOG_LEVEL', 'DEBUG'); // DEBUG, INFO, WARNING, ERROR
define('AUDIT_LOG_ENABLED', true);
define('SECURITY_LOG_ENABLED', true);

// Feature Flags
define('ENABLE_REGISTRATION', true);
define('ENABLE_EMAIL_VERIFICATION', false);
define('ENABLE_TWO_FACTOR', false);
define('ENABLE_CAPTCHA', false);
define('ENABLE_API', false);

// Timezone
date_default_timezone_set('America/New_York');

// Session Configuration (will be set in init.php)
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_lifetime', 0); // Until browser closes
ini_set('session.gc_maxlifetime', 1800); // 30 minutes
ini_set('session.sid_length', 128);
ini_set('session.sid_bits_per_character', 6);

// Content Security Policy (will be set in headers)
define('CSP_DIRECTIVES', "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: " . BASE_URL . "; font-src 'self'; connect-src 'self'; frame-ancestors 'none';");

// Application Settings
define('ITEMS_PER_PAGE', 20);
define('MAX_CART_ITEMS', 50);
define('ORDER_AUTO_CANCEL_HOURS', 24); // Auto-cancel unpaid orders after 24 hours
define('RETURN_DAYS', 30); // Return window in days
define('SHIPPING_COST', 5.00);
define('TAX_RATE', 0.08); // 8%

// API Keys (for future integrations)
define('GOOGLE_MAPS_API_KEY', '');
define('STRIPE_PUBLIC_KEY', '');
define('STRIPE_SECRET_KEY', '');
define('PAYPAL_CLIENT_ID', '');

// Maintenance Mode
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_ALLOWED_IPS', ['127.0.0.1']);

// Set default headers (will be overridden in init.php)
header('X-Powered-By: FreshFruits Market');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// Create necessary directories if they don't exist
$directories = [
    LOG_PATH,
    UPLOAD_PATH,
    UPLOAD_PATH . 'profile_photos/',
    UPLOAD_PATH . 'product_images/',
    ROOT_PATH . '/cache/'
];

foreach ($directories as $directory) {
    if (!file_exists($directory)) {
        mkdir($directory, 0755, true);
    }
}

// Auto-load helper classes
spl_autoload_register(function ($class_name) {
    $file = ROOT_PATH . '/includes/classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});