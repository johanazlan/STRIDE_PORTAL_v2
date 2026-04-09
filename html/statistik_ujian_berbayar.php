<?php
session_start();

include 'include/protected.php';
include 'functions/functions.php';

require 'config/db.php';
$conn = getDbConnection();

$current_year = date("Y");


// ======================================================================
// 1. GRAPH STATUS BAYARAN MENGIKUT KATEGORI UJIAN (1 = Berbayar, 3 = Tender)
// ======================================================================

$sql_status_bayaran_kategori = "
    SELECT 
        b.kod AS nama_bahagian,
        c.status_pembayaran,
        SUM(c.quotation_amount) AS jumlah,
        d.id AS kategori_ujian
    FROM permohonan_ujian a
    JOIN lookup_bahagian_pengguna b ON a.ownership = b.id
    JOIN senarai_sebut_harga c ON a.stride_id = c.portal_id
    JOIN lookup_jenis_ujian d ON a.application_id = d.id
    WHERE YEAR(a.tarikh_terima_surat) = '".$current_year."'
      AND a.application_id IN (1, 3)
    GROUP BY b.kod, c.status_pembayaran, d.id
    ORDER BY d.id, b.kod;
";

$res_kat = $conn->query($sql_status_bayaran_kategori);

$kategori = [
    1 => [],  // Ujian Berbayar
    3 => []   // Ujian Tender
];

// Isi array bagi setiap bahagian
while ($row = $res_kat->fetch_assoc()) {

    $kat  = (int)$row['kategori_ujian'];
    $bahg = $row['nama_bahagian'];

    // Pastikan struktur sedia ada
    if (!isset($kategori[$kat][$bahg])) {
        $kategori[$kat][$bahg] = [
            'TELAH TERIMA' => 0,
            'BELUM TERIMA' => 0
        ];
    }

    // Map status
    $status = ($row['status_pembayaran'] === 'PAID') 
                ? 'TELAH TERIMA' 
                : 'BELUM TERIMA';

    $kategori[$kat][$bahg][$status] = (float)$row['jumlah'];
}

// Convert untuk Chart.js
$bahagian_kat1 = json_encode(array_keys($kategori[1]));
$telah_kat1    = json_encode(array_column($kategori[1], 'TELAH TERIMA'));
$belum_kat1    = json_encode(array_column($kategori[1], 'BELUM TERIMA'));

$bahagian_kat3 = json_encode(array_keys($kategori[3]));
$telah_kat3    = json_encode(array_column($kategori[3], 'TELAH TERIMA'));
$belum_kat3    = json_encode(array_column($kategori[3], 'BELUM TERIMA'));


// ======================================================================
// 2. GRAPH PERMOHONAN MENGIKUT BAHAGIAN
// ======================================================================

$sql = "SELECT lbp.nama AS nama_bahagian, COUNT(pu.id) AS jumlah
        FROM permohonan_ujian pu
        LEFT JOIN lookup_bahagian_pengguna lbp ON pu.ownership = lbp.id
        WHERE pu.application_id = 1
		  AND YEAR(pu.date_created) = '$current_year'
        GROUP BY pu.ownership";

$result = $conn->query($sql);

$labels = [];
$data = [];
$shortLabels = [];
$tooltips = [];
$i = 1;

while ($row = $result->fetch_assoc()) {
    $labels[] = $row['nama_bahagian'];
    $data[] = $row['jumlah'];
    $shortLabels[] = "Bhgn $i";
    $tooltips[] = $row['nama_bahagian'];
    $i++;
}

$labels_json = json_encode($labels);
$data_json = json_encode($data);
$short_labels_json = json_encode($shortLabels);
$tooltips_json = json_encode($tooltips);


// ======================================================================
// 3. GRAPH PERMOHONAN & SELESAI MENGIKUT BULAN
// ======================================================================

$sql_bulan = "SELECT 
                MONTH(date_created) AS bulan, 
                COUNT(*) AS jumlah_permohonan,
                SUM(CASE WHEN status_selesai = '1' THEN 1 ELSE 0 END) AS jumlah_selesai
              FROM permohonan_ujian 
              WHERE application_id = 1 
                AND YEAR(date_created) = ?
              GROUP BY MONTH(date_created)
              ORDER BY MONTH(date_created)";

