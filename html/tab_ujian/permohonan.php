

      <form>
        <!-- Rujukan Bahagian & Rujukan Pelanggan -->
        <div class="row">
          <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Rujukan Bahagian
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['bahagian_pengguna']); ?>" readonly >
             
          </div>
		  
		   <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Nama Unit
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['unit_pengguna'] ?? ''); ?>" readonly >
             
          </div>

       
	   </div>
	   
	    <div class="row mt-3">
		

		  
       
	   <?php if($application_id == '2') { ?>
	   
	     <div class="col-md-4">
            <label for="rujukan_pelanggan" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Rujukan Pelanggan
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['rujukan_pelanggan']  ?? ''); ?>"  readonly >
           
          </div>
		  
		  <div class="col-md-4">
            <label for="kategori_permohonan" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Kategori Permohonan
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($jenis_permohonan); ?>"  readonly >
           
          </div>
		  
	     <div class="col-md-4">
            <label for="kategori_permohonan" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Nilai Permohonan (RM)
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['nilai_permohonan']  ?? ''); ?>"  readonly >
           
          </div>
	   <?php } else { ?>
	   
	    <div class="col-md-6">
            <label for="rujukan_pelanggan" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Rujukan Pelanggan
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['rujukan_pelanggan']  ?? ''); ?>"  readonly >
           
          </div>
		  
		  <div class="col-md-6">
            <label for="kategori_permohonan" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Kategori Permohonan
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($jenis_permohonan); ?>"  readonly >
           
          </div>
		  
	   <?php } ?>
	   
	   </div>
	   
	   <?php if($application_id == '3') { ?>
	   <div class="row  mt-3">
          <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Rujukan Tender
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['rujukan_tender']  ?? ''); ?>" readonly >
             
          </div>

          <div class="col-md-6">
            <label for="rujukan_pelanggan" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Kod Petender
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['rujukan_penender']  ?? ''); ?>"  readonly >
           
          </div>
       
	   </div>
	   <?php } ?>
	   
	   
	      <div class="row mt-3">
        <div class="col-md-4">
            <label for="tarikh_permohonan">
              <i class="fas fa-calendar-alt text-primary mr-1"></i> Tarikh Permohonan
            </label>
            <input type="text" class="form-control"
                   value="<?= !empty($data['tarikh_permohonan']) ? date('d-m-Y', strtotime($data['tarikh_permohonan'])) : '' ?>"  readonly >
          </div>

          <div class="col-md-4">
            <label for="tarikh_permohonan">
              <i class="fas fa-calendar-alt text-primary mr-1"></i> Tarikh Terima Surat
            </label>
            <input type="text" class="form-control"
                   value="<?= !empty($data['tarikh_terima_surat']) ? date('d-m-Y', strtotime($data['tarikh_terima_surat'])) : '' ?>"  readonly >
          </div>

          <div class="col-md-4">
            <label for="tarikh_terima_surat">
              <i class="fas fa-calendar-check text-primary mr-1"></i> Tarikh Jangka Terima Sampel
            </label>
            <input type="text" class="form-control"
			value="<?= !empty($data['tarikh_jangka_terima_sampel']) ? date('d-m-Y', strtotime($data['tarikh_jangka_terima_sampel'])) : '' ?>"  readonly >
          </div>
        </div>
		
		
		<div class="row mt-3">
          <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Tajuk Permohonan
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['tajuk']  ?? ''); ?>"  readonly >
             
          </div>
		  
		  <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Rujukan Jilid
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['jilid']  ?? ''); ?>"  readonly >
             
          </div>

	   </div>
		
		
		<div class="row mt-3">
          <div class="col-md-12">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Keterangan Permohonan
            </label>
			   <textarea class="form-control" readonly><?= htmlspecialchars($data['ujian']  ?? ''); ?></textarea>
             
          </div>

	   </div>
	   
	   	<div class="row mt-3">
          <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Keterangan Sampel
            </label>
			   <textarea  class="form-control" readonly><?= htmlspecialchars($data['sampel']  ?? ''); ?></textarea>
             
          </div>
		  
		  <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-map-marker-alt text-primary mr-1"></i> Lokasi Penyimpanan Sampel
            </label>
			   <textarea class="form-control" readonly><?= htmlspecialchars($data['lokasi_penyimpanan']  ?? ''); ?></textarea>
             
          </div>

	   </div>
	   
	   
	   
	   <div class="row mt-3">
          <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Bilangan Contoh
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['bilangan_contoh']  ?? ''); ?>"  readonly >
             
          </div>
		  
		  <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Pengenalan Contoh Ujian
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['pengenalan_contoh_ujian']  ?? ''); ?>"  readonly >
             
          </div>

	   </div>
	   
	   
	    <div class="row mt-3">
          <div class="col-md-3">
            <label for="bahagian" class="form-label">
              <i class="fas fa-user-tie text-primary mr-1"></i> Nama Penghantar
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['penghantar_nama']  ?? ''); ?>"  readonly >
             
          </div>
		  
		   <div class="col-md-3">
            <label for="bahagian" class="form-label">
              <i class="fas fa-phone-alt text-primary mr-1"></i> NRIC/ID Tentera Penghantar
            </label>
			<input type="text" class="form-control" name="penghantar_nric" value="<?= htmlspecialchars($data['penghantar_nric']); ?>"  readonly >
             
          </div> 
		  
		  <div class="col-md-3">
            <label for="bahagian" class="form-label">
              <i class="fas fa-phone-alt text-primary mr-1"></i> Nombor Telefon Penghantar
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['penghantar_telefon']  ?? ''); ?>"  readonly >
             
          </div>
		  
		    <div class="col-md-3">
            <label for="bahagian" class="form-label">
              <i class="fas fa-envelope text-primary mr-1"></i> Emel Rasmi Penghantar
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($data['penghantar_emel']  ?? ''); ?>"  readonly >
             
          </div>

	   </div>
		
		
		</form>
