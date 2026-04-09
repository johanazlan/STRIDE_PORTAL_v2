<div class="card">
  <div class="card-header" >
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse6" aria-expanded="true" aria-controls="collapse6">
        Pengurusan Bahagian
      </button> 
    </h5>
</div>
<div id="collapse6" class="collapse <?= ($show == 'bahagian') ? 'show' : ''; ?> " aria-labelledby="heading6" data-parent="#accordion">
<div class="card-body">
<!-- Put Here The listing with pagination and also a button to add more record - form use modal. The listing can also have action column to edit (modal) and to delete (inactive) the record -->
<!-- Button to trigger Add Modal 
<button class="btn btn-success mb-3" data-toggle="modal" data-target="#modalTambahBahagian">
    <i class="fa fa-plus-circle me-1 text-white"></i> Tambah Bahagian
</button>
-->
<!-- Table -->
<table id="bahagianTable" class="table table-bordered table-striped">
    <thead>
        <tr>
            <th style="width:5%">#</th>
            <th style="width:25%">Nama Bahagian (KOD)</th>
			 <th style="width:15%">Nama Pengarah Bahagian</th>
			 <th style="width:10%">Emel Pengarah</th>
			  <th style="width:15%">Nama PA</th>
			 <th style="width:10%">Emel PA</th>
          
            <th style="width:10%">Status</th>
            <th style="width:10%">Tindakan</th>
        </tr>
    </thead>
    <tbody>
        <?php

        $result = $conn->query("SELECT * FROM lookup_bahagian_pengguna WHERE status = '1' ORDER BY id ASC");
        $no = 1;
        while ($row = $result->fetch_assoc()):
        ?>
        <tr>
            <td><?= $no++ ?></td>
<td><?= $row['nama'] ?> (<?= htmlspecialchars($row['kod'] ?? '-') ?>)</td>
			<td><?= htmlspecialchars($row['pengarah']) ?></td>
			<td><?= htmlspecialchars($row['emel']) ?></td>
            <td><?= htmlspecialchars($row['pa']) ?></td>
			<td><?= htmlspecialchars($row['emel_pa']) ?></td>
           
			<td><span class="badge bg-warning">Aktif</span></td>
            <td>
                <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalEditBahagian<?= $row['id'] ?>">
                  <i class="fas fa-pencil-alt text-white"></i> Edit
                </button>
                <!-- <a href="proses/utiliti_delete_bahagian.php?id=<?= $row['id'] ?>" onclick="return confirm('Padam bahagian ini?')" class="btn btn-danger btn-sm">
                   <i class="fas fa-trash text-white"></i> Hapus
                </a>-->
            </td>
        </tr>
		
		<!-- Edit Modal for each row -->
        <div class="modal fade" id="modalEditBahagian<?= $row['id'] ?>" tabindex="-1">
          <div class="modal-dialog">
            <form method="POST" action="proses/utiliti_edit_bahagian.php">
              <input type="hidden" name="id" value="<?= $row['id'] ?>">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">Kemaskini Bahagian</h5>

				  <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                  <div class="mb-3">
                    <label>Nama Bahagian</label>
                    <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" required>
                  </div>
				   <div class="mb-3"> 
                    <label>Kod Bahagian</label>
                    <input type="text" name="kod" class="form-control" value="<?= htmlspecialchars($row['kod'] ?? '-') ?>"  required> 
                  </div>
				  <div class="mb-3">
                    <label>Nama Pengarah</label>
                    <input type="text" name="pengarah" class="form-control" value="<?= htmlspecialchars($row['pengarah']) ?>"  required>
                  </div>
				   <div class="mb-3"> 
                    <label>Emel</label>
                    <input type="email" name="emel" class="form-control" value="<?= htmlspecialchars($row['emel']) ?>"  required>
                  </div>
				  
				   <div class="mb-3">
                    <label>Nama PA</label>
                    <input type="text" name="pa" class="form-control" value="<?= htmlspecialchars($row['pa']) ?>"  required>
                  </div>
				   <div class="mb-3"> 
                    <label>Emel PA</label>
                    <input type="email" name="emel_pa" class="form-control" value="<?= htmlspecialchars($row['emel_pa']) ?>"  required> 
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
      <div class="modal fade" id="modalTambahBahagian" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="proses/utiliti_tambah_bahagian.php"> 
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Bahagian Baharu</h5>
          <button type="button" class="btn-close" data-dismiss="modal"></button>
		  
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label>Nama Bahagian</label>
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
</div>
</div>
</div>