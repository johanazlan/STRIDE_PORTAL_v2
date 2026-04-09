<?php
session_start();

include 'include/protected.php';
include 'functions/functions.php';

require 'config/db.php';
$conn = getDbConnection();

$current_year = date("Y");

//
// =======================
// GRAPH 1 – Permohonan Mengikut Bahagian
// =======================
//
$sql = "SELECT lbp.nama AS nama_bahagian, COUNT(pu.id) AS jumlah
        FROM permohonan_ujian pu
        LEFT JOIN lookup_bahagian_pengguna lbp ON pu.ownership = lbp.id
        WHERE pu.application_id = 2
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


//
// =======================
// GRAPH 2 – Mengikut Bulan (Permohonan & Selesai)
// =======================
//
$sql_bulan = "SELECT 
                MONTH(date_created) AS bulan, 
                COUNT(*) AS jumlah_permohonan,
                SUM(CASE WHEN status_selesai = '1' THEN 1 ELSE 0 END) AS jumlah_selesai
              FROM permohonan_ujian 
              WHERE application_id = 2 AND YEAR(date_created) = ?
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

$bulan_labels_json = json_encode($bulan_labels);
$permohonan_data_json = json_encode($permohonan_data);
$selesai_data_json = json_encode($selesai_data);


//
// =======================
// GRAPH 3 – Status Ujian Mengikut Bahagian
// =======================
//
$sql_status = "
SELECT 
    d.kod AS bahagian,
    SUM(CASE WHEN ru.jenis_permohonan IS NOT NULL THEN 1 ELSE 0 END) AS selesai,
    SUM(CASE WHEN ru.jenis_permohonan IS NULL THEN 1 ELSE 0 END) AS belum
FROM permohonan_ujian a
JOIN applicants c ON a.applicant_id = c.id
JOIN lookup_bahagian_pengguna d ON a.ownership = d.id
LEFT JOIN rekod_ujian ru ON a.stride_id = ru.stride_id
WHERE a.application_id = 2
  AND YEAR(a.date_created) = '$current_year'
GROUP BY d.kod
ORDER BY d.kod ASC";

$res_status = $conn->query($sql_status);

$stat_bahagian = [];
$stat_selesai = [];
$stat_belum = [];

while ($row = $res_status->fetch_assoc()) {
    $stat_bahagian[] = $row['bahagian'];
    $stat_selesai[] = (int)$row['selesai'];
    $stat_belum[] = (int)$row['belum'];
}

$stat_bahagian_json = json_encode($stat_bahagian);
$stat_selesai_json  = json_encode($stat_selesai);
$stat_belum_json    = json_encode($stat_belum);


//
// =======================
// SUMMARY (STRIDE / ATM / AGENSI KERAJAAN)
// =======================
//
$sql_summary = "
SELECT 
    c.category_id,
    SUM(a.nilai_permohonan) AS jumlah,
    COUNT(a.id) AS total_record
FROM permohonan_ujian a
JOIN applicants c ON a.applicant_id = c.id
WHERE a.application_id = 2
  AND YEAR(a.date_created) = '$current_year'
GROUP BY c.category_id
ORDER BY c.category_id ASC;
";

$res_summary = $conn->query($sql_summary);

$summary = [
    1 => ['nama' => 'ATM', 'jumlah' => 0, 'bil' => 0],
    2 => ['nama' => 'Agensi Kerajaan', 'jumlah' => 0, 'bil' => 0],
    3 => ['nama' => 'STRIDE', 'jumlah' => 0, 'bil' => 0]
];

