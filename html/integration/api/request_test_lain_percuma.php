<?php
require_once __DIR__ . '/../../config/config.php';
require_once CONFIG_PATH . '/db.php';
require_once FUNCTIONS_PATH . '/functions.php';
require_once FUNCTIONS_PATH . '/email_functions.php';

$conn = getDbConnection();

// Optional: Set timezone 
date_default_timezone_set('Asia/Kuala_Lumpur');

// Step 1: Fetch PENDING requests
$query = "SELECT a.stride_id, a.applicant_id, c.bahagian, c.unit, c.info_tajuk, 
d.jenis_ujian as ujian, d.sampel as sampel, '-' as rujukan_sebutharga, b.jenis_permohonan, 
c.rujukan_pelanggan, d.bilangan_sampel as bilangan_contoh, '-' pengenalan_contoh_ujian, 
'-' as rujukan_penender, '-' as rujukan_tender
FROM permohonan_lain_lain as a, rekod_ujian as b , pll_permohonan c,  pll_ujian_tidak_berbayar  d
WHERE a.stride_id = b.stride_id 
AND a.stride_id = c.stride_id
AND a.stride_id = d.stride_id
AND b.status = 'Pending' LIMIT 3"; 
$result = $conn->query($query);

// Logging file
$logFile = __DIR__ . '/testrequest_api.log'; 

while ($row = $result->fetch_assoc()) {
    
 // Get nama bahagian
    $stmt_bahagian = $conn->prepare("SELECT nama FROM lookup_bahagian_pengguna WHERE id = ? AND status = '1'");
    $stmt_bahagian->bind_param("i", $row['bahagian']);
    $stmt_bahagian->execute();
    $stmt_bahagian->bind_result($nama_bahagian);
    $stmt_bahagian->fetch();
    $stmt_bahagian->close();

    // Get nama unit
    $stmt_unit = $conn->prepare("SELECT nama FROM lookup_unit_pengguna WHERE id = ? AND status = '1'");
    $stmt_unit->bind_param("i", $row['unit']);
    $stmt_unit->execute();
    $stmt_unit->bind_result($nama_unit);
    $stmt_unit->fetch();
    $stmt_unit->close();
	


    // Step 2: Prepare payload
	$payload = [
		"apikey" => "QPjUx34B7W9ED8DllikJZDy+XKlALodGqnxbW/9iRGHEOzDAZtNjO0/H6IUGz1Zx",
		"data" => [
			"action" => "TEST_ORDER",
			"stride_id" => trim($row['stride_id']),
			"order_type" => trim($row['jenis_permohonan']),
			"department" => trim($nama_bahagian),
			"unit" => trim($nama_unit),
			"quotation" => trim($row['rujukan_sebutharga']),
			"request_title" =>  trim(str_replace("\n", "\\n", $row['info_tajuk'])),
			"request_details" =>  trim(str_replace("\n", "\\n", $row['ujian'])),
			"request_samples" =>  trim(str_replace("\n", "\\n", $row['sampel'])),
			"client_id" => trim($row['applicant_id']),
			"sample_quantity" => trim($row['bilangan_contoh']),
			"customer_reference" => trim($row['rujukan_pelanggan']),
			"sample_description" => trim($row['pengenalan_contoh_ujian']),
			"tenderer_ref" => trim($row['rujukan_penender']),
			"tender_ref" => trim($row['rujukan_tender']),
		]
	];
	
 


    // Step 3: Send to API
    // $ch = curl_init("https://lims.com.my/eSMM/api/receiveorder");
	
	$ch = curl_init(API_BASE_URL . "/receiveorder");
	
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Step 4: Log the request and response
    $logEntry = "[" . date('Y-m-d H:i:s') . "]\n";
    $logEntry .= "Request ID: {$row['stride_id']}\n";
    $logEntry .= "Payload: " . json_encode($payload) . "\n";
    $logEntry .= "HTTP Code: $http_code\n";
    $logEntry .= "Response: $response\n\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND);
	file_put_contents('api_debug.log', "[Payload] " . json_encode($payload, JSON_PRETTY_PRINT) . "\n", FILE_APPEND);
	
 

	
	
	$responseData = json_decode($response, true);

// Step 5: Update DB status
if (
    $http_code === 200 &&
    isset($responseData['status']) &&
    strtolower($responseData['status']) === 'success' &&
    isset($responseData['message']) &&
    strpos(strtolower($responseData['message']), 'failed') === false
) {
    // Success - mark as Submitted
    $update = "UPDATE rekod_ujian SET status = 'Submitted', response = ? WHERE stride_id = ?";
    $stmt = $conn->prepare($update);
    $stmt->bind_param("ss", $response, $row['stride_id']); 
    $stmt->execute();
	file_put_contents($logFile, "\n\nInsert Success\n\n", FILE_APPEND);
	
	logPLL($conn, $row['stride_id'], "Mohon ujian kepada eLIMS untuk STRIDE ID ".$row['stride_id']."", "Portal");

	///// mula set emel request
	$sql = "SELECT b.nama as bahagian, b.pengarah, 
			c.ketua_unit, c.nama as unit, c.emel as 'emel_ketua_unit'
			FROM permohonan_lain_lain pll
			JOIN pll_permohonan pllp ON pll.stride_id = pllp.stride_id
            JOIN lookup_bahagian_pengguna b ON pllp.bahagian = b.id
			JOIN lookup_unit_pengguna c ON pllp.unit = c.id
            WHERE pll.stride_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $row['stride_id']);
    $stmt->execute();
    $res = $stmt->get_result();
	
	$attachments = [];

    if ($row = $res->fetch_assoc()) {
		$nama_bahagian = $row['bahagian'];
		$nama_pengarah = $row['pengarah'];
		$nama_ketua_unit = $row['ketua_unit'];
		$nama_unit = $row['unit'];
		$emel_ketua_unit = $row['emel_ketua_unit'];

        $data = [
				  'nama_ketua_unit' => $nama_ketua_unit,
				  'nama_bahagian' => $nama_bahagian,
				  'nama_unit' => $nama_unit,
				];
		
				$queueId = enqueue_email(
				  toEmail:      $emel_ketua_unit,
				  toName:       $nama_ketua_unit,
				  templateCode: 'send_work_instruction',
				  data:         $data,
				  attachments:  $attachments,
				  scheduleAt:   null,
				  priority:     5
				); 
	} 
	///// mula end emel request
	

} else {
    // Failed - mark as Failed
    $fallback = "UPDATE rekod_ujian SET status = 'Failed', response = ? WHERE stride_id = ?";
    $stmt = $conn->prepare($fallback);
    $stmt->bind_param("ss", $response, $row['stride_id']);
    $stmt->execute();
	file_put_contents($logFile, "\n\nInsert Failed\n\n", FILE_APPEND);
}


}

echo "Processed ".$responseData['status']." -- ".$responseData['message']." -- " . $result->num_rows . " orders.";
?>
