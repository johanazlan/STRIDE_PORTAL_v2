<div class="card">
  <div class="card-header" id="headingTwelve">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button" data-toggle="collapse"
              data-target="#collapseTwelve" aria-expanded="false" aria-controls="collapseTwelve">
        Perincian Fabrikasi
      </button>
    </h5>
  </div>

  <div id="collapseTwelve" class="collapse <?= ($show == 'perincianfabrikasi') ? 'show' : ''; ?>" 
       aria-labelledby="headingTwelve" data-parent="#accordion">
    <div class="card-body">
		<?php if($data['status'] != 'SELESAI') { ?>
      <form action="proses/kemaskini_lainlain_fabrikasi.php" method="post">
	  <?php } ?>
        <input type="hidden" name="id" value="<?= $data_fabrikasi['id']; ?>">
        <input type="hidden" name="stride_id" value="<?= $data['stride_id']; ?>">

        <!-- Semakan Pegawai -->
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label>Semakan Pegawai</label> <font color='red' size='3px'><b>*</b></font>
              <select class="form-control" name="semakan_pegawai" id="semakan_pegawai" required>
                <option value=""></option>
                <option value="Projek P&P" <?= ($data_fabrikasi['semakan_pegawai'] == 'Projek P&P') ? 'selected' : ''; ?> >Projek P&P</option>
                <option value="Sokongan Teknologi" <?= ($data_fabrikasi['semakan_pegawai'] == 'Sokongan Teknologi') ? 'selected' : ''; ?>>Sokongan Teknologi</option>
                <option value="Pembangunan Infrastruktur" <?= ($data_fabrikasi['semakan_pegawai'] == 'Pembangunan Infrastruktur') ? 'selected' : ''; ?>>Pembangunan Infrastruktur</option>
                <option value="Lain-Lain" <?= ($data_fabrikasi['semakan_pegawai'] == 'Lain-Lain') ? 'selected' : ''; ?>>Lain-Lain</option>
              </select>
            </div>
          </div>

          <div class="col-md-4">
            <label>&nbsp;</label>
            <input type="text" name="semakan_jika_lain" id="input_lain" class="form-control"
       placeholder="Nyatakan Lain-Lain"
       value="<?= htmlspecialchars($data_fabrikasi['semakan_jika_lain'] ?? ''); ?>"
       style="<?= (isset($data_fabrikasi['semakan_pegawai']) && $data_fabrikasi['semakan_pegawai'] == 'Lain-Lain') ? '' : 'display:none;'; ?>">

          </div>

        </div>

        <!-- Semakan Keperluan -->
        <div class="form-group">
          <label>Semakan Keperluan</label>
          <div class="row">
            <?php
            $keperluan_selected = [];
            $keperluan_lain = ''; 
			
			
    // ✅ Add this missing SELECT query
    $query = "SELECT keperluan, keperluan_lain FROM pll_keperluan_fabrikasi WHERE fabrikasi_id = ?";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        die("Query prepare failed: " . $conn->error);
    }

    $stmt->bind_param("i", $data_fabrikasi['id']);
    $stmt->execute();
    $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {
                if ($row['keperluan'] == 'Others') {
                    $keperluan_lain = $row['keperluan_lain'];
					$keperluan_selected[] = $row['keperluan'];
                } else {
                    $keperluan_selected[] = $row['keperluan'];
                }
            }

			$showLain = in_array("Others", $keperluan_selected);
			
            $keperluanList = [
                "CAD", "Test Specimen", "Assembly", "Sign Making", "Forklift", "Test/Jigs/Fixture",
                "Engraving", "Tools/Die/Moulds", "Turning", "Milling", "Drilling",
                "Welding/Soldering", "Casting", "Overhead Crane", "Others"
            ];

            $perCol = ceil(count($keperluanList) / 3);
            for ($i = 0; $i < count($keperluanList); $i++) {
                if ($i % $perCol == 0) {
                    if ($i > 0) echo '</div>';
                    echo '<div class="col-md-4">';
                }

                $item = $keperluanList[$i];
                $checked = in_array($item, $keperluan_selected) ? 'checked' : '';

                echo '<div class="form-check">';
                echo '<input class="form-check-input keperluan-checkbox" type="checkbox" name="semakan_keperluan[]" value="' . $item . '" id="' . $item . '" ' . $checked . '>';
                echo '<label class="form-check-label" for="' . $item . '">' . $item . '</label>';
                echo '</div>';
            }
            echo '</div>'; // close last column
            ?>
          </div>

         <!-- <input type="text" name="keperluan_jika_lain" id="keperluan_lain" class="form-control mt-2"
                 placeholder="Nyatakan Lain-Lain" value="<?php echo $keperluan_lain; ?>" style="display:none;"> -->
				 
				 <input type="text"
       name="keperluan_jika_lain"
       id="keperluan_lain"
       class="form-control mt-2"
       placeholder="Nyatakan Lain-Lain"
       value="<?= htmlspecialchars($keperluan_lain); ?>"
       style="<?= $showLain ? 'display:block;' : 'display:none;'; ?>">
	   
        </div>

        <!-- Status & Pembatalan -->
        <div class="row mt-3">
          <div class="col-md-6">
            <label for="status"><i class="fas fa-tasks text-warning mr-1"></i> Status</label> <font color='red' size='3px'><b>*</b></font>
            <select name="status" id="status" class="form-control" required>
              <option value="<?= htmlspecialchars($data_fabrikasi['status'] ?? ''); ?>"><?= htmlspecialchars($data_fabrikasi['status'] ?? ''); ?></option>
              <option value="Dalam Proses">Dalam Proses</option>
              <option value="Permohonan Dibatalkan">Permohonan Dibatalkan</option>
              <option value="Selesai">Selesai</option>
            </select>
          </div>

          <div class="col-md-6" id="pembatalan-group" style="display: none;">
            <label for="keterangan_pembatalan">
              <i class="fas fa-ban text-danger mr-1"></i> Keterangan Pembatalan
            </label>
            <textarea class="form-control" id="keterangan_pembatalan" name="keterangan_pembatalan" rows="2"
                      style="text-transform: uppercase;"
                      oninput="this.value = this.value.toUpperCase();"><?= htmlspecialchars($data_fabrikasi['keterangan_pembatalan'] ?? ''); ?></textarea>
          </div>
        </div>

        <!-- Tarikh -->
        <div class="row mt-3">
          <?php
          function showTarikh($field) {
              global $data_fabrikasi;
              return !empty($data_fabrikasi[$field]) ? date('d-m-Y', strtotime($data_fabrikasi[$field])) : '';
          }
          ?>
          <div class="col-md-3">
            <label>Tarikh Jangkaan Mula</label> <font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control datepicker" name="jangkaan_mula" value="<?= showTarikh('jangkaan_mula'); ?>" required>
          </div>
          <div class="col-md-3">
            <label>Tarikh Jangkaan Siap</label> <font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control datepicker" name="jangkaan_siap" value="<?= showTarikh('jangkaan_siap'); ?>" required>
          </div>
          <div class="col-md-3">
            <label>Tarikh Mula</label>
            <input type="text" class="form-control datepicker" name="tarikh_mula" value="<?= showTarikh('tarikh_mula'); ?>">
          </div>
          <div class="col-md-3">
            <label>Tarikh Siap</label>
            <input type="text" class="form-control datepicker" name="tarikh_siap" value="<?= showTarikh('tarikh_siap'); ?>">
          </div>
        </div>

        <!-- Ulasan -->
        <div class="form-group mt-3">
          <label>Ulasan Jika Lewat Mula</label>
          <textarea class="form-control" name="ulasan_lewat" rows="2"><?= htmlspecialchars($data_fabrikasi['ulasan_lewat'] ?? ''); ?></textarea>
        </div>
		<?php if($data['status'] != 'SELESAI') { ?>
        <button type="submit" class="btn btn-primary">Kemaskini</button>
      </form>
		<?php } ?>
      <!-- JS -->
      <script>
      document.getElementById('semakan_pegawai').addEventListener('change', function () {
          document.getElementById('input_lain').style.display = this.value === 'Lain-Lain' ? 'block' : 'none';
      });

      document.querySelectorAll('.keperluan-checkbox').forEach(cb => {
          cb.addEventListener('change', function () {
              if (this.value === 'Others') {
                  document.getElementById('keperluan_lain').style.display = this.checked ? 'block' : 'none';
              }
          });
      });
      </script>

    </div>
  </div>
</div>
