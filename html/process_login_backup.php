<?php
session_start();
require 'config/db.php';  // Ensure database connection
require 'functions/functions.php'; // Include your functions file
header('Content-Type: application/json'); // Ensure JSON response


$conn = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);


if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
	die('CSRF validation failed');
    exit;
}

unset($_SESSION['csrf_token']);


    // Query to fetch user details
    $query = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if user exists
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $user['password'])) {
            // Store user details in session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_bahagian'] = $user['bahagian'];
			$_SESSION['user_email'] = $user['email'];
            $_SESSION['user_unit'] = $user['unit'];
            $_SESSION['authenticated'] = true;
            session_regenerate_id(true);

            // Store user roles
            $_SESSION['OSC_role'] = $user['OSC_role'];
            $_SESSION['BPSPT_role'] = $user['BPSPT_role'];
            $_SESSION['PA_role'] = $user['PA_role'];
 
			
			// Fetch assigned modules and roles
				$module_roles = [];
				$role_query = "SELECT umr.module_id, r.name AS role_name FROM user_module_roles umr 
							   JOIN roles r ON umr.role_id = r.id 
							   WHERE umr.user_id = ?";
				$stmt_roles = $conn->prepare($role_query);
				$stmt_roles->bind_param("i", $user['id']);
				$stmt_roles->execute();
				$result_roles = $stmt_roles->get_result();

				while ($row = $result_roles->fetch_assoc()) {
					$module_roles[$row['module_id']] = $row['role_name']; // e.g., [4 => 'Pengguna']
				}
				$_SESSION['user_modules'] = $module_roles;


			
            echo json_encode(["status" => "success", "message" => "Berjaya log masuk!", "redirect" => "dashboard.php"]);
            exit;
        } else {
            // Incorrect password
            echo json_encode(["status" => "error", "message" => "Nama pengguna atau kata laluan salah."]);
            exit;
        }
    } else {
        // User not found
        echo json_encode(["status" => "error", "message" => "Akaun tidak ditemui."]);
        exit;
    }
}
?>
