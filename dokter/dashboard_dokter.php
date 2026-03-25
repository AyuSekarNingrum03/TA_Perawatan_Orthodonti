<?php
session_start();
require '../koneksi.php'; // Pastikan path koneksi benar

// CEK: Apakah yang datang ini DOKTER?
if (!isset($_SESSION['is_login_dokter'])) {
    header("Location: login_dokter.php");
    exit;
}

$id_dokter = $_SESSION['id_dokter'];

// --- QUERY DATA STATISTIK KARTU (SAMA SEPERTI SEBELUMNYA) ---

// 1. Total Pasien Aktif
$q_aktif = "SELECT COUNT(DISTINCT id_pasien) as total FROM penjadwalan_behel 
            WHERE id_dokter = '$id_dokter' AND status_pemasangan = 'Selesai' 
            AND id_pasien NOT IN (SELECT id_pasien FROM master_pasien WHERE status_perawatan = 'Selesai')";
$d_aktif = mysqli_fetch_assoc(mysqli_query($conn, $q_aktif));
$total_aktif = $d_aktif['total'];

// 2. Total Pasien Selesai
$q_lulus = "SELECT COUNT(DISTINCT id_pasien) as total FROM master_pasien 
            WHERE status_perawatan = 'Selesai' 
            AND id_pasien IN (SELECT id_pasien FROM penjadwalan_behel WHERE id_dokter = '$id_dokter')";
$d_lulus = mysqli_fetch_assoc(mysqli_query($conn, $q_lulus));
$total_lulus = $d_lulus['total'];

// 3. Jadwal Hari Ini
$today = date('Y-m-d');
$d_tp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT count(*) as total FROM penjadwalan_behel WHERE id_dokter='$id_dokter' AND tanggal_pemasangan='$today' AND status_pemasangan='Terjadwal'"));
$d_tk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT count(*) as total FROM jadwal_kontrol_behel WHERE id_dokter='$id_dokter' AND tanggal_kontrol='$today' AND status_kontrol='Terjadwal'"));
$total_today = $d_tp['total'] + $d_tk['total'];

// --- QUERY DATA GRAFIK BARU (STACKED BAR CHART 7 HARI) ---

$chart_date = [];
$data_reservasi = []; // Hitam (Reservasi Baru)
$data_pasang = [];    // Hijau (Pasang Behel)
$data_kontrol = [];   // Biru (Kontrol Rutin)

for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $tgl_label = date('d M', strtotime("-$i days"));
    
    // 1. Hitung Reservasi Baru (Status: Menunggu/Terkonfirmasi)
    $q1 = "SELECT COUNT(*) as total FROM reservasi WHERE id_dokter='$id_dokter' AND tanggal_reservasi='$tgl'";
    $d1 = mysqli_fetch_assoc(mysqli_query($conn, $q1));
    
    // 2. Hitung Pasang Behel (Status: Selesai/Terjadwal)
    $q2 = "SELECT COUNT(*) as total FROM penjadwalan_behel WHERE id_dokter='$id_dokter' AND tanggal_pemasangan='$tgl'";
    $d2 = mysqli_fetch_assoc(mysqli_query($conn, $q2));

    // 3. Hitung Kontrol Rutin (Status: Selesai/Terjadwal)
    $q3 = "SELECT COUNT(*) as total FROM jadwal_kontrol_behel WHERE id_dokter='$id_dokter' AND tanggal_kontrol='$tgl'";
    $d3 = mysqli_fetch_assoc(mysqli_query($conn, $q3));
    
    $chart_date[] = $tgl_label;
    $data_reservasi[] = (int)$d1['total'];
    $data_pasang[] = (int)$d2['total'];
    $data_kontrol[] = (int)$d3['total'];
}

// --- QUERY GRAFIK GENDER (TETAP SAMA) ---
$gender_label = [];
$gender_data = [];
$q_gender = "SELECT p.jenis_kelamin, COUNT(DISTINCT pb.id_pasien) as total 
             FROM penjadwalan_behel pb
             JOIN master_pasien p ON pb.id_pasien = p.id_pasien
             WHERE pb.id_dokter = '$id_dokter'
             GROUP BY p.jenis_kelamin";
$res_gender = mysqli_query($conn, $q_gender);
while($row = mysqli_fetch_assoc($res_gender)){
    $label = !empty($row['jenis_kelamin']) ? $row['jenis_kelamin'] : 'Lainnya';
    if ($label == 'L') $label = 'Laki-laki';
    if ($label == 'P') $label = 'Perempuan';
    $gender_label[] = $label;
    $gender_data[] = (int)$row['total'];
}
if(empty($gender_data)) { $gender_label=['Data Kosong']; $gender_data=[0]; }


