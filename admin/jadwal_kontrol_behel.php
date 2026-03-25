<?php
// (BAGIAN PHP 1: Cek Session)
session_start();
if (!isset($_SESSION['is_login'])) {
    header("Location: login_admin.php");
    exit;
}
$username = $_SESSION['username'];
$role = $_SESSION['role_user'];
require '../koneksi.php';

// (BAGIAN PHP 2: Query Data Pasien Behel)
$search_query = $_GET['search'] ?? '';
$sql_search = "";
if (!empty($search_query)) {
    $sql_search = "AND (p.nama_lengkap LIKE '%$search_query%' OR p.no_rm LIKE '%$search_query%')";
}

// Query Pasien
$sql_pasien = "SELECT 
                pb.id_jadwal_behel,
                p.nama_lengkap AS nama_pasien,
                p.no_rm,
                pkt.nama_paket,
                d.nama_lengkap AS nama_dokter_asal
               FROM penjadwalan_behel pb
               JOIN master_pasien p ON pb.id_pasien = p.id_pasien
               JOIN master_dokter d ON pb.id_dokter = d.id_dokter
               JOIN master_paket pkt ON pb.id_paket = pkt.id_paket
               WHERE (pb.status_pemasangan = 'Selesai' OR pb.status_pemasangan = 'Terjadwal')
               AND p.status_perawatan != 'Selesai' 
               $sql_search
               ORDER BY p.nama_lengkap ASC";

$result_pasien = mysqli_query($conn, $sql_pasien);

// --- HELPER FUNCTIONS ---

// 1. Cari Jadwal MENDATANG (Status: Terjadwal)
function getNextJadwal($conn, $id_jadwal_behel) {
    $sql = "SELECT jk.*, d.nama_lengkap AS nama_dokter 
            FROM jadwal_kontrol_behel jk
            JOIN master_dokter d ON jk.id_dokter = d.id_dokter
            WHERE jk.id_jadwal_behel = ? AND jk.status_kontrol = 'Terjadwal' 
            AND jk.tanggal_kontrol >= CURDATE()
            ORDER BY jk.tanggal_kontrol ASC LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_jadwal_behel);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

