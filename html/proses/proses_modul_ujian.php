<?php
session_start();
include '../include/protected.php';

require '../config/db.php'; // Ensure correct path
require_once '../functions/functions.php';
require_once '../config/config.php';       // Loads ENCRYPTION_KEY
require_once '../classes/encryptor.php';     // Loads Encryptor class


$encryptor = new Encryptor(ENCRYPTION_KEY);

$user_id = $_SESSION['user_id']; 

$conn = getDbConnection();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
// Validate POST data
if ($_SERVER['REQUEST_METHOD'] == 'POST'  && isset($_POST['stride_id'])) {
	
	$tugasan = $_POST['tugasan'];
	
	
	
	
    if ($tugasan == 'STATUS_REKOD') {
		
		$status = $_POST['status'];
		$stride_id = $_POST['stride_id'];
		$today = date('Y-m-d');
		
		if($status == '1') { $tindakan = 'Selesai'; }
		if($status == '99') { $tindakan = 'Batal'; }
		
		try {
        $query = "UPDATE permohonan_ujian SET status_selesai = ?, tarikh_selesai = ?, id_tindakan = ? WHERE stride_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssss", $status,$today,$tindakan, $stride_id);
        $stmt->execute();
        $_SESSION['success'] = "Status Rekod Berjaya Dikemaskini";
        $stmt->close();
		
	logPU($conn, $stride_id, "Kemaskini Status Rekod Berjaya (Status: $status - $tindakan)", $_SESSION['user_id']);


		} catch (Exception $e) {
			$_SESSION['error'] = "Status Rekod Gagal Dikemaskini: " . $e->getMessage();
		}

		header("Location: " . ($_SERVER['HTTP_REFERER'] ?? "../tugasan_utama.php?id={$encryptor->encrypt($stride_id)}"));
		exit;
		
		
	}
   
   if ($tugasan == 'PILIH_BAHAGIAN') {
    $bahagian_id = $_POST['bahagian_id'];
    $stride_id = $_POST['stride_id'];

    try {
        $query = "UPDATE permohonan_ujian SET ownership = ?, id_tindakan = '3' WHERE stride_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $bahagian_id, $stride_id);
        $stmt->execute();
        $_SESSION['success'] = "Rekod berjaya diagihkan.";
        $stmt->close();
		
		logPU($conn, $stride_id, "Rekod Berjaya Diagihkan (ID Bahagian: $bahagian_id)", $_SESSION['user_id']);
		
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal mengagihkan rekod: " . $e->getMessage();
    }

    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? "../tugasan.php"));
    exit;
	}
   
  if ($tugasan == 'PILIH_UNIT') {
    $unit_id = $_POST['unit_id'];
    $stride_id = $_POST['stride_id'];
	 $pengesahan = $_POST['pengesahan'];
	  $catatan = $_POST['catatan'];
	  $jilid = $_POST['rujukan_jilid'];
	  $depan_jilid = $_POST['depan_jilid'];
	  $kod_bhgn = $_POST['kod_bhgn'];
	  
	   // Get nama unit
    $stmt_unit = $conn->prepare("SELECT nama FROM lookup_unit_pengguna WHERE id = ? AND status = '1'");
    $stmt_unit->bind_param("i", $unit_id);
    $stmt_unit->execute();
    $stmt_unit->bind_result($nama_unit);
    $stmt_unit->fetch();
    $stmt_unit->close();

    try {
		
		if($pengesahan == 'Terima')
		{
		$biljilid = 0;

		// Prepare and execute the query
		$stmt = $conn->prepare("SELECT * FROM permohonan_ujian WHERE ownership = ? AND jilid IS NOT NULL");
		$stmt->bind_param("s", $kod_bhgn);
		$stmt->execute();
		$result = $stmt->get_result();

		// Count the number of records found
		if ($result) {
			$biljilid = $result->num_rows;
		}

		// Add 1 to the count
		$biljilid = $biljilid + 1;

		// Append to $jilid (make sure $jilid already has a base value before this)
		$jilid = $depan_jilid.' '.$jilid . " ($biljilid)";

        $query = "UPDATE permohonan_ujian SET jilid = ?, unit_ownership = ?, id_tindakan = 'Pelaksana', status_sah = '1' WHERE stride_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sss", $jilid, $unit_id, $stride_id);
        $stmt->execute();
        $_SESSION['success'] = "Rekod berjaya diagihkan.";
		
		logPU($conn, $stride_id, "PENGESAHAN UNIT - $nama_unit (catatan: $catatan)", $_SESSION['user_id']);
		
		} else {
		$query = "UPDATE permohonan_ujian SET id_tindakan = 'Pengguna', status_sah = '0' WHERE stride_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $stride_id);
        $stmt->execute();
        
		$pengesah = 'Pengesah';
		$pemohon = 'Pemohon';
		
		$query = "INSERT INTO rekod_kuiri (stride_id, daripada, kepada, catatan, user_id) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssss", $stride_id, $pengesah, $pemohon, $catatan, $user_id);
        $stmt->execute();
		$_SESSION['success'] = "Rekod berjaya dikuiri.";
		
		logPU($conn, $stride_id, "KUIRI OLEH PENGESAH (kuiri: $catatan)", $_SESSION['user_id']);
      
		}
		
		
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal mengagihkan rekod: " . $e->getMessage();
    }
	
	
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? "../tugasan_utama.php?id={$encryptor->encrypt($stride_id)}"));
    exit;
}

