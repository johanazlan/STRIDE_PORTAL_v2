<?php
session_start();
require_once '../config/db.php';
require_once '../functions/email.php';

function setForgotPasswordAlertAndRedirect(): void
{
    $_SESSION['alert'] = [
        'icon' => 'success',
        'title' => 'Permintaan Diterima',
        'text' => 'Jika emel anda berdaftar, pautan tetapan semula kata laluan akan dihantar.'
    ];
    header('Location: ../forgot_password.php');
    exit;
}

function ensurePasswordResetTable(mysqli $conn): void
{
    $sql = "CREATE TABLE IF NOT EXISTS password_reset_tokens (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME DEFAULT NULL,
                requested_ip VARCHAR(45) DEFAULT NULL,
                user_agent VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_token_hash (token_hash),
                KEY idx_user_active (user_id, used_at, expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    $conn->query($sql);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot_password.php');
    exit;
}

if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['alert'] = [
        'icon' => 'error',
        'title' => 'Ralat',
        'text' => 'Sesi tidak sah. Sila cuba sekali lagi.'
    ];
    header('Location: ../forgot_password.php');
    exit;
}

$email = trim((string)($_POST['email'] ?? ''));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setForgotPasswordAlertAndRedirect();
}

$conn = getDbConnection();
// ensurePasswordResetTable($conn);

$stmt = $conn->prepare("SELECT id, name, email FROM users WHERE LOWER(TRIM(email)) = LOWER(TRIM(?)) LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result ? $result->fetch_assoc() : null;
$stmt->close();

if ($user) {
    $userId = (int)$user['id'];
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    // Store and display expiry in Malaysia time.
    $expiresAtMalaysia = (new DateTime('now', new DateTimeZone('Asia/Kuala_Lumpur')))
        ->modify('+1 hour')
        ->format('Y-m-d H:i:s');
    $ipAddress = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    $invalidate = $conn->prepare("UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL");
    $invalidate->bind_param("i", $userId);
    $invalidate->execute();
    $invalidate->close();

    $insert = $conn->prepare("INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, requested_ip, user_agent) VALUES (?, ?, ?, ?, ?)");
    $insert->bind_param("issss", $userId, $tokenHash, $expiresAtMalaysia, $ipAddress, $userAgent);
    $insert->execute();
    $insert->close();

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (substr($basePath, -8) === '/backend') {
        $basePath = substr($basePath, 0, -8);
    }
    $resetLink = $scheme . '://' . $host . $basePath . '/reset_password.php?token=' . urlencode($token);

    $subject = "[eSMMB] Tetapan Semula Kata Laluan";
    $name = htmlspecialchars((string)($user['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $emailEscaped = htmlspecialchars((string)($user['email'] ?? ''), ENT_QUOTES, 'UTF-8');
    $resetLinkEscaped = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');
    $bodyHtml = "
        <p>Assalamualaikum dan Salam Sejahtera {$name},</p>
        <p>Kami menerima permintaan untuk tetapan semula kata laluan akaun anda (<strong>{$emailEscaped}</strong>).</p>
        <p>Sila klik pautan di bawah untuk menetapkan kata laluan baharu:</p>
        <p><a href=\"{$resetLinkEscaped}\">Tetapkan Semula Kata Laluan</a></p>
        <p>Pautan ini sah sehingga <strong>{$expiresAtMalaysia}</strong> (Waktu Malaysia, 1 jam) dan hanya boleh digunakan sekali.</p>
        <p>Jika anda tidak membuat permintaan ini, abaikan emel ini.</p>
        <p>Sekian, terima kasih.<br>Sistem eSMMB STRIDE</p>
    ";
    send_email((string)$user['email'], $subject, $bodyHtml, 'Reset Katalaluan');
}

$conn->close();
setForgotPasswordAlertAndRedirect();
