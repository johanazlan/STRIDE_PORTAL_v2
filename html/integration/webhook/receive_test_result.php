<?php
/**
 * received_test_result.php
 * - Supports:
 *   (A) application/json legacy payload with results[].result_file = URL
 *   (B) multipart/form-data with actual files (files[] or file)
 *
 * Storage:
 *   - rekod_ujian         : 1 row per STRIDE/test batch (as before)
 *   - rekod_ujian_files   : N rows per rekod_ujian (one per file)
 */
declare(strict_types=1);

/**
 * received_test_result.php
 * ...
 */

require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json');

require_once CONFIG_PATH . '/db.php';
require_once FUNCTIONS_PATH . '/functions.php';
require_once FUNCTIONS_PATH . '/email_functions.php';





$expected_apikey = "QPjUx34B7W9ED8DllikJZDy+XKlALodGqnxbW/9iRGHEOzDAZtNjO0/H6IUGz1Zx";

/** Config: ubah suai jika perlu */
//$uploadBaseDir = '/var/www/s1.zone82.com/elims'; // "folder elims" sedia ada

// Gunakan constant ELIMS_BASE
$uploadBaseDir = ELIMS_BASE;
$allowedExt    = ['pdf','xlsx','xls'];                    // tambah jika perlu
$allowedMime   = [
    'application/pdf',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-excel'
];

/** Util */
function ensureDir(string $path): void {
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }
}

function sanitizeFileName(string $name): string {
    // buang aksara pelik, spasi → underscore
    $name = preg_replace('/[^\w\.-]+/u', '_', $name);
    return trim($name, '._');
}

function jsonResponse(int $code, array $payload): void {
    http_response_code($code);
    echo json_encode($payload);
    exit;
}

function logLine(string $msg): void {
    file_put_contents("test_webhook.log", "[".date('Y-m-d H:i:s')."] $msg\n", FILE_APPEND);
}

/** Detect content type */
$ctype = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';

/** Read raw input for logging */
$raw = file_get_contents('php://input');
$rawLog = $raw;
if (stripos($ctype, 'multipart/form-data') !== false) {
    // elak log binary besar – log ringkas sahaja
    $rawLog = '[multipart/form-data received]';
	
	// elak log binary besar – log ringkas sahaja
    logLine("Incoming multipart/form-data fields: " . json_encode($_POST, JSON_PRETTY_PRINT));

    if (!empty($_FILES)) {
        $filesMeta = [];
        foreach ($_FILES as $key => $f) {
            if (is_array($f['name'])) {
                for ($i = 0; $i < count($f['name']); $i++) {
                    $filesMeta[] = [
                        'field' => $key,
                        'name'  => $f['name'][$i],
                        'type'  => $f['type'][$i],
                        'size'  => $f['size'][$i],
                        'error' => $f['error'][$i]
                    ];
                }
            } else {
                $filesMeta[] = [
                    'field' => $key,
                    'name'  => $f['name'],
                    'type'  => $f['type'],
                    'size'  => $f['size'],
                    'error' => $f['error']
                ];
            }
        }
        logLine("Incoming multipart/form-data files: " . json_encode($filesMeta, JSON_PRETTY_PRINT));
    }
} else {
    logLine("Incoming: " . $rawLog);
}

// }
// logLine("Incoming: " . $rawLog);

/** DB */
$conn = getDbConnection();

/** Common holders */
$stride_id = null;
$test_reference = null;
$totalTestsCount = null;
$analysts = null;
$startdate = null;

$attachments = []; // prepare di luar loop
$templateCode = 'sending_test_result';

