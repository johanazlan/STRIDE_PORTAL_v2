 <style>
    .form-group {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        margin-bottom: 1rem;
    }

    .form-group label {
        flex: 0 0 auto;
        width: 200px;
        text-align: left;
    }

    .form-group select,
    .form-group textarea {
        flex: 1;
        max-width: 350px;
    }

    .hidden {
        display: none !important;
    }
</style>

<?php if($status_mohon_sebutharga == '1') { ?>

<?php
$query = "SELECT sh.id, sh.quotation_reference, sh.quotation_amount, sh.quotation_date, 
sh.status_quotation, sh.quotation_filename, sh.portal_id
FROM permohonan_ujian p 
LEFT JOIN senarai_sebut_harga sh ON sh.portal_id = p.stride_id
WHERE p.stride_id =  ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="card mt-1"> 
    <div class="card-header bg-info text-white">
        Senarai Sebut Harga
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm">
            <thead class="thead-light">
                <tr>
                    <th style="width:5%">ID</th>
                    <th style="width:50%">Rujukan</th>
                    <th style="width:15%">Jumlah (RM)</th>
                    <th style="width:15%">Tarikh</th>
                    <th style="width:10%">Status</th>
                    <th style="width:5%">Papar</th>
                    <th style="width:5%">Tindakan</th>
                </tr>
            </thead> 
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php $no = 1;
							while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no; ?></td>
                            <td><?= htmlspecialchars($row['quotation_reference'] ?? 'Permohonan Sedang Di Proses'); ?></td>
                  <td><?= ($row['quotation_amount'] ?? null) !== null ? number_format($row['quotation_amount'], 2) : '-' ?></td>

                  <td><?= !empty($row['quotation_date']) ? date('d-m-Y', strtotime($row['quotation_date'])) : '' ?></td>

                            <td><center>
                                <?php if ($row['status_quotation'] == 'Pending'): ?>
                                    <span class="badge badge-warning">Menunggu</span>
								<?php elseif ($row['status_quotation'] == 'Waiting'): ?>
                                    <span class="badge badge-primary">Menunggu Pengesahan</span>
							
								<?php elseif ($row['status_quotation'] == 'Approved'): ?>
                                    <span class="badge badge-success">Diluluskan</span>
								<?php elseif ($row['status_quotation'] == 'Rejected'): ?>
                                    <span class="badge badge-danger">Ditolak</span>
                                <?php else: ?>
                                 <span class="badge badge-danger"><?= htmlspecialchars($row['status_quotation'] ?? ''); ?></span>
                                <?php endif; ?>
								<center>
                            </td>
                            <td>
							<?php if ($row['status_quotation'] != '') { ?>
                                <a href="<?= htmlspecialchars($row['quotation_filename']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    Lihat
                                </a>
							<?php } else { echo '-'; } ?>
                            </td>
                            <td>
							<?php if ($row['status_quotation'] == 'Pending' && $id_tindakan == 'Pelaksana') { ?>
							
								
                                <button class="btn btn-sm btn-outline-success" 
                                        data-toggle="modal" 
                                        data-target="#modalPengesahan"
                                        onclick="setModalData('<?= $row['id']; ?>', '<?= htmlspecialchars($row['quotation_reference']); ?>', '<?= $stride_id; ?>', '<?= $row['status_quotation']; ?>')">
                                    Semak
                                </button>
								
							
							<?php } ?>
							
							<?php if ($row['status_quotation'] == 'Waiting' && $id_tindakan == 'Pengesah' ) { ?>
                            <button class="btn btn-sm btn-outline-success" 
                                        data-toggle="modal" 
                                        data-target="#modalPengesahan"
                                        onclick="setModalData('<?= $row['id']; ?>', '<?= htmlspecialchars($row['quotation_reference']); ?>', '<?= $stride_id; ?>', '<?= $row['status_quotation']; ?>')">
                                    Sahkan
                                </button>
								
							
							<?php }  ?>
							
							</td>
                        </tr>
                    <?php $no++;
						endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">Tiada sebut harga direkodkan untuk permohonan ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
 
<script>
function setModalData(id, tenderRef, elimsRef, statusQuotation) {
    document.getElementById('pengesahan_id').value = id;
    document.getElementById('rujukan_sebutharga').value = tenderRef;
    document.getElementById('rujukan_elims').value = elimsRef;
    document.getElementById('status_quotation').value = statusQuotation;

    const statusSelect = document.getElementById('approval_status');
    const tugasanField = document.getElementById('tugasan');

    // Reset status dropdown
    statusSelect.innerHTML = '<option value=""> Pilih Status </option>';

    // Add options based on statusQuotation
    if (statusQuotation === 'Pending') {
        statusSelect.innerHTML += '<option value="Waiting">Telah Disemak</option>';
        tugasanField.value = 'SEMAK_SEBUTHARGA';
    } else if (statusQuotation === 'Waiting') {
        statusSelect.innerHTML += '<option value="Approved">Lulus</option>';
        statusSelect.innerHTML += '<option value="Rejected">Tolak</option>';
        tugasanField.value = 'SAH_SEBUTHARGA';
    } else {
        // Default fallback
        tugasanField.value = '';
    }
}
</script>


<?php } ?>

