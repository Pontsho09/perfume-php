<?php
/**
 * Essence PHP Application Configuration
 */

// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3307');
define('DB_NAME', getenv('DB_NAME') ?: 'essence_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Application Configuration
define('APP_NAME', 'Essence Luxury Perfumes');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost:8000');
define('APP_DEBUG', filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN) ?: true);
define('APP_ENV', getenv('APP_ENV') ?: 'development');

// Session Configuration
define('SESSION_LIFETIME', 120); // minutes
define('SESSION_NAME', 'essence_session');

// JWT-like Token Configuration
define('TOKEN_SECRET', getenv('TOKEN_SECRET') ?: 'your-secret-key-change-in-production');
define('ACCESS_TOKEN_LIFETIME', 3600); // 1 hour in seconds
define('REFRESH_TOKEN_LIFETIME', 604800); // 7 days in seconds

// Email Configuration
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_ENCRYPTION', 'tls');
define('MAIL_FROM_ADDRESS', getenv('MAIL_FROM_ADDRESS') ?: 'noreply@essence.com');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'Essence Perfumes');

// File Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_DOCUMENT_TYPES', ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);

// Payment Configuration
define('DEVELOPER_EMAIL', getenv('DEVELOPER_EMAIL') ?: 'pontshokganakga863@gmail.com');
define('DEVELOPER_COMMISSION', 0.05); // 5%

// Google OAuth Configuration (optional)
define('GOOGLE_OAUTH_CLIENT_ID', getenv('GOOGLE_OAUTH_CLIENT_ID') ?: '');
define('GOOGLE_OAUTH_CLIENT_SECRET', getenv('GOOGLE_OAUTH_CLIENT_SECRET') ?: '');
define('GOOGLE_OAUTH_REDIRECT_URI', APP_URL . '/api/auth/callback');

// CORS Configuration
define('CORS_ALLOWED_ORIGINS', [
    'http://localhost:3000',
    'http://127.0.0.1:3000',
    'http://localhost:5173',
    'http://127.0.0.1:5173',
    'http://localhost:8000',
    'http://127.0.0.1:8000',
]);

// Timezone
date_default_timezone_set('UTC');

// Error Reporting
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Session Start
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    
    // Configure session cookie for localhost development
    $sessionCookieParams = [
        'lifetime' => SESSION_LIFETIME * 60,
        'path' => '/',
        'domain' => '', // Empty for current domain
        'secure' => false, // Set to true for HTTPS only
        'httponly' => true,
        'samesite' => 'Lax'
    ];
    session_set_cookie_params($sessionCookieParams);
    
    session_start();
}
