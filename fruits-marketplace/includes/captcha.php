<?php
function captchaGenerate() {
    $a = random_int(1, 9);
    $b = random_int(1, 9);
    $_SESSION['captcha_answer'] = (string)($a + $b);
    $_SESSION['captcha_question'] = "What is $a + $b?";
}
function captchaValidate($answer) {
    if (!isset($_SESSION['captcha_answer'])) return false;
    $ok = hash_equals($_SESSION['captcha_answer'], trim((string)$answer));
    unset($_SESSION['captcha_answer'], $_SESSION['captcha_question']);
    return $ok;
}
function captchaRequiredForLogin($ip) {
    $stmt = db_prepare("
        SELECT COUNT(*) as attempts
        FROM security_logs
        WHERE event_type='failed_login' AND ip_address=? 
        AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
    ");
    $stmt->execute([$ip]);
    $row = $stmt->fetch();
    return ((int)$row['attempts']) >= 3;
}