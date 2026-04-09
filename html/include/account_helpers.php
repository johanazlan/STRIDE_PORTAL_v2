<?php

require_once dirname(__DIR__) . '/base.php';

function getUserAccountColumns(mysqli $conn): array
{
    $databaseName = $conn->query('SELECT DATABASE() AS db_name')->fetch_assoc()['db_name'] ?? '';
    if ($databaseName === '') {
        throw new RuntimeException('Database connection is not ready.');
    }

    $check = $conn->prepare("
        SELECT COLUMN_NAME
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ?
          AND TABLE_NAME = 'users'
    ");
    if (!$check) {
        throw new RuntimeException('Failed to prepare account schema check.');
    }

    $check->bind_param("s", $databaseName);
    $check->execute();
    $result = $check->get_result();
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['COLUMN_NAME'];
    }
    $check->close();

    return $columns;
}

function userAccountColumnExists(mysqli $conn, string $column): bool
{
    return in_array($column, getUserAccountColumns($conn), true);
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

function syncPasswordToExternal(string $hashedPassword, string $email, string $username, string $registerRnd, string $registerDms): void
{
    if ($registerRnd === 'YES') {
        $pmo = new mysqli('localhost', 'admin', 'AmcorpQuasoft2024!', 'pmo');
        if (!$pmo->connect_error) {
            $stmt = $pmo->prepare("UPDATE rise_users SET password = ? WHERE email = ?");
            $stmt->bind_param("ss", $hashedPassword, $email);
            $stmt->execute();
            $stmt->close();
            $pmo->close();
        }
    }

    if ($registerDms === 'YES') {
        $qdms = new mysqli('localhost', 'admin', 'AmcorpQuasoft2024!', 'qdms');
        if (!$qdms->connect_error) {
            $stmt = $qdms->prepare("UPDATE users SET password = ? WHERE userName = ?");
            $stmt->bind_param("ss", $hashedPassword, $username);
            $stmt->execute();
            $stmt->close();
            $qdms->close();
        }
    }
}

function getAvatarUrl(?string $avatarPath): string
{
    $defaultAvatar = 'assets/img/avatars/1.jpg';
    if (!$avatarPath) {
        return $defaultAvatar;
    }

    $avatarPath = ltrim(str_replace('\\', '/', $avatarPath), '/');
    $fullPath = BASE_PATH . '/' . $avatarPath;

    if (!is_file($fullPath)) {
        return $defaultAvatar;
    }

    return $avatarPath;
}

function setUserSessionProfile(array $user): void
{
    $_SESSION['user_name'] = $user['name'] ?? ($_SESSION['user_name'] ?? '');
    $_SESSION['user_email'] = $user['email'] ?? ($_SESSION['user_email'] ?? '');
    $_SESSION['user_bahagian'] = $user['bahagian'] ?? ($_SESSION['user_bahagian'] ?? '');
    $_SESSION['user_unit'] = $user['unit'] ?? ($_SESSION['user_unit'] ?? '');
    $_SESSION['user_avatar'] = $user['avatar_path'] ?? ($_SESSION['user_avatar'] ?? null);
}

function fetchUserAccount(mysqli $conn, int $userId): ?array
{
    $columns = getUserAccountColumns($conn);
    $avatarSelect = in_array('avatar_path', $columns, true) ? 'u.avatar_path' : 'NULL AS avatar_path';
    $passwordChangedAtSelect = in_array('password_changed_at', $columns, true) ? 'u.password_changed_at' : 'NULL AS password_changed_at';

    $sql = "SELECT u.*,
                   {$avatarSelect},
                   {$passwordChangedAtSelect},
                   b.nama AS bahagian_nama,
                   un.nama AS unit_nama
            FROM users u
            LEFT JOIN lookup_bahagian_pengguna b ON u.bahagian = b.id
            LEFT JOIN lookup_unit_pengguna un ON u.unit = un.id
            WHERE u.id = ?
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $user ?: null;
}

function createPasswordResetForUser(mysqli $conn, array $user): string
{
    ensurePasswordResetTable($conn);

    $userId = (int)$user['id'];
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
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
    $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
    if (str_ends_with(str_replace('\\', '/', $basePath), '/proses')) {
        $basePath = substr(str_replace('\\', '/', $basePath), 0, -7);
    }

    return $scheme . '://' . $host . $basePath . '/reset_password.php?token=' . urlencode($token);
}
