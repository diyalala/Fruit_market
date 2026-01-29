<?php
class Auth {

    /* ===============================
       PASSWORD SECURITY
    =============================== */

    public static function validatePassword($password) {
        $errors = [];

        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors[] = "Password must be at least " . PASSWORD_MIN_LENGTH . " characters long";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter";
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter";
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number";
        }
        if (!preg_match('/[\W_]/', $password)) {
            $errors[] = "Password must contain at least one special character";
        }

        $common_passwords = ['password123', '123456789', 'qwerty123', 'admin123'];
        if (in_array(strtolower($password), $common_passwords)) {
            $errors[] = "Password is too common";
        }

        return $errors;
    }

    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    public static function isPasswordExpired($password_changed_at) {
        if (!$password_changed_at) return true;
        $expiry = strtotime($password_changed_at . ' + ' . PASSWORD_EXPIRY_DAYS . ' days');
        return time() > $expiry;
    }

    public static function isPasswordReused($user_id, $new_password) {
        $stmt = db_prepare("
            SELECT password_hash FROM password_history
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$user_id, PASSWORD_HISTORY_COUNT]);
        $old_hashes = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($old_hashes as $old_hash) {
            if (password_verify($new_password, $old_hash)) {
                return true;
            }
        }
        return false;
    }

    /* ===============================
       LOGIN + MFA ENTRY POINT
    =============================== */

    public static function login($username, $password) {

        // Rate limiting (IP based)
        if (self::isRateLimited($_SERVER['REMOTE_ADDR'])) {
            return ['success' => false, 'message' => 'Too many attempts. Please try again later.'];
        }

        $stmt = db_prepare("
            SELECT * FROM users
            WHERE (username = ? OR email = ?)
              AND status != 'locked'
        ");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if (!$user) {
            self::logSecurityEvent('failed_login', null, "Username not found: $username");
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        if ($user['lockout_until'] && strtotime($user['lockout_until']) > time()) {
            return ['success' => false, 'message' => 'Account is locked. Please try again later.'];
        }

        if (!self::verifyPassword($password, $user['password_hash'])) {

            $failed_attempts = $user['failed_attempts'] + 1;
            db_prepare("UPDATE users SET failed_attempts=? WHERE id=?")
                ->execute([$failed_attempts, $user['id']]);

            self::logSecurityEvent('failed_login', $user['id'], 'Incorrect password');

            if ($failed_attempts >= MAX_LOGIN_ATTEMPTS) {
                $lockout_time = date('Y-m-d H:i:s', time() + LOCKOUT_TIME);
                db_prepare("UPDATE users SET lockout_until=? WHERE id=?")
                    ->execute([$lockout_time, $user['id']]);
                self::logSecurityEvent('account_lockout', $user['id'], 'Account locked');
            }

            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        db_prepare("
            UPDATE users
            SET failed_attempts=0, lockout_until=NULL, last_login_at=NOW()
            WHERE id=?
        ")->execute([$user['id']]);

        // ADMIN: bypass MFA completely
        if ($user['role'] === 'admin') {
            self::completeLogin($user);
            self::logSecurityEvent('successful_login', $user['id'], 'Admin login');
            return ['success' => true, 'user' => $user];
        }

        // Buyer/Seller MFA
        if (!empty($user['mfa_enabled']) && (int)$user['mfa_enabled'] === 1) {

            // Generate OTP (logged locally for localhost demo)
            $identifier = $user['email'] ?? $user['username'];
            mfaOtpCreateForUser((int)$user['id'], $identifier);

            $_SESSION['pending_user_id'] = (int)$user['id'];
            $_SESSION['mfa_started_at'] = time();

            return [
                'success' => true,
                'mfa_required' => true,
                'user' => $user
            ];
        }

        // Buyer/Seller without MFA
        self::completeLogin($user);
        self::logSecurityEvent('successful_login', $user['id'], 'Login without MFA');
        return ['success' => true, 'user' => $user];
    }

    /* ===============================
       SESSION FINALIZATION
    =============================== */

    public static function completeLogin($user) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
    }

    /* ===============================
       RATE LIMITING
    =============================== */

    private static function isRateLimited($ip) {
        $stmt = db_prepare("
            SELECT COUNT(*) AS attempts
            FROM security_logs
            WHERE event_type='failed_login'
              AND ip_address=?
              AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->execute([$ip]);
        $row = $stmt->fetch();

        return $row['attempts'] > 20;
    }

    /* ===============================
       LOGGING
    =============================== */

    public static function logSecurityEvent($event_type, $user_id = null, $details = '') {
        db_prepare("
            INSERT INTO security_logs (event_type, user_id, ip_address, user_agent, details)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([
            $event_type,
            $user_id,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $details
        ]);
    }

    public static function logAuditEvent($event_type, $metadata = [], $user_id = null) {
        db_prepare("
            INSERT INTO audit_logs (user_id, event_type, ip_address, user_agent, metadata)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([
            $user_id ?? ($_SESSION['user_id'] ?? null),
            $event_type,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            json_encode($metadata)
        ]);
    }

    /* ===============================
       SESSION CHECKS
    =============================== */

    public static function isLoggedIn() {
        if (!isset($_SESSION['user_id'])) return false;

        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            self::logout();
            return false;
        }

        if ($_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            self::logout();
            return false;
        }

        return true;
    }

    public static function logout() {
        self::logAuditEvent('logout', [], $_SESSION['user_id'] ?? null);

        $_SESSION = [];
        session_destroy();

        setcookie(session_name(), '', time() - 3600, '/');
    }

    public static function getCurrentUser() {
        if (!self::isLoggedIn()) return null;

        $stmt = db_prepare("SELECT * FROM users WHERE id=?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
}