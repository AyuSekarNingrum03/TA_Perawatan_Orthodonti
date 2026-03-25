<?php
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username']; // Ambil username session
require '../koneksi.php';

// 1. Ambil ID Jadwal dari URL
$id_jadwal = $_GET['id'] ?? null;
if (!$id_jadwal) {
    header("Location: pembayaran_dan_cicilan.php");
    exit;
}

// 2. Ambil Data Utama
$sql = "SELECT j.*, p.nama_lengkap AS nama_pasien, p.no_rm, pk.nama_paket 
        FROM penjadwalan_behel j
        JOIN master_pasien p ON j.id_pasien = p.id_pasien
        JOIN master_paket pk ON j.id_paket = pk.id_paket
        WHERE j.id_jadwal_behel = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_jadwal);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    echo "Data tidak ditemukan.";
    exit;
}

// 3. Hitung Riwayat Pembayaran
$sql_history = "SELECT 
                    SUM(nominal_bayar) as total_sudah_bayar, 
                    COUNT(id_pembayaran) as jumlah_kali_bayar 
                FROM pembayaran_cicilan 
                WHERE id_jadwal_behel = ?";

$stmt_hist = mysqli_prepare($conn, $sql_history);
mysqli_stmt_bind_param($stmt_hist, "i", $id_jadwal);
mysqli_stmt_execute($stmt_hist);
$hist = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_hist));

// 4. Kalkulasi
$total_tagihan      = $data['total_biaya_disepakati'];
$sudah_bayar        = $hist['total_sudah_bayar'] ?? 0;
$sisa_tagihan       = $total_tagihan - $sudah_bayar;
$cicilan_ke_berikutnya = ($hist['jumlah_kali_bayar'] ?? 0) + 1;

$estimasi_per_bulan = 0;
if ($data['termin_cicilan'] > 0) {
    $estimasi_per_bulan = ceil($data['total_biaya_disepakati'] / $data['termin_cicilan']);
}

