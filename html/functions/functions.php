<?php

// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// require_once __DIR__ . '/../config/config.php';
// require_once __DIR__ . '/../classes/encryptor.php';



// Load BASE_PATH (root /html)
require_once dirname(__DIR__) . '/base.php';

require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/classes/encryptor.php';
require_once BASE_PATH . '/libraries/phpmailer/vendor/autoload.php';


// require __DIR__ . '/../libraries/phpmailer/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


function checkSessionTimeout($timeout)
{
    // Check if the session has expired
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        // If the session has expired, destroy the session and redirect to login
        session_unset();
        session_destroy();
        header('Location: index.php'); // Redirect to login with an optional message
        exit();
    }

    // Update the last activity timestamp
    $_SESSION['last_activity'] = time(); // Update with the current time
}


// Function to generate CSRF token
function generateCSRFToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Function to verify CSRF token
function verifyCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}


// Function to authenticate user
function authenticateUser($conn, $username, $password)
{
    $stmt = $conn->prepare("SELECT password_hash FROM user WHERE username = ? AND status = 'active' AND `admin_permission` = 0;");
    if (!$stmt) {
        die("Query preparation failed: " . $conn->error);
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($hashed_password);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            $stmt->close();

            $stmt = $conn->prepare("SELECT email FROM user WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->bind_result($email);
            $stmt->fetch();

            session_regenerate_id(true);
            $stmt->close();
            $_SESSION['admin_permission'] = 0;
            return [
                'success' => true,
                'email' => $email
            ];
        } else {
            // Debugging message for verification failure
            error_log("Password verification failed for username: $username");
            return [
                'success' => false,
                'message' => "Katalaluan Tidak Tepat."
            ];
        }
    } else {
        $stmt->close();
        return [
            'success' => false,
            'email' => null,
            'message' => "Akaun $username tidak dijumpai. Pastikan akaun anda aktif dan mempunyai akses ke sistem sebelum log masuk."
        ];
    }
}






// Function to send 2FA code using PHPMailer
function send2FACode($email, $code)
{
    $mail = new PHPMailer(true);

    // Set up PHPMailer
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'mediksoft.app@gmail.com';
    $mail->Password = 'metgvyatyrznpmpk';
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    // Email content
    $mail->setFrom('mediksoft.app@gmail.com', 'ePIKM');
    $mail->addAddress($email);
    $mail->isHTML(true);
    $mail->Subject = 'ePIKM 2-Factor Authentication';
    $mail->Body = "Tuan/Puan,<br><br>Ini adalah Kod 2-Factor Authentication (2FA) untuk anda mengakses portal pentadbir ePIKM bagi emel $email. 
	Kod ini sah untuk tempoh 5 minit sahaja. Jangan kongsikan kod ini dengan pihak lain.
<br><br>Kod pengesahan 2FA anda ialah: <strong>$code</strong>
<br><br>
Yang Benar,<br><br>
Pentadbir Sistem ePIKM";

    // Send email
    if (!$mail->send()) {
        echo 'Mailer Error: ' . $mail->ErrorInfo;
    }
}

function generateTemporaryPassword($length = 12)
{
    //$characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!@#$%^&*()';
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ$#@!$#@!';
    $charactersLength = strlen($characters);
    $randomPassword = '';
    for ($i = 0; $i < $length; $i++) {
        $randomPassword .= $characters[random_int(0, $charactersLength - 1)];
    }
    return $randomPassword;
}

function sendPasswordResetEmail($email, $temporary_password)
{
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'mediksoft.app@gmail.com';
        $mail->Password = 'metgvyatyrznpmpk';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Recipients
        $mail->setFrom('mediksoft.app@gmail.com', 'ePIKM');
        $mail->addAddress($email);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = 'Permintaan Reset Kata Laluan - ePIKM';
        $mail->Body    = "
			Assalamualaikum & Salam Malaysia Madani<br><br>
			Kami telah menerima permintaan untuk menetapkan semula kata laluan anda bagi sistem ePIKM.<br><br>
			Berikut adalah kata laluan sementara anda: <strong>$temporary_password</strong><br><br>
			Sila gunakan katalaluan ini untuk log masuk dan pastikan anda menukar katalaluan selepas log masuk.<br><br>
			Jika anda tidak membuat permintaan ini, sila hubungi pasukan sokongan dengan segera.<br><br>
			Salam hormat,<br>
			Pentadbir ePIKM<br>
		";


        $mail->send();
    } catch (Exception $e) {

        echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}

