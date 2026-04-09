<?php
session_start();

require '../include/protected.php';
require '../config/db.php';
require '../functions/functions.php';
require '../functions/email.php';
require '../include/account_helpers.php';

$conn = getDbConnection();
$userId = (int)($_SESSION['user_id'] ?? 0);

function redirectProfile(string $message, string $type = 'success'): void
{
    $_SESSION['profile_' . $type] = $message;
    header('Location: ../profile.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectProfile('Akses tidak sah.', 'error');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    redirectProfile('Sesi tidak sah. Sila cuba lagi.', 'error');
}

$action = (string)($_POST['action'] ?? '');
$user = fetchUserAccount($conn, $userId);
if (!$user) {
    redirectProfile('Pengguna tidak dijumpai.', 'error');
}

if ($action === 'upload_avatar') {
    if (!userAccountColumnExists($conn, 'avatar_path')) {
        redirectProfile("Ciri avatar belum diaktifkan pada pangkalan data. Sila tambah kolum `avatar_path` pada jadual `users`.", 'error');
    }

    if (!isset($_FILES['avatar']) || !is_array($_FILES['avatar'])) {
        redirectProfile('Fail avatar tidak diterima.', 'error');
    }

    $file = $_FILES['avatar'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        redirectProfile('Muat naik avatar gagal.', 'error');
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        redirectProfile('Saiz avatar melebihi 2MB.', 'error');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        redirectProfile('Format avatar tidak dibenarkan.', 'error');
    }

    $uploadDir = dirname(__DIR__) . '/uploads/avatars';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        redirectProfile('Direktori avatar tidak dapat diwujudkan.', 'error');
    }

    $newFileName = 'avatar_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $targetPath = $uploadDir . '/' . $newFileName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        redirectProfile('Fail avatar tidak dapat disimpan.', 'error');
    }

    $relativePath = 'uploads/avatars/' . $newFileName;
    $stmt = $conn->prepare("UPDATE users SET avatar_path = ? WHERE id = ?");
    $stmt->bind_param("si", $relativePath, $userId);
    $stmt->execute();
    $stmt->close();

    if (!empty($user['avatar_path'])) {
        $oldPath = dirname(__DIR__) . '/' . ltrim(str_replace('\\', '/', (string)$user['avatar_path']), '/');
        if (is_file($oldPath) && str_contains(str_replace('\\', '/', $oldPath), '/uploads/avatars/')) {
            @unlink($oldPath);
        }
    }

    $user['avatar_path'] = $relativePath;
    setUserSessionProfile($user);
    redirectProfile('Avatar berjaya dikemaskini.');
}

if ($action === 'change_password') {
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (!password_verify($currentPassword, (string)$user['password'])) {
        redirectProfile('Katalaluan semasa tidak tepat.', 'error');
    }

    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{12,}$/', $newPassword)) {
        redirectProfile('Katalaluan baharu mesti sekurang-kurangnya 12 aksara dan mengandungi huruf besar, huruf kecil, nombor serta simbol khas.', 'error');
    }

    if ($newPassword !== $confirmPassword) {
        redirectProfile('Pengesahan katalaluan baharu tidak sepadan.', 'error');
    }

    if (password_verify($newPassword, (string)$user['password'])) {
        redirectProfile('Katalaluan baharu tidak boleh sama dengan katalaluan semasa.', 'error');
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $updateSql = userAccountColumnExists($conn, 'password_changed_at')
        ? "UPDATE users SET password = ?, password_changed_at = NOW() WHERE id = ?"
        : "UPDATE users SET password = ? WHERE id = ?";
    $stmt = $conn->prepare($updateSql);
    $stmt->bind_param("si", $newHash, $userId);
    $stmt->execute();
    $stmt->close();

    syncPasswordToExternal(
        $newHash,
        (string)$user['email'],
        (string)$user['username'],
        (string)($user['register_rnd'] ?? 'NO'),
        (string)($user['register_dms'] ?? 'NO')
    );

    $subject = '[eSMMB] Notifikasi Penukaran Katalaluan';
    $bodyHtml = '
        <p>Assalamualaikum dan Salam Sejahtera,</p>
        <p>Katalaluan akaun eSMMB STRIDE anda telah berjaya ditukar.</p>
        <p>Jika anda tidak melakukan perubahan ini, sila hubungi pentadbir sistem dengan segera.</p>
        <p>Sekian, terima kasih.<br>Sistem eSMMB STRIDE</p>
    ';
    send_email((string)$user['email'], $subject, $bodyHtml, 'Password Changed');

    redirectProfile('Katalaluan berjaya ditukar.');
}

redirectProfile('Tindakan tidak sah.', 'error');
