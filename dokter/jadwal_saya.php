<?php
// ==========================================================
// 1. BACKEND: SESSION & DATA
// ==========================================================
session_start();
require '../koneksi.php'; 

if (!isset($_SESSION['is_login_dokter'])) {
    header("Location: login_dokter.php");
    exit;
}

$id_dokter = $_SESSION['id_dokter'];

// Ambil Data Dokter
$q_dokter = "SELECT * FROM master_dokter WHERE id_dokter = '$id_dokter'";
$r_dokter = mysqli_query($conn, $q_dokter);
$dokter = mysqli_fetch_assoc($r_dokter);

$foto_profil = (!empty($dokter['foto_profil_path'])) ? "../" . $dokter['foto_profil_path'] : "../assets/images/user/avatar-2.jpg";

// ==========================================================
// 2. LOGIKA PENCARIAN (SEARCH)
// ==========================================================
$search_keyword = "";
$search_query_reservasi = "";
$search_query_pemasangan = "";
$search_query_kontrol = "";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_keyword = mysqli_real_escape_string($conn, $_GET['search']);
    $search_query_reservasi = " AND (nama_pasien LIKE '%$search_keyword%' OR no_hp_pasien LIKE '%$search_keyword%') ";
    $search_query_pemasangan = " AND (p.nama_lengkap LIKE '%$search_keyword%' OR p.no_hp LIKE '%$search_keyword%') ";
    $search_query_kontrol = " AND (p.nama_lengkap LIKE '%$search_keyword%' OR p.no_rm LIKE '%$search_keyword%') ";
}

// ==========================================================
// 3. QUERY JADWAL
// ==========================================================

// A. RESERVASI
$q_reservasi = "SELECT * FROM reservasi 
                WHERE id_dokter = '$id_dokter' 
                AND status_reservasi NOT IN ('Selesai', 'Dibatalkan', 'Tidak Datang')
                $search_query_reservasi
                ORDER BY tanggal_reservasi ASC, jam_reservasi ASC";
$result_reservasi = mysqli_query($conn, $q_reservasi);

// B. PEMASANGAN BEHEL
$q_pemasangan = "SELECT pb.*, p.nama_lengkap, p.no_hp, r.catatan_dokter 
                 FROM penjadwalan_behel pb 
                 JOIN master_pasien p ON pb.id_pasien = p.id_pasien 
                 LEFT JOIN reservasi r ON pb.id_reservasi = r.id_reservasi
                 WHERE pb.id_dokter = '$id_dokter' 
                 AND pb.status_pemasangan = 'Terjadwal'
                 $search_query_pemasangan
                 ORDER BY pb.tanggal_pemasangan ASC, pb.jam_pemasangan ASC";
$result_pemasangan = mysqli_query($conn, $q_pemasangan);

// C. KONTROL BEHEL
$q_kontrol = "SELECT jk.*, p.nama_lengkap, p.no_rm, p.no_hp 
              FROM jadwal_kontrol_behel jk 
              JOIN master_pasien p ON jk.id_pasien = p.id_pasien 
              WHERE jk.id_dokter = '$id_dokter' 
              AND jk.status_kontrol = 'Terjadwal'
              $search_query_kontrol
              ORDER BY jk.tanggal_kontrol ASC, jk.jam_kontrol ASC";
$result_kontrol = mysqli_query($conn, $q_kontrol);

// --- NOTIFIKASI TOTAL HARI INI ---
$today = date('Y-m-d');
$q_tp = "SELECT count(*) as total FROM penjadwalan_behel WHERE id_dokter='$id_dokter' AND tanggal_pemasangan='$today' AND status_pemasangan='Terjadwal'";
$q_tk = "SELECT count(*) as total FROM jadwal_kontrol_behel WHERE id_dokter='$id_dokter' AND tanggal_kontrol='$today' AND status_kontrol='Terjadwal'";
$r_tp = mysqli_query($conn, $q_tp); $d_tp = mysqli_fetch_assoc($r_tp);
$r_tk = mysqli_query($conn, $q_tk); $d_tk = mysqli_fetch_assoc($r_tk);
$total_today = $d_tp['total'] + $d_tk['total'];

