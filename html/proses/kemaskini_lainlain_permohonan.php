<?php
session_start();
include '../include/protected.php';
require '../config/db.php';
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/functions.php';


$encryptor = new Encryptor(ENCRYPTION_KEY);

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

$conn = getDbConnection();

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Fetch inputs
$permohonan_id            = clean_input($_POST['permohonan_id'] ?? '');
$bahagian             = clean_input($_POST['bahagian'] ?? '');
$rujukan_pelanggan    = clean_input($_POST['rujukan_pelanggan'] ?? '');
$tajuk                = clean_input($_POST['tajuk'] ?? '');
$keperluan                = clean_input($_POST['keperluan'] ?? '');
$lokasi               = clean_input($_POST['lokasi'] ?? '');
$tarikh_surat         = !empty($_POST['tarikh_permohonan']) ? date('Y-m-d', strtotime($_POST['tarikh_permohonan'])) : null;
$tarikh_terima_surat  = !empty($_POST['tarikh_terima_surat']) ? date('Y-m-d', strtotime($_POST['tarikh_terima_surat'])) : null;
$nilai = isset($_POST['nilai']) ? number_format((float)$_POST['nilai'], 2, '.', '') : null;
$stride_id        = clean_input($_POST['stride_id'] ?? '');
$tat_days = (int)($_POST['tat_days'] ?? 0);



$rujukan_jilid = clean_input($_POST['rujukan_jilid'] ?? '');

$unit    = clean_input($_POST['rujukan_unit'] ?? '');

$encrypted_id = $encryptor->encrypt($stride_id);

//mulakan untuk setup JILID

$query = "SELECT kod
          FROM lookup_bahagian_pengguna
		  WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $bahagian);
$stmt->execute();
$result = $stmt->get_result();

$data = $result->fetch_assoc();
$stmt->close();




// START nak check samada jilid dah wujud belum
$stmt = $conn->prepare("SELECT * FROM pll_permohonan 
		WHERE id = ? 
		AND jilid IS NOT NULL");
		$stmt->bind_param("s", $permohonan_id);
		$stmt->execute();
		$result = $stmt->get_result();

		// Count the number of records found
		if ($result) {
			$checkJilidDahIsi = $result->num_rows;
		}
// END nak check samada jilid dah wujud belum


$biljilid = 0;

		// Prepare and execute the query
		$stmt = $conn->prepare("SELECT * FROM pll_permohonan 
		WHERE bahagian = ? 
		AND jilid IS NOT NULL");
		$stmt->bind_param("s", $bahagian);
		$stmt->execute();
		$result = $stmt->get_result();

		// Count the number of records found
		if ($result) {
			$biljilid = $result->num_rows;
		}

		// Add 1 to the count
		$biljilid = $biljilid + 1;

		// Append to $jilid (make sure $jilid already has a base value before this)
		$jilid = 'KP/STRIDE/'.$data['kod'].' '.$rujukan_jilid. " ($biljilid)";
		
//tamatkan setup jilid


function addBusinessDaysFromDate(string $startDate, int $days, array $holidays = []): ?DateTime {
    if (empty($startDate)) return null;

    $d = new DateTime($startDate, new DateTimeZone('Asia/Kuala_Lumpur'));

    $added = 0;
    while ($added < $days) {
        $d->modify('+1 day'); // exclude start date itself, kira dari hari berikutnya
        $dow = (int)$d->format('N'); // 1=Mon ... 7=Sun
        $ymd = $d->format('Y-m-d');

        if ($dow >= 6) continue; // skip Sat/Sun
        if (in_array($ymd, $holidays, true)) continue; // skip holidays jika ada
        $added++;
    }
    return $d;
}

// Contoh penggunaan
$holidays = []; // contoh: ['2025-08-31']

$dueDate = addBusinessDaysFromDate($tarikh_terima_surat, $tat_days, $holidays);
$dateline = $dueDate ? $dueDate->format('Y-m-d') : null;



if ($permohonan_id) {
	
	if($checkJilidDahIsi === 1) {
    $query = "UPDATE pll_permohonan SET 
                bahagian = ?, 
                rujukan_pelanggan = ?, 
                info_tajuk = ?, 
                info_alat_bahan = ?, 
                info_lokasi_tapak = ?, 
                tarikh_surat_pengirim = ?, 
                tarikh_terima_surat = ?, nilai_permohonan = ? , unit = ?, tarikh_tat = ?,
                tarikh_kemaskini = NOW()
              WHERE id = ?";
    $stmt = $conn->prepare($query); 
    $stmt->bind_param("ssssssssssi",  $bahagian, $rujukan_pelanggan, $tajuk, $keperluan, $lokasi, $tarikh_surat, $tarikh_terima_surat, $nilai, $unit, $dateline, $permohonan_id );
	} else {
		 $query = "UPDATE pll_permohonan SET 
                jilid = ?,
				bahagian = ?, 
                rujukan_pelanggan = ?, 
                info_tajuk = ?, 
                info_alat_bahan = ?, 
                info_lokasi_tapak = ?, 
                tarikh_surat_pengirim = ?, 
                tarikh_terima_surat = ?, nilai_permohonan = ? , unit = ?, tarikh_tat = ?,
                tarikh_kemaskini = NOW()
              WHERE id = ?";
    $stmt = $conn->prepare($query); 
    $stmt->bind_param("sssssssssssi", $jilid, $bahagian, $rujukan_pelanggan, $tajuk, $keperluan, $lokasi, $tarikh_surat, $tarikh_terima_surat, $nilai, $unit, $dateline, $permohonan_id );

	}

    if ($stmt->execute()) {
		
		$query = "UPDATE permohonan_lain_lain SET status = 'SEDANG DIPROSES'
                  WHERE stride_id = ? and status = 'BARU'";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $stride_id);
		$stmt->execute();
		
		logPLL($conn, $stride_id, "KEMASKINI MAKLUMAT PERMOHONAN - [$bahagian | $rujukan_pelanggan | $tajuk | $keperluan | $lokasi | $tarikh_surat | $tarikh_terima_surat | $permohonan_id]", $_SESSION['user_id']);
		
        echo "...";
        echo "<script>
            Swal.fire({
              icon: 'success',
              title: 'Berjaya',
              text: 'Maklumat permohonan telah dikemaskini.',
              confirmButtonText: 'OK'
            }).then(() => {
              window.location.href = '../mohon_lain_utama.php?show=permohonan&id=$encrypted_id'; 
            });
        </script>";
    } else {
        echo "...";
        echo "<script>
            Swal.fire({
              icon: 'error',
              title: 'Ralat',
              text: 'Gagal mengemaskini maklumat permohonan.',
              confirmButtonText: 'OK'
            }).then(() => {
              window.history.back();
            });
        </script>";
    }
    $stmt->close();
} else {
    echo "...";
    echo "<script>
        Swal.fire({
          icon: 'warning',
          title: 'Tidak Lengkap',
          text: 'ID permohonan tidak sah.',
          confirmButtonText: 'OK'
        }).then(() => {
          window.history.back();
        });
    </script>";
}
?>
