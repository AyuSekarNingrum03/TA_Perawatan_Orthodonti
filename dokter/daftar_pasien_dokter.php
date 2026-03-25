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

// Ambil Data Dokter yang Login
$id_dokter = $_SESSION['id_dokter'];
$q_dokter = "SELECT * FROM master_dokter WHERE id_dokter = '$id_dokter'";
$r_dokter = mysqli_query($conn, $q_dokter);
$dokter = mysqli_fetch_assoc($r_dokter);

// Foto Profil Header
$foto_profil = "../assets/images/user/avatar-1.jpg"; 
if (!empty($dokter['foto_profil_path']) && file_exists("../" . $dokter['foto_profil_path'])) {
    $foto_profil = "../" . $dokter['foto_profil_path'];
}

// ==========================================================
// 2. LOGIKA NOTIFIKASI (Jadwal Hari Ini)
// ==========================================================
$today = date('Y-m-d');
$q_today_pasang = "SELECT count(*) as total FROM penjadwalan_behel WHERE id_dokter='$id_dokter' AND tanggal_pemasangan='$today' AND status_pemasangan='Terjadwal'";
$q_today_kontrol = "SELECT count(*) as total FROM jadwal_kontrol_behel WHERE id_dokter='$id_dokter' AND tanggal_kontrol='$today' AND status_kontrol='Terjadwal'";
$r_tp = mysqli_query($conn, $q_today_pasang); $d_tp = mysqli_fetch_assoc($r_tp);
$r_tk = mysqli_query($conn, $q_today_kontrol); $d_tk = mysqli_fetch_assoc($r_tk);
$total_today = $d_tp['total'] + $d_tk['total'];

// ==========================================================
// 3. QUERY DATA PASIEN (KHUSUS DOKTER INI)
// ==========================================================

// TAB 1: Pasien AKTIF
$query_aktif = "SELECT DISTINCT p.* FROM master_pasien p
                JOIN penjadwalan_behel pb ON p.id_pasien = pb.id_pasien
                WHERE p.status_perawatan != 'Selesai' 
                AND pb.id_dokter = '$id_dokter'
                ORDER BY p.nama_lengkap ASC";
$result_aktif = mysqli_query($conn, $query_aktif);

// TAB 2: Pasien SELESAI
$query_selesai = "SELECT DISTINCT p.* FROM master_pasien p
                  JOIN penjadwalan_behel pb ON p.id_pasien = pb.id_pasien
                  WHERE p.status_perawatan = 'Selesai' 
                  AND pb.id_dokter = '$id_dokter'
                  ORDER BY p.nama_lengkap ASC";
