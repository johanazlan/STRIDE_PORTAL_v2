<div class="card">
  <div class="card-header" id="headingTen">
    <h5 class="mb-0">
      <button class="btn btn-link collapsed" type="button"
              data-toggle="collapse"
              data-target="#collapseTen"
              aria-expanded="false"
              aria-controls="collapseTen">
        Log Aktiviti
      </button>
    </h5>
  </div>

  <div id="collapseTen" class="collapse" aria-labelledby="headingTen" data-parent="#accordion">
    <div class="card-body">

      <?php
      // Retrieve log records from pll_log based on $stride_id
      $logs = [];
      if (!empty($stride_id)) {
          $stmt = $conn->prepare("
              SELECT pll_log.tarikh_aktiviti, pll_log.aktiviti, users.name
              FROM pll_log
              JOIN users ON pll_log.user_id = users.id
              WHERE pll_log.stride_id = ?
              ORDER BY pll_log.tarikh_aktiviti DESC
          ");
          $stmt->bind_param("s", $stride_id);
          $stmt->execute();
          $result = $stmt->get_result();
          while ($log = $result->fetch_assoc()) {
              $logs[] = $log;
          }
          $stmt->close();
      }
      ?>

      <?php if (!empty($logs)): ?>
        <div class="table-responsive">
          <table class="table table-bordered table-striped">
            <thead class="thead-dark">
              <tr>
                <th>No.</th>
                <th>Tarikh Masa</th>
                <th>Aktiviti</th>
                <th>Pengguna</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($logs as $index => $log): ?>
                <tr>
                  <td><?= $index + 1; ?></td>
                  <td><?= date('d-m-Y H:i:s', strtotime($log['tarikh_aktiviti'])); ?></td>
                  <td><?= htmlspecialchars($log['aktiviti']); ?></td>
                  <td><?= htmlspecialchars($log['name']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="alert alert-warning">Tiada log direkodkan untuk permohonan ini.</div>
      <?php endif; ?>

    </div>
  </div>
</div>
