 <?php
      // Retrieve log records from pll_log based on $stride_id
      $logs = [];
      if (!empty($stride_id)) {
          $stmt = $conn->prepare("
              SELECT pu_log.tarikh_aktiviti, pu_log.aktiviti, users.name
              FROM pu_log
              JOIN users ON pu_log.user_id = users.id
              WHERE pu_log.stride_id = ?
              ORDER BY pu_log.tarikh_aktiviti DESC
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
 