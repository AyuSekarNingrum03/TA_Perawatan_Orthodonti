<?php
// ==========================================================
// 1. BACKEND: SESSION & DATA
// ==========================================================
session_start();
require '../koneksi.php'; 

// Cek Keamanan
if (!isset($_SESSION['is_login_dokter'])) {
    header("Location: login_dokter.php");
    exit;
}

// Cek Parameter ID Pasien
if (!isset($_GET['id_pasien'])) {
    header("Location: daftar_pasien_dokter.php");
    exit;
}

$id_pasien = $_GET['id_pasien'];
$id_dokter_login = $_SESSION['id_dokter'];

// A. Data Dokter Login (Untuk Header)
$q_dokter_login = "SELECT * FROM master_dokter WHERE id_dokter = '$id_dokter_login'";
$r_dokter_login = mysqli_query($conn, $q_dokter_login);
$dokter_login = mysqli_fetch_assoc($r_dokter_login);

// Foto Profil Header
$foto_profil = "../assets/images/user/avatar-1.jpg"; 
if (!empty($dokter_login['foto_profil_path']) && file_exists("../" . $dokter_login['foto_profil_path'])) {
    $foto_profil = "../" . $dokter_login['foto_profil_path'];
}

// B. Data Pasien (Target)
$q_pasien = "SELECT * FROM master_pasien WHERE id_pasien = '$id_pasien'";
$r_pasien = mysqli_query($conn, $q_pasien);
$pasien = mysqli_fetch_assoc($r_pasien);

if (!$pasien) { echo "Pasien tidak ditemukan."; exit; }
$inisial = strtoupper(substr($pasien['nama_lengkap'], 0, 1));

// C. Ambil Data Pemasangan Behel (Untuk Tanggal Mulai)
$q_behel = "SELECT * FROM penjadwalan_behel WHERE id_pasien = '$id_pasien' ORDER BY tanggal_pemasangan DESC LIMIT 1";
$r_behel = mysqli_query($conn, $q_behel);
$data_behel = mysqli_fetch_assoc($r_behel);

$tgl_pasang = ($data_behel) ? date('d M Y', strtotime($data_behel['tanggal_pemasangan'])) : '-';

// D. Status Keuangan (Logika Real Database)
$status_keuangan = 'Lancar'; // Default aman

// 1. Cari jadwal behel aktif milik pasien ini
$q_jadwal_aktif = "SELECT id_jadwal_behel FROM penjadwalan_behel WHERE id_pasien = '$id_pasien' ORDER BY tanggal_pemasangan DESC LIMIT 1";
$r_jadwal_aktif = mysqli_query($conn, $q_jadwal_aktif);
$d_jadwal_aktif = mysqli_fetch_assoc($r_jadwal_aktif);

if ($d_jadwal_aktif) {
    $id_jadwal_behel = $d_jadwal_aktif['id_jadwal_behel'];
    $tgl_sekarang = date('Y-m-d');

    // 2. Cek apakah ada tagihan yang:
    //    - Milik jadwal ini
    //    - Statusnya 'Belum Lunas'
    //    - Tanggal jatuh temponya < HARI INI (Sudah lewat)
    $q_cek_tunggakan = "SELECT COUNT(*) as jumlah_tunggakan 
                        FROM tagihan_behel 
                        WHERE id_jadwal_behel = '$id_jadwal_behel' 
                        AND status_tagihan = 'Belum Lunas' 
                        AND tgl_jatuh_tempo < '$tgl_sekarang'";
    
    $r_cek_tunggakan = mysqli_query($conn, $q_cek_tunggakan);
    $d_tunggakan = mysqli_fetch_assoc($r_cek_tunggakan);

    // 3. Jika jumlah tunggakan > 0, ubah status jadi Menunggak
    if ($d_tunggakan['jumlah_tunggakan'] > 0) {
        $status_keuangan = 'Menunggak';
    }
}

