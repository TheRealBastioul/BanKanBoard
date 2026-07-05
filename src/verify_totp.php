<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/totp.php';

if (empty($_SESSION['pending_user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['pending_user_id'];
$pdo = get_pdo_connection();

$userStmt = $pdo->prepare('SELECT totp_secret, totp_enabled FROM cms_users WHERE id = ?');
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

if (!$user || !$user['totp_enabled']) {
    header('Location: login.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Reload the page and try again.';
    }

    $code = trim($_POST['code'] ?? '');
    $rememberDevice = isset($_POST['remember_device']);

    if (empty($errors)) {
        if (totp_verify_code($user['totp_secret'], $code)) {

            unset($_SESSION['pending_user_id']);
            $_SESSION['user_id'] = $userId;

            if ($rememberDevice) {
                $deviceToken = bin2hex(random_bytes(32));
                $tokenHash = hash_hmac('sha256', $deviceToken, SESSION_SECRET);
                $expiresAt = date('Y-m-d H:i:s', strtotime('+' . TRUSTED_DEVICE_DAYS . ' days'));

                $insertDevice = $pdo->prepare(
                    'INSERT INTO trusted_devices (user_id, device_token_hash, expires_at) VALUES (?, ?, ?)'
                );
                $insertDevice->execute([$userId, $tokenHash, $expiresAt]);

                setcookie(
                    'trusted_device_token',
                    $deviceToken,
                    [
                        'expires' => strtotime('+' . TRUSTED_DEVICE_DAYS . ' days'),
                        'path' => '/',
                        'secure' => true,
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]
                );
            }

            header('Location: dashboard.php');
            exit;
        } else {
            $errors[] = 'That code is incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Enter your authentication code</title>
</head>
<body>

<h1>Enter your authentication code</h1>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
<?php endforeach; ?>

<form method="post">
    <?php echo csrf_field(); ?>

    <label>6 digit code from your app</label><br>
    <input type="text" name="code" maxlength="6" required autofocus><br>

    <label>
        <input type="checkbox" name="remember_device">
        Remember this device for <?php echo (int)TRUSTED_DEVICE_DAYS; ?> days
    </label><br>

    <button type="submit">Verify</button>
</form>

</body>
</html>
