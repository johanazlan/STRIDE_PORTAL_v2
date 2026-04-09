<?php
// Helper: safe client-side "redirect" tanpa header() & tanpa exit awal
function redirect_emel_tab(string $mode = 'reload') {
    $base = htmlspecialchars(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    $url  = $base . '?show=emel#collapseEmel';

    // Mode 'reload': kemas URL + reload selepas page siap render
    // Mode 'replace': hanya kemas URL (tanpa reload)
    echo "<script>
    window.addEventListener('load', function(){
      try {
        history.replaceState({}, '', " . json_encode($url) . ");
        ". ($mode === 'reload' ? "location.reload();" : "") . "
      } catch(e) {
        // fallback
        ". ($mode === 'reload' ? "location.href = " . json_encode($url) . ";" : "") . "
      }
    });
    </script>";
    // NOTE: TIADA exit di sini — biar page render sampai habis.
}

// Keep collapse open via ?show=emel
$show = $_GET['show'] ?? ($show ?? '');

// =================== Manage Email Templates ===================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_template'])) {
    $id       = (int)($_POST['id'] ?? 0);
    $code     = trim($_POST['code'] ?? '');
    $name     = trim($_POST['name'] ?? '');
    $subject  = trim($_POST['subject_tpl'] ?? '');
    $bodyHtml = trim($_POST['body_html'] ?? '');
    $bodyText = trim($_POST['body_text'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($id > 0) {
        // UPDATE
        $stmt = $conn->prepare("UPDATE email_templates 
            SET code=?, name=?, subject_tpl=?, body_html=?, body_text=?, is_active=?, updated_at=NOW()
            WHERE id=?");
        $stmt->bind_param("ssssssi", $code, $name, $subject, $bodyHtml, $bodyText, $isActive, $id);
        $stmt->execute();
        $flashMsg = "<div class='alert alert-success mb-3'>Template berjaya dikemaskini.</div>";
    } else {
        // INSERT
        $stmt = $conn->prepare("INSERT INTO email_templates
            (code,name,subject_tpl,body_html,body_text,is_active)
            VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("sssssi", $code, $name, $subject, $bodyHtml, $bodyText, $isActive);
        $stmt->execute();
        $flashMsg = "<div class='alert alert-success mb-3'>Template baru berjaya ditambah.</div>";
    }

    // PRG tanpa header(): kemas URL kepada ?show=emel + reload selepas render
    redirect_emel_tab('reload');
}

// SOFT DELETE: set is_active = 0 (bukan delete)
if (isset($_GET['delete_tpl']) && ctype_digit((string)$_GET['delete_tpl'])) {
    $id = (int)$_GET['delete_tpl'];
    $stmt = $conn->prepare("UPDATE email_templates SET is_active=0, updated_at=NOW() WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $flashMsg = "<div class='alert alert-warning mb-3'>Template telah dinyahaktifkan.</div>";

    // Kemas URL + reload
    redirect_emel_tab('reload');
}

// FETCH list
$templates = [];
if ($res = $conn->query("SELECT * FROM email_templates ORDER BY updated_at DESC, id DESC")) {
    $templates = $res->fetch_all(MYSQLI_ASSOC);
}

// EDIT load
$editTpl = null;
if (isset($_GET['edit_tpl']) && ctype_digit((string)$_GET['edit_tpl'])) {
    $eid = (int)$_GET['edit_tpl'];
    if ($eid > 0) {
        $stmt = $conn->prepare("SELECT * FROM email_templates WHERE id=?");
        $stmt->bind_param("i", $eid);
        $stmt->execute();
        $res = $stmt->get_result();
        $editTpl = $res->fetch_assoc() ?: null;
    }
}
?>

<div class="card">
  <div class="card-header" id="headingEmel">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapseEmel" aria-expanded="true" aria-controls="collapseEmel">
        Template Emel
      </button>
    </h5>
  </div>
  <div id="collapseEmel" class="collapse <?= ($show == 'emel') ? 'show' : ''; ?>" aria-labelledby="headingEmel" data-parent="#accordion">
    <div class="card-body">

      <?= $flashMsg ?? '' ?>

     <!-- <button type="button" id="btnAddTemplate" class="btn btn-primary mb-3" data-toggle="modal" data-target="#templateModal">
        Tambah Template
      </button> -->
 
      <div class="table-responsive">
        <table class="table table-bordered table-sm">
          <thead class="thead-light">
            <tr>
              <th style="white-space:nowrap;">Kod</th>
              <th>Nama</th>
              <th>Subjek</th>
              <th style="width:110px;">Status</th>
              <th style="width:180px;">Tindakan</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($templates)): ?>
            <tr><td colspan="5" class="text-center text-muted">Tiada template lagi.</td></tr>
          <?php else: foreach ($templates as $tpl): ?>
            <tr>
              <td><?= htmlspecialchars($tpl['code']) ?></td>
              <td><?= htmlspecialchars($tpl['name']) ?></td>
              <td><?= htmlspecialchars($tpl['subject_tpl']) ?></td>
              <td>
                <?= $tpl['is_active'] ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-secondary">Nyahaktif</span>' ?>
              </td>
              <td>
                <a href="?show=emel&edit_tpl=<?= (int)$tpl['id'] ?>#collapseEmel" class="btn btn-sm btn-warning">Edit</a>
                <?php if ($tpl['is_active']): ?>
                  <a href="?show=emel&delete_tpl=<?= (int)$tpl['id'] ?>#collapseEmel" class="btn btn-sm btn-danger" onclick="return confirm('Nyahaktifkan template ini?')">Nyahaktif</a>
                <?php else: ?>
                  <a href="?show=emel&edit_tpl=<?= (int)$tpl['id'] ?>#collapseEmel" class="btn btn-sm btn-secondary">Kemaskini/Aktifkan</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Modal Add/Edit -->
      <div class="modal fade" id="templateModal" tabindex="-1" role="dialog" aria-labelledby="templateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
          <div class="modal-content">
            <form method="post" action="<?= htmlspecialchars(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) ?>?show=emel#collapseEmel">
              <div class="modal-header">
                <h5 class="modal-title" id="templateModalLabel">
                  <?= $editTpl ? 'Kemaskini Template' : 'Tambah Template Baru' ?>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
              </div>

              <div class="modal-body">
                <input type="hidden" name="id" value="<?= (int)($editTpl['id'] ?? 0) ?>">

                <div class="form-group">
                  <label>Kod</label>
                  <input type="text" name="code" class="form-control" required value="<?= htmlspecialchars($editTpl['code'] ?? '') ?>">
                  <small class="text-muted">Mesti unik (cth: <code>welcome_user</code>).</small>
                </div>

                <div class="form-group">
                  <label>Nama</label>
                  <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editTpl['name'] ?? '') ?>">
                </div>

                <div class="form-group">
                  <label>Subjek</label>
                  <input type="text" name="subject_tpl" class="form-control" required value="<?= htmlspecialchars($editTpl['subject_tpl'] ?? '') ?>">
                  <small class="text-muted">Sokong placeholder: <code>{{name}}</code>, <code>{{invoice_no}}</code>, dll.</small>
                </div>

                <div class="form-group">
                  <label>Isi Emel (HTML)</label>
                  <textarea name="body_html" class="form-control" rows="6"><?= htmlspecialchars($editTpl['body_html'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                  <label>Isi Emel (Plain Text)</label>
                  <textarea name="body_text" class="form-control" rows="4"><?= htmlspecialchars($editTpl['body_text'] ?? '') ?></textarea>
                </div>

                <div class="form-group form-check">
                  <input type="checkbox" name="is_active" class="form-check-input" id="is_active"
                         value="1" <?= (!isset($editTpl) || !empty($editTpl['is_active'])) ? 'checked' : '' ?>>
                  <label class="form-check-label" for="is_active">Aktif</label>
                </div>
              </div>

              <div class="modal-footer">
                <button type="submit" name="save_template" class="btn btn-success">Simpan</button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Auto open modal in EDIT mode (jalan selepas jQuery/Bootstrap load) -->
      <?php if ($editTpl): ?>
      <script>
      window.addEventListener('load', function(){
        $('#templateModal').modal('show');
      });
      </script>
      <?php endif; ?>

      <!-- Reset form bila klik Tambah + bersihkan URL edit_tpl -->
      <script>
      window.addEventListener('load', function(){
        var btnAdd = document.getElementById('btnAddTemplate');
        if (!btnAdd) return;
        btnAdd.addEventListener('click', function(){
          var $m = $('#templateModal');
          $m.find('input[name="id"]').val('0');
          $m.find('input[name="code"]').val('');
          $m.find('input[name="name"]').val('');
          $m.find('input[name="subject_tpl"]').val('');
          $m.find('textarea[name="body_html"]').val('');
          $m.find('textarea[name="body_text"]').val('');
          $m.find('input[name="is_active"]').prop('checked', true);
          $m.find('.modal-title').text('Tambah Template Baru');

          if (window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.delete('edit_tpl');
            url.searchParams.set('show','emel');
            history.replaceState({}, '', url.pathname + '?' + url.searchParams.toString() + '#collapseEmel');
          }
        });
      });
      </script>

    </div>
  </div>
</div>
