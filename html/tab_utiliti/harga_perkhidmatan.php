<div class="card">
  <div class="card-header" id="headingHarga">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapseHarga" aria-expanded="true" aria-controls="collapseHarga">
        Muat Naik Harga Perkhidmatan
      </button>
    </h5>
  </div>
  <div id="collapseHarga" class="collapse <?= ($show == 'harga') ? 'show' : ''; ?>" aria-labelledby="headingHarga" data-parent="#accordion">
    <div class="card-body">

      <form action="proses/proses_harga_perkhidmatan.php" method="POST" enctype="multipart/form-data">
        <div class="form-group">
          <label for="file">Muat Naik Fail (PDF sahaja)</label>
          <input type="file" name="file" id="file" class="form-control" accept="application/pdf" required>
        </div>
        <button type="submit" class="btn btn-primary">Muat Naik</button>
      </form>

    </div>
  </div>
</div>

