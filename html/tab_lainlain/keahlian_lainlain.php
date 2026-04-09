<div class="card">
  <div class="card-header" id="headingSeven">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button"
              data-toggle="collapse"
              data-target="#collapseSeven"
              aria-expanded="false"
              aria-controls="collapseSeven">
        <?= $headingSeven1; ?>
      </button>
    </h5>
  </div>
  
  

  <div id="collapseSeven"
       class="collapse <?= ($show == 'keahlian') ? 'show' : ''; ?>"
       aria-labelledby="headingSeven"
       data-parent="#accordion">
    <div class="card-body">
	
	
    
      <!-- Form Tambah Ahli -->
	  <?php if($data['status'] != 'SELESAI') { ?>
      <form method="POST" action="proses/daftar_lainlain_keahlian.php">
	  
        <input type="hidden" name="stride_id" value="<?= htmlspecialchars($stride_id ?? '') ?>">
<input type="hidden" name="project" value="<?php echo $data['jenis_permohonan']; ?> (<?php echo $data['stride_id']; ?>)">
        <div class="row">

 <div class="col-md-3">
  <label>Bahagian</label> <font color='red' size='3px'><b>*</b></font>
  
  <select id="bahagian_keahlian" name="bahagian" class="form-control" required>
    <option value="">-- Pilih Bahagian --</option>
    <?php
    $query_bahagian = "SELECT id, nama FROM lookup_bahagian_pengguna ORDER BY nama ASC";
    $result_bahagian = $conn->query($query_bahagian);
    while ($row = $result_bahagian->fetch_assoc()) {
        echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['nama']) . '</option>';
    }
    ?>
  </select>
</div>

 <div class="col-md-3">
  <label>Unit</label> <font color='red' size='3px'><b>*</b></font>
  <select id="unit_keahlian" name="unit" class="form-control" required>
    <option value=""></option>
  </select>
</div>

 <div class="col-md-2">
  <label>Nama Pegawai</label> <font color='red' size='3px'><b>*</b></font>
  <select id="pegawai_keahlian" name="pegawai" class="form-control" required>
    <option value=""></option>
  </select>
  <input type="hidden"  id="nama_keahlian" name="nama_keahlian" class="form-control">
</div>

 <div class="col-md-2">
  <label>Jawatan</label> <font color='red' size='3px'><b>*</b></font> 

  <select id="jawatan_keahlian" name="jawatan" class="form-control" required>
    <option value=""></option>
	<option value="Ketua Tim">Ketua Tim</option>
	<option value="Ahli Biasa">Ahli Biasa</option>
  </select>
  
</div>

 <div class="col-md-2">
  <label>Emel</label> <font color='red' size='3px'><b>*</b></font>
  <input type="email" id="emel_keahlian" name="emel" required class="form-control">
</div>

        </div>
		
        <div class="row mt-3">
          <div class="col-md-12 text-rigth">
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-user-plus  text-white  mr-1"></i> Tambah Ahli
            </button>
          </div>
        </div>
		    </form>
	  
	  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function () {
  $('#bahagian_keahlian').on('change', function () {
    let bahagian_id = $(this).val();
    $('#unit_keahlian').html('<option value="">-- Sila Pilih --</option>');
    $('#pegawai_keahlian').html('<option value="">-- Pilih Pegawai --</option>');
    $('#jawatan_keahlian').val('');
    $('#emel_keahlian').val('');

    if (bahagian_id !== '') {
      $.post('ajax/get_units.php', { bahagian_id }, function (data) {
        $('#unit_keahlian').html(data);
      });
    }
  });

  $('#unit_keahlian').on('change', function () {
    let bahagian_id = $('#bahagian_keahlian').val();
    let unit_id = $(this).val();

    $('#pegawai_keahlian').html('<option value="">-- Pilih Pegawai --</option>');
    $('#jawatan_keahlian').val('');
    $('#emel_keahlian').val('');

    if (bahagian_id && unit_id) {
      $.post('ajax/get_users_by_bahagian_unit.php', { bahagian_id, unit_id }, function (data) {
        $('#pegawai_keahlian').html(data);
      });
    }
  });

  $('#pegawai_keahlian').on('change', function () {
    const selected = $(this).find(':selected');
    $('#jawatan_keahlian').val(selected.data('jawatan') || '');
    $('#emel_keahlian').val(selected.data('emel') || '');
	 $('#nama_keahlian').val(selected.data('name') || '');
  });
});

</script>



	  <?php } ?>

      <!-- Senarai Ahli -->
      <?php
      $stride_id_safe = $conn->real_escape_string($stride_id);
      $result_ahli = $conn->query("SELECT pll_ahli.*, lbp.nama, users.name, lup.nama as 'Unit'
                                  FROM users, pll_ahli
                                  JOIN lookup_bahagian_pengguna lbp ON pll_ahli.ahli_bahagian = lbp.id
								  JOIN lookup_unit_pengguna lup ON pll_ahli.ahli_unit = lup.id
                                  WHERE pll_ahli.ahli_nama = users.id
								  AND pll_ahli.stride_id = '$stride_id_safe' AND pll_ahli.status != 'Inactive'");
      ?>

      <h5 class="mt-4">Senarai Ahli Berdaftar</h5>
      <div class="table-responsive">
        <table class="table table-bordered table-striped">
          <thead class="thead-light">
            <tr>
              <th>Nama</th>
              <th>Bahagian</th>
			  <th>Unit</th>
              <th>Jawatan</th>
              <th>Emel</th>
			  <th>Status</th>
              <th>Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result_ahli->fetch_assoc()) {
              $encryptedAhliId = $encryptor->encrypt($row['id']);
			  $encryptedUserId = $encryptor->encrypt($row['ahli_nama']);
			   $encryptedStrideId = $encryptor->encrypt($stride_id_safe);
            ?>
              <tr>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['nama']) ?></td>
				 <td><?= htmlspecialchars($row['Unit']) ?></td>
                <td><?= htmlspecialchars($row['ahli_peranan']) ?></td>
                <td><?= htmlspecialchars($row['ahli_emel']) ?></td>
				 <td><?= htmlspecialchars($row['status']) ?></td>
               <td class="text-center">
  <div style="display: flex; justify-content: center; align-items: center; gap: 8px;">
    <form method="POST" action="proses/kemaskini_lainlain_keahlian.php" style="margin:0; padding:0;">
		
        <input type="hidden"  name="userid" value="<?= $encryptedAhliId ?>">
	  	 <input type="hidden"  name="stride_id" value="<?= $encryptedStrideId ?>">
		 <input type="hidden"  name="name" value="<?= htmlspecialchars($row['nama']) ?>">
		 <input type="hidden"  name="email" value="<?= htmlspecialchars($row['ahli_emel']) ?>">
		  <input type="hidden" name="project" value="<?php echo $data['jenis_permohonan']; ?> (<?php echo $data['stride_id']; ?>)">
	 
      <button type="submit" class="btn btn-sm btn-danger" title="Batal Ahli">
        <i class="fas fa-times text-white"></i> Batal
      </button>
    </form>
	<?php if($row['status'] == 'Pending') { ?>
    <form method="POST" action="proses/proses_aktifkan_ahli.php" style="margin:0; padding:0;">
      <input type="hidden" name="userid" value="<?= $encryptedUserId ?>">
	  <input type="hidden" name="id" value="<?= $encryptedStrideId ?>">
      <button type="submit" class="btn btn-sm btn-success" title="Lulus Ahli">
        <i class="fas fa-check text-white"></i> Lulus
      </button>
    </form>
	<?php } ?>
  </div>
</td>

              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>
