 <div class="card">
  <div class="card-header" id="headingTwo">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button" data-toggle="collapse"
              data-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
        Maklumat Permohonan
      </button>
    </h5>
  </div>

  <div id="collapseTwo" class="collapse <?= ($show == 'permohonan') ? 'show' : ''; ?>" 
       aria-labelledby="headingTwo" data-parent="#accordion">
    <div class="card-body">
	<?php if($_SESSION['role_lain2'] == 'Pengesah' && $data['status'] != 'SELESAI') { ?>
      <form method="POST" action="proses/kemaskini_lainlain_permohonan.php">
	  <?php } ?>
        <input type="hidden" name="permohonan_id" value="<?= htmlspecialchars($data_permohonan['id'] ?? ''); ?>">
        <input type="hidden" name="stride_id" value="<?= $data['stride_id']; ?>">
		 <input type="hidden" name="tat_days" value="<?= $data['TAT']; ?>"> 

        <!-- Rujukan Bahagian & Rujukan Pelanggan -->
      <div class="row mt-3">
  <div class="col-md-6">
    <label for="bahagian">
      <i class="fas fa-sitemap text-primary mr-1"></i> Rujukan Bahagian <font color='red' size='3px'><b>*</b></font>
    </label>

    <?php
    $bahagianDisabled = !empty($data_permohonan['bahagian']) ? 'disabled' : '';
    ?>
    <select class="form-control"
            id="bahagian"
            name="bahagian"
            required
            onchange="loadUnits2(this.value)"
            <?= $bahagianDisabled; ?>>
      <option value="<?= htmlspecialchars($data_permohonan['bahagian'] ?? ''); ?>">
        <?= htmlspecialchars($data_permohonan['bahagian_permohonan'] ?? ''); ?>
      </option>
      <?php while ($row = $result_bahagian5->fetch_assoc()) { ?>
        <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['nama']); ?></option>
      <?php } ?>
    </select>

    <!-- ✅ Hidden field so value is still posted even if disabled -->
    <?php if (!empty($data_permohonan['bahagian'])) { ?>
      <input type="hidden" name="bahagian" value="<?= htmlspecialchars($data_permohonan['bahagian']); ?>">
    <?php } ?>
  </div>

  <div class="col-md-6">
    <label for="unit_id" class="form-label"> 
      <i class="fas fa-users text-primary mr-1"></i> Rujukan Unit <font color='red' size='3px'><b>*</b></font>
    </label>

    <?php
    $unitDisabled = !empty($data_permohonan['unit']) ? 'disabled' : '';
    ?>
    <select class="form-control"
            id="rujukan_unit"
            name="rujukan_unit"
            required
            <?= $unitDisabled; ?>>
      <option value="<?= htmlspecialchars($data_permohonan['unit'] ?? ''); ?>">
        <?= htmlspecialchars($data_permohonan['unit_permohonan'] ?? ''); ?>
      </option>
      <?php
      if (!empty($data['ownership'])) {
          $stmt_unit = $conn->prepare("SELECT id, nama FROM lookup_unit_pengguna WHERE id_bahagian = ?");
          $stmt_unit->bind_param("i", $data['ownership']);
          $stmt_unit->execute();
          $result_unit = $stmt_unit->get_result();
          while ($unit = $result_unit->fetch_assoc()) {
              $selected = ($unit['id'] == $data['ownership_unit']) ? 'selected' : '';
              echo "<option value=\"{$unit['id']}\" $selected>" . htmlspecialchars($unit['nama']) . "</option>";
          }
          $stmt_unit->close();
      }
      ?>
    </select>

    <!-- ✅ Hidden field so value is still posted even if disabled -->
    <?php if (!empty($data_permohonan['unit'])) { ?>
      <input type="hidden" name="rujukan_unit" value="<?= htmlspecialchars($data_permohonan['unit']); ?>">
    <?php } ?>
  </div>
