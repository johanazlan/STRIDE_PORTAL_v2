<?php
session_start();
require 'include/protected.php';
require 'config/db.php';
require_once 'functions/functions.php';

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

// $unique_id =  generateRandomString(); // Example output: a9f3d8e7b2c1

// $stride_id = 'KP/STRIDE/'.$unique_id;



$user_id = $_SESSION['user_id']; 
$date_created = date('Y-m-d H:i:s');

// Retrieve and sanitize form data 
$applicant_type   = clean_input($_POST['applicant_type'] ?? '');
$name             = clean_input($_POST['name'] ?? '');
$nric             = clean_input($_POST['nric'] ?? null);
$jawatan             = clean_input($_POST['jawatan'] ?? null);
$telephone        = clean_input($_POST['telephone'] ?? '');
$telephone_office  = clean_input($_POST['telephone_office'] ?? '');
$email            = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$address          = clean_input($_POST['address'] ?? '');
$company_name     = clean_input($_POST['company_name'] ?? null);
$sebutharga     = clean_input($_POST['sebutharga'] ?? null);


list($data1, $data2) = explode('|', $sebutharga);

// echo $data1; // Output: 12345
// echo $data2; // Output: TR-2025

$bilangan_contoh     = clean_input($_POST['bilangan_contoh'] ?? null);
$pengenalan_contoh_ujian     = clean_input($_POST['pengenalan_contoh_ujian'] ?? null);


$jenis_permohonan   = '3'; //clean_input($_POST['jenis_permohonan'] ?? null);
$tat        = '30'; //clean_input($_POST['tat'] ?? '');
$rujukan_pelanggan     = clean_input($_POST['rujukan_pelanggan'] ?? '');
$rujukan_tender   = clean_input($_POST['rujukan_tender'] ?? '');
$ujian   = clean_input($_POST['ujian'] ?? '');
$sampel   = clean_input($_POST['sampel'] ?? '');
$tajuk   = clean_input($_POST['tajuk'] ?? '');
$lokasi   = clean_input($_POST['lokasi'] ?? '');
$ownership   = clean_input($_POST['tender_bahagian'] ?? '');
$ownership_unit   = clean_input($_POST['tender_unit'] ?? '');
$tarikh_permohonan_raw = clean_input($_POST['tarikh_permohonan'] ?? '');
$tarikh_terima_surat_raw = clean_input($_POST['tarikh_terima_surat'] ?? '');
$tarikh_jangka_terima_sampel_raw = clean_input($_POST['tarikh_jangka_terima_sampel'] ?? '');

// Convert to yyyy-mm-dd
$tarikh_permohonan = null;
$tarikh_terima_surat = null;

if (!empty($tarikh_permohonan_raw)) {
    $date = DateTime::createFromFormat('d-m-Y', $tarikh_permohonan_raw);
    $tarikh_permohonan = $date ? $date->format('Y-m-d') : null;
}

if (!empty($tarikh_terima_surat_raw)) {
    $date = DateTime::createFromFormat('d-m-Y', $tarikh_terima_surat_raw);
    $tarikh_terima_surat = $date ? $date->format('Y-m-d') : null;
}

if (!empty($tarikh_jangka_terima_sampel_raw)) {
    $date = DateTime::createFromFormat('d-m-Y', $tarikh_jangka_terima_sampel_raw);
    $tarikh_jangka_terima_sampel = $date ? $date->format('Y-m-d') : null;
}

$penghantar_nama     = clean_input($_POST['penghantar_nama'] ?? null);
$penghantar_nric     = clean_input($_POST['penghantar_nric'] ?? null);
$penghantar_emel     = filter_var(trim($_POST['penghantar_emel'] ?? ''), FILTER_SANITIZE_EMAIL); 
$penghantar_telefon     = clean_input($_POST['penghantar_telefon'] ?? null);
$penghantar_jawatan     = clean_input($_POST['penghantar_jawatan'] ?? null);

$tindakan = 'Pengesah';

$bahagian = $_SESSION['user_bahagian'];
$unit = $_SESSION['user_unit'];



// Ambil tahun dari field tarikh_terima_surat yang user isi
$year_full = date('Y', strtotime($tarikh_terima_surat)); // contoh: 2025
$year_short = date('y', strtotime($tarikh_terima_surat)); // contoh: 25

// Kira jumlah rekod dalam tahun yang sama
$query = "SELECT COUNT(*) as total 
          FROM permohonan_ujian 
          WHERE YEAR(tarikh_terima_surat) = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $year_full);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$current_total = (int)$row['total'];

// Tambah 1 untuk nombor seterusnya
$next_number = str_pad($current_total + 1, 5, '0', STR_PAD_LEFT);

