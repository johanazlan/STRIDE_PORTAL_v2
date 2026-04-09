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

<?php if($status_mohon_ujian == '1') { ?>

<?php
$query = "SELECT *
FROM rekod_ujian p 
WHERE p.stride_id =  ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="card mt-1"> 
    <div class="card-header bg-info text-white">
        Rekod Keputusan Ujian
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm">
            <thead class="thead-light">
                <tr>
                    <th style="width:5%">ID</th>
					<th style="width:20%">STRIDE ID</th>
                    <th style="width:20%">Rujukan eLIMS</th>
                    <th style="width:20%">Keputusan</th>
                    <th style="width:15%">Tarikh Keputusan</th>
                    <th style="width:20%">Status</th>
      
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php $no = 1;
							while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no; ?></td>
                            <td><?= htmlspecialchars($row['stride_id'] ?? ''); ?></td>
                  <td><?= htmlspecialchars($row['rujukan_ujian'] ?? ''); ?></td>
				  <td><center>
<?php if (!empty($row['keputusan_ujian'])): ?>
    <a href="<?= htmlspecialchars($row['keputusan_ujian']) ?>" 
       target="_blank" 
       
       title="Lihat Keputusan Ujian">
        <i class="fas fa-vials"></i> Keputusan
    </a>
<?php else: ?>
    <span class="text-muted">Tiada</span>
<?php endif; ?></center>
</td>

                  <td><?= !empty($row['tarikh_keputusan']) ? date('d-m-Y', strtotime($row['tarikh_keputusan'])) : '' ?></td>

                            <td>
                                <?php if ($row['status'] == 'Pending'): ?>
                                    <span class="badge badge-info">Permohonan Baru Dibuat</span>
								<?php elseif ($row['status'] == 'Submitted'): ?>
                                    <span class="badge badge-success">Menunggu Keputusan eLIMS</span>
								<?php elseif ($row['status'] == 'Received'): ?>
                                    <span class="badge badge-success">Keputusan eLIMS Telah Diterima</span>
								<?php elseif ($row['status'] == 'Failed'): ?>
                                    <span class="badge badge-danger">Permohonan Ke eLIMS Ralat</span>
                                <?php else: ?>
                                 <span class="badge badge-info"><?= htmlspecialchars($row['status'] ?? ''); ?></span>
                                <?php endif; ?>
                            </td>
                            
                        </tr>
                    <?php $no++;
						endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">Tiada Permohonan atau Keputusan Ujian direkodkan untuk permohonan ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
 


<?php } ?>