// --- QUERY TABEL JADWAL HARI INI ---
$q_jadwal_today = "
    SELECT 'Pemasangan' as jenis, p.nama_lengkap, pb.jam_pemasangan as jam, pb.status_pemasangan as status
    FROM penjadwalan_behel pb
    JOIN master_pasien p ON pb.id_pasien = p.id_pasien
    WHERE pb.id_dokter = '$id_dokter' AND pb.tanggal_pemasangan = '$today' AND pb.status_pemasangan = 'Terjadwal'
    UNION ALL
    SELECT 'Kontrol' as jenis, p.nama_lengkap, jk.jam_kontrol as jam, jk.status_kontrol as status
    FROM jadwal_kontrol_behel jk
    JOIN master_pasien p ON jk.id_pasien = p.id_pasien
    WHERE jk.id_dokter = '$id_dokter' AND jk.tanggal_kontrol = '$today' AND jk.status_kontrol = 'Terjadwal'
    ORDER BY jam ASC LIMIT 5
";
$r_jadwal_today = mysqli_query($conn, $q_jadwal_today);

// Info Dokter Login
$d_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM master_dokter WHERE id_dokter = '$id_dokter'"));
$foto_profil = (!empty($d_info['foto_profil_path'])) ? "../" . $d_info['foto_profil_path'] : "../assets/images/user/avatar-2.jpg";
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Dashboard Dokter | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
  
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

  <style>
      .card-stat { transition: all 0.3s ease; border: none; }
      .card-stat:hover { transform: translateY(-5px); box-shadow: 0 8px 15px rgba(0,0,0,0.1); }
      .bg-soft-primary { background-color: #e3f2fd; color: #2196f3; }
      .bg-soft-success { background-color: #e8f5e9; color: #4caf50; }
      .bg-soft-warning { background-color: #fff8e1; color: #ffc107; }
  </style>
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  
<div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>

<nav class="pc-sidebar">
  <div class="navbar-wrapper">
    <div class="m-header">
      <a href="dashboard_dokter.php" class="b-brand text-primary">
        <img src="../assets/images/logo-dark.svg" class="img-fluid logo-lg" alt="logo">
      </a>
    </div>
    <div class="navbar-content">
      <ul class="pc-navbar">
        <li class="pc-item active"><a href="dashboard_dokter.php" class="pc-link"><span class="pc-micon"><i class="ti ti-dashboard"></i></span><span class="pc-mtext">Dashboard</span></a></li>
        <li class="pc-item"><a href="jadwal_saya.php" class="pc-link"><span class="pc-micon"><i class="ti ti-calendar-event"></i></span><span class="pc-mtext">Jadwal Saya</span></a></li>
        <li class="pc-item"><a href="daftar_pasien_dokter.php" class="pc-link"><span class="pc-micon"><i class="ti ti-users"></i></span><span class="pc-mtext">Daftar Pasien</span></a></li>
      </ul>
    </div>
  </div>
</nav>

<header class="pc-header">
  <div class="header-wrapper"> 
    <div class="me-auto pc-mob-drp">
      <ul class="list-unstyled">
        <li class="pc-h-item header-mobile-collapse"><a href="#" class="pc-head-link ms-0" id="sidebar-hide"><i class="ti ti-menu-2"></i></a></li>
      </ul>
    </div>
    <div class="ms-auto">
      <ul class="list-unstyled">
        <li class="dropdown pc-h-item header-user-profile">
          <a class="pc-head-link dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
            <img src="<?php echo $foto_profil; ?>" alt="user-image" class="user-avtar">
            <span><?php echo htmlspecialchars($d_info['nama_lengkap']); ?></span>
          </a>
          <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
            <div class="dropdown-header">
              <div class="d-flex mb-1">
                <div class="flex-shrink-0"><img src="<?php echo $foto_profil; ?>" alt="user-image" class="user-avtar wid-35"></div>
                <div class="flex-grow-1 ms-3">
                  <h6 class="mb-1"><?php echo htmlspecialchars($d_info['nama_lengkap']); ?></h6>
                  <span><?php echo htmlspecialchars($d_info['spesialisasi']); ?></span>
                </div>
              </div>
            </div>
            <hr class="border-secondary border-opacity-50 my-0">
            <a href="profil_dokter.php" class="dropdown-item"><i class="ti ti-user me-2"></i> <span>Lihat Profil Saya</span></a>
            <a href="ubah_password_dokter.php" class="dropdown-item"><i class="ti ti-lock me-2"></i> <span>Ubah Password</span></a>
            <hr class="border-secondary border-opacity-50 my-0">
            <div class="p-3"><div class="d-grid"><a href="logout_dokter.php" class="btn btn-primary"><i class="ti ti-logout me-2"></i>Logout</a></div></div>
          </div>
        </li>
      </ul>
    </div>
  </div>
</header>

<div class="pc-container">
  <div class="pc-content">
    
    <div class="page-header">
      <div class="page-block">
        <div class="row align-items-center">
          <div class="col-md-12">
            <div class="page-header-title"><h5 class="m-b-10">Dashboard Dokter</h5></div>
            <ul class="breadcrumb">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item">Dashboard</li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 col-xl-4">
        <div class="card card-stat">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-2 f-w-400 text-muted">Pasien Aktif</h6>
                    <h3 class="mb-0"><?php echo $total_aktif; ?></h3>
                </div>
                <div class="avtar avtar-l bg-soft-primary rounded-circle"><i class="ti ti-users f-24"></i></div>
            </div>
            <p class="mb-0 text-muted text-sm mt-3"><span class="text-primary"><i class="ti ti-arrow-up-right"></i></span> Sedang dalam perawatan</p>
          </div>
        </div>
      </div>
      
      <div class="col-md-6 col-xl-4">
        <div class="card card-stat">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-2 f-w-400 text-muted">Pasien Selesai</h6>
                    <h3 class="mb-0"><?php echo $total_lulus; ?></h3>
                </div>
                <div class="avtar avtar-l bg-soft-success rounded-circle"><i class="ti ti-circle-check f-24"></i></div>
            </div>
            <p class="mb-0 text-muted text-sm mt-3"><span class="text-success"><i class="ti ti-award"></i></span> Perawatan tuntas</p>
          </div>
        </div>
      </div>
      
      <div class="col-md-6 col-xl-4">
        <div class="card card-stat">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-2 f-w-400 text-muted">Jadwal Hari Ini/Pasien</h6>
                    <h3 class="mb-0"><?php echo $total_today; ?></h3>
                </div>
                <div class="avtar avtar-l bg-soft-warning rounded-circle"><i class="ti ti-calendar-event f-24"></i></div>
            </div>
            <p class="mb-0 text-muted text-sm mt-3"><span class="text-warning"><i class="ti ti-clock"></i></span> Perlu ditangani</p>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
        
        <div class="col-md-12 col-xl-8">
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Aktivitas Saya (7 Hari Terakhir)</h5>
                    <i class="ti ti-activity text-primary fs-4"></i>
                </div>
                <div class="card-body">
                    <div id="chartVisit" style="min-height: 320px;"></div>
                </div>
            </div>

            <h5 class="mb-3">Jadwal Praktik Hari Ini (<?php echo date('d M Y'); ?>)</h5>
            <div class="card tbl-card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless mb-0">
                            <thead>
                                <tr>
                                    <th>JAM</th>
                                    <th>PASIEN</th>
                                    <th>TIPE</th>
                                    <th class="text-end">STATUS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($r_jadwal_today) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($r_jadwal_today)): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?php echo substr($row['jam'], 0, 5); ?></span></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avtar avtar-xs bg-light-primary rounded-circle me-2">
                                                    <?php echo strtoupper(substr($row['nama_lengkap'], 0, 1)); ?>
                                                </div>
                                                <h6 class="mb-0"><?php echo $row['nama_lengkap']; ?></h6>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if($row['jenis'] == 'Pemasangan'): ?>
                                                <span class="badge bg-light-warning text-warning border border-warning">Pasang Behel</span>
                                            <?php else: ?>
                                                <span class="badge bg-light-info text-info border border-info">Kontrol Rutin</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <span class="badge bg-success rounded-pill">Terjadwal</span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <i class="ti ti-coffee f-24 mb-2 d-block"></i>
                                            Tidak ada jadwal pasien hari ini.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="text-end mt-2">
                <a href="jadwal_saya.php" class="btn btn-primary btn-sm rounded-pill px-3">Lihat Semua Jadwal <i class="ti ti-arrow-right ms-1"></i></a>
            </div>
        </div>

        <div class="col-md-12 col-xl-4">
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Profil Pasien Saya</h5>
                </div>
                <div class="card-body d-flex justify-content-center align-items-center" style="min-height: 300px;">
                    <div id="chartGender" class="w-100"></div>
                </div>
            </div>

            <h5 class="mb-3">Akses Cepat</h5>
            <div class="card">
                <div class="list-group list-group-flush">
                    <a href="jadwal_saya.php" class="list-group-item list-group-item-action d-flex align-items-center p-3">
                        <div class="avtar avtar-s bg-light-primary rounded-circle me-3"><i class="ti ti-calendar-plus f-18"></i></div>
                        <div>
                            <h6 class="mb-1">Kelola Jadwal</h6>
                            <p class="mb-0 text-muted f-12">Input tindakan pasien</p>
                        </div>
                        <i class="ti ti-chevron-right ms-auto text-muted"></i>
                    </a>
                    <a href="daftar_pasien_dokter.php" class="list-group-item list-group-item-action d-flex align-items-center p-3">
                        <div class="avtar avtar-s bg-light-success rounded-circle me-3"><i class="ti ti-file-text f-18"></i></div>
                        <div>
                            <h6 class="mb-1">Rekam Medis</h6>
                            <p class="mb-0 text-muted f-12">Lihat riwayat pasien</p>
                        </div>
                        <i class="ti ti-chevron-right ms-auto text-muted"></i>
                    </a>
                    <a href="profil_dokter.php" class="list-group-item list-group-item-action d-flex align-items-center p-3">
                        <div class="avtar avtar-s bg-light-warning rounded-circle me-3"><i class="ti ti-user f-18"></i></div>
                        <div>
                            <h6 class="mb-1">Profil Saya</h6>
                            <p class="mb-0 text-muted f-12">Update biodata</p>
                        </div>
                        <i class="ti ti-chevron-right ms-auto text-muted"></i>
                    </a>
                </div>
            </div>
        </div>

    </div>
    
  </div>
</div>

<script src="../assets/js/plugins/popper.min.js"></script>
<script src="../assets/js/plugins/bootstrap.min.js"></script>
<script src="../assets/js/pcoded.js"></script>
<script src="../assets/js/plugins/feather.min.js"></script>
<script>layout_change('light');</script>

<script>
    // --- DATA DARI PHP KE JS ---
    const dataGender = <?php echo json_encode($gender_data); ?>;
    const labelGender = <?php echo json_encode($gender_label); ?>;
    
    // Stacked Bar Data
    const visitDate = <?php echo json_encode($chart_date); ?>;
    const resData = <?php echo json_encode($data_reservasi); ?>;
    const pasangData = <?php echo json_encode($data_pasang); ?>;
    const kontrolData = <?php echo json_encode($data_kontrol); ?>;

    // --- CHART 1: GENDER PASIEN (PIE CHART) ---
    if (dataGender.length > 0 && dataGender.some(val => val > 0)) {
        var optionsGender = {
          series: dataGender,
          chart: {
            width: '100%',
            height: 300,
            type: 'pie',
          },
          labels: labelGender,
          colors: ['#4680ff', '#ff5252', '#feb019'], 
          legend: { position: 'bottom' },
          dataLabels: { enabled: true }
        };
        var chartGender = new ApexCharts(document.querySelector("#chartGender"), optionsGender);
        chartGender.render();
    } else {
        document.querySelector("#chartGender").innerHTML = "<p class='text-center text-muted mt-5'>Belum ada data pasien.</p>";
    }

    // --- CHART 2: STACKED BAR CHART (KUNJUNGAN) ---
    var optionsVisit = {
      series: [
        { name: 'Reservasi Baru', data: resData },
        { name: 'Pasang Behel', data: pasangData },
        { name: 'Kontrol Rutin', data: kontrolData }
      ],
      chart: {
        type: 'bar',
        height: 320,
        stacked: true, // INI KUNCINYA AGAR BERTUMPUK
        toolbar: { show: false }
      },
      plotOptions: {
        bar: {
          borderRadius: 4,
          columnWidth: '40%',
        }
      },
      dataLabels: { enabled: false },
      xaxis: {
        categories: visitDate,
        labels: { style: { fontSize: '12px' } }
      },
      // Warna: Hitam (Reservasi), Hijau (Pasang), Biru (Kontrol)
      colors: ['#343a40', '#20c997', '#4680ff'], 
      grid: { borderColor: '#f1f1f1' },
      legend: { position: 'top', horizontalAlign: 'right' }
    };
    
    var chartVisit = new ApexCharts(document.querySelector("#chartVisit"), optionsVisit);
    chartVisit.render();
</script>

</body>
</html>