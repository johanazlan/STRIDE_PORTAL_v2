<?php
session_start();
require '../config/db.php';
require '../functions/functions.php'; // Include your functions file

$conn = getDbConnection();

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
	die('CSRF validation failed');
    exit;
}

unset($_SESSION['csrf_token']);

// Ensure user is authenticated
if (!isset($_SESSION['user_id'])) {
    die("Akses ditolak.");
}

$user_id = $_SESSION['user_id'];
$created_at = date("Y-m-d H:i:s");



// Sanitize and get form input
$id = $_POST['id'] ?? null;
$status = $_POST['approval_status'] ?? '';
$remarks = $_POST['approval_remarks'] ?? '';
// $rujukan_elims = $_POST['rujukan_elims'] ?? '';

$rujukan_tender = $_POST['rujukan_tender'] ?? null;
$rujukan_elims = $_POST['rujukan_elims'] ?? null;

// die("$status -- $remarks -- $rujukan_elims -- $rujukan_tender");

if (!$rujukan_elims || !$status) {
    die("Data tidak lengkap.");
}

// Convert status from display to database value
// if ($status === 'Pre-Approved') {
    // $status_value = 'Pre-Approved';
// } elseif ($status === 'Rejected') {
    // $status_value = 'Rejected';
// } else { 
    // die("Status tidak sah.");
// }

// Prepare SQL statement to update the record
$stmt = $conn->prepare("UPDATE senarai_sebut_harga  
                        SET status_quotation = ?, status_remark = ?, approved_by = ?, approved_at = ? , status = 'Pending'
                        WHERE quotation_reference = ?");
$stmt->bind_param("ssiss", $status_value, $remarks, $user_id, $created_at, $rujukan_elims);

if ($stmt->execute()) {
    // Redirect with success flash or message
    $_SESSION['flash_success'] = "Pengesahan berjaya dikemaskini.";
} else {
    $_SESSION['flash_error'] = "Ralat semasa mengemaskini pengesahan.";
}

$stmt->close();
$conn->close();

// Redirect back to the page (adjust filename if needed)
header("Location: ../pengurusan_sebutharga.php");
exit;
?>
