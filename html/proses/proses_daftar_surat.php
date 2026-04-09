<?php
session_start();
require '../config/db.php';
require '../include/protected.php';
require '../include/roles.php';
$conn = getDbConnection();

if (!isset($_SESSION['user_id'])) { die("Akses ditolak."); }
$user_id = $_SESSION['user_id'];
$created_at = date("Y-m-d H:i:s");

requireSpecialRole('PA', '../dashboard.php', true);

// Ambil input
$test_title  = strtoupper(trim($_POST['test_title'] ?? ''));
$rujuk_tuan  = trim($_POST['rujuk_tuan'] ?? '');
$tarikh_surat_input = trim($_POST['tarikh_surat'] ?? ''); // dd-mm-yyyy

// Tukar dd-mm-yyyy -> Y-m-d
$tarikh_surat = null;
if ($tarikh_surat_input) {
    $dt = DateTime::createFromFormat('d-m-Y', $tarikh_surat_input);
    if ($dt) {
        $tarikh_surat = $dt->format('Y-m-d');
    } else {
        die("Tarikh surat tidak sah. Guna format dd-mm-yyyy.");
    }
}

$status = 'Pending OSC'; // atau 'Pending Bahagian' jika mahu

// INSERT rekod asas
$stmt = $conn->prepare("INSERT INTO permohonan_sebutharga 
    (user_id, test_title, rujuk_tuan, tarikh_surat, status, created_at) 
    VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isssss", $user_id, $test_title, $rujuk_tuan, $tarikh_surat, $status, $created_at);

if ($stmt->execute()) {
    $last_id = $conn->insert_id;
    $display_id = 'Q' . $last_id;
    $update = $conn->prepare("UPDATE permohonan_sebutharga SET portal_id = ? WHERE id = ?");
    $update->bind_param("si", $display_id, $last_id);
    $update->execute();

    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
	echo "..";
    echo "<script>
      Swal.fire({
        icon:'success',
        title:'Berjaya',
        text:'Surat didaftar. Seterusnya sila kemaskini butiran permohonan.',
        confirmButtonText:'OK'
      }).then(()=>{ window.location.href='../pengurusan_sebutharga.php?created={$last_id}'; });
    </script>";
    exit;
} else {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
	echo "..";
   echo "<script>
      Swal.fire({icon:'error', title:'Ralat', text:'Gagal daftar surat: ".addslashes($stmt->error)."'})
      .then(()=>{ window.history.back(); });
    </script>";
    exit;
}