// 2. [BARU] Cari ID Kontrol TERAKHIR (Untuk Link Riwayat)
// Mengambil ID kontrol terakhir (apapun statusnya) agar bisa membuka halaman detail
function getLastControlID($conn, $id_jadwal_behel) {
    $sql = "SELECT id_kontrol FROM jadwal_kontrol_behel 
            WHERE id_jadwal_behel = ? 
            ORDER BY kontrol_ke DESC LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_jadwal_behel);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($res);
    return $data ? $data['id_kontrol'] : null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Jadwal Kontrol Behel | Klinik Gigi</title>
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
    .patient-item {
        background: #fff; border: 1px solid #e9ecef; border-radius: 12px;
        padding: 20px 24px; margin-bottom: 15px; display: flex;
        align-items: center; justify-content: space-between; transition: all 0.2s;
    }
    .patient-item:hover { border-color: #0d6efd; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    .avatar-soft {
        width: 55px; height: 55px; background-color: #f0f7ff; color: #0d6efd;
        border-radius: 50%; display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem; font-weight: 700; margin-right: 20px;
    }
    .text-name { font-size: 1.1rem; font-weight: 700; color: #2c3e50; margin-bottom: 4px; }
    .text-doctor { font-size: 0.9rem; color: #555; margin-bottom: 8px; display: flex; align-items: center; gap: 5px; }
    .badges-row { display: flex; gap: 8px; align-items: center; }
    .badge-status { background-color: #e3f2fd; color: #0d6efd; font-size: 0.8rem; font-weight: 600; padding: 5px 10px; border-radius: 6px; }
    .badge-status.warning { background-color: #fff3cd; color: #856404; }
    .badge-count { background-color: #f8f9fa; color: #666; border: 1px solid #dee2e6; font-size: 0.8rem; font-weight: 600; padding: 4px 10px; border-radius: 6px; }
    
    /* Button Styles */
    .btn-schedule {
        background-color: #eef2ff; color: #0d6efd; border: 1px solid #cce2ff;
        padding: 8px 16px; border-radius: 8px; font-size: 0.9rem; font-weight: 600;
        text-decoration: none; display: flex; align-items: center; gap: 10px;
        transition: all 0.2s;
    }
    .btn-schedule:hover { background-color: #0d6efd; color: #fff; }
    
    .btn-create {
        background-color: #fff; color: #6c757d; border: 1px dashed #ced4da;
        padding: 8px 16px; border-radius: 8px; font-size: 0.9rem; text-decoration: none;
    }
    .btn-create:hover { border-color: #0d6efd; color: #0d6efd; }

    /* Dropdown Kebab Menu */
    .btn-icon-kebab {
        width: 35px; height: 35px; display: flex; align-items: center; justify-content: center;
        border-radius: 50%; color: #6c757d; border: none; background: transparent;
        transition: all 0.2s;
    }
    .btn-icon-kebab:hover { background-color: #f1f3f5; color: #333; }
    .dropdown-menu { border: none; box-shadow: 0 4px 24px rgba(0,0,0,0.1); border-radius: 8px; }
    .dropdown-item { padding: 8px 20px; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; }
    .dropdown-item i { font-size: 1.1rem; }
  </style>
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
            <div class="col-md-12">
              <div class="page-header-title"><h5 class="m-b-10">Jadwal Kontrol Behel</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_admin.php">Home</a></li>
                <li class="breadcrumb-item" aria-current="page">Jadwal Kontrol</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
          <div class="card">
            <div class="card-body">
              <div class="row align-items-center">
                <form method="GET" action="jadwal_kontrol_behel.php" class="col-md-8">
                  <div class="input-group">
                    <input type="search" class="form-control" name="search" placeholder="Cari Nama Pasien..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
                    <?php if(!empty($search_query)): ?>
                    <a href="jadwal_kontrol_behel.php" class="btn btn-light-success d-flex align-items-center" title="Refresh"><i class="ti ti-refresh"></i></a>
                    <?php endif; ?>
                  </div>
                </form>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                  <a href="tambah_jadwal_kontrol.php" class="btn btn-primary"><i class="ti ti-plus me-1"></i> Tambah Jadwal</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-sm-12">
            <?php if (mysqli_num_rows($result_pasien) > 0): ?>
                <?php while($pasien = mysqli_fetch_assoc($result_pasien)): ?>
                    <?php 
                        // 1. DATA JADWAL NEXT
                        $res_next = getNextJadwal($conn, $pasien['id_jadwal_behel']);
                        $next_schedule = mysqli_fetch_assoc($res_next);
                        
                        // 2. DATA COUNTER & HISTORY LINK
                        $sql_count = "SELECT COUNT(*) as total FROM jadwal_kontrol_behel WHERE id_jadwal_behel = " . $pasien['id_jadwal_behel'];
                        $res_count = mysqli_query($conn, $sql_count);
                        $row_count = mysqli_fetch_assoc($res_count);
                        
                        // Cari ID Kontrol Terakhir (Untuk link riwayat)
                        $last_id_kontrol = getLastControlID($conn, $pasien['id_jadwal_behel']);
                        
                        // Logic Tampilan
                        if ($next_schedule) {
                            $dokter_display = $next_schedule['nama_dokter'];
                            $kontrol_ke = $next_schedule['kontrol_ke'];
                            $status_text = "Terjadwal";
                            $status_class = "badge-status"; // Biru
                        } else {
                            $dokter_display = $pasien['nama_dokter_asal'];
                            $kontrol_ke = $row_count['total'] + 1;
                            $status_text = "Belum Dijadwalkan";
                            $status_class = "badge-status warning"; // Kuning
                        }
                    ?>

                    <div class="patient-item">
                        
                        <div class="d-flex align-items-center flex-grow-1">
                            <div class="avatar-soft">
                                <?php echo strtoupper(substr($pasien['nama_pasien'], 0, 1)); ?>
                            </div>
                            <div class="info-section">
                                <div class="text-name"><?php echo htmlspecialchars($pasien['nama_pasien']); ?></div>
                                <div class="text-doctor">
                                    <i class="ti ti-stethoscope text-primary"></i> 
                                    drg. <?php echo htmlspecialchars($dokter_display); ?>
                                </div>
                                <div class="badges-row">
                                    <span class="<?php echo $status_class; ?>">🔵 Status: <?php echo $status_text; ?></span>
                                    <span class="badge-count">📈 Kontrol ke-<?php echo $kontrol_ke; ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-3">
                            
                            <?php if ($next_schedule): ?>
                                <?php 
                                    $tgl = date('d M', strtotime($next_schedule['tanggal_kontrol']));
                                    $jam = date('H:i', strtotime($next_schedule['jam_kontrol']));
                                    $link_detail = "detail_kontrol.php?id_kontrol=" . $next_schedule['id_kontrol'];
                                ?>
                                <a href="<?php echo $link_detail; ?>" class="btn-schedule">
                                    <span>📅 <?php echo $tgl; ?></span>
                                    <span style="border-left: 1px solid #cce2ff; height: 15px;"></span>
                                    <span><?php echo $jam; ?></span>
                                </a>
                            <?php else: ?>
                                <a href="tambah_jadwal_kontrol.php?id_paket_behel=<?php echo $pasien['id_jadwal_behel']; ?>" class="btn-create">
                                    <i class="ti ti-plus"></i> Buat Jadwal
                                </a>
                            <?php endif; ?>

                            <div class="dropdown">
                                <button class="btn-icon-kebab" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="ti ti-dots-vertical fs-4"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if ($last_id_kontrol): ?>
                                        <li>
                                            <a class="dropdown-item" href="detail_kontrol.php?id_kontrol=<?php echo $last_id_kontrol; ?>">
                                                <i class="ti ti-history text-muted"></i> Lihat Riwayat
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li><span class="dropdown-item text-muted disabled"><i class="ti ti-history"></i> Belum ada riwayat</span></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="ti ti-users fs-1 opacity-25 mb-3"></i><br>Belum ada data pasien.
                </div>
            <?php endif; ?>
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