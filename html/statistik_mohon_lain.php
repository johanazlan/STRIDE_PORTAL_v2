<?php

session_start();

include 'include/protected.php';
include 'functions/functions.php';

require 'config/db.php';
$conn = getDbConnection();

$current_year = date("Y");

// Query for statistics by jenis perkhidmatan
$sql = "SELECT ljpl.nama, COUNT(pll.application_id) as total
        FROM permohonan_lain_lain pll, lookup_jenis_perkhidmatan_lain ljpl
        WHERE pll.application_id = ljpl.id
        GROUP BY ljpl.nama";
$result = $conn->query($sql);

$stat_labels = [];
$stat_data = [];

while ($row = $result->fetch_assoc()) {
    $stat_labels[] = $row['nama'];
    $stat_data[] = $row['total'];
}

$stat_labels_json = json_encode($stat_labels);
$stat_data_json = json_encode($stat_data);



// Query for unique officer and category

$stmt = $conn->prepare("
    SELECT u.name AS officer_name, ljpl.nama AS kategori, COUNT(*) AS jumlah
    FROM permohonan_lain_lain pll
    JOIN pll_ahli pa ON pll.stride_id = pa.stride_id
    JOIN users u ON pa.ahli_nama = u.id
    JOIN lookup_jenis_perkhidmatan_lain ljpl ON pll.application_id = ljpl.id
    WHERE YEAR(pll.date_created) = ?
    GROUP BY u.name, ljpl.nama
    ORDER BY u.name, ljpl.nama
");
$stmt->bind_param("s", $current_year);
$stmt->execute();
$result = $stmt->get_result();

// Build unique officer and category arrays
$officer_labels = [];
$category_labels = [];
$temp = [];

while ($row = $result->fetch_assoc()) {
    $officer = $row['officer_name'];
    $kategori = $row['kategori'];
    $jumlah = (int)$row['jumlah'];
    if (!in_array($officer, $officer_labels)) $officer_labels[] = $officer;
    if (!in_array($kategori, $category_labels)) $category_labels[] = $kategori;
    $temp[$officer][$kategori] = $jumlah;
}

// Build data array for each category (for Chart.js grouped bar chart)
$datasets = [];
foreach ($category_labels as $cat) {
    $data = [];
    foreach ($officer_labels as $officer) {
        $data[] = isset($temp[$officer][$cat]) ? $temp[$officer][$cat] : 0;
    }
    $datasets[] = [
        "label" => $cat,
        "data" => $data,
        // Optionally: Add backgroundColor for each category if you want
    ];
}

$officer_labels_json = json_encode($officer_labels);
$datasets_json = json_encode($datasets);




?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Statistik</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background-color: #f4f4f4;
    }
    .navbar-custom {
      background-color: #6a1b9a;
      color: white;
    }
    .navbar-custom .navbar-brand,
    .navbar-custom .nav-link,
    .navbar-custom .btn {
      color: white;
    }
    .card-header {
      background-color: #9c27b0;
      color: white;
      font-weight: bold;
    }
	
	.bg-purple {
  background-color: #6a1b9a !important;
}
.text-white {
  color: white !important;
}
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-custom px-4">
  <div class="container-fluid">
    <span class="navbar-brand">Statistik Permohonan Lain-Lain Bagi Tahun <?php echo $current_year; ?></span>
    <div class="ms-auto">
     <a href="dashboard.php" class="btn btn-secondary">Kembali Ke Dashboard</a>
    </div>
  </div>
</nav>

<!-- Charts Section -->

<div class="container mt-4">
 
<div class="row">
  <div class="col-md-6 mx-auto mb-4">
    <div class="card">
      <div class="card-header bg-purple text-white">Permohonan Mengikut Jenis Perkhidmatan Lain-Lain</div>
      <div class="card-body">
        <canvas id="chartPerkhidmatan"></canvas>
      </div>
    </div>
  </div>



  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header bg-purple text-white">
        Penglibatan Ahli Mengikut Kategori (<?php echo $current_year;?>)
      </div>
      <div class="card-body">
        <canvas id="ahliKategoriChart"></canvas>
      </div>
    </div>
  </div>
</div>



</div>


<script>
const ctxPerkhidmatan = document.getElementById('chartPerkhidmatan').getContext('2d');

const chartPerkhidmatan = new Chart(ctxPerkhidmatan, {
  type: 'bar',
  data: {
    labels: <?= $stat_labels_json ?>,
    datasets: [{
      label: 'Bilangan Permohonan',
      data: <?= $stat_data_json ?>,
      backgroundColor: 'rgba(255, 193, 7, 0.6)',  // Amber
      borderColor: 'rgba(255, 193, 7, 1)',
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { display: false }
    },
    scales: {
      y: {
        beginAtZero: true,
        ticks: { precision: 0 }
      }
    }
  }
});
</script>


<script>
const officerLabels = <?= $officer_labels_json ?>;
const ahliDatasets = <?= $datasets_json ?>;

const ctxAhliKategori = document.getElementById('ahliKategoriChart').getContext('2d');
const ahliKategoriChart = new Chart(ctxAhliKategori, {
    type: 'bar',
    data: {
        labels: officerLabels,
        datasets: ahliDatasets
    },
    options: {
        responsive: true,
        plugins: {
            tooltip: { mode: 'index', intersect: false },
            legend: { position: 'top' }
        },
        scales: {
            x: { stacked: true },
            y: { beginAtZero: true, stacked: true, ticks: { precision: 0 } }
        }
    }
});
</script>


</body>
</html> 