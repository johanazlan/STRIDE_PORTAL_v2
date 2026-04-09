

       <form method="POST" action="proses/kemaskini_ujian_permohonan.php">
        <!-- Rujukan Bahagian & Rujukan Pelanggan -->
        <div class="row">
         

		 <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Rujukan Bahagian
            </label>
          
			 <select name="bahagian" id="bahagian" class="form-control" required>
                <option value="<?= htmlspecialchars($data['id_bahagian_pengguna']); ?>"><?= htmlspecialchars($data['bahagian_pengguna']); ?></option>
                <?php while ($row = $result_bahagian->fetch_assoc()) { ?>
                    <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['nama']); ?></option>
                <?php } ?>
            </select>
			
          </div>
		  
		  
		  
		
		

          <div class="col-md-3">
            <label for="rujukan_pelanggan" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Rujukan Pelanggan
            </label>
			<input type="text" class="form-control" name="rujukan_pelanggan" value="<?= htmlspecialchars($data['rujukan_pelanggan']); ?>">
           
          </div>
		  
		  <div class="col-md-3">
            <label for="kategori_permohonan" class="form-label">
              <i class="fas fa-hashtag text-primary mr-1"></i> Kategori Permohonan
            </label>
			<input type="text" class="form-control" value="<?= htmlspecialchars($jenis_permohonan); ?>"  readonly >
           
          </div>
       
	   </div>
	   

	   
	   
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
            <input type="text" class="form-control datepicker" name="tarikh_terima_surat" id="tarikh_terima_surat"
                   value="<?= !empty($data['tarikh_terima_surat']) ? date('d-m-Y', strtotime($data['tarikh_terima_surat'])) : '' ?>"   >
          </div>

          <div class="col-md-4">
            <label for="tarikh_terima_surat">
              <i class="fas fa-calendar-check text-primary mr-1"></i> Tarikh Jangka Terima Sampel
            </label>
            <input type="text" class="form-control datepicker" name="tarikh_jangka_terima_sampel" id="tarikh_jangka_terima_sampel"
			value="<?= !empty($data['tarikh_jangka_terima_sampel']) ? date('d-m-Y', strtotime($data['tarikh_jangka_terima_sampel'])) : '' ?>"  >
          </div>
        </div>
		
		
		<div class="row mt-3">
          <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Tajuk Permohonan
            </label>
			<input type="text" class="form-control" name="tajuk" value="<?= htmlspecialchars($data['tajuk']); ?>"   >
             
          </div>
		  
		   <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Rujukan Jilid
            </label>
			<input type="text" class="form-control" name="rujukan_jilid" 
			value="<?= htmlspecialchars($data['jilid']  ?? ''); ?>" readonly  >
             
          </div>

	   </div>
		
		
		<div class="row mt-3">
          <div class="col-md-12">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Keterangan Permohonan
            </label>
			   <textarea class="form-control" name="ujian" ><?= htmlspecialchars($data['ujian']); ?></textarea>
             
          </div>

	   </div>
	   
	   	<div class="row mt-3">
          <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Keterangan Sampel
            </label>
			   <textarea  class="form-control" name="sampel" ><?= htmlspecialchars($data['sampel']); ?></textarea>
             
          </div>
		  
		  <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-map-marker-alt text-primary mr-1"></i> Lokasi Penyimpanan Sampel
            </label>
			   <textarea class="form-control" name="lokasi_penyimpanan"><?= htmlspecialchars($data['lokasi_penyimpanan']); ?></textarea>
             
          </div>

	   </div>
	   
	   
	   
	   <div class="row mt-3">
          <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Bilangan Contoh
            </label>
			<input type="text" class="form-control" name="bilangan_contoh" value="<?= htmlspecialchars($data['bilangan_contoh']); ?>"   >
             
          </div>
		  
		  <div class="col-md-6">
            <label for="bahagian" class="form-label">
              <i class="fas fa-file-alt text-primary mr-1"></i> Pengenalan Contoh Ujian
            </label>
			<input type="text" class="form-control" name="pengenalan_contoh_ujian" value="<?= htmlspecialchars($data['pengenalan_contoh_ujian']); ?>"   >
             
          </div>

	   </div>
	   
	   
	    <div class="row mt-3">
          <div class="col-md-3">
            <label for="bahagian" class="form-label">
              <i class="fas fa-user-tie text-primary mr-1"></i> Nama Penghantar
            </label>
			<input type="text" class="form-control" name="penghantar_nama" value="<?= htmlspecialchars($data['penghantar_nama']); ?>"   >
             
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
			<input type="text" class="form-control" name="penghantar_telefon" value="<?= htmlspecialchars($data['penghantar_telefon']); ?>"   >
             
          </div>
		  
		  	
		    <div class="col-md-3">
            <label for="bahagian" class="form-label">
              <i class="fas fa-envelope text-primary mr-1"></i> Emel Rasmi Penghantar
            </label>
			<input type="email" class="form-control" name="penghantar_emel" value="<?= htmlspecialchars($data['penghantar_emel']); ?>"   >
             
          </div>

	   </div>
		
		  <div class="text-left mt-3">
		   <input type="hidden" name="stride_id" value="<?= $stride_id; ?>">
          <button type="submit" class="btn btn-success">
            <i class="fas fa-save text-white mr-1"></i> Simpan Kemaskini
          </button>
        </div>
		</form>