$stmt_bulan = $conn->prepare($sql_bulan);
$stmt_bulan->bind_param("s", $current_year);
$stmt_bulan->execute();
$result_bulan = $stmt_bulan->get_result();

$bulan_labels = ['Januari','Februari','Mac','April','Mei','Jun','Julai','Ogos','September','Oktober','November','Disember'];
$permohonan_data = array_fill(0, 12, 0);
$selesai_data = array_fill(0, 12, 0);

while ($row = $result_bulan->fetch_assoc()) {
    $index = (int)$row['bulan'] - 1;
    $permohonan_data[$index] = $row['jumlah_permohonan'];
    $selesai_data[$index] = $row['jumlah_selesai'];
}

$bulan_labels_json     = json_encode($bulan_labels);
$permohonan_data_json  = json_encode($permohonan_data);
$selesai_data_json     = json_encode($selesai_data);



// =======================
// SUMMARY (STRIDE / ATM / AGENSI KERAJAAN)
// =======================
//
$sql_summary = "
SELECT c.id,
    c.nama, 
    SUM(b.quotation_amount) AS jumlah, 
    COUNT(DISTINCT a.stride_id) AS total_record
FROM permohonan_ujian a 
LEFT JOIN senarai_sebut_harga b 
       ON a.stride_id = b.portal_id
JOIN lookup_jenis_ujian c 
       ON a.application_id = c.id 
WHERE a.application_id IN (1,3) 
  AND YEAR(a.date_created) = '$current_year'
GROUP BY c.id, c.nama 
ORDER BY c.id ASC;

";

$res_summary = $conn->query($sql_summary);

$summary = [
    1 => ['nama' => 'Ujian Berbayar', 'jumlah' => 0, 'bil' => 0],
    3 => ['nama' => 'Ujian Tender', 'jumlah' => 0, 'bil' => 0]
];