// Bentuk stride_id = Y/00001
$stride_id = $year_short . "/" . $next_number;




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
$query = "SELECT id FROM applicants WHERE name = ? and email = ?"; //OR company_reg_no = ? OR email = ?
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $name, $email); //, $company_reg_no, $email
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
                name = ?, company_name = ?, telephone = ?, address = ?, email = ?, designation = ?,  date_updated = NOW() ,
				telephone_office = ?
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssssssi", $name, $company_name, $telephone, $address,$email, $jawatan, $telephone_office,  $applicant_id);
    if (!$stmt->execute()) {
        echo json_encode(["status" => "error", "message" => "Gagal mengemaskini rekod pelanggan."]);
        exit;
    }
    $stmt->close();
} else {
    // Insert new applicant and get new applicant_id
    $query = "INSERT INTO applicants (telephone_office, category_id, name, nric, designation, company_name, email, telephone, address,  date_created) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?,  NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssssssss",$telephone_office, $applicant_type, $name, $nric, $jawatan, $company_name, $email, $telephone, $address );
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


///////////code utk clone table permohonan_sebut_harga dan senarai_sebut_harga bermula

// Step 1: Get the existing record from Table A (e.g., applicants)
$queryA = "SELECT * FROM permohonan_sebutharga  WHERE portal_id = ?";
$stmtA = $conn->prepare($queryA);
$stmtA->bind_param("s", $data1);
$stmtA->execute();
$resultA = $stmtA->get_result();

if ($rowA = $resultA->fetch_assoc()) {
    
    // Step 3: Clone related records in Table B (e.g., applicant_documents)
$queryB = "SELECT * FROM senarai_sebut_harga WHERE portal_id = ?";
$stmtB = $conn->prepare($queryB);
$stmtB->bind_param("s", $data1);
$stmtB->execute();
$resultB = $stmtB->get_result();

while ($rowB = $resultB->fetch_assoc()) {
    // Remove unwanted keys
    unset($rowB['id']);
    unset($rowB['portal_id']);

    // Set new values
    $rowB['portal_id'] = $stride_id;
    $rowB['status_quotation'] = 'Approved';
    $rowB['approved_by'] = '';
	$rowB['action_status'] = 'Selesai';

    // Build query
    $columnsB = implode(", ", array_keys($rowB));
    $placeholdersB = implode(", ", array_fill(0, count($rowB), '?')); 
    $typesB = str_repeat("s", count($rowB)); // all string fields

    $queryInsertB = "INSERT INTO senarai_sebut_harga ($columnsB) VALUES ($placeholdersB)";
    $stmtInsertB = $conn->prepare($queryInsertB);
    $valuesB = array_values($rowB);

    $stmtInsertB->bind_param($typesB, ...$valuesB);
    $stmtInsertB->execute();
    $stmtInsertB->close();
}


    echo "Record cloned successfully with new ID = $stride_id";

} else {
    echo "Original record not found.";
}




///////////



// Insert permohonan_ujian_tender
$status_mohon = '1';
$status_semak = '0';
$status_selesai = '1';




$query = "INSERT INTO permohonan_ujian (ownership, unit_ownership, applicant_id, stride_id, application_id, rujukan_pelanggan,  rujukan_tender, rujukan_penender, ujian, tat,
            penghantar_nama, penghantar_nric, penghantar_telefon, penghantar_emel, penghantar_jawatan,
            submitted_by, submitted_bahagian, submitted_unit,  id_tindakan, status_mohon, status_sah, lokasi_penyimpanan, 
			tajuk, sampel, tarikh_permohonan, tarikh_terima_surat,status_mohon_sebutharga, id_sebutharga,
			bilangan_contoh,pengenalan_contoh_ujian, tarikh_jangka_terima_sampel ) 
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?,?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,  ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($query);
$stmt->bind_param("sssssssssssssssssssssssssssssss", 
    $ownership, $ownership_unit, $applicant_id, $stride_id, $jenis_permohonan, $rujukan_pelanggan,$data2 , $rujukan_tender, $ujian, $tat,
    $penghantar_nama, $penghantar_nric, $penghantar_telefon, $penghantar_emel, $penghantar_jawatan, 
    $user_id, $bahagian, $unit,  $tindakan, $status_mohon, $status_semak, $lokasi, $tajuk, $sampel,$tarikh_permohonan, $tarikh_terima_surat,
	$status_selesai, $data1, $bilangan_contoh,$pengenalan_contoh_ujian, $tarikh_jangka_terima_sampel // ✅ Now using variables instead of hardcoded values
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

logPU($conn, $stride_id, "DAFTAR PERMOHONAN UJIAN TENDER BARU", $_SESSION['user_id']);
// Return permohonan_id so Dropzone can use it for file uploads
ob_end_clean();
echo json_encode(["status" => "success", "message" => "Permohonan berjaya disimpan!", "permohonan_id" => $permohonan_id]);


?>
