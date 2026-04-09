<div class="card">
  <div class="card-header" id="headingFour">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button"
              data-toggle="collapse"
              data-target="#collapseFour"
              aria-expanded="false"
              aria-controls="collapseFour">
        Perincian Perundingan / Teknikal
      </button>
    </h5>
  </div>

  <div id="collapseFour"
       class="collapse <?= ($show == 'perincian') ? 'show' : ''; ?>"
       aria-labelledby="headingFour"
       data-parent="#accordion">

    <div class="card-body">
	<?php if($data['status'] != 'SELESAI') { ?>
      <form action="proses/kemaskini_lainlain_perincian_teknikal.php" method="POST">
	  <?php } ?>
        <input type="hidden" name="id" value="<?= $data_perincian['id']; ?>">
        <input type="hidden" name="stride_id" value="<?= $stride_id; ?>">

        <!-- Date Fields + Laporan -->
        <div class="row mt-3">
          <div class="col-md-4">
            <label for="tarikh_mula_kerja" class="form-label">
              <i class="fas fa-play-circle text-primary mr-1"></i> Tarikh Mula Kerja <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control datepicker" id="tarikh_mula_kerja" name="tarikh_mula_kerja"
                   autocomplete="off"
                   value="<?= !empty($data_perincian['tarikh_mula_kerja']) ? date('d-m-Y', strtotime($data_perincian['tarikh_mula_kerja'])) : '' ?>"
                   required>
          </div>

          <div class="col-md-4">
            <label for="tarikh_siap_kerja" class="form-label">
              <i class="fas fa-check-circle text-success mr-1"></i> Tarikh Siap Kerja & Laporan <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control datepicker" id="tarikh_siap_kerja" name="tarikh_siap_kerja"
                   autocomplete="off"
                   value="<?= !empty($data_perincian['tarikh_siap_kerja']) ? date('d-m-Y', strtotime($data_perincian['tarikh_siap_kerja'])) : '' ?>"
                   required>
          </div>

          <div class="col-md-4">
            <label for="nombor_laporan" class="form-label">
              <i class="fas fa-file-alt text-info mr-1"></i> Nombor Laporan <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control" id="nombor_laporan" name="nombor_laporan"
                   style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();"
                   value="<?= htmlspecialchars($data_perincian['nombor_laporan'] ?? ''); ?>" required>
          </div>
        </div>

        <!-- Maklumat Perundingan -->
        <div class="row mt-3">
          <div class="col-md-12">
            <label for="address" class="form-label">
              <i class="fas fa-info-circle text-primary mr-1"></i> Maklumat Perundingan / Teknikal / Bukti / Pengujian
            </label>
            <textarea class="form-control" id="address" name="maklumat" rows="4"><?= htmlspecialchars($data_perincian['maklumat'] ?? ''); ?></textarea>
          </div>
        </div>

        <!-- Status + Pembatalan -->
        <div class="row mt-3">
          <div class="col-md-6">
            <label for="status" class="form-label">
              <i class="fas fa-tasks text-warning mr-1"></i> Status <font color='red' size='3px'><b>*</b></font>
            </label>
            <select name="status" id="status" class="form-control" required onchange="togglePembatalan(this.value)">
              <option value="<?= htmlspecialchars($data_perincian['status'] ?? ''); ?>">
                <?= htmlspecialchars($data_perincian['status'] ?? ''); ?>
              </option>
              <option value="Dalam Proses">Dalam Proses</option>
              <option value="Permohonan Dibatalkan">Permohonan Dibatalkan</option>
              <option value="Selesai">Selesai</option>
            </select>
          </div>

          <div class="col-md-6" id="pembatalan-group" style="display: <?= ($data_perincian['status'] == 'Permohonan Dibatalkan') ? 'block' : 'none'; ?>;">
            <label for="keterangan_pembatalan" class="form-label">
              <i class="fas fa-ban text-danger mr-1"></i> Keterangan Pembatalan 
            </label>
            <textarea class="form-control" id="keterangan_pembatalan" name="keterangan_pembatalan" rows="2"
                      style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();"><?= htmlspecialchars($data_perincian['keterangan_pembatalan'] ?? ''); ?></textarea>
          </div>
        </div>
		
        <!-- Submit Button -->
		 <?php if($data['status'] != 'SELESAI') { ?>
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

<!-- Optional JS to toggle pembatalan field -->
<script>
function togglePembatalan(value) {
  const group = document.getElementById('pembatalan-group');
  if (value === 'Permohonan Dibatalkan') {
    group.style.display = 'block';
  } else {
    group.style.display = 'none';
  }
}
</script>
