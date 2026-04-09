<div class="card">
  <div class="card-header" id="headingOne">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
        Maklumat Pelanggan
      </button>
    </h5>
  </div>

  <div id="collapseOne" class="collapse <?= ($show == '') ? 'show' : ''; ?>" aria-labelledby="headingOne" data-parent="#accordion">
    <div class="card-body">
      <form method="POST" action="proses/kemaskini_lainlain_pelanggan.php">
        <input type="hidden" name="applicant_id" value="<?= $data['applicant_id']; ?>">
        <input type="hidden" name="stride_id" value="<?= $data['stride_id']; ?>">

        <!-- Nama Pegawai & Kategori Pelanggan -->
        <div class="row mt-3">
          <div class="col-md-6">
            <label for="name" class="form-label">
              <i class="fas fa-user-tie me-1 text-primary"></i> Nama Pegawai Bertanggungjawab <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control" id="name" name="name"
                   value="<?= $data['name']; ?>" style="text-transform: uppercase;"
                   oninput="this.value = this.value.toUpperCase();" required>
          </div>

          <div class="col-md-6">
            <label for="applicant_type" class="form-label">
              <i class="fas fa-layer-group me-1 text-primary"></i> Kategori Pelanggan <font color='red' size='3px'><b>*</b></font>
            </label>
            <select class="form-control" id="applicant_type" name="applicant_type" required>
              <option value="<?= $data['category_id']; ?>"><?= $data['kategori_pelanggan']; ?></option>
			  <?php if($data['kategori_pemohon'] == 'DALAM') { ?>
			  <option value='6'>STRIDE</option>
			  <?php } else { ?>
              <?php while ($row = $result_pelanggan->fetch_assoc()) { 
			  if($row['nama'] != 'STRIDE') {  ?>
			  <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['nama']); ?></option>
              <?php } } } ?>
            </select>
          </div>
        </div> 
		
		<?php if($data['kategori_pemohon'] == 'DALAM') { ?>
		<div class="row mt-3">
		 <!-- PUT Bahagian and Unit Here -->
		 
		  <div class="col-md-6">
    <label for="bahagian_id" class="form-label">
      <i class="fas fa-sitemap text-primary mr-1"></i> Bahagian <font color='red' size='3px'><b>*</b></font>
    </label>
    <select class="form-control" id="bahagian_id" name="bahagian_id" required onchange="loadUnits(this.value)">
       <option value="<?= htmlspecialchars($data['stride_bahagian'] ?? ''); ?>">
                <?= htmlspecialchars($data['bahagian_pelanggan'] ?? ''); ?>
              </option>
      <?php
      $result_bahagian = $conn->query("SELECT id, nama FROM lookup_bahagian_pengguna ORDER BY nama ASC");
      while ($row = $result_bahagian->fetch_assoc()) {
          $selected = ($row['id'] == $data['ownership']) ? 'selected' : '';
          echo "<option value=\"{$row['id']}\" >" . htmlspecialchars($row['nama']) . "</option>";
      }
      ?>
    </select>
  </div>

  <div class="col-md-6">
    <label for="unit_id" class="form-label">
      <i class="fas fa-users text-primary mr-1"></i> Unit <font color='red' size='3px'><b>*</b></font>
    </label>
    <select class="form-control" id="unit_id" name="unit_id" required>
       <option value="<?= htmlspecialchars($data['stride_unit'] ?? ''); ?>">
                <?= htmlspecialchars($data['unit_pelanggan'] ?? ''); ?>
              </option>
      <?php
      if (!empty($data['ownership'])) {
          $stmt_unit = $conn->prepare("SELECT id, nama FROM lookup_unit_pengguna WHERE id_bahagian = ?");
          $stmt_unit->bind_param("i", $data['ownership']);
          $stmt_unit->execute();
          $result_unit = $stmt_unit->get_result();
          while ($unit = $result_unit->fetch_assoc()) {
              $selected = ($unit['id'] == $data['ownership_unit']) ? 'selected' : '';
              echo "<option value=\"{$unit['id']}\" >" . htmlspecialchars($unit['nama']) . "</option>";
          }
          $stmt_unit->close();
      }
      ?>
    </select>
  </div>
  
  
		</div>
		<?php } ?>
		
		
        <!-- Company, Jawatan, Email, Telefon -->
        <div class="row mt-3">
		
		<?php if($data['kategori_pemohon'] == 'LUAR') { ?>
          <div class="col-md-4">
            <label for="company_name" class="form-label">
              <i class="fas fa-building me-1 text-primary"></i> Nama Syarikat / Jabatan / Agensi
            </label>
            <input type="text" class="form-control" id="company_name" name="company_name"
                   value="<?= $data['company_name']; ?>" style="text-transform: uppercase;"
                   oninput="this.value = this.value.toUpperCase();">
          </div>
		<?php } ?>

          <div class="col-md-4">
            <label for="jawatan" class="form-label">
              <i class="fas fa-id-badge me-1 text-primary"></i> Jawatan Pegawai
            </label>
            <input type="text" class="form-control" id="jawatan" name="jawatan"
                   value="<?= $data['designation']; ?>" style="text-transform: uppercase;"
                   oninput="this.value = this.value.toUpperCase();">
          </div>

          <div class="col-md-4">
            <label for="email" class="form-label">
              <i class="fas fa-envelope me-1 text-primary"></i> Email Rasmi <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="email" class="form-control" id="email" name="email" required value="<?= $data['email']; ?>">
          </div>

          <div class="col-md-4 mt-3">
            <label for="telephone" class="form-label">
              <i class="fas fa-phone-alt me-1 text-primary"></i> Telefon Bimbit<font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control" id="telephone" required name="telephone" value="<?= $data['telephone']; ?>">
          </div>
		  
		   <div class="col-md-4 mt-3"> 
            <label for="telephone" class="form-label">
              <i class="fas fa-phone-alt me-1 text-primary"></i> Telefon Pejabat 
            </label>
            <input type="text" class="form-control" id="telephone_office"  name="telephone_office" maxlength="11" value="<?= $data['telephone_office']; ?>">
          </div>
		  
        </div>

        <!-- Alamat -->
		<?php if($data['kategori_pemohon'] == 'LUAR') { ?>
        <div class="row mt-3">
          <div class="col-md-12">
            <label for="address" class="form-label">
              <i class="fas fa-map-marker-alt me-1 text-primary"></i> Alamat
            </label>
            <textarea class="form-control" id="address" name="address" rows="2"><?= $data['address']; ?></textarea>
          </div>
        </div>
		<?php } ?>

        <!-- Submit Button -->
        <div class="text-left mt-3">
          <button type="submit" class="btn btn-success">
            <i class="fas fa-save text-white mr-1"></i> Simpan Kemaskini
          </button>
        </div>
      </form>
    </div>
  </div>
</div>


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
