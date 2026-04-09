<?php
session_start();
require '../config/db.php';

$conn = getDbConnection();

require_once '../functions/email.php';

function generate_uuid() {
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

function generateTempPassword($length = 12) {
    $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $lowercase = 'abcdefghijklmnopqrstuvwxyz';
    $digits = '0123456789';
    $special = '!@#$%^&*()_+';
    $combined = $uppercase . $lowercase . $digits . $special;

    $password = $uppercase[random_int(0, strlen($uppercase) - 1)]
              . $lowercase[random_int(0, strlen($lowercase) - 1)]
              . $digits[random_int(0, strlen($digits) - 1)]
              . $special[random_int(0, strlen($special) - 1)];

    for ($i = 4; $i < $length; $i++) {
        $password .= $combined[random_int(0, strlen($combined) - 1)];
    }

    return str_shuffle($password);
}

function logSyncStatus($conn, $user_id, $system, $status, $message) {
    $stmt = $conn->prepare("INSERT INTO user_sync_status (user_id, system_name, status, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $system, $status, $message);
    $stmt->execute();
    $stmt->close();
} 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nric = trim($_POST['nric']);
    $name = strtoupper(trim($_POST['name']));
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $bahagian = intval($_POST['bahagian']);
    $unit = intval($_POST['unit']);
    $modules = $_POST['modules'] ?? [];
    $roles = $_POST['roles'] ?? [];

    $multi_role_module_ids = [4, 5, 6, 7];

    $checkbox_rnd = isset($_POST['checkbox_rnd']);
    $peranan_rnd = $_POST['peranan_rnd'] ?? null;
    $checkbox_dms = isset($_POST['checkbox_dms']);
    $peranan_dms = $_POST['peranan_dms'] ?? null;
	
	// Peranan Khas: NONE / OSC / BPSPT / PA / PENGARAH / KETUA_UNIT
$peranan_khas = $_POST['peranan_khas'] ?? 'NONE';

$OSC_role   = ($peranan_khas === 'OSC')   ? 'YES' : 'NO';
$BPSPT_role = ($peranan_khas === 'BPSPT') ? 'YES' : 'NO';
$PA_role    = ($peranan_khas === 'PA')    ? 'YES' : 'NO';
$Pengarah_role = ($peranan_khas === 'PENGARAH') ? 'YES' : 'NO';
$Ketua_Unit_role = ($peranan_khas === 'KETUA_UNIT') ? 'YES' : 'NO';

// maksimum 1 role sahaja (0 atau 1 dibenarkan)
$yesCount = (($OSC_role === 'YES') ? 1 : 0)
         + (($BPSPT_role === 'YES') ? 1 : 0)
         + (($PA_role === 'YES') ? 1 : 0)
         + (($Pengarah_role === 'YES') ? 1 : 0)
         + (($Ketua_Unit_role === 'YES') ? 1 : 0);
if ($yesCount > 1) {
    die("Hanya satu Peranan Khas dibenarkan pada satu masa (OSC atau BPSPT atau PA atau Pengarah atau Ketua Unit).");
}

    // if (!preg_match('/^\d{12}$/', $nric)) {
        // die("Invalid NRIC. Must be 12 digits.");
    // }

    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $nric);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        die("User with this email already exists.");
    }
    $check->close();

    $tempPassword = generateTempPassword();
    $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);

    // $stmt = $conn->prepare("INSERT INTO users (username, password, name,  email, telephone, bahagian, unit) VALUES (?, ?, ?, ?, ?, ?, ?)");
    // $stmt->bind_param("sssssii", $nric, $hashedPassword, $name,  $email, $telephone, $bahagian, $unit);

