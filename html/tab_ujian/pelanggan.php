
     <!-- <form method="POST" action="proses/kemaskini_lainlain_pelanggan.php"> 
        <input type="hidden" name="applicant_id" value="<?= $dataplgn['id']; ?>">
        <input type="hidden" name="stride_id" value="<?= $stride_id; ?>"> -->

        <!-- Nama Pegawai & Kategori Pelanggan -->
        <div class="row mt-3">
          <div class="col-md-6">
            <label for="name" class="form-label">
              <i class="fas fa-user-tie me-1 text-primary"></i> Nama Pegawai Bertanggungjawab
            </label>
            <input type="text" class="form-control" id="name" name="name"
                   value="<?= $dataplgn['name']; ?>" style="text-transform: uppercase;"
                   oninput="this.value = this.value.toUpperCase();" required>
          </div>

          <div class="col-md-6">
            <label for="applicant_type" class="form-label">
              <i class="fas fa-layer-group me-1 text-primary"></i> Kategori Pelanggan
            </label>
            <select class="form-control" id="applicant_type" name="applicant_type" required>
              <option value="<?= $dataplgn['category_id']; ?>"><?= $dataplgn['katpelanggan']; ?></option>
              
            </select>
          </div>
        </div> 
		
		
        <!-- Company, Jawatan, Email, Telefon -->
        <div class="row mt-3">
		
	
          <div class="col-md-6">
            <label for="company_name" class="form-label">
              <i class="fas fa-building me-1 text-primary"></i> Nama Syarikat / Jabatan / Agensi
            </label>
            <input type="text" class="form-control" id="company_name" name="company_name"
                   value="<?= $dataplgn['company_name']; ?>" style="text-transform: uppercase;"
                   oninput="this.value = this.value.toUpperCase();">
          </div>
		

          <div class="col-md-6">
            <label for="jawatan" class="form-label">
              <i class="fas fa-id-badge me-1 text-primary"></i> Jawatan Pegawai
            </label>
            <input type="text" class="form-control" id="jawatan" name="jawatan"
                   value="<?= $dataplgn['designation']; ?>" style="text-transform: uppercase;"
                   oninput="this.value = this.value.toUpperCase();">
          </div>

      
        </div>
		
		
		 <div class="row mt-3">
		 
		     <div class="col-md-4">
            <label for="email" class="form-label">
              <i class="fas fa-envelope me-1 text-primary"></i> Email Rasmi
            </label>
            <input type="email" class="form-control" id="email" name="email" value="<?= $dataplgn['email']; ?>">
          </div>

          <div class="col-md-4">
            <label for="telephone" class="form-label">
              <i class="fas fa-phone-alt me-1 text-primary"></i> Telefon Bimbit
            </label>
            <input type="text" class="form-control" id="telephone" name="telephone" value="<?= $dataplgn['telephone']; ?>">
          </div>
		  
		  <div class="col-md-4">
            <label for="telephone" class="form-label">
              <i class="fas fa-phone-alt me-1 text-primary"></i> Telefon Pejabat
            </label>
            <input type="text" class="form-control" id="telephone_office" maxlength="15" name="telephone" value="<?= $dataplgn['telephone_office']; ?>">
          </div>
		  
		  </div>

        <!-- Alamat -->
		
        <div class="row mt-3">
          <div class="col-md-12">
            <label for="address" class="form-label">
              <i class="fas fa-map-marker-alt me-1 text-primary"></i> Alamat
            </label>
            <textarea class="form-control" id="address" name="address" rows="2"><?= $dataplgn['address']; ?></textarea>
          </div>
        </div>
		

        <!-- Submit Button 
        <div class="text-left mt-3">
          <button type="submit" class="btn btn-success">
            <i class="fas fa-save text-white mr-1"></i> Simpan Kemaskini
          </button>
        </div> -->
      </form>
   



<script>
function loadUnits(bahagianId) {
  if (bahagianId !== '') {
    $.ajax({
      url: 'ajax/get_units3.php',
      type: 'POST',
      data: { bahagian_id: bahagianId },
      success: function (data) {
        $('#unit_id').html(data);
      },
      error: function () {
        $('#unit_id').html('<option value="">-- Ralat Memuat Unit --</option>');
      }
    });
  } else {
    $('#unit_id').html('<option value="">-- Sila Pilih Unit --</option>');
  }
}
</script>
