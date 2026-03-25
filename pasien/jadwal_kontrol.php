<?php
// (BAGIAN 1: Cek Session & Koneksi)
session_start();
require '../koneksi.php';

// Cek Login Pasien
if (!isset($_SESSION['is_login_pasien'])) {
    header("Location: login_pasien.php");
    exit;
}

$id_pasien = $_SESSION['id_pasien'];

// (BAGIAN 2: Ambil Data Pasien untuk Header)
$query_user = mysqli_query($conn, "SELECT * FROM master_pasien WHERE id_pasien = '$id_pasien'");
$user = mysqli_fetch_assoc($query_user);

$nama_pasien = $user['nama_lengkap']; 
$nama_depan = explode(' ', $nama_pasien)[0];
$foto_profil = !empty($user['foto_pasien']) ? "../assets/images/user/".$user['foto_pasien'] : "../assets/images/user/avatar-1.jpg";

// (BAGIAN 3: Ambil Data Jadwal Kontrol Behel)
$query_behel = "SELECT id_jadwal_behel FROM penjadwalan_behel WHERE id_pasien = '$id_pasien' ORDER BY id_jadwal_behel DESC LIMIT 1";
$res_behel = mysqli_query($conn, $query_behel);
$data_behel = mysqli_fetch_assoc($res_behel);
$id_jadwal_behel = $data_behel['id_jadwal_behel'] ?? null;

$res_upcoming = false;
$res_history = false;

