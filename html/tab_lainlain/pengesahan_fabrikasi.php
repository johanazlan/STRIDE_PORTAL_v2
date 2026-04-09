<div class="card">
  <div class="card-header" id="headingThirteen">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button"
              data-toggle="collapse"
              data-target="#collapseThirteen"
              aria-expanded="false"
              aria-controls="collapseThirteen">
        Pengesahan Pegawai
      </button>
    </h5>
  </div>

  <div id="collapseThirteen"
       class="collapse <?= ($show == 'sahfabrikasi') ? 'show' : ''; ?>"
       aria-labelledby="headingThirteen"
       data-parent="#accordion">
       
    <div class="card-body">
	<?php if($data['status'] != 'SELESAI') { ?>
      <form action="proses/kemaskini_lainlain_sah_pegawai.php" method="post" id="form_sah_pegawai">
	  <?php } ?>
        <input type="hidden" name="stride_id" value="<?= htmlspecialchars($data['stride_id']) ?>">

        <div class="row mt-3">
          <div class="col-md-6">
            <div class="form-group">
              <label>Nama Pegawai</label>
              <input type="text" name="nama_pegawai" class="form-control"
                     value="<?= htmlspecialchars($_SESSION['user_name']) ?>" readonly>
            </div>
          </div>

          <div class="col-md-6">
            <div class="form-group">
              <label>Tarikh Pengesahan</label>
              <input type="text" name="tarikh_pengesahan" class="form-control" 
                     value="<?= date('d-m-Y') ?>" readonly>
            </div>
          </div>
        </div>
		<?php if($data['status'] != 'SELESAI') { ?>
        <button type="submit" class="btn btn-success">Hantar Pengesahan</button>
      </form>
	  <?php } ?>
    </div>
  </div>
</div>