while ($row = $res_summary->fetch_assoc()) {
    $category = (int)$row['category_id'];
    if (isset($summary[$category])) {
        $summary[$category]['jumlah'] = $row['jumlah'];
        $summary[$category]['bil']    = $row['total_record'];
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8">
<title>Statistik</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body { background-color: #f4f4f4; }
.navbar-custom { background-color: #6a1b9a; color:white; }
.navbar-custom .navbar-brand, .navbar-custom .btn { color:white; }
.card-header { background:#9c27b0; color:white; font-weight:bold; }
.bg-purple { background-color: #6a1b9a !important; }
.table-summary td, .table-summary th { text-align:center; vertical-align:middle; }
</style>
</head>

<body>

<nav class="navbar navbar-custom px-4">
  <div class="container-fluid">
    <span class="navbar-brand">Statistik Ujian Tidak Berbayar – <?= $current_year ?></span>
    <a href="dashboard.php" class="btn btn-secondary">Kembali Ke Dashboard</a>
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
            <th>Jumlah (RM)</th>
            <th>Bilangan Permohonan</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>ATM</strong></td>
            <td><div style="text-align:right"><?= number_format($summary[1]['jumlah'], 2) ?></div></td>
            <td><?= $summary[1]['bil'] ?></td>
          </tr>
          <tr>
            <td><strong>Agensi Kerajaan</strong></td>
            <td><div style="text-align:right"><?= number_format($summary[2]['jumlah'], 2) ?></div></td>
            <td><?= $summary[2]['bil'] ?></td>
          </tr>
          <tr>
            <td><strong>STRIDE</strong></td>
            <td><div style="text-align:right"><?= number_format($summary[3]['jumlah'], 2) ?></div></td>
            <td><?= $summary[3]['bil'] ?></td>
          </tr>
		  <?php
		  $totaljumlah = 0;
		  $totalsummary = 0;
		  $totaljumlah = $summary[1]['jumlah'] + $summary[2]['jumlah'] + $summary[3]['jumlah'];
		  $totalsummary = $summary[1]['bil'] + $summary[2]['bil'] + $summary[3]['bil'];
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


<!-- ========== CHART SECTION ========== -->
<div class="container">

<div class="row">

    <!-- GRAPH 1 -->
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header bg-purple text-white">Permohonan Mengikut Bahagian</div>
        <div class="card-body">
          <canvas id="chartBulan"></canvas>
        </div>
      </div>
    </div>

    <!-- GRAPH 2 -->
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header bg-purple text-white">Bilangan Permohonan & Selesai Mengikut Bulan</div>
        <div class="card-body">
          <canvas id="chartBulanTahun"></canvas>
        </div>
      </div>
    </div>

</div>


<!-- GRAPH 3 -->
<div class="row">
    <div class="col-md-12 mb-4">
      <div class="card">
        <div class="card-header bg-purple text-white">Status Ujian Mengikut Bahagian</div>
        <div class="card-body">
          <canvas id="chartStatusBahagian"></canvas>
        </div>
      </div>
    </div>
</div>

</div>


<script>
// GRAPH 1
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
    plugins: {
      tooltip: {
        callbacks: {
          title: ctx => <?= $tooltips_json ?>[ctx[0].dataIndex]
        }
      }
    },
    scales: { y: { beginAtZero:true } }
  }
});

// GRAPH 2
new Chart(document.getElementById('chartBulanTahun'), {
  type: 'bar',
  data: {
    labels: <?= $bulan_labels_json ?>,
    datasets: [
      {
        label: 'Jumlah Permohonan',
        data: <?= $permohonan_data_json ?>,
        backgroundColor: 'rgba(106,27,154,0.5)',
        borderColor: 'rgba(106,27,154,1)'
      },
      {
        label: 'Jumlah Selesai',
        data: <?= $selesai_data_json ?>,
        backgroundColor: 'rgba(63,81,181,0.5)',
        borderColor: '#3f51b5'
      }
    ]
  },
  options: { scales:{ y:{ beginAtZero:true } } }
});

// GRAPH 3
new Chart(document.getElementById('chartStatusBahagian'), {
  type: 'bar',
  data: {
    labels: <?= $stat_bahagian_json ?>,
    datasets: [
      {
        label: 'Selesai',
        data: <?= $stat_selesai_json ?>,
        backgroundColor: '#4CAF50',
        borderColor: '#2E7D32',
        borderWidth: 1
      },
      {
        label: 'Belum Selesai',
        data: <?= $stat_belum_json ?>,
        backgroundColor: '#FF7043',
        borderColor: '#D84315',
        borderWidth: 1
      }
    ]
  },
  options: {
    responsive: true,
    scales: { y:{ beginAtZero:true } }
  }
});
</script>

</body>
</html>