<!-- Modal for Pengesahan Sebut Harga -->
<div class="modal fade" id="modalPengesahan" tabindex="-1" role="dialog" aria-labelledby="modalPengesahanLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form action="proses/proses_modul_ujian.php" method="POST">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Pengesahan Permohonan Sebut Harga</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">
          <input type="hidden" name="id" id="pengesahan_id">
          <input type="hidden" name="stride_id" value="<?= htmlspecialchars($stride_id); ?>">
          <input type="hidden" name="status_quotation" id="status_quotation">
          <input type="hidden" name="tugasan" id="tugasan">

          <div class="form-group">
            <label>Rujukan Sebutharga:</label>
            <input type="text" class="form-control" name="rujukan_sebutharga" id="rujukan_sebutharga" readonly>
          </div>

          <div class="form-group">
            <label>Rujukan eLIMS:</label>
            <input type="text" class="form-control" name="rujukan_elims" id="rujukan_elims" readonly>
          </div>

          <div class="form-group">
            <label>Status Pengesahan:</label>
            <select name="approval_status" class="form-control" id="approval_status" required>
              <option value="">Pilih Status</option>
            </select>
          </div>

          <div class="form-group">
            <label>Catatan (Jika Ada):</label>
            <textarea name="approval_remarks" class="form-control" rows="3"></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Sahkan</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        </div>
      </div>
    </form>
  </div>
</div>



<!-- Modal for Pengesahan Sebut Harga 
<div class="modal fade" id="modalPengesahan" tabindex="-1" role="dialog" aria-labelledby="modalPengesahanLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form action="proses/proses_modul_ujian.php" method="POST">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Pengesahan Permohonan Sebut Harga</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="pengesahan_id">

          <div class="form-group">
            <label>Rujukan Sebutharga:</label>
            <input type="text" class="form-control" name="rujukan_sebutharga" id="rujukan_sebutharga" readonly>
          </div>

          <div class="form-group">
            <label>Rujukan eLIMS:</label>
            <input type="text" class="form-control" name="rujukan_elims" id="rujukan_elims" readonly>
          </div>

          <div class="form-group">
            <label>Status Pengesahan:</label>
            <select name="approval_status" class="form-control" required>
              <option value=""> Pilih Status </option>
			  <?php if($status_semak_sebutharga == '0' && $status_sah_sebutharga == '0') { ?>
              <option value="Waiting">Telah Disemak</option>
			  <?php } ?>
			  <?php if($status_semak_sebutharga == '1' && $status_sah_sebutharga == '0') { ?>
              <option value="Approved">Lulus</option>
			  <option value="Rejected">Tolak</option>
			  <?php } ?>
              
            </select>
          </div>

          <div class="form-group">
            <label>Catatan (Jika Ada):</label>
            <textarea name="approval_remarks" class="form-control" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
		 <input type="hidden" name="stride_id" value="<?= htmlspecialchars($stride_id); ?>">
		  <?php if($status_semak_sebutharga == '0' && $status_sah_sebutharga == '0') { ?>
            <input type="hidden" name="tugasan" value="SEMAK_SEBUTHARGA">
			  <?php } ?>
			  <?php if($status_semak_sebutharga == '1' && $status_sah_sebutharga == '0') { ?>
			  <input type="hidden" name="tugasan" value="SAH_SEBUTHARGA">
			  <?php } ?>
          <button type="submit" class="btn btn-success">Sahkan</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        </div>
      </div>
    </form>
  </div>
</div>-->
 