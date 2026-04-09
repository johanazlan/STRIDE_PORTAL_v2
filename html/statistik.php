<?php

session_start();

include 'include/protected.php';
include 'functions/functions.php';

require 'config/db.php';
$conn = getDbConnection();

$current_year = date("Y");

// Dapatkan bilangan permohonan per bahagian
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

$labels_json = json_encode($labels);         // Full names
$data_json = json_encode($data);
$short_labels_json = json_encode($shortLabels);
$tooltips_json = json_encode($tooltips);



// Current year
$sql_bulan = "SELECT 
                MONTH(date_created) AS bulan, 
                COUNT(*) AS jumlah_permohonan,
                SUM(CASE WHEN status_selesai = '1' THEN 1 ELSE 0 END) AS jumlah_selesai
              FROM permohonan_ujian 
              WHERE application_id = 1 AND YEAR(date_created) = ?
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
    <span class="navbar-brand">Statistik Ujian Berbayar Bagi Tahun <?php echo $current_year; ?></span>
    <div class="ms-auto">
     <a href="dashboard.php" class="btn btn-secondary">Kembali Ke Dashboard</a>
    </div>
  </div>
</nav>

<!-- Charts Section -->

<div class="container mt-4">
  <div class="row">
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header bg-purple text-white">Permohonan Mengikut Bahagian</div>
        <div class="card-body">
          <canvas id="chartBulan"></canvas>
        </div>
      </div>
    </div>
  


   <div class="col-md-6 mb-4">
  <div class="card">
    <div class="card-header bg-purple text-white">Bilangan Permohonan & Status Selesai Mengikut Bulan</div>
    <div class="card-body">
      <canvas id="chartBulanTahun"></canvas>
    </div>
  </div>
</div>
	
	
  </div>



<script>
const ctx = document.getElementById('chartBulan').getContext('2d');

const chart = new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= $short_labels_json ?>, // Short labels: B1, B2, B3...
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
          title: function(context) {
            const index = context[0].dataIndex;
            const fullLabels = <?= $tooltips_json ?>;
            return fullLabels[index]; // Show full bahagian name in tooltip
          }
        }
      }
    },
    scales: {
      x: {
        ticks: {
          callback: function(value, index) {
            return this.getLabelForValue(index); // Show short label (e.g., B1)
          }
        }
      },
      y: {
        beginAtZero: true,
        ticks: {
          precision: 0
        }
      }
    }
  }
});



  // Chart for Tujuan

const ctxBulanTahun = document.getElementById('chartBulanTahun').getContext('2d');

const chartBulanTahun = new Chart(ctxBulanTahun, {
  type: 'bar',
  data: {
    labels: <?= $bulan_labels_json ?>,
    datasets: [
      {
        label: 'Jumlah Permohonan',
        data: <?= $permohonan_data_json ?>,
        backgroundColor: 'rgba(106, 27, 154, 0.5)',
        borderColor: 'rgba(106, 27, 154, 1)',
        borderWidth: 1
      },
      {
        label: 'Jumlah Selesai',
        data: <?= $selesai_data_json ?>,
        backgroundColor: 'rgba(63, 81, 181, 0.5)',
        borderColor: '#3f51b5',
        borderWidth: 1
      }
    ]
  },
  options: {
    responsive: true,
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          precision: 0
        }
      }
    }
  }
});




</script>

</body>
</html> 