/** Auth + payload parse */
if (stripos($ctype, 'application/json') !== false) {
    // --- A) JSON legacy mode ---
    $clean = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $raw);
    $data = json_decode($clean, true);

    if (!$data || !isset($data['apikey']) || !isset($data['data'])) {
        jsonResponse(400, ["status"=>"failed","message"=>"Invalid payload"]);
    }
    if ($data['apikey'] !== $expected_apikey) {
        jsonResponse(403, ["status"=>"failed","message"=>"Unauthorized"]);
    }

    $payload = $data['data'];
    $stride_id = $payload['portal_id'] ?? null;
    $test_reference = $payload['test_reference'] ?? null;
    $totalTestsCount = $payload['total_test'] ?? null;
    $analysts = $payload['analysts'] ?? null;
    $startdate = $payload['startdate'] ?? null;
	$total_amount = $payload['total_amount'] ?? null;
	$sample_quantity = $payload['sample_quantity'] ?? null;


    $results = $payload['results'] ?? [];
    if (!$stride_id || empty($results)) {
        jsonResponse(422, ["status"=>"failed","message"=>"Missing required fields"]);
    }

    // Process as URL-based "files" (we will store URL as "stored_file_name" and not download)
    $inserted = 0; $errors = 0; $filesAdded = 0;

    // 1) Dapatkan/ujudkan rekod_ujian untuk stride ini
    //    (Perbetul precedence: gunakan kurungan)
    $check = $conn->prepare("SELECT id FROM rekod_ujian WHERE stride_id = ? LIMIT 1");
    $check->bind_param("s", $stride_id);
    $check->execute();
    $check->bind_result($rekod_ujian_id);
    $hasRow = $check->fetch();
    $check->close();

    if (!$hasRow) {
        $insert = $conn->prepare("INSERT INTO rekod_ujian 
		(totalSampleCount,startdate, analysts, totalTestsCount, stride_id, 
		rujukan_ujian, status) VALUES (?, ?, ?, ?, ?, ?, 'Received')");
        $insert->bind_param("ssssss", $sample_quantity, $startdate, $analysts, $totalTestsCount, $stride_id, $test_reference);
        if ($insert->execute()) {
            $rekod_ujian_id = $insert->insert_id;
            $inserted++;
			logLine("Insert rekod_ujian Berjaya");
        } else {
            logLine("Insert rekod_ujian error(JSON): ".$insert->error);
            $errors++;
        }
        $insert->close();
    } else {
        // update metadata jika ada perubahan
        $upd = $conn->prepare("UPDATE rekod_ujian SET 
		totalSampleCount=?, startdate=?, analysts=?, totalTestsCount=?, 
		rujukan_ujian=?, status='Received' WHERE id=?");
        $upd->bind_param("sssssi", $sample_quantity, $startdate, $analysts, $totalTestsCount, $test_reference, $rekod_ujian_id);
        if ($upd->execute()) { $inserted++; } else { $errors++; logLine("Update rekod_ujian error(JSON): ".$upd->error); }
        $upd->close();
		
		logLine("Insert rekod_ujian 2 - $rekod_ujian_id");
    }

    // 2) Simpan setiap "result_file" URL sebagai baris di rekod_ujian_files
    foreach ($results as $res) {
        $result_file = $res['result_file'] ?? null; // URL
        $result_date = $res['result_date'] ?? null;
        if (!$result_file) { continue; }
        $orig = basename(parse_url($result_file, PHP_URL_PATH) ?? 'result');
        $orig = sanitizeFileName($orig);

        // guna sha256 URL utk elak dupe
        $sha = hash('sha256', $result_file);

        // elak pendua
        $dup = $conn->prepare("SELECT id FROM rekod_ujian_files WHERE sha256=? LIMIT 1");
        $dup->bind_param("s", $sha);
        $dup->execute();
        $dup->store_result();
        if ($dup->num_rows > 0) { $dup->close(); continue; }
        $dup->close();

        // Simpan rekod (storage_path = URL, stored_file_name = URL)
        $insf = $conn->prepare("INSERT INTO rekod_ujian_files
            (rekod_ujian_id, stride_id, result_date, original_file_name, stored_file_name, storage_path, file_size, mime_type, sha256)
            VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, ?)");
        $insf->bind_param("issssss", $rekod_ujian_id, $stride_id, $result_date, $orig, $result_file, $result_file, $sha);
        if ($insf->execute()) {
            $filesAdded++;
			
			$attachments[] = $result_file;
			
        } else {
            $errors++; logLine("Insert file(JSON) error: ".$insf->error);
        }
        $insf->close();
    }

    // 3) Optional: set "keputusan_ujian" kepada URL terakhir untuk compatibility
    if (!empty($results)) {
        $lastUrl = end($results)['result_file'] ?? null;
        if ($lastUrl) {
            $upd2 = $conn->prepare("UPDATE rekod_ujian SET keputusan_ujian=?, tarikh_keputusan=? WHERE id=?");
            $lastDate = end($results)['result_date'] ?? null;
            $upd2->bind_param("ssi", $lastUrl, $lastDate, $rekod_ujian_id);
            if (!$upd2->execute()) { logLine("Update keputusan_ujian(JSON) error: ".$upd2->error); }
            $upd2->close();
        }
    }

    // 4) Update permohonan_ujian
    if (($inserted + $filesAdded) > 0) {
		
		if($total_amount == '')  { $total_amount = NULL; }
		
        $up = $conn->prepare("UPDATE permohonan_ujian SET status_keputusan_ujian='1', nilai_permohonan=? WHERE stride_id=?");
        $up->bind_param("ss", $total_amount, $stride_id);
        $up->execute();
        $up->close();

        logPLL($conn, $stride_id, "Terima keputusan ujian eLIMS (JSON) untuk STRIDE ID $stride_id", "eLIMS");
    }
	
	
	
	// ===================== add query start here =====================
    $sql = "SELECT a.name, a.email, a.address, a.company_name, 
			b.nama as bahagian, b.pengarah
			FROM permohonan_ujian pu
            JOIN applicants a ON pu.applicant_id = a.id
			JOIN lookup_bahagian_pengguna b ON pu.ownership = b.id
            WHERE pu.stride_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $stride_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $name         = $row['name'];
        $email        = $row['email'];
        $address      = $row['address'];
        $company_name = $row['company_name'];
		$nama_bahagian = $row['bahagian'];
		$nama_pengarah = $row['pengarah'];

        $data = [
				  'nama_bahagian' => $nama_bahagian,
				  'nama_pengarah' => $nama_pengarah,
				  'stride_id' => $stride_id,
				  'nama_pemohon' => $name,
				  'alamat_pemohon'   => $address,
				  'nama_syarikat'     => $company_name,
				];

// 4) Lampiran (relative kepada SECURE_ATTACH_BASE)
// File sebenar = /var/www/s1.zone82.com/elims/xxxx.pdf
// $attachments = [$pdf_filename];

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
	
	
	
	$sql = "SELECT a.name, a.email, a.address, a.company_name, 
			b.nama as bahagian, b.pengarah
            FROM permohonan_lain_lain pll
            JOIN applicants a ON pll.applicant_id = a.id
			JOIN lookup_bahagian_pengguna b ON pll.ownership = b.id
            WHERE pll.stride_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $stride_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $name         = $row['name'];
        $email        = $row['email'];
        $address      = $row['address'];
        $company_name = $row['company_name'];
		$nama_bahagian = $row['bahagian'];
		$nama_pengarah = $row['pengarah'];

        $data = [
				  'nama_bahagian' => $nama_bahagian,
				  'nama_pengarah' => $nama_pengarah,
				  'stride_id' => $stride_id,
				  'nama_pemohon' => $name,
				  'alamat_pemohon'   => $address,
				  'nama_syarikat'     => $company_name,
				];

// 4) Lampiran (relative kepada SECURE_ATTACH_BASE)
// File sebenar = /var/www/s1.zone82.com/elims/xxxx.pdf
 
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

    $resp = ["status"=>"success","message"=>"Processed(JSON)","updated"=>$inserted,"files_added"=>$filesAdded,"errors"=>$errors];
    logLine("Response: ".json_encode($resp));
    jsonResponse(200, $resp);
	

} elseif (stripos($ctype, 'multipart/form-data') !== false) {
    // --- B) multipart/form-data mode ---
    // Expect params in POST (string fields) + files in $_FILES['files'] or $_FILES['file']

    $apikey = $_POST['apikey'] ?? '';
    if ($apikey !== $expected_apikey) {
        jsonResponse(403, ["status"=>"failed","message"=>"Unauthorized"]);
    }

    // Map 3rd-party keys → our vars
    // portal_id is their STRIDE id
    $stride_id       = $_POST['stride_id'] ?? $_POST['portal_id'] ?? null;
    $test_reference  = $_POST['test_reference'] ?? null;
    $analysts        = $_POST['analysts'] ?? null;
	
	$total_amount        = $_POST['total_amount'] ?? null;
	$sample_quantity        = $_POST['sample_quantity'] ?? null;
	

    // they may send total_tests (int); also tolerate other variants
    $totalTestsCount = $_POST['total_tests'] 
                    ?? $_POST['totalTests'] 
                    ?? $_POST['totalTestsCount'] 
                    ?? null;

    // startdate provided; also used as default result_date for each file if none per-file
    $startdate       = $_POST['startdate'] ?? null;

    // Optional: per-file result dates
    // Either a single "result_date" for all, or JSON array "result_date_arr" matching files order
    $result_date_all = $_POST['result_date'] ?? $startdate;
    $result_date_arr = $_POST['result_date_arr'] ?? null;     // JSON array string optional
    $resultDateMap   = [];
    if ($result_date_arr) {
        $tmp = json_decode($result_date_arr, true);
        if (is_array($tmp)) $resultDateMap = $tmp;  // index => date
    }

    if (!$stride_id) {
        jsonResponse(422, ["status"=>"failed","message"=>"Missing stride_id/portal_id"]);
    }

    // Gather files (support files[] or single file)
    $files = [];
    if (!empty($_FILES['files']['name'])) {
        // multiple
        $count = count($_FILES['files']['name']);
        for ($i=0; $i<$count; $i++) {
            $files[] = [
                'name' => $_FILES['files']['name'][$i],
                'type' => $_FILES['files']['type'][$i] ?? '',
                'tmp_name' => $_FILES['files']['tmp_name'][$i],
                'error' => $_FILES['files']['error'][$i],
                'size' => $_FILES['files']['size'][$i],
                'index' => $i
            ];
        }
    } elseif (!empty($_FILES['file']['name'])) {
        // single
        $files[] = [
            'name' => $_FILES['file']['name'],
            'type' => $_FILES['file']['type'] ?? '',
            'tmp_name' => $_FILES['file']['tmp_name'],
            'error' => $_FILES['file']['error'],
            'size' => $_FILES['file']['size'],
            'index' => 0
        ];
    }

    if (empty($files)) {
        jsonResponse(422, ["status"=>"failed","message"=>"No file uploaded"]);
    }

    // 1) Get or create rekod_ujian for this stride/portal id
    $check = $conn->prepare("SELECT id FROM rekod_ujian WHERE stride_id = ? LIMIT 1");
    $check->bind_param("s", $stride_id);
    $check->execute();
    $check->bind_result($rekod_ujian_id);
    $has = $check->fetch();
    $check->close();

    $insUpCount = 0; $fileCount = 0; $errors = 0; $latestStoredPath = null; $latestDate = null;

    if (!$has) {
        $ins = $conn->prepare("INSERT INTO rekod_ujian 
		(totalSampleCount, startdate, analysts, totalTestsCount, stride_id, 
		rujukan_ujian, status) VALUES (?, ?, ?, ?, ?, ?, 'Received')");
        $ins->bind_param("ssssss", $sample_quantity, $startdate, $analysts, $totalTestsCount, $stride_id, $test_reference);
        if ($ins->execute()) {
            $rekod_ujian_id = $ins->insert_id;
            $insUpCount++;
        } else {
            $errors++; logLine("Insert rekod_ujian error(MP): ".$ins->error);
        }
        $ins->close();
    } else {
        $upd = $conn->prepare("UPDATE rekod_ujian SET 
		totalSampleCount=?, startdate=?, analysts=?, totalTestsCount=?, 
		rujukan_ujian=?, status='Received' WHERE id=?");
        $upd->bind_param("sssssi", $sample_quantity, $startdate, $analysts, $totalTestsCount, $test_reference, $rekod_ujian_id);
        if ($upd->execute()) { $insUpCount++; } else { $errors++; logLine("Update rekod_ujian error(MP): ".$upd->error); }
        $upd->close();
    }

		// 2) Save files to disk + insert into rekod_ujian_files (no subfolder)
		$targetDir = rtrim($uploadBaseDir, '/');
		ensureDir($targetDir); 

	
	
    foreach ($files as $f) {
        if ($f['error'] !== UPLOAD_ERR_OK) { $errors++; continue; }

        $orig = sanitizeFileName($f['name']);
        $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            $errors++; logLine("Rejected ext: $orig");
            continue;
        }

        $sha = hash_file('sha256', $f['tmp_name']);
        $dup = $conn->prepare("SELECT id FROM rekod_ujian_files WHERE sha256=? LIMIT 1");
        $dup->bind_param("s", $sha);
        $dup->execute();
        $dup->store_result();
        if ($dup->num_rows > 0) {
            $dup->close();
            logLine("Skip duplicate file (sha256 exists): $orig");
            continue;
        }
        $dup->close();

        $unique  = uniqid('', true).'_'.$orig;
        $destAbs = $targetDir.'/'.$unique;
        if (!move_uploaded_file($f['tmp_name'], $destAbs)) {
            $errors++; logLine("move_uploaded_file failed for $orig");
            continue;
        }

        // Per-file result date (fallback to global result_date_all which defaults to startdate)
        $idx = $f['index'];
        $thisResultDate = $resultDateMap[$idx] ?? $result_date_all ?? null;

        //$relPath = $today.'/'.$unique; // store relative for flexibility
		$relPath = $unique; 
        $mime = $f['type'] ?: null;
        $size = (int)$f['size'];

        $insf = $conn->prepare("INSERT INTO rekod_ujian_files
            (rekod_ujian_id, stride_id, result_date, original_file_name, stored_file_name, storage_path, file_size, mime_type, sha256)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insf->bind_param(
            "isssssiss",
            $rekod_ujian_id,
            $stride_id,
            $thisResultDate,
            $orig,
            $unique,
            $relPath,
            $size,
            $mime,
            $sha
        );
        if ($insf->execute()) {
            $fileCount++;
            $latestStoredPath = $relPath;
            $latestDate = $thisResultDate;
			$attachments[] = $relPath;
        } else {
            $errors++; logLine("Insert file(MP) error: ".$insf->error);
        }
        $insf->close();
    }

    // 3) Compatibility: set "keputusan_ujian" to latest file path + date
    if ($latestStoredPath) {
        $upd2 = $conn->prepare("UPDATE rekod_ujian SET keputusan_ujian=?, tarikh_keputusan=? WHERE id=?");
        $upd2->bind_param("ssi", $latestStoredPath, $latestDate, $rekod_ujian_id);
        if (!$upd2->execute()) { logLine("Update keputusan_ujian(MP) error: ".$upd2->error); }
        $upd2->close();
    }

    // 4) Update permohonan_ujian
    if (($insUpCount + $fileCount) > 0) {
		
		if($total_amount == '')  { $total_amount = NULL; }
		 
        $up = $conn->prepare("UPDATE permohonan_ujian SET status_keputusan_ujian='1', nilai_permohonan=? WHERE stride_id=?");
        $up->bind_param("ss", $total_amount, $stride_id);
        $up->execute();
        $up->close();
 
        // Use stride_id (portal_id) consistently in log
        logPLL($conn, $stride_id, "Terima keputusan ujian eLIMS (files) untuk STRIDE ID $stride_id", "eLIMS");
    }
	
	// ===================== add query start here =====================
    $sql = "SELECT a.name, a.email, a.address, a.company_name, 
			b.nama as bahagian, b.pengarah
			FROM permohonan_ujian pu
            JOIN applicants a ON pu.applicant_id = a.id
			JOIN lookup_bahagian_pengguna b ON pu.ownership = b.id
            WHERE pu.stride_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $stride_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $name         = $row['name'];
        $email        = $row['email'];
        $address      = $row['address'];
        $company_name = $row['company_name'];
		$nama_bahagian = $row['bahagian'];
		$nama_pengarah = $row['pengarah'];

        $data = [
				  'nama_bahagian' => $nama_bahagian,
				  'nama_pengarah' => $nama_pengarah,
				  'stride_id' => $stride_id,
				  'nama_pemohon' => $name,
				  'alamat_pemohon'   => $address,
				  'nama_syarikat'     => $company_name,
				];

// 4) Lampiran (relative kepada SECURE_ATTACH_BASE)
// File sebenar = /var/www/s1.zone82.com/elims/xxxx.pdf
// $attachments = [$pdf_filename];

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
	
	
	
	$sql = "SELECT a.name, a.email, a.address, a.company_name, 
			b.nama as bahagian, b.pengarah
            FROM permohonan_lain_lain pll
            JOIN applicants a ON pll.applicant_id = a.id
			JOIN lookup_bahagian_pengguna b ON pll.ownership = b.id
            WHERE pll.stride_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $stride_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $name         = $row['name'];
        $email        = $row['email'];
        $address      = $row['address'];
        $company_name = $row['company_name'];
		$nama_bahagian = $row['bahagian'];
		$nama_pengarah = $row['pengarah'];

        $data = [
				  'nama_bahagian' => $nama_bahagian,
				  'nama_pengarah' => $nama_pengarah,
				  'stride_id' => $stride_id,
				  'nama_pemohon' => $name,
				  'alamat_pemohon'   => $address,
				  'nama_syarikat'     => $company_name,
				];

// 4) Lampiran (relative kepada SECURE_ATTACH_BASE)
// File sebenar = /var/www/s1.zone82.com/elims/xxxx.pdf
 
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

    $resp = ["status"=>"success","message"=>"Processed(files)","updated"=>$insUpCount,"files_added"=>$fileCount,"errors"=>$errors];
    logLine("Response: ".json_encode($resp));
    jsonResponse(200, $resp);


} else {
    jsonResponse(415, ["status"=>"failed","message"=>"Unsupported Content-Type"]);
}