if ($tugasan == 'HANTAR_eLIMS') {
    $stride_id = $_POST['stride_id'];
    $branch = $_POST['branch'];
    $department = $_POST['department'];
    $order_type = $_POST['order_type'];
    $tender = $_POST['tender'];
    $tender_ref = ($tender == 'YA') ? $_POST['tender_ref'] : 'NA';
    $test_request = $_POST['test_request'];

    try {
        $query = "INSERT INTO integration_queue (stride_id, branch, department, order_type, tender, tender_ref, test_request, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDING')";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssss", $stride_id, $branch, $department, $order_type, $tender, $tender_ref, $test_request);
        $stmt->execute();
        $_SESSION['success'] = "Permohonan telah dihantar ke dalam sistem dan akan diproses.";
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error'] = "Ralat berlaku: " . $e->getMessage();
    }

    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? "../tugasan.php"));
    exit;
}
   
	
  if ($tugasan == 'MOHON_SEBUTHARGA') {

    $stride_id = $_POST['stride_id'];
    $order_type = $_POST['order_type'];
    $user_id = $_POST['user_id'];
    $test_title = $_POST['test_title'];
	 $test_remark = $_POST['test_remark'];
	  $test_sample = $_POST['test_sample'];
    $bahagian = $_POST['bahagian'];
    $unit = $_POST['unit'];
    $spu = $_POST['status_penerimaan_unit'];
    $msh = $_POST['mohon_sebut_harga'] ?? 'TIDAK';
    $catatan = $_POST['remark'] ?? '';
	// $jenis_permohonan = $_POST['jenis_permohonan'];
	
    
    $tender_reference = NULL;
    $attachment_filename = NULL;
    $status = 'Waiting';
    $created_at = date("Y-m-d H:i:s");

    if ($order_type == 'Ujian Berbayar') {
        $type = 'Non-Tender';
    } else {
        // die("Ralat");
    }

    // Get nama bahagian
    $stmt_bahagian = $conn->prepare("SELECT nama FROM lookup_bahagian_pengguna WHERE id = ? AND status = '1'");
    $stmt_bahagian->bind_param("i", $bahagian);
    $stmt_bahagian->execute();
    $stmt_bahagian->bind_result($nama_bahagian);
    $stmt_bahagian->fetch();
    $stmt_bahagian->close();

    // Get nama unit
    $stmt_unit = $conn->prepare("SELECT nama FROM lookup_unit_pengguna WHERE id = ? AND status = '1'");
    $stmt_unit->bind_param("i", $unit);
    $stmt_unit->execute();
    $stmt_unit->bind_result($nama_unit);
    $stmt_unit->fetch();
    $stmt_unit->close();

    if ($spu == 'Terima') {
        $stmt = $conn->prepare("UPDATE permohonan_ujian SET unit_ownership = ?, id_tindakan = 'Pelaksana', status_laksana = '1' WHERE stride_id = ?");
        $stmt->bind_param("ss", $unit, $stride_id);
        $stmt->execute();
        $stmt->close();

        if ($msh == 'YA') { 
			
		$stmt = $conn->prepare("UPDATE permohonan_ujian SET status_mohon_sebutharga = '1', catatan_pelaksana = ? WHERE stride_id = ?"); 
        $stmt->bind_param("ss", $catatan, $stride_id);
        $stmt->execute();
        $stmt->close();
		
            $stmt = $conn->prepare("INSERT INTO permohonan_sebutharga 
                (user_id, portal_id, type, tender_reference, test_request, attachment_filename, status, created_at, department, unit, test_title, test_sample) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssssssss", $user_id, $stride_id, $type, $tender_reference, $test_remark, $attachment_filename, $status, $created_at, $nama_bahagian, $nama_unit, $test_title, $test_sample);

            try {
                $stmt->execute();
                $_SESSION['success'] = "Permohonan telah dihantar ke dalam sistem dan akan diproses.";
            } catch (mysqli_sql_exception $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $_SESSION['error'] = "Permohonan ini telah dihantar sebelum ini.";
                } else {
                    $_SESSION['error'] = "Ralat berlaku: " . $e->getMessage();
                }
            }
            $stmt->close();
			
			logPU($conn, $stride_id, "PENGESAHAN PELAKSANA. Penetapan Unit telah dipersetujui. Permohonan sebut harga telah dihantar (catatan: $catatan).", $_SESSION['user_id']);
			
        } else {
            $_SESSION['success'] = "Rekod berjaya diproses.";
			
			logPU($conn, $stride_id, "PENGESAHAN PELAKSANA. Penetapan Unit telah dipersetujui (catatan: $catatan).", $_SESSION['user_id']);
			
        }
		
		if($order_type == 'Ujian Tidak Berbayar')
		{
		
		$stmt = $conn->prepare("UPDATE permohonan_ujian SET status_mohon_ujian = '1' WHERE stride_id = ?");
        $stmt->bind_param("s", $stride_id);
        $stmt->execute();
        $stmt->close();
		
		
		$stmt2 = $conn->prepare("INSERT INTO rekod_ujian (stride_id, jenis_permohonan) VALUES (?, ?)");
		$stmt2->bind_param("ss", $stride_id, $order_type);
		$stmt2->execute();
		
		logPU($conn, $stride_id, "PENGESAHAN PELAKSANA. Penetapan Unit telah dipersetujui. Permohonan Ujian telah dihantar ke eLIMS (catatan: $catatan).", $_SESSION['user_id']);
		 
		}
		
	
		
	

    } else {
        // Tolak
        $stmt = $conn->prepare("UPDATE permohonan_ujian SET id_tindakan = 'Pengesah', status_sah = '0' WHERE stride_id = ?");
        $stmt->bind_param("s", $stride_id);
        $stmt->execute();
        $stmt->close();

        $pelaksana = 'Pelaksana';
        $pengesah = 'Pengesah';
        $stmt = $conn->prepare("INSERT INTO rekod_kuiri (stride_id, daripada, kepada, catatan, user_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $stride_id, $pelaksana, $pengesah, $catatan, $user_id);
        $stmt->execute();
        $stmt->close();
		


        $_SESSION['success'] = "Rekod berjaya dikuiri.";
		
		logPU($conn, $stride_id, "KUIRI OLEH PELAKSANA (kuiri: $catatan)", $_SESSION['user_id']);
    }

    // Redirect
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../tugasan_utama.php?id={$encryptor->encrypt($stride_id)}'));
    exit;
}
	
	
	
	if($tugasan == 'SEMAK_SEBUTHARGA' ) {
		
	$id = $_POST['id'];
$rujukan_sebutharga = trim($_POST['rujukan_sebutharga']);
$rujukan_elims = trim($_POST['rujukan_elims']);
$status = $_POST['approval_status'];
$stride_id = $_POST['stride_id'];
$remarks = trim($_POST['approval_remarks']);
$check_at = date("Y-m-d H:i:s");

try {
    // Update senarai_sebut_harga with the approval result
    $query = "UPDATE senarai_sebut_harga 
              SET action_status = ?, 
                  action_catatan = ?, 
                   check_at = ? ,
				  check_by = ?
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssii", $status, $remarks, $check_at,$user_id, $id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
		
		// Tolak
        $stmt = $conn->prepare("UPDATE permohonan_ujian SET id_tindakan = 'Pengesah', status_semak_sebutharga = '1', id_sebutharga = ? WHERE stride_id = ?");
        $stmt->bind_param("ss", $id, $stride_id);
        $stmt->execute();
  
		
		
        $_SESSION['success'] = "Pengesahan semakan sebut harga berjaya dibuat.";
		
		if($status != 'Revised') { 
		logPU($conn, $stride_id, "Semakan sebut harga berjaya di buat. (catatan: $remarks)", $_SESSION['user_id']);
		} else {
		logPU($conn, $stride_id, "Sebut harga perlu pindaan. (catatan: $remarks)", $_SESSION['user_id']);
		}
	
	} else {
        $_SESSION['warning'] = "Pengesahan semakan tidak berjaya.";
		logPU($conn, $stride_id, "Semakan sebut harga gagal. (catatan: $remarks)", $_SESSION['user_id']);

    }

    $stmt->close();

} catch (Exception $e) {
    $_SESSION['error'] = "Ralat semasa mengemaskini pengesahan: " . $e->getMessage();
}

// Redirect back to referring page
header("Location: " . $_SERVER['HTTP_REFERER']);
exit;	
	}
	
	
	if($tugasan == 'SOKONG_SEBUTHARGA' ) {
		
	$id = $_POST['id'];
$rujukan_sebutharga = trim($_POST['rujukan_sebutharga']);
$rujukan_elims = trim($_POST['rujukan_elims']);
$status = $_POST['approval_status'];
$stride_id = $_POST['stride_id'];
$remarks = trim($_POST['approval_remarks']);
$check_at = date("Y-m-d H:i:s");

try {
    // Update senarai_sebut_harga with the approval result
    $query = "UPDATE senarai_sebut_harga 
              SET action_status = ?, 
                  action_catatan = ?, 
                   supported_at = ? ,
				  supported_by = ?
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssii", $status, $remarks, $check_at,$user_id, $id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
		
		// Tolak
        $stmt = $conn->prepare("UPDATE permohonan_ujian SET id_tindakan = 'Pengesah', status_semak_sebutharga = '1', id_sebutharga = ? WHERE stride_id = ?");
        $stmt->bind_param("ss", $id, $stride_id);
        $stmt->execute();
  
		
		
        $_SESSION['success'] = "Sokongan Sebut Harga berjaya dibuat.";
		
		if($status != 'Revised') {
		logPU($conn, $stride_id, "Sokongan sebut harga berjaya di buat. (catatan: $remarks)", $_SESSION['user_id']);
		} else {
		logPU($conn, $stride_id, "Sebut harga perlu pindaan. (catatan: $remarks)", $_SESSION['user_id']);
		}

	} else {
        $_SESSION['warning'] = "Sokonga Sebut Harga tidak berjaya.";
		logPU($conn, $stride_id, "Sokongan sebut harga gagal. (catatan: $remarks)", $_SESSION['user_id']);

    }

    $stmt->close();

} catch (Exception $e) {
    $_SESSION['error'] = "Ralat semasa mengemaskini pengesahan: " . $e->getMessage();
}

