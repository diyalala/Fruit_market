<?php

// OTP settings
define('MFA_OTP_EXPIRY_SECONDS', 180); // 3 minutes
define('MFA_OTP_MAX_ATTEMPTS', 5);
define('MFA_OTP_RESEND_COOLDOWN', 30); // seconds

function mfaIsLocalhost() {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $addr = $_SERVER['REMOTE_ADDR'] ?? '';
    return (stripos($host, 'localhost') !== false)
        || (stripos($host, '127.0.0.1') !== false)
        || ($addr === '127.0.0.1' || $addr === '::1');
}

// Dev-only: log OTP to a local file so you can demo easily
function mfaDevLogOtp($userId, $identifier, $otp, $expiresAt) {
    if (!mfaIsLocalhost()) return;

    $logDir = __DIR__ . '/../storage';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0777, true);
    }

    $logFile = $logDir . '/dev_mfa_otps.log';

    $line = sprintf(
        "[%s] user_id=%d (%s) OTP=%s expires=%s ip=%s\n",
        date('Y-m-d H:i:s'),
        (int)$userId,
        $identifier,
        $otp,
        $expiresAt,
        ($_SERVER['REMOTE_ADDR'] ?? '')
    );

    @file_put_contents($logFile, $line, FILE_APPEND);
}

function mfaOtpGenerateCode() {
    return (string)random_int(100000, 999999); // 6 digits
}

function mfaOtpCreateForUser($userId, $identifierForLog = 'user') {
    // Clean old OTPs for this user (optional but neat)
    $stmt = db_prepare("DELETE FROM mfa_otps WHERE user_id = ? OR expires_at < NOW() OR used = 1");
    $stmt->execute([$userId]);

    $code = mfaOtpGenerateCode();
    $hash = password_hash($code, PASSWORD_DEFAULT);

    $expiresAt = date('Y-m-d H:i:s', time() + MFA_OTP_EXPIRY_SECONDS);

    $stmt = db_prepare("
        INSERT INTO mfa_otps (user_id, otp_hash, expires_at, used, attempt_count)
        VALUES (?, ?, ?, 0, 0)
    ");
    $stmt->execute([(int)$userId, $hash, $expiresAt]);

    // DEV DELIVERY (localhost): log the OTP so you can read it
    mfaDevLogOtp((int)$userId, $identifierForLog, $code, $expiresAt);

    return true;
}

function mfaOtpGetLatestRow($userId) {
    $stmt = db_prepare("
        SELECT *
        FROM mfa_otps
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([(int)$userId]);
    return $stmt->fetch();
}

function mfaOtpCanResend($userId) {
    $row = mfaOtpGetLatestRow($userId);
    if (!$row) return true;

    $created = strtotime($row['created_at']);
    return (time() - $created) >= MFA_OTP_RESEND_COOLDOWN;
}

function mfaOtpVerifyForUser($userId, $inputCode) {
    $inputCode = trim((string)$inputCode);
    if (!preg_match('/^\d{6}$/', $inputCode)) {
        return ['success' => false, 'message' => 'OTP must be 6 digits.'];
    }

    $row = mfaOtpGetLatestRow($userId);
    if (!$row) {
        return ['success' => false, 'message' => 'No OTP found. Please request a new code.'];
    }

    if ((int)$row['used'] === 1) {
        return ['success' => false, 'message' => 'This OTP was already used. Please request a new code.'];
    }

    if (strtotime($row['expires_at']) < time()) {
        return ['success' => false, 'message' => 'OTP expired. Please request a new code.'];
    }

    if ((int)$row['attempt_count'] >= MFA_OTP_MAX_ATTEMPTS) {
        return ['success' => false, 'message' => 'Too many OTP attempts. Please request a new code.'];
    }

    // Increment attempt count BEFORE verifying
    $stmt = db_prepare("UPDATE mfa_otps SET attempt_count = attempt_count + 1 WHERE id = ?");
    $stmt->execute([(int)$row['id']]);

    if (!password_verify($inputCode, $row['otp_hash'])) {
        return ['success' => false, 'message' => 'Incorrect OTP. Please try again.'];
    }

    // Mark used
    $stmt = db_prepare("UPDATE mfa_otps SET used = 1 WHERE id = ?");
    $stmt->execute([(int)$row['id']]);

    return ['success' => true, 'message' => 'OTP verified.'];
}