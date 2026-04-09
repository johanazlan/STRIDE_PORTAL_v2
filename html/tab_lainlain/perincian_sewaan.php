<div class="card">
  <div class="card-header" id="headingSix">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button"
              data-toggle="collapse"
              data-target="#collapseSix"
              aria-expanded="false"
              aria-controls="collapseSix">
        Perincian Sewaan
      </button>
    </h5>
  </div>

  <div id="collapseSix"
       class="collapse <?= ($show == 'sewa') ? 'show' : ''; ?>"
       aria-labelledby="headingSix"
       data-parent="#accordion">

    <div class="card-body">
	<?php if($data['status'] != 'SELESAI') { ?>
      <form method="POST" action="proses/kemaskini_lainlain_sewaan.php">
	  <?php } ?>
        <input type="hidden" name="id" value="<?= $data_sewa['id']; ?>">
        <input type="hidden" name="stride_id" value="<?= $stride_id; ?>">

        <!-- Fasiliti Selection -->
        <div class="row mt-3">
          <div class="col-md-6">
            <label for="fasiliti_item" class="form-label">
              <i class="fas fa-warehouse text-info mr-1"></i> Jenis Fasiliti <font color='red' size='3px'><b>*</b></font>
            </label>
            <select name="fasiliti_item" id="fasiliti_item" class="form-control" required onchange="toggleLainLainInput(this.value)">
              <option value="<?= htmlspecialchars($data_sewa['fasiliti_item'] ?? ''); ?>">
                <?= htmlspecialchars($data_sewa['fasiliti_item'] ?? '-- Sila Pilih --'); ?>
              </option>
              <option value="Dewan Serbaguna">Dewan Serbaguna</option>
              <option value="Makmal Pengujian">Makmal Pengujian</option>
              <option value="Peralatan Teknikal">Peralatan Teknikal</option>
              <option value="Kenderaan Operasi">Kenderaan Operasi</option>
              <option value="Lain-Lain">Lain-Lain</option>
            </select>
          </div>
        </div>

        <!-- Lain-Lain Jenis Fasiliti -->
        <div class="row mt-3" id="lainLainRow" style="display: <?= ($data_sewa['fasiliti_item'] == 'Lain-Lain') ? 'block' : 'none'; ?>;">
          <div class="col-md-6">
            <label for="lain_lain_fasiliti" class="form-label">
              <i class="fas fa-edit text-muted mr-1"></i> Nyatakan Jenis Fasiliti (Lain-Lain) 
            </label>
            <input type="text" class="form-control" id="lain_lain_fasiliti" name="lain_lain_fasiliti"
                   placeholder="Contoh: Makmal Robotik"
                   style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();"
                   value="<?= htmlspecialchars($data_sewa['lain_lain_fasiliti'] ?? '') ?>">
          </div>
        </div>

        <!-- Tarikh Mula dan Tamat -->
        <div class="row mt-3">
          <div class="col-md-3">
            <label for="tarikh_mula_sewaan" class="form-label">
              <i class="fas fa-calendar-alt text-primary mr-1"></i> Tarikh Mula <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control datepicker" name="tarikh_mula_sewaan" id="tarikh_mula_sewaan"
                   autocomplete="off"
                   value="<?= !empty($data_sewa['tarikh_mula_sewaan']) ? date('d-m-Y', strtotime($data_sewa['tarikh_mula_sewaan'])) : '' ?>"
                   required>
          </div>

          <div class="col-md-3">
            <label for="tarikh_tamat_sewaan" class="form-label">
              <i class="fas fa-calendar-check text-success mr-1"></i> Tarikh Tamat <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control datepicker" name="tarikh_tamat_sewaan" id="tarikh_tamat_sewaan"
                   autocomplete="off"
                   value="<?= !empty($data_sewa['tarikh_tamat_sewaan']) ? date('d-m-Y', strtotime($data_sewa['tarikh_tamat_sewaan'])) : '' ?>"
                   required>
          </div>
        </div>

        <!-- Submit Button -->
		<?php if($data['status'] != 'SELESAI') { ?>
        <div class="text-left mt-4">
          <button type="submit" class="btn btn-success">
            <i class="fas fa-save text-white mr-1"></i> Simpan Kemaskini
          </button>
        </div>
      </form>
	  <?php } ?>
    </div>
  </div>
</div>

<!-- JavaScript to toggle Lain-Lain -->
<script>
function toggleLainLainInput(value) {
  const row = document.getElementById('lainLainRow');
  if (value === 'Lain-Lain') {
    row.style.display = 'block';
  } else {
    row.style.display = 'none';
  }
}
</script>
