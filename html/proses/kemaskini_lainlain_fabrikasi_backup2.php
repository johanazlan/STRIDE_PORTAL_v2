<?php
session_start();
include '../include/protected.php';
require '../config/db.php';
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/functions.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function clean_input2($data) {
    return trim($data);
}

$conn = getDbConnection() or die("❌ DB connection failed!");

echo "✅ DB connected<br>";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("❌ Not a POST request.");
}

echo "✅ POST method detected<br>";

// Debug POST data
if (empty($_POST)) die("❌ No POST data received.");
echo "<pre>"; print_r($_POST); echo "</pre>";

$id = $_POST['id'] ?? die("❌ Missing POST: id");
$semakan_pegawai = clean_input2($_POST['semakan_pegawai'] ?? '');
$semakan_jika_lain = clean_input($_POST['semakan_jika_lain'] ?? '');
$jangkaan_mula = !empty($_POST['jangkaan_mula']) ? date('Y-m-d', strtotime($_POST['jangkaan_mula'])) : null;
$jangkaan_siap = !empty($_POST['jangkaan_siap']) ? date('Y-m-d', strtotime($_POST['jangkaan_siap'])) : null;
$tarikh_mula = !empty($_POST['tarikh_mula']) ? date('Y-m-d', strtotime($_POST['tarikh_mula'])) : null;
$tarikh_siap = !empty($_POST['tarikh_siap']) ? date('Y-m-d', strtotime($_POST['tarikh_siap'])) : null;
$ulasan_lewat = clean_input($_POST['ulasan_lewat'] ?? '');
$semakan_keperluan = $_POST['semakan_keperluan'] ?? [];
$keperluan_jika_lain = clean_input($_POST['keperluan_jika_lain'] ?? '');
$status = $_POST['status'] ?? '';
$keterangan_pembatalan = $_POST['keterangan_pembatalan'] ?? '';
$stride_id = clean_input($_POST['stride_id'] ?? '');
$encrypted_id = $encryptor->encrypt($stride_id);

echo "✅ All POST values captured<br>";

$conn->begin_transaction();

try {
    if ($status != 'Permohonan Dibatalkan') { $keterangan_pembatalan = ''; }

    // ========== 1. Update main table ==========
    echo "➡️ Updating pll_perincian_fabrikasi...<br>";
    $stmt = $conn->prepare("UPDATE pll_perincian_fabrikasi 
        SET semakan_pegawai = ?, semakan_jika_lain = ?, jangkaan_mula = ?, jangkaan_siap = ?, tarikh_mula = ?, tarikh_siap = ?, ulasan_lewat = ?,
        status = ?, keterangan_pembatalan  = ?
        WHERE id = ?") or die("❌ Prepare failed: ".$conn->error);

    $stmt->bind_param("sssssssssi", $semakan_pegawai, $semakan_jika_lain, $jangkaan_mula, $jangkaan_siap, $tarikh_mula, $tarikh_siap, $ulasan_lewat, $status, $keterangan_pembatalan, $id)
        or die("❌ Bind failed: ".$stmt->error);

    $stmt->execute() or die("❌ Execute failed: ".$stmt->error);
    echo "✅ Main table updated<br>";
    $stmt->close();

    // ========== 2. Clear previous keperluan ==========
    echo "➡️ Deleting old pll_keperluan_fabrikasi records...<br>";
    $deleteQ = "DELETE FROM pll_keperluan_fabrikasi WHERE fabrikasi_id = $id";
    if (!$conn->query($deleteQ)) die("❌ Delete failed: ".$conn->error);
    echo "✅ Old records cleared<br>";

    // ========== 3. Insert dummy ==========
    echo "➡️ Inserting dummy keperluan record...<br>";
    $dummy = "Dummy";
    $stmt = $conn->prepare("INSERT INTO pll_keperluan_fabrikasi (fabrikasi_id, keperluan) VALUES (?, ?)") 
        or die("❌ Prepare insert dummy failed: ".$conn->error);
    $stmt->bind_param("is", $id, $dummy);
    $stmt->execute() or die("❌ Execute dummy insert failed: ".$stmt->error);
    $stmt->close();
    echo "✅ Dummy record inserted<br>";

    // ========== 4. Update permohonan_lain_lain if Selesai ==========
    if ($status == 'Selesai') {
        echo "➡️ Updating permohonan_lain_lain status...<br>";
        $status_terkini = 'SELESAI';
        $stmt = $conn->prepare("UPDATE permohonan_lain_lain SET status = ? WHERE stride_id = ?") 
            or die("❌ Prepare update permohonan_lain_lain failed: ".$conn->error);
        $stmt->bind_param("ss", $status_terkini, $stride_id);
        $stmt->execute() or die("❌ Execute update permohonan_lain_lain failed: ".$stmt->error);
        $stmt->close();
        echo "✅ permohonan_lain_lain updated<br>";
    }

    // ========== 5. Insert semakan_keperluan ==========
    echo "➡️ Re-inserting keperluan records...<br>";
    foreach ($semakan_keperluan as $item) {
        $valueToInsert = ($item === 'Others' && !empty($keperluan_jika_lain)) ? $keperluan_jika_lain : $item;
        $stmt = $conn->prepare("INSERT INTO pll_keperluan_fabrikasi (fabrikasi_id, keperluan) VALUES (?, ?)")
            or die("❌ Prepare insert keperluan failed: ".$conn->error);
        $stmt->bind_param("is", $id, $valueToInsert);
        $stmt->execute() or die("❌ Execute insert keperluan failed: ".$stmt->error);
        $stmt->close();
    }
    echo "✅ All keperluan records inserted<br>";

    // Commit transaction
    $conn->commit();
    echo "✅ Transaction committed successfully<br>";

} catch (Exception $e) {
    $conn->rollback();
    die("❌ Exception caught: ".$e->getMessage());
}

// Test log
echo "➡️ Writing log...<br>";
logPLL($conn, $stride_id, "KEMASKINI MAKLUMAT PERINCIAN", $_SESSION['user_id']);
echo "✅ Log recorded<br>";

// Done
die("<b>✅ Script completed successfully!</b>");
?>