</div>


  
      <div class="row mt-3">

          <div class="col-md-4">
            <label for="rujukan_pelanggan">
              <i class="fas fa-hashtag text-primary mr-1"></i> Rujukan Pelanggan <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control" id="rujukan_pelanggan" name="rujukan_pelanggan"
                   value="<?= htmlspecialchars($data_permohonan['rujukan_pelanggan'] ?? ''); ?>"
                   style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required>
          </div>
		  
		  <div class="col-md-4">
			  <div class="form-group">
				<label>Kategori Permohonan</label>
				<?php
				
				$katmohon = $data['status_bayaran'];
				if($katmohon == 'BAYAR') { $katmohon = 'Permohonan Berbayar'; }
				else if($katmohon == 'PERCUMA') { $katmohon = 'Permohonan Tidak Berbayar'; }
				else  { $katmohon = 'Sila semak dengan pentadbir'; }
				
				?>
				<input type="text" name="katmohon" id="nilai" step="0.01" min="0" class="form-control" value="<?= htmlspecialchars($katmohon ?? ''); ?>" disabled >
			  </div>
			</div>
			
		  
		  <div class="col-md-4">
			  <div class="form-group">
				<label>Nilai Permohonan (RM)</label>
				<input type="number" name="nilai" id="nilai" step="0.01" min="0" class="form-control" value="<?= htmlspecialchars($data_permohonan['nilai_permohonan'] ?? ''); ?>" placeholder="Contoh: 200.00">
			  </div>
			</div>
			
        </div>

        <!-- Tajuk Permohonan -->
        <div class="row mt-3">
          <div class="col-md-6">
            <label for="tajuk">
              <i class="fas fa-file-alt text-primary mr-1"></i> <?= $headingTwo2; ?> <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control" id="tajuk" name="tajuk"
                   style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();"
                   value="<?= htmlspecialchars($data_permohonan['info_tajuk'] ?? ''); ?>" required>
				   
          </div>
		  
		  <div class="col-md-6">
  <label for="rujukan_jilid"><strong>Rujukan Jilid Bagi KP/STRIDE/Kod Bahagian:</strong></label>

  <div style="display:flex; flex-direction:column; width:100%; max-width:350px;">
    <input type="text"
           class="form-control"
           name="rujukan_jilid"
           id="rujukan_jilid"
           value="<?= htmlspecialchars($data_permohonan['jilid'] ?? ''); ?>" required >
		   
    <small class="text-muted">Masukkan Kod Kursus & Sub Kursus selepas Kod Bahagian (contoh: KP/STRIDE/ABC 500-7/2).</small>
  </div>
</div>


        </div>

        <!-- Keterangan Alat / Bahan -->
        <div class="row mt-3">
          <div class="col-md-12">
            <label for="ujian">
              <i class="fas fa-tools text-primary mr-1"></i> <?= $headingTwo1; ?>
            </label>
            <textarea class="form-control" id="ujian" name="keperluan" rows="2"><?= htmlspecialchars($data_permohonan['info_alat_bahan'] ?? ''); ?></textarea>
          </div>
        </div>

        <!-- Lokasi Tapak & Tarikh -->
        <div class="row mt-3">
          <div class="col-md-5">
            <label for="sampel">
              <i class="fas fa-map-marker-alt text-primary mr-1"></i> Lokasi Tapak 
            </label>
            <textarea class="form-control" id="sampel" name="lokasi" rows="2"
                      style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" ><?= htmlspecialchars($data_permohonan['info_lokasi_tapak'] ?? ''); ?></textarea>
          </div>

          <div class="col-md-3">
            <label for="tarikh_permohonan">
              <i class="fas fa-calendar-alt text-primary mr-1"></i> Tarikh Surat Pengirim <font color='red' size='3px'><b>*</b></font>
            </label> 
            <input type="text" class="form-control datepicker" id="tarikh_permohonan" name="tarikh_permohonan"
                   autocomplete="off"
                   value="<?= !empty($data_permohonan['tarikh_surat_pengirim']) ? date('d-m-Y', strtotime($data_permohonan['tarikh_surat_pengirim'])) : '' ?>"
                   required>
          </div>

          <div class="col-md-3">
            <label for="tarikh_terima_surat">
              <i class="fas fa-calendar-check text-primary mr-1"></i> Tarikh Terima Surat <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control datepicker" id="tarikh_terima_surat" name="tarikh_terima_surat"
                   autocomplete="off"
                   value="<?= !empty($data_permohonan['tarikh_terima_surat']) ? date('d-m-Y', strtotime($data_permohonan['tarikh_terima_surat'])) : '' ?>"
                   required>
          </div>
        </div>
		<?php if($_SESSION['role_lain2'] == 'Pengesah' && $data['status'] != 'SELESAI') { ?>
        <!-- Submit Button -->
        <div class="text-left mt-3">
          <button type="submit" class="btn btn-success">
            <i class="fas fa-save text-white mr-1"></i> Simpan Kemaskini
          </button> 
        </div>
      </form>
	  <?php } ?>
    </div>
  </div>
</div>


<script>
function loadUnits2(bahagianId) {
  if (bahagianId !== '') {
    $.ajax({
      url: 'ajax/get_units4.php',
      type: 'POST',
      data: { bahagian: bahagianId },
      success: function (data) {
        $('#rujukan_unit').html(data);
      },
      error: function () {
        $('#rujukan_unit').html('<option value="">-- Ralat Memuat Unit --</option>');
      }
    });
  } else {
    $('#rujukan_unit').html('<option value="">-- Sila Pilih Unit --</option>');
  }
}
</script>
