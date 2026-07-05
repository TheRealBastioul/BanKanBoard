<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/totp.php';

if (empty($_SESSION['pending_user_id']) || empty($_SESSION['email_verified_this_session'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['pending_user_id'];
$errors = [];

$pdo = get_pdo_connection();
$userStmt = $pdo->prepare('SELECT username FROM cms_users WHERE id = ?');
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

if (!$user) {
    header('Location: login.php');
    exit;
}

// Generate the secret once per enrollment attempt and hold it in session until confirmed,
// so reloading this page does not invalidate a QR code already scanned into an app.
if (empty($_SESSION['pending_totp_secret'])) {
    $_SESSION['pending_totp_secret'] = totp_generate_secret();
}
$secret = $_SESSION['pending_totp_secret'];
$provisioningUri = totp_get_provisioning_uri($secret, $user['username']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired or the form was submitted incorrectly. Reload the page and try again.';
    }

    $code = trim($_POST['code'] ?? '');

    if (empty($errors)) {
        if (totp_verify_code($secret, $code)) {
            $updateStmt = $pdo->prepare('UPDATE cms_users SET totp_secret = ?, totp_enabled = 1, email_verified = 1 WHERE id = ?');
            $updateStmt->execute([$secret, $userId]);

            unset($_SESSION['pending_totp_secret']);
            unset($_SESSION['pending_user_id']);
            unset($_SESSION['email_verified_this_session']);
            $_SESSION['user_id'] = $userId;

            header('Location: dashboard.php');
            exit;
        } else {
            $errors[] = 'That code is incorrect. Make sure your authenticator app clock is correct and try the current code.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Set up two factor authentication</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>

<p>Scan this code with Google Authenticator, Authy, or any TOTP app.</p>

<div id="qrcode"></div>

<p>Or enter this key manually: <code><?php echo htmlspecialchars($secret); ?></code></p>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
<?php endforeach; ?>

<form method="post">
    <?php echo csrf_field(); ?>

    <label>Enter the 6 digit code from your app</label><br>
    <input type="text" name="code" maxlength="6" required autofocus><br>

    <button type="submit">Confirm</button>
</form>

<script>
new QRCode(document.getElementById("qrcode"), {
    text: <?php echo json_encode($provisioningUri); ?>,
    width: 200,
    height: 200,
    colorDark: "#000000",
    colorLight: "#ffffff"
});
</script>

</body>
</html>
