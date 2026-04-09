 <div class="card">
  <div class="card-header" id="headingSenaraiSebutHarga">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button" data-toggle="collapse"
              data-target="#collapseSenaraiSebutHarga" aria-expanded="false" aria-controls="collapseSenaraiSebutHarga">
        Senarai Sebutharga
      </button>
    </h5>
  </div>

  <div id="collapseSenaraiSebutHarga" class="collapse <?= ($show == 'SenaraiSebutHarga') ? 'show' : ''; ?>" 
       aria-labelledby="headingTwo" data-parent="#accordion">
    <div class="card-body">

<?php
$query = "SELECT sh.id idsebutharga, ps.id idmohon, sh.quotation_reference, sh.new_revised_quotation_reference, 
sh.quotation_amount, sh.quotation_date, sh.status_pembayaran,
sh.status_quotation, sh.quotation_filename,sh.final_quotation_filename, 
ps.status, sh.action_status, sh.quotation_attachment
FROM permohonan_sebutharga ps
LEFT JOIN senarai_sebut_harga sh ON sh.portal_id = ps.portal_id
WHERE ps.portal_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<div class="table-responsive">
    <table class="table table-bordered table-hover table-sm">
        <thead class="thead-light">
            <tr>
                <th style="width:5%">#</th>
                <th style="width:15%">Rujukan Sebutharga</th>
                <th style="width:10%">Jumlah (RM)</th>
                <th style="width:15%">Tarikh</th>
                <th style="width:10%">Status Sebutharga</th>
				<th style="width:10%">Status Bayaran</th>
				  <th style="width:10%">Status Tindakan</th>
                <th style="width:10%">Lampiran</th>
				<th style="width:10%">Tindakan</th> 
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php $no = 1; 
                while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no; ?></td><!-- new_revised_quotation_reference -->
                        <td><?= htmlspecialchars($row['quotation_reference'] ?? $stride_id); ?></td>
                        <td><?= ($row['quotation_amount'] !== null) ? number_format($row['quotation_amount'], 2) : '<center><i class="fas fa-hourglass-half text-muted"></i></center>' ?></td>
                        <td><?= !empty($row['quotation_date']) ? date('d-m-Y', strtotime($row['quotation_date'])) : '<center><i class="fas fa-hourglass-half text-muted"></i></center>' ?></td>
                        <td>
                            <?php
                            $status = $row['status'];
							
							$status_quotation = $row['status_quotation'] ?? 'Sedang di Proses di eLIMS';
							
							if($status == 'Waiting') { $status_quotation = 'Belum di Hantar ke eLIMS'; }
							else if($status == 'Submitted') { $status_quotation = 'Sedang di Proses di eLIMS'; }
							else { $status_quotation = $row['status_quotation'] ?? 'Ralat'; }
							
							
							
                            echo "<span class='badge badge-success'>$status_quotation</span>";
							?>
                        </td>
						<td> 
                            <?php
                            
							
							$status_bayaran = $row['status_pembayaran'] ?? '-';
							
							if($status_bayaran == 'PAID') { $status_bayaran ='Bayaran Selesai'; }
							if($status_bayaran == 'UNPAID') { $status_bayaran ='Belum Bayar'; }
							
                            echo "<span class='badge badge-primary'>$status_bayaran</span>";
							?>
                        </td> 
						<td><center>
						
						 <?php 
								$action_status = $row['action_status'] ?? '-';
								
								if($action_status != '') {
								echo "<span class='badge badge-success'>$action_status</span>"; }
								else { echo '<center><i class="fas fa-hourglass-half text-muted"></i></center>'; }
									
								
								 ?>
								 
								 
					
						  </center></td> 
						<td>
                        
                            <?php if (!empty($row['final_quotation_filename'])): ?>
							<a href="pdf_viewer.php?file=<?= urlencode($row['final_quotation_filename']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">Sebut Harga Rasmi</a>
                             <?php elseif (!empty($row['quotation_filename'])): ?>
                                <a href="pdf_viewer.php?file=<?= urlencode($row['quotation_filename']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">Sebut Harga Draf</a>
                            <?php else: ?>
                                <center><i class="fas fa-hourglass-half text-muted"></i></center> 
                            <?php endif; ?> 
							
							<?php if (!empty($row['quotation_attachment'])): ?>
						  <a href="xlsx_viewer.php?file=<?= urlencode($row['quotation_attachment']); ?>" target="_blank"
							 class="btn btn-sm btn-outline-primary">Lampiran XLSX</a>
						<?php endif; ?>
						
						
                        </td>
						<td>
<?php
$modalId = 'modalTindakan_' . $row['idsebutharga'];
$action_status = $row['action_status'] ?? '';
if (in_array($action_status, ['Unit', 'Pengarah', 'BSPT'])) {
    // Set modal title and options based on action_status
    if ($id_tindakan == 'Pelaksana' && $action_status == 'Unit') {
        $modalTitle = 'Untuk Tindakan Ketua Unit';
        $dropdown = [
            'Pengarah' => 'Disemak',
            'Revised' => 'Perlu Pindaan'
        ];
    } elseif ($id_tindakan == 'Pengesah' && $action_status == 'Pengarah') {
        $modalTitle = 'Untuk Tindakan Pengarah Bahagian';
        $dropdown = [
            'BPSPT' => 'Disokong',
            'Revised' => 'Perlu Pindaan'
        ];
    } elseif ($action_status == 'BPSPT') {
        $modalTitle = 'Untuk Tindakan BPSPT';
        $dropdown = [
            'Selesai' => 'Disahkan', 
            'Revised' => 'Perlu Pindaan'
        ];
    }
    ?>
    <!-- Tindakan Button -->
	
	<?php if($id_tindakan == 'Pelaksana' && $action_status == 'Unit') { ?>
    <button class="btn btn-sm btn-info" data-toggle="modal" data-target="#<?= $modalId ?>">
        <i class='fas fa-user-check text white'></i> Tindakan
    </button>
	<?php }  elseif($id_tindakan == 'Pengesah' && $action_status == 'Pengarah' ) { ?>
    <button class="btn btn-sm btn-info" data-toggle="modal" data-target="#<?= $modalId ?>">
        <i class='fas fa-user-check text white'></i> Tindakan
    </button>
	<?php } else { echo '<center><i class="fa-solid fa-ban"></i></center>'; } ?>
	
	
    <!-- Modal -->
    <div class="modal fade" id="<?= $modalId ?>" tabindex="-1" role="dialog" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <form method="POST" action="proses/proses_tindakan_sebutharga.php">
         
          
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title"><?= $modalTitle ?></h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span> 
              </button>
            </div> 
            <div class="modal-body">
              <div class="form-group">
                <label>Status Sebut Harga</label>
				 <input type="hidden" name="id" value="<?= $row['idsebutharga'] ?>">
				 <input type="hidden" name="portal_id" value="<?= htmlspecialchars($row['portal_id'] ?? $stride_id) ?>">
                <select name="action_status" class="form-control" required>
                  <?php foreach($dropdown as $value => $label): ?>
                    <option value="<?= $value ?>"><?= $label ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label>Catatan (Jika Ada)</label>
                <textarea name="catatan" class="form-control"></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-primary">Hantar</button>
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
          </div>
        </form>
      </div>
    </div>
    <?php
} else {
    echo '<center><i class="fa-solid fa-ban"></i></center>';
	
	
}
?>
</td>

                    </tr>
                <?php $no++; endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">Tiada sebut harga direkodkan untuk permohonan ini.</td>
                </tr>
            <?php endif; ?>
			
        </tbody>
    </table>
</div>


 </div>
  </div>
</div>
	