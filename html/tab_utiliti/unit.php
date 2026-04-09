<div class="card">
  <div class="card-header" id="headingUnit">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapseUnit" aria-expanded="true" aria-controls="collapseUnit">
        Pengurusan Unit
      </button>
    </h5>
  </div>
  <div id="collapseUnit" class="collapse <?= ($show == 'unit') ? 'show' : ''; ?>" aria-labelledby="headingUnit" data-parent="#accordion">
    <div class="card-body">

      <!-- Button to trigger Add Modal 
      <button class="btn btn-success mb-3" data-toggle="modal" data-target="#modalTambahUnit">
       <i class="fa fa-plus-circle me-1 text-white"></i> Tambah Unit
      </button>-->

      <!-- Table -->
      <table id="unitTable" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th style="width:5%">#</th>
            <th style="width:20%">Bahagian</th>
            <th style="width:20%">Nama Unit</th>
			<th style="width:20%">Nama Ketua Unit</th>
			 <th style="width:15%">Emel</th>
            <th style="width:10%">Status</th>
            <th style="width:10%">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $sql = "SELECT u.*, b.nama AS nama_bahagian 
                  FROM lookup_unit_pengguna u 
                  LEFT JOIN lookup_bahagian_pengguna b ON u.id_bahagian = b.id
                  WHERE u.status = '1'
                  ORDER BY u.id ASC";
          $result = $conn->query($sql);
          $no = 1;
          while ($row = $result->fetch_assoc()):
          ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($row['nama_bahagian']) ?></td>
            <td><?= htmlspecialchars($row['nama']) ?></td>
			 <td><?= htmlspecialchars($row['ketua_unit']) ?></td>
			  <td><?= htmlspecialchars($row['emel']) ?></td>
            <td><span class="badge bg-warning">Aktif</span></td>
            <td>
              <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalEditUnit<?= $row['id'] ?>">
                <i class="fas fa-pencil-alt text-white"></i> Edit
              </button>
              <!-- <a href="proses/utiliti_delete_unit.php?id=<?= $row['id'] ?>" onclick="return confirm('Padam unit ini?')" class="btn btn-danger btn-sm">
                <i class="fas fa-trash text-white"></i> Hapus
              </a>-->
            </td>
          </tr>

          <!-- Edit Modal for each row -->
          <div class="modal fade" id="modalEditUnit<?= $row['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
              <form method="POST" action="proses/utiliti_edit_unit.php">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">Kemaskini Unit</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                  </div>
                  <div class="modal-body"> 
                    <div class="mb-3"> 
                      <label>Bahagian</label>
                      <select name="id_bahagian" class="form-control" required>
                        <option value="">-- Pilih Bahagian --</option>
                        <?php
                        $bahagianResult = $conn->query("SELECT id, nama FROM lookup_bahagian_pengguna WHERE status='1' ORDER BY nama ASC");
                        while ($bahagian = $bahagianResult->fetch_assoc()):
                        ?>
                        <option value="<?= $bahagian['id'] ?>" <?= $bahagian['id'] == $row['id_bahagian'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars($bahagian['nama']) ?>
                        </option>
                        <?php endwhile; ?>
                      </select>
                    </div>
                    <div class="mb-3">
                      <label>Nama Unit</label>
                      <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" required>
                    </div>
					<div class="mb-3">
                      <label>Nama Ketua Unit</label>
                      <input type="text" name="ketua_unit" class="form-control" value="<?= htmlspecialchars($row['ketua_unit']) ?>" required>
                    </div>
					<div class="mb-3">
                      <label>Emel</label>
                      <input type="email" name="emel" class="form-control" value="<?= htmlspecialchars($row['emel']) ?>" required>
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
      <div class="modal fade" id="modalTambahUnit" tabindex="-1">
        <div class="modal-dialog">
          <form method="POST" action="proses/utiliti_tambah_unit.php">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Tambah Unit Baharu</h5>
                <button type="button" class="btn-close" data-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <div class="mb-3">
                  <label>Bahagian</label>
                  <select name="id_bahagian" class="form-control" required>
                    <option value="">-- Pilih Bahagian --</option>
                    <?php
                    $bahagianResult = $conn->query("SELECT id, nama FROM lookup_bahagian_pengguna WHERE status='1' ORDER BY nama ASC");
                    while ($bahagian = $bahagianResult->fetch_assoc()):
                    ?>
                    <option value="<?= $bahagian['id'] ?>"><?= htmlspecialchars($bahagian['nama']) ?></option>
                    <?php endwhile; ?>
                  </select>
                </div>
                <div class="mb-3">
                  <label>Nama Unit</label>
                  <input type="text" name="nama" class="form-control" required>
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
          $('#unitTable').DataTable();
        });
      </script>
    </div>
  </div>
</div>
