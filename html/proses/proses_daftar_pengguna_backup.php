<?php
session_start();
require '../config/db.php';


$conn = getDbConnection();

// Helper: Generate temp password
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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize inputs
    $nric = trim($_POST['nric']);
    $name = strtoupper(trim($_POST['name']));
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $bahagian = intval($_POST['bahagian']);
    $unit = intval($_POST['unit']);
    $modules = $_POST['modules'] ?? [];
    $roles = $_POST['roles'] ?? [];

    // NRIC validation
    if (!preg_match('/^\d{12}$/', $nric)) {
        die("Invalid NRIC. Must be 12 digits.");
    }

    // Check if user exists
    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $nric);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        die("User with this NRIC already exists.");
    }
    $check->close();

    // Generate temporary password
    $tempPassword = generateTempPassword();
    $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);

    // Insert into `users` table
    $stmt = $conn->prepare("INSERT INTO users (username, password, name, nric, email, telephone, bahagian, unit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssii", $nric, $hashedPassword, $name, $nric, $email, $telephone, $bahagian, $unit);

    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;

        // Insert user_module_roles
        $roleInsert = $conn->prepare("INSERT INTO user_module_roles (user_id, module_id, role_id) VALUES (?, ?, ?)");

        foreach ($modules as $module_id) {
            if (isset($roles[$module_id])) {
                $role_id = intval($roles[$module_id]);
                $roleInsert->bind_param("iii", $user_id, $module_id, $role_id);
                $roleInsert->execute();
            }
        }

        // Optional: Log registration or send email
        echo "<script>
            alert('Pengguna berjaya didaftarkan. Kata laluan sementara: {$tempPassword}');
            window.location.href = '../pengurusan_pengguna.php';
        </script>";

    } else {
        echo "Ralat semasa mendaftar pengguna: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>