$stmt = $conn->prepare("
    INSERT INTO users
    (username, password, name, email, telephone, bahagian, unit, OSC_role, BPSPT_role, PA_role, Pengarah_role, Ketua_Unit_role)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param(
    "sssssiisssss",
    $nric, $hashedPassword, $name, $email, $telephone, $bahagian, $unit, $OSC_role, $BPSPT_role, $PA_role, $Pengarah_role, $Ketua_Unit_role
);

    if ($stmt->execute()) {
        $user_idx = $stmt->insert_id;

        $roleInsert = $conn->prepare("INSERT INTO user_module_roles (user_id, module_id, role_id) VALUES (?, ?, ?)");
        foreach ($modules as $module_id) {
            $module_id = (int) $module_id;
            $selectedRoles = $roles[$module_id] ?? [];

            if (!is_array($selectedRoles)) {
                $selectedRoles = [$selectedRoles];
            }

            $selectedRoles = array_values(array_unique(array_filter(array_map('intval', $selectedRoles))));

            if (!in_array($module_id, $multi_role_module_ids, true) && !empty($selectedRoles)) {
                $selectedRoles = [reset($selectedRoles)];
            }

            foreach ($selectedRoles as $role_id) {
                $roleInsert->bind_param("iii", $user_idx, $module_id, $role_id);
                $roleInsert->execute();
            }
        }
        $roleInsert->close();
		
		
		
		
		
		
		$lastname = '';
		$language = 'english';
		$yes = 'YES';
		
        // Register to RND
        if ($checkbox_rnd) {
            $pmo = new mysqli('localhost', 'admin', 'AmcorpQuasoft2024!', 'pmo');
            if ($pmo->connect_error) {
                logSyncStatus($conn, $user_idx, 'RND', 'Failed', $pmo->connect_error);
            } else {
                $stmt_rnd = $pmo->prepare("INSERT INTO rise_users (first_name, last_name, language, user_type, is_admin, email, password, status, client_id, client_permissions) VALUES (?, ?, ?, 'staff', '0', ?, ?, 'active', '0', 'all')");
                $stmt_rnd->bind_param("sssss", $name, $lastname, $language, $email, $hashedPassword);
                if ($stmt_rnd->execute()) {
                    logSyncStatus($conn, $user_idx, 'RND', 'Success', 'Success');
					
					$stmt_update_user = $conn->prepare("UPDATE users SET register_rnd = ? WHERE id = ?");
					$stmt_update_user->bind_param("ss", $yes, $user_idx);
					$stmt_update_user->execute();
					
                } else {
                    logSyncStatus($conn, $user_idx, 'RND', 'Failed', $stmt_rnd->error);
                }
                $stmt_rnd->close();
                $pmo->close();
            }
        }
		




		// Register to DMS
		if ($checkbox_dms) {
			
			$zero = 0;
			$qdms = new mysqli('localhost', 'admin', 'AmcorpQuasoft2024!', 'qdms');
			if ($qdms->connect_error) {
				logSyncStatus($conn, $user_idx, 'DMS', 'Failed', $qdms->connect_error);
			} else {
				$dms_user_id = generate_uuid(); // for users.id
				$dms_userRole_id = generate_uuid(); // for userRoles.id

				// Insert into users table
				$stmt_dms = $qdms->prepare("INSERT INTO users (id, firstName, userName, email, password, isDeleted) VALUES (?, ?, ?, ?, ?, ?)");
				$stmt_dms->bind_param("ssssss", $dms_user_id, $name, $nric, $email, $hashedPassword, $zero);

				if ($stmt_dms->execute()) {
					// Insert into userRoles table
					$stmt_role = $qdms->prepare("INSERT INTO userRoles (id, userId, roleId) VALUES (?, ?, ?)");
					$stmt_role->bind_param("sss", $dms_userRole_id, $dms_user_id, $peranan_dms);

					if ($stmt_role->execute()) {
						logSyncStatus($conn, $user_idx, 'DMS', 'Success', 'Success');
						
						$stmt_update_user = $conn->prepare("UPDATE users SET register_dms = ? WHERE id = ?");
						$stmt_update_user->bind_param("ss", $yes, $user_idx);
						$stmt_update_user->execute();
					
					} else {
						logSyncStatus($conn, $user_idx, 'DMS', 'Failed inserting role', $stmt_role->error);
					}
					$stmt_role->close();
				} else {
					logSyncStatus($conn, $user_idx, 'DMS', 'Failed inserting user', $stmt_dms->error);
				}

				$stmt_dms->close();
				$qdms->close();
			}
		}

		
		// Build the email content
		$systems_registered = [];
		if ($checkbox_rnd) {
			$systems_registered[] = "Sistem RND";
		}
		if ($checkbox_dms) {
			$systems_registered[] = "Sistem DMS";
		}

		$systemInfo = count($systems_registered) > 0
			? '<p>Anda juga telah didaftarkan ke sistem berikut:</p><ul><li>' . implode('</li><li>', $systems_registered) . '</li></ul>'
			: '';

		$subject = "[eSMMB] Maklumat Akaun Baharu";
		$bodyHtml = "
		<p>Assalamualaikum dan Salam Sejahtera,</p>
		<p>Berikut adalah maklumat akaun sementara anda untuk log masuk ke sistem:</p>
		<ul>
		<li><strong>Username (Email):</strong> {$email}</li>
		<li><strong>Kata Laluan Sementara:</strong> {$tempPassword}</li>
		</ul>
		<p>Sila log masuk dan tukar kata laluan anda secepat mungkin.</p>
		{$systemInfo}
		<p>Sekian, terima kasih.<br>Sistem eSMMB STRIDE</p>
		";

		$sendSuccess = send_email($email, $subject, $bodyHtml, 'Pendaftaran Akaun');

		// Optional: log if email failed
		if (!$sendSuccess) {
			error_log("Failed to send welcome email to $email");
		}


        echo "<script>
            alert('Pengguna berjaya didaftarkan. Pengguna akan dimaklumkan melalui emel.');
            window.location.href = '../pengurusan_pengguna.php';
        </script>";
    } else {
        echo "Ralat semasa mendaftar pengguna: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>
