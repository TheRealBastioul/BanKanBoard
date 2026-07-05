<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/email.php';

if (empty($_SESSION['pending_user_id'])) {
    header('Location: login.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired or the form was submitted incorrectly. Reload the page and try again.';
    }

    $code = trim($_POST['code'] ?? '');

    if (empty($errors) && empty($code)) {
        $errors[] = 'Enter the code sent to your email.';
    }

    if (empty($errors)) {
        $userId = $_SESSION['pending_user_id'];

        if (verify_code($userId, $code)) {
            $_SESSION['email_verified_this_session'] = true;
            header('Location: totp_setup.php');
            exit;
        } else {
            $errors[] = 'That code is incorrect or expired.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Verify your email</title>
</head>
<body>

<p>Check the local email log file, or your inbox once real email sending is turned on, for a 6 digit code.</p>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
<?php endforeach; ?>

<form method="post">
    <?php echo csrf_field(); ?>

    <label>Verification code</label><br>
    <input type="text" name="code" maxlength="6" required autofocus><br>

    <button type="submit">Verify</button>
</form>

</body>
</html>
