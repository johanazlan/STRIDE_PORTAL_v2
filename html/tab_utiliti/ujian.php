<div class="card">
  <div class="card-header" id="headingUjian">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapseUjian" aria-expanded="true" aria-controls="collapseUjian">
        Pengurusan Jenis Ujian
      </button>
    </h5>
  </div>
  <div id="collapseUjian" class="collapse <?= ($show == 'ujian') ? 'show' : ''; ?>" aria-labelledby="headingUjian" data-parent="#accordion">
    <div class="card-body">

      <!-- Button to trigger Add Modal 
      <button class="btn btn-success mb-3" data-toggle="modal" data-target="#modalTambahUjian">
        <i class="fa fa-plus-circle me-1 text-white"></i> Tambah Jenis Ujian
      </button>-->

      <!-- Table -->
      <table id="ujianTable" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th style="width:5%">#</th>
            <th style="width:50%">Nama Ujian</th>
            <th style="width:15%">Turn Around Time (Hari)</th>
            <th style="width:10%">Status</th>
            <th style="width:29%">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $result = $conn->query("SELECT * FROM lookup_jenis_ujian WHERE status = '1' ORDER BY id ASC");
          $no = 1;
          while ($row = $result->fetch_assoc()):
          ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($row['nama']) ?></td>
            <td><?= intval($row['turn_around_time']) ?></td>
            <td><span class="badge bg-warning">Aktif</span></td>
            <td>
              <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalEditUjian<?= $row['id'] ?>">
                <i class="fa fa-pen text-white"></i> Edit
              </button>
              <!-- <a href="proses/utiliti_delete_ujian.php?id=<?= $row['id'] ?>" onclick="return confirm('Padam jenis ujian ini?')" class="btn btn-danger btn-sm">
                <i class="fa fa-trash text-white"></i> Hapus
              </a>-->
            </td>
          </tr>

          <!-- Edit Modal for each row -->
          <div class="modal fade" id="modalEditUjian<?= $row['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
              <form method="POST" action="proses/utiliti_edit_ujian.php">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">Kemaskini Jenis Ujian</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                  </div>
                  <div class="modal-body">
                    <div class="mb-3">
                      <label>Nama Ujian</label>
                      <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" required readonly >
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
      <div class="modal fade" id="modalTambahUjian" tabindex="-1">
        <div class="modal-dialog">
          <form method="POST" action="proses/utiliti_tambah_ujian.php">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Tambah Jenis Ujian Baharu</h5>
                <button type="button" class="btn-close" data-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <div class="mb-3">
                  <label>Nama Ujian</label>
                  <input type="text" name="nama" class="form-control" required>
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
          $('#ujianTable').DataTable({
            autoWidth: false,
            columnDefs: [
              { width: '5%', targets: 0 },
              { width: '60%', targets: 1 },
              { width: '15%', targets: 2 },
              { width: '10%', targets: 3 },
              { width: '10%', targets: 4 }
            ]
          });
        });
      </script>
    </div>
  </div>
</div>