function sendPasswordChangeNotification($email)
{
    $mail = new PHPMailer(true);

    try {
        // Set up PHPMailer
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'mediksoft.app@gmail.com';
        $mail->Password = 'metgvyatyrznpmpk';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Email content
        $mail->setFrom('mediksoft.app@gmail.com', 'ePIKM');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Notifikasi Penukaran Katalaluan';
        $mail->Body = "Pengguna yang dihormati,<br><br>Notifikasi ini adalah sebagai pemberitahuan bahawa kata laluan anda telah berjaya ditukar.<br><br>Jika anda tidak melakukan perubahan ini, sila hubungi pasukan sokongan ePIKM dengan segera.<br><br>Salam Madani,<br><br>Pentadbir ePIKM";

        // Send email
        $mail->send();
        return true;
    } catch (Exception $e) {
        // Return error message on failure
        return $mail->ErrorInfo;
    }
}




function hasModuleAccess($module_id) {
    return !empty(getAssignedModuleRoles((int) $module_id));
}

function hasRole($module_id, $role_name) {
    return getActiveModuleRole((int) $module_id) === $role_name;
}

function moduleSupportsMultiRole(int $moduleId): bool
{
    return in_array($moduleId, [4, 5, 6, 7], true);
}

function getRolePriorityMap(): array
{
    return [
        'Pengguna' => 1,
        'Pelaksana' => 2,
        'Pengesah' => 3,
        'Pelulus' => 4,
    ];
}

function normalizeModuleRoleSession(): void
{
    if (!isset($_SESSION['user_module_roles']) || !is_array($_SESSION['user_module_roles'])) {
        $legacyModules = $_SESSION['user_modules'] ?? [];
        $normalizedRoles = [];

        if (is_array($legacyModules)) {
            foreach ($legacyModules as $moduleId => $roleName) {
                if (!empty($roleName)) {
                    $normalizedRoles[(int) $moduleId] = [$roleName];
                }
            }
        }

        $_SESSION['user_module_roles'] = $normalizedRoles;
    }

    if (!isset($_SESSION['active_module_roles']) || !is_array($_SESSION['active_module_roles'])) {
        $_SESSION['active_module_roles'] = [];
    }

    if (!isset($_SESSION['user_modules']) || !is_array($_SESSION['user_modules'])) {
        $_SESSION['user_modules'] = [];
    }
}

function getHighestPriorityRole(array $roles): ?string
{
    $roles = array_values(array_unique(array_filter($roles)));

    if ($roles === []) {
        return null;
    }

    $priorityMap = getRolePriorityMap();

    usort($roles, static function ($left, $right) use ($priorityMap) {
        return ($priorityMap[$right] ?? 0) <=> ($priorityMap[$left] ?? 0);
    });

    return $roles[0] ?? null;
}

function getAssignedModuleRoles(int $moduleId): array
{
    normalizeModuleRoleSession();

    $roles = $_SESSION['user_module_roles'][$moduleId] ?? [];
    $roles = array_values(array_unique(array_filter($roles)));

    return $roles;
}

function userHasAssignedRole(int $moduleId, string $roleName): bool
{
    return in_array($roleName, getAssignedModuleRoles($moduleId), true);
}

