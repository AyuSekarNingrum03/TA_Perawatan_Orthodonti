<?php
// (BAGIAN PHP 1: Cek Stempel/Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
require '../koneksi.php';

// Ambil jumlah pending saat ini
$q_cek = mysqli_query($conn, "SELECT COUNT(*) as total FROM reservasi WHERE status_reservasi = 'Terkonfirmasi'");
$d_cek = mysqli_fetch_assoc($q_cek);

// Simpan ke session bahwa admin SUDAH melihat jumlah ini
$_SESSION['seen_reservasi_count'] = $d_cek['total'];

// (BAGIAN PHP 2: Logika Filter)
$filter = $_GET['filter'] ?? 'semua';
$sql_where = "";
$params = [];
$types = "";

if ($filter == 'hari_ini') {
    $sql_where = "WHERE r.tanggal_reservasi = CURDATE()";
} elseif ($filter == 'minggu_ini') {
    $sql_where = "WHERE YEARWEEK(r.tanggal_reservasi, 1) = YEARWEEK(CURDATE(), 1)"; 
} elseif ($filter == 'bulan_ini') {
    $sql_where = "WHERE MONTH(r.tanggal_reservasi) = MONTH(CURDATE()) AND YEAR(r.tanggal_reservasi) = YEAR(CURDATE())";
} 
elseif ($filter == 'tanggal' && isset($_GET['date'])) {
    $sql_where = "WHERE r.tanggal_reservasi = ?";
    $params[] = $_GET['date']; 
    $types = "s";
}

// (BAGIAN PHP 3: Ambil Data Reservasi)
$sql = "SELECT 
            r.id_reservasi, 
            r.tanggal_reservasi, 
            r.jam_reservasi, 
            r.agenda, 
            r.status_reservasi,
            r.nama_pasien,
            r.no_hp_pasien,  -- [BARU] Ambil kolom no_hp_pasien
            d.nama_lengkap AS nama_dokter
        FROM reservasi r
        JOIN master_dokter d ON r.id_dokter = d.id_dokter
        $sql_where
        ORDER BY r.tanggal_reservasi ASC, r.jam_reservasi ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result_reservasi = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Daftar Reservasi | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>

  <?php include 'sidebar_admin.php'; ?>
  
  <?php include 'header_admin.php'; ?>

  <div class="pc-container">
    <div class="pc-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-6">
              <div class="page-header-title"><h5 class="m-b-10">Daftar Reservasi</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Reservasi</li>
              </ul>
            </div>
            <div class="col-md-6 text-md-end">
                <a href="tambah_reservasi.php" class="btn btn-primary">
                    <i class="ti ti-plus me-1"></i> Tambah Reservasi
                </a>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
          
          <?php 
            // Panggil file kalender dinamis
            include '../komponen_kalender.php'; 
          ?>

          <div class="btn-group w-100 mb-3" role="group" aria-label="Filter Reservasi">
            <a href="reservasi_pasien.php?filter=semua" 
               class="btn <?php echo ($filter == 'semua') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
              Semua
            </a>
            <a href="reservasi_pasien.php?filter=hari_ini" 
               class="btn <?php echo ($filter == 'hari_ini') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
              Hari Ini
            </a>
            <a href="reservasi_pasien.php?filter=minggu_ini" 
               class="btn <?php echo ($filter == 'minggu_ini') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
              Minggu Ini
            </a>
            <a href="reservasi_pasien.php?filter=bulan_ini" 
               class="btn <?php echo ($filter == 'bulan_ini') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
              Bulan Ini
            </a>
          </div>

          <div class="card">
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Pasien</th>
                      <th>No HP</th> <th>Dokter</th>
                      <th>Tanggal</th>
                      <th>Jam</th>
                      <th>Agenda</th>
                      <th style="width: 10%;">Status</th>
                      <th class="text-center" style="width: 10%;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                      if (mysqli_num_rows($result_reservasi) > 0) {
                        while($reservasi = mysqli_fetch_assoc($result_reservasi)) {
                          
                          $tgl_formatted = date('d M Y', strtotime($reservasi['tanggal_reservasi']));
                          $jam_formatted = date('H:i', strtotime($reservasi['jam_reservasi']));
                          
                          $status_badge = '';
                          switch ($reservasi['status_reservasi']) {
                            case 'Tidak Datang': $status_badge = '<span class="badge bg-light-warning">No-show</span>'; break;
                            case 'Terkonfirmasi': $status_badge = '<span class="badge bg-light-success">Terkonfirmasi</span>'; break;
                            case 'Dibatalkan': $status_badge = '<span class="badge bg-light-danger">Dibatalkan</span>'; break;
                            case 'Selesai': $status_badge = '<span class="badge bg-light-secondary">Selesai</span>'; break;
                          }
                    ?>
                    <tr>
                      <td><?php echo htmlspecialchars($reservasi['nama_pasien']); ?></td>
                      <td><?php echo htmlspecialchars($reservasi['no_hp_pasien']); ?></td> <td><?php echo htmlspecialchars($reservasi['nama_dokter']); ?></td>
                      <td><?php echo $tgl_formatted; ?></td>
                      <td><?php echo $jam_formatted; ?></td>
                      <td><?php echo htmlspecialchars($reservasi['agenda']); ?></td>
                      <td><?php echo $status_badge; ?></td>
                      <td class="text-center">
                        <a href="edit_reservasi.php?id=<?php echo $reservasi['id_reservasi']; ?>" class="btn btn-sm btn-light-primary" title="Edit/Batal">
                            <i class="ti ti-pencil"></i>
                        </a>
                      </td>
                    </tr>
                    <?php
                        } // Akhir loop while
                      } else {
                        echo '<tr><td colspan="8" class="text-center">Tidak ada data reservasi untuk filter ini.</td></tr>';
                      }
                      mysqli_stmt_close($stmt);
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/plugins/simplebar.min.js"></script>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
  <script src="../assets/js/fonts/custom-font.js"></script>
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>

</body>
</html>