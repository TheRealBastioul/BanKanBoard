<?php
// Copy this file to config.php and fill in your own values.
// config.php must never be committed to git. It is listed in .gitignore.

// Database connection
define('DB_HOST', 'db');
define('DB_NAME', 'kanban_dev');
define('DB_USER', 'kanban_user');
define('DB_PASS', 'kanban_pass');
define('DB_CHARSET', 'utf8mb4');

// Session security
// Generate a random 32+ character string for this, do not reuse it anywhere else.
define('SESSION_SECRET', 'KJyNv46XYM$H5^84q^bTm#&vVxXxieehZ');
define('SITE_OWNER_SETUP_KEY', 'KmVGhbKXxC#U9YUHn*4TjfKCDu7K63Ruv');

define('EMAIL_SENDING_ENABLED', false);
define('EMAIL_FROM_ADDRESS', 'no-reply@yourdomain.com');
define('EMAIL_LOG_FILE', __DIR__ . '/email_log.txt');
define('VERIFICATION_CODE_EXPIRY_MINUTES', 15);

 
// Minimum password length for new accounts, no forced complexity rules
define('PASSWORD_MIN_LENGTH', 12);
// hCaptcha keys, leave blank to disable captcha checks during local testing
define('HCAPTCHA_SITE_KEY', '');
define('HCAPTCHA_SECRET_KEY', '');

// Trusted device cookie lifetime, in days
define('TRUSTED_DEVICE_DAYS', 30);

// Login lockout settings
define('LOGIN_MAX_ATTEMPTS', 3);
define('LOGIN_LOCKOUT_MINUTES', 30);

function get_pdo_connection() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}
