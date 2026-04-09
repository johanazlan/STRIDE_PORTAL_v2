 <div class="card">
  <div class="card-header" id="headingSenaraiUjian">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button" data-toggle="collapse"
              data-target="#collapseSenaraiUjian" aria-expanded="false" aria-controls="collapseSenaraiUjian">
        Senarai Ujian
      </button>
    </h5>
  </div>

  <div id="collapseSenaraiUjian" class="collapse <?= ($show == 'SenaraiUjian') ? 'show' : ''; ?>" 
       aria-labelledby="headingTwo" data-parent="#accordion">
    <div class="card-body">

<?php
$BASE_UPLOAD_URL = '/uploads/elims/'; // adjust if your viewers expect a different base

// Query parent rows
$query = "SELECT p.* FROM rekod_ujian p WHERE p.stride_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();

// Prepared statement to fetch child files for each rekod_ujian
$fileStmt = $conn->prepare("
    SELECT id, original_file_name, storage_path, mime_type, result_date
    FROM rekod_ujian_files
    WHERE rekod_ujian_id = ?
    ORDER BY id
");

// Helper to build the right link per file
if (!function_exists('build_view_link')) {
    function build_view_link(string $storage_path, ?string $mime, string $baseUrl): array {
        // legacy URL (already absolute) – open directly
        if (preg_match('~^https?://~i', $storage_path)) {
            return [$storage_path, 'Buka', '_blank'];
        }
        $file = $storage_path; // we store the saved filename (no subfolders)
        $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        if ($ext === 'pdf') {
            return ["pdf_viewer.php?file=" . urlencode($file), 'PDF', '_blank'];
        } elseif ($ext === 'xlsx' || $ext === 'xls') {
            return ["xlsx_viewer.php?file=" . urlencode($file), strtoupper($ext), '_blank'];
        } else {
            // fallback to direct download/view
            return [$baseUrl . rawurlencode($file), strtoupper($ext ?: 'FILE'), '_blank'];
        }
    }
}
?>

<style>
  .file-chip { white-space:nowrap; margin:0 0.25rem 0.25rem 0; }
</style>

<div class="table-responsive">
  <table class="table table-bordered table-hover table-sm">
    <thead class="thead-light">
      <tr>
        <th style="width:5%">ID</th>
        <th style="width:20%">STRIDE ID</th>
        <th style="width:20%">Rujukan eLIMS</th>
        <th style="width:25%">Keputusan (Semua Fail)</th>
        <th style="width:15%">Tarikh Keputusan</th>
        <th style="width:15%">Status</th>
      </tr>
    </thead>
    <tbody>
    <?php if ($result->num_rows > 0): ?>
      <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $no; ?></td>
          <td><?= htmlspecialchars($row['stride_id'] ?? ''); ?></td>
          <td><?= htmlspecialchars($row['rujukan_ujian'] ?? ''); ?></td>

          <td>
            <?php
            $chips = '';
            if (!empty($row['id'])) {
                $rekodId = (int)$row['id'];
                $fileStmt->bind_param("i", $rekodId);
                $fileStmt->execute();
                $filesRes = $fileStmt->get_result();

                if ($filesRes->num_rows > 0) {
                    while ($f = $filesRes->fetch_assoc()) {
                        [$href, $label, $target] = build_view_link(
                            $f['storage_path'] ?? '',
                            $f['mime_type'] ?? null,
                            $BASE_UPLOAD_URL
                        );
                        $shortName = $f['original_file_name'] ?: $f['storage_path'];
                        // trim long names for nicer chips
                        if (function_exists('mb_strimwidth')) {
                            $shortName = htmlspecialchars(mb_strimwidth($shortName, 0, 40, '…', 'UTF-8'));
                        } else {
                            $shortName = htmlspecialchars($shortName);
                        }
                        $dateBadge = !empty($f['result_date'])
                            ? ' <span class="badge badge-light">'.htmlspecialchars(date('d-m-Y', strtotime($f['result_date']))).'</span>'
                            : '';

                        $chips .= '<a class="btn btn-xs btn-outline-primary file-chip" href="'.
                                  htmlspecialchars($href).'" target="'.$target.'" title="Buka: '.
                                  htmlspecialchars($f['original_file_name'] ?? $f['storage_path']).'">'.
                                  '<i class="far fa-file"></i> '.$label.' · '.$shortName.$dateBadge.'</a>';
                    }
                }
            }

            if ($chips !== '') {
                echo $chips;
            } else {
                // legacy single-field fallback
                if (!empty($row['keputusan_ujian'])) {
                    [$href, $label, $target] = build_view_link($row['keputusan_ujian'], null, $BASE_UPLOAD_URL);
                    echo '<a class="btn btn-xs btn-outline-secondary" href="'.
                         htmlspecialchars($href).'" target="'.$target.'">'.
                         '<i class="fas fa-vials"></i> Keputusan (Legacy)</a>';
                } else {
                    echo '<span class="text-muted">Tiada</span>';
                }
            }
            ?>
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
      <?php $no++; endwhile; ?>
    <?php else: ?>
      <tr>
        <td colspan="6" class="text-center text-muted">
          Tiada Permohonan atau Keputusan Ujian direkodkan untuk permohonan ini.
        </td>
      </tr>
    <?php endif; ?>
    </tbody>
  </table> 
</div>


 </div>
  </div>
</div>
	