// E. Query Riwayat Kontrol
$q_riwayat = "SELECT k.*, d.nama_lengkap AS nama_dokter_pemeriksa 
              FROM jadwal_kontrol_behel k 
              LEFT JOIN master_dokter d ON k.id_dokter = d.id_dokter 
              WHERE k.id_pasien = '$id_pasien' 
              ORDER BY k.tanggal_kontrol DESC, k.jam_kontrol DESC";
$r_riwayat = mysqli_query($conn, $q_riwayat);

// F. LOGIKA NOTIFIKASI TOTAL JADWAL HARI INI (Untuk Lonceng Header)
$today = date('Y-m-d');
$q_today_pasang = "SELECT count(*) as total FROM penjadwalan_behel WHERE id_dokter='$id_dokter_login' AND tanggal_pemasangan='$today' AND status_pemasangan='Terjadwal'";
$q_today_kontrol = "SELECT count(*) as total FROM jadwal_kontrol_behel WHERE id_dokter='$id_dokter_login' AND tanggal_kontrol='$today' AND status_kontrol='Terjadwal'";
$r_tp = mysqli_query($conn, $q_today_pasang); $d_tp = mysqli_fetch_assoc($r_tp);
$r_tk = mysqli_query($conn, $q_today_kontrol); $d_tk = mysqli_fetch_assoc($r_tk);
$total_today = $d_tp['total'] + $d_tk['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Progress Pasien | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >

  <style>
      /* --- Style Profil Kiri --- */
      .card-profile-header {
          background-color: #f8f9fa;
          padding: 30px 20px;
          border-radius: 12px 12px 0 0;
          text-align: center;
          border-bottom: 1px solid #e9ecef;
      }
      .card-profile-header.menunggak { background-color: #ffebee; }

      .avatar-big-circle {
          width: 80px; height: 80px;
          background-color: #ffffff;
          border-radius: 50%;
          display: flex; align-items: center; justify-content: center;
          font-size: 32px; font-weight: 700; color: #4680ff;
          margin: 0 auto 15px auto;
          box-shadow: 0 4px 10px rgba(0,0,0,0.05);
          border: 2px solid #e3f2fd;
      }
      .menunggak .avatar-big-circle { color: #d32f2f; border-color: #ffcdd2; }

      .patient-info-list { padding: 20px 25px; }
      
      .info-section-title {
          font-size: 11px;
          text-transform: uppercase;
          letter-spacing: 1px;
          color: #adb5bd;
          font-weight: 700;
          margin-top: 20px;
          margin-bottom: 12px;
          display: block;
      }
      .info-section-title:first-child { margin-top: 0; }

      .info-row {
          display: flex; justify-content: space-between; 
          margin-bottom: 10px; font-size: 14px;
          align-items: center;
      }
      .info-label { color: #6c757d; font-weight: 500; }
      .info-val { font-weight: 600; color: #2c3e50; text-align: right; }
      
      .alert-text { color: #dc3545 !important; } /* Merah */
      .warn-text { color: #fd7e14 !important; } /* Oranye */

      .badge-status-selesai { background-color: #6c757d; color: white; padding: 4px 10px; border-radius: 20px; font-size: 11px; }
      .badge-status-aktif { background-color: #28a745; color: white; padding: 4px 10px; border-radius: 20px; font-size: 11px; }

      /* --- Card Timeline Kanan --- */
      .control-card {
          background: #fff;
          border: 1px solid #f1f3f5;
          border-radius: 12px; 
          border-left: 5px solid #4680ff; /* Biru default */
          padding: 20px 25px;
          margin-bottom: 20px;
          transition: all 0.2s ease;
          box-shadow: 0 2px 6px rgba(0,0,0,0.02);
      }
      .control-card:hover { transform: translateY(-2px); box-shadow: 0 8px 15px rgba(0,0,0,0.05); }
      
      .control-card.selesai { border-left: 5px solid #28a745; background-color: #fcfdfc; } 
      .control-card.blocked { border-left: 5px solid #d32f2f; background-color: #fff5f5; }

      .control-date { font-size: 15px; font-weight: 700; color: #1d2630; display: block; margin-bottom: 4px; }
      
      /* --- Tombol Toggle --- */
      .btn-toggle-notes {
          color: #5b6b79; font-size: 13px; font-weight: 600; text-decoration: none;
          display: inline-flex; align-items: center; gap: 5px;
          padding: 5px 10px; border-radius: 6px;
          background-color: #f8f9fa; border: 1px solid #e9ecef;
          transition: all 0.2s; margin-top: 8px; 
      }
      .btn-toggle-notes:hover { background-color: #e2e6ea; color: #1d2630; }
      .btn-toggle-notes[aria-expanded="true"] .ti-chevron-down { transform: rotate(180deg); }
      .ti-chevron-down { transition: transform 0.2s; }

      .badge-rm-blue {
          background-color: #e3f2fd; color: #1976d2;
          font-size: 12px; padding: 4px 10px; border-radius: 6px; font-weight: 700;
      }

      /* --- CUSTOM NOTIFICATION STYLE --- */
      .notification-dropdown { min-width: 320px; max-width: 350px; }
      .notification-item { display: flex; align-items: start; padding: 12px 16px; border-bottom: 1px solid #f1f1f1; text-decoration: none; color: inherit; transition: 0.2s; }
      .notification-item:hover { background-color: #f8f9fa; }
      .notification-item:last-child { border-bottom: none; }
      .notif-icon { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-right: 12px; }
      .notif-text h6 { margin: 0 0 4px 0; font-size: 14px; font-weight: 600; }
      .notif-text p { margin: 0; font-size: 12px; color: #6c757d; line-height: 1.4; }
      .badge-dot { width: 8px; height: 8px; border-radius: 50%; background-color: #ff5252; position: absolute; top: 12px; right: 10px; border: 2px solid #fff; }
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
          <li class="pc-item"><a href="dashboard_dokter.php" class="pc-link"><span class="pc-micon"><i class="ti ti-dashboard"></i></span><span class="pc-mtext">Dashboard</span></a></li>
          <li class="pc-item"><a href="jadwal_saya.php" class="pc-link"><span class="pc-micon"><i class="ti ti-calendar-event"></i></span><span class="pc-mtext">Jadwal Saya</span></a></li>
          <li class="pc-item active"><a href="daftar_pasien_dokter.php" class="pc-link"><span class="pc-micon"><i class="ti ti-users"></i></span><span class="pc-mtext">Daftar Pasien</span></a></li>
        </ul>
      </div>
    </div>
  </nav>

  <header class="pc-header">
    <div class="header-wrapper"> 
      <div class="me-auto pc-mob-drp">
        <ul class="list-unstyled">
          <li class="pc-h-item header-mobile-collapse">
              <a href="#" class="pc-head-link ms-0" id="sidebar-hide"><i class="ti ti-menu-2"></i></a>
          </li>
        </ul>
      </div>
      <div class="ms-auto">
        <ul class="list-unstyled">
          
          <li class="dropdown pc-h-item">
            <a class="pc-head-link dropdown-toggle arrow-none me-0" 
               data-bs-toggle="dropdown" 
               href="javascript:void(0)" 
               role="button" 
               aria-haspopup="false" 
               aria-expanded="false">
              <i class="ti ti-bell"></i>
              <?php if($total_today > 0): ?>
                  <span class="badge bg-danger pc-h-badge rounded-circle p-1"> </span>
              <?php endif; ?>
            </a>
            
            <div class="dropdown-menu dropdown-notification dropdown-menu-end pc-h-dropdown">
              <div class="dropdown-header d-flex align-items-center justify-content-between py-3">
                <h5 class="mb-0">Notifikasi Dokter</h5>
              </div>
              <div class="dropdown-divider"></div>
              
              <div class="dropdown-header px-0 text-wrap header-notification-scroll position-relative" style="max-height: calc(100vh - 215px)">
                <div class="list-group list-group-flush w-100">
                  
                  <?php if($total_today > 0): ?>
                      <a href="jadwal_saya.php" class="list-group-item list-group-item-action">
                        <div class="d-flex">
                          <div class="flex-shrink-0">
                            <div class="avtar avtar-s bg-light-primary"><i class="ti ti-calendar-event f-18"></i></div>
                          </div>
                          <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">Jadwal Hari Ini</h6>
                            <p class="text-body mb-1">Anda memiliki <b><?php echo $total_today; ?> pasien</b> hari ini.</p>
                          </div>
                        </div>
                      </a>
                  <?php else: ?>
                      <div class="p-3 text-center text-muted">Tidak ada notifikasi penting.</div>
                  <?php endif; ?>

                </div>
              </div>
            </div>
          </li>
          <li class="dropdown pc-h-item header-user-profile">
            <a class="pc-head-link dropdown-toggle arrow-none me-0" 
               data-bs-toggle="dropdown" 
               href="javascript:void(0)" 
               role="button" 
               aria-haspopup="false" 
               aria-expanded="false">
              <img src="<?php echo $foto_profil; ?>" alt="user-image" class="user-avtar">
              <span><?php echo htmlspecialchars($dokter_login['nama_lengkap']); ?></span>
            </a>
            
            <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
              <div class="dropdown-header">
                <div class="d-flex mb-1">
                  <div class="flex-shrink-0"><img src="<?php echo $foto_profil; ?>" alt="user-image" class="user-avtar wid-35"></div>
                  <div class="flex-grow-1 ms-3">
                    <h6 class="mb-1"><?php echo htmlspecialchars($dokter_login['nama_lengkap']); ?></h6>
                    <span><?php echo htmlspecialchars($dokter_login['spesialisasi']); ?></span>
                  </div>
                </div>
              </div>
              <hr class="border-secondary border-opacity-50 my-0">
              
              <a href="profil_dokter.php" class="dropdown-item">
                  <i class="ti ti-user me-2"></i> <span>Lihat Profil Saya</span>
              </a>
              <a href="ubah_password_dokter.php" class="dropdown-item">
                  <i class="ti ti-lock me-2"></i> <span>Ubah Password</span>
              </a>
              
              <hr class="border-secondary border-opacity-50 my-0">
              
              <div class="p-3">
                  <div class="d-grid">
                      <a href="logout_dokter.php" class="btn btn-primary">
                          <i class="ti ti-logout me-2"></i>Logout
                      </a>
                  </div>
              </div>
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
                <h5 class="m-b-10">Pemeriksaan Pasien</h5>
              </div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_dokter.php">Home</a></li>
                <li class="breadcrumb-item"><a href="daftar_pasien_dokter.php">Daftar Pasien</a></li>
                <li class="breadcrumb-item">Detail & Tindakan</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        
        <div class="col-lg-4 col-md-12">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-profile-header <?php echo ($status_keuangan == 'Menunggak') ? 'menunggak' : ''; ?>">
                    <div class="avatar-big-circle">
                        <?php echo $inisial; ?>
                    </div>
                    <h5 class="mb-2 fw-bold text-dark"><?php echo $pasien['nama_lengkap']; ?></h5>
                    <span class="badge-rm-blue"><?php echo $pasien['no_rm']; ?></span>
                    
                    <?php if ($status_keuangan == 'Menunggak') : ?>
                        <div class="mt-4">
                            <span class="badge bg-danger px-3 py-2 f-14 rounded-3">
                                <i class="ti ti-alert-triangle me-1"></i> CICILAN MENUNGGAK
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="patient-info-list">
                    <span class="info-section-title">Status Behel</span>
                    <div class="info-row">
                        <span class="info-label">Tgl Mulai Pasang</span>
                        <span class="info-val"><?php echo $tgl_pasang; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status</span>
                        <?php if($pasien['status_perawatan'] == 'Selesai'): ?>
                            <span class="badge-status-selesai">Selesai</span>
                        <?php else: ?>
                            <span class="badge-status-aktif">Sedang Berjalan</span>
                        <?php endif; ?>
                    </div>

                    <span class="info-section-title">Biodata</span>
                    <div class="info-row">
                        <span class="info-label">No. HP</span>
                        <span class="info-val"><?php echo !empty($pasien['no_hp']) ? $pasien['no_hp'] : '-'; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Tgl Lahir</span>
                        <span class="info-val"><?php echo date('d M Y', strtotime($pasien['tanggal_lahir'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Gender</span>
                        <span class="info-val"><?php echo $pasien['jenis_kelamin']; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Pembayaran</span>
                        <?php if ($status_keuangan == 'Menunggak') : ?>
                            <span class="text-danger fw-bold">Menunggak</span>
                        <?php else : ?>
                            <span class="text-success fw-bold">Lancar</span>
                        <?php endif; ?>
                    </div>

                    <span class="info-section-title text-danger">Riwayat Medis</span>
                    <div class="info-row">
                        <span class="info-label">Alergi Obat</span>
                        <span class="info-val alert-text"><?php echo !empty($pasien['alergi_obat']) ? $pasien['alergi_obat'] : '-'; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Alergi Lainnya</span>
                        <span class="info-val alert-text"><?php echo !empty($pasien['alergi_lainnya']) ? $pasien['alergi_lainnya'] : '-'; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Penyakit Bawaan</span>
                        <span class="info-val warn-text"><?php echo !empty($pasien['penyakit_sistemik']) ? $pasien['penyakit_sistemik'] : '-'; ?></span>
                    </div>

                    <?php if ($status_keuangan == 'Menunggak') : ?>
                        <div class="alert alert-danger mt-4 f-14 text-center border-0 bg-light-danger" role="alert">
                            <b>PERHATIAN DOKTER!</b><br>
                            Mohon tunda tindakan medis hingga administrasi selesai.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8 col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4 pt-2">
                <h5 class="mb-0 fw-bold text-dark">Riwayat Kontrol</h5>
                
                <?php if($pasien['status_perawatan'] != 'Selesai'): ?>
                    <button type="button" class="btn btn-primary rounded-3 px-4" data-bs-toggle="modal" data-bs-target="#modalSelesai">
                        <i class="ti ti-circle-check me-2"></i> Perawatan Selesai
                    </button>
                <?php endif; ?>
            </div>

            <?php 
            if(mysqli_num_rows($r_riwayat) > 0){
                while($row = mysqli_fetch_assoc($r_riwayat)) { 
                    $tgl_full = date('d F Y', strtotime($row['tanggal_kontrol'])); 
                    $jam = substr($row['jam_kontrol'], 0, 5); 
                    $collapseId = "collapseExample" . $row['id_kontrol']; 
                    
                    $card_class = "control-card";
                    if ($row['status_kontrol'] == 'Selesai') {
                        $card_class .= " selesai";
                    } else if ($status_keuangan == 'Menunggak') {
                        $card_class .= " blocked";
                    }
            ?>
            
            <div class="<?php echo $card_class; ?>">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    
                    <div class="d-flex align-items-start flex-grow-1">
                        <div class="me-4 mt-1">
                            <span class="badge bg-white text-dark border shadow-sm px-3 py-2 f-14 rounded-3">#<?php echo $row['kontrol_ke']; ?></span>
                        </div>
                        <div class="w-100">
                            <span class="control-date"><?php echo $tgl_full; ?> &bull; <?php echo $jam; ?> WIB</span>
                            
                            <?php if ($row['status_kontrol'] == 'Selesai') : ?>
                                <span class="text-muted f-14 mt-1 d-block">
                                    <i class="ti ti-stethoscope me-1"></i> Pemeriksa: <b><?php echo $row['nama_dokter_pemeriksa']; ?></b>
                                </span>
                                
                                <?php if(!empty($row['tindakan'])): ?>
                                    <div>
                                        <a class="btn-toggle-notes" data-bs-toggle="collapse" href="#<?php echo $collapseId; ?>" role="button" aria-expanded="false" aria-controls="<?php echo $collapseId; ?>">
                                            Lihat Tindakan <i class="ti ti-chevron-down ms-1"></i>
                                        </a>
                                    </div>
                                    
                                    <div class="collapse mt-3" id="<?php echo $collapseId; ?>">
                                        <div class="card card-body bg-light border-0 p-3 f-14 text-dark mb-0 rounded-3">
                                            <strong class="text-primary mb-1 d-block">Catatan Tindakan:</strong>
                                            <?php echo nl2br(htmlspecialchars($row['tindakan'])); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                            <?php else : ?>
                                <span class="badge bg-light-warning text-dark border mt-2">Belum Diperiksa</span>
                                <?php if(!empty($row['keluhan'])): ?>
                                    <small class="text-danger d-block mt-2 f-w-600"><i class="ti ti-alert-circle me-1"></i> Keluhan: <?php echo $row['keluhan']; ?></small>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="text-end ms-3" style="min-width: 120px;">
                        <?php if($row['status_kontrol'] == 'Selesai') : ?>
                             <span class="badge bg-success rounded-3 px-3 py-2 f-13">
                                <i class="ti ti-check me-1"></i> Selesai
                             </span>
                        <?php else : ?>
                             <span class="badge bg-info rounded-3 px-3 py-2 f-13">
                                <i class="ti ti-calendar me-1"></i> Terjadwal
                             </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php 
                } 
            } else {
            ?>
                <div class="text-center py-5 bg-white rounded-3 shadow-sm">
                    <h6 class="text-muted f-w-600">Belum ada riwayat kontrol.</h6>
                </div>
            <?php } ?>

        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalSelesai" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg rounded-3">
        <div class="modal-header border-0 pb-0">
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body text-center pb-5 pt-2">
            <div class="mb-4">
                <i class="ti ti-circle-check text-success" style="font-size: 64px;"></i>
            </div>
            <h4 class="fw-bold mb-3">Perawatan Selesai?</h4>
            <p class="text-muted px-4 mb-4">
                Anda menyatakan bahwa perawatan behel pasien <br>
                <b><?php echo $pasien['nama_lengkap']; ?></b> telah selesai sepenuhnya.
            </p>
            <form action="API_selesaikan_perawatan.php" method="POST">
                <input type="hidden" name="id_pasien" value="<?php echo $id_pasien; ?>">
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-4 border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-3 px-5">Ya, Selesai</button>
                </div>
            </form>
        </div>
      </div>
    </div>
  </div>

  <footer class="pc-footer">
    <div class="footer-wrapper container-fluid">
    </div>
  </footer>

<script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>layout_change('light');</script>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // 1. Ambil elemen tombol toggle dan sidebar
      var sidebarHideBtn = document.querySelector('#sidebar-hide');
      var sidebar = document.querySelector('.pc-sidebar');
      
      // 2. Cek apakah elemen ada sebelum menambah event listener
      if (sidebarHideBtn && sidebar) {
          sidebarHideBtn.addEventListener('click', function(e) {
              e.preventDefault(); // Mencegah link pindah halaman

              // 3. Logika Toggle (Buka/Tutup)
              // Jika layar Desktop (>= 1025px), gunakan class pc-sidebar-hide
              if (window.innerWidth >= 1025) {
                  sidebar.classList.toggle('pc-sidebar-hide');
              } else {
                  // Jika layar Mobile (< 1025px), gunakan class mob-sidebar-active
                  sidebar.classList.toggle('mob-sidebar-active');
              }
          });
      }
      
      // (Opsional) Menutup sidebar saat klik di luar area sidebar pada mode mobile
      document.addEventListener('click', function(event) {
          if (window.innerWidth < 1025) {
              if (!sidebar.contains(event.target) && !sidebarHideBtn.contains(event.target) && sidebar.classList.contains('mob-sidebar-active')) {
                  sidebar.classList.remove('mob-sidebar-active');
              }
          }
      });
    });
  </script>
</body>
</html>