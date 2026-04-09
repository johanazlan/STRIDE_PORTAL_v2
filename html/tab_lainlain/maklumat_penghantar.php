<div class="card">
  <div class="card-header" id="headingNine">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button" data-toggle="collapse"
              data-target="#collapseNine" aria-expanded="false" aria-controls="collapseNine">
        Maklumat Penghantar
      </button>
    </h5>
  </div>

  <div id="collapseNine" class="collapse <?= ($show == 'hantar') ? 'show' : ''; ?>" 
       aria-labelledby="headingNine" data-parent="#accordion">
    <div class="card-body">
	<?php if($data['status'] != 'SELESAI') { ?>
      <form method="POST" action="proses/kemaskini_lainlain_penghantar.php">
	  <?php } ?>
        <input type="hidden" name="id" value="<?= htmlspecialchars($data_hantar['id'] ?? '') ?>">
        <input type="hidden" name="stride_id" value="<?= htmlspecialchars($data_hantar['stride_id'] ?? '') ?>">

        <div class="row mt-3">
          <div class="col-md-6">
            <label for="nama_penghantar" class="form-label">
              <i class="fas fa-user text-primary mr-1"></i> Nama Penghantar <font color='red' size='3px'><b>*</b></font>
            </label>
            <input type="text" class="form-control" id="nama_penghantar" name="nama_penghantar"
                   value="<?= htmlspecialchars($data_hantar['nama_penghantar'] ?? '') ?>"
                   style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required>
          </div>

          <div class="col-md-3">
            <label for="nric_penghantar" class="form-label">
              <i class="fas fa-id-card text-secondary mr-1"></i> NRIC Penghantar
            </label>
            <input type="text" class="form-control" id="nric_penghantar" name="nric_penghantar"
                   value="<?= htmlspecialchars($data_hantar['nric_penghantar'] ?? '') ?>">
          </div>

          <div class="col-md-3">
            <label for="jawatan_penghantar" class="form-label">
              <i class="fas fa-briefcase text-info mr-1"></i> Jawatan Penghantar
            </label>
            <input type="text" class="form-control" id="jawatan_penghantar" name="jawatan_penghantar"
                   value="<?= htmlspecialchars($data_hantar['jawatan_penghantar'] ?? '') ?>"
                   style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();">
          </div>
        </div>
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