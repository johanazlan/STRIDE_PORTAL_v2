<?php
session_start();
require '../include/protected.php';
require '../config/db.php';
require '../functions/functions.php';
require '../functions/email.php';

$conn = getDbConnection();
$adminUserId = (int)($_SESSION['user_id'] ?? 0);

if (!hasModuleAccess(1)) {
    $_SESSION['error'] = 'Akses ditolak. Hanya admin dibenarkan mengurus pengwakilan.';
    header('Location: ../dashboard.php');
    exit;
}

function fetchUserSummary(mysqli $conn, int $userId): ?array
{
    $sql = "
        SELECT u.id, u.name, u.email, u.bahagian, u.unit,
               u.Pengarah_role, u.Ketua_Unit_role,
               b.nama AS bahagian_name,
               un.nama AS unit_name
        FROM users u
        JOIN lookup_bahagian_pengguna b ON b.id = u.bahagian
        LEFT JOIN lookup_unit_pengguna un ON un.id = u.unit
        WHERE u.id = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    return $user ?: null;
}

function sendDelegationEmail(array $recipient, array $director, array $admin, bool $isAssignment): void
{
    if (empty($recipient['email'])) {
        return;
    }

    if ($isAssignment) {
        $subject = 'STRIDE - Makluman Pengwakilan Peranan Pengarah';
        $body = "
            <p>Assalamualaikum dan Salam Sejahtera,</p>
            <p>Tuan/Puan <strong>{$recipient['name']}</strong>,</p>
            <p>Dimaklumkan bahawa admin sistem telah melantik Tuan/Puan sebagai <strong>Pewakilan Peranan Pengarah</strong> bagi bahagian <strong>{$director['bahagian_name']}</strong> untuk mewakili <strong>{$director['name']}</strong> di dalam sistem eSMMB STRIDE.</p>
            <p>Sehubungan itu, role <strong>Pengesah</strong> dan <strong>Pelulus</strong> bagi modul berkaitan telah ditambah secara automatik sekiranya belum wujud pada akaun Tuan/Puan.</p>
            <p>Sekiranya terdapat sebarang pertanyaan, sila hubungi admin sistem.</p>
            <p>Sekian, terima kasih.</p>
            <p><strong>Admin Sistem eSMMB STRIDE</strong><br>{$admin['name']}</p>
        ";
    } else {
        $subject = 'STRIDE - Makluman Penarikan Balik Pengwakilan Peranan Pengarah';
        $body = "
            <p>Assalamualaikum dan Salam Sejahtera,</p>
            <p>Tuan/Puan <strong>{$recipient['name']}</strong>,</p>
            <p>Dimaklumkan bahawa pengwakilan sementara <strong>Pewakilan Peranan Pengarah</strong> bagi bahagian <strong>{$director['bahagian_name']}</strong> untuk mewakili <strong>{$director['name']}</strong> telah ditarik balik oleh admin sistem.</p>
            <p>Sekiranya terdapat sebarang pertanyaan, sila hubungi admin sistem.</p>
            <p>Sekian, terima kasih.</p>
            <p><strong>Admin Sistem eSMMB STRIDE</strong><br>{$admin['name']}</p>
        ";
    }

    send_email($recipient['email'], $subject, $body, 'Pengurusan Pengwakilan');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pengurusan_pengwakilan.php');
    exit;
}

$action = $_POST['action'] ?? '';
$admin = fetchUserSummary($conn, $adminUserId);

