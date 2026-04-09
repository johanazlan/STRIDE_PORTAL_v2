<div class="card">
  <div class="card-header" id="headingPegawaiPenyelidik">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapsePegawaiPenyelidik" aria-expanded="true" aria-controls="collapsePegawaiPenyelidik">
        Pengurusan Pegawai Penyelidik
      </button>
    </h5>
  </div>
  <div id="collapsePegawaiPenyelidik" class="collapse <?= ($show == 'pegawai-penyelidik') ? 'show' : ''; ?>" aria-labelledby="headingPegawaiPenyelidik" data-parent="#accordion">
    <div class="card-body">
      <button class="btn btn-success mb-3" data-toggle="modal" data-target="#modalTambahPegawaiPenyelidik">
        <i class="fa fa-plus-circle me-1 text-white"></i> Tambah Pegawai Penyelidik
      </button>

      <table id="pegawaiPenyelidikTable" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th style="width:5%">#</th>
            <th style="width:20%">Nama</th>
            <th style="width:18%">Bahagian</th>
            <th style="width:18%">Unit</th>
            <th style="width:18%">Emel</th>
            <th style="width:11%">Telefon</th>
            <th style="width:10%">Status</th>
            <th style="width:10%">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $pegawaiSql = "
              SELECT pp.*, b.nama AS nama_bahagian, u.nama AS nama_unit
              FROM pegawai_penyelidik pp
              JOIN lookup_bahagian_pengguna b ON b.id = pp.bahagian_id
              JOIN lookup_unit_pengguna u ON u.id = pp.unit_id
              ORDER BY pp.nama ASC
          ";
          $pegawaiResult = $conn->query($pegawaiSql);
          $pegawaiNo = 1;
          while ($pegawai = $pegawaiResult->fetch_assoc()):
          ?>
          <tr>
            <td><?= $pegawaiNo++ ?></td>
            <td><?= htmlspecialchars($pegawai['nama']) ?></td>
            <td><?= htmlspecialchars($pegawai['nama_bahagian']) ?></td>
            <td><?= htmlspecialchars($pegawai['nama_unit']) ?></td>
            <td><?= htmlspecialchars($pegawai['emel']) ?></td>
            <td><?= htmlspecialchars($pegawai['telefon']) ?></td>
            <td>
              <?php if ((string)$pegawai['status'] === '1'): ?>
                <span class="badge bg-warning">Aktif</span>
              <?php else: ?>
                <span class="badge bg-secondary">Tidak Aktif</span>
              <?php endif; ?>
            </td>
            <td>
              <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalEditPegawaiPenyelidik<?= $pegawai['id'] ?>">
                <i class="fas fa-pencil-alt text-white"></i> Edit
              </button>
            </td>
          </tr>

          <div class="modal fade" id="modalEditPegawaiPenyelidik<?= $pegawai['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
              <form method="POST" action="proses/utiliti_edit_pegawai_penyelidik.php" class="pegawai-penyelidik-form">
                <input type="hidden" name="id" value="<?= $pegawai['id'] ?>">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">Kemaskini Pegawai Penyelidik</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                  </div>
                  <div class="modal-body">
                    <div class="mb-3">
                      <label>Nama Pegawai Penyelidik</label>
                      <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($pegawai['nama']) ?>" required>
                    </div>
                    <div class="mb-3">
                      <label>Bahagian</label>
                      <select name="bahagian_id" class="form-control bahagian-select" required>
                        <option value="">-- Pilih Bahagian --</option>
                        <?php
                        $bahagianPegawaiResult = $conn->query("SELECT id, nama FROM lookup_bahagian_pengguna WHERE status='1' ORDER BY nama ASC");
                        while ($bahagian = $bahagianPegawaiResult->fetch_assoc()):
                        ?>
                        <option value="<?= $bahagian['id'] ?>" <?= $bahagian['id'] == $pegawai['bahagian_id'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars($bahagian['nama']) ?>
                        </option>
                        <?php endwhile; ?>
                      </select>
                    </div>
                    <div class="mb-3">
                      <label>Unit</label>
                      <select name="unit_id" class="form-control unit-select" required>
                        <option value="">-- Pilih Unit --</option>
                        <?php
                        $unitPegawaiResult = $conn->query("SELECT id, id_bahagian, nama FROM lookup_unit_pengguna WHERE status='1' ORDER BY nama ASC");
                        while ($unit = $unitPegawaiResult->fetch_assoc()):
                        ?>
                        <option value="<?= $unit['id'] ?>" data-bahagian-id="<?= $unit['id_bahagian'] ?>" <?= $unit['id'] == $pegawai['unit_id'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars($unit['nama']) ?>
                        </option>
                        <?php endwhile; ?>
                      </select>
                    </div>
                    <div class="mb-3">
                      <label>Alamat Emel</label>
                      <input type="email" name="emel" class="form-control" value="<?= htmlspecialchars($pegawai['emel']) ?>" required>
                    </div>
                    <div class="mb-3">
                      <label>Nombor Telefon</label>
                      <input type="text" name="telefon" class="form-control" value="<?= htmlspecialchars($pegawai['telefon']) ?>" required>
                    </div>
                    <div class="mb-3">
                      <label>Status</label>
                      <select name="status" class="form-control" required>
                        <option value="1" <?= (string)$pegawai['status'] === '1' ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= (string)$pegawai['status'] === '0' ? 'selected' : '' ?>>Tidak Aktif</option>
                      </select>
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

      <div class="modal fade" id="modalTambahPegawaiPenyelidik" tabindex="-1">
        <div class="modal-dialog">
          <form method="POST" action="proses/utiliti_tambah_pegawai_penyelidik.php" class="pegawai-penyelidik-form">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Tambah Pegawai Penyelidik</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
              </div>
              <div class="modal-body">
                <div class="mb-3">
                  <label>Nama Pegawai Penyelidik</label>
                  <input type="text" name="nama" class="form-control" required>
                </div>
                <div class="mb-3">
                  <label>Bahagian</label>
                  <select name="bahagian_id" class="form-control bahagian-select" required>
                    <option value="">-- Pilih Bahagian --</option>
                    <?php
                    $bahagianTambahPegawaiResult = $conn->query("SELECT id, nama FROM lookup_bahagian_pengguna WHERE status='1' ORDER BY nama ASC");
                    while ($bahagian = $bahagianTambahPegawaiResult->fetch_assoc()):
                    ?>
                    <option value="<?= $bahagian['id'] ?>"><?= htmlspecialchars($bahagian['nama']) ?></option>
                    <?php endwhile; ?>
                  </select>
                </div>
                <div class="mb-3">
                  <label>Unit</label>
                  <select name="unit_id" class="form-control unit-select" required>
                    <option value="">-- Pilih Unit --</option>
                    <?php
                    $unitTambahPegawaiResult = $conn->query("SELECT id, id_bahagian, nama FROM lookup_unit_pengguna WHERE status='1' ORDER BY nama ASC");
                    while ($unit = $unitTambahPegawaiResult->fetch_assoc()):
                    ?>
                    <option value="<?= $unit['id'] ?>" data-bahagian-id="<?= $unit['id_bahagian'] ?>">
                      <?= htmlspecialchars($unit['nama']) ?>
                    </option>
                    <?php endwhile; ?>
                  </select>
                </div>
                <div class="mb-3">
                  <label>Alamat Emel</label>
                  <input type="email" name="emel" class="form-control" required>
                </div>
                <div class="mb-3">
                  <label>Nombor Telefon</label>
                  <input type="text" name="telefon" class="form-control" required>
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
    </div>
  </div>
</div>
