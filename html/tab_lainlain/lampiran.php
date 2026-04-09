<div class="card">
  <div class="card-header" id="headingFive">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button" data-toggle="collapse"
              data-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
        Senarai Lampiran
      </button>
    </h5>
  </div>

  <div id="collapseFive" class="collapse <?= ($show == 'lampiran') ? 'show' : ''; ?>"
       aria-labelledby="headingFive" data-parent="#accordion">
    <div class="card-body">

      <!-- Upload Form -->
	  <?php if($data['status'] != 'SELESAI') { ?>
      <form action="proses/daftar_lainlain_lampiran.php" method="POST" enctype="multipart/form-data">
	  
        <div class="form-row align-items-end">

          <!-- File Input -->
          <div class="form-group col-md-3">
            <label for="file">Pilih Fail</label> <font color='red' size='3px'><b>*</b></font>
            <input type="file" name="file" id="file" class="form-control" required 
                   accept=".pdf,.docx,.xlsx,.pptx,.png,.jpg,.jpeg,.txt">
          </div>

          <!-- Keterangan Dropdown -->
          <div class="form-group col-md-3">
            <label for="keterangan">Keterangan Fail</label> <font color='red' size='3px'><b>*</b></font>
            <select name="keterangan" id="keterangan" class="form-control" onchange="toggleOtherInput(this)" required>
              <option value=""></option>
              <?php if (in_array($data['application_id'], ['1','2','3','4'])): ?>
                <option value="Surat perlantikan Ketua Tim Permohonan Pencalonan">Surat perlantikan Ketua Tim Permohonan Pencalonan</option>
                <option value="Surat panggilan mesyuarat">Surat panggilan mesyuarat</option>
                <option value="Surat perlantikan ahli teknikal">Surat perlantikan ahli teknikal</option>
                <option value="Surat Permohonan">Surat Permohonan</option>
                <option value="Laporan Penilaian / Ujian">Laporan Penilaian / Ujian</option>
				
				<?php elseif (in_array($data['application_id'], ['7'])): ?>
                <option value="Indemnity Form">Indemnity Form</option>
              
              <?php else: ?>
                <option value="Surat perlantikan Ketua Tim Penyiasatan">Surat perlantikan Ketua Tim Penyiasatan</option>
                <option value="Laporan Penyiasatan">Laporan Penyiasatan</option>
                <option value="Dokumen Sokongan">Dokumen Sokongan</option>
                <option value="Gambar Siasatan">Gambar Siasatan</option>
                <option value="Laporan Lawatan Tapak">Laporan Lawatan Tapak</option>
                <option value="Laporan Pengujian Makmal">Laporan Pengujian Makmal</option>
              <?php endif; ?>
              <option value="Lain-Lain">Lain-Lain</option>
            </select>
          </div>

          <!-- Lain-Lain Input -->
          <div class="form-group col-md-4" id="lain_lain_input" style="display: none;">
            <label for="lain_lain_keterangan">Sila Nyatakan</label>
            <input type="text" name="lain_lain_keterangan" id="lain_lain_keterangan" class="form-control"
                   style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();">
          </div>

          <!-- Hidden stride_id -->
          <input type="hidden" name="stride_id" value="<?= htmlspecialchars($stride_id); ?>">

          <!-- Submit -->
          <div class="form-group col-md-2">
            <button type="submit" class="btn btn-success btn-block">Muat Naik</button>
          </div>

        </div>
      </form>
		<?php } ?>
      <script>
        function toggleOtherInput(select) {
          document.getElementById('lain_lain_input').style.display = (select.value === 'Lain-Lain') ? 'block' : 'none';
        }
      </script>

      <!-- Senarai Lampiran Table -->
      <div class="table-responsive mt-4">
        <table class="table table-bordered table-striped">
          <thead class="thead-light">
            <tr>
              <th style="width:5%">No</th>
              <th style="width:25%">Nama Fail Asal</th>
              <th style="width:25%">Keterangan</th>
              <th style="width:20%">Dimuat Naik Oleh</th>
              <th style="width:15%">Tarikh Muat Naik</th>
              <th style="width:10%">Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <?php
			
			$query = "SELECT plll.*, users.name FROM pll_lampiran plll, users WHERE plll.dimuat_naik_oleh = users.id AND plll.stride_id = '$stride_id_safe' AND plll.status = 'Active' ORDER BY plll.tarikh_muat_naik DESC";
			$result = $conn->query($query);

 
            $no = 1;
            while ($row = $result->fetch_assoc()):
              $file_name = htmlspecialchars($row['original_file_name']);
              $open_file_name = htmlspecialchars($row['new_file_name']);
              $keterangan = htmlspecialchars($row['keterangan']);
              $dimuat_naik_oleh = htmlspecialchars($row['name']);
              $tarikh = date('d-m-Y H:i', strtotime($row['tarikh_muat_naik']));
              $lampiran_id = $encryptor->encrypt($row['id']);
            ?>
              <tr>
                <td><?= $no++; ?></td>
                <td>
                  <a href="muat_turun.php?file=<?= urlencode($open_file_name); ?>" target="_blank">
                    <i class="fas fa-download text-info mr-1"></i> <?= $file_name; ?>
                  </a>
                </td>
                <td><?= $keterangan; ?></td>
                <td><?= $dimuat_naik_oleh; ?></td>
                <td><?= $tarikh; ?></td>
                <td>
                  <form method="POST" action="proses/kemaskini_lainlain_lampiran.php" onsubmit="return confirmDelete(this);">
                    <input type="hidden" name="stride_id" value="<?= htmlspecialchars($stride_id); ?>">
                    <input type="hidden" name="lampiran_id" value="<?= $lampiran_id; ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Padam</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>

      <!-- SweetAlert Confirmation -->
      <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
      <script>
        function confirmDelete(form) {
          event.preventDefault();
          Swal.fire({
            title: 'Anda pasti?',
            text: "Fail ini akan dinyahaktif!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, padam!'
          }).then((result) => {
            if (result.isConfirmed) {
              form.submit();
            }
          });
          return false;
        }
      </script>

    </div>
  </div>
</div>