$persen = ($total_tagihan > 0) ? ($sudah_bayar / $total_tagihan) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Input Pembayaran Cicilan | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >
  
  <style>
      .card-info-tagihan {
          background: linear-gradient(135deg, #1890ff 0%, #0050b3 100%);
          color: white;
      }
      .text-white-50 { color: rgba(255,255,255,0.7) !important; }
  </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>
  
  <nav class="pc-sidebar">
    <div class="navbar-wrapper">
      <div class="m-header"><a href="dashboard_admin.php" class="b-brand text-primary"><img src="../assets/images/logo-dark.svg" class="img-fluid logo-lg" alt="logo"></a></div>
      <div class="navbar-content">
        <ul class="pc-navbar">
          <li class="pc-item"><a href="dashboard_admin.php" class="pc-link"><span class="pc-micon"><i class="ti ti-dashboard"></i></span><span class="pc-mtext">Dashboard</span></a></li>
          <li class="pc-item pc-caption"><label>Master Data</label></li>
          <li class="pc-item"><a href="master_dokter.php" class="pc-link"><span class="pc-micon"><i class="ti ti-users"></i></span><span class="pc-mtext">Master Data Dokter</span></a></li>
          <li class="pc-item"><a href="master_jadwal.php" class="pc-link"><span class="pc-micon"><i class="ti ti-calendar-time"></i></span><span class="pc-mtext">Jadwal Praktik Dokter</span></a></li>
          <li class="pc-item"><a href="master_layanan.php" class="pc-link"><span class="pc-micon"><i class="ti ti-list"></i></span><span class="pc-mtext">Master Jenis Layanan</span></a></li>
          <li class="pc-item"><a href="master_paket_layanan.php" class="pc-link"><span class="pc-micon"><i class="ti ti-clipboard-list"></i></span><span class="pc-mtext">Master Paket Layanan</span></a></li>
          <li class="pc-item"><a href="master_pasien.php" class="pc-link"><span class="pc-micon"><i class="ti ti-user"></i></span><span class="pc-mtext">Master Pasien</span></a></li>
          <li class="pc-item pc-caption"><label>Transaksi</label></li>
          <li class="pc-item"><a href="reservasi_pasien.php" class="pc-link"><span class="pc-micon"><i class="ti ti-calendar-plus"></i></span><span class="pc-mtext">Reservasi Pasien</span></a></li>
          <li class="pc-item"><a href="penjadwalan_pasang_behel.php" class="pc-link"><span class="pc-micon"><i class="ti ti-calendar-time"></i></span><span class="pc-mtext">Penjadwalan Pasang Behel</span></a></li>
          <li class="pc-item"><a href="jadwal_kontrol_behel.php" class="pc-link"><span class="pc-micon"><i class="ti ti-calendar-event"></i></span><span class="pc-mtext">Jadwal Kontrol Behel</span></a></li>
          <li class="pc-item active"><a href="pembayaran_dan_cicilan.php" class="pc-link"><span class="pc-micon"><i class="ti ti-currency-dollar"></i></span><span class="pc-mtext">Pembayaran dan Cicilan</span></a></li>
          <li class="pc-item"><a href="tracking_pasien.php" class="pc-link"><span class="pc-micon"><i class="ti ti-user-check"></i></span><span class="pc-mtext">Tracking Pasien</span></a></li> 
        </ul>
      </div>
    </div>
  </nav>
  
  <header class="pc-header">
    <div class="header-wrapper">
      <div class="me-auto pc-mob-drp">
        <ul class="list-unstyled">
          <li class="pc-h-item pc-sidebar-collapse"><a href="#" class="pc-head-link ms-0" id="sidebar-hide"><i class="ti ti-menu-2"></i></a></li>
          <li class="pc-h-item pc-sidebar-popup"><a href="#" class="pc-head-link ms-0" id="mobile-collapse"><i class="ti ti-menu-2"></i></a></li>
        </ul>
      </div>
      <div class="ms-auto">
        <ul class="list-unstyled">
          <li class="dropdown pc-h-item header-user-profile">
            <a class="pc-head-link dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#" role="button">
              <img src="../assets/images/user/avatar-2.jpg" alt="user-image" class="user-avtar">
              <span><?php echo $username; ?></span>
            </a>
            <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
              <a href="logout.php" class="dropdown-item"><i class="ti ti-power"></i><span>Logout</span></a>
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
              <div class="page-header-title">
                <h5 class="m-b-10">Input Pembayaran Cicilan</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="pembayaran_dan_cicilan.php">Kembali ke Daftar</a></li>
                <li class="breadcrumb-item" aria-current="page">Bayar</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        
        <div class="col-md-5">
            <div class="card card-info-tagihan">
                <div class="card-body">
                    <h5 class="text-white mb-4">Informasi Pasien</h5>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-white-50">Nama Pasien</span>
                        <span class="fw-bold"><?php echo htmlspecialchars($data['nama_pasien']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-white-50">No. RM</span>
                        <span><?php echo htmlspecialchars($data['no_rm']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-white-50">Paket Diambil</span>
                        <span><?php echo htmlspecialchars($data['nama_paket']); ?></span>
                    </div>
                    
                    <hr class="border-light my-3">
                    
                    <h5 class="text-white mb-3">Status Keuangan</h5>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <small class="text-white-50">Progress Pembayaran</small>
                            <small class="text-white"><?php echo number_format($persen, 1); ?>%</small>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-white" role="progressbar" style="width: <?php echo $persen; ?>%" aria-valuenow="<?php echo $persen; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>

                    <div class="row text-center mt-4">
                        <div class="col-6 border-end border-light">
                            <small class="text-white-50 d-block">Total Tagihan</small>
                            <h4 class="text-white mb-0">Rp <?php echo number_format($total_tagihan, 0, ',', '.'); ?></h4>
                        </div>
                        <div class="col-6">
                            <small class="text-white-50 d-block">Sisa Tagihan</small>
                            <h4 class="text-warning mb-0">Rp <?php echo number_format($sisa_tagihan, 0, ',', '.'); ?></h4>
                        </div>
                    </div>
                    
                    <div class="mt-4 pt-3 border-top border-light text-center">
                        <small class="text-white-50">Sudah dibayar: Rp <?php echo number_format($sudah_bayar, 0, ',', '.'); ?></small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <h5>Form Transaksi</h5>
                </div>
                <div class="card-body">
                    <form action="API_bayar_cicilan.php" method="POST">
                        <input type="hidden" name="id_jadwal_behel" value="<?php echo $id_jadwal; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Tanggal Bayar</label>
                            <input type="date" class="form-control" name="tanggal_bayar" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Pembayaran Cicilan Ke-</label>
                                    <input type="number" class="form-control" name="cicilan_ke" value="<?php echo $cicilan_ke_berikutnya; ?>" readonly>
                                    <small class="text-muted">Otomatis dari sistem.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nominal Bayar (Rp)</label>
                                    <input type="number" class="form-control fw-bold text-primary" name="nominal_bayar" 
                                           placeholder="0" 
                                           value="<?php echo $estimasi_per_bulan; ?>" required>
                                    <small class="text-muted">Saran bulanan: Rp <?php echo number_format($estimasi_per_bulan, 0, ',', '.'); ?></small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Denda Keterlambatan (Jika Ada)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control text-danger" name="denda" value="0">
                            </div>
                            <small class="text-muted">Biarkan 0 jika tepat waktu.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Keterangan / Catatan</label>
                            <textarea class="form-control" name="keterangan" rows="2" placeholder="Contoh: Transfer Bank BCA, atau Tunai"></textarea>
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="ti ti-device-floppy me-2"></i> Simpan Pembayaran
                            </button>
                            <a href="pembayaran_dan_cicilan.php" class="btn btn-light-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

      </div>
    </div>
  </div>

  <script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/plugins/simplebar.min.js"></script>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>
</body>
</html>