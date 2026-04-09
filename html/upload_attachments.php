<?php
session_start();
require 'include/protected.php';
require 'config/db.php';
require_once __DIR__ . '/config/config.php';
$conn = getDbConnection();

// ✅ Set new upload directory outside web root
// $upload_dir = "/var/www/s1.zone82.com/uploads/"; 
$upload_dir = UPLOADS_BASE . '/';


// ✅ Check if file is uploaded
if (!isset($_FILES['file']) || empty($_FILES['file']['name'])) {
    echo json_encode(["status" => "error", "message" => "No file uploaded."]);
    exit;
}

// ✅ Get `permohonan_id` and `kategori`
$permohonan_id = $_POST['permohonan_id'] ?? null;
$kategori = $_POST['kategori'] ?? null;
$user_id = 'addin'; // Adjust this with session username if needed

if (!$permohonan_id) {
    echo json_encode(["status" => "error", "message" => "No permohonan ID provided."]);
    exit;
}

$file_name = $_FILES['file']['name'];
$file_tmp = $_FILES['file']['tmp_name'];

// ✅ Generate unique filename
$unique_filename = time() . "_" . bin2hex(random_bytes(5)) . "." . pathinfo($file_name, PATHINFO_EXTENSION);
$file_path = $upload_dir . $unique_filename;

// ✅ Move uploaded file to new directory
if (move_uploaded_file($file_tmp, $file_path)) {
    // ✅ Store **relative** path in database (remove absolute path for security)
  //  $relative_path = str_replace("/var/www/s1.zone82.com/", "", $file_path);
$relative_path = str_replace(PROJECT_ROOT, "", $file_path);
    // ✅ Insert file record into `attachments` table
    $query = "INSERT INTO attachments (permohonan_type, permohonan_id, file_path, file_name, uploaded_by, date_uploaded) 
              VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sisss", $kategori, $permohonan_id, $relative_path, $file_name, $user_id);
    $stmt->execute();
    
    echo json_encode(["status" => "success", "message" => "File uploaded successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to upload file"]);
}
?>
