<?php
// ==========================================================
// 1. BACKEND: SESSION & DATA
// ==========================================================
session_start();
require '../koneksi.php'; 

// Cek Login
if (!isset($_SESSION['is_login_dokter'])) {
    header("Location: login_dokter.php");
    exit;
}

$id_dokter = $_SESSION['id_dokter'];

// Ambil Data Lengkap Dokter
$q_dokter = "SELECT * FROM master_dokter WHERE id_dokter = '$id_dokter'";
$r_dokter = mysqli_query($conn, $q_dokter);
$dokter = mysqli_fetch_assoc($r_dokter);

// Foto Profil
$foto_profil = "../assets/images/user/avatar-1.jpg"; // Default
// Cek jika ada foto custom dokter
if (!empty($dokter['foto_profil_path']) && file_exists("../" . $dokter['foto_profil_path'])) {
    $foto_profil = "../" . $dokter['foto_profil_path'];
}
// Cek jika foto default admin masih tersimpan di database (kasus khusus dari data sebelumnya)
else if (!empty($dokter['foto_profil']) && file_exists("../assets/images/uploads/dokter/" . $dokter['foto_profil'])) {
     $foto_profil = "../assets/images/uploads/dokter/" . $dokter['foto_profil'];
}

// --- LOGIKA NOTIFIKASI TOTAL JADWAL HARI INI ---
$today = date('Y-m-d');
$q_today_pasang = "SELECT count(*) as total FROM penjadwalan_behel WHERE id_dokter='$id_dokter' AND tanggal_pemasangan='$today' AND status_pemasangan='Terjadwal'";
$q_today_kontrol = "SELECT count(*) as total FROM jadwal_kontrol_behel WHERE id_dokter='$id_dokter' AND tanggal_kontrol='$today' AND status_kontrol='Terjadwal'";
$r_tp = mysqli_query($conn, $q_today_pasang); $d_tp = mysqli_fetch_assoc($r_tp);
$r_tk = mysqli_query($conn, $q_today_kontrol); $d_tk = mysqli_fetch_assoc($r_tk);
$total_today = $d_tp['total'] + $d_tk['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Profil Saya | Klinik Gigi</title>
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
      /* Style untuk foto persegi agar responsif tapi tidak terlalu besar */
      .profile-square-img {
          width: 100%;
          max-width: 220px; /* Batasi lebar maksimal */
          height: auto;
          aspect-ratio: 1/1; /* Memastikan tetap persegi */
          object-fit: cover;
          border-radius: 8px; /* Sedikit rounded agar modern */
          border: 1px solid #dee2e6;
          padding: 4px;
          background: #fff;
      }
      /* Agar label di tabel sedikit lebih tebal */
      .table-detail th {
          font-weight: 600;
          color: #5b6b79;
          background-color: #f8f9fa !important; /* Paksa warna header kolom kiri */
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
          <li class="pc-item"><a href="daftar_pasien_dokter.php" class="pc-link"><span class="pc-micon"><i class="ti ti-users"></i></span><span class="pc-mtext">Daftar Pasien</span></a></li>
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
              <span><?php echo htmlspecialchars($dokter['nama_lengkap']); ?></span>
            </a>
            
            <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
              <div class="dropdown-header">
                <div class="d-flex mb-1">
                  <div class="flex-shrink-0"><img src="<?php echo $foto_profil; ?>" alt="user-image" class="user-avtar wid-35"></div>
                  <div class="flex-grow-1 ms-3">
                    <h6 class="mb-1"><?php echo htmlspecialchars($dokter['nama_lengkap']); ?></h6>
                    <span><?php echo htmlspecialchars($dokter['spesialisasi']); ?></span>
                  </div>
                </div>
              </div>
              <hr class="border-secondary border-opacity-50 my-0">
              
              <a href="profil_saya.php" class="dropdown-item">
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
              <div class="page-header-title"><h5 class="m-b-10">Profil Saya</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_dokter.php">Home</a></li>
                <li class="breadcrumb-item">Profil</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-sm-12">
          <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h5 class="mb-0">Detail Data Diri</h5>
              <div>
                  <a href="edit_profil_saya.php" class="btn btn-primary btn-sm me-1">
                    <i class="ti ti-pencil me-1"></i> Edit Profil
                  </a>
              </div>
            </div>
            <div class="card-body">
              <div class="row">
                
                <div class="col-md-3 text-center mb-4 mb-md-0">
                  <img src="<?php echo $foto_profil; ?>" class="img-fluid profile-square-img mb-3 shadow-sm" alt="Foto Profil">
                  
                  <div>
                    <?php
                      // Logika warna badge status
                      $status_class = 'bg-light-secondary';
                      if ($dokter['status_dokter'] == 'Aktif') {
                          $status_class = 'bg-light-success text-success';
                      } else if ($dokter['status_dokter'] == 'Cuti') {
                          $status_class = 'bg-light-warning text-warning';
                      } else {
                          $status_class = 'bg-light-danger text-danger'; 
                      }
                    ?>
                    <span class="badge <?php echo $status_class; ?> fs-6 px-3 py-2 rounded-pill border">
                      <?php echo htmlspecialchars($dokter['status_dokter']); ?>
                    </span>
                  </div>
                </div>
                
                <div class="col-md-9">
                  <div class="table-responsive">
                      <table class="table table-bordered table-striped table-detail mb-0">
                        <tbody>
                          <tr>
                            <th width="30%">Nama Lengkap</th>
                            <td><?php echo htmlspecialchars($dokter['nama_lengkap']); ?></td>
                          </tr>
                          <tr>
                            <th>Spesialisasi</th>
                            <td><?php echo htmlspecialchars($dokter['spesialisasi']); ?></td>
                          </tr>
                          <tr>
                            <th>NIK</th>
                            <td><?php echo htmlspecialchars($dokter['nik']); ?></td>
                          </tr>
                          <tr>
                            <th>Jenis Kelamin</th>
                            <td><?php echo htmlspecialchars($dokter['jenis_kelamin']); ?></td>
                          </tr>
                          <tr>
                            <th>Tanggal Lahir</th>
                            <td><?php echo date('d F Y', strtotime($dokter['tanggal_lahir'])); ?></td>
                          </tr>
                          <tr>
                            <th>No. Telepon</th>
                            <td><?php echo htmlspecialchars($dokter['no_telp']); ?></td>
                          </tr>
                          <tr>
                            <th>Email</th>
                            <td><?php echo htmlspecialchars($dokter['email']); ?></td>
                          </tr>
                          <tr>
                            <th>Alamat Domisili</th>
                            <td><?php echo nl2br(htmlspecialchars($dokter['alamat'])); ?></td>
                          </tr>
                          <tr>
                            <th>Nomor STR</th>
                            <td><?php echo htmlspecialchars($dokter['no_str']); ?></td>
                          </tr>
                          <tr>
                            <th>Masa Berlaku STR</th>
                            <td>
                                <?php echo date('d F Y', strtotime($dokter['tgl_kadaluwarsa_str'])); ?>
                                <?php 
                                    $tgl_str = new DateTime($dokter['tgl_kadaluwarsa_str']);
                                    $today = new DateTime();
                                    $diff = $today->diff($tgl_str);
                                    if ($diff->days < 30 && $diff->invert == 0) {
                                        echo ' <span class="badge bg-warning ms-2">Segera Habis</span>';
                                    } elseif ($diff->invert == 1) {
                                         echo ' <span class="badge bg-danger ms-2">Kadaluwarsa</span>';
                                    }
                                ?>
                            </td>
                          </tr>
                          <tr>
                            <th>Nomor SIP</th>
                            <td><?php echo htmlspecialchars($dokter['no_sip']); ?></td>
                          </tr>
                          <tr>
                            <th>Masa Berlaku SIP</th>
                            <td>
                                <?php echo date('d F Y', strtotime($dokter['tgl_kadaluwarsa_sip'])); ?>
                                 <?php 
                                    $tgl_sip = new DateTime($dokter['tgl_kadaluwarsa_sip']);
                                    $diff_sip = $today->diff($tgl_sip);
                                    if ($diff_sip->days < 30 && $diff_sip->invert == 0) {
                                        echo ' <span class="badge bg-warning ms-2">Segera Habis</span>';
                                    } elseif ($diff_sip->invert == 1) {
                                         echo ' <span class="badge bg-danger ms-2">Kadaluwarsa</span>';
                                    }
                                ?>
                            </td>
                          </tr>
                        </tbody>
                      </table>
                  </div>
                </div>

              </div>
            </div>
          </div>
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