<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/csrf.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired or the form was submitted incorrectly. Reload the page and try again.';
    }

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $setupKey = $_POST['setup_key'] ?? '';

    if (empty($errors)) {
        if (strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Username must be between 3 and 50 characters.';
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username can only contain letters, numbers, and underscores.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
    }

    // hCaptcha verification, skipped only if keys are left blank for local testing.
    // This bypass must not exist in a production deployment, fill in real keys before going live.
    if (empty($errors) && !empty(HCAPTCHA_SECRET_KEY)) {
        $captchaResponse = $_POST['h-captcha-response'] ?? '';
        if (empty($captchaResponse)) {
            $errors[] = 'Captcha verification failed. Try again.';
        } else {
            $verify = curl_init('https://hcaptcha.com/siteverify');
            curl_setopt($verify, CURLOPT_POST, true);
            curl_setopt($verify, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($verify, CURLOPT_POSTFIELDS, http_build_query([
                'secret' => HCAPTCHA_SECRET_KEY,
                'response' => $captchaResponse,
            ]));
            $result = json_decode(curl_exec($verify), true);
            curl_close($verify);
            if (empty($result['success'])) {
                $errors[] = 'Captcha verification failed. Try again.';
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo = get_pdo_connection();

            $stmt = $pdo->prepare('SELECT id FROM cms_users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = 'That username is already taken.';
            }

            $emailStmt = $pdo->prepare('SELECT id FROM cms_users WHERE email = ?');
            $emailStmt->execute([$email]);
            if ($emailStmt->fetch()) {
                $errors[] = 'That email is already registered.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Something went wrong checking that username. Try again.';
        }
    }

    if (empty($errors)) {
        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $isSiteOwner = hash_equals(SITE_OWNER_SETUP_KEY, $setupKey) && !empty($setupKey);
            $approvalStatus = $isSiteOwner ? 'approved' : 'pending';

            $siteSettingsStmt = $pdo->query('SELECT require_account_approval FROM site_settings LIMIT 1');
            $siteSettings = $siteSettingsStmt->fetch();
            $requireApproval = $siteSettings ? (bool)$siteSettings['require_account_approval'] : true;

            if (!$requireApproval && !$isSiteOwner) {
                $approvalStatus = 'approved';
            }

            $insert = $pdo->prepare(
                'INSERT INTO cms_users (username, email, password_hash, is_site_owner, approval_status) VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([$username, $email, $passwordHash, $isSiteOwner ? 1 : 0, $approvalStatus]);

            $success = true;
            $successApproved = ($approvalStatus === 'approved');
            unset($_SESSION['csrf_token']);
        } catch (PDOException $e) {
            $errors[] = 'Something went wrong creating your account. Try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Create account</title>
    <?php if (!empty(HCAPTCHA_SITE_KEY)): ?>
    <script src="https://hcaptcha.com/1/api.js" async defer></script>
    <?php endif; ?>
</head>
<body>

<?php if ($success): ?>
    <?php if ($successApproved): ?>
    <p>Account created and approved. You can log in now.</p>
    <?php else: ?>
    <p>Account created. An administrator needs to approve your account before you can log in.</p>
    <?php endif; ?>
<?php else: ?>

    <?php foreach ($errors as $error): ?>
        <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
    <?php endforeach; ?>

    <form method="post">
        <?php echo csrf_field(); ?>

        <label>Username</label><br>
        <input type="text" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" required><br>

        <label>Email</label><br>
        <input type="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required><br>

        <label>Password</label><br>
        <input type="password" name="password" required><br>

        <label>Confirm password</label><br>
        <input type="password" name="confirm_password" required><br>

        <label>Setup key</label><br>
        <input type="text" name="setup_key" placeholder="Leave blank unless you know what this is"><br>

        <?php if (!empty(HCAPTCHA_SITE_KEY)): ?>
        <div class="h-captcha" data-sitekey="<?php echo htmlspecialchars(HCAPTCHA_SITE_KEY); ?>"></div>
        <?php endif; ?>

        <button type="submit">Create account</button>
    </form>

<?php endif; ?>

</body>
</html>
