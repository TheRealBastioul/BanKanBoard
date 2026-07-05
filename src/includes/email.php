<?php
// Generates a 6 digit verification code, stores its hash, and either sends it by
// email or writes it to a local log file depending on EMAIL_SENDING_ENABLED.

function send_verification_code($userId, $emailAddress) {
    $pdo = get_pdo_connection();

    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $codeHash = password_hash($code, PASSWORD_DEFAULT);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+' . VERIFICATION_CODE_EXPIRY_MINUTES . ' minutes'));

    // Invalidate any earlier unused codes for this user so only the newest one works.
    $invalidate = $pdo->prepare('UPDATE email_verification_codes SET used = 1 WHERE user_id = ? AND used = 0');
    $invalidate->execute([$userId]);

    $insert = $pdo->prepare(
        'INSERT INTO email_verification_codes (user_id, code_hash, expires_at) VALUES (?, ?, ?)'
    );
    $insert->execute([$userId, $codeHash, $expiresAt]);

    if (EMAIL_SENDING_ENABLED) {
        $subject = 'Your verification code';
        $body = 'Your verification code is ' . $code . '. It expires in ' . VERIFICATION_CODE_EXPIRY_MINUTES . ' minutes.';
        $headers = 'From: ' . EMAIL_FROM_ADDRESS;
        mail($emailAddress, $subject, $body, $headers);
    } else {
        $logLine = date('Y-m-d H:i:s') . ' | to: ' . $emailAddress . ' | code: ' . $code . PHP_EOL;
        file_put_contents(EMAIL_LOG_FILE, $logLine, FILE_APPEND);
    }

    return true;
}

function verify_code($userId, $submittedCode) {
    $pdo = get_pdo_connection();

    $stmt = $pdo->prepare(
        'SELECT id, code_hash, expires_at FROM email_verification_codes
         WHERE user_id = ? AND used = 0 ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row) {
        return false;
    }

    if (strtotime($row['expires_at']) < time()) {
        return false;
    }

    if (!password_verify($submittedCode, $row['code_hash'])) {
        return false;
    }

    $markUsed = $pdo->prepare('UPDATE email_verification_codes SET used = 1 WHERE id = ?');
    $markUsed->execute([$row['id']]);

    return true;
}