// --- FUNGSI CEK TUNGGAKAN ---
function cekStatusKeuangan($conn, $id_pasien) {
    $q_jadwal = "SELECT id_jadwal_behel FROM penjadwalan_behel WHERE id_pasien = '$id_pasien' ORDER BY tanggal_pemasangan DESC LIMIT 1";
    $r_jadwal = mysqli_query($conn, $q_jadwal);
    $d_jadwal = mysqli_fetch_assoc($r_jadwal);

    if ($d_jadwal) {
        $id_jadwal_behel = $d_jadwal['id_jadwal_behel'];
        $tgl_sekarang = date('Y-m-d');
        $q_cek = "SELECT COUNT(*) as jumlah FROM tagihan_behel WHERE id_jadwal_behel = '$id_jadwal_behel' AND status_tagihan = 'Belum Lunas' AND tgl_jatuh_tempo < '$tgl_sekarang'";
        $r_cek = mysqli_query($conn, $q_cek);
        $d_cek = mysqli_fetch_assoc($r_cek);
        if ($d_cek['jumlah'] > 0) return true; 
    }
    return false; 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Jadwal Saya | Klinik Gigi</title>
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
    /* Tab Styling */
    .nav-tabs { border-bottom: 2px solid #f1f3f5; margin-bottom: 25px; }
    .nav-tabs .nav-link { border: none !important; background: transparent !important; color: #5b6b79; font-weight: 600; font-size: 15px; padding: 15px 25px; position: relative; }
    .nav-tabs .nav-link:hover { color: #4680ff; }
    .nav-tabs .nav-link.active { color: #4680ff !important; background: transparent !important; }
    .nav-tabs .nav-link.active::after { content: ""; position: absolute; bottom: -2px; left: 0; width: 100%; height: 3px; background-color: #4680ff; border-radius: 3px 3px 0 0; }

    /* Table Styling */
    .table-custom th { border-top: none; border-bottom: 1px solid #f1f3f5; background-color: #f8f9fa; font-weight: 700; color: #1d2630; padding: 15px; }
    .table-custom td { vertical-align: middle; padding: 15px; border-bottom: 1px solid #f8f9fa; color: #3e4853; }
    
    /* Badges */
    .badge-date { background-color: #e3f2fd; color: #2196f3; padding: 6px 10px; border-radius: 6px; font-weight: 600; font-size: 12px; display: inline-block; min-width: 100px; text-align: center; }
    .badge-time { background-color: #fff3cd; color: #856404; padding: 6px 10px; border-radius: 6px; font-weight: 600; font-size: 12px; margin-left: 5px; }
    
    /* Alert Badges */
    .badge-alert { background-color: #ffebee; color: #d32f2f; border: 1px solid #ffcdd2; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; margin-left: 8px; }
    .badge-lunas { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; }

    /* TOMBOL IKON MODERN (KOTAK BULAT) */
    .btn-icon-action {
        width: 38px;
        height: 38px;
        border-radius: 10px; /* Soft Rounded */
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        transition: all 0.2s ease;
        text-decoration: none;
        font-size: 18px;
        cursor: pointer;
    }
    
    /* Ikon Selesai (Biru) */
    .btn-icon-success {
        background-color: #e3f2fd;
        color: #1e88e5;
        border: 1px solid #bbdefb;
    }
    .btn-icon-success:hover {
        background-color: #1565c0;
        color: white;
        border-color: #1565c0;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(21, 101, 192, 0.15);
    }

    /* Ikon Tidak Datang (Merah) */
    .btn-icon-danger {
        background-color: #ffebee;
        color: #e53935;
        border: 1px solid #ffcdd2;
    }
    .btn-icon-danger:hover {
        background-color: #c62828;
        color: white;
        border-color: #c62828;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(198, 40, 40, 0.15);
    }

    /* Ikon Lihat Catatan (Orange) */
    .btn-icon-view {
        background-color: #fff8e1;
        color: #fbc02d;
        border: 1px solid #ffecb3;
    }
    .btn-icon-view:hover {
        background-color: #fbc02d;
        color: white;
        border-color: #fbc02d;
        transform: translateY(-2px);
    }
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
          <li class="pc-item active"><a href="jadwal_saya.php" class="pc-link"><span class="pc-micon"><i class="ti ti-calendar-event"></i></span><span class="pc-mtext">Jadwal Saya</span></a></li>
          <li class="pc-item"><a href="daftar_pasien_dokter.php" class="pc-link"><span class="pc-micon"><i class="ti ti-users"></i></span><span class="pc-mtext">Daftar Pasien</span></a></li>
        </ul>
      </div>
    </div>
  </nav>

  <header class="pc-header">
    <div class="header-wrapper"> 
      <div class="me-auto pc-mob-drp"><ul class="list-unstyled"><li class="pc-h-item header-mobile-collapse"><a href="#" class="pc-head-link ms-0" id="sidebar-hide"><i class="ti ti-menu-2"></i></a></li></ul></div>
      <div class="ms-auto"><ul class="list-unstyled"><li class="dropdown pc-h-item header-user-profile"><a class="pc-head-link dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false"><img src="<?php echo $foto_profil; ?>" alt="user-image" class="user-avtar"><span><?php echo htmlspecialchars($dokter['nama_lengkap']); ?></span></a><div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown"><a href="logout_dokter.php" class="dropdown-item"><i class="ti ti-logout me-2"></i>Logout</a></div></li></ul></div>
    </div>
  </header>

  <div class="pc-container">
    <div class="pc-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title"><h5 class="m-b-10">Jadwal Praktik Saya</h5></div>
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard_dokter.php">Home</a></li>
                <li class="breadcrumb-item">Jadwal</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-sm-12">
          <div class="card shadow-sm border-0">
            <div class="card-body p-4">
              
              <div class="row mb-4">
                  <div class="col-md-6 ms-auto">
                      <form action="" method="GET">
                          <div class="input-group">
                              <input type="text" name="search" class="form-control border-end-0" placeholder="Cari Nama Pasien..." value="<?php echo htmlspecialchars($search_keyword); ?>">
                              <button type="submit" class="btn btn-primary"><i class="ti ti-search"></i> Cari</button>
                              <?php if(!empty($search_keyword)): ?>
                                  <a href="jadwal_saya.php" class="btn btn-light-secondary border" title="Reset"><i class="ti ti-refresh"></i></a>
                              <?php endif; ?>
                          </div>
                      </form>
                  </div>
              </div>

              <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item"><button class="nav-link active" id="reservasi-tab" data-bs-toggle="tab" data-bs-target="#reservasi" type="button">Reservasi Umum</button></li>
                <li class="nav-item"><button class="nav-link" id="pemasangan-tab" data-bs-toggle="tab" data-bs-target="#pemasangan" type="button">Pemasangan Behel</button></li>
                <li class="nav-item"><button class="nav-link" id="kontrol-tab" data-bs-toggle="tab" data-bs-target="#kontrol" type="button">Kontrol Behel</button></li>
              </ul>

              <div class="tab-content" id="myTabContent">
                
                <div class="tab-pane fade show active" id="reservasi" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="20%">Waktu</th>
                                    <th width="20%">Nama Pasien</th>
                                    <th width="30%">Keluhan / Agenda</th>
                                    <th width="15%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                if(mysqli_num_rows($result_reservasi) > 0){
                                    while($row = mysqli_fetch_assoc($result_reservasi)) { 
                                        $tgl = date('d M Y', strtotime($row['tanggal_reservasi']));
                                        $jam = date('H:i', strtotime($row['jam_reservasi']));
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <span class="badge-date"><i class="ti ti-calendar"></i> <?php echo $tgl; ?></span>
                                        <span class="badge-time"><i class="ti ti-clock"></i> <?php echo $jam; ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo $row['nama_pasien']; ?></div>
                                        <small class="text-muted"><i class="ti ti-phone"></i> <?php echo $row['no_hp_pasien']; ?></small>
                                    </td>
                                    <td><?php echo !empty($row['agenda']) ? $row['agenda'] : '-'; ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button type="button" class="btn-icon-action btn-icon-success" 
                                                data-bs-toggle="modal" data-bs-target="#modalReservasi"
                                                data-id="<?php echo $row['id_reservasi']; ?>"
                                                data-nama="<?php echo $row['nama_pasien']; ?>"
                                                data-agenda="<?php echo $row['agenda']; ?>"
                                                title="Selesaikan & Isi Catatan">
                                                <i class="ti ti-check"></i>
                                            </button>
                                            
                                            <a href="API_set_no_show.php?id=<?php echo $row['id_reservasi']; ?>&type=reservasi" 
                                               class="btn-icon-action btn-icon-danger" 
                                               onclick="return confirm('Yakin tandai pasien ini TIDAK DATANG?')"
                                               title="Pasien Tidak Datang">
                                               <i class="ti ti-user-off"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php } } else { echo "<tr><td colspan='5' class='text-center py-5 text-muted'>Tidak ada jadwal.</td></tr>"; } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="pemasangan" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="20%">Waktu</th>
                                    <th width="20%">Pasien</th>
                                    <th width="15%">Catatan</th>
                                    <th width="15%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                if(mysqli_num_rows($result_pemasangan) > 0){
                                    while($row = mysqli_fetch_assoc($result_pemasangan)) { 
                                        $tgl = date('d M Y', strtotime($row['tanggal_pemasangan']));
                                        $jam = date('H:i', strtotime($row['jam_pemasangan']));
                                        $is_menunggak = cekStatusKeuangan($conn, $row['id_pasien']);
                                        $catatan_raw = !empty($row['catatan_dokter']) ? $row['catatan_dokter'] : 'Tidak ada catatan';
                                        
                                        $id_j = isset($row['id_jadwal_behel']) ? $row['id_jadwal_behel'] : $row['id_pemasangan'];
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <span class="badge-date"><?php echo $tgl; ?></span>
                                        <span class="badge-time"><?php echo $jam; ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-bold d-flex align-items-center">
                                            <?php echo $row['nama_lengkap']; ?>
                                            <?php if($is_menunggak): ?><span class="badge-alert"><i class="ti ti-alert-triangle"></i> TUNGGAK</span><?php endif; ?>
                                        </div>
                                        <small class="text-muted"><?php echo $row['no_hp']; ?></small>
                                    </td>
                                    <td>
                                        <button class="btn-icon-action btn-icon-view"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalDetailCatatan"
                                            data-judul="Catatan Reservasi"
                                            data-catatan="<?php echo htmlspecialchars($catatan_raw); ?>"
                                            title="Lihat Catatan Awal">
                                            <i class="ti ti-notes"></i>
                                        </button>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button type="button" class="btn-icon-action btn-icon-success"
                                                data-bs-toggle="modal" data-bs-target="#modalSelesaiPemasangan"
                                                data-id="<?php echo $id_j; ?>"
                                                title="Selesaikan Pemasangan">
                                                <i class="ti ti-tool"></i>
                                            </button>
                                            
                                            <a href="API_set_no_show.php?id=<?php echo $id_j; ?>&type=pemasangan" 
                                               class="btn-icon-action btn-icon-danger" 
                                               onclick="return confirm('Yakin tandai pasien ini TIDAK DATANG?')"
                                               title="Pasien Tidak Datang">
                                               <i class="ti ti-user-off"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php } } else { echo "<tr><td colspan='5' class='text-center py-5 text-muted'>Tidak ada jadwal.</td></tr>"; } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="kontrol" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="15%">Waktu</th>
                                    <th width="20%">Pasien</th>
                                    <th width="15%">Pembayaran</th>
                                    <th width="10%">Riwayat</th>
                                    <th width="15%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                if(mysqli_num_rows($result_kontrol) > 0){
                                    while($row = mysqli_fetch_assoc($result_kontrol)) { 
                                        $tgl = date('d M Y', strtotime($row['tanggal_kontrol']));
                                        $jam = date('H:i', strtotime($row['jam_kontrol']));
                                        $is_menunggak = cekStatusKeuangan($conn, $row['id_pasien']);

                                        // Logika Riwayat (Singkat)
                                        $catatan_sebelumnya = "Tidak ada catatan.";
                                        $id_parent = $row['id_jadwal_behel'];
                                        $prev = $row['kontrol_ke'] - 1;
                                        if ($prev == 0) {
                                            $q = "SELECT catatan_tindakan FROM penjadwalan_behel WHERE id_jadwal_behel='$id_parent'";
                                            $r = mysqli_query($conn, $q); $d = mysqli_fetch_assoc($r);
                                            if($d) $catatan_sebelumnya = $d['catatan_tindakan'];
                                        } else {
                                            $q = "SELECT tindakan FROM jadwal_kontrol_behel WHERE id_jadwal_behel='$id_parent' AND kontrol_ke='$prev'";
                                            $r = mysqli_query($conn, $q); $d = mysqli_fetch_assoc($r);
                                            if($d) $catatan_sebelumnya = $d['tindakan'];
                                        }
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <span class="badge-date"><?php echo $tgl; ?></span>
                                        <div class="mt-1"><span class="badge-time ms-0"><?php echo $jam; ?></span></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo $row['nama_lengkap']; ?></div>
                                        <div class="mt-1"><span class="badge bg-light text-dark border">Kontrol Ke-<?php echo $row['kontrol_ke']; ?></span></div>
                                    </td>
                                    <td>
                                        <?php if($is_menunggak): ?>
                                            <span class="badge-alert"><i class="ti ti-alert-triangle"></i> MENUNGGAK</span>
                                        <?php else: ?>
                                            <span class="badge-lunas"><i class="ti ti-check"></i> Lancar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn-icon-action btn-icon-view"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalDetailCatatan"
                                            data-judul="Riwayat Sebelumnya"
                                            data-catatan="<?php echo htmlspecialchars($catatan_sebelumnya); ?>"
                                            title="Lihat Riwayat Medis">
                                            <i class="ti ti-history"></i>
                                        </button>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button type="button" class="btn-icon-action btn-icon-success"
                                                data-bs-toggle="modal" data-bs-target="#modalTindakanKontrol"
                                                data-id="<?php echo $row['id_kontrol']; ?>"
                                                data-nama="<?php echo $row['nama_lengkap']; ?>"
                                                data-keluhan="<?php echo $row['keluhan']; ?>"
                                                title="Periksa & Selesai">
                                                <i class="ti ti-stethoscope"></i>
                                            </button>

                                            <a href="API_set_no_show.php?id=<?php echo $row['id_kontrol']; ?>&type=kontrol" 
                                               class="btn-icon-action btn-icon-danger" 
                                               onclick="return confirm('Yakin tandai pasien ini TIDAK DATANG?')"
                                               title="Pasien Tidak Datang">
                                               <i class="ti ti-user-off"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php } } else { echo "<tr><td colspan='6' class='text-center py-5 text-muted'>Tidak ada jadwal kontrol.</td></tr>"; } ?>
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

  <div class="modal fade" id="modalReservasi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title text-white">Catatan Dokter</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form action="API_selesaikan_reservasi.php" method="POST">
            <div class="modal-body p-4">
                <input type="hidden" name="id_reservasi" id="input_id_reservasi">
                <div class="mb-3">
                    <label class="form-label fw-bold">Catatan / Tindakan</label>
                    <textarea name="catatan_dokter" class="form-control" rows="4" required></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="submit" class="btn btn-success rounded-pill px-4">Simpan</button>
            </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalSelesaiPemasangan" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered"> 
          <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-white border-bottom-0">
                <h5 class="modal-title fw-bold">Hasil Pemasangan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="API_selesaikan_pemasangan.php" method="POST">
              <div class="modal-body p-4 pt-3">
                <input type="hidden" name="id" id="input_id_pemasangan">
                <div class="mb-3">
                    <label class="form-label fw-bold">Catatan Pemasangan</label>
                    <textarea name="catatan_pemasangan" class="form-control" rows="5" required></textarea>
                </div>
              </div>
              <div class="modal-footer border-top-0 pt-0 pb-4 px-4 justify-content-end">
                  <button type="submit" class="btn btn-primary px-4 rounded-3">Simpan</button>
              </div>
            </form>
          </div>
      </div>
  </div>

  <div class="modal fade" id="modalTindakanKontrol" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"> <div class="modal-content border-0 shadow-lg rounded-3"> 
        <div class="modal-header bg-white border-bottom-0">
            <h5 class="modal-title fw-bold">Hasil Pemeriksaan & Resep</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form action="API_simpan_tindakan_kontrol.php" method="POST">
            <div class="modal-body p-4 pt-3">
                <input type="hidden" name="id_kontrol" id="input_id_kontrol">
                
                <div class="d-flex align-items-center mb-4 bg-light p-3 rounded-3 border">
                    <div>
                        <h6 class="mb-0 text-dark" id="text_nama_kontrol">Nama Pasien</h6>
                        <small class="text-danger" id="text_keluhan_kontrol">Keluhan: -</small>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 border-end">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-primary"><i class="ti ti-activity-heartbeat"></i> Diagnosis & Tindakan</label>
                            <textarea name="tindakan" class="form-control" rows="8" placeholder="Tuliskan hasil pemeriksaan dan tindakan medis..." required></textarea>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-success"><i class="ti ti-pill"></i> Resep Obat</label>
                            <textarea name="resep_obat" class="form-control bg-light" rows="8" placeholder="R/ Amoxicillin 500mg No X &#10;S 3 dd 1&#10;&#10;R/ Paracetamol 500mg No X&#10;S 3 dd 1 prn"></textarea>
                            <div class="form-text text-muted small mt-1">* Gunakan format R/ untuk setiap obat.</div>
                        </div>
                    </div>
                </div>

            </div>
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4 justify-content-end bg-light">
                <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4 rounded-3"><i class="ti ti-device-floppy"></i> Simpan & Selesai</button>
            </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalDetailCatatan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg rounded-3">
        <div class="modal-header bg-light border-bottom-0">
            <h5 class="modal-title fw-bold" id="judul_catatan">Detail Catatan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
            <div id="isi_catatan" class="text-pre-wrap"></div>
        </div>
      </div>
    </div>
  </div>

  <footer class="pc-footer"><div class="footer-wrapper container-fluid"></div></footer>
  <script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/plugins/bootstrap.min.js"></script>
  <script src="../assets/js/pcoded.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script>
    layout_change('light');
    
    // JS Modals Logic
    var modalReservasi = document.getElementById('modalReservasi')
    modalReservasi.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      var id = button.getAttribute('data-id');
      modalReservasi.querySelector('#input_id_reservasi').value = id;
    })

    var modalSelesai = document.getElementById('modalSelesaiPemasangan')
    modalSelesai.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      var id = button.getAttribute('data-id');
      modalSelesai.querySelector('#input_id_pemasangan').value = id;
    })

    var modalKontrol = document.getElementById('modalTindakanKontrol')
    modalKontrol.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      var id = button.getAttribute('data-id');
      var nama = button.getAttribute('data-nama');
      var keluhan = button.getAttribute('data-keluhan');
      
      var inputId = modalKontrol.querySelector('#input_id_kontrol');
      var textNama = modalKontrol.querySelector('#text_nama_kontrol');
      var textKeluhan = modalKontrol.querySelector('#text_keluhan_kontrol');
      
      inputId.value = id;
      textNama.textContent = nama;
      
      if(keluhan && keluhan !== "") {
          textKeluhan.innerHTML = 'Keluhan Pasien: ' + keluhan;
          textKeluhan.className = "text-danger fw-bold";
      } else {
          textKeluhan.innerHTML = 'Tidak ada keluhan khusus';
          textKeluhan.className = "text-muted";
      }
    })

    var modalDetail = document.getElementById('modalDetailCatatan')
    modalDetail.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      var judul = button.getAttribute('data-judul');
      var catatan = button.getAttribute('data-catatan');
      modalDetail.querySelector('#judul_catatan').textContent = judul;
      modalDetail.querySelector('#isi_catatan').textContent = catatan;
    })
  </script>
</body>
</html>