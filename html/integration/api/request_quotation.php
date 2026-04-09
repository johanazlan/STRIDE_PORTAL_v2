<?php
require_once __DIR__ . '/../../config/config.php';
require_once CONFIG_PATH . '/db.php';
require_once FUNCTIONS_PATH . '/functions.php';

$conn = getDbConnection();

// Optional: Set timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Step 1: Fetch PENDING requests
$query = "
    SELECT 
        ps.*,
        pu.rujukan_pelanggan AS ujian_customer_reference,
        pu.bilangan_contoh AS ujian_sample_quantity,
        pu.pengenalan_contoh_ujian AS ujian_sample_description,
		pu.applicant_id,  pu.application_id, pu.jilid 
    FROM permohonan_sebutharga ps, permohonan_ujian pu 
    WHERE ps.portal_id = pu.stride_id 
	AND ps.status = 'Waiting' AND ps.portal_id != ''
    LIMIT 10
"; 
$result = $conn->query($query); 

// Logging file
$logFile = __DIR__ . '/sebutharga_api.log';

while ($row = $result->fetch_assoc()) {
    
    // Fix typo in column name (from 'tender_refence' to 'tender_reference')
    $tender_ref = isset($row['tender_reference']) ? $row['tender_reference'] : '';

    // Convert new lines safely
    $test_request_cleaned = str_replace("\n", "\\n", trim($row['test_request']));

	if($row['application_id'] == '1' ) { $ordertype = 'Ujian Berbayar'; }
	elseif($row['application_id'] == '2' ) { $ordertype = 'Ujian Tidak Berbayar'; }
	elseif($row['application_id'] == '3' ) { $ordertype = 'Ujian Tender'; }
	else { $ordertype = 'Permohonan Lain-Lain'; }
    
	
	    $payload = [
        "apikey" => "QPjUx34B7W9ED8DllikJZDy+XKlALodGqnxbW/9iRGHEOzDAZtNjO0/H6IUGz1Zx",
        "data" => [
            "action" => "ORDER",
            "stride_id" => trim($row['portal_id']),
            "department" => trim($row['department']),
			"jilid" => trim($row['jilid'] ?? '-'),
            "order_type" => trim($ordertype),
            "tender_ref" => trim($tender_ref),
            "customer_reference" => trim($row['ujian_customer_reference'] ?? ''), // from permohonan_ujian
            "unit" => trim($row['unit']),
            "client_id" => trim($row['applicant_id']),
            "test_request" => trim(str_replace("\n", "\\n", $row['test_request'])),
            "request_title" => trim(str_replace("\n", "\\n", $row['test_title'])),
            "request_details" => trim(str_replace("\n", "\\n", $row['test_request'])),
            "request_samples" => trim(str_replace("\n", "\\n", $row['test_sample'])),
            "sample_quantity" => trim($row['ujian_sample_quantity'] ?? '0'), // from permohonan_ujian
            "sample_description" => trim(str_replace("\n", "\\n", $row['ujian_sample_description'] ?? '')) 
        ]
    ]; 



    // Step 3: Send to API
   // $ch = curl_init("https://kk.lims.com.my/eSMM/api/receiveorder");
   //$ch = curl_init("https://lims.com.my/eSMM/api/receiveorder");
   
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
    $logEntry .= "Request ID: {$row['portal_id']}\n";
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
    $update = "UPDATE permohonan_sebutharga SET status = 'Submitted', response = ? WHERE portal_id = ?";
    $stmt = $conn->prepare($update);
    $stmt->bind_param("ss", $response, $row['portal_id']);
    $stmt->execute();
	file_put_contents($logFile, "\n\nInsert Success from Request Quotation under API\n\n", FILE_APPEND);
	
	logPLL($conn, $row['portal_id'], "Mohon sebut harga Draft kepada eLIMS untuk STRIDE ID ".$row['portal_id']."", "Portal");


} else {
    // Failed - mark as Failed
    $fallback = "UPDATE permohonan_sebutharga SET status = 'Failed', response = ? WHERE portal_id = ?";
    $stmt = $conn->prepare($fallback);
    $stmt->bind_param("ss", $response, $row['portal_id']);
    $stmt->execute();
	file_put_contents($logFile, "\n\nInsert Failed  from Request Quotation under API\n\n", FILE_APPEND);
}


}

echo "Processed " . $result->num_rows . " orders.";
?>
