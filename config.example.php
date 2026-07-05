<?php
// Copy this file to config.php and fill in your own values.
// config.php must never be committed to git. It is listed in .gitignore.

// Database connection
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name_here');
define('DB_USER', 'your_database_user_here');
define('DB_PASS', 'your_database_password_here');
define('DB_CHARSET', 'utf8mb4');

// Session security
// Generate a random 32+ character string for this, do not reuse it anywhere else.
define('SESSION_SECRET', 'change_this_to_a_random_string');

// Whoever registers with this exact value in the setup key field becomes the site owner
// automatically, bypassing the normal pending approval queue. Generate your own random
// string, use it once to create your own account, then treat it as compromised and
// change it, since it will have been typed into a web form at least once.
define('SITE_OWNER_SETUP_KEY', 'change_this_to_a_random_string_too');

// Minimum password length for new accounts, no forced complexity rules
define('PASSWORD_MIN_LENGTH', 12);

// Email sending toggle. False during local testing writes verification codes to a
// log file instead of actually sending mail, since local Docker cannot send real email
// without extra setup you do not need yet. Set true once real mail sending is configured.
define('EMAIL_SENDING_ENABLED', false);
define('EMAIL_FROM_ADDRESS', 'no-reply@yourdomain.com');
define('EMAIL_LOG_FILE', __DIR__ . '/email_log.txt');
define('VERIFICATION_CODE_EXPIRY_MINUTES', 15);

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
