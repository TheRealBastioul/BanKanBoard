<?php
// TOTP implementation following RFC 6238. No external library, PHP has no built in TOTP support.

function totp_generate_secret($lengthBytes = 20) {
    $randomBytes = random_bytes($lengthBytes);
    return base32_encode($randomBytes);
}

function totp_get_provisioning_uri($base32Secret, $username, $issuer = 'KanbanCMS') {
    $label = rawurlencode($issuer . ':' . $username);
    $params = http_build_query([
        'secret' => $base32Secret,
        'issuer' => $issuer,
        'algorithm' => 'SHA1',
        'digits' => 6,
        'period' => 30,
    ]);
    return 'otpauth://totp/' . $label . '?' . $params;
}

function totp_verify_code($base32Secret, $submittedCode, $windowSteps = 1) {
    $submittedCode = trim($submittedCode);
    if (!preg_match('/^\d{6}$/', $submittedCode)) {
        return false;
    }

    $currentTimeStep = (int)floor(time() / 30);

    // Checks the current step and a small window on either side to allow for clock drift
    // between the server and the phone running the authenticator app.
    for ($errorWindow = -$windowSteps; $errorWindow <= $windowSteps; $errorWindow++) {
        $calculatedCode = totp_code_for_time_step($base32Secret, $currentTimeStep + $errorWindow);
        if (hash_equals($calculatedCode, $submittedCode)) {
            return true;
        }
    }

    return false;
}

function totp_code_for_time_step($base32Secret, $timeStep) {
    $secretBytes = base32_decode($base32Secret);
    $timeBytes = pack('N*', 0) . pack('N*', $timeStep); // 8 byte big endian counter

    $hash = hash_hmac('sha1', $timeBytes, $secretBytes, true);

    $offset = ord($hash[19]) & 0x0F;
    $truncated = (
        ((ord($hash[$offset]) & 0x7F) << 24) |
        ((ord($hash[$offset + 1]) & 0xFF) << 16) |
        ((ord($hash[$offset + 2]) & 0xFF) << 8) |
        (ord($hash[$offset + 3]) & 0xFF)
    );

    $code = $truncated % 1000000;
    return str_pad((string)$code, 6, '0', STR_PAD_LEFT);
}

function base32_encode($data) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $binaryString = '';
    foreach (str_split($data) as $char) {
        $binaryString .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
    }

    $encoded = '';
    foreach (str_split($binaryString, 5) as $chunk) {
        $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        $encoded .= $alphabet[bindec($chunk)];
    }

    return $encoded;
}

function base32_decode($base32String) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $base32String = strtoupper(rtrim($base32String, '='));

    $binaryString = '';
    foreach (str_split($base32String) as $char) {
        $pos = strpos($alphabet, $char);
        if ($pos === false) {
            continue;
        }
        $binaryString .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }

    $decoded = '';
    foreach (str_split($binaryString, 8) as $byte) {
        if (strlen($byte) < 8) {
            continue;
        }
        $decoded .= chr(bindec($byte));
    }

    return $decoded;
}