$result_selesai = mysqli_query($conn, $query_selesai);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Daftar Pasien Saya | Klinik Gigi</title>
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
    /* === 1. STYLE TABS === */
    .nav-tabs { border-bottom: 2px solid #f1f3f5; margin-bottom: 25px; }
    .nav-tabs .nav-link {
        border: none !important; background: transparent !important;
        color: #5b6b79; font-weight: 600; font-size: 15px;
        padding: 15px 25px; position: relative;
    }
    .nav-tabs .nav-link:hover { color: #4680ff; }
    .nav-tabs .nav-link.active { color: #4680ff !important; background: transparent !important; }
    .nav-tabs .nav-link.active::after {
        content: ""; position: absolute; bottom: -2px; left: 0;
        width: 100%; height: 3px; background-color: #4680ff; border-radius: 3px 3px 0 0;
    }

    /* === 2. STYLE TABEL === */
    .table-custom th {
        border-top: none; border-bottom: 1px solid #f1f3f5;
        font-weight: 700; color: #1d2630; padding: 20px 15px; font-size: 14px;
        background-color: #f8f9fa;
    }
    .table-custom td {
        vertical-align: middle; padding: 20px 15px;
        border-bottom: 1px solid #f8f9fa; color: #3e4853; font-size: 15px;
    }
    .badge-rm {
        background-color: #e3f2fd; color: #2196f3;
        padding: 6px 12px; border-radius: 6px; font-weight: 600; font-size: 13px; display: inline-block;
    }
    .badge-status-aktif {
        background-color: #4caf50; color: #fff;
        padding: 5px 10px; border-radius: 4px; font-size: 12px; font-weight: 600;
    }
    .badge-status-selesai {
        background-color: #6c757d; color: #fff;
        padding: 5px 10px; border-radius: 4px; font-size: 12px; font-weight: 600;
    }
    
    /* Tombol Aksi */
    .btn-action-blue {
        background-color: #2196f3; color: white; border: none;
        padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 500;
        transition: 0.2s; text-decoration: none; display: inline-block;
    }
    .btn-action-blue:hover { background-color: #1976d2; color: white; }

    .btn-detail-light {
        background-color: #fff; color: #5b6b79; border: 1px solid #dee2e6;
        padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 500;
        transition: 0.2s;
    }
    .btn-detail-light:hover { background-color: #f8f9fa; color: #1d2630; border-color: #caced1; }

    .btn-history-full {
        background-color: #e3f2fd; color: #1565c0; border: 1px solid #bbdefb;
        padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 600;
        transition: 0.2s; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;
    }
    .btn-history-full:hover { background-color: #bbdefb; color: #0d47a1; }

    .text-bold { font-weight: 700; color: #111; }
    
    /* Modal Detail Style */
    .detail-label { font-size: 12px; color: #888; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; display: block; }
    .detail-value { font-size: 15px; font-weight: 600; color: #333; margin-bottom: 15px; display: block; }
    .divider { border-bottom: 1px dashed #e0e0e0; margin: 15px 0; }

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
              <div class="page-header-title"><h5 class="m-b-10">Daftar Pasien Saya</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_dokter.php">Home</a></li>
                <li class="breadcrumb-item">Pasien</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-sm-12">
          <div class="card shadow-sm border-0"> 
            <div class="card-body p-4"> 
              
              <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                  <button class="nav-link active" id="aktif-tab" data-bs-toggle="tab" data-bs-target="#aktif" type="button" role="tab" aria-controls="aktif" aria-selected="true">
                    Pasien Aktif
                  </button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="selesai-tab" data-bs-toggle="tab" data-bs-target="#selesai" type="button" role="tab" aria-controls="selesai" aria-selected="false">
                    Riwayat Selesai
                  </button>
                </li>
              </ul>

              <div class="tab-content" id="myTabContent">
                
                <div class="tab-pane fade show active" id="aktif" role="tabpanel" aria-labelledby="aktif-tab">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="15%">No. RM</th>
                                    <th width="30%">Nama Lengkap</th>
                                    <th width="20%">No. Telp</th>
                                    <th width="10%">Status</th>
                                    <th width="20%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                if(mysqli_num_rows($result_aktif) > 0){
                                    while($row = mysqli_fetch_assoc($result_aktif)) { 
                                        $detail_json = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><span class="badge-rm"><?php echo $row['no_rm']; ?></span></td>
                                    <td class="text-bold"><?php echo $row['nama_lengkap']; ?></td>
                                    <td><?php echo $row['no_hp']; ?></td> 
                                    <td><span class="badge-status-aktif">Aktif</span></td>
                                    <td class="text-center">
                                        <button type="button" class="btn-detail-light btn-sm me-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalDetailPasien"
                                                data-pasien='<?php echo $detail_json; ?>'>
                                            <i class="ti ti-eye"></i>
                                        </button>
                                        <a href="riwayat_kontrol.php?id_pasien=<?php echo $row['id_pasien']; ?>" class="btn-action-blue btn-sm">
                                            Progress
                                        </a>
                                    </td>
                                </tr>
                                <?php 
                                    } 
                                } else {
                                    echo "<tr><td colspan='6' class='text-center py-5 text-muted'>Tidak ada pasien aktif yang Anda tangani saat ini.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="selesai" role="tabpanel" aria-labelledby="selesai-tab">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="15%">No. RM</th>
                                    <th width="35%">Nama Lengkap</th>
                                    <th width="20%">No. Telp</th>
                                    <th width="10%">Status</th>
                                    <th width="15%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                if(mysqli_num_rows($result_selesai) > 0){
                                    while($row = mysqli_fetch_assoc($result_selesai)) { 
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><span class="badge-rm" style="background-color: #eee; color: #666;"><?php echo $row['no_rm']; ?></span></td>
                                    <td class="text-bold text-muted"><?php echo $row['nama_lengkap']; ?></td>
                                    <td><?php echo $row['no_hp']; ?></td>
                                    <td><span class="badge-status-selesai">Selesai</span></td>
                                    <td class="text-center">
                                        <a href="detail_dan_riwayat.php?id_pasien=<?php echo $row['id_pasien']; ?>" class="btn-history-full">
                                            <i class="ti ti-file-text"></i> Lihat Detail & Riwayat
                                        </a>
                                    </td>
                                </tr>
                                <?php 
                                    }
                                } else {
                                    echo "<tr><td colspan='6' class='text-center py-5 text-muted'>Belum ada pasien selesai.</td></tr>";
                                }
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

    </div>
  </div>

  <div class="modal fade" id="modalDetailPasien" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content border-0 shadow-lg rounded-3">
        <div class="modal-header bg-light border-bottom-0">
            <h5 class="modal-title fw-bold text-dark"><i class="ti ti-id me-2"></i>Detail Biodata Pasien</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
            
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-primary mb-3 border-bottom pb-2">Informasi Pribadi</h6>
                    <span class="detail-label">Nomor Rekam Medis (RM)</span>
                    <span class="detail-value" id="d_no_rm">-</span>
                    <span class="detail-label">NIK</span>
                    <span class="detail-value" id="d_nik">-</span>
                    <span class="detail-label">Nama Lengkap</span>
                    <span class="detail-value" id="d_nama">-</span>
                    <div class="row">
                        <div class="col-6">
                            <span class="detail-label">Jenis Kelamin</span>
                            <span class="detail-value" id="d_jk">-</span>
                        </div>
                        <div class="col-6">
                            <span class="detail-label">Tanggal Lahir</span>
                            <span class="detail-value" id="d_tgl_lahir">-</span>
                        </div>
                    </div>
                    <span class="detail-label">Alamat Domisili</span>
                    <span class="detail-value" id="d_alamat">-</span>
                </div>

                <div class="col-md-6">
                    <h6 class="text-primary mb-3 border-bottom pb-2">Riwayat Medis & Kontak</h6>
                    <span class="detail-label text-danger">Alergi Obat</span>
                    <span class="detail-value" id="d_alergi_obat">-</span>
                    <span class="detail-label text-danger">Alergi Lainnya</span>
                    <span class="detail-value" id="d_alergi_lain">-</span>
                    <span class="detail-label text-warning">Riwayat Penyakit Sistemik</span>
                    <span class="detail-value" id="d_penyakit">-</span>
                    <span class="detail-label">Obat yang Sedang Dikonsumsi</span>
                    <span class="detail-value" id="d_obat_konsumsi">-</span>
                    <div class="divider"></div>
                    <span class="detail-label">Nama Wali / Penanggung Jawab</span>
                    <span class="detail-value" id="d_wali">-</span>
                    <span class="detail-label">Hubungan & No. HP Wali</span>
                    <span class="detail-value" id="d_hub_wali">-</span>
                </div>
            </div>

        </div>
        <div class="modal-footer border-top-0 pt-0 pb-4">
            <button type="button" class="btn btn-secondary rounded-3 px-4" data-bs-dismiss="modal">Tutup</button>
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
  
  <script>
    layout_change('light');

    var modalDetail = document.getElementById('modalDetailPasien')
    modalDetail.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget
        var data = JSON.parse(button.getAttribute('data-pasien'))

        function check(val) { return val ? val : '-'; }

        modalDetail.querySelector('#d_no_rm').textContent = check(data.no_rm)
        modalDetail.querySelector('#d_nik').textContent = check(data.nik)
        modalDetail.querySelector('#d_nama').textContent = check(data.nama_lengkap)
        modalDetail.querySelector('#d_jk').textContent = check(data.jenis_kelamin)
        modalDetail.querySelector('#d_tgl_lahir').textContent = check(data.tanggal_lahir)
        modalDetail.querySelector('#d_alamat').textContent = check(data.alamat)
        
        modalDetail.querySelector('#d_alergi_obat').textContent = check(data.alergi_obat)
        modalDetail.querySelector('#d_alergi_lain').textContent = check(data.alergi_lainnya)
        modalDetail.querySelector('#d_penyakit').textContent = check(data.penyakit_sistemik)
        modalDetail.querySelector('#d_obat_konsumsi').textContent = check(data.obat_dikonsumsi)
        
        modalDetail.querySelector('#d_wali').textContent = check(data.nama_wali)
        
        var hub = check(data.hubungan_wali);
        var hpWali = check(data.no_hp_wali);
        modalDetail.querySelector('#d_hub_wali').textContent = hub + " (" + hpWali + ")"
    })
  </script>
</body>
</html>