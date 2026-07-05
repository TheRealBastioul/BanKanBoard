<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/email.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired or the form was submitted incorrectly. Reload the page and try again.';
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    if (empty($errors) && (empty($username) || empty($password))) {
        $errors[] = 'Enter your username and password.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_pdo_connection();

            // Lockout check counts failed attempts for this username within the lockout window.
            // A successful login is never counted here, so the window naturally clears once
            // enough time passes with no more failures, no separate reset step needed.
            $lockoutStmt = $pdo->prepare(
                'SELECT COUNT(*) AS attempt_count FROM login_attempts
                 WHERE username_attempted = ? AND success = 0
                 AND created_at > (NOW() - INTERVAL ' . (int)LOGIN_LOCKOUT_MINUTES . ' MINUTE)'
            );
            $lockoutStmt->execute([$username]);
            $lockoutRow = $lockoutStmt->fetch();

            if ($lockoutRow['attempt_count'] >= LOGIN_MAX_ATTEMPTS) {
                $errors[] = 'Too many failed attempts. Try again in ' . LOGIN_LOCKOUT_MINUTES . ' minutes.';

                $logStmt = $pdo->prepare(
                    'INSERT INTO login_attempts (username_attempted, ip_address, success, failure_reason) VALUES (?, ?, 0, ?)'
                );
                $logStmt->execute([$username, $ipAddress, 'locked_out']);
            } else {
                $userStmt = $pdo->prepare(
                    'SELECT id, password_hash, approval_status, totp_enabled, email FROM cms_users WHERE username = ?'
                );
                $userStmt->execute([$username]);
                $user = $userStmt->fetch();

                $passwordOk = $user && password_verify($password, $user['password_hash']);

                if (!$passwordOk) {
                    $errors[] = 'Incorrect username or password.';

                    $logStmt = $pdo->prepare(
                        'INSERT INTO login_attempts (user_id, username_attempted, ip_address, success, failure_reason) VALUES (?, ?, ?, 0, ?)'
                    );
                    $logStmt->execute([$user['id'] ?? null, $username, $ipAddress, 'bad_credentials']);

                } elseif ($user['approval_status'] !== 'approved') {
                    $errors[] = 'Your account has not been approved yet.';

                    $logStmt = $pdo->prepare(
                        'INSERT INTO login_attempts (user_id, username_attempted, ip_address, success, failure_reason) VALUES (?, ?, ?, 0, ?)'
                    );
                    $logStmt->execute([$user['id'], $username, $ipAddress, 'not_approved']);

                } else {
                    // Correct password, approved account. Log success and figure out what step comes next.
                    $logStmt = $pdo->prepare(
                        'INSERT INTO login_attempts (user_id, username_attempted, ip_address, success) VALUES (?, ?, ?, 1)'
                    );
                    $logStmt->execute([$user['id'], $username, $ipAddress]);

                    $_SESSION['pending_user_id'] = $user['id'];

                    if (!$user['totp_enabled']) {
                        if (empty($user['email'])) {
                            $errors[] = 'Your account has no email on file. Contact an administrator.';
                        } else {
                            send_verification_code($user['id'], $user['email']);
                            header('Location: verify_email.php');
                            exit;
                        }
                    } else {
                        $skipTotp = false;
                        $cookieToken = $_COOKIE['trusted_device_token'] ?? '';

                        if (!empty($cookieToken)) {
                            $tokenHash = hash_hmac('sha256', $cookieToken, SESSION_SECRET);

                            $deviceStmt = $pdo->prepare(
                                'SELECT id FROM trusted_devices
                                 WHERE user_id = ? AND device_token_hash = ? AND expires_at > NOW()'
                            );
                            $deviceStmt->execute([$user['id'], $tokenHash]);

                            if ($deviceStmt->fetch()) {
                                $skipTotp = true;
                            }
                        }

                        if ($skipTotp) {
                            unset($_SESSION['pending_user_id']);
                            $_SESSION['user_id'] = $user['id'];
                            header('Location: dashboard.php');
                            exit;
                        } else {
                            header('Location: verify_totp.php');
                            exit;
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            $errors[] = 'Something went wrong. Try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Log in</title>
</head>
<body>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
<?php endforeach; ?>

<form method="post">
    <?php echo csrf_field(); ?>

    <label>Username</label><br>
    <input type="text" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" required><br>

    <label>Password</label><br>
    <input type="password" name="password" required><br>

    <button type="submit">Log in</button>
</form>

</body>
</html>