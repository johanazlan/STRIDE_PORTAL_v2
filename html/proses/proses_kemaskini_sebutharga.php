 <?php
session_start();
require '../config/db.php';
require '../functions/functions.php'; // Include your functions file
$conn = getDbConnection();

if (!isset($_SESSION['user_id'])) { die("Akses ditolak."); }

$id              = (int)($_POST['id'] ?? 0);
$request_type    = 'Tender';
$tender_reference= strtoupper(trim($_POST['rujukan_tender'] ?? ''));
$test_title      = strtoupper(trim($_POST['test_title'] ?? ''));   // Tajuk Surat
$rujuk_tuan      = trim($_POST['rujuk_tuan'] ?? '');
$tarikh_surat_in = trim($_POST['tarikh_surat'] ?? '');             // dd-mm-yyyy
$tajuk           = strtoupper(trim($_POST['tajuk'] ?? ''));
$test_request    = trim($_POST['test_request'] ?? '');
$sampel          = trim($_POST['sampel'] ?? '');
$bahagian        = trim($_POST['bahagian'] ?? '');
$status = 'Pending Bahagian';

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
	die('CSRF validation failed');
    exit;
}

unset($_SESSION['csrf_token']);


// Tarikh dd-mm-yyyy -> Y-m-d
$tarikh_surat = null;
if ($tarikh_surat_in) {
    $dt = DateTime::createFromFormat('d-m-Y', $tarikh_surat_in);
    if ($dt) {
        $tarikh_surat = $dt->format('Y-m-d');
    } else {
        die("Tarikh surat tidak sah. Guna format dd-mm-yyyy.");
    }
}

// Dapatkan lampiran sedia ada
$cur = $conn->prepare("SELECT attachment_filename FROM permohonan_sebutharga WHERE id=?");
$cur->bind_param("i", $id);
$cur->execute();
$cur->bind_result($current_attachment);
$cur->fetch();
$cur->close();
$attachment_filename = $current_attachment;

// Upload baru (optional)
if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === 0) {
    $upload_dir = '/var/www/s1.zone82.com/uploads/sebutharga/';
    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

    $original_name = basename($_FILES['attachment']['name']);
    $unique_name = time().'_'.preg_replace("/[^a-zA-Z0-9.]/","_",$original_name);
    $target_file = $upload_dir.$unique_name;

    if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file)) {
        $attachment_filename = $unique_name;
    } else {
        die("Gagal memuat naik lampiran baharu.");
    }
}

// Cegah duplikasi tender_reference (kecuali rekod sendiri jika ada nilai)
if ($tender_reference !== '') {
    $chk = $conn->prepare("SELECT id FROM permohonan_sebutharga WHERE tender_reference=? AND id<>?");
    $chk->bind_param("si", $tender_reference, $id);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows > 0) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "<script>
          Swal.fire({icon:'error', title:'Rujukan Sudah Wujud', text:'Rujukan tender ini telah ada pada rekod lain.'})
          .then(()=>{ window.history.back(); });
        </script>";
        exit;
    }
    $chk->close();
}

// UPDATE
$stmt = $conn->prepare("UPDATE permohonan_sebutharga SET 
    type=?, tender_reference=?, test_request=?, attachment_filename=?, 
    department=?, test_title=?, test_sample=?, rujuk_tuan=?, 
	tarikh_surat=?, status=?
    WHERE id=?");

$stmt->bind_param(
  "ssssssssssi",
  $request_type, $tender_reference, $test_request, $attachment_filename,
  $bahagian, $test_title, $sampel, $rujuk_tuan, $tarikh_surat, $status, $id
);

if ($stmt->execute()) {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
    echo "...";
	echo "<script>
      Swal.fire({icon:'success', title:'Berjaya', text:'Permohonan telah dikemaskini.'})
      .then(()=>{ window.location.href='../pengurusan_sebutharga.php?updated={$id}'; });
    </script>";
    exit;
} else {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
   echo "...";
   echo "<script>
      Swal.fire({icon:'error', title:'Ralat', text:'Gagal kemaskini: ".addslashes($stmt->error)."'})
      .then(()=>{ window.history.back(); });
    </script>";
    exit;
}
