<?php

declare(strict_types=1);

ob_start();
header('Content-Type: application/json; charset=utf-8');

require dirname(__DIR__, 2) . '/base.php';

require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/config/email.php'; // ✅ ensure SECURE_ATTACH_BASE exists
require_once BASE_PATH . '/functions/functions.php';
require_once BASE_PATH . '/functions/email_functions.php';
require_once BASE_PATH . '/functions/indemnity_pdf.php';

// Log errors to file (no display)
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/quotation_webhook_error.log');

function respond_json(int $code, array $payload): void {
    http_response_code($code);
    if (ob_get_level() > 0) ob_clean();
    echo json_encode($payload);
    exit;
}

$expected_apikey = "QPjUx34B7W9ED8DllikJZDy+XKlALodGqnxbW/9iRGHEOzDAZtNjO0/H6IUGz1Zx";
$uploadDir = rtrim(SECURE_ATTACH_BASE, '/') . '/';


// Logging incoming requests for debugging
file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] Incoming POST: " . json_encode($_POST) . "\n", FILE_APPEND);
file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] _FILES: " . print_r($_FILES, true) . "\n", FILE_APPEND);

// 1. Validate presence of all expected fields
$portal_id           = $_POST['portal_id'] ?? null;
$status              = $_POST['status'] ?? null;
$quotation_reference = $_POST['quotation_reference'] ?? null;
$amount              = $_POST['amount'] ?? null;
$quotation_date      = $_POST['quotation_date'] ?? null;
$apikey              = $_POST['apikey'] ?? null;

// 2. Validate API key
if (!$apikey || $apikey !== $expected_apikey) {
    http_response_code(403);

    echo json_encode(["status" => "failed", "message" => "Unauthorized"]);
    exit;
}

// 3. Validate fields
if (!$portal_id || !$status || !$quotation_reference || !$amount) {
    http_response_code(422);
	ob_clean();
	header('Content-Type: application/json');
    echo json_encode(["status" => "failed", "message" => "Missing required fields"]);
    exit;
}

// 4. Validate file uploads (accept single or multiple files)
if (!isset($_FILES['files'])) {
    http_response_code(422);
	
	ob_clean();
	header('Content-Type: application/json');

    echo json_encode(["status" => "failed", "message" => "Files not found"]);
    exit;
}

$filesArray = [];

foreach ($_FILES as $field => $f) {
    if (is_array($f['name'])) {
        $count = count($f['name']);
        for ($i = 0; $i < $count; $i++) {
            $filesArray[] = [
                'name'     => $f['name'][$i],
                'type'     => $f['type'][$i],
                'tmp_name' => $f['tmp_name'][$i],
                'error'    => $f['error'][$i],
                'size'     => $f['size'][$i],
            ];
        }
    } else {
        // single file
        $filesArray[] = [
            'name'     => $f['name'],
            'type'     => $f['type'],
            'tmp_name' => $f['tmp_name'],
            'error'    => $f['error'],
            'size'     => $f['size'],
        ];
    }
}

// Optional: log request content type & fields for debugging
file_put_contents("quotation_webhook.log",
    "[".date('Y-m-d H:i:s')."] CONTENT_TYPE=".$_SERVER['CONTENT_TYPE']."\n",
    FILE_APPEND
);

if (empty($filesArray)) { 
    http_response_code(422);
		
	ob_clean();
	header('Content-Type: application/json');

	
    echo json_encode(["status" => "failed", "message" => "No uploaded files received"]);
    exit;
}

// 5. Process uploaded files: find PDF and XLSX, store with unique names
$pdf_filename = null;
$xlsx_filename = null;

