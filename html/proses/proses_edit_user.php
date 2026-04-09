<?php
session_start();
require '../include/protected.php';
require '../config/db.php';

$conn = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id    = intval($_POST['user_id']);
    $name       = trim($_POST['name']);
    $email      = trim($_POST['email']);
    $telephone  = trim($_POST['telephone']);
    $bahagian   = intval($_POST['bahagian']);
    $unit       = intval($_POST['unit']);
    $modules    = isset($_POST['modules']) ? $_POST['modules'] : [];
    $roles      = isset($_POST['roles']) ? $_POST['roles'] : [];
    $multi_role_module_ids = [4, 5, 6, 7];
	
	// Peranan khas: NONE / OSC / BSPT / PA / PENGARAH / KETUA_UNIT
	$peranan_khas = $_POST['peranan_khas'] ?? 'NONE';
	$OSC_role  = ($peranan_khas === 'OSC')  ? 'YES' : 'NO';
	$BPSPT_role = ($peranan_khas === 'BPSPT') ? 'YES' : 'NO';
	$PA_role   = ($peranan_khas === 'PA')   ? 'YES' : 'NO';
	$Pengarah_role = ($peranan_khas === 'PENGARAH') ? 'YES' : 'NO';
	$Ketua_Unit_role = ($peranan_khas === 'KETUA_UNIT') ? 'YES' : 'NO';

	// Guard: maksimum satu 'YES' (0 atau 1 dibenarkan)
	$yesCount = (($OSC_role === 'YES') ? 1 : 0)
			 + (($BPSPT_role === 'YES') ? 1 : 0)
			 + (($PA_role  === 'YES') ? 1 : 0)
			 + (($Pengarah_role  === 'YES') ? 1 : 0)
			 + (($Ketua_Unit_role  === 'YES') ? 1 : 0);

	if ($yesCount > 1) {
		$_SESSION['error'] = "Hanya satu Peranan Khas dibenarkan pada satu masa (OSC atau BSPT atau PA atau Pengarah atau Ketua Unit).";
		$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../pengurusan_pengguna.php';
		header("Location: $redirect");
		exit;
	}

	// 1. Update user info + peranan khas
	$stmt = $conn->prepare("
		UPDATE users
		SET name = ?, email = ?, telephone = ?, bahagian = ?, unit = ?, OSC_role = ?, BPSPT_role = ?, PA_role = ?, Pengarah_role = ?, Ketua_Unit_role = ?
		WHERE id = ?
	");
	$stmt->bind_param(
		"sssiisssssi",
		$name, $email, $telephone, $bahagian, $unit, $OSC_role, $BPSPT_role, $PA_role, $Pengarah_role, $Ketua_Unit_role, $user_id
	);
	$stmt->execute();
	$stmt->close();

    // 2. Delete old module-role mappings
    $conn->query("DELETE FROM user_module_roles WHERE user_id = $user_id");

    // 3. Insert new module-role mappings
    $stmt = $conn->prepare("INSERT INTO user_module_roles (user_id, module_id, role_id) VALUES (?, ?, ?)");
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
            $stmt->bind_param("iii", $user_id, $module_id, $role_id);
            $stmt->execute();
        }
    }
    $stmt->close();

    // ✅ Redirect back to user management with success message
    $_SESSION['success'] = "Maklumat pengguna berjaya dikemaskini.";
	
	$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../pengurusan_pengguna.php';
header("Location: $redirect");

    // header("Location: ../pengurusan_pengguna.php");
    exit;
} else {
    die("Akses tidak sah.");
}
