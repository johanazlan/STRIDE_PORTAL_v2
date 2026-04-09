<div class="card">
  <div class="card-header" id="headingPerkhidmatan">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapsePerkhidmatan" aria-expanded="true" aria-controls="collapsePerkhidmatan">
        Pengurusan Jenis Perkhidmatan Lain
      </button>
    </h5>
  </div>
  <div id="collapsePerkhidmatan" class="collapse <?= ($show == 'perkhidmatan') ? 'show' : ''; ?>" aria-labelledby="headingPerkhidmatan" data-parent="#accordion">
    <div class="card-body">

      <!-- Button to trigger Add Modal 
      <button class="btn btn-success mb-3" data-toggle="modal" data-target="#modalTambahPerkhidmatan">
        <i class="fa fa-plus-circle me-1 text-white"></i> Tambah Jenis Perkhidmatan
      </button>
-->
      <!-- Table -->
      <table id="perkhidmatanTable" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th style="width:5%">#</th>
            <th style="width:40%">Nama Perkhidmatan</th>
			 <th style="width:10%">Kod Perkhidmatan</th>
            <th style="width:15%">Turn Around Time (Hari)</th>
            <th style="width:10%">Status</th>
            <th style="width:20%">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $result = $conn->query("SELECT * FROM lookup_jenis_perkhidmatan_lain  ORDER BY id ASC");
          $no = 1;
          while ($row = $result->fetch_assoc()):
          ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($row['nama']) ?></td>
			 <td><?= htmlspecialchars($row['kod']) ?></td>
            <td><?= intval($row['turn_around_time']) ?></td>
            <td><span class="badge bg-warning">
			<?php if($row['status'] == '1') { echo "<font color=green>REKOD AKTIF</font>"; }
					else  { echo "<font color=red>TIDAK AKTIF</font>"; }
			?></span></td>
            <td>
              <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalEditPerkhidmatan<?= $row['id'] ?>">
                <i class="fas fa-pencil-alt text-white"></i> Edit
              </button>
              <!--<a href="proses/utiliti_delete_perkhidmatan.php?id=<?= $row['id'] ?>" onclick="return confirm('Padam perkhidmatan ini?')" class="btn btn-danger btn-sm">
                <i class="fas fa-trash text-white"></i> Hapus
              </a>-->   
            </td>
          </tr>

          <!-- Edit Modal for each row -->
          <div class="modal fade" id="modalEditPerkhidmatan<?= $row['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
              <form method="POST" action="proses/utiliti_edit_perkhidmatan.php">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">Kemaskini Jenis Perkhidmatan</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                  </div>
                  <div class="modal-body">
                    <div class="mb-3">
                      <label>Nama Perkhidmatan</label>
                      <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" required>
                    </div>
					<div class="mb-3">
                      <label>Kod Perkhidmatan</label>
                      <input type="text" name="kod" class="form-control" value="<?= htmlspecialchars($row['kod']) ?>" maxlength="4" required>
                    </div>
                    <div class="mb-3">
                      <label>Turn Around Time (Hari)</label>
                      <input type="number" min="0" name="turn_around_time" class="form-control" value="<?= intval($row['turn_around_time']) ?>" required>
                    </div>
                  </div>
                  <div class="modal-footer">
				
	<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
          <?php endwhile; ?>
        </tbody>
      </table>

      <!-- Add Modal -->
      <div class="modal fade" id="modalTambahPerkhidmatan" tabindex="-1">
        <div class="modal-dialog">
          <form method="POST" action="proses/utiliti_tambah_perkhidmatan.php">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Tambah Jenis Perkhidmatan Baharu</h5>
                <button type="button" class="btn-close" data-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <div class="mb-3">
                  <label>Nama Perkhidmatan</label>
                  <input type="text" name="nama" class="form-control" required>
                </div>
				<div class="mb-3">
                  <label>Kod Perkhidmatan</label>
                  <input type="text" name="kod" class="form-control" maxlength="4" required>
                </div>
                <div class="mb-3">
                  <label>Turn Around Time (Hari)</label>
                  <input type="number" min="0" name="turn_around_time" class="form-control" required>
                </div>
              </div>
              <div class="modal-footer">
			 
	<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <button type="submit" class="btn btn-success">Simpan</button>
              </div>
            </div>
          </form>
        </div>
      </div> 

      <script>
        $(document).ready(function () {
          $('#perkhidmatanTable').DataTable();
        });
      </script>
    </div>
  </div>
</div>