if (!$admin) {
    $_SESSION['error'] = 'Maklumat admin tidak dijumpai.';
    header('Location: ../pengurusan_pengwakilan.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn->begin_transaction();

    if ($action === 'assign') {
        $directorUserId = (int)($_POST['director_id'] ?? 0);
        $delegateUserId = (int)($_POST['delegate_id'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        $director = fetchUserSummary($conn, $directorUserId);
        $delegate = fetchUserSummary($conn, $delegateUserId);

        if (!$director || $director['Pengarah_role'] !== 'YES') {
            throw new RuntimeException('Pengarah yang dipilih tidak sah.');
        }

        if (!$delegate || $delegate['Ketua_Unit_role'] !== 'YES') {
            throw new RuntimeException('Ketua Unit pengganti yang dipilih tidak sah.');
        }

        if ((int)$director['bahagian'] !== (int)$delegate['bahagian']) {
            throw new RuntimeException('Ketua Unit mestilah dari bahagian yang sama dengan Pengarah.');
        }

        if ($directorUserId === $delegateUserId) {
            throw new RuntimeException('Pengarah tidak boleh dilantik sebagai pengganti kepada dirinya sendiri.');
        }

        $checkStmt = $conn->prepare("
            SELECT id
            FROM role_delegations
            WHERE director_user_id = ?
              AND delegated_role = 'PENGARAH'
              AND status = 'ACTIVE'
            LIMIT 1
        ");
        $checkStmt->bind_param('i', $directorUserId);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($existing) {
            throw new RuntimeException('Pengarah ini masih mempunyai pengwakilan aktif.');
        }

        $insertStmt = $conn->prepare("
            INSERT INTO role_delegations
            (director_user_id, delegate_user_id, bahagian_id, delegated_role, status, notes, created_by)
            VALUES (?, ?, ?, 'PENGARAH', 'ACTIVE', ?, ?)
        ");
        $insertStmt->bind_param('iiisi', $directorUserId, $delegateUserId, $director['bahagian'], $notes, $adminUserId);
        $insertStmt->execute();
        $delegationId = (int)$insertStmt->insert_id;
        $insertStmt->close();

        $roleStmt = $conn->prepare("
            SELECT id, module_id, name
            FROM roles
            WHERE module_id IN (4, 5, 6, 7)
              AND name IN ('Pengesah', 'Pelulus')
              AND status = 1
            ORDER BY module_id ASC, id ASC
        ");
        $roleStmt->execute();
        $roles = $roleStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $roleStmt->close();

        foreach ($roles as $role) {
            $existingRoleStmt = $conn->prepare("
                SELECT id
                FROM user_module_roles
                WHERE user_id = ? AND module_id = ? AND role_id = ?
                LIMIT 1
            ");
            $existingRoleStmt->bind_param('iii', $delegateUserId, $role['module_id'], $role['id']);
            $existingRoleStmt->execute();
            $existingRole = $existingRoleStmt->get_result()->fetch_assoc();
            $existingRoleStmt->close();

            if ($existingRole) {
                continue;
            }

            $insertRoleStmt = $conn->prepare("
                INSERT INTO user_module_roles (user_id, module_id, role_id)
                VALUES (?, ?, ?)
            ");
            $insertRoleStmt->bind_param('iii', $delegateUserId, $role['module_id'], $role['id']);
            $insertRoleStmt->execute();
            $userModuleRoleId = (int)$insertRoleStmt->insert_id;
            $insertRoleStmt->close();

            $grantStmt = $conn->prepare("
                INSERT INTO role_delegation_grants
                (delegation_id, user_module_role_id, module_id, role_id)
                VALUES (?, ?, ?, ?)
            ");
            $grantStmt->bind_param('iiii', $delegationId, $userModuleRoleId, $role['module_id'], $role['id']);
            $grantStmt->execute();
            $grantStmt->close();
        }

        $conn->commit();
        sendDelegationEmail($delegate, $director, $admin, true);
        $_SESSION['success'] = 'Pengwakilan Pengarah berjaya direkodkan.';
    } elseif ($action === 'revoke') {
        $delegationId = (int)($_POST['delegation_id'] ?? 0);

        $delegationStmt = $conn->prepare("
            SELECT rd.*, d.name AS director_name, d.email AS director_email,
                   g.name AS delegate_name, g.email AS delegate_email,
                   b.nama AS bahagian_name
            FROM role_delegations rd
            JOIN users d ON d.id = rd.director_user_id
            JOIN users g ON g.id = rd.delegate_user_id
            JOIN lookup_bahagian_pengguna b ON b.id = rd.bahagian_id
            WHERE rd.id = ?
              AND rd.delegated_role = 'PENGARAH'
              AND rd.status = 'ACTIVE'
            LIMIT 1
        ");
        $delegationStmt->bind_param('i', $delegationId);
        $delegationStmt->execute();
        $delegation = $delegationStmt->get_result()->fetch_assoc();
        $delegationStmt->close();

        if (!$delegation) {
            throw new RuntimeException('Rekod pengwakilan aktif tidak dijumpai.');
        }

        $revokeStmt = $conn->prepare("
            UPDATE role_delegations
            SET status = 'REVOKED', revoked_by = ?, revoked_at = NOW()
            WHERE id = ?
        ");
        $revokeStmt->bind_param('ii', $adminUserId, $delegationId);
        $revokeStmt->execute();
        $revokeStmt->close();

        $grantRowsStmt = $conn->prepare("
            SELECT user_module_role_id
            FROM role_delegation_grants
            WHERE delegation_id = ?
        ");
        $grantRowsStmt->bind_param('i', $delegationId);
        $grantRowsStmt->execute();
        $grantRows = $grantRowsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $grantRowsStmt->close();

        foreach ($grantRows as $grantRow) {
            $deleteRoleStmt = $conn->prepare("
                DELETE FROM user_module_roles
                WHERE id = ?
                LIMIT 1
            ");
            $deleteRoleStmt->bind_param('i', $grantRow['user_module_role_id']);
            $deleteRoleStmt->execute();
            $deleteRoleStmt->close();
        }

        $conn->commit();

        $director = [
            'name' => $delegation['director_name'],
            'email' => $delegation['director_email'],
            'bahagian_name' => $delegation['bahagian_name'],
        ];
        $delegate = [
            'name' => $delegation['delegate_name'],
            'email' => $delegation['delegate_email'],
        ];

        sendDelegationEmail($delegate, $director, $admin, false);
        $_SESSION['success'] = 'Pengwakilan Pengarah berjaya ditarik balik.';
    } else {
        throw new RuntimeException('Tindakan tidak sah.');
    }
} catch (Throwable $e) {
    if ($conn->errno || $conn->thread_id) {
        $conn->rollback();
    }
    $_SESSION['error'] = $e->getMessage();
}

header('Location: ../pengurusan_pengwakilan.php');
exit;