foreach ($filesArray as $file) {
    $origName = $file['name'];
    $tmpName  = $file['tmp_name'];
    $error    = $file['error'];

    if ($error !== UPLOAD_ERR_OK) continue;

    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    //$safeName = $portal_id . "_" . uniqid() . "." . $ext; // unique file name
	
	$safe_portal_id = preg_replace('/[^A-Za-z0-9_\-]/', '_', $portal_id);
	$safeName = $safe_portal_id . "_" . uniqid() . "." . $ext;

    // Add deeper debug before move
    file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] move_uploaded_file debug: tmpName=$tmpName, exists=".(file_exists($tmpName) ? 'yes' : 'no').", is_uploaded_file=".(is_uploaded_file($tmpName) ? 'yes' : 'no').", dest=".$uploadDir . $safeName."\n", FILE_APPEND);

    if (!move_uploaded_file($tmpName, $uploadDir . $safeName)) {
        $errMsg = "move_uploaded_file failed for $origName. ";
        if (!is_writable($uploadDir)) {
            $errMsg .= "Upload dir is not writable. ";
        }
        if (!file_exists($tmpName)) {
            $errMsg .= "Temp file does not exist ($tmpName). ";
        }
        if (!is_uploaded_file($tmpName)) {
            $errMsg .= "is_uploaded_file returns false for $tmpName. ";
        }
        $errMsg .= "uploadDir=$uploadDir, safeName=$safeName";
        file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] $errMsg\n", FILE_APPEND);
        	
	ob_clean();
	header('Content-Type: application/json');

		echo json_encode(["status" => "failed", "message" => $errMsg]);
        exit;
    }

    // Save file name based on type
    if ($ext === 'pdf') {
        $pdf_filename = $safeName;
    } elseif ($ext === 'xlsx') {
        $xlsx_filename = $safeName;
    }
}

// At least PDF must exist
if (!$pdf_filename) {
    http_response_code(422);
		
	ob_clean();
	header('Content-Type: application/json');

    echo json_encode(["status" => "failed", "message" => "Missing PDF file"]);
    exit;
}


$statusreceived = 'Received';
$conn = getDbConnection();

if($status == 'Draft') { 
// 7. Open DB and Check for duplicate quotation_reference for this portal_id


$check = $conn->prepare("SELECT id FROM senarai_sebut_harga WHERE portal_id = ? AND quotation_reference = ?");
$check->bind_param("ss", $portal_id, $quotation_reference);
$check->execute(); 
$check->store_result();
if ($check->num_rows > 0) {
	
		
	ob_clean();
	header('Content-Type: application/json');


    echo json_encode(["status" => "failed", "message" => "Duplicate quotation received"]); 
    exit;
}

// 8. Update status in permohonan_sebutharga
$update = $conn->prepare("UPDATE permohonan_sebutharga SET status = ? WHERE portal_id = ?");
$update->bind_param("ss", $statusreceived, $portal_id);
if (!$update->execute()) {
    file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] Update failed: " . $update->error . "\n", FILE_APPEND);
    	
	ob_clean();
	header('Content-Type: application/json');

	echo json_encode(["status" => "failed", "message" => "Update error: " . $update->error]);
    exit;
}

// 9. Insert new record (PDF is mandatory, XLSX optional)
$insert = $conn->prepare("INSERT INTO senarai_sebut_harga 
    (portal_id, quotation_reference, quotation_amount, quotation_filename, quotation_attachment, quotation_date) 
    VALUES (?, ?, ?, ?, ?, ?)");
$insert->bind_param("ssssss", $portal_id, $quotation_reference, $amount, $pdf_filename, $xlsx_filename, $quotation_date);
if (!$insert->execute()) {
    file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] Insert failed: " . $insert->error . "\n", FILE_APPEND);
    	
	ob_clean();
	header('Content-Type: application/json');

	echo json_encode(["status" => "failed", "message" => "Insert error: " . $insert->error]);
    exit;
}

} 