if ($id_jadwal_behel) {
    // A. Upcoming (Status: Terjadwal)
    $query_upcoming = "SELECT jk.*, d.nama_lengkap as nama_dokter 
                       FROM jadwal_kontrol_behel jk
                       LEFT JOIN master_dokter d ON jk.id_dokter = d.id_dokter
                       WHERE jk.id_jadwal_behel = '$id_jadwal_behel' 
                       AND jk.status_kontrol = 'Terjadwal'
                       ORDER BY jk.tanggal_kontrol ASC, jk.jam_kontrol ASC"; 
    $res_upcoming = mysqli_query($conn, $query_upcoming);

    // B. History (Status: Selesai atau Batal)
    $query_history = "SELECT jk.*, d.nama_lengkap as nama_dokter 
                      FROM jadwal_kontrol_behel jk
                      LEFT JOIN master_dokter d ON jk.id_dokter = d.id_dokter
                      WHERE jk.id_jadwal_behel = '$id_jadwal_behel' 
                      AND jk.status_kontrol IN ('Selesai', 'Batal')
                      ORDER BY jk.tanggal_kontrol DESC, jk.jam_kontrol DESC";
    $res_history = mysqli_query($conn, $query_history);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <title>Jadwal Kontrol Behel | Klinik Gigi</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <link rel="icon" href="../assets/images/favicon.svg" type="image/x-icon">
  
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../assets/fonts/feather.css" >
  <link rel="stylesheet" href="../assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../assets/fonts/material.css" >
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../assets/css/style-preset.css" >

  <style>
    /* --- SHARED STYLES (TIMELINE STRIP) --- */
    .timeline-card { 
        background: #fff; border: 1px solid #e2e8f0; 
        border-radius: 12px; margin-bottom: 12px; 
        overflow: hidden; transition: all 0.2s;
        width: 100%; position: relative;
    }
    .timeline-card:hover { border-color: #94a3b8; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    
    .timeline-header { 
        padding: 16px 20px; cursor: pointer; 
        display: flex; align-items: center; justify-content: space-between;
        position: relative; 
    }
    
    .status-terjadwal { border-left: 5px solid #0d6efd; }
    .status-selesai { border-left: 5px solid #10b981; }
    .status-batal { border-left: 5px solid #94a3b8; opacity: 0.85; }

    .badge-status-lg { padding: 6px 14px; border-radius: 20px; font-weight: 600; font-size: 0.8rem; letter-spacing: 0.3px; }

    .timeline-body { 
        border-top: 1px dashed #e2e8f0; 
        background-color: #f8fafc; 
        padding: 20px; 
    }
    
    .icon-toggle { transition: transform 0.3s ease; }
    .timeline-header[aria-expanded="true"] .icon-toggle { transform: rotate(180deg); }

    .label-medis { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b; font-weight: 700; margin-bottom: 5px; display: block; }
    .box-medis { color: #334155; font-size: 0.95rem; }

    /* --- SPECIAL FOR UPCOMING SCROLLING --- */
    .upcoming-scroll-container {
        display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 16px;
        padding-bottom: 15px; -webkit-overflow-scrolling: touch;
    }
    .upcoming-scroll-container::-webkit-scrollbar { display: none; }
    .upcoming-scroll-container { -ms-overflow-style: none; scrollbar-width: none; }

    .upcoming-item-wrapper { flex: 0 0 auto; width: 100%; max-width: 650px; }

    /* Tombol Reschedule */
    .btn-reschedule-sm {
        font-size: 0.75rem; padding: 6px 14px; border-radius: 8px;
        background: #fff7ed; color: #c2410c; border: 1px solid #ffedd5;
        font-weight: 600; display: inline-flex; align-items: center; gap: 6px;
        text-decoration: none; margin-right: 12px;
        position: relative; z-index: 50; 
    }
    .btn-reschedule-sm:hover { background: #ffedd5; color: #9a3412; }

  </style>
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>
  
  <?php include 'sidebar.php'; ?>
  <?php include 'header.php'; ?>

  <div class="pc-container">
    <div class="pc-content">
      
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title"><h5 class="m-b-10">Jadwal Kontrol Behel</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_pasien.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Jadwal Kontrol</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-12 text-end">
            <a href="tambah_jadwal_kontrol.php" class="btn btn-primary btn-lg shadow-sm">
                <i class="ti ti-calendar-plus me-2"></i> Jadwalkan Kontrol Selanjutnya
            </a>
        </div>
      </div>

      <div class="row mb-5">
        <div class="col-12 mb-4">
            <h5 class="text-primary fw-bold"><i class="ti ti-calendar-event me-2"></i>Jadwal Akan Datang</h5>
        </div>
        
        <div class="col-12">
            <?php if ($res_upcoming && mysqli_num_rows($res_upcoming) > 0): ?>
                <div class="upcoming-scroll-container">
                    <?php while($row = mysqli_fetch_assoc($res_upcoming)): ?>
                    <div class="upcoming-item-wrapper">
                        <div class="timeline-card status-terjadwal">
                            <div class="timeline-header" data-bs-toggle="collapse" data-bs-target="#upcoming-<?php echo $row['id_kontrol']; ?>" aria-expanded="false">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-light-primary rounded px-3 py-2 text-center">
                                        <div class="small fw-bold text-primary">KE-</div>
                                        <div class="h5 mb-0 fw-bold text-primary"><?php echo $row['kontrol_ke']; ?></div>
                                    </div>
                                    <div>
                                        <h6 class="mb-1 fw-bold text-dark">
                                            <?php echo date('d F Y', strtotime($row['tanggal_kontrol'])); ?> • <?php echo date('H:i', strtotime($row['jam_kontrol'])); ?>
                                        </h6>
                                        <div class="small text-muted">
                                            <i class="ti ti-user me-1"></i> drg. <?php echo !empty($row['nama_dokter']) ? $row['nama_dokter'] : '-'; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center">
                                    <button type="button" 
                                            class="btn-reschedule-sm d-none d-sm-inline-flex" 
                                            onclick="event.stopPropagation(); window.location.href='reschedule_kontrol_pasien.php?id=<?php echo $row['id_kontrol']; ?>';">
                                        <i class="ti ti-pencil"></i> Reschedule
                                    </button>
                                    <span class="badge bg-primary me-3 d-none d-md-inline-block">Terjadwal</span>
                                    <span class="text-muted"><i class="ti ti-chevron-down icon-toggle"></i></span>
                                </div>
                            </div>

                            <div id="upcoming-<?php echo $row['id_kontrol']; ?>" class="collapse timeline-body">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <span class="label-medis"><i class="ti ti-note me-1"></i>Catatan Anda</span>
                                        <div class="box-medis p-2 bg-white border rounded">
                                            <?php echo !empty($row['keluhan']) ? $row['keluhan'] : '-'; ?>
                                        </div>
                                    </div>
                                    <div class="col-12 d-block d-sm-none text-end">
                                        <a href="reschedule_kontrol_pasien.php?id=<?php echo $row['id_kontrol']; ?>" class="btn btn-outline-warning btn-sm w-100">
                                            <i class="ti ti-pencil me-1"></i> Reschedule Jadwal Ini
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-secondary d-flex align-items-center p-3 rounded-3 border-0 bg-opacity-10" style="background-color: #e2e8f0;" role="alert">
                    <i class="ti ti-info-circle me-3 fs-3 text-secondary"></i>
                    <div>
                        <h6 class="mb-1 fw-bold text-dark">Tidak ada jadwal mendatang</h6>
                        <span class="text-muted small">Jadwal kontrol Anda kosong. Silakan buat jadwal baru jika diperlukan.</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
      </div>

      <div class="row">
        <div class="col-12 mb-3">
            <h5 class="text-muted fw-bold"><i class="ti ti-history me-2"></i>Riwayat Kontrol Sebelumnya</h5>
        </div>
        
        <div class="col-12">
            <?php if ($res_history && mysqli_num_rows($res_history) > 0): ?>
                <?php while($hist = mysqli_fetch_assoc($res_history)): 
                    $tgl = date('d F Y', strtotime($hist['tanggal_kontrol']));
                    $jam = date('H:i', strtotime($hist['jam_kontrol']));
                    $status_class = ($hist['status_kontrol'] == 'Selesai') ? "status-selesai" : "status-batal";
                    $badge_class = ($hist['status_kontrol'] == 'Selesai') ? "bg-light-success text-success" : "bg-light-secondary text-secondary";
                    $icon_status = ($hist['status_kontrol'] == 'Selesai') ? "ti-check" : "ti-x";
                ?>
                
                <div class="timeline-card <?php echo $status_class; ?>">
                    <div class="timeline-header" data-bs-toggle="collapse" data-bs-target="#detail-<?php echo $hist['id_kontrol']; ?>" aria-expanded="false">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-light rounded px-3 py-2 text-center">
                                <div class="small fw-bold text-muted">KE-</div>
                                <div class="h5 mb-0 fw-bold text-dark"><?php echo $hist['kontrol_ke']; ?></div>
                            </div>
                            <div>
                                <h6 class="mb-1 fw-bold text-dark"><?php echo $tgl; ?> • <?php echo $jam; ?></h6>
                                <div class="small text-muted">
                                    <i class="ti ti-user me-1"></i> drg. <?php echo !empty($hist['nama_dokter']) ? $hist['nama_dokter'] : '-'; ?>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-3">
                            <span class="badge <?php echo $badge_class; ?> badge-status-lg">
                                <i class="ti <?php echo $icon_status; ?> me-1"></i><?php echo $hist['status_kontrol']; ?>
                            </span>
                            <span class="text-muted"><i class="ti ti-chevron-down icon-toggle"></i></span>
                        </div>
                    </div>

                    <div id="detail-<?php echo $hist['id_kontrol']; ?>" class="collapse timeline-body">
                        <?php if ($hist['status_kontrol'] == 'Selesai'): ?>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <span class="label-medis text-primary"><i class="ti ti-message-circle-2 me-1"></i>Keluhan / Catatan Anda</span>
                                    <div class="box-medis p-2 bg-white border rounded">
                                        <?php echo !empty($hist['keluhan']) ? nl2br(htmlspecialchars($hist['keluhan'])) : '-'; ?>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <span class="label-medis text-success"><i class="ti ti-tool me-1"></i>Hasil Diagnosa</span>
                                    <div class="box-medis p-2 bg-white border rounded">
                                        <?php echo !empty($hist['tindakan']) ? nl2br(htmlspecialchars($hist['tindakan'])) : '-'; ?>
                                    </div>
                                </div>
                                
                                <?php if (!empty($hist['resep_obat'])): ?>
                                <div class="col-12 mt-2">
                                    <span class="label-medis text-warning"><i class="ti ti-pill me-1"></i>Resep Obat</span>
                                    <div class="box-medis p-3 bg-light-warning border border-warning border-opacity-25 rounded text-dark" style="font-family: monospace;">
                                        <?php echo nl2br(htmlspecialchars($hist['resep_obat'])); ?>
                                    </div>
                                    <div class="d-flex align-items-center mt-2 text-warning small fw-bold">
                                        <i class="ti ti-info-circle me-1"></i> 
                                        Hubungi Admin Klinik untuk mencetak resep resmi.
                                    </div>
                                </div>
                                <?php endif; ?>

                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-2">
                                <i class="ti ti-ban fs-4 d-block mb-2 opacity-50"></i>
                                Kunjungan ini dibatalkan. Tidak ada catatan medis.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php endwhile; ?>
            <?php else: ?>
                <div class="alert alert-secondary d-flex align-items-center p-3 rounded-3 border-0 bg-opacity-10" style="background-color: #f1f5f9;" role="alert">
                    <i class="ti ti-history me-3 fs-3 text-secondary"></i>
                    <div>
                        <h6 class="mb-1 fw-bold text-dark">Belum ada riwayat</h6>
                        <span class="text-muted small">Anda belum memiliki riwayat kontrol behel yang selesai.</span>
                    </div>
                </div>
            <?php endif; ?>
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
    document.addEventListener('DOMContentLoaded', function() {
      var sidebarHideBtn = document.querySelector('#sidebar-hide');
      var sidebar = document.querySelector('.pc-sidebar');
      
      if (sidebarHideBtn && sidebar) {
          sidebarHideBtn.addEventListener('click', function(e) {
              e.preventDefault(); 
              if (window.innerWidth >= 1025) {
                  sidebar.classList.toggle('pc-sidebar-hide');
              } else {
                  sidebar.classList.toggle('mob-sidebar-active');
              }
          });
      }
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