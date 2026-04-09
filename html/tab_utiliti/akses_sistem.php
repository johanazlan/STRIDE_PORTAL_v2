<div class="card">
  <div class="card-header" id="headingSistem">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapseSistem" aria-expanded="true" aria-controls="collapseSistem">
        Pengurusan Akses URL Sistem Luar
      </button>
    </h5>
  </div>
  <div id="collapseSistem" class="collapse <?= ($show == 'sistem') ? 'show' : ''; ?>" aria-labelledby="headingSistem" data-parent="#accordion">
    <div class="card-body">

      <!-- Button to trigger Add Modal 
      <button class="btn btn-success mb-3" data-toggle="modal" data-target="#modalTambahUjian">
        <i class="fa fa-plus-circle me-1 text-white"></i> Tambah Jenis Ujian
      </button>-->

      <!-- Table -->
      <table id="SistemTable" class="table table-bordered table-striped"> 
        <thead>
          <tr>
            <th style="width:5%">#</th>
            <th style="width:40%">Nama Sistem</th>
            <th style="width:35%">URL</th>
            
            <th style="width:29%">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $result = $conn->query("SELECT * FROM akses_sistem ORDER BY id ASC");
          $no = 1;
          while ($row = $result->fetch_assoc()):
          ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($row['nama']) ?></td>
            <td><?= $row['url'] ?></td>
           
            <td>
              <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalEditURL<?= $row['id'] ?>">
                <i class="fa fa-pen text-white"></i> Edit
              </button>
              <!-- <a href="proses/utiliti_delete_ujian.php?id=<?= $row['id'] ?>" onclick="return confirm('Padam jenis ujian ini?')" class="btn btn-danger btn-sm">
                <i class="fa fa-trash text-white"></i> Hapus
              </a>-->
            </td>
          </tr>

          <!-- Edit Modal for each row -->
          <div class="modal fade" id="modalEditURL<?= $row['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
              <form method="POST" action="proses/utiliti_edit_url.php">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">Kemaskini Akses Sistem</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                  </div>
                  <div class="modal-body">
                    <div class="mb-3">
                      <label>Nama Sistem</label>
                      <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" required  >
                    </div>
                    <div class="mb-3">
                      <label>URL Sistem</label>
                      <input type="text" name="url" class="form-control" value="<?= $row['url'] ?>" required>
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
