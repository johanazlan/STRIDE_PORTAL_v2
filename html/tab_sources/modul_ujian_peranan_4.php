<div class="row">
<?php
$user_bahagian = $_SESSION['user_bahagian'];
// Fetch details from `permohonan_ujian`
$query = "SELECT nama 
          FROM lookup_bahagian_pengguna
          WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $user_bahagian);
$stmt->execute();
$result = $stmt->get_result();
$data2 = $result->fetch_assoc();
$stmt->close();


?>

<div class="col-md-6">
    <div class="card">
        <h5 class="card-header">📤 Hantar Maklumat ke eLIMS</h5>
        <form action="proses/proses_modul_ujian.php" method="POST">
            <div class="card-body">

                <!-- Stride ID -->
                <div class="form-group">
                    <label><strong>Stride ID</strong></label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($data['stride_id']); ?>" readonly>
                </div>

                <!-- Cawangan (Branch) & Jabatan (Department) in One Row -->
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label><strong>Cawangan</strong></label>
                        <input type="text" class="form-control" name="branch" value="<?= htmlspecialchars($_SESSION['user_cawangan']); ?>" readonly>
                    </div>
                    <div class="form-group col-md-6">
                        <label><strong>Jabatan</strong></label>
                        <input type="text" class="form-control" name="department" value="<?= htmlspecialchars($data2['nama']); ?>" readonly>
                    </div>
                </div> 

                <!-- Jenis Permohonan (Order Type), Tender Status, Rujukan Tender in One Row -->
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label><strong>Jenis Permohonan</strong></label>
                        <input type="text" class="form-control" name="order_type" value="<?= htmlspecialchars($data['jenis_permohonan']); ?>" readonly>
                    </div>
                    <div class="form-group col-md-4">
                        <label><strong>Permohonan Tender?</strong></label>
                        <input type="text" class="form-control" name="tender" value="<?= ($data['rujukan_tender'] != '' || $data['rujukan_tender'] != NULL) ? 'YA' : 'TIDAK'; ?>" readonly>
                    </div>
                    <div class="form-group col-md-4">
                        <label><strong>Rujukan Tender</strong></label>
                        <input type="text" class="form-control" name="tender_ref" value="<?= ($data['rujukan_tender'] != '' || $data['rujukan_tender'] != NULL) ? htmlspecialchars($data['rujukan_tender']) : 'NA'; ?>" readonly>
                    </div>
                </div>

                <!-- Butiran Permohonan Ujian -->
                <div class="form-group">
                    <label><strong>Butiran Permohonan Ujian</strong></label>
                    <textarea class="form-control" rows="4" name="test_request" readonly><?= htmlspecialchars($data['ujian']); ?></textarea>
                </div>

            </div>

            <div class="card-footer bg-light">
                <!-- Hidden Input to Pass Stride ID -->
                <input type="hidden" name="stride_id" value="<?= htmlspecialchars($data['stride_id']); ?>">
                <input type="hidden" name="tugasan" value="HANTAR_eLIMS">
                <button type="submit" class="btn btn-primary">📨 Hantar ke eLIMS</button>
            </div>
        </form>
    </div>
</div>

							
						</div>