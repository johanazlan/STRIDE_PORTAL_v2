 <div class="card">
  <div class="card-header" id="headingMohonSebutHarga">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button" data-toggle="collapse"
              data-target="#collapseMohonSebutHarga" aria-expanded="false" aria-controls="collapseMohonSebutHarga">
        Borang Permohonan Sebutharga
      </button>
    </h5>
  </div>

  <div id="collapseMohonSebutHarga" class="collapse <?= ($show == 'MohonSebutHarga') ? 'show' : ''; ?>" 
       aria-labelledby="headingTwo" data-parent="#accordion">
    <div class="card-body">

<form method="POST" action="proses/proses_lainlain_mohon_sebutharga.php" enctype="multipart/form-data">
        <div class="row">
    <div class="mb-3 col-md-6">
        <label class="form-label">Bahagian</label>
        <input type="text" class="form-control" name="bahagian" value="<?= htmlspecialchars($data_permohonan['bahagian_permohonan'] ?? ''); ?>" readonly required>
           <input type="hidden" class="form-control" name="kod_bahagian" value="<?= htmlspecialchars($data_permohonan['bahagian'] ?? ''); ?>" readonly required> 

	</div>
    <div class="mb-3 col-md-6">
        <label class="form-label">Unit</label>
        <input type="text" class="form-control" name="unit" value="<?= htmlspecialchars($data_permohonan['unit_permohonan'] ?? ''); ?>" readonly  required>
           <input type="hidden" class="form-control" name="kod_unit" value="<?= htmlspecialchars($data_permohonan['unit'] ?? ''); ?>" readonly  required>

   </div> 
</div>
 
		
        <div class="mb-3">
            <label class="form-label">Tajuk Ujian</label>  
            <input type="text" class="form-control" name="tajuk" value="<?= htmlspecialchars($data_permohonan['info_tajuk'] ?? ''); ?>" readonly  required>
        </div>
		<div class="row">
        <div class="mb-3  col-md-6">
            <label class="form-label">Sampel Ujian</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" name="sampel" required> 
        </div>
		<div class="mb-3  col-md-6">
            <label class="form-label">Bilangan Sampel</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" name="bilangan" required> 
        </div>
		</div>
        <div class="mb-3">
            <label class="form-label">Maklumat Permintaan Ujian</label><font color='red' size='3px'><b>*</b></font>
            <textarea class="form-control" name="test_request" required></textarea>
        </div>
       <!-- <div class="mb-3">
            <label class="form-label">Lampiran (PDF/JPG/PNG/XLSX, maks 10MB)</label>
            <input type="file" class="form-control" name="attachment" accept=".pdf,.jpg,.jpeg,.png, .xlsx">
        </div> -->
		 <input type="hidden" name="stride_id" value="<?= $data['stride_id']; ?>">
        <button type="submit" class="btn btn-primary">Hantar Permohonan</button>
    </form> 

 </div>
  </div>
</div>
	