while ($row = $res_summary->fetch_assoc()) {
    $category = $row['id'];
    if (isset($summary[$category])) {
        $summary[$category]['jumlah'] = $row['jumlah'];
        $summary[$category]['bil']    = $row['total_record'];
    }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Statistik</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body { background-color: #f4f4f4; }
.navbar-custom { background-color: #6a1b9a; color: white; }
.navbar-custom .navbar-brand, .navbar-custom .btn { color:white; }
.card-header { background-color:#9c27b0; color:white; font-weight:bold; }
</style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-custom px-4">
  <div class="container-fluid">
    <span class="navbar-brand">Statistik Ujian Tahun <?= $current_year ?></span>
    <div class="ms-auto">
     <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
    </div>
  </div>
</nav>


<!-- ====================================================== -->
<!-- SUMMARY TABLE HERE (STRIDE / ATM / AGENSI KERAJAAN) -->
<!-- ====================================================== -->
<div class="container mt-4">
  <div class="card mb-4">
    <div class="card-header bg-purple text-white">Ringkasan Mengikut Kategori</div>
    <div class="card-body">

      <table class="table table-bordered table-summary">
        <thead class="table-light">
          <tr>
            <th>Kategori</th>
            <th>Jumlah Sebut Harga (RM)</th>
            <th>Bilangan Permohonan</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>UJIAN BERBAYAR</strong></td>
            <td><div style="text-align:right"><?= number_format($summary[1]['jumlah'], 2) ?></div></td>
            <td><?= $summary[1]['bil'] ?></td>
          </tr>
          <tr>
            <td><strong>UJIAN TENDER</strong></td>
            <td><div style="text-align:right"><?= number_format($summary[3]['jumlah'], 2) ?></div></td>
	<td><?= $summary[3]['bil'] ?></td>
          </tr>
          
		  <?php
		  $totaljumlah = 0;
		  $totalsummary = 0;
		  $totaljumlah = $summary[1]['jumlah'] + $summary[3]['jumlah'] ;
		  $totalsummary = $summary[1]['bil'] + $summary[3]['bil'] ;
		  ?>
		  <tr>
            <td><strong>Jumlah Keseluruhan</strong></td>
            <td><div style="text-align:right"><?= number_format($totaljumlah, 2); ?></div></td>
            <td><?= $totalsummary; ?></td>
          </tr>
        </tbody>
      </table>

    </div>
  </div>
</div>


<div class="container mt-4">

<!-- ================= PERMOHONAN BAHAGIAN ================= -->
<div class="row">
  <div class="col-md-6 mb-4">
    <div class="card">
      <div class="card-header">Permohonan Mengikut Bahagian</div>
      <div class="card-body"><canvas id="chartBulan"></canvas></div>
    </div>
  </div>


  <div class="col-md-6 mb-4">
    <div class="card">
      <div class="card-header">Bilangan Permohonan & Selesai Mengikut Bulan</div>
      <div class="card-body"><canvas id="chartBulanTahun"></canvas></div>
    </div>
  </div>
</div>


<!-- ================= KATEGORI 1: UJIAN BERBAYAR ================= -->
<div class="row">
  <div class="col-md-12 mb-4">
    <div class="card">
      <div class="card-header">Status Bayaran - Ujian Berbayar</div>
      <div class="card-body"><canvas id="chartKategori1"></canvas></div>
    </div>
  </div>
</div>

<!-- ================= KATEGORI 3: UJIAN TENDER ================= -->
<div class="row">
  <div class="col-md-12 mb-4">
    <div class="card">
      <div class="card-header">Status Bayaran - Ujian Tender</div>
      <div class="card-body"><canvas id="chartKategori3"></canvas></div>
    </div>
  </div>
</div>


</div> <!-- container -->


<script>
// ================= CHART 1 =================
new Chart(document.getElementById('chartBulan'), {
  type: 'bar',
  data: {
    labels: <?= $short_labels_json ?>,
    datasets: [{
        label: 'Bilangan Permohonan',
        data: <?= $data_json ?>,
        backgroundColor: 'rgba(106,27,154,0.5)',
        borderColor: 'rgba(106,27,154,1)',
        borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    plugins: {
      tooltip: {
        callbacks: {
          title: (ctx) => <?= $tooltips_json ?>[ctx[0].dataIndex]
        }
      }
    },
    scales: { y: { beginAtZero:true } }
  }
});


// ================= CHART 2 =================
new Chart(document.getElementById('chartBulanTahun'), {
  type: 'bar',
  data: {
    labels: <?= $bulan_labels_json ?>,
    datasets: [
      {
        label: 'Jumlah Permohonan',
        data: <?= $permohonan_data_json ?>,
        backgroundColor:'rgba(106,27,154,0.5)',
        borderColor:'rgba(106,27,154,1)',
        borderWidth:1
      },
      {
        label: 'Jumlah Selesai',
        data: <?= $selesai_data_json ?>,
        backgroundColor:'rgba(63,81,181,0.5)',
        borderColor:'#3f51b5',
        borderWidth:1
      }
    ]
  },
  options: { responsive:true, scales:{ y:{ beginAtZero:true } } }
});


// ================= CHART 3 — KATEGORI 1 =================
new Chart(document.getElementById('chartKategori1'), {
  type: 'bar',
  data: {
    labels: <?= $bahagian_kat1 ?>,
    datasets: [
      {
        label: 'TELAH TERIMA',
        data: <?= $telah_kat1 ?>,
        backgroundColor:'#FFEB3B',
        borderColor:'#FBC02D',
        borderWidth:1
      },
      {
        label: 'BELUM TERIMA',
        data: <?= $belum_kat1 ?>,
        backgroundColor:'#FF9800',
        borderColor:'#F57C00',
        borderWidth:1
      }
    ]
  },
  options: {
    responsive:true,
    scales:{ y:{ beginAtZero:true, ticks:{ callback:val=>'RM'+val.toLocaleString() } } }
  }
});


// ================= CHART 4 — KATEGORI 3 =================
new Chart(document.getElementById('chartKategori3'), {
  type: 'bar',
  data: {
    labels: <?= $bahagian_kat3 ?>,
    datasets: [
      {
        label:'TELAH TERIMA',
        data: <?= $telah_kat3 ?>,
        backgroundColor:'#8BC34A',
        borderColor:'#689F38',
        borderWidth:1
      },
      {
        label:'BELUM TERIMA',
        data: <?= $belum_kat3 ?>,
        backgroundColor:'#FF9800',
        borderColor:'#F57C00',
        borderWidth:1
      }
    ]
  },
  options:{
    responsive:true,
    scales:{ y:{ beginAtZero:true, ticks:{ callback:val=>'RM'+val.toLocaleString() } } }
  }
});

</script>

</body>
</html>