function getActiveModuleRole(int $moduleId): ?string
{
    normalizeModuleRoleSession();

    $assignedRoles = getAssignedModuleRoles($moduleId);
    if ($assignedRoles === []) {
        unset($_SESSION['active_module_roles'][$moduleId], $_SESSION['user_modules'][$moduleId]);
        return null;
    }

    $activeRole = $_SESSION['active_module_roles'][$moduleId] ?? null;
    if ($activeRole && in_array($activeRole, $assignedRoles, true)) {
        $_SESSION['user_modules'][$moduleId] = $activeRole;
        return $activeRole;
    }

    $highestRole = getHighestPriorityRole($assignedRoles);
    if ($highestRole !== null) {
        $_SESSION['active_module_roles'][$moduleId] = $highestRole;
        $_SESSION['user_modules'][$moduleId] = $highestRole;

        if ($moduleId === 7) {
            $_SESSION['role_lain2'] = $highestRole;
        }
    }

    return $highestRole;
}

function setActiveModuleRole(int $moduleId, string $roleName): bool
{
    if (!userHasAssignedRole($moduleId, $roleName)) {
        return false;
    }

    normalizeModuleRoleSession();
    $_SESSION['active_module_roles'][$moduleId] = $roleName;
    $_SESSION['user_modules'][$moduleId] = $roleName;

    if ($moduleId === 7) {
        $_SESSION['role_lain2'] = $roleName;
    }

    return true;
}

function handleModuleRoleSwitch(int $moduleId): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    if (($_POST['action'] ?? '') !== 'switch_module_role') {
        return;
    }

    if ((int) ($_POST['module_id'] ?? 0) !== $moduleId) {
        return;
    }

    $selectedRole = trim($_POST['selected_role'] ?? '');
    if ($selectedRole === '') {
        return;
    }

    if (!setActiveModuleRole($moduleId, $selectedRole)) {
        $_SESSION['error'] = 'Peranan yang dipilih tidak sah untuk modul ini.';
    }
}

function renderModuleRoleSwitcher(int $moduleId, string $label = 'Peranan Aktif'): void
{
    $assignedRoles = getAssignedModuleRoles($moduleId);
    if (count($assignedRoles) <= 1) {
        return;
    }

    $currentRole = getActiveModuleRole($moduleId);
    $action = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '', ENT_QUOTES, 'UTF-8');

    echo '<form method="POST" action="' . $action . '" class="form-inline ml-3">';
    echo '<input type="hidden" name="action" value="switch_module_role">';
    echo '<input type="hidden" name="module_id" value="' . $moduleId . '">';
    echo '<label class="mb-0 mr-2"><strong>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</strong></label>';
    echo '<select name="selected_role" class="form-control form-control-sm mr-2" onchange="this.form.submit()">';

    foreach ($assignedRoles as $roleName) {
        $selected = ($roleName === $currentRole) ? ' selected' : '';
        echo '<option value="' . htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') . '"' . $selected . '>';
        echo htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8');
        echo '</option>';
    }

    echo '</select>';
    echo '</form>';
}


function getUserRoleIdTindakan($module_id, $role_name) {
    $user_id = $_SESSION['user_id'];

    $conn = getDbConnection();
    $stmt = $conn->prepare("
        SELECT r.name 
        FROM user_module_roles umr 
        JOIN roles r ON umr.role_id = r.id 
        WHERE umr.user_id = ? 
        AND umr.module_id = ? 
        AND r.name = ? 
        AND r.status = 1
    ");
    $stmt->bind_param("sss", $user_id, $module_id, $role_name);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['name'] : null;
}



function logPLL($conn, $stride_id, $aktiviti, $user_id) {
    $tarikh_aktiviti = date("Y-m-d H:i:s");
    $stmt = $conn->prepare("INSERT INTO pll_log (stride_id, aktiviti, user_id, tarikh_aktiviti) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $stride_id, $aktiviti, $user_id, $tarikh_aktiviti);
    $stmt->execute();
    $stmt->close();
}


function logPU($conn, $stride_id, $aktiviti, $user_id) {
    $tarikh_aktiviti = date("Y-m-d H:i:s");
    $stmt = $conn->prepare("INSERT INTO pu_log (stride_id, aktiviti, user_id, tarikh_aktiviti) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $stride_id, $aktiviti, $user_id, $tarikh_aktiviti);
    $stmt->execute();
    $stmt->close();
} 
