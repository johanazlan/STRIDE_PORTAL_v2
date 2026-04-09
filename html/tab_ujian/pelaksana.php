<div class="row">
<?php
$user_bahagian = $_SESSION['user_bahagian'];
// Fetch bahagian info
$query = "SELECT nama FROM lookup_bahagian_pengguna WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $user_bahagian);
$stmt->execute();
$result = $stmt->get_result();
$data2 = $result->fetch_assoc();
$stmt->close();

// Determine jenis permohonan
$jenis_permohonan = $data['jenis_permohonan'];


?>

<?php if($status_laksana == '0') { ?>
<div class="col-md-12">
    
    
        <form action="proses/proses_modul_ujian.php" method="POST" id="form_proses">
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label><strong>Stride ID</strong></label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($data['stride_id']); ?>" readonly>
                    </div>
					
					<div class="col-md-3">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Rujukan Jilid
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['jilid']  ?? ''); ?>"  readonly >
             
          </div>


                    <div class="form-group col-md-3">
                        <label><strong>Jenis Permohonan</strong></label>
                        <input type="text" class="form-control" id="jenis_permohonan" name="order_type" value="<?= htmlspecialchars($jenis_permohonan); ?>" readonly>
                    </div>

                    <div class="form-group col-md-3">
                        <label><strong>Status Penerimaan Unit</strong></label>
                        <select class="form-control" name="status_penerimaan_unit" id="status_permohonan" required>
                            <option value=""> Pilih Status </option>
                            <option value="Terima">Terima</option>
                            <option value="Tolak">Tolak</option> 
                        </select> 
                    </div>
                </div>

                <!-- Ujian only if TERIMA -->
				<div id="butiran_ujian_div" style="display: none;">
                    <div class="form-group">
                        <label><strong>Tajuk Permohonan</strong></label>
                        <textarea class="form-control" rows="1" name="test_title" readonly><?= htmlspecialchars($data['tajuk']); ?></textarea>
                    </div>
                </div>
				
				 <div class="row mt-3">
	  <div class="col-md-6">
				<div id="butiran_ujian_div2" style="display: none;">
                    <div class="form-group">
                        <label><strong>Keterangan Permohonan</strong></label>
                        <textarea class="form-control" rows="3" name="test_remark" readonly><?= htmlspecialchars($data['ujian']); ?></textarea>
                    </div>
                </div> </div>
				  <div class="col-md-6">
                <div id="butiran_ujian_div3" style="display: none;">
                    <div class="form-group">
                        <label><strong>Keterangan Sampel</strong></label>
                        <textarea class="form-control" rows="3" name="test_sample" readonly><?= htmlspecialchars($data['sampel']); ?></textarea>
                    </div></div>
                </div></div> 

                <!-- Mohon Sebut Harga only for Ujian Berbayar -->
				
				
	
				
				
				
				<!-- Mohon Sebut Harga only for Ujian Berbayar -->
<?php if ($jenis_permohonan === 'Ujian Berbayar'): ?>
    <div class="form-group form-check" id="sebut_harga_container" style="display:none;">
        <input class="form-check-input" type="checkbox" name="mohon_sebut_harga" id="mohon_sebut_harga" value="YA" checked disabled>
        <input type="hidden" name="mohon_sebut_harga" value="YA">
        <label class="form-check-label" for="mohon_sebut_harga">
            Mohon Sebut Harga
        </label>
    </div>
<?php endif; ?>

<!-- Hantar ke eLIMS only for Ujian Tidak Berbayar -->
<?php if ($jenis_permohonan === 'Ujian Tidak Berbayar'): ?>
    <div class="form-group form-check" id="elims_container">
        <input class="form-check-input" type="checkbox" id="hantar_elims" name="hantar_elims" value="YES" checked disabled>
        <input type="hidden" name="hantar_elims" value="YES">
        <label class="form-check-label" for="hantar_elims">
            Hantar Permohonan Ujian ke eLIMS
        </label>
    </div>
<?php endif; ?>



                <!-- Remark -->
                <div class="form-group">
                    <label><strong>Catatan</strong></label>
                    <textarea class="form-control" name="remark" rows="2" placeholder="Contoh: Maklumat lengkap. Sila teruskan."></textarea>
                </div>

            </div>

            <div class="text-left">
                <input type="hidden" name="stride_id" value="<?= htmlspecialchars($data['stride_id']); ?>">
                <input type="hidden" name="user_id" value="<?= htmlspecialchars($user_id); ?>">
                <input type="hidden" name="tugasan" value="MOHON_SEBUTHARGA">
                <input type="hidden" name="bahagian" value="<?= htmlspecialchars($kodbahagian); ?>">
                <input type="hidden" name="unit" value="<?= htmlspecialchars($kodunit); ?>">

                <button type="submit" class="btn btn-primary">Hantar Permohonan</button><br>
				
            </div>
		
        </form>
    
</div>
<?php } else {

	echo "<div class='col-md-12'>
    <div class='card'><center>Rekod Telah Diambil Tindakan Oleh Pelaksana</center></div></div>"; 
}
?>
 
</div>

<script>
document.getElementById('status_permohonan').addEventListener('change', function() {
    let status = this.value;
    let jenis = document.getElementById('jenis_permohonan').value.trim();
    let showUjian = (status === 'Terima');
    let showSebutHarga = (status === 'Terima' && jenis === 'Ujian Berbayar');
    let elimsCheckbox = document.getElementById('elims_container');

    // Show/hide Butiran Permohonan Ujian
    document.getElementById('butiran_ujian_div').style.display = showUjian ? 'block' : 'none';
	 document.getElementById('butiran_ujian_div2').style.display = showUjian ? 'block' : 'none';
	  document.getElementById('butiran_ujian_div3').style.display = showUjian ? 'block' : 'none';

    // Show/hide Mohon Sebut Harga checkbox
    let sebutHargaDiv = document.getElementById('sebut_harga_container');
    if (sebutHargaDiv) sebutHargaDiv.style.display = showSebutHarga ? 'block' : 'none';

    // Show/hide eLIMS checkbox if exists
    if (elimsCheckbox) {
        elimsCheckbox.style.display = (status === 'Terima') ? 'block' : 'none';
    }
});

</script>

  