if($status == 'Approved') { 

$templateCode = 'sending_approved_quotation';

$update = $conn->prepare("UPDATE senarai_sebut_harga SET status_quotation = ?, final_quotation_filename = ? , quotation_date = ? 
WHERE portal_id = ? AND quotation_reference = ?");
$update->bind_param("sssss", $status, $pdf_filename, $quotation_date, $portal_id, $quotation_reference); 

if (!$update->execute()) {
    file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] Update failed: " . $update->error . "\n", FILE_APPEND);
    
		
	ob_clean();
	header('Content-Type: application/json');


	echo json_encode(["status" => "failed", "message" => "Update error: " . $update->error]);
    exit;
}

    // ===================== add query start here =====================
    $sql = "SELECT a.name, a.email, a.address, a.company_name
            FROM permohonan_ujian pu
            JOIN applicants a ON pu.applicant_id = a.id
            WHERE pu.stride_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $portal_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $name         = $row['name'];
        $email        = $row['email'];
        $address      = $row['address'];
        $company_name = $row['company_name'];
		
		        $data = [
				  'quotation_reference' => $quotation_reference,
				  'stride_id' => $portal_id,
				  'nama_pemohon' => $name,
				  'alamat_pemohon'   => $address,
				  'nama_syarikat'     => $company_name,
				];


// Attach quotation PDF + indemnity PDF
$attachments = [$pdf_filename];

// 5) Enqueue
$queueId = enqueue_email(
  toEmail:      $email,
  toName:       $name,
  templateCode: $templateCode,
  data:         $data,
  attachments:  $attachments,
  scheduleAt:   null,
  priority:     5
); 



    } else {
        // log jika tiada rekod jumpa
        file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] No applicant found for portal_id=$portal_id\n", FILE_APPEND);
    }
	
	
	
	$sql = "SELECT a.name, a.email, a.address, a.company_name
            FROM permohonan_lain_lain pll
            JOIN applicants a ON pll.applicant_id = a.id
            WHERE pll.stride_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $portal_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $name         = $row['name'];
        $email        = $row['email'];
        $address      = $row['address'];
        $company_name = $row['company_name'];

        $data = [
				  'quotation_reference' => $quotation_reference,
				  'stride_id' => $portal_id,
				  'nama_pemohon' => $name,
				  'alamat_pemohon'   => $address,
				  'nama_syarikat'     => $company_name,
				];


$attachments = [$pdf_filename];

if (preg_match('~/SEW/|[-_]SEW[-_]|\\bSEW\\b~i', $portal_id)) {
    $indemnityRel = generate_indemnity_attachment($portal_id, $name, $address);
    $attachments[] = $indemnityRel;
}
 
// 5) Enqueue
$queueId = enqueue_email(
  toEmail:      $email,
  toName:       $name,
  templateCode: $templateCode,
  data:         $data,
  attachments:  $attachments,
  scheduleAt:   null,
  priority:     5
); 



    } else {
        // log jika tiada rekod jumpa
        file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] No applicant found for portal_id=$portal_id\n", FILE_APPEND);
    }
	
    // ===================== add query end here =====================
	
}

if($status == 'Revised') { 
	$status = 'Revised'; 
// 9. Insert new record (PDF is mandatory, XLSX optional)
$insert = $conn->prepare("INSERT INTO senarai_sebut_harga 
    (portal_id, quotation_reference, quotation_amount, quotation_filename, quotation_attachment, quotation_date) 
    VALUES (?, ?, ?, ?, ?, ?)");
$insert->bind_param("ssssss", $portal_id, $quotation_reference, $amount, $pdf_filename, $xlsx_filename, $quotation_date);
if (!$insert->execute()) {
    file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] Insert failed: " . $insert->error . "\n", FILE_APPEND);
    	
	ob_clean();
	header('Content-Type: application/json');

	echo json_encode(["status" => "failed", "message" => "Insert error: " . $insert->error]);
    exit;
}
	
}

logPLL($conn, $portal_id, "Terima sebut harga berstatus $status dari eLIMS untuk STRIDE ID $portal_id ($quotation_reference)", "eLIMS");

// 10. Log and respond success
file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] Success: portal_id=$portal_id, ref=$quotation_reference, pdf=$pdf_filename, xlsx=$xlsx_filename\n", FILE_APPEND);
	
	ob_clean();
	header('Content-Type: application/json');

echo json_encode(["status" => "success", "message" => "Quotation received"]);

?>
