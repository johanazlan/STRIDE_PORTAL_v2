<?php

session_start();

include 'include/protected.php';
include 'functions/functions.php';

require 'config/db.php';
$conn = getDbConnection();

$current_year = date("Y");


// ======================================================================
// 1. GRAPH STATUS BAYARAN (APPLICATION ID = 3, UJIAN TENDER)
// ======================================================================

$sql_status_bayaran = "
    SELECT 
        b.kod AS nama_bahagian,
        c.status_pembayaran,
        SUM(c.quotation_amount) AS jumlah
    FROM permohonan_ujian a
    JOIN lookup_bahagian_pengguna b ON a.ownership = b.id
    JOIN senarai_sebut_harga c ON a.stride_id = c.portal_id
    WHERE YEAR(a.tarikh_terima_surat) = '".$current_year."'
      AND a.application_id = 3
    GROUP BY b.kod, c.status_pembayaran
    ORDER BY b.kod;
";

$res_stat = $conn->query($sql_status_bayaran);

$kategoriTender = [];

while ($row = $res_stat->fetch_assoc()) {

    $bahg = $row['nama_bahagian'];

    if (!isset($kategoriTender[$bahg])) {
        $kategoriTender[$bahg] = [
            'TELAH TERIMA' => 0,
            'BELUM TERIMA' => 0
        ];
    }

    $status = ($row['status_pembayaran'] === 'PAID')
                ? 'TELAH TERIMA'
                : 'BELUM TERIMA';

    $kategoriTender[$bahg][$status] = (float)$row['jumlah'];
}

// Convert for Chart.js
$bahgTender_json  = json_encode(array_keys($kategoriTender));
$telahTender_json = json_encode(array_column($kategoriTender, 'TELAH TERIMA'));
$belumTender_json = json_encode(array_column($kategoriTender, 'BELUM TERIMA'));


// ======================================================================
// 2. PERMOHONAN MENGIKUT BAHAGIAN
// ======================================================================

$sql = "SELECT lbp.nama AS nama_bahagian, COUNT(pu.id) AS jumlah
        FROM permohonan_ujian pu
        LEFT JOIN lookup_bahagian_pengguna lbp ON pu.ownership = lbp.id
        WHERE pu.application_id = 3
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
// 3. PERMOHONAN & SELESAI MENGIKUT BULAN
// ======================================================================

$sql_bulan = "SELECT 
                MONTH(date_created) AS bulan, 
                COUNT(*) AS jumlah_permohonan,
                SUM(CASE WHEN status_selesai = '1' THEN 1 ELSE 0 END) AS jumlah_selesai
              FROM permohonan_ujian 
              WHERE application_id = 3 AND YEAR(date_created) = ?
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

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Statistik Ujian Tender</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    body { background-color: #f4f4f4; }
    .navbar-custom { background-color: #6a1b9a; color:white; }
    .navbar-custom .navbar-brand, .navbar-custom .btn { color:white; }
    .card-header { background-color:#9c27b0; color:white; font-weight:bold; }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom px-4">
  <div class="container-fluid">
    <span class="navbar-brand">Statistik Ujian Tender Bagi Tahun <?= $current_year ?></span>
    <div class="ms-auto">
     <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
    </div>
  </div>
</nav>



<div class="container mt-4">

<div class="row">
  <!-- Permohonan Mengikut Bahagian -->
  <div class="col-md-6 mb-4">
    <div class="card">
      <div class="card-header">Permohonan Mengikut Bahagian</div>
      <div class="card-body"><canvas id="chartBulan"></canvas></div>
    </div>
  </div>

  <!-- Permohonan & Selesai Mengikut Bulan -->
  <div class="col-md-6 mb-4">
    <div class="card">
      <div class="card-header">Bilangan Permohonan & Status Selesai Mengikut Bulan</div>
      <div class="card-body"><canvas id="chartBulanTahun"></canvas></div>
    </div>
  </div>
</div>

<!-- NEW GRAPH: STATUS BAYARAN -->
<div class="row">
  <div class="col-md-12 mb-4">
    <div class="card">
      <div class="card-header">Status Bayaran Mengikut Bahagian (Ujian Tender)</div>
      <div class="card-body"><canvas id="chartStatusTender"></canvas></div>
    </div>
  </div>
</div>

</div> <!-- container -->



<script>
// ==================== GRAPH 1 ====================
new Chart(document.getElementById('chartBulan'), {
  type: 'bar',
  data: {
    labels: <?= $short_labels_json ?>,
    datasets: [{
      label: 'Bilangan Permohonan',
      data: <?= $data_json ?>,
      backgroundColor: 'rgba(106, 27, 154, 0.5)',
      borderColor: 'rgba(106, 27, 154, 1)',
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


// ==================== GRAPH 2 ====================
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


// ==================== GRAPH 3 (NEW) ====================
new Chart(document.getElementById('chartStatusTender'), {
  type: 'bar',
  data: {
    labels: <?= $bahgTender_json ?>,
    datasets: [
      {
        label:'TELAH TERIMA',
        data: <?= $telahTender_json ?>,
        backgroundColor:'#8BC34A',
        borderColor:'#689F38',
        borderWidth:1
      },
      {
        label:'BELUM TERIMA',
        data: <?= $belumTender_json ?>,
        backgroundColor:'#FF9800',
        borderColor:'#F57C00',
        borderWidth:1
      }
    ]
  },
  options:{
    responsive:true,
    scales:{
      y:{
        beginAtZero:true,
        ticks:{ callback:(val)=>'RM'+val.toLocaleString() } 
      }
    }
  }
});
</script>

</body>
</html>