// Redirect back to referring page
header("Location: " . $_SERVER['HTTP_REFERER']);
exit;	
	}
	
	
	if($tugasan == 'SAH_SEBUTHARGA' ) {
		
	$id = $_POST['id'];
$rujukan_sebutharga = trim($_POST['rujukan_sebutharga']);
$rujukan_elims = trim($_POST['rujukan_elims']);
$status = $_POST['approval_status'];
$stride_id = $_POST['stride_id'];
$remarks = trim($_POST['approval_remarks']);
$approved_at = date("Y-m-d H:i:s");

try {
    // Update senarai_sebut_harga with the approval result 
    $query = "UPDATE senarai_sebut_harga 
              SET action_status = ?, 
                  action_catatan = ?, 
                   approved_at = ? ,
				  approved_by = ?
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssii", $status, $remarks, $approved_at,$user_id, $id);
    $stmt->execute();
 
    if ($stmt->affected_rows > 0) { 
		
		// Tolak
        $stmt = $conn->prepare("UPDATE permohonan_ujian SET id_tindakan = 'Pelaksana', status_sah_sebutharga = '1', id_sebutharga = ? WHERE stride_id = ?");
        $stmt->bind_param("ss", $id, $stride_id);
        $stmt->execute();
  
		
		
        $_SESSION['success'] = "Pengesahan sebut harga berjaya dikemaskini.";
		if($status != 'Revised') {
		logPU($conn, $stride_id, "Pengesahan sebut harga berjaya di buat. (catatan: $remarks)", $_SESSION['user_id']);
		} else {
		logPU($conn, $stride_id, "Sebut harga perlu pindaan. (catatan: $remarks)", $_SESSION['user_id']);
		}

    } else {
        $_SESSION['warning'] = "Pengesahan tidak berjaya.";
 
    } 

    $stmt->close();

} catch (Exception $e) {
    $_SESSION['error'] = "Ralat semasa mengemaskini pengesahan: " . $e->getMessage();
}

// Redirect back to referring page
header("Location: " . $_SERVER['HTTP_REFERER']);
exit;	
	}
	
} else {
    $_SESSION['error'] = "Data tidak lengkap.";
if (!empty($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    header("Location: ../tugasan.php"); // fallback if no referer
}
exit;
}
?>
