<?php
session_start();
require 'config/db.php';
require 'functions/functions.php';
require 'functions/email.php';   // EMAIL LAMA YANG BERFUNGSI
header('Content-Type: application/json');

$conn = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ==== CSRF CHECK ====
    if (!isset($_POST['csrf_token']) ||
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) 
    {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Invalid CSRF token"]);
        exit;
    }

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // ==== FETCH USER ====
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "Akaun tidak ditemui."]);
        exit;
    }

    $user = $res->fetch_assoc();

    // ==== PASSWORD CHECK ====
    if (!password_verify($password, $user['password'])) {
        echo json_encode(["status" => "error", "message" => "Nama pengguna atau kata laluan salah."]);
        exit;
    }

    // =============================
    // 📌 SIMPAN SEMUA USER DETAIL DALAM SESSION SEMENTARA 2FA
    // =============================
     $_SESSION['2fa_user_raw'] = [
         "id"        => $user['id'],
         "name"      => $user['name'],
         "email"     => $user['email'],
         "bahagian"  => $user['bahagian'],
         "unit"      => $user['unit'],
         "avatar_path" => $user['avatar_path'] ?? null,
         "OSC_role"  => $user['OSC_role'],
         "BPSPT_role"=> $user['BPSPT_role'],
         "PA_role"   => $user['PA_role'],
         "Pengarah_role" => $user['Pengarah_role'] ?? 'NO',
         "Ketua_Unit_role" => $user['Ketua_Unit_role'] ?? 'NO'
     ];

    // ==== FETCH MODULE ROLES ====
    $module_roles = [];
    $active_module_roles = [];
    $role_query = "SELECT umr.module_id, r.name AS role_name 
                   FROM user_module_roles umr
                   JOIN roles r ON umr.role_id = r.id
                   WHERE umr.user_id = ?";
    $stmt_roles = $conn->prepare($role_query);
    $stmt_roles->bind_param("i", $user['id']);
    $stmt_roles->execute();
    $result_roles = $stmt_roles->get_result();

    while ($row = $result_roles->fetch_assoc()) {
        $moduleId = (int) $row['module_id'];
        $module_roles[$moduleId][] = $row['role_name'];
    }

    foreach ($module_roles as $moduleId => $roles) {
        $activeRole = getHighestPriorityRole($roles);
        if ($activeRole !== null) {
            $active_module_roles[$moduleId] = $activeRole;
        }
    }

    $_SESSION['2fa_modules'] = $active_module_roles;
    $_SESSION['2fa_module_roles'] = $module_roles;
    $_SESSION['2fa_active_module_roles'] = $active_module_roles;

    // =============================
    // 📌 GENERATE OTP
    // =============================
    $otp = rand(100000, 999999);
	$_SESSION['2fa_user_id'] = $user['id'];
    $_SESSION['2fa_email']  = $user['email'];
    $_SESSION['2fa_name']   = $user['name'];
    $_SESSION['2fa_code']   = $otp;
    $_SESSION['2fa_expiry'] = time() + 300; // 5 minit

    // =============================
    // 📌 SEND OTP EMAIL
    // =============================
    $subject = "Kod Pengesahan Log Masuk (2FA): $otp";
    $body = "
        <p>Hai {$user['name']},</p>
        <p>Kod pengesahan 2FA anda ialah:</p>
        <h2 style='font-size:32px; letter-spacing:4px;'>$otp</h2>
        <p>Kod ini sah selama 5 minit.</p>
        <p>Waktu: " . date('Y-m-d H:i:s') . "</p>
    ";
    send_email($user['email'], $subject, $body, "2FA Login");

    // =============================
    // 📌 RETURN AJAX RESPONSE
    // =============================
    echo json_encode([
        "status" => "success",
        "message" => "Kod pengesahan 2FA telah dihantar ke email.",
        "redirect" => "2fa.php"
    ]);
    exit;
}
?>
