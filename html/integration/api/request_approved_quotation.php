<?php

require_once __DIR__ . '/../../config/config.php';

require_once CONFIG_PATH . '/db.php';
require_once FUNCTIONS_PATH . '/functions.php';

$conn = getDbConnection();

// Optional: Set timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Step 1: Fetch PENDING requests
// $query = "
    // SELECT 
        // u.username, ssh.quotation_reference,  
		// DATE_FORMAT(ssh.approved_at, '%d-%m-%Y') AS approved_date,
		// ssh.portal_id, 
		// ssh.supported_by, ssh.supported_at,
		// ssh.approved_by, ssh.approved_at
    // FROM senarai_sebut_harga ssh, users u
    // WHERE ssh.approved_by = u.id 
	// AND ssh.status_quotation = 'Draft' AND ssh.action_status = 'Selesai' LIMIT 10
// "; 

$query = "
    SELECT 
        u.username, 
        ssh.quotation_reference,  
        DATE(ssh.supported_at) AS supported_date,
        DATE(ssh.approved_at) AS approved_date,
        ssh.portal_id, 
        ssh.supported_by,
        ssh.approved_by
    FROM senarai_sebut_harga ssh
    JOIN users u ON ssh.approved_by = u.id
    WHERE ssh.status_quotation = 'Draft' 
      AND ssh.action_status = 'Selesai'
    LIMIT 10
";
$result = $conn->query($query); 

// Logging file
$logFile = __DIR__ . '/sebutharga_api.log';

while ($row = $result->fetch_assoc()) {
    
   
	
	    $payload = [
        "apikey" => "QPjUx34B7W9ED8DllikJZDy+XKlALodGqnxbW/9iRGHEOzDAZtNjO0/H6IUGz1Zx",
        "data" => [
			   "username" => trim($row['username']),
				"quotation" => trim($row['quotation_reference']),
				// "approval_date" => trim($row['approved_date']) ,
				"approval_date_pb" => trim($row['supported_at']) ,
				"approvedby_pb" => trim($row['supported_by']) ,
				"approval_date_upt" => trim($row['approved_at']) ,
				"approvedby_upt" => trim($row['approved_by']) 
	  ]
    ];
	
	  
		



    // Step 3: Send to API
    //$ch = curl_init("https://lims.com.my/eSMM/api/approvequotation");
	
	$ch = curl_init(API_BASE_URL . "/approvequotation");
	
	
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Step 4: Log the request and response
    $logEntry = "[" . date('Y-m-d H:i:s') . "]\n";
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
    $update = "UPDATE senarai_sebut_harga SET status_quotation = 'Approved', response = ?
	WHERE portal_id = ? and quotation_reference = ?"; 
    $stmt = $conn->prepare($update);
    $stmt->bind_param("sss", $response,  $row['portal_id'], $row['quotation_reference'] );
    $stmt->execute();
	file_put_contents($logFile, "\n\nInsert Success\n\n", FILE_APPEND); 
	logPLL($conn, $row['portal_id'], "Mohon sebut harga rasmi (Approved) kepada eLIMS untuk STRIDE ID ".$row['portal_id']."", "Portal");
} else {
    // Failed - mark as Failed
    $fallback = "UPDATE permohonan_sebutharga SET status = 'Failed', response = ? WHERE portal_id = ?";
    $stmt = $conn->prepare($fallback);
    $stmt->bind_param("ss", $response, $row['portal_id']);
    $stmt->execute();
	file_put_contents($logFile, "\n\nInsert Failed\n\n", FILE_APPEND); 
}


}

echo "Processed " . $result->num_rows . " orders.";
?>
