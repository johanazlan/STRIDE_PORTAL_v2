<?php
session_start();
require '../config/db.php';
$conn = getDbConnection();

if (!isset($_POST['id'], $_POST['id_bahagian'], $_POST['id_unit'])) {
    $_SESSION['error'] = "Maklumat tidak lengkap.";
    header("Location: ../pengurusan_sebutharga.php");
    exit;
}

$id = intval($_POST['id']);
$id_bahagian = intval($_POST['id_bahagian']);
$id_unit = intval($_POST['id_unit']);
$jilid = $_POST['rujukan_jilid'];


// Get bahagian name
$stmt = $conn->prepare("SELECT nama, kod FROM lookup_bahagian_pengguna WHERE id = ?");
$stmt->bind_param("i", $id_bahagian);
$stmt->execute();
$stmt->bind_result($nama_bahagian, $kod_bahagian);
$stmt->fetch();
$stmt->close();

// Get unit name
$stmt = $conn->prepare("SELECT nama FROM lookup_unit_pengguna WHERE id = ?"); 
$stmt->bind_param("i", $id_unit);
$stmt->execute();
$stmt->bind_result($nama_unit);
$stmt->fetch();
$stmt->close();



// Prepare and execute the query

$biljilid = 0;

		$stmt = $conn->prepare("SELECT * FROM permohonan_ujian WHERE ownership = ? AND jilid IS NOT NULL");
		$stmt->bind_param("s", $id_bahagian);
		$stmt->execute();
		$result = $stmt->get_result();

		// Count the number of records found
		if ($result) {
			$biljilid = $result->num_rows;
		}

		// Add 1 to the count
		$biljilid = $biljilid + 1;
		$depan_jilid = "KP/STRIDE/ ".$kod_bahagian;
		// Append to $jilid (make sure $jilid already has a base value before this)
		$jilidfinal = $depan_jilid.' '.$jilid. " ($biljilid)";
		
		

// Update permohonan_sebutharga table
$stmt = $conn->prepare("UPDATE permohonan_sebutharga SET jilid = ?, kod_department=?, kod_unit=?, department = ?, unit = ?, status = 'Pending Unit' WHERE id = ?");
$stmt->bind_param("sssssi", $jilidfinal, $id_bahagian,$id_unit, $nama_bahagian, $nama_unit, $id);

if ($stmt->execute()) {
    $_SESSION['success'] = "Maklumat bahagian & unit berjaya dikemaskini.";
} else {
    $_SESSION['error'] = "Ralat semasa mengemaskini: " . $stmt->error;
}

$stmt->close();
header("Location: ../pengurusan_sebutharga.php");
exit;
?>
