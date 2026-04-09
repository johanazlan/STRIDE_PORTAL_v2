<?php
session_start();
require 'include/protected.php';
require 'config/db.php';

$conn = getDbConnection();
// Ensure no previous output before JSON response
ob_start(); // Start output buffering

// Function to securely trim and sanitize input
function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function generateRandomString($length = 6) {
    return substr(bin2hex(random_bytes($length)), 0, $length);
}

$unique_id =  generateRandomString(); // Example output: a9f3d8e7b2c1

$stride_id = 'KP/STRIDE/'.$unique_id;

$user_id = $_SESSION['user_id']; 
$date_created = date('Y-m-d H:i:s');

// Retrieve and sanitize form data
$applicant_type   = clean_input($_POST['applicant_type'] ?? '');
$name             = clean_input($_POST['name'] ?? '');
$nric             = clean_input($_POST['nric'] ?? null);
$jawatan             = clean_input($_POST['jawatan'] ?? null);
$telephone        = clean_input($_POST['telephone'] ?? '');
$email            = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$address          = clean_input($_POST['address'] ?? '');
$company_name     = clean_input($_POST['company_name'] ?? null);

$jenis_permohonan   = clean_input($_POST['jenis_permohonan'] ?? null);
$tat        = clean_input($_POST['tat'] ?? '');
$rujukan_pelanggan     = clean_input($_POST['rujukan_pelanggan'] ?? '');
$rujukan_tender   = clean_input($_POST['rujukan_tender'] ?? '');
$ujian   = clean_input($_POST['ujian'] ?? '');
$lokasi   = clean_input($_POST['lokasi'] ?? '');
$$ownership   = clean_input($_POST['bahagian'] ?? '');
$unit   = clean_input($_POST['unit'] ?? '');

$penghantar_nama     = clean_input($_POST['penghantar_nama'] ?? null);
$penghantar_nric     = clean_input($_POST['penghantar_nric'] ?? null);
$penghantar_emel     = filter_var(trim($_POST['penghantar_emel'] ?? ''), FILTER_SANITIZE_EMAIL); 
$penghantar_telefon     = clean_input($_POST['penghantar_telefon'] ?? null);
$penghantar_jawatan     = clean_input($_POST['penghantar_jawatan'] ?? null);

$tindakan = 'Pengesah';
// $ownership = '1'; //Ketua Pengarah

// Peranan Pengguna
// Level 1 - Pemohon - Open
// Level 2 - Penyemak - Ketua Pengarah
// Level 3 - Penerima - Pengarah Bahagian
// Level 4 - Pelaksana - Ketua Unit / Pegawai
// Level 5 - Pelulus - Ketua Pengarah
// Level 6 - Kewangan - Bahagian Kewangan
// Level 7 - OSC - One Stop Center

$bahagian = $_SESSION['user_bahagian'];
$unit = $_SESSION['user_unit'];




// Check if reference_no or rujukan_tender already exists
$query = "SELECT id FROM permohonan_ujian WHERE rujukan_pelanggan = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $rujukan_pelanggan);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    ob_end_clean(); // Clear output buffer
    echo json_encode(["status" => "exists", "message" => "Rekod dengan nombor rujukan yang dimasukkan sudah wujud!"]);
    exit;
}
$stmt->close();




// Check if applicant exists (based on NRIC, company_reg_no, or email) 
$query = "SELECT id FROM applicants WHERE nric = ?"; //OR company_reg_no = ? OR email = ?
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $nric); //, $company_reg_no, $email
$stmt->execute();
$stmt->store_result(); // Ensure we store the result

if ($stmt->num_rows > 0) {
    $stmt->bind_result($applicant_id);
    $stmt->fetch();
} else {
    $applicant_id = null; // Ensure it's null if no record found
}
$stmt->close();

if ($applicant_id) {
    // Update existing applicant
    $query = "UPDATE applicants SET 
                name = ?, company_name = ?, telephone = ?, address = ?, email = ?, designation = ?,  date_updated = NOW() 
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssssssi", $name, $company_name, $telephone, $address,$email, $jawatan,  $applicant_id);
    if (!$stmt->execute()) {
        echo json_encode(["status" => "error", "message" => "Gagal mengemaskini rekod pelanggan."]);
        exit;
    }
    $stmt->close();
} else {
    // Insert new applicant and get new applicant_id
    $query = "INSERT INTO applicants (category_id, name, nric, designation, company_name, email, telephone, address,  date_created) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?,  NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssssssss", $applicant_type, $name, $nric, $jawatan, $company_name, $email, $telephone, $address );
    if ($stmt->execute()) {
        $applicant_id = $stmt->insert_id; // Ensure the correct applicant_id is assigned
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal mendaftar rekod pelanggan."]);
        exit;
    }
    $stmt->close();
}

// Ensure applicant_id is valid before continuing
if (!$applicant_id) {
    echo json_encode(["status" => "error", "message" => "Kesalahan: ID pemohon tidak sah."]);
    exit;
}



// Insert permohonan_ujian_tender
$status_mohon = '1';
$status_semak = '0';

$query = "INSERT INTO permohonan_ujian (ownership, applicant_id, stride_id, application_id, rujukan_pelanggan,  rujukan_tender, ujian, tat,
            penghantar_nama, penghantar_nric, penghantar_telefon, penghantar_emel, penghantar_jawatan,
            submitted_by, submitted_bahagian, submitted_unit,  id_tindakan, status_mohon, status_semak, lokasi_penyimpan) 
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?,?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($query);
$stmt->bind_param("sssssssssssssssssss", 
    $ownership, $applicant_id, $stride_id, $jenis_permohonan, $rujukan_pelanggan, $rujukan_tender, $ujian, $tat,
    $penghantar_nama, $penghantar_nric, $penghantar_telefon, $penghantar_emel, $penghantar_jawatan, 
    $user_id, $bahagian, $unit,  $tindakan, $status_mohon, $status_semak, $lokasi // ✅ Now using variables instead of hardcoded values
);

if ($stmt->execute()) {
    $permohonan_id = $stmt->insert_id;
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menyimpan permohonan."]);
    exit;
}
$stmt->close();




// Ensure a valid `permohonan_id` before handling file uploads
if (!$permohonan_id) {
    ob_end_clean();
    echo json_encode(["status" => "error", "message" => "Kesalahan: ID permohonan tidak sah."]);
    exit;
}

// Return permohonan_id so Dropzone can use it for file uploads
ob_end_clean();
echo json_encode(["status" => "success", "message" => "Permohonan berjaya disimpan!", "permohonan_id" => $permohonan_id]);